<?php
/**
 * Segundo paso de la recuperación: valida el token de la URL (comparando
 * el hash, nunca el token en claro) y permite fijar una contraseña
 * nueva si el token existe, no ha caducado y no se ha usado ya.
 */

declare(strict_types=1);

require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';

function buscar_reset_valido(PDO $pdo, string $token): array|false
{
    $tokenHash = hash('sha256', $token);
    $stmt = $pdo->prepare(
        'SELECT id, usuario_id FROM password_resets
         WHERE token_hash = ? AND usado = 0 AND expira_en > NOW()'
    );
    $stmt->execute([$tokenHash]);
    return $stmt->fetch();
}

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$pdo = get_pdo();
$reset = $token !== '' ? buscar_reset_valido($pdo, $token) : false;

$error = '';
$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Sesión caducada, recarga la página e inténtalo de nuevo.';
    } elseif ($reset === false) {
        $error = 'Este enlace no es válido o ha caducado. Solicita uno nuevo.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');

        if (mb_strlen($password) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($password !== $password2) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);

            $pdo->beginTransaction();
            $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')
                ->execute([$hash, $reset['usuario_id']]);
            $pdo->prepare('UPDATE password_resets SET usado = 1 WHERE id = ?')
                ->execute([$reset['id']]);
            $pdo->commit();

            $exito = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Restablecer contraseña | Mugiwara Box</title>
  <meta name="robots" content="noindex, nofollow" />
  <link rel="icon" type="image/png" href="../../assets/img/icons/logo-black-transparent.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="../../assets/js/tailwind-config.js"></script>
  <link rel="stylesheet" href="../../assets/css/style.css" />
</head>
<body class="bg-ink text-white antialiased min-h-screen flex items-center justify-center px-5 py-16">

  <div class="w-full max-w-md">
    <a href="../../index.html" class="flex items-center justify-center gap-3 mb-8">
      <img src="../../assets/img/icons/logo-white-transparent.png" alt="Mugiwara Box" class="h-11 w-11" />
      <span class="font-display text-lg tracking-widish text-white">MUGIWARA <span class="text-brand-500">BOX</span></span>
    </a>

    <div class="rounded-2xl bg-ink-soft border border-white/10 p-8">
      <h1 class="font-display uppercase text-2xl text-white mb-1">Nueva contraseña</h1>

      <?php if ($exito): ?>
        <p class="mt-4 text-sm font-semibold text-hyrox">Contraseña actualizada correctamente.</p>
        <a href="login.php" class="btn btn-primary w-full mt-6">Iniciar sesión</a>
      <?php elseif ($reset === false): ?>
        <p class="mt-4 text-sm font-semibold text-red-400">
          Este enlace no es válido o ha caducado.
        </p>
        <a href="forgot-password.php" class="btn btn-primary w-full mt-6">Solicitar uno nuevo</a>
      <?php else: ?>
        <?php if ($error !== ''): ?>
          <p class="mb-4 text-sm font-semibold text-red-400"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" novalidate class="space-y-4 mt-4">
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
          <div>
            <label for="password" class="block text-sm font-bold text-white/80 mb-1.5">Nueva contraseña</label>
            <input
              type="password" id="password" name="password" required minlength="8"
              class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
            />
          </div>
          <div>
            <label for="password2" class="block text-sm font-bold text-white/80 mb-1.5">Repite la contraseña</label>
            <input
              type="password" id="password2" name="password2" required minlength="8"
              class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
            />
          </div>
          <button type="submit" class="btn btn-primary w-full mt-2">Guardar contraseña</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

</body>
</html>
