<?php
/**
 * Recuperación de contraseña — flujo básico (Fase 1).
 *
 * Todavía no hay envío de email real conectado aquí (el proyecto ya
 * tiene PHPMailer configurado para el formulario de contacto de la web
 * pública; conectarlo a este flujo es trabajo de una fase posterior).
 * Mientras tanto, el enlace de recuperación se muestra directamente en
 * pantalla, dejando claro que es un modo de desarrollo.
 *
 * Da igual que el email exista o no en la base de datos: respondemos
 * siempre con el mismo mensaje, para no revelar qué emails están
 * registrados (misma razón que en login.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';

$enlaceDev = null;
$enviado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $email = trim((string) ($_POST['email'] ?? ''));
    $enviado = true;

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? AND activo = 1');
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario !== false) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expira = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');

            $stmt = $pdo->prepare(
                'INSERT INTO password_resets (usuario_id, token_hash, expira_en) VALUES (?, ?, ?)'
            );
            $stmt->execute([$usuario['id'], $tokenHash, $expira]);

            $enlaceDev = 'reset-password.php?token=' . urlencode($token);
        }
        // Si el usuario no existe, no hacemos nada más — mismo mensaje de
        // éxito genérico se muestra igualmente.
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Recuperar contraseña | Mugiwara Box</title>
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
      <h1 class="font-display uppercase text-2xl text-white mb-1">Recuperar contraseña</h1>
      <p class="text-sm text-white/50 mb-6">Te enviaremos un enlace para elegir una nueva.</p>

      <?php if ($enviado): ?>
        <p class="mb-4 text-sm font-semibold text-hyrox">
          Si ese email está registrado, recibirás un enlace para restablecer tu contraseña.
        </p>
        <?php if ($enlaceDev !== null): ?>
          <div class="rounded-xl bg-brand-500/10 border border-brand-500/30 p-4 mb-4 text-sm text-white/80">
            <strong class="text-brand-500">Modo desarrollo:</strong> el envío de email aún no está conectado
            en esta fase, así que aquí tienes el enlace directamente para poder probarlo:
            <a href="<?= htmlspecialchars($enlaceDev, ENT_QUOTES, 'UTF-8') ?>" class="block mt-2 font-bold text-white underline break-all">
              <?= htmlspecialchars($enlaceDev, ENT_QUOTES, 'UTF-8') ?>
            </a>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <form method="post" novalidate class="space-y-4">
        <?= csrf_field() ?>
        <div>
          <label for="email" class="block text-sm font-bold text-white/80 mb-1.5">Email</label>
          <input
            type="email" id="email" name="email" required
            class="w-full rounded-xl border border-white/15 bg-ink px-4 py-3 text-white placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
          />
        </div>
        <button type="submit" class="btn btn-primary w-full mt-2">Enviar enlace</button>
      </form>

      <p class="mt-6 text-center text-sm text-white/50">
        <a href="login.php" class="font-bold text-white hover:text-brand-500 transition-colors">Volver a iniciar sesión</a>
      </p>
    </div>
  </div>

</body>
</html>
