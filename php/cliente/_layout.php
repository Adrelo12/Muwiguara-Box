<?php
/**
 * Cabecera y pie compartidos del dashboard de cliente. Mismo patrón que
 * php/admin/_layout.php (funciones que imprimen HTML, nada más).
 */

declare(strict_types=1);

require_once __DIR__ . '/../ui-helpers.php';

function cliente_header(string $titulo, array $usuario, string $activo = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> | Mugiwara Box</title>
  <meta name="robots" content="noindex, nofollow" />
  <link rel="icon" type="image/png" href="../../assets/img/icons/logo-black-transparent.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="../../assets/js/tailwind-config.js"></script>
  <?php
  // Cache-busting automático: la versión es la fecha de modificación del
  // propio archivo, así que cambia sola cada vez que se edita style.css
  // sin tener que acordarse de subir un número a mano — y evita que el
  // navegador siga sirviendo una copia vieja cacheada de la hoja de
  // estilos (nos pasó justo eso con la insignia de competidor).
  $versionEstilos = filemtime(__DIR__ . '/../../assets/css/style.css');
  ?>
  <link rel="stylesheet" href="../../assets/css/style.css?v=<?= $versionEstilos ?>" />
</head>
<body class="bg-paper text-ink antialiased min-h-screen">

  <header class="bg-ink border-b border-white/10">
    <div class="mx-auto max-w-5xl px-5 flex items-center justify-between h-16">
      <div class="flex items-center gap-8">
        <a href="index.php" class="flex items-center gap-2">
          <img src="../../assets/img/icons/logo-white-transparent.png" alt="Mugiwara Box" class="h-8 w-8" />
          <span class="font-display text-sm tracking-widish text-white hidden sm:inline">MUGIWARA <span class="text-brand-500">BOX</span></span>
        </a>
        <nav class="flex items-center gap-6 text-sm font-semibold">
          <a href="index.php" class="<?= $activo === 'reservas' ? 'text-white' : 'text-white/50 hover:text-white' ?> transition-colors">Mis reservas</a>
          <a href="calendario.php" class="<?= $activo === 'calendario' ? 'text-white' : 'text-white/50 hover:text-white' ?> transition-colors">Calendario</a>
          <a href="perfil.php" class="<?= $activo === 'perfil' ? 'text-white' : 'text-white/50 hover:text-white' ?> transition-colors">Mi perfil</a>
        </nav>
      </div>
      <div class="flex items-center gap-4 text-sm">
        <span class="text-white/50 hidden md:inline"><?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
        <a href="../../index.html" class="text-white/50 hover:text-white transition-colors">Ver web</a>
        <a href="../auth/logout.php" class="text-white/50 hover:text-white transition-colors">Salir</a>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-5xl px-5 py-10">
    <h1 class="font-display uppercase text-2xl text-ink mb-6"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
    <?php
}

function cliente_footer(): void
{
    ?>
  </main>
</body>
</html>
    <?php
}

function cliente_flash_set(string $tipo, string $mensaje): void
{
    $_SESSION['cliente_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function cliente_flash_render(): void
{
    if (empty($_SESSION['cliente_flash'])) {
        return;
    }
    $flash = $_SESSION['cliente_flash'];
    unset($_SESSION['cliente_flash']);

    $clases = $flash['tipo'] === 'error'
        ? 'bg-red-50 border-red-200 text-red-700'
        : 'bg-hyrox/10 border-hyrox/30 text-ink';

    echo '<div class="rounded-xl border ' . $clases . ' px-4 py-3 mb-6 text-sm font-semibold">'
        . htmlspecialchars($flash['mensaje'], ENT_QUOTES, 'UTF-8') . '</div>';
}
