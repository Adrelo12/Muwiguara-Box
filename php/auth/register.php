<?php
/**
 * Registro público. Todo el que se registra aquí entra siempre como
 * rol='cliente' — el rol nunca viene del formulario ni de ningún dato
 * que controle el usuario, está fijado en el propio INSERT. El primer
 * admin se crea aparte con php/setup/create-admin.php (ver README).
 */

declare(strict_types=1);

require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/session-check.php';

// Si ya hay sesión iniciada, no tiene sentido volver a registrarse.
if (current_user() !== null) {
    header('Location: ../../index.html');
    exit;
}

$errores = [];
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errores['general'] = 'Sesión caducada, recarga la página e inténtalo de nuevo.';
    } else {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');
        $aceptaPrivacidad = isset($_POST['acepta_privacidad']);

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'Introduce tu nombre.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = 'Introduce un email válido.';
        }
        if (mb_strlen($password) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($password !== $password2) {
            $errores['password2'] = 'Las contraseñas no coinciden.';
        }
        // Validado también aquí, no solo con el atributo "required" del
        // checkbox: alguien podría forzar el POST sin marcarlo.
        if (!$aceptaPrivacidad) {
            $errores['privacidad'] = 'Debes aceptar la política de privacidad para crear una cuenta.';
        }

        if (empty($errores)) {
            $pdo = get_pdo();

            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch() !== false) {
                // Mensaje deliberadamente genérico en el campo email: no
                // decimos "ese email ya existe" para no confirmar a un
                // atacante qué emails están registrados en el sistema.
                $errores['email'] = 'No se ha podido registrar ese email. Si ya tienes cuenta, inicia sesión.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $pdo->prepare(
                    'INSERT INTO usuarios (nombre, email, password_hash, rol, activo) VALUES (?, ?, ?, \'cliente\', 1)'
                );
                $stmt->execute([$nombre, $email, $hash]);

                $usuarioId = (int) $pdo->lastInsertId();

                // Login automático tras registrarse.
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuarioId;
                $_SESSION['usuario_nombre'] = $nombre;
                $_SESSION['usuario_email'] = $email;
                $_SESSION['usuario_rol'] = 'cliente';

                header('Location: ../cliente/index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Crear cuenta | Mugiwara Box</title>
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
      <h1 class="font-display uppercase text-2xl text-white mb-1">Crear cuenta</h1>
      <p class="text-sm text-white/50 mb-6">Regístrate para reservar tus clases.</p>

      <?php if (!empty($errores['general'])): ?>
        <p class="mb-4 text-sm font-semibold text-red-400"><?= htmlspecialchars($errores['general'], ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <form method="post" novalidate class="space-y-4">
        <?= csrf_field() ?>

        <div>
          <label for="nombre" class="block text-sm font-bold text-white/80 mb-1.5">Nombre</label>
          <input
            type="text" id="nombre" name="nombre" required maxlength="100"
            value="<?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>"
            class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
          />
          <?php if (!empty($errores['nombre'])): ?>
            <p class="mt-1 text-xs font-semibold text-red-400"><?= htmlspecialchars($errores['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
        </div>

        <div>
          <label for="email" class="block text-sm font-bold text-white/80 mb-1.5">Email</label>
          <input
            type="email" id="email" name="email" required
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
            class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
          />
          <?php if (!empty($errores['email'])): ?>
            <p class="mt-1 text-xs font-semibold text-red-400"><?= htmlspecialchars($errores['email'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
        </div>

        <div>
          <label for="password" class="block text-sm font-bold text-white/80 mb-1.5">Contraseña</label>
          <input
            type="password" id="password" name="password" required minlength="8"
            class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
          />
          <?php if (!empty($errores['password'])): ?>
            <p class="mt-1 text-xs font-semibold text-red-400"><?= htmlspecialchars($errores['password'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
        </div>

        <div>
          <label for="password2" class="block text-sm font-bold text-white/80 mb-1.5">Repite la contraseña</label>
          <input
            type="password" id="password2" name="password2" required minlength="8"
            class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
          />
          <?php if (!empty($errores['password2'])): ?>
            <p class="mt-1 text-xs font-semibold text-red-400"><?= htmlspecialchars($errores['password2'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
        </div>

        <div class="flex items-start gap-3">
          <input
            type="checkbox" id="acepta_privacidad" name="acepta_privacidad" required
            class="mt-1 w-4 h-4 rounded border-white/30 bg-ink text-brand-500 focus:ring-2 focus:ring-brand-500 focus:ring-offset-0"
          />
          <label for="acepta_privacidad" class="text-sm text-white/70">
            He leído y acepto la
            <a href="../../legal/politica-privacidad.html" target="_blank" rel="noopener" class="font-bold text-white underline hover:text-brand-500 transition-colors">Política de Privacidad</a>.
          </label>
        </div>
        <?php if (!empty($errores['privacidad'])): ?>
          <p class="text-xs font-semibold text-red-400"><?= htmlspecialchars($errores['privacidad'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary w-full mt-2">Crear cuenta</button>
      </form>

      <p class="mt-6 text-center text-sm text-white/50">
        ¿Ya tienes cuenta? <a href="login.php" class="font-bold text-white hover:text-brand-500 transition-colors">Inicia sesión</a>
      </p>
    </div>
  </div>

</body>
</html>
