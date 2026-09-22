<?php
/**
 * Login. El mensaje de error es siempre el mismo genérico tanto si el
 * email no existe como si la contraseña es incorrecta — distinguir los
 * dos casos ("ese email no existe" vs "contraseña incorrecta") le regala
 * a un atacante una forma barata de averiguar qué emails están
 * registrados (enumeración de usuarios).
 */

declare(strict_types=1);

require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/session-check.php';

if (current_user() !== null) {
    header('Location: ../../index.html');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Sesión caducada, recarga la página e inténtalo de nuevo.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = get_pdo()->prepare('SELECT id, nombre, email, password_hash, rol, activo FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario === false || !password_verify($password, $usuario['password_hash'])) {
            $error = 'Email o contraseña incorrectos.';
        } elseif ((int) $usuario['activo'] !== 1) {
            $error = 'Esta cuenta está desactivada. Contacta con el box.';
        } else {
            // session_regenerate_id(true) cambia el ID de sesión (y borra
            // el fichero de sesión anterior) justo al autenticar. Evita
            // "session fixation": si alguien hubiera fijado de antemano un
            // ID de sesión concreto para la víctima, ese ID deja de servir
            // en el momento en que se hace login.
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_rol'] = $usuario['rol'];

            header('Location: ' . ($usuario['rol'] === 'admin' ? '../admin/index.php' : '../cliente/index.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Iniciar sesión | Mugiwara Box</title>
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
      <h1 class="font-display uppercase text-2xl text-white mb-1">Iniciar sesión</h1>
      <p class="text-sm text-white/50 mb-6">Accede a tu zona de socio.</p>

      <?php if ($error !== ''): ?>
        <p class="mb-4 text-sm font-semibold text-red-400"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <form method="post" novalidate class="space-y-4">
        <?= csrf_field() ?>

        <div>
          <label for="email" class="block text-sm font-bold text-white/80 mb-1.5">Email</label>
          <input
            type="email" id="email" name="email" required
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
            class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
          />
        </div>

        <div>
          <label for="password" class="block text-sm font-bold text-white/80 mb-1.5">Contraseña</label>
          <input
            type="password" id="password" name="password" required
            class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
          />
        </div>

        <div class="text-right">
          <a href="forgot-password.php" class="text-xs font-semibold text-white/50 hover:text-white transition-colors">¿Olvidaste tu contraseña?</a>
        </div>

        <button type="submit" class="btn btn-primary w-full mt-2">Entrar</button>
      </form>

      <p class="mt-6 text-center text-sm text-white/50">
        ¿No tienes cuenta? <a href="register.php" class="font-bold text-white hover:text-brand-500 transition-colors">Regístrate</a>
      </p>
    </div>
  </div>

</body>
</html>
