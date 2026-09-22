<?php
/**
 * Crear o editar una clase.
 *
 * Al crear (sin ?id), se puede marcar "repetir cada semana" para
 * generar varias filas independientes de golpe (misma hora/tipo/aforo/
 * coach, una fecha por semana). Cada fila creada así es una clase
 * normal y corriente después: se edita o se borra suelta, sin ningún
 * vínculo especial con las demás de su tanda.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$tiposValidos = ['Wod', 'Funcional', 'Open Box', 'Hybrid'];
$coaches = $pdo->query('SELECT id, nombre FROM coaches ORDER BY nombre')->fetchAll();

$idEditar = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$esEdicion = $idEditar !== null && $idEditar > 0;

// Aforo real por tipo (mismo mapa que generar-horario.php) — se usa como
// valor por defecto al elegir un tipo en el formulario; el admin puede
// cambiarlo a mano igualmente.
const AFORO_POR_TIPO = [
    'Wod' => 10,
    'Funcional' => 10,
    'Open Box' => 5,
    'Hybrid' => 5,
];

$clase = [
    'tipo' => 'Wod',
    'fecha' => '',
    'hora_inicio' => '',
    'hora_fin' => '',
    'aforo_maximo' => AFORO_POR_TIPO['Wod'],
    'coach_id' => '',
];
$repetir = false;
$semanas = 8;
$errores = [];

if ($esEdicion && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM clases WHERE id = ?');
    $stmt->execute([$idEditar]);
    $fila = $stmt->fetch();
    if ($fila === false) {
        admin_flash_set('error', 'Esa clase ya no existe.');
        header('Location: clases.php');
        exit;
    }
    $clase = $fila;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errores['general'] = 'Sesión caducada, recarga la página e inténtalo de nuevo.';
    } else {
        $clase['tipo'] = (string) ($_POST['tipo'] ?? '');
        $clase['fecha'] = (string) ($_POST['fecha'] ?? '');
        $clase['hora_inicio'] = (string) ($_POST['hora_inicio'] ?? '');
        $clase['hora_fin'] = (string) ($_POST['hora_fin'] ?? '');
        $clase['aforo_maximo'] = (int) ($_POST['aforo_maximo'] ?? 0);
        $coachIdRaw = trim((string) ($_POST['coach_id'] ?? ''));
        $clase['coach_id'] = $coachIdRaw === '' ? null : (int) $coachIdRaw;
        $repetir = !$esEdicion && !empty($_POST['repetir']);
        $semanas = max(1, min(52, (int) ($_POST['semanas'] ?? 1)));

        if (!in_array($clase['tipo'], $tiposValidos, true)) {
            $errores['tipo'] = 'Elige un tipo de clase válido.';
        }
        if ($clase['fecha'] === '' || !DateTime::createFromFormat('Y-m-d', $clase['fecha'])) {
            $errores['fecha'] = 'Introduce una fecha válida.';
        }
        if ($clase['hora_inicio'] === '' || $clase['hora_fin'] === '') {
            $errores['hora'] = 'Introduce hora de inicio y fin.';
        } elseif ($clase['hora_inicio'] >= $clase['hora_fin']) {
            $errores['hora'] = 'La hora de fin debe ser posterior a la de inicio.';
        }
        if ($clase['aforo_maximo'] < 1 || $clase['aforo_maximo'] > 200) {
            $errores['aforo_maximo'] = 'El aforo debe ser un número entre 1 y 200.';
        }

        if (empty($errores)) {
            if ($esEdicion) {
                $stmt = $pdo->prepare(
                    'UPDATE clases SET tipo = ?, fecha = ?, hora_inicio = ?, hora_fin = ?, aforo_maximo = ?, coach_id = ? WHERE id = ?'
                );
                $stmt->execute([
                    $clase['tipo'], $clase['fecha'], $clase['hora_inicio'], $clase['hora_fin'],
                    $clase['aforo_maximo'], $clase['coach_id'], $idEditar,
                ]);
                admin_flash_set('ok', 'Clase actualizada.');
            } else {
                $veces = $repetir ? $semanas : 1;
                $stmt = $pdo->prepare(
                    'INSERT INTO clases (tipo, fecha, hora_inicio, hora_fin, aforo_maximo, coach_id) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $fecha = new DateTime($clase['fecha']);
                for ($i = 0; $i < $veces; $i++) {
                    $stmt->execute([
                        $clase['tipo'], $fecha->format('Y-m-d'), $clase['hora_inicio'], $clase['hora_fin'],
                        $clase['aforo_maximo'], $clase['coach_id'],
                    ]);
                    $fecha->modify('+7 days');
                }
                admin_flash_set('ok', $veces > 1 ? "$veces clases creadas (una por semana)." : 'Clase creada.');
            }
            header('Location: clases.php');
            exit;
        }
    }
}

admin_header($esEdicion ? 'Editar clase' : 'Nueva clase', $usuario, 'clases');
?>

<div class="max-w-xl">
  <?php if (!empty($errores['general'])): ?>
    <p class="mb-4 text-sm font-semibold text-red-600"><?= htmlspecialchars($errores['general'], ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>

  <form method="post" class="rounded-2xl bg-white border border-ink/10 p-6 space-y-4">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?><input type="hidden" name="id" value="<?= (int) $idEditar ?>"><?php endif; ?>

    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Tipo</label>
      <select
        name="tipo"
        id="campo-tipo"
        class="w-full rounded-lg border border-ink/15 px-3 py-2.5"
        <?php if (!$esEdicion): ?>onchange="document.getElementById('campo-aforo').value = ({<?= implode(',', array_map(static fn($t) => "'$t':" . AFORO_POR_TIPO[$t], $tiposValidos)) ?>})[this.value]"<?php endif; ?>
      >
        <?php foreach ($tiposValidos as $t): ?>
          <option value="<?= $t ?>" <?= $clase['tipo'] === $t ? 'selected' : '' ?>><?= $t ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errores['tipo'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['tipo'] ?></p><?php endif; ?>
      <?php if (!$esEdicion): ?><p class="mt-1 text-xs text-ink/40">El aforo se rellena solo según el tipo — puedes cambiarlo a mano.</p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Fecha</label>
      <input type="date" name="fecha" value="<?= htmlspecialchars((string) $clase['fecha'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
      <?php if (!empty($errores['fecha'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['fecha'] ?></p><?php endif; ?>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-bold text-ink/70 mb-1.5">Hora inicio</label>
        <input type="time" name="hora_inicio" value="<?= htmlspecialchars(substr((string) $clase['hora_inicio'], 0, 5), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
      </div>
      <div>
        <label class="block text-sm font-bold text-ink/70 mb-1.5">Hora fin</label>
        <input type="time" name="hora_fin" value="<?= htmlspecialchars(substr((string) $clase['hora_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
      </div>
    </div>
    <?php if (!empty($errores['hora'])): ?><p class="-mt-2 text-xs font-semibold text-red-600"><?= $errores['hora'] ?></p><?php endif; ?>

    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Aforo máximo</label>
      <input type="number" name="aforo_maximo" id="campo-aforo" min="1" max="200" value="<?= (int) $clase['aforo_maximo'] ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
      <?php if (!empty($errores['aforo_maximo'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['aforo_maximo'] ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Coach (opcional)</label>
      <select name="coach_id" class="w-full rounded-lg border border-ink/15 px-3 py-2.5">
        <option value="">Sin asignar</option>
        <?php foreach ($coaches as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (string) $clase['coach_id'] === (string) $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php if (!$esEdicion): ?>
      <div class="rounded-lg bg-ink/5 p-4">
        <label class="flex items-center gap-2 text-sm font-bold text-ink/70">
          <input type="checkbox" name="repetir" value="1" <?= $repetir ? 'checked' : '' ?> onchange="document.getElementById('campo-semanas').classList.toggle('hidden', !this.checked)">
          Repetir esta clase cada semana
        </label>
        <div id="campo-semanas" class="mt-3 <?= $repetir ? '' : 'hidden' ?>">
          <label class="block text-xs font-bold text-ink/50 mb-1">Número de semanas</label>
          <input type="number" name="semanas" min="1" max="52" value="<?= (int) $semanas ?>" class="w-24 rounded-lg border border-ink/15 px-3 py-2" />
          <p class="mt-1 text-xs text-ink/50">Se crearán clases idénticas cada 7 días a partir de la fecha indicada.</p>
        </div>
      </div>
    <?php endif; ?>

    <div class="flex items-center gap-3 pt-2">
      <button type="submit" class="btn btn-primary">Guardar</button>
      <a href="clases.php" class="text-sm font-bold text-ink/50 hover:text-ink">Cancelar</a>
    </div>
  </form>
</div>

<?php admin_footer(); ?>
