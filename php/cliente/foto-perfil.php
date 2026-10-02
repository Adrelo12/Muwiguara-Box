<?php
/**
 * Subir o quitar la foto de perfil del cliente.
 *
 * La extensión del archivo (o el Content-Type que manda el navegador) no
 * demuestra nada — cualquiera puede renombrar un .php a .jpg. La única
 * comprobación que importa es el tipo MIME real detectado por contenido
 * (mime_real_de_imagen(), vía finfo_file()/getimagesize() — nunca el
 * nombre del archivo) y, sobre todo, conseguir decodificarlo de verdad
 * con GD (imagecreatefromjpeg/png/webp): si no es una imagen válida, GD
 * falla y nunca llega a guardarse nada en el servidor. Esto cubre .jfif
 * sin tratamiento especial: es JPEG real, así que su contenido se detecta
 * como image/jpeg igual que un .jpg o .jpeg.
 *
 * Redimensionamos siempre a 300x300 (recorte centrado, sin deformar) antes
 * de guardar, así que el límite de 2MB es solo para no perder tiempo
 * procesando subidas absurdas — el archivo final siempre pesa poco.
 *
 * La extensión GD puede faltar en el servidor (ej. desactivada en
 * php.ini) o estar compilada sin soporte para algún formato concreto
 * (WEBP en builds antiguos es lo más habitual). Sin comprobarlo antes,
 * llamar a una función de GD que no existe es un Fatal error que tira
 * toda la página abajo — por eso cada función de GD que usamos se
 * comprueba con extension_loaded()/function_exists() antes de llamarla, y
 * el resto del procesamiento va dentro de un try/catch como red de
 * seguridad frente a cualquier otro fallo inesperado (memoria agotada,
 * etc.). En cualquier caso de fallo: mensaje genérico al cliente, detalle
 * técnico solo en el log del servidor (error_log), y foto_perfil nunca se
 * actualiza con una ruta que no se haya guardado de verdad.
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/session-check.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/_layout.php';

$usuario = require_role(['cliente', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    cliente_flash_set('error', 'Sesión caducada, inténtalo de nuevo.');
    header('Location: perfil.php');
    exit;
}

$pdo = get_pdo();

/** Borra el archivo de foto anterior del disco, si existía. */
function borrar_foto_anterior(?string $rutaRelativa): void
{
    if ($rutaRelativa === null) {
        return;
    }
    $ruta = __DIR__ . '/../../' . $rutaRelativa;
    if (is_file($ruta)) {
        unlink($ruta);
    }
}

/**
 * Mensaje controlado al cliente + detalle técnico solo en el log del
 * servidor — nunca un Fatal error ni una traza de PHP en la respuesta.
 */
function fallo_subida(string $mensajeUsuario, string $detalleLog): never
{
    error_log('[foto-perfil] ' . $detalleLog);
    cliente_flash_set('error', $mensajeUsuario);
    header('Location: perfil.php');
    exit;
}

/**
 * Tipo MIME real del archivo, leyendo su contenido — nunca la extensión
 * del nombre ni el Content-Type que manda el navegador (ninguno de los
 * dos demuestra nada: un .php se puede renombrar a .jpg sin problema).
 * finfo_file() (fileinfo) es la vía preferida porque identifica el
 * formato por sus bytes reales igual que el comando `file` de Unix; si
 * fileinfo no estuviera disponible en el servidor (raro, pero es una
 * extensión más que podría faltar, igual que GD), getimagesize() sirve de
 * alternativa — también lee cabeceras reales de imagen, nunca el nombre.
 */
function mime_real_de_imagen(string $rutaTemporal): string|false
{
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $rutaTemporal);
            finfo_close($finfo);
            if ($mime !== false) {
                return $mime;
            }
        }
    }

    $info = @getimagesize($rutaTemporal);
    if ($info === false) {
        return false;
    }

    return match ($info[2] ?? null) {
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
        default => false,
    };
}

if (($_POST['accion'] ?? '') === 'quitar') {
    $stmt = $pdo->prepare('SELECT foto_perfil FROM usuarios WHERE id = ?');
    $stmt->execute([$usuario['id']]);
    borrar_foto_anterior($stmt->fetchColumn() ?: null);

    $pdo->prepare('UPDATE usuarios SET foto_perfil = NULL WHERE id = ?')->execute([$usuario['id']]);
    cliente_flash_set('ok', 'Foto de perfil eliminada.');
    header('Location: perfil.php');
    exit;
}

$archivo = $_FILES['foto'] ?? null;

if ($archivo === null || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
    cliente_flash_set('error', 'Selecciona una imagen antes de subir.');
    header('Location: perfil.php');
    exit;
}

if (in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
    fallo_subida('La imagen no puede superar los 2MB.', "subida rechazada por tamaño (código de error {$archivo['error']})");
}

if ($archivo['error'] !== UPLOAD_ERR_OK) {
    fallo_subida('No se pudo subir el archivo, inténtalo de nuevo.', "error de subida PHP: código {$archivo['error']}");
}

// Confirma que tmp_name viene de una subida HTTP real y no de algún otro
// sitio del sistema de ficheros (defensa en profundidad estándar de PHP
// para uploads, aunque aquí nunca se usa tmp_name como ruta de usuario).
if (!is_uploaded_file($archivo['tmp_name'])) {
    fallo_subida('No se pudo subir el archivo, inténtalo de nuevo.', 'tmp_name no corresponde a una subida HTTP real');
}

$tamanoMaximo = 2 * 1024 * 1024; // 2MB
if ($archivo['size'] > $tamanoMaximo) {
    fallo_subida('La imagen no puede superar los 2MB.', "archivo de {$archivo['size']} bytes supera el máximo de {$tamanoMaximo}");
}

$mimeReal = mime_real_de_imagen($archivo['tmp_name']);

// Según el mime type real (no la extensión del nombre: .jpg, .jpeg y
// .jfif son los tres JPEG de verdad y los tres entran por "image/jpeg")
// -> la función de GD que hace falta para decodificarlo.
$decodificadores = [
    'image/jpeg' => 'imagecreatefromjpeg',
    'image/png' => 'imagecreatefrompng',
    'image/webp' => 'imagecreatefromwebp',
];

if ($mimeReal === false || !isset($decodificadores[$mimeReal])) {
    fallo_subida('Formato de imagen no soportado. Usa JPG, PNG o WEBP.', 'tipo MIME real detectado: ' . var_export($mimeReal, true));
}

$funcionDecodificar = $decodificadores[$mimeReal];

if (!extension_loaded('gd') || !function_exists($funcionDecodificar)) {
    fallo_subida(
        'No se pudo procesar la imagen, inténtalo de nuevo más tarde o contacta con el administrador.',
        "extensión GD no disponible en el servidor, o compilada sin soporte para este formato (falta {$funcionDecodificar}())"
    );
}

$carpeta = __DIR__ . '/../../uploads/perfiles';
if (!is_dir($carpeta) && !@mkdir($carpeta, 0755, true) && !is_dir($carpeta)) {
    fallo_subida('No se pudo guardar la imagen, inténtalo de nuevo.', "no se pudo crear la carpeta de destino ($carpeta)");
}
if (!is_writable($carpeta)) {
    fallo_subida('No se pudo guardar la imagen, inténtalo de nuevo.', "la carpeta de destino no tiene permisos de escritura ($carpeta)");
}

// Nombre único (usuario + timestamp): evita colisiones entre clientes y,
// al cambiar en cada subida, fuerza al navegador a descargar la foto
// nueva en vez de servir la anterior desde caché con la misma URL.
$nombreArchivo = $usuario['id'] . '_' . time() . '.jpg';
$rutaDestino = $carpeta . '/' . $nombreArchivo;

$origen = false;
$destino = false;
$guardado = false;
$errorProceso = null;

try {
    $origen = $funcionDecodificar($archivo['tmp_name']);
    if ($origen === false) {
        $errorProceso = ['usuario' => 'No se pudo procesar la imagen, prueba con otro archivo.', 'log' => "$funcionDecodificar() no pudo decodificar el archivo subido"];
    } else {
        // Recorte centrado al lado más corto, para no deformar la foto al
        // forzarla a 300x300.
        $anchoOrigen = imagesx($origen);
        $altoOrigen = imagesy($origen);
        $lado = min($anchoOrigen, $altoOrigen);
        $recorteX = (int) (($anchoOrigen - $lado) / 2);
        $recorteY = (int) (($altoOrigen - $lado) / 2);

        $destino = imagecreatetruecolor(300, 300);
        if ($destino === false || !imagecopyresampled($destino, $origen, 0, 0, $recorteX, $recorteY, 300, 300, $lado, $lado)) {
            $errorProceso = ['usuario' => 'No se pudo procesar la imagen, prueba con otro archivo.', 'log' => 'fallo al redimensionar la imagen con GD'];
        } else {
            $guardado = imagejpeg($destino, $rutaDestino, 85);
            if (!$guardado) {
                $errorProceso = ['usuario' => 'No se pudo guardar la imagen, inténtalo de nuevo.', 'log' => "imagejpeg() no pudo escribir en $rutaDestino"];
            }
        }
    }
} catch (\Throwable $e) {
    $errorProceso = [
        'usuario' => 'No se pudo procesar la imagen, inténtalo de nuevo más tarde o contacta con el administrador.',
        'log' => 'excepción procesando la imagen con GD: ' . $e->getMessage(),
    ];
} finally {
    if ($origen !== false) {
        imagedestroy($origen);
    }
    if ($destino !== false) {
        imagedestroy($destino);
    }
}

if ($errorProceso !== null) {
    // Por si imagejpeg() llegó a escribir un archivo parcial antes de fallar.
    if (is_file($rutaDestino)) {
        unlink($rutaDestino);
    }
    fallo_subida($errorProceso['usuario'], $errorProceso['log']);
}

$rutaRelativa = 'uploads/perfiles/' . $nombreArchivo;

$stmt = $pdo->prepare('SELECT foto_perfil FROM usuarios WHERE id = ?');
$stmt->execute([$usuario['id']]);
$anterior = $stmt->fetchColumn() ?: null;

$pdo->prepare('UPDATE usuarios SET foto_perfil = ? WHERE id = ?')->execute([$rutaRelativa, $usuario['id']]);
borrar_foto_anterior($anterior);

cliente_flash_set('ok', 'Foto de perfil actualizada.');
header('Location: perfil.php');
exit;
