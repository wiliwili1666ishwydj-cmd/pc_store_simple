<?php

date_default_timezone_set('America/Mexico_City');

// Configuración de conexión compatible con entorno de producción (Railway) y desarrollo local (XAMPP)
$dbUrl = getenv('MYSQL_URL') ?: (getenv('MYSQL_PUBLIC_URL') ?: (getenv('DATABASE_URL') ?: ''));

if ($dbUrl !== '') {
    $partes = parse_url($dbUrl);
    $host = $partes['host'] ?? 'localhost';
    $puerto = (int)($partes['port'] ?? 3306);
    $usuario = isset($partes['user']) ? urldecode($partes['user']) : 'root';
    $contrasena = isset($partes['pass']) ? urldecode($partes['pass']) : '';
    $bd = isset($partes['path']) ? ltrim($partes['path'], '/') : 'railway';
} elseif (getenv('MYSQLHOST') || getenv('MYSQL_HOST') || getenv('DB_HOST')) {
    $host = getenv('MYSQLHOST') ?: (getenv('MYSQL_HOST') ?: (getenv('DB_HOST') ?: 'localhost'));
    $puerto = (int)(getenv('MYSQLPORT') ?: (getenv('MYSQL_PORT') ?: (getenv('DB_PORT') ?: 3306)));
    $usuario = getenv('MYSQLUSER') ?: (getenv('MYSQL_USER') ?: (getenv('DB_USER') ?: 'root'));
    $contrasena = getenv('MYSQLPASSWORD') !== false
        ? (string)getenv('MYSQLPASSWORD')
        : (getenv('MYSQL_PASSWORD') !== false
            ? (string)getenv('MYSQL_PASSWORD')
            : (getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : ''));
    $bd = getenv('MYSQLDATABASE') ?: (getenv('MYSQL_DATABASE') ?: (getenv('DB_NAME') ?: 'railway'));
} else {
    // Entorno local XAMPP
    $host = 'localhost';
    $puerto = 3307;
    $usuario = 'root';
    $contrasena = '';
    $bd = 'pc_store';
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $usuario, $contrasena, $bd, $puerto);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Error de conexión MySQL NEXUS PC: ' . $e->getMessage());
    die('Error de conexión con la base de datos. Verifica las variables de entorno del servidor.');
}

$conn->set_charset('utf8mb4');
@$conn->query("SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");
@$conn->query("SET time_zone = '-06:00'");

?>
