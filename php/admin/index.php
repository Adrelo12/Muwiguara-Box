<?php
/**
 * Dashboard del admin: resumen rápido del estado del box (reservas
 * confirmadas hoy, clientes activos) y de las próximas clases con su
 * ocupación. Ya no hay cola de aprobación — las reservas se confirman
 * solas al crearse, ver php/cliente/reserva-crear.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$stmtReservasHoy = $pdo->prepare(
    "SELECT COUNT(*) FROM reservas r JOIN clases c ON c.id = r.clase_id
     WHERE r.estado = 'confirmada' AND c.fecha = CURDATE()"
);
$stmtReservasHoy->execute();
$reservasHoy = (int) $stmtReservasHoy->fetchColumn();

$clientesActivos = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente' AND activo = 1")->fetchColumn();

$proximasClases = $pdo->query(
    "SELECT
        c.id, c.tipo, c.fecha, c.hora_inicio, c.hora_fin, c.aforo_maximo,
        co.nombre AS coach_nombre,
        SUM(CASE WHEN r.estado = 'confirmada' THEN 1 ELSE 0 END) AS confirmadas
     FROM clases c
     LEFT JOIN coaches co ON co.id = c.coach_id
     LEFT JOIN reservas r ON r.clase_id = c.id
     WHERE c.fecha >= CURDATE()
     GROUP BY c.id
     ORDER BY c.fecha ASC, c.hora_inicio ASC
     LIMIT 10"
)->fetchAll();

// Reservas (nombre + estado) de esas clases, en una sola consulta, para
// poder pintar los cuadraditos mini sin N+1.
$idsClases = array_column($proximasClases, 'id');
$reservasPorClase = [];
if ($idsClases !== []) {
    $marcadores = implode(',', array_fill(0, count($idsClases), '?'));
    $stmt = $pdo->prepare(
        "SELECT r.clase_id, r.estado, u.nombre, u.foto_perfil, p.categoria
         FROM reservas r
         JOIN usuarios u ON u.id = r.usuario_id
         LEFT JOIN paquetes p ON p.id = u.paquete_id
         WHERE r.clase_id IN ($marcadores) AND r.estado != 'cancelada'"
    );
    $stmt->execute($idsClases);
    $reservasPorClase = agrupar_reservas_por_clase($stmt->fetchAll());
}

admin_header('Dashboard', $usuario, 'dashboard');
admin_flash_render();
?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-10">
  <a href="reservas.php" class="rounded-2xl bg-white border border-ink/10 p-6 hover:border-brand-500 transition-colors">
    <p class="text-xs font-bold uppercase tracking-widish text-ink/50">Reservas confirmadas hoy</p>
    <p class="mt-2 font-display text-4xl text-ink"><?= $reservasHoy ?></p>
    <p class="mt-1 text-sm text-brand-600 font-semibold">Ver reservas &rarr;</p>
  </a>
  <div class="rounded-2xl bg-white border border-ink/10 p-6">
    <p class="text-xs font-bold uppercase tracking-widish text-ink/50">Clientes activos</p>
    <p class="mt-2 font-display text-4xl text-ink"><?= $clientesActivos ?></p>
  </div>
</div>

<div class="flex items-center justify-between mb-4">
  <h2 class="font-display uppercase text-lg text-ink">Próximas clases</h2>
  <div class="flex items-center gap-4">
    <?= leyenda_competidor() ?>
    <a href="clases.php" class="text-sm font-bold text-brand-600 hover:text-brand-700">Ver todas &rarr;</a>
  </div>
</div>

<div class="rounded-2xl bg-white border border-ink/10 overflow-hidden">
  <table class="w-full text-sm">
    <thead class="bg-ink/5 text-left">
      <tr>
        <th class="px-4 py-3 font-bold text-ink/60">Fecha</th>
        <th class="px-4 py-3 font-bold text-ink/60">Hora</th>
        <th class="px-4 py-3 font-bold text-ink/60">Tipo</th>
        <th class="px-4 py-3 font-bold text-ink/60">Coach</th>
        <th class="px-4 py-3 font-bold text-ink/60">Aforo</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($proximasClases)): ?>
        <tr><td colspan="5" class="px-4 py-6 text-center text-ink/50">No hay clases programadas todavía. <a href="generar-horario.php" class="font-bold text-brand-600">Generar horario</a>.</td></tr>
      <?php endif; ?>
      <?php foreach ($proximasClases as $clase): ?>
        <tr class="border-t border-ink/5">
          <td class="px-4 py-3"><?= htmlspecialchars($clase['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
          <td class="px-4 py-3"><?= substr($clase['hora_inicio'], 0, 5) ?>–<?= substr($clase['hora_fin'], 0, 5) ?></td>
          <td class="px-4 py-3"><?= badge_tipo_clase($clase['tipo']) ?></td>
          <td class="px-4 py-3 text-ink/70"><?= htmlspecialchars($clase['coach_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
          <td class="px-4 py-3"><?= render_aforo_squares((int) $clase['aforo_maximo'], $reservasPorClase[(int) $clase['id']] ?? [], true) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
