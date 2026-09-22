<?php
/**
 * Genera de golpe las clases del horario semanal real del box (el mismo
 * que se muestra en la sección "Horarios" de la web pública, ver
 * assets/js/app.js -> SCHEDULE). No hay una única fuente de verdad
 * compartida entre el JS del frontend y este PHP del backend — si el
 * horario real cambia algún día, hay que actualizar los dos sitios a
 * mano. Se deja constancia aquí a propósito para que no se olvide.
 *
 * Antes de crear cada clase se comprueba que no exista ya una igual
 * (misma fecha + hora + tipo), para poder ejecutar esto varias veces
 * sin duplicar si el rango de fechas se solapa.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

// Aforo real por tipo de clase (no es el mismo para todas).
const AFORO_POR_TIPO = [
    'Wod' => 10,
    'Funcional' => 10,
    'Open Box' => 5,
    'Hybrid' => 5,
];
const DURACION_CLASE_MINUTOS = 60;

// Índice de día ISO-8601 (1=lunes ... 7=domingo), igual que DateTime::format('N').
$HORARIO_SEMANAL = [
    1 => [ // lunes
        '07:00' => ['Wod', 'Open Box', 'Hybrid'],
        '08:00' => ['Wod', 'Open Box'],
        '09:00' => ['Funcional', 'Open Box', 'Hybrid'],
        '10:00' => ['Wod', 'Open Box'],
        '11:00' => ['Funcional', 'Open Box', 'Hybrid'],
        '12:00' => ['Open Box'],
        '13:00' => ['Wod', 'Open Box', 'Hybrid'],
        '14:30' => ['Wod', 'Open Box'],
        '16:00' => ['Wod', 'Open Box', 'Hybrid'],
        '17:00' => ['Wod', 'Open Box'],
        '18:00' => ['Wod', 'Funcional', 'Open Box', 'Hybrid'],
        '19:00' => ['Wod', 'Funcional', 'Open Box'],
        '20:00' => ['Wod', 'Open Box'],
        '21:00' => ['Wod', 'Funcional', 'Open Box', 'Hybrid'],
    ],
    3 => [], // miércoles (igual que lunes, se copia más abajo)
    4 => [], // jueves (igual que lunes, se copia más abajo)
    2 => [ // martes (excepción: sin Funcional a las 21:00)
        '07:00' => ['Wod', 'Open Box', 'Hybrid'],
        '08:00' => ['Wod', 'Open Box'],
        '09:00' => ['Funcional', 'Open Box', 'Hybrid'],
        '10:00' => ['Wod', 'Open Box'],
        '11:00' => ['Funcional', 'Open Box', 'Hybrid'],
        '12:00' => ['Open Box'],
        '13:00' => ['Wod', 'Open Box', 'Hybrid'],
        '14:30' => ['Wod', 'Open Box'],
        '16:00' => ['Wod', 'Open Box', 'Hybrid'],
        '17:00' => ['Wod', 'Open Box'],
        '18:00' => ['Wod', 'Funcional', 'Open Box', 'Hybrid'],
        '19:00' => ['Wod', 'Funcional', 'Open Box'],
        '20:00' => ['Wod', 'Open Box'],
        '21:00' => ['Wod', 'Open Box', 'Hybrid'],
    ],
    5 => [ // viernes (excepciones: sin Funcional a las 19:00 y a las 21:00)
        '07:00' => ['Wod', 'Open Box', 'Hybrid'],
        '08:00' => ['Wod', 'Open Box'],
        '09:00' => ['Funcional', 'Open Box', 'Hybrid'],
        '10:00' => ['Wod', 'Open Box'],
        '11:00' => ['Funcional', 'Open Box', 'Hybrid'],
        '12:00' => ['Open Box'],
        '13:00' => ['Wod', 'Open Box', 'Hybrid'],
        '14:30' => ['Wod', 'Open Box'],
        '16:00' => ['Wod', 'Open Box', 'Hybrid'],
        '17:00' => ['Wod', 'Open Box'],
        '18:00' => ['Wod', 'Funcional', 'Open Box', 'Hybrid'],
        '19:00' => ['Wod', 'Open Box'],
        '20:00' => ['Wod', 'Open Box'],
        '21:00' => ['Wod', 'Open Box', 'Hybrid'],
    ],
    6 => [ // sábado (horario reducido)
        '09:00' => ['Wod', 'Open Box'],
        '10:00' => ['Open Box'],
        '10:30' => ['Wod'],
        '11:00' => ['Open Box'],
    ],
    7 => [], // domingo: cerrado
];
$HORARIO_SEMANAL[3] = $HORARIO_SEMANAL[1]; // miércoles = lunes
$HORARIO_SEMANAL[4] = $HORARIO_SEMANAL[1]; // jueves = lunes

$hoy = new DateTime('today');
$proximoLunes = (clone $hoy)->modify('monday this week');
if ($proximoLunes < $hoy) {
    $proximoLunes->modify('+7 days');
}

$fechaInicio = $proximoLunes->format('Y-m-d');
$semanas = 4;
$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $fechaInicio = (string) ($_POST['fecha_inicio'] ?? $fechaInicio);
    $semanas = max(1, min(26, (int) ($_POST['semanas'] ?? 4)));

    $existeStmt = $pdo->prepare('SELECT id FROM clases WHERE fecha = ? AND hora_inicio = ? AND tipo = ?');
    $insertStmt = $pdo->prepare(
        'INSERT INTO clases (tipo, fecha, hora_inicio, hora_fin, aforo_maximo) VALUES (?, ?, ?, ?, ?)'
    );

    $creadas = 0;
    $omitidas = 0;
    $inicio = new DateTime($fechaInicio);

    for ($semana = 0; $semana < $semanas; $semana++) {
        for ($diaIso = 1; $diaIso <= 7; $diaIso++) {
            $slots = $HORARIO_SEMANAL[$diaIso] ?? [];
            if (empty($slots)) {
                continue; // domingo, o día sin horario definido
            }

            $fecha = (clone $inicio)->modify('+' . $semana . ' weeks');
            $fecha->modify('+' . ($diaIso - 1) . ' days');
            $fechaStr = $fecha->format('Y-m-d');

            foreach ($slots as $horaInicio => $tipos) {
                $horaFin = (new DateTime($horaInicio))->modify('+' . DURACION_CLASE_MINUTOS . ' minutes')->format('H:i');

                foreach ($tipos as $tipo) {
                    $existeStmt->execute([$fechaStr, $horaInicio, $tipo]);
                    if ($existeStmt->fetch() !== false) {
                        $omitidas++;
                        continue;
                    }
                    $insertStmt->execute([$tipo, $fechaStr, $horaInicio, $horaFin, AFORO_POR_TIPO[$tipo]]);
                    $creadas++;
                }
            }
        }
    }

    $resultado = ['creadas' => $creadas, 'omitidas' => $omitidas];
}

admin_header('Generar horario semanal', $usuario, 'clases');
?>

<div class="max-w-xl">
  <p class="text-sm text-ink/60 mb-6">
    Crea de golpe las clases del horario real del box (Lunes a Sábado, todos los tipos) para
    varias semanas seguidas, empezando en la fecha que elijas. Si ya existe una clase igual
    (misma fecha, hora y tipo) no se duplica.
  </p>

  <?php if ($resultado !== null): ?>
    <div class="rounded-xl bg-hyrox/10 border border-hyrox/30 px-4 py-3 mb-6 text-sm font-semibold text-ink">
      <?= (int) $resultado['creadas'] ?> clases creadas.
      <?php if ($resultado['omitidas'] > 0): ?>
        <?= (int) $resultado['omitidas'] ?> ya existían y se omitieron.
      <?php endif; ?>
      <a href="clases.php" class="underline">Ver listado &rarr;</a>
    </div>
  <?php endif; ?>

  <form method="post" class="rounded-2xl bg-white border border-ink/10 p-6 space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Fecha de inicio (idealmente un lunes)</label>
      <input type="date" name="fecha_inicio" value="<?= htmlspecialchars($fechaInicio, ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
    </div>
    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Número de semanas</label>
      <input type="number" name="semanas" min="1" max="26" value="<?= (int) $semanas ?>" class="w-24 rounded-lg border border-ink/15 px-3 py-2.5" />
    </div>
    <div class="flex items-center gap-3 pt-2">
      <button type="submit" class="btn btn-primary">Generar</button>
      <a href="clases.php" class="text-sm font-bold text-ink/50 hover:text-ink">Volver</a>
    </div>
  </form>
</div>

<?php admin_footer(); ?>
