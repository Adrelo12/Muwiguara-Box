<?php
/**
 * Historial completo de reservas de un cliente concreto (solo lectura).
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? AND rol = 'cliente'");
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if ($cliente === false) {
    admin_flash_set('error', 'Ese cliente no existe.');
    header('Location: usuarios.php');
    exit;
}

$paquetes = $pdo->query('SELECT id, nombre, sesiones_por_semana FROM paquetes ORDER BY id')->fetchAll();

$paqueteActual = null;
foreach ($paquetes as $p) {
    if ((int) $p['id'] === (int) ($cliente['paquete_id'] ?? 0)) {
        $paqueteActual = $p;
        break;
    }
}

$cupo = $paqueteActual !== null
    ? cupo_semanal_paquete(
        $pdo,
        $id,
        $paqueteActual['sesiones_por_semana'] !== null ? (int) $paqueteActual['sesiones_por_semana'] : null,
        $cliente['fecha_asignacion_paquete'],
        date('Y-m-d')
    )
    : null;

$stmt = $pdo->prepare(
    "SELECT r.estado, r.motivo_cancelacion, r.fecha_reserva, c.tipo, c.fecha, c.hora_inicio, c.hora_fin
     FROM reservas r
     JOIN clases c ON c.id = r.clase_id
     WHERE r.usuario_id = ?
     ORDER BY c.fecha DESC, c.hora_inicio DESC"
);
$stmt->execute([$id]);
$reservas = $stmt->fetchAll();

admin_header('Historial de ' . $cliente['nombre'], $usuario, 'usuarios');
admin_flash_render();
?>

<a href="usuarios.php" class="text-sm font-bold text-ink/50 hover:text-ink">&larr; Volver a usuarios</a>

<div class="mt-4 mb-8 rounded-2xl bg-white border border-ink/10 p-6">
  <p class="font-display uppercase text-lg text-ink"><?= htmlspecialchars($cliente['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
  <p class="text-sm text-ink/60"><?= htmlspecialchars($cliente['email'], ENT_QUOTES, 'UTF-8') ?></p>
  <p class="text-xs text-ink/40 mt-1">Alta: <?= htmlspecialchars(substr($cliente['fecha_alta'], 0, 10), ENT_QUOTES, 'UTF-8') ?></p>

  <div id="paquete" class="mt-5 pt-5 border-t border-ink/10">
    <p class="text-sm font-bold text-ink/70 mb-2">Paquete / tarifa</p>
    <?php if ($cupo !== null): ?>
      <p class="text-sm text-ink/70 mb-3">Te quedan <strong><?= (int) $cupo['disponibles'] ?></strong> de <?= (int) $cupo['cuota'] ?> sesiones disponibles esta semana.</p>
    <?php elseif ($paqueteActual !== null): ?>
      <p class="text-sm text-ink/70 mb-3">Paquete ilimitado, sin control de cupo.</p>
    <?php else: ?>
      <p class="text-sm text-ink/50 mb-3">Sin paquete asignado.</p>
    <?php endif; ?>
    <form method="post" action="usuario-paquete.php" class="flex flex-wrap items-center gap-2">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
      <select name="paquete_id" class="rounded-lg border border-ink/15 px-3 py-2 text-sm">
        <option value="" <?= $cliente['paquete_id'] === null ? 'selected' : '' ?>>— Sin paquete —</option>
        <?php foreach ($paquetes as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= (int) ($cliente['paquete_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?><?= $p['sesiones_por_semana'] !== null ? ' (' . (int) $p['sesiones_por_semana'] . '/semana)' : ' (ilimitada)' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary !py-2 !px-4 text-xs">Guardar</button>
    </form>
  </div>
</div>

<div class="rounded-2xl bg-white border border-ink/10 overflow-hidden overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-ink/5 text-left">
      <tr>
        <th class="px-4 py-3 font-bold text-ink/60">Clase</th>
        <th class="px-4 py-3 font-bold text-ink/60">Estado</th>
        <th class="px-4 py-3 font-bold text-ink/60">Reservado el</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($reservas)): ?>
        <tr><td colspan="3" class="px-4 py-6 text-center text-ink/50">Este cliente todavía no tiene reservas.</td></tr>
      <?php endif; ?>
      <?php foreach ($reservas as $r): ?>
        <tr class="border-t border-ink/5">
          <td class="px-4 py-3">
            <?= badge_tipo_clase($r['tipo']) ?>
            <span class="text-ink/60 ml-2"><?= htmlspecialchars($r['fecha'], ENT_QUOTES, 'UTF-8') ?>, <?= substr($r['hora_inicio'], 0, 5) ?>–<?= substr($r['hora_fin'], 0, 5) ?></span>
          </td>
          <td class="px-4 py-3">
            <?= badge_estado_reserva($r['estado']) ?>
            <?php if (!empty($r['motivo_cancelacion'])): ?>
              <div class="text-xs text-ink/50 mt-1"><?= htmlspecialchars($r['motivo_cancelacion'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
          </td>
          <td class="px-4 py-3 text-ink/50 text-xs"><?= htmlspecialchars($r['fecha_reserva'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
