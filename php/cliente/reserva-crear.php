<?php
/**
 * Apuntarse a una clase. Ya no hay aprobación manual: si queda plaza la
 * reserva nace 'confirmada' directamente; si la clase está completa, se
 * rechaza en el momento y no se crea ninguna fila.
 *
 * El hueco entre "contar confirmadas" e "insertar" es una condición de
 * carrera clásica: si dos personas piden la última plaza casi a la vez,
 * ambas podrían ver "queda 1" y las dos insertar. Para evitarlo, todo el
 * bloque va dentro de una transacción con SELECT ... FOR UPDATE sobre la
 * fila de `clases`: la primera petición que llega bloquea esa fila hasta
 * el commit, así que la segunda espera, y cuando le toca vuelve a contar
 * ya con la reserva de la primera contabilizada. Es InnoDB haciendo de
 * árbitro, no una comprobación optimista en PHP.
 *
 * Si el cliente ya había reservado y cancelado esta misma clase antes,
 * reutilizamos esa fila (UPDATE) en vez de insertar una nueva, porque
 * reservas tiene UNIQUE(usuario_id, clase_id) — ver sql/schema.sql.
 *
 * También se valida aquí (no solo ocultando el botón en el calendario)
 * que la semana de la clase ya esté abierta — ver fecha_apertura_semana()
 * en php/ui-helpers.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role(['cliente', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    cliente_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
    header('Location: calendario.php');
    exit;
}

$pdo = get_pdo();
$claseId = (int) ($_POST['clase_id'] ?? 0);

$stmt = $pdo->prepare('SELECT id, fecha, tipo FROM clases WHERE id = ?');
$stmt->execute([$claseId]);
$clase = $stmt->fetch();

if ($clase === false) {
    cliente_flash_set('error', 'Esa clase ya no existe.');
    header('Location: calendario.php');
    exit;
}

if ($clase['fecha'] < date('Y-m-d')) {
    cliente_flash_set('error', 'No puedes apuntarte a una clase que ya ha pasado.');
    header('Location: calendario.php?fecha=' . urlencode($clase['fecha']));
    exit;
}

// Validado en el backend, no solo ocultando el botón en el calendario:
// alguien podría forzar el POST directamente con el clase_id de una
// clase de una semana que todavía no se ha abierto. No aplica al admin
// (puede reservar cualquier semana futura, igual que gestiona clases de
// cualquier semana futura desde su panel).
if ($usuario['rol'] !== 'admin' && !reserva_semana_abierta($clase['fecha'])) {
    cliente_flash_set('error', mensaje_apertura_semana($clase['fecha']));
    header('Location: calendario.php?fecha=' . urlencode($clase['fecha']));
    exit;
}

// Cupo semanal según el paquete asignado. OJO: usuarios.paquete_id IS NULL
// ("sin paquete") y un paquete real con sesiones_por_semana IS NULL ("tarifa
// Ilimitada") son dos cosas distintas, aunque el LEFT JOIN de abajo
// devuelva sesiones_por_semana=NULL en ambos casos — por eso se comprueba
// u.paquete_id aparte, no solo p.sesiones_por_semana. No aplica al admin,
// igual que la regla de apertura de semana.
if ($usuario['rol'] !== 'admin') {
    $stmt = $pdo->prepare(
        "SELECT u.paquete_id, p.nombre, p.sesiones_por_semana, u.fecha_asignacion_paquete
         FROM usuarios u LEFT JOIN paquetes p ON p.id = u.paquete_id
         WHERE u.id = ?"
    );
    $stmt->execute([$usuario['id']]);
    $info = $stmt->fetch();

    if ($info !== false && $info['paquete_id'] === null) {
        cliente_flash_set('error', 'Tu cuenta no tiene un paquete asignado, contacta con el box.');
        header('Location: calendario.php?fecha=' . urlencode($clase['fecha']));
        exit;
    }

    if ($info !== false) {
        $cupo = cupo_semanal_paquete(
            $pdo,
            $usuario['id'],
            $info['sesiones_por_semana'] !== null ? (int) $info['sesiones_por_semana'] : null,
            $info['fecha_asignacion_paquete'],
            $clase['fecha']
        );

        if ($cupo !== null && $cupo['disponibles'] <= 0) {
            cliente_flash_set('error', sprintf(
                'Has usado todas tus sesiones disponibles de tu paquete %s esta semana.',
                $info['nombre']
            ));
            header('Location: calendario.php?fecha=' . urlencode($clase['fecha']));
            exit;
        }
    }
}

$pdo->beginTransaction();
try {
    // Bloquea la fila de la clase hasta el commit/rollback: cualquier otra
    // petición que intente apuntarse a esta misma clase se queda esperando
    // aquí, en vez de leer un conteo ya desactualizado.
    $stmt = $pdo->prepare('SELECT aforo_maximo FROM clases WHERE id = ? FOR UPDATE');
    $stmt->execute([$claseId]);
    $aforoMaximo = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT id, estado FROM reservas WHERE usuario_id = ? AND clase_id = ?");
    $stmt->execute([$usuario['id'], $claseId]);
    $existente = $stmt->fetch();

    if ($existente !== false && $existente['estado'] !== 'cancelada') {
        $pdo->rollBack();
        cliente_flash_set('error', 'Ya tienes una reserva para esta clase.');
        header('Location: calendario.php?fecha=' . urlencode($clase['fecha']));
        exit;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE clase_id = ? AND estado = 'confirmada'");
    $stmt->execute([$claseId]);
    $confirmadas = (int) $stmt->fetchColumn();

    if ($confirmadas >= $aforoMaximo) {
        $pdo->rollBack();
        cliente_flash_set('error', 'Clase completa, no quedan plazas disponibles.');
        header('Location: calendario.php?fecha=' . urlencode($clase['fecha']));
        exit;
    }

    if ($existente !== false) {
        $pdo->prepare("UPDATE reservas SET estado = 'confirmada', motivo_cancelacion = NULL, fecha_reserva = NOW() WHERE id = ?")
            ->execute([$existente['id']]);
    } else {
        $pdo->prepare("INSERT INTO reservas (usuario_id, clase_id, estado) VALUES (?, ?, 'confirmada')")
            ->execute([$usuario['id'], $claseId]);
    }

    $pdo->commit();
    cliente_flash_set('ok', '¡Reserva confirmada! Te esperamos en la clase.');
} catch (\Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

header('Location: calendario.php?fecha=' . urlencode($clase['fecha']));
exit;
