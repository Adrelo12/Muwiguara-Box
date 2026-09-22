<?php
/**
 * Procesa el formulario de contacto: valida en servidor (nunca confiar solo
 * en la validación del navegador), descarta spam por honeypot, y envía el
 * mensaje por SMTP vía PHPMailer usando las credenciales de config/config.php.
 *
 * El remitente (From) es siempre nuestra propia cuenta SMTP, nunca el email
 * que escribe el visitante — eso evita spoofing/inyección de cabeceras. La
 * dirección del visitante va en Reply-To, que es lo que hace que "Responder"
 * en el cliente de correo funcione como se espera.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/PHPMailer/Exception.php';
require __DIR__ . '/PHPMailer/PHPMailer.php';
require __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

// Honeypot: campo oculto vía CSS que un humano nunca rellena. Si viene con
// contenido, es un bot — fingimos éxito sin enviar nada ni delatar el filtro.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    respond(['ok' => true]);
}

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$telefono = trim((string) ($_POST['telefono'] ?? ''));
$mensaje = trim((string) ($_POST['mensaje'] ?? ''));
$privacidadRaw = (string) ($_POST['privacidad'] ?? '');
$privacidad = in_array($privacidadRaw, ['on', '1', 'true'], true);

$errors = [];

if ($nombre === '' || mb_strlen($nombre) > 100) {
    $errors['nombre'] = 'Introduce tu nombre.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Introduce un email válido.';
}
if ($telefono !== '' && !preg_match('/^[0-9+()\s.-]{6,20}$/', $telefono)) {
    $errors['telefono'] = 'Introduce un teléfono válido (o déjalo en blanco).';
}
if ($mensaje === '' || mb_strlen($mensaje) > 3000) {
    $errors['mensaje'] = 'Escribe tu mensaje (máximo 3000 caracteres).';
}
if (!$privacidad) {
    $errors['privacidad'] = 'Debes aceptar la política de privacidad.';
}

if ($errors !== []) {
    respond(['ok' => false, 'errors' => $errors], 422);
}

$configPath = __DIR__ . '/../config/config.php';
$config = is_file($configPath) ? require $configPath : [];

foreach (['smtp_host', 'smtp_user', 'smtp_pass', 'contact_to_email'] as $key) {
    $value = (string) ($config[$key] ?? '');
    if ($value === '' || str_starts_with($value, 'TU_')) {
        respond([
            'ok' => false,
            'error' => 'not_configured',
            'message' => 'Faltan credenciales SMTP en config/config.php.',
        ], 500);
    }
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = $config['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp_user'];
    $mail->Password = $config['smtp_pass'];
    $mail->SMTPSecure = $config['smtp_encryption'] ?? 'tls';
    $mail->Port = (int) ($config['smtp_port'] ?? 587);
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($config['smtp_from_email'], $config['smtp_from_name'] ?? 'Web Mugiwara Box');
    $mail->addAddress($config['contact_to_email'], $config['contact_to_name'] ?? '');
    $mail->addReplyTo($email, $nombre);

    $mail->Subject = 'Nuevo mensaje desde la web — ' . $nombre;
    $mail->isHTML(true);
    $mail->Body = sprintf(
        '<p><strong>Nombre:</strong> %1$s</p><p><strong>Email:</strong> %2$s</p><p><strong>Teléfono:</strong> %3$s</p><p><strong>Mensaje:</strong><br>%4$s</p>',
        htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($telefono !== '' ? $telefono : '—', ENT_QUOTES, 'UTF-8'),
        nl2br(htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'))
    );
    $mail->AltBody = "Nombre: $nombre\nEmail: $email\nTeléfono: " . ($telefono !== '' ? $telefono : '—') . "\n\nMensaje:\n$mensaje";

    $mail->send();
    respond(['ok' => true]);
} catch (PHPMailerException $e) {
    error_log('contact.php: fallo al enviar correo: ' . $mail->ErrorInfo);
    respond(['ok' => false, 'error' => 'send_failed'], 502);
}
