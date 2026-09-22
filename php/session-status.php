<?php
/**
 * Endpoint ligero para que la web pública (estática, index.html) sepa si
 * hay sesión iniciada y con qué rol, sin exponer nada más. Lo usa el
 * header para decidir entre "Zona Socios" (-> login) y "Mi cuenta"
 * (-> panel de admin o cliente según corresponda).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/auth/session-check.php';

$usuario = current_user();

echo json_encode([
    'autenticado' => $usuario !== null,
    'rol' => $usuario['rol'] ?? null,
]);
