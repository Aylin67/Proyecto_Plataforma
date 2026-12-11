<?php
// api/conexion.php - Conexión centralizada a la base de datos pública de GESMujer

$configLocal = [];
$rutaConfig = __DIR__ . '/config.php';
if (is_file($rutaConfig)) {
    $cargado = require $rutaConfig;
    if (is_array($cargado)) {
        $configLocal = $cargado;
    }
}

// Credenciales principales: servidor real (hosting) definidas en api/config.php
$host     = $configLocal['db_host'] ?? (getenv('DB_HOST') ?: '127.0.0.1;port=3306');
$dbname   = $configLocal['db_name'] ?? (getenv('DB_NAME') ?: 'gesmujer_sigd2');
$usuario  = $configLocal['db_user'] ?? (getenv('DB_USER') ?: 'root');
$password = $configLocal['db_pass'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Credenciales de respaldo: entorno local (XAMPP en localhost / 127.0.0.1)
$hostLocal     = '127.0.0.1;port=3306';
$usuarioLocal  = 'root';
$passwordLocal = '';

if (!defined('GESMUJER_MAIL_CONFIG')) {
    define('GESMUJER_MAIL_CONFIG', [
        'mail_from'      => (string)($configLocal['mail_from'] ?? (getenv('MAIL_FROM') ?: 'no-reply@gesmujer.org')),
        'mail_from_name' => (string)($configLocal['mail_from_name'] ?? (getenv('MAIL_FROM_NAME') ?: 'Plataforma GESMujer')),
        'smtp_host'      => (string)($configLocal['smtp_host'] ?? (getenv('SMTP_HOST') ?: '')),
        'smtp_port'      => (int)($configLocal['smtp_port'] ?? (getenv('SMTP_PORT') ?: 587)),
        'smtp_secure'    => (string)($configLocal['smtp_secure'] ?? (getenv('SMTP_SECURE') ?: 'tls')),
        'smtp_user'      => (string)($configLocal['smtp_user'] ?? (getenv('SMTP_USER') ?: '')),
        'smtp_pass'      => (string)($configLocal['smtp_pass'] ?? (getenv('SMTP_PASS') ?: '')),
    ]);
}

$opcionesPdo = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 2,
];

$httpHostActual = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
$esEntornoLocal = in_array($httpHostActual, ['localhost', '127.0.0.1', '::1', '[::1]'], true);

try {
    // Intento 1: conexión con credenciales del servidor real (hosting)
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $usuario,
        $password,
        $opcionesPdo
    );
} catch (PDOException $e) {
    if ($esEntornoLocal) {
        try {
            // Intento 2 (solo en entorno local XAMPP): conexión con usuario root sin contraseña
            $pdo = new PDO(
                "mysql:host=$hostLocal;dbname=$dbname;charset=utf8mb4",
                $usuarioLocal,
                $passwordLocal,
                $opcionesPdo
            );
        } catch (PDOException $eLocal) {
            error_log('Error de conexión BD GESMujer (hosting y local): ' . $eLocal->getMessage());
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'  => 'error',
                'mensaje' => 'Error interno de conexión con la base de datos.'
            ]);
            exit;
        }
    } else {
        error_log('Error de conexión BD GESMujer: ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'mensaje' => 'Error interno de conexión con la base de datos.'
        ]);
        exit;
    }
}
