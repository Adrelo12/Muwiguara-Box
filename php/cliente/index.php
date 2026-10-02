<?php
/**
 * "Mis reservas": próximas (con su estado) e historial pasado.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role(['cliente', 'admin']);
$pdo = get_pdo();

$stmt = $pdo->prepare(
    "SELECT r.id AS reserva_id, r.estado, r.motivo_cancelacion, r.fecha_reserva,
        c.id AS clase_id, c.tipo, c.fecha, c.hora_inicio, c.hora_fin
     FROM reservas r
     JOIN clases c ON c.id = r.clase_id
     WHERE r.usuario_id = ?
     ORDER BY c.fecha DESC, c.hora_inicio DESC"
);
$stmt->execute([$usuario['id']]);
$todas = $stmt->fetchAll();

$hoy = date('Y-m-d');
$proximas = array_filter($todas, static fn($r) => $r['fecha'] >= $hoy && $r['estado'] !== 'cancelada');
$historial = array_filter($todas, static fn($r) => $r['fecha'] < $hoy || $r['estado'] === 'cancelada');

// u.paquete_id IS NULL ("sin paquete") y un paquete real con
// sesiones_por_semana IS NULL ("tarifa Ilimitada") son dos cosas
// distintas — ver el mismo comentario en reserva-crear.php.
$stmt = $pdo->prepare(
    "SELECT u.paquete_id, p.nombre, p.sesiones_por_semana, u.fecha_asignacion_paquete
     FROM usuarios u LEFT JOIN paquetes p ON p.id = u.paquete_id
     WHERE u.id = ?"
);
$stmt->execute([$usuario['id']]);
$paquete = $stmt->fetch();
$cupo = ($paquete !== false && $paquete['paquete_id'] !== null)
    ? cupo_semanal_paquete(
        $pdo,
        $usuario['id'],
        $paquete['sesiones_por_semana'] !== null ? (int) $paquete['sesiones_por_semana'] : null,
        $paquete['fecha_asignacion_paquete'],
        $hoy
    )
    : null;

cliente_header('Mis reservas', $usuario, 'reservas');
cliente_flash_render();
?>

<?php if ($paquete !== false && $paquete['paquete_id'] === null): ?>
  <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 px-5 py-3 text-sm font-semibold text-red-700">
    Tu cuenta no tiene un paquete asignado, contacta con el box.
  </div>
<?php elseif ($cupo !== null): ?>
  <div class="mb-6 rounded-2xl bg-brand-100/60 border border-brand-500/30 px-5 py-3 text-sm font-semibold text-ink">
    Te quedan <?= (int) $cupo['disponibles'] ?> sesion<?= $cupo['disponibles'] === 1 ? '' : 'es' ?> disponibles esta semana
    (paquete <?= htmlspecialchars($paquete['nombre'], ENT_QUOTES, 'UTF-8') ?>).
  </div>
<?php endif; ?>

<div class="flex items-center justify-between mb-4">
  <h2 class="font-display uppercase text-lg text-ink">Próximas</h2>
  <a href="calendario.php" class="btn btn-primary !py-2 !px-4 text-xs">+ Apuntarme a una clase</a>
</div>

<div class="rounded-2xl bg-white border border-ink/10 overflow-hidden overflow-x-auto mb-10">
  <table class="w-full text-sm">
    <thead class="bg-ink/5 text-left">
      <tr>
        <th class="px-4 py-3 font-bold text-ink/60">Clase</th>
        <th class="px-4 py-3 font-bold text-ink/60">Estado</th>
        <th class="px-4 py-3 font-bold text-ink/60"></th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($proximas)): ?>
        <tr><td colspan="3" class="px-4 py-6 text-center text-ink/50">No tienes próximas reservas. <a href="calendario.php" class="font-bold text-brand-600">Ver calendario</a>.</td></tr>
      <?php endif; ?>
      <?php foreach ($proximas as $r): ?>
        <tr class="border-t border-ink/5">
          <td class="px-4 py-3">
            <?= badge_tipo_clase($r['tipo']) ?>
            <span class="text-ink/60 ml-2"><?= htmlspecialchars($r['fecha'], ENT_QUOTES, 'UTF-8') ?>, <?= substr($r['hora_inicio'], 0, 5) ?>–<?= substr($r['hora_fin'], 0, 5) ?></span>
          </td>
          <td class="px-4 py-3"><?= badge_estado_reserva($r['estado']) ?></td>
          <td class="px-4 py-3 text-right">
            <form method="post" action="reserva-cancelar.php" onsubmit="return confirm('¿Cancelar esta reserva?');">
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

<h2 class="font-display uppercase text-lg text-ink mb-4">Historial</h2>
<div class="rounded-2xl bg-white border border-ink/10 overflow-hidden overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-ink/5 text-left">
      <tr>
        <th class="px-4 py-3 font-bold text-ink/60">Clase</th>
        <th class="px-4 py-3 font-bold text-ink/60">Estado</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($historial)): ?>
        <tr><td colspan="2" class="px-4 py-6 text-center text-ink/50">Todavía no hay historial.</td></tr>
      <?php endif; ?>
      <?php foreach ($historial as $r): ?>
        <tr class="border-t border-ink/5">
          <td class="px-4 py-3">
            <?= badge_tipo_clase($r['tipo']) ?>
            <span class="text-ink/60 ml-2"><?= htmlspecialchars($r['fecha'], ENT_QUOTES, 'UTF-8') ?>, <?= substr($r['hora_inicio'], 0, 5) ?></span>
          </td>
          <td class="px-4 py-3">
            <?= badge_estado_reserva($r['estado']) ?>
            <?php if (!empty($r['motivo_cancelacion'])): ?>
              <div class="text-xs text-ink/50 mt-1"><?= htmlspecialchars($r['motivo_cancelacion'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php cliente_footer(); ?>
