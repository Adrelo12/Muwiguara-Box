<?php
/**
 * Plantilla de configuración — copia este archivo como config.php y rellena
 * tus valores reales. config.php está en .gitignore y no debe subirse nunca
 * al control de versiones (contiene la API key de Google y las credenciales
 * de envío de correo).
 */

return [
    // Google Cloud Console > APIs y servicios > Credenciales
    'google_places_api_key' => 'TU_API_KEY_AQUI',

    // ID del lugar en Google Maps/Business Profile
    'google_place_id' => 'TU_PLACE_ID_AQUI',

    // Cuánto tiempo se sirve la caché antes de volver a llamar a la API (segundos)
    'cache_ttl_seconds' => 86400, // 24 horas

    // Buzón donde llegan los mensajes del formulario de contacto
    'contact_to_email' => 'info@mugiwarabox.es',
    'contact_to_name' => 'Mugiwara Box',

    // Cuenta SMTP para enviar el correo (la del hosting, Gmail con contraseña
    // de aplicación, o un servicio como Brevo/SendGrid). En muchos hostings
    // compartidos coincide con el propio contact_to_email.
    'smtp_host' => 'TU_SMTP_HOST_AQUI',
    'smtp_port' => 587,
    'smtp_encryption' => 'tls', // 'tls' o 'ssl'
    'smtp_user' => 'TU_SMTP_USER_AQUI',
    'smtp_pass' => 'TU_SMTP_PASS_AQUI',
    'smtp_from_email' => 'info@mugiwarabox.es',
    'smtp_from_name' => 'Web Mugiwara Box',

    // Base de datos (sistema de usuarios/reservas). En XAMPP por defecto
    // el usuario es 'root' sin contraseña — cámbialo si tu MySQL/MariaDB
    // tiene otra configuración, y desde luego en producción.
    'db_host' => 'localhost',
    'db_name' => 'mugiwara_box',
    'db_user' => 'root',
    'db_pass' => '',
];
