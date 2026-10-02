<?php
/**
 * Listado informativo de las últimas reservas confirmadas, más una vista
 * de aforo (confirmadas vs aforo_maximo) de las próximas clases. Ya no
 * hay cola de aprobación: las reservas se confirman solas al crearse
 * (ver php/cliente/reserva-crear.php). Lo único que hace el admin aquí
 * es cancelar una reserva confirmada a mano si hace falta (ej. el
 * cliente llama por teléfono) — eso libera la plaza automáticamente.
 *
 * La cancelación se procesa en reserva-cancelar.php (POST), no aquí —
 * esta página es solo de lectura salvo por ese botón.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$confirmadas = $pdo->query(
    "SELECT
        r.id AS reserva_id, r.fecha_reserva,
        u.nombre AS cliente_nombre, u.email AS cliente_email,
        c.tipo, c.fecha, c.hora_inicio, c.hora_fin
     FROM reservas r
     JOIN usuarios u ON u.id = r.usuario_id
     JOIN clases c ON c.id = r.clase_id
     WHERE r.estado = 'confirmada'
     ORDER BY r.fecha_reserva DESC
     LIMIT 30"
)->fetchAll();

$aforoPorClase = $pdo->query(
    "SELECT
        c.id, c.tipo, c.fecha, c.hora_inicio, c.hora_fin, c.aforo_maximo,
        SUM(CASE WHEN r.estado = 'confirmada' THEN 1 ELSE 0 END) AS confirmadas
     FROM clases c
     LEFT JOIN reservas r ON r.clase_id = c.id
     WHERE c.fecha >= CURDATE()
     GROUP BY c.id
     HAVING confirmadas > 0
     ORDER BY c.fecha ASC, c.hora_inicio ASC
     LIMIT 20"
)->fetchAll();

// Una sola consulta para las reservas (nombre) de las clases del resumen
// de aforo, en vez de una consulta por fila (evita N+1).
$idsClases = array_column($aforoPorClase, 'id');
$reservasPorClase = [];
if ($idsClases !== []) {
    $marcadores = implode(',', array_fill(0, count($idsClases), '?'));
    $stmt = $pdo->prepare(
        "SELECT r.clase_id, r.estado, u.nombre, u.foto_perfil, p.categoria
         FROM reservas r
         JOIN usuarios u ON u.id = r.usuario_id
         LEFT JOIN paquetes p ON p.id = u.paquete_id
         WHERE r.clase_id IN ($marcadores) AND r.estado = 'confirmada'
         ORDER BY r.fecha_reserva ASC"
    );
    $stmt->execute($idsClases);
    $reservasPorClase = agrupar_reservas_por_clase($stmt->fetchAll());
}

admin_header('Reservas', $usuario, 'reservas');
admin_flash_render();
?>

<h2 class="font-display uppercase text-lg text-ink mb-4">Últimas reservas confirmadas</h2>

<div class="rounded-2xl bg-white border border-ink/10 overflow-hidden overflow-x-auto mb-10">
  <table class="w-full text-sm">
    <thead class="bg-ink/5 text-left">
      <tr>
        <th class="px-4 py-3 font-bold text-ink/60">Cliente</th>
        <th class="px-4 py-3 font-bold text-ink/60">Clase</th>
        <th class="px-4 py-3 font-bold text-ink/60">Reservado el</th>
        <th class="px-4 py-3 font-bold text-ink/60"></th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($confirmadas)): ?>
        <tr><td colspan="4" class="px-4 py-6 text-center text-ink/50">Todavía no hay reservas confirmadas.</td></tr>
      <?php endif; ?>
      <?php foreach ($confirmadas as $r): ?>
        <tr class="border-t border-ink/5">
          <td class="px-4 py-3">
            <div class="font-semibold text-ink"><?= htmlspecialchars($r['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="text-xs text-ink/50"><?= htmlspecialchars($r['cliente_email'], ENT_QUOTES, 'UTF-8') ?></div>
          </td>
          <td class="px-4 py-3">
            <?= badge_tipo_clase($r['tipo']) ?>
            <div class="text-xs text-ink/50 mt-1"><?= htmlspecialchars($r['fecha'], ENT_QUOTES, 'UTF-8') ?>, <?= substr($r['hora_inicio'], 0, 5) ?>–<?= substr($r['hora_fin'], 0, 5) ?></div>
          </td>
          <td class="px-4 py-3 text-ink/50 text-xs"><?= htmlspecialchars($r['fecha_reserva'], ENT_QUOTES, 'UTF-8') ?></td>
          <td class="px-4 py-3 text-right">
            <form method="post" action="reserva-cancelar.php" onsubmit="return confirm('¿Cancelar esta reserva? La plaza quedará libre para otro cliente.');">
              <?= csrf_field() ?>
              <input type="hidden" name="reserva_id" value="<?= (int) $r['reserva_id'] ?>">
              <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-800">Cancelar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="flex items-center justify-between mb-4">
  <h2 class="font-display uppercase text-lg text-ink">Aforo de próximas clases</h2>
  <?= leyenda_competidor() ?>
</div>
<div class="rounded-2xl bg-white border border-ink/10 overflow-hidden overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-ink/5 text-left">
      <tr>
        <th class="px-4 py-3 font-bold text-ink/60">Clase</th>
        <th class="px-4 py-3 font-bold text-ink/60">Aforo</th>
        <th class="px-4 py-3 font-bold text-ink/60">Confirmadas / Aforo</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($aforoPorClase)): ?>
        <tr><td colspan="3" class="px-4 py-6 text-center text-ink/50">Sin reservas en próximas clases.</td></tr>
      <?php endif; ?>
      <?php foreach ($aforoPorClase as $a): ?>
        <tr class="border-t border-ink/5">
          <td class="px-4 py-3">
            <?= badge_tipo_clase($a['tipo']) ?>
            <span class="text-ink/60 ml-2"><?= htmlspecialchars($a['fecha'], ENT_QUOTES, 'UTF-8') ?>, <?= substr($a['hora_inicio'], 0, 5) ?></span>
          </td>
          <td class="px-4 py-3"><?= render_aforo_squares((int) $a['aforo_maximo'], $reservasPorClase[(int) $a['id']] ?? []) ?></td>
          <td class="px-4 py-3 <?= (int) $a['confirmadas'] >= (int) $a['aforo_maximo'] ? 'text-red-600 font-bold' : 'text-ink/70' ?>">
            <?= (int) $a['confirmadas'] ?>/<?= (int) $a['aforo_maximo'] ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
