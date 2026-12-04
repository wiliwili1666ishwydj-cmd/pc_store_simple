<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function esPeticionApiJson(): bool {
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return ($script === 'api.php' || strpos($accept, 'application/json') !== false);
}

function responderAccesoDenegado(string $mensaje): void {
    http_response_code(403);
    if (esPeticionApiJson()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $mensaje
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>NEXUS PC | Acceso denegado</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="css/estilos.css"></head><body class="d-flex align-items-center justify-content-center min-vh-100"><div class="card shadow-sm p-4 text-center" style="max-width: 520px;"><h3 class="text-danger fw-bold mb-2">Acceso denegado (403)</h3><p class="text-light mb-3">' . htmlspecialchars($mensaje) . '</p><a href="panel.php" class="btn btn-primary">Volver al panel principal</a></div></body></html>';
    exit;
}

if (!isset($_SESSION['id'])) {
    if (esPeticionApiJson()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Sesión no iniciada o expirada.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header("Location: index.html");
    exit;
}

function soloAdmin(): void {
    if (($_SESSION['rol'] ?? '') !== 'administrador') {
        responderAccesoDenegado("Acceso denegado: Esta sección es exclusiva para administradores de NEXUS PC.");
    }
}

function adminEmpleado(): void {
    $rol = $_SESSION['rol'] ?? '';
    if (!in_array($rol, ['administrador', 'empleado'], true)) {
        responderAccesoDenegado("Acceso denegado: No tienes permisos para acceder a este módulo operativo.");
    }
}

/**
 * Permite el acceso a operaciones de ventas (administrador y empleado).
 */
function soloEmpleado(): void {
    adminEmpleado();
}

/**
 * Permite el acceso a compras de clientes (usuario) y también al personal autorizado.
 */
function soloUsuario(): void {
    $rol = $_SESSION['rol'] ?? '';
    if (!in_array($rol, ['usuario', 'empleado', 'administrador'], true)) {
        responderAccesoDenegado("Acceso denegado: Sin permiso para acceder al módulo de compras.");
    }
}
