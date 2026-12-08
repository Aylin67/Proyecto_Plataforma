<?php
<<<<<<< HEAD
// Crea o actualiza la cuenta única administrativa desde consola (nunca desde la web ni en código).
=======
// Crea o restablece una cuenta administrativa desde la consola, nunca desde la web.
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

<<<<<<< HEAD
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/security.php';
asegurarEsquemaSeguridad($pdo);

$arg1 = $argv[1] ?? '';
$arg2 = $argv[2] ?? '';
$arg3 = $argv[3] ?? '';

if (str_contains($arg1, '@')) {
    $correo = trim($arg1);
    $usuario = 'admin';
    $nombre = $arg2 !== '' ? trim($arg2) : 'Administradora General GESMujer';
} else {
    $usuario = $arg1 !== '' ? trim($arg1) : 'admin';
    $correo = trim($arg2);
    $nombre = $arg3 !== '' ? trim($arg3) : 'Administradora General GESMujer';
}

if (!preg_match('/\A[A-Za-z0-9._@-]{1,50}\z/', $usuario)) {
    fwrite(STDERR, "El usuario solo puede contener letras, números, punto, arroba, guion y guion bajo (máximo 50 caracteres).\n");
    exit(1);
}

if ($correo === '') {
    fwrite(STDOUT, "Ingresa el correo electrónico de la administradora: ");
    $correo = trim((string)fgets(STDIN));
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "El correo electrónico no es válido.\n");
    exit(1);
}

if (strlen($nombre) > 100) {
    fwrite(STDERR, "El nombre debe tener máximo 100 caracteres.\n");
    exit(1);
}

$stmtExistente = $pdo->query("SELECT id_admin FROM administradores ORDER BY id_admin ASC LIMIT 1");
$adminExistente = $stmtExistente->fetch(PDO::FETCH_ASSOC);

$promptPass = $adminExistente
    ? "Escribe la nueva contraseña (o presiona Enter para mantener tu contraseña actual): "
    : "Escribe la nueva contraseña (o presiona Enter para generar una aleatoria segura): ";
fwrite(STDOUT, $promptPass);
$passwordManual = trim((string)fgets(STDIN));

$generadaAutomaticamente = false;
$mantenerPasswordActual = false;
$passwordHash = null;

if ($passwordManual === '') {
    if ($adminExistente) {
        $mantenerPasswordActual = true;
    } else {
        $generadaAutomaticamente = true;
        $password = bin2hex(random_bytes(16)) . 'Aa7!';
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    }
} else {
    $errorPolitica = validarPoliticaPassword($passwordManual);
    if ($errorPolitica !== null) {
        fwrite(STDERR, $errorPolitica . "\n");
        exit(1);
    }
    $password = $passwordManual;
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
}

if (!$mantenerPasswordActual && $passwordHash === false) {
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    fwrite(STDERR, "No fue posible generar el hash de la contraseña.\n");
    exit(1);
}

try {
    $pdo->beginTransaction();
<<<<<<< HEAD
    $stmt = $pdo->query("SELECT id_admin FROM administradores ORDER BY id_admin ASC LIMIT 1 FOR UPDATE");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        if ($mantenerPasswordActual) {
            $stmt = $pdo->prepare("
                UPDATE administradores
                SET usuario = :usuario, correo = :correo, nombre_completo = :nombre, activo = 1, reset_token_hash = NULL, reset_token_expira = NULL
                WHERE id_admin = :id
            ");
            $stmt->execute([
                ':usuario' => $usuario,
                ':correo'  => $correo,
                ':nombre'  => $nombre,
                ':id'      => (int)$admin['id_admin'],
            ]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE administradores
                SET usuario = :usuario, password_hash = :hash, correo = :correo, nombre_completo = :nombre, activo = 1, reset_token_hash = NULL, reset_token_expira = NULL
                WHERE id_admin = :id
            ");
            $stmt->execute([
                ':usuario' => $usuario,
                ':hash'    => $passwordHash,
                ':correo'  => $correo,
                ':nombre'  => $nombre,
                ':id'      => (int)$admin['id_admin'],
            ]);
        }
        $pdo->prepare("DELETE FROM administradores WHERE id_admin <> :id")->execute([':id' => (int)$admin['id_admin']]);
        revocarTodosLosDispositivos($pdo, (int)$admin['id_admin']);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO administradores (usuario, correo, password_hash, nombre_completo, activo)
            VALUES (:usuario, :correo, :hash, :nombre, 1)
        ");
        $stmt->execute([
            ':usuario' => $usuario,
            ':correo'  => $correo,
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
            ':hash'    => $passwordHash,
            ':nombre'  => $nombre,
        ]);
    }

<<<<<<< HEAD
    $pdo->exec("DELETE FROM auth_intentos");
    $pdo->commit();

    fwrite(STDOUT, "Cuenta única configurada correctamente.\nUsuario: {$usuario}\nCorreo: {$correo}\n");
    if ($generadaAutomaticamente) {
        fwrite(STDOUT, "Contraseña generada (guárdala ahora, no se almacena en código): {$password}\n");
    } elseif ($mantenerPasswordActual) {
        fwrite(STDOUT, "Se mantuvo tu contraseña actual sin cambios.\n");
    } else {
        fwrite(STDOUT, "Tu contraseña se guardó cifrada (bcrypt) en la base de datos.\n");
    }
=======
    $pdo->commit();
    fwrite(STDOUT, "Usuario: {$usuario}\nContraseña generada (guárdala ahora): {$password}\n");
    fwrite(STDOUT, "La contraseña se guarda únicamente como hash en la base de datos.\n");
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al crear o restablecer administrador: ' . $e->getMessage());
    fwrite(STDERR, "No se pudo crear o restablecer la cuenta. Revisa la configuración y la tabla administradores.\n");
    exit(1);
}
