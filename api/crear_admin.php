<?php
// Crea o restablece una cuenta administrativa desde la consola, nunca desde la web.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$usuario = $argv[1] ?? 'admin';
$nombre = $argv[2] ?? 'Administradora General GESMujer';

if (!preg_match('/\A[A-Za-z0-9._-]{1,50}\z/', $usuario)) {
    fwrite(STDERR, "El usuario solo puede contener letras, números, punto, guion y guion bajo (máximo 50 caracteres).\n");
    exit(1);
}

if (trim($nombre) === '' || strlen($nombre) > 100) {
    fwrite(STDERR, "El nombre debe tener entre 1 y 100 caracteres.\n");
    exit(1);
}

require_once __DIR__ . '/conexion.php';

$password = bin2hex(random_bytes(24)) . 'Aa7!';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

if ($passwordHash === false) {
    fwrite(STDERR, "No fue posible generar el hash de la contraseña.\n");
    exit(1);
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id_admin FROM administradores WHERE usuario = :usuario LIMIT 1 FOR UPDATE");
    $stmt->execute([':usuario' => $usuario]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        $stmt = $pdo->prepare("UPDATE administradores SET password_hash = :hash WHERE id_admin = :id");
        $stmt->execute([':hash' => $passwordHash, ':id' => (int)$admin['id_admin']]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO administradores (usuario, password_hash, nombre_completo, activo)
            VALUES (:usuario, :hash, :nombre, 1)
        ");
        $stmt->execute([
            ':usuario' => $usuario,
            ':hash'    => $passwordHash,
            ':nombre'  => $nombre,
        ]);
    }

    $pdo->commit();
    fwrite(STDOUT, "Usuario: {$usuario}\nContraseña generada (guárdala ahora): {$password}\n");
    fwrite(STDOUT, "La contraseña se guarda únicamente como hash en la base de datos.\n");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al crear o restablecer administrador: ' . $e->getMessage());
    fwrite(STDERR, "No se pudo crear o restablecer la cuenta. Revisa la configuración y la tabla administradores.\n");
    exit(1);
}
