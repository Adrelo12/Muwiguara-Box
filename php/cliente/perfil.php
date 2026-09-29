<?php
/**
 * Edición básica de perfil: nombre y email. Cambiar el email actualiza
 * también la sesión activa para que el resto del dashboard lo refleje
 * al momento.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role(['cliente', 'admin']);
$pdo = get_pdo();

$stmt = $pdo->prepare('SELECT nombre, email, solicitud_eliminacion FROM usuarios WHERE id = ?');
$stmt->execute([$usuario['id']]);
$datos = $stmt->fetch();

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errores['general'] = 'Sesión caducada, recarga la página e inténtalo de nuevo.';
    } else {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $datos['nombre'] = $nombre;
        $datos['email'] = $email;

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'Introduce tu nombre.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = 'Introduce un email válido.';
        }

        if (empty($errores)) {
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? AND id != ?');
            $stmt->execute([$email, $usuario['id']]);
            if ($stmt->fetch() !== false) {
                $errores['email'] = 'Ese email ya lo usa otra cuenta.';
            } else {
                $pdo->prepare('UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?')
                    ->execute([$nombre, $email, $usuario['id']]);
                $_SESSION['usuario_nombre'] = $nombre;
                $_SESSION['usuario_email'] = $email;
                cliente_flash_set('ok', 'Perfil actualizado.');
                header('Location: perfil.php');
                exit;
            }
        }
    }
}

cliente_header('Mi perfil', $usuario, 'perfil');
cliente_flash_render();
?>

<div class="max-w-md">
  <?php if (!empty($errores['general'])): ?>
    <p class="mb-4 text-sm font-semibold text-red-600"><?= htmlspecialchars($errores['general'], ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>

  <form method="post" class="rounded-2xl bg-white border border-ink/10 p-6 space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Nombre</label>
      <input type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars($datos['nombre'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
      <?php if (!empty($errores['nombre'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['nombre'] ?></p><?php endif; ?>
    </div>
    <div>
      <label class="block text-sm font-bold text-ink/70 mb-1.5">Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($datos['email'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
      <?php if (!empty($errores['email'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['email'] ?></p><?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Guardar cambios</button>
  </form>

  <div class="mt-8 rounded-2xl bg-white border border-red-200 p-6">
    <h2 class="font-display uppercase text-base text-ink mb-2">Zona de peligro</h2>
    <?php if ($datos['solicitud_eliminacion'] !== null): ?>
      <p class="text-sm text-ink/60">
        Ya has solicitado eliminar tu cuenta (<?= htmlspecialchars(substr($datos['solicitud_eliminacion'], 0, 10), ENT_QUOTES, 'UTF-8') ?>).
        El equipo del box la revisará y eliminará tus datos en breve.
      </p>
    <?php else: ?>
      <p class="text-sm text-ink/60 mb-4">
        Puedes solicitar la eliminación de tu cuenta y tus datos personales (derecho de supresión).
        No se borra nada al instante: el equipo del box revisa la solicitud y gestiona el borrado real,
        respetando cualquier obligación legal pendiente (por ejemplo, una reserva muy reciente).
      </p>
      <form method="post" action="solicitar-eliminacion.php" onsubmit="return confirm('¿Solicitar la eliminación de tu cuenta? El equipo del box revisará la solicitud.');">
        <?= csrf_field() ?>
        <button type="submit" class="text-sm font-bold text-red-600 hover:text-red-800">Eliminar mi cuenta</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php cliente_footer(); ?>
