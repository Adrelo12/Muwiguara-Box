<?php
/**
 * Listado de clientes (no se listan otros admins aquí). Dar de baja no
 * borra la fila — solo pone activo=0 (así no se pierde su historial de
 * reservas, y si el admin se equivoca puede reactivar sin más). La baja
 * en sí (con el aviso de reservas futuras) vive en usuario-baja.php;
 * aquí solo hay enlaces hacia allí y hacia la reactivación directa.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$filtroEstado = (string) ($_GET['estado'] ?? 'todos');
if (!in_array($filtroEstado, ['todos', 'activos', 'inactivos'], true)) {
    $filtroEstado = 'todos';
}

$condicion = '';
if ($filtroEstado === 'activos') {
    $condicion = 'AND usuarios.activo = 1';
} elseif ($filtroEstado === 'inactivos') {
    $condicion = 'AND usuarios.activo = 0';
}

// Búsqueda por nombre o email: sin límite de antigüedad ni de estado propio
// (se combina con el filtro Todos/Activos/Inactivos de arriba, que por
// defecto es "Todos") — así un cliente dado de baja hace años sigue
// apareciendo al buscarlo por nombre.
$busqueda = trim((string) ($_GET['q'] ?? ''));
$condicionBusqueda = '';
$params = [];
if ($busqueda !== '') {
    $condicionBusqueda = 'AND (usuarios.nombre LIKE ? OR usuarios.email LIKE ?)';
    $like = '%' . $busqueda . '%';
    $params = [$like, $like];
}

$stmt = $pdo->prepare(
    "SELECT usuarios.id, usuarios.nombre, usuarios.email, usuarios.fecha_alta, usuarios.activo,
        usuarios.solicitud_eliminacion, usuarios.fecha_asignacion_paquete,
        p.nombre AS paquete_nombre, p.sesiones_por_semana,
        (SELECT COUNT(*) FROM reservas WHERE usuario_id = usuarios.id) AS total_reservas
     FROM usuarios
     LEFT JOIN paquetes p ON p.id = usuarios.paquete_id
     WHERE usuarios.rol = 'cliente' $condicion $condicionBusqueda
     ORDER BY usuarios.solicitud_eliminacion IS NULL, usuarios.fecha_alta DESC"
);
$stmt->execute($params);
$clientes = $stmt->fetchAll();
$hoy = date('Y-m-d');

admin_header('Usuarios', $usuario, 'usuarios');
admin_flash_render();
?>

<div class="flex flex-wrap items-center justify-between gap-4 mb-4">
  <div class="flex gap-2">
    <?php foreach (['todos' => 'Todos', 'activos' => 'Activos', 'inactivos' => 'Inactivos'] as $valor => $etiqueta): ?>
      <a
        href="?estado=<?= $valor ?>&q=<?= urlencode($busqueda) ?>"
        class="px-4 py-2 rounded-full border text-xs font-bold uppercase tracking-widish transition-colors <?= $filtroEstado === $valor ? 'bg-ink text-white border-ink' : 'bg-white text-ink/60 border-ink/15' ?>"
      ><?= $etiqueta ?></a>
    <?php endforeach; ?>
  </div>
  <a href="usuario-form.php" class="btn btn-primary !py-2 !px-4 text-xs">+ Nuevo cliente</a>
</div>

<form method="get" class="flex flex-wrap items-center gap-2 mb-6">
  <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">
  <input
    type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
    placeholder="Buscar por nombre o email… (incluye inactivos)"
    class="w-72 max-w-full rounded-lg border border-ink/15 px-3 py-2 text-sm"
  >
  <button type="submit" class="btn btn-outline !text-ink !border-ink/20 !py-2 !px-4 text-xs">Buscar</button>
  <?php if ($busqueda !== ''): ?>
    <a href="?estado=<?= $filtroEstado ?>" class="text-xs font-bold text-ink/50 hover:text-ink">Limpiar búsqueda</a>
  <?php endif; ?>
</form>

<div class="rounded-2xl bg-white border border-ink/10 overflow-hidden overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-ink/5 text-left">
      <tr>
        <th class="px-4 py-3 font-bold text-ink/60">Nombre</th>
        <th class="px-4 py-3 font-bold text-ink/60">Email</th>
        <th class="px-4 py-3 font-bold text-ink/60">Alta</th>
        <th class="px-4 py-3 font-bold text-ink/60">Estado</th>
        <th class="px-4 py-3 font-bold text-ink/60">Paquete</th>
        <th class="px-4 py-3 font-bold text-ink/60"></th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($clientes)): ?>
        <tr><td colspan="6" class="px-4 py-6 text-center text-ink/50">No hay clientes que coincidan<?= $busqueda !== '' ? ' con "' . htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') . '"' : ' con este filtro' ?>.</td></tr>
      <?php endif; ?>
      <?php foreach ($clientes as $c): ?>
        <tr class="border-t border-ink/5">
          <td class="px-4 py-3 font-semibold text-ink"><?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
          <td class="px-4 py-3 text-ink/70"><?= htmlspecialchars($c['email'], ENT_QUOTES, 'UTF-8') ?></td>
          <td class="px-4 py-3 text-ink/50 text-xs"><?= htmlspecialchars(substr($c['fecha_alta'], 0, 10), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="px-4 py-3">
            <?php if ((int) $c['activo'] === 1): ?>
              <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-hyrox/20 text-ink">Activo</span>
            <?php else: ?>
              <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-ink/10 text-ink/70">Inactivo</span>
            <?php endif; ?>
            <?php if ($c['solicitud_eliminacion'] !== null): ?>
              <span class="inline-block mt-1 px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700" title="Solicitado el <?= htmlspecialchars($c['solicitud_eliminacion'], ENT_QUOTES, 'UTF-8') ?>">⚠ Baja RGPD solicitada</span>
            <?php endif; ?>
          </td>
          <td class="px-4 py-3 text-xs text-ink/70">
            <?php if ($c['paquete_nombre'] === null): ?>
              <a href="usuario-detalle.php?id=<?= (int) $c['id'] ?>#paquete" class="font-bold text-brand-600 hover:text-brand-700">Asignar paquete</a>
            <?php else: ?>
              <div class="font-semibold text-ink">
                <a href="usuario-detalle.php?id=<?= (int) $c['id'] ?>#paquete" class="hover:text-brand-600" title="Cambiar paquete"><?= htmlspecialchars($c['paquete_nombre'], ENT_QUOTES, 'UTF-8') ?></a>
              </div>
              <?php if ($c['sesiones_por_semana'] === null): ?>
                <div class="text-ink/40">Ilimitado</div>
              <?php else:
                $cupo = cupo_semanal_paquete($pdo, (int) $c['id'], (int) $c['sesiones_por_semana'], $c['fecha_asignacion_paquete'], $hoy);
              ?>
                <div class="text-ink/40"><?= (int) $cupo['disponibles'] ?>/<?= (int) $cupo['cuota'] ?> esta semana</div>
              <?php endif; ?>
              <a href="usuario-detalle.php?id=<?= (int) $c['id'] ?>#paquete" class="text-ink/40 hover:text-brand-600">Cambiar</a>
            <?php endif; ?>
          </td>
          <td class="px-4 py-3 text-right whitespace-nowrap">
            <a href="usuario-detalle.php?id=<?= (int) $c['id'] ?>" class="text-xs font-bold text-ink/60 hover:text-ink">Ver historial (<?= (int) $c['total_reservas'] ?>)</a>
            <?php if ((int) $c['activo'] === 1): ?>
              <a href="usuario-baja.php?id=<?= (int) $c['id'] ?>" class="ml-3 text-xs font-bold text-red-600 hover:text-red-800">Dar de baja</a>
            <?php else: ?>
              <form method="post" action="usuario-reactivar.php" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button type="submit" class="ml-3 text-xs font-bold text-brand-600 hover:text-brand-700">Reactivar</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
