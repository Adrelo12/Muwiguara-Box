<?php
/**
 * Confirmación antes de borrar una clase. La FK reservas->clases tiene
 * ON DELETE CASCADE (ver sql/schema.sql), así que borrar la clase borra
 * también sus reservas — por eso avisamos con el desglose exacto antes
 * de dejar confirmar.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT c.*, co.nombre AS coach_nombre FROM clases c LEFT JOIN coaches co ON co.id = c.coach_id WHERE c.id = ?'
);
$stmt->execute([$id]);
$clase = $stmt->fetch();

if ($clase === false) {
    admin_flash_set('error', 'Esa clase ya no existe.');
    header('Location: clases.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        admin_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
    } else {
        $pdo->prepare('DELETE FROM clases WHERE id = ?')->execute([$id]);
        admin_flash_set('ok', 'Clase eliminada.');
    }
    header('Location: clases.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT
        SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END) AS confirmadas,
        COUNT(*) AS total
     FROM reservas WHERE clase_id = ?"
);
$stmt->execute([$id]);
$reservas = $stmt->fetch();

admin_header('Eliminar clase', $usuario, 'clases');
?>

<div class="max-w-xl rounded-2xl bg-white border border-red-200 p-6">
  <h2 class="font-display uppercase text-lg text-ink mb-3">¿Eliminar esta clase?</h2>

  <div class="rounded-lg bg-ink/5 p-4 mb-4 text-sm">
    <p><?= badge_tipo_clase($clase['tipo']) ?> — <?= htmlspecialchars($clase['fecha'], ENT_QUOTES, 'UTF-8') ?>, <?= substr($clase['hora_inicio'], 0, 5) ?>–<?= substr($clase['hora_fin'], 0, 5) ?></p>
    <p class="mt-1 text-ink/60">Coach: <?= htmlspecialchars($clase['coach_nombre'] ?? 'sin asignar', ENT_QUOTES, 'UTF-8') ?> · Aforo: <?= (int) $clase['aforo_maximo'] ?></p>
  </div>

  <?php if ((int) $reservas['total'] > 0): ?>
    <p class="text-sm font-semibold text-red-700 mb-4">
      Esta clase tiene <?= (int) $reservas['total'] ?> reserva(s) (<?= (int) $reservas['confirmadas'] ?> confirmada(s)).
      Al eliminar la clase, <strong>esas reservas se eliminarán también</strong> — los clientes dejarán de verlas en su historial.
    </p>
  <?php else: ?>
    <p class="text-sm text-ink/60 mb-4">Esta clase no tiene ninguna reserva asociada.</p>
  <?php endif; ?>

  <form method="post" class="flex items-center gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <button type="submit" class="btn btn-primary !bg-red-600 hover:!bg-red-700">Sí, eliminar definitivamente</button>
    <a href="clases.php" class="text-sm font-bold text-ink/50 hover:text-ink">Cancelar</a>
  </form>
</div>

<?php admin_footer(); ?>
