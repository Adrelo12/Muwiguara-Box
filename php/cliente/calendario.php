<?php
/**
 * Calendario de clases disponibles para apuntarse. Selector de día
 * (próximos 14 días reales, no un día de la semana abstracto) + filtro
 * por tipo, y la fila de "cuadraditos" de aforo en cada clase.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role(['cliente', 'admin']);
$pdo = get_pdo();

$tiposValidos = ['Wod', 'Funcional', 'Open Box', 'Hybrid'];
$filtroTipo = trim((string) ($_GET['tipo'] ?? ''));
if (!in_array($filtroTipo, $tiposValidos, true)) {
    $filtroTipo = '';
}

$fechaSeleccionada = (string) ($_GET['fecha'] ?? date('Y-m-d'));
if (!DateTime::createFromFormat('Y-m-d', $fechaSeleccionada)) {
    $fechaSeleccionada = date('Y-m-d');
}

$dias = [];
$cursor = new DateTime('today');
$formateadorDia = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
for ($i = 0; $i < 14; $i++) {
    $dias[] = [
        'fecha' => $cursor->format('Y-m-d'),
        'etiqueta' => $formateadorDia[(int) $cursor->format('w')] . ' ' . $cursor->format('d'),
    ];
    $cursor->modify('+1 day');
}

$condiciones = ['c.fecha = ?'];
$parametros = [$fechaSeleccionada];
if ($filtroTipo !== '') {
    $condiciones[] = 'c.tipo = ?';
    $parametros[] = $filtroTipo;
}

$stmt = $pdo->prepare(
    "SELECT c.id, c.tipo, c.fecha, c.hora_inicio, c.hora_fin, c.aforo_maximo, co.nombre AS coach_nombre
     FROM clases c
     LEFT JOIN coaches co ON co.id = c.coach_id
     WHERE " . implode(' AND ', $condiciones) . "
     ORDER BY c.hora_inicio ASC, c.tipo ASC"
);
$stmt->execute($parametros);
$clases = $stmt->fetchAll();

$idsClases = array_column($clases, 'id');
$reservasPorClase = [];
$miReservaPorClase = [];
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

    $stmt = $pdo->prepare(
        "SELECT clase_id, estado FROM reservas
         WHERE usuario_id = ? AND clase_id IN ($marcadores) AND estado != 'cancelada'"
    );
    $stmt->execute([$usuario['id'], ...$idsClases]);
    foreach ($stmt->fetchAll() as $fila) {
        $miReservaPorClase[(int) $fila['clase_id']] = $fila['estado'];
    }
}

cliente_header('Calendario de clases', $usuario, 'calendario');
cliente_flash_render();
?>

<div class="flex justify-end mb-2"><?= leyenda_competidor() ?></div>

<!-- Selector de día -->
<div class="flex gap-2 overflow-x-auto pb-2 mb-4">
  <?php foreach ($dias as $d): ?>
    <a
      href="?fecha=<?= $d['fecha'] ?><?= $filtroTipo !== '' ? '&tipo=' . urlencode($filtroTipo) : '' ?>"
      class="shrink-0 px-4 py-2 rounded-full text-sm font-bold transition-colors <?= $d['fecha'] === $fechaSeleccionada ? 'bg-brand-500 text-ink' : 'bg-white border border-ink/10 text-ink/70 hover:border-brand-500' ?>"
    ><?= $d['etiqueta'] ?></a>
  <?php endforeach; ?>
</div>

<!-- Filtro por tipo -->
<div class="flex flex-wrap gap-2 mb-8">
  <a href="?fecha=<?= $fechaSeleccionada ?>" class="px-3 py-1.5 rounded-full text-xs font-bold border <?= $filtroTipo === '' ? 'bg-ink text-white border-ink' : 'bg-white text-ink/60 border-ink/15' ?>">Todas</a>
  <?php foreach ($tiposValidos as $t): ?>
    <a href="?fecha=<?= $fechaSeleccionada ?>&tipo=<?= urlencode($t) ?>" class="px-3 py-1.5 rounded-full text-xs font-bold border <?= $filtroTipo === $t ? 'bg-ink text-white border-ink' : 'bg-white text-ink/60 border-ink/15' ?>"><?= $t ?></a>
  <?php endforeach; ?>
</div>

<div class="space-y-4">
  <?php if (empty($clases)): ?>
    <div class="rounded-2xl bg-white border border-ink/10 p-8 text-center text-ink/50">
      No hay clases programadas ese día<?= $filtroTipo !== '' ? ' para el tipo ' . htmlspecialchars($filtroTipo, ENT_QUOTES, 'UTF-8') : '' ?>.
    </div>
  <?php endif; ?>

  <?php foreach ($clases as $c): ?>
    <?php
      $reservasActivas = $reservasPorClase[$c['id']] ?? [];
      $aforoMaximo = (int) $c['aforo_maximo'];
      $confirmadas = count($reservasActivas);
      $libres = max(0, $aforoMaximo - $confirmadas);
      $completa = $confirmadas >= $aforoMaximo;
      $miEstado = $miReservaPorClase[$c['id']] ?? null;
      // El admin puede reservar cualquier semana futura sin esta restricción
      // (es una regla para clientes, no para la gestión del box).
      $semanaAbierta = $usuario['rol'] === 'admin' || reserva_semana_abierta($c['fecha']);
    ?>
    <div class="rounded-2xl bg-white border border-ink/10 p-5 flex flex-col sm:flex-row sm:items-center gap-4">
      <div class="sm:w-48 shrink-0">
        <?= badge_tipo_clase($c['tipo']) ?>
        <p class="mt-2 font-display text-lg text-ink"><?= substr($c['hora_inicio'], 0, 5) ?>–<?= substr($c['hora_fin'], 0, 5) ?></p>
        <p class="text-xs text-ink/50">Coach: <?= htmlspecialchars($c['coach_nombre'] ?? 'sin asignar', ENT_QUOTES, 'UTF-8') ?></p>
      </div>

      <div class="flex-1">
        <?= render_aforo_squares($aforoMaximo, $reservasActivas) ?>
        <p class="mt-2 text-xs font-bold <?= $completa ? 'text-red-600' : 'text-ink/50' ?>">
          <?= $confirmadas ?>/<?= $aforoMaximo ?> plazas
          — <?= $completa ? 'completa' : $libres . ' libre' . ($libres === 1 ? '' : 's') ?>
        </p>
      </div>

      <div class="sm:w-40 shrink-0 text-right">
        <?php if ($miEstado === 'confirmada'): ?>
          <?= badge_estado_reserva('confirmada') ?>
          <form method="post" action="reserva-cancelar.php" class="mt-2" onsubmit="return confirm('¿Cancelar tu plaza en esta clase?');">
            <?= csrf_field() ?>
            <input type="hidden" name="clase_id" value="<?= (int) $c['id'] ?>">
            <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-800">Cancelar</button>
          </form>
        <?php elseif (!$semanaAbierta): ?>
          <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-ink/10 text-ink/50" title="<?= htmlspecialchars(mensaje_apertura_semana($c['fecha']), ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars(etiqueta_apertura_semana($c['fecha']), ENT_QUOTES, 'UTF-8') ?>
          </span>
        <?php elseif ($completa): ?>
          <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-ink/10 text-ink/50">Completa</span>
        <?php else: ?>
          <form method="post" action="reserva-crear.php">
            <?= csrf_field() ?>
            <input type="hidden" name="clase_id" value="<?= (int) $c['id'] ?>">
            <button type="submit" class="btn btn-primary !py-2 !px-4 text-xs">Apuntarme</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php cliente_footer(); ?>
