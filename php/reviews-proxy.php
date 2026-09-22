<?php
/**
 * Proxy de reseñas de Google (Places API New) para Mugiwara Box.
 *
 * La API key de Google no debe llegar nunca al navegador. Este script vive
 * en el servidor, llama él mismo a Google con la key guardada en
 * config/config.php (fuera de control de versiones) y devuelve al frontend
 * solo los campos que necesita el carrusel de testimonios.
 *
 * Orden de resolución:
 *   1. Caché fresca (< cache_ttl_seconds)  -> se sirve tal cual, sin llamar a Google.
 *   2. Caché caducada o inexistente        -> se intenta refrescar contra Google.
 *   3. Google responde bien                -> se guarda la caché nueva y se sirve.
 *   4. Google falla pero hay caché         -> se sirve la caché antigua ("stale": true),
 *                                             mejor eso que dejar la sección vacía.
 *   5. Google falla y no hay caché         -> error JSON; el frontend
 *                                             (assets/js/reviews.js) debe mostrar
 *                                             sus reseñas de ejemplo (// FALLBACK).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

const CACHE_FILE = __DIR__ . '/../cache/reviews.json';
const PLACES_API_BASE = 'https://places.googleapis.com/v1/places/';
const FIELD_MASK = 'displayName,rating,userRatingCount,reviews';

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function load_config(): ?array
{
    $path = __DIR__ . '/../config/config.php';
    if (!is_file($path)) {
        return null;
    }

    $config = require $path;
    $key = $config['google_places_api_key'] ?? '';
    $placeId = $config['google_place_id'] ?? '';

    if ($key === '' || $key === 'TU_API_KEY_AQUI' || $placeId === '' || $placeId === 'TU_PLACE_ID_AQUI') {
        return null;
    }

    return $config;
}

function read_cache(): ?array
{
    if (!is_file(CACHE_FILE)) {
        return null;
    }
    $data = json_decode((string) file_get_contents(CACHE_FILE), true);
    if (!is_array($data) || !isset($data['fetchedAt'])) {
        return null;
    }
    return $data;
}

function write_cache(array $data): void
{
    $dir = dirname(CACHE_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents(CACHE_FILE, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/**
 * Llama a Places API (New) y devuelve los campos ya limpios para el frontend,
 * o null si la llamada falla por cualquier motivo (red, key inválida, etc.).
 */
function fetch_from_google(string $apiKey, string $placeId): ?array
{
    $url = PLACES_API_BASE . rawurlencode($placeId);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'X-Goog-Api-Key: ' . $apiKey,
            'X-Goog-FieldMask: ' . FIELD_MASK,
        ],
    ]);
    $body = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($body === false || $curlError !== '') {
        error_log('reviews-proxy: fallo de red llamando a Places API: ' . $curlError);
        return null;
    }
    if ($httpCode !== 200) {
        error_log('reviews-proxy: Places API devolvió HTTP ' . $httpCode . ': ' . $body);
        return null;
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        return null;
    }

    $reviews = array_map(static function (array $review): array {
        return [
            'authorName' => $review['authorAttribution']['displayName'] ?? 'Socio de Mugiwara Box',
            'authorPhoto' => $review['authorAttribution']['photoUri'] ?? null,
            'rating' => (int) ($review['rating'] ?? 5),
            'text' => $review['text']['text'] ?? ($review['originalText']['text'] ?? ''),
            'relativeTime' => $review['relativePublishTimeDescription'] ?? '',
        ];
    }, $json['reviews'] ?? []);

    return [
        'businessName' => $json['displayName']['text'] ?? 'Mugiwara Box',
        'rating' => $json['rating'] ?? null,
        'userRatingCount' => $json['userRatingCount'] ?? null,
        'reviews' => $reviews,
        'fetchedAt' => time(),
        'stale' => false,
    ];
}

// ---- Lógica principal ----

$config = load_config();
$cache = read_cache();
$ttl = $config['cache_ttl_seconds'] ?? 86400;
$cacheIsFresh = $cache !== null && (time() - $cache['fetchedAt']) < $ttl;

if ($cacheIsFresh) {
    respond($cache);
}

if ($config === null) {
    // Sin credenciales válidas: mejor servir caché antigua (si existe) que nada.
    if ($cache !== null) {
        $cache['stale'] = true;
        respond($cache);
    }
    respond([
        'error' => 'not_configured',
        'message' => 'Faltan credenciales en config/config.php (copia config.example.php y rellena tu API key y Place ID).',
    ], 500);
}

$fresh = fetch_from_google($config['google_places_api_key'], $config['google_place_id']);

if ($fresh !== null) {
    write_cache($fresh);
    respond($fresh);
}

// Google ha fallado: servir caché antigua si existe, si no, error explícito.
if ($cache !== null) {
    $cache['stale'] = true;
    respond($cache);
}

respond([
    'error' => 'upstream_failed',
    'message' => 'No se pudo obtener reseñas de Google y no hay caché disponible.',
], 502);
