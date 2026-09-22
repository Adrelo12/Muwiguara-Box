<?php
/**
 * Endpoint público (sin login) para que la web pública pinte cuadraditos
 * de aforo reales en la sección Horarios. A propósito NO expone ningún
 * dato de clientes (ni nombre, ni iniciales, ni id) — solo cuántas
 * plazas confirmadas hay por clase, para no publicar datos personales a
 * visitantes anónimos (ver README, decisión explícita del cliente).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/db.php';

function responder(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$fecha = (string) ($_GET['fecha'] ?? '');
if (!DateTime::createFromFormat('Y-m-d', $fecha)) {
    responder(['error' => 'fecha_invalida'], 422);
}

$stmt = get_pdo()->prepare(
    "SELECT
        c.tipo, c.hora_inicio, c.hora_fin, c.aforo_maximo,
        SUM(CASE WHEN r.estado = 'confirmada' THEN 1 ELSE 0 END) AS confirmadas
     FROM clases c
     LEFT JOIN reservas r ON r.clase_id = c.id
     WHERE c.fecha = ?
     GROUP BY c.id
     ORDER BY c.hora_inicio ASC"
);
$stmt->execute([$fecha]);

$clases = array_map(static function (array $fila): array {
    return [
        'tipo' => $fila['tipo'],
        'hora_inicio' => substr($fila['hora_inicio'], 0, 5),
        'hora_fin' => substr($fila['hora_fin'], 0, 5),
        'aforo_maximo' => (int) $fila['aforo_maximo'],
        'confirmadas' => (int) $fila['confirmadas'],
    ];
}, $stmt->fetchAll());

responder(['fecha' => $fecha, 'clases' => $clases]);
