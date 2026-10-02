<?php
/**
 * Alta manual de un cliente por el admin (para quien se apunta en persona
 * sin pasar por el registro público). Siempre crea rol='cliente',
 * activo=1 — igual que el registro público, el rol no es un campo del
 * formulario, está fijado en el propio INSERT.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role('admin');
$pdo = get_pdo();

$paquetes = $pdo->query('SELECT id, nombre, sesiones_por_semana FROM paquetes ORDER BY id')->fetchAll();

$errores = [];
$nombre = '';
$email = '';
$paqueteId = null;
$creado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errores['general'] = 'Sesión caducada, recarga la página e inténtalo de nuevo.';
    } else {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $paqueteIdRaw = (string) ($_POST['paquete_id'] ?? '');
        $paqueteId = $paqueteIdRaw !== '' ? (int) $paqueteIdRaw : null;

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'Introduce el nombre del cliente.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = 'Introduce un email válido.';
        }
        if (mb_strlen($password) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if ($paqueteId !== null && !in_array($paqueteId, array_column($paquetes, 'id'), true)) {
            $errores['paquete'] = 'Ese paquete no existe.';
        }

        if (empty($errores)) {
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch() !== false) {
                $errores['email'] = 'Ya existe una cuenta con ese email.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare(
                    "INSERT INTO usuarios (nombre, email, password_hash, rol, activo, paquete_id, fecha_asignacion_paquete)
                     VALUES (?, ?, ?, 'cliente', 1, ?, ?)"
                )->execute([
                    $nombre,
                    $email,
                    $hash,
                    $paqueteId,
                    $paqueteId !== null ? date('Y-m-d H:i:s') : null,
                ]);

                // Mostramos la contraseña UNA sola vez, en esta respuesta —
                // no se guarda en ningún sitio en texto plano ni se vuelve
                // a mostrar después. El admin tiene que copiarla ahora.
                $creado = ['nombre' => $nombre, 'email' => $email, 'password' => $password];
            }
        }
    }
}

admin_header('Nuevo cliente', $usuario, 'usuarios');
?>

<div class="max-w-md">
  <?php if ($creado !== null): ?>
    <div class="rounded-2xl bg-hyrox/10 border border-hyrox/30 p-6">
      <h2 class="font-display uppercase text-lg text-ink mb-3">Cliente creado</h2>
      <p class="text-sm text-ink/70 mb-4">
        Apunta estos datos y dáselos al cliente ahora — la contraseña no se volverá a mostrar.
        Puede cambiarla más adelante desde "¿Olvidaste tu contraseña?" en el login.
      </p>
      <div class="rounded-lg bg-white border border-ink/10 p-4 text-sm space-y-1 font-mono">
        <p><strong class="font-sans">Nombre:</strong> <?= htmlspecialchars($creado['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong class="font-sans">Email:</strong> <?= htmlspecialchars($creado['email'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong class="font-sans">Contraseña:</strong> <?= htmlspecialchars($creado['password'], ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <div class="flex items-center gap-3 mt-6">
        <a href="usuario-form.php" class="btn btn-primary">Crear otro</a>
        <a href="usuarios.php" class="text-sm font-bold text-ink/50 hover:text-ink">Volver a Usuarios</a>
      </div>
    </div>
  <?php else: ?>
    <?php if (!empty($errores['general'])): ?>
      <p class="mb-4 text-sm font-semibold text-red-600"><?= htmlspecialchars($errores['general'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" class="rounded-2xl bg-white border border-ink/10 p-6 space-y-4">
      <?= csrf_field() ?>

      <div>
        <label class="block text-sm font-bold text-ink/70 mb-1.5">Nombre</label>
        <input type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
        <?php if (!empty($errores['nombre'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['nombre'] ?></p><?php endif; ?>
      </div>

      <div>
        <label class="block text-sm font-bold text-ink/70 mb-1.5">Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-ink/15 px-3 py-2.5" />
        <?php if (!empty($errores['email'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['email'] ?></p><?php endif; ?>
      </div>

      <div>
        <label class="block text-sm font-bold text-ink/70 mb-1.5">Contraseña inicial</label>
        <div class="flex gap-2">
          <input type="text" name="password" id="campo-password" minlength="8" class="w-full rounded-lg border border-ink/15 px-3 py-2.5 font-mono" />
          <button type="button" onclick="document.getElementById('campo-password').value = Array.from(crypto.getRandomValues(new Uint8Array(9))).map(b => 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'[b % 56]).join('')" class="btn btn-outline !text-ink !border-ink/20 !py-2.5 !px-4 text-xs whitespace-nowrap">Generar</button>
        </div>
        <?php if (!empty($errores['password'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['password'] ?></p><?php endif; ?>
        <p class="mt-1 text-xs text-ink/40">Visible en texto para poder dictársela al cliente en persona. Mínimo 8 caracteres.</p>
      </div>

      <div>
        <label class="block text-sm font-bold text-ink/70 mb-1.5">Paquete</label>
        <select name="paquete_id" class="w-full rounded-lg border border-ink/15 px-3 py-2.5">
          <option value="" <?= $paqueteId === null ? 'selected' : '' ?>>— Sin asignar —</option>
          <?php foreach ($paquetes as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= $paqueteId === (int) $p['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?><?= $p['sesiones_por_semana'] !== null ? ' (' . (int) $p['sesiones_por_semana'] . '/semana)' : ' (ilimitada)' ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errores['paquete'])): ?><p class="mt-1 text-xs font-semibold text-red-600"><?= $errores['paquete'] ?></p><?php endif; ?>
      </div>

      <div class="flex items-center gap-3 pt-2">
        <button type="submit" class="btn btn-primary">Crear cliente</button>
        <a href="usuarios.php" class="text-sm font-bold text-ink/50 hover:text-ink">Cancelar</a>
      </div>
    </form>
  <?php endif; ?>
</div>

<?php admin_footer(); ?>
