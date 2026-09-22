<?php
/**
 * Crea el primer usuario admin. Se ejecuta UNA VEZ, a mano, desde la
 * terminal — nunca desde el navegador.
 *
 * Por qué es un script de CLI y no una página web con contraseña maestra
 * o algo así: un script que solo puede ejecutarse desde la línea de
 * comandos del propio servidor no tiene ninguna URL a la que nadie pueda
 * llegar desde fuera. Es una superficie de ataque que directamente no
 * existe, en vez de una que hay que acordarse de cerrar después.
 * Como red de seguridad adicional, el script también se niega a
 * ejecutarse si por error acaba corriendo bajo un servidor web.
 *
 * Uso:
 *   php php/setup/create-admin.php
 *   (te pedirá nombre, email y contraseña por teclado)
 *
 * o pasando los datos directamente como argumentos:
 *   php php/setup/create-admin.php "Nombre Admin" admin@mugiwarabox.es "unaContraseñaSegura123"
 *
 * Cuando termines, borra este archivo o al menos el acceso de escritura
 * al servidor de producción — ya ha cumplido su función.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde la línea de comandos.');
}

require_once __DIR__ . '/../db.php';

function leer_linea(string $prompt): string
{
    echo $prompt;
    $linea = fgets(STDIN);
    return trim($linea === false ? '' : $linea);
}

$args = $argv;
array_shift($args); // quita el nombre del script

$nombre = $args[0] ?? leer_linea('Nombre del admin: ');
$email = $args[1] ?? leer_linea('Email del admin: ');
$password = $args[2] ?? leer_linea('Contraseña (se verá en texto plano, es solo para este alta): ');

if ($nombre === '' || $email === '' || $password === '') {
    fwrite(STDERR, "Nombre, email y contraseña son obligatorios.\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "El email '$email' no es válido.\n");
    exit(1);
}

if (mb_strlen($password) < 8) {
    fwrite(STDERR, "La contraseña debe tener al menos 8 caracteres.\n");
    exit(1);
}

$pdo = get_pdo();

$stmt = $pdo->prepare('SELECT id, rol FROM usuarios WHERE email = ?');
$stmt->execute([$email]);
$existente = $stmt->fetch();

if ($existente !== false) {
    fwrite(STDERR, "Ya existe un usuario con ese email (rol actual: {$existente['rol']}).\n");
    fwrite(STDERR, "Si quieres convertirlo en admin, hazlo con una consulta UPDATE manual en lugar de con este script.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare(
    "INSERT INTO usuarios (nombre, email, password_hash, rol, activo) VALUES (?, ?, ?, 'admin', 1)"
);
$stmt->execute([$nombre, $email, $hash]);

echo "Admin creado correctamente (id " . $pdo->lastInsertId() . ").\n";
echo "Ya puedes borrar o proteger este script — no hace falta volver a ejecutarlo salvo que necesites otro admin.\n";
