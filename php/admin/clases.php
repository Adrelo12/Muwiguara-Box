<?php
/**
 * Listado de clases organizado por día (mismo patrón de tabs que
 * php/cliente/calendario.php: próximos 14 días reales, con un punto que
 * marca "hoy" independiente del día seleccionado) y, dentro de cada día,
 * agrupadas por franja horaria con las clases de esa hora en fila
 * horizontal — igual criterio que la sección Horarios de la web pública.
 * Sustituye a la tabla plana anterior (fecha repetida en cada fila, todos
 * los días mezclados), que no dejaba ver "qué hay hoy" de un vistazo.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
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
$hoy = date('Y-m-d');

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
    "SELECT
        c.id, c.tipo, c.fecha, c.hora_inicio, c.hora_fin, c.aforo_maximo,
        co.nombre AS coach_nombre,
        SUM(CASE WHEN r.estado = 'confirmada' THEN 1 ELSE 0 END) AS confirmadas
     FROM clases c
     LEFT JOIN coaches co ON co.id = c.coach_id
     LEFT JOIN reservas r ON r.clase_id = c.id
     WHERE " . implode(' AND ', $condiciones) . "
     GROUP BY c.id
     ORDER BY c.hora_inicio ASC, c.tipo ASC"
);
$stmt->execute($parametros);
$clases = $stmt->fetchAll();

$idsClases = array_column($clases, 'id');
$reservasPorClase = [];
if ($idsClases !== []) {
    $marcadores = implode(',', array_fill(0, count($idsClases), '?'));
    $stmt = $pdo->prepare(
        "SELECT r.clase_id, r.estado, u.nombre, u.foto_perfil, p.categoria
         FROM reservas r
         JOIN usuarios u ON u.id = r.usuario_id
         LEFT JOIN paquetes p ON p.id = u.paquete_id
         WHERE r.clase_id IN ($marcadores) AND r.estado = 'confirmada'"
    );
    $stmt->execute($idsClases);
    $reservasPorClase = agrupar_reservas_por_clase($stmt->fetchAll());
}

// Agrupa las clases del día por hora de inicio, para pintar cada franja
// como una fila horizontal de tarjetas (en vez de una tabla plana).
$porFranja = [];
foreach ($clases as $clase) {
    $porFranja[$clase['hora_inicio']][] = $clase;
}
ksort($porFranja);

function admin_clases_query(string $fecha, string $tipo): string
{
    $params = ['fecha' => $fecha];
    if ($tipo !== '') {
        $params['tipo'] = $tipo;
    }
    return '?' . http_build_query($params);
}

admin_header('Clases', $usuario, 'clases');
admin_flash_render();
?>

<div class="flex justify-end mb-2"><?= leyenda_competidor() ?></div>

<!-- Selector de día: próximos 14 días reales, con punto de "hoy"
     independiente del resaltado de "seleccionado" (mismo patrón que
     php/cliente/calendario.php). -->
<div class="flex gap-2 overflow-x-auto pb-2 mb-4">
  <?php foreach ($dias as $d): ?>
    <a
      href="<?= admin_clases_query($d['fecha'], $filtroTipo) ?>"
      class="shrink-0 min-h-11 px-4 py-2 rounded-full text-sm font-bold transition-colors flex flex-col items-center justify-center gap-1 <?= $d['fecha'] === $fechaSeleccionada ? 'bg-brand-500 text-ink' : 'bg-white border border-ink/10 text-ink/70 hover:border-brand-500' ?>"
    >
      <span><?= $d['etiqueta'] ?></span>
      <?php if ($d['fecha'] === $hoy): ?>
        <span class="w-1.5 h-1.5 rounded-full <?= $d['fecha'] === $fechaSeleccionada ? 'bg-ink' : 'bg-hyrox' ?>" aria-hidden="true"></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <form method="get" class="flex flex-wrap items-end gap-3">
    <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaSeleccionada, ENT_QUOTES, 'UTF-8') ?>">
    <div>
      <label class="block text-xs font-bold text-ink/50 mb-1">Tipo</label>
      <select name="tipo" class="rounded-lg border border-ink/15 px-3 py-2 text-sm">
        <option value="">Todos</option>
        <?php foreach ($tiposValidos as $t): ?>
          <option value="<?= $t ?>" <?= $filtroTipo === $t ? 'selected' : '' ?>><?= $t ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary !py-2 !px-4 text-xs">Filtrar</button>
    <?php if ($filtroTipo !== ''): ?>
      <a href="<?= admin_clases_query($fechaSeleccionada, '') ?>" class="text-xs font-bold text-ink/50 hover:text-ink">Quitar filtro</a>
    <?php endif; ?>
  </form>

  <div class="flex gap-2">
    <a href="generar-horario.php" class="btn btn-outline !text-ink !border-ink/20 !py-2 !px-4 text-xs">Generar horario semanal</a>
    <a href="clase-form.php" class="btn btn-primary !py-2 !px-4 text-xs">+ Nueva clase</a>
  </div>
</div>

<?php if (empty($porFranja)): ?>
  <div class="rounded-2xl bg-white border border-ink/10 p-8 text-center text-ink/50">
    No hay clases programadas ese día<?= $filtroTipo !== '' ? ' para el tipo ' . htmlspecialchars($filtroTipo, ENT_QUOTES, 'UTF-8') : '' ?>.
  </div>
<?php else: ?>
  <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-5">
    <?php foreach ($porFranja as $hora => $clasesFranja): ?>
      <div class="rounded-2xl bg-white border border-ink/10 p-4">
        <h3 class="font-display uppercase text-sm text-ink/60 mb-3"><?= substr($hora, 0, 5) ?></h3>
        <div class="flex flex-wrap gap-3">
          <?php foreach ($clasesFranja as $clase): ?>
            <div class="w-full sm:w-60 rounded-xl border border-ink/10 p-3 flex flex-col gap-2">
              <div class="flex items-center justify-between gap-2">
                <?= badge_tipo_clase($clase['tipo']) ?>
                <span class="text-xs text-ink/50 font-semibold whitespace-nowrap">
                  <?= substr($clase['hora_inicio'], 0, 5) ?>–<?= substr($clase['hora_fin'], 0, 5) ?>
                </span>
              </div>
              <p class="text-xs text-ink/60">Coach: <?= htmlspecialchars($clase['coach_nombre'] ?? 'sin asignar', ENT_QUOTES, 'UTF-8') ?></p>
              <?= render_aforo_squares((int) $clase['aforo_maximo'], $reservasPorClase[(int) $clase['id']] ?? [], true) ?>
              <div class="flex items-center gap-3 pt-2 mt-1 border-t border-ink/5">
                <a href="clase-form.php?id=<?= (int) $clase['id'] ?>" class="text-xs font-bold text-ink/60 hover:text-ink">Editar</a>
                <a href="clase-eliminar.php?id=<?= (int) $clase['id'] ?>" class="text-xs font-bold text-red-600 hover:text-red-800">Eliminar</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php admin_footer(); ?>
