<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

function requireAuth(array|string|null $requiredRoles = null) {

    $headers = getallheaders();

    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        exit(json_encode(['error' => 'Token tidak ditemukan']));
    }

    $token = str_replace('Bearer ', '', $headers['Authorization']);

    try {
        $config = require __DIR__ . '/../../config/jwt.php';

        $decoded = JWT::decode($token, new Key($config['secret'], 'HS256'));

        // Normalisasi role
        if ($requiredRoles !== null) {
            $requiredRoles = is_array($requiredRoles)
                ? $requiredRoles
                : [$requiredRoles];

            if (!in_array($decoded->role, $requiredRoles)) {
                http_response_code(403);
                exit(json_encode([
                    'error' => 'Akses ditolak',
                    'role' => $decoded->role
                ]));
            }
        }

        return $decoded;

    } catch (Exception $e) {
        http_response_code(401);
        exit(json_encode(['error' => 'Token tidak valid']));
    }
}

