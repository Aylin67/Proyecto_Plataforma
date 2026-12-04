<?php
// api/admin_auth.php - Autenticación segura en servidor con CSRF, anti-bots, rate-limit y 2FA (TOTP)

require_once __DIR__ . '/security.php';

aplicarCabecerasSeguridadJson();
iniciarSesionSegura();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$rawInput = file_get_contents('php://input');
$jsonBody = [];
if (is_string($rawInput) && $rawInput !== '') {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $jsonBody = $decoded;
    }
}
$payload = array_merge($_POST, $jsonBody);
if ($action === '' && !empty($payload['action'])) {
    $action = (string)$payload['action'];
}

function responderJson(int $statusCode, array $data): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function completarLoginSesion(PDO $pdo, array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_autenticado'] = true;
    $_SESSION['admin_id'] = (int)$admin['id_admin'];
    $_SESSION['admin_usuario'] = $admin['usuario'];
    $_SESSION['admin_nombre'] = $admin['nombre_completo'];
    $_SESSION['admin_totp_activo'] = ((int)($admin['totp_activo'] ?? 0) === 1);
    $_SESSION['admin_ultima_actividad'] = time();
    unset($_SESSION['admin_2fa_pendiente']);

    try {
        $upd = $pdo->prepare("UPDATE administradores SET ultimo_login = NOW() WHERE id_admin = :id");
        $upd->execute([':id' => (int)$admin['id_admin']]);
    } catch (Exception $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'status') {
    $autenticado = !empty($_SESSION['admin_autenticado']) && $_SESSION['admin_autenticado'] === true;
    $totpActivo = !empty($_SESSION['admin_totp_activo']);
    $pendiente2fa = !empty($_SESSION['admin_2fa_pendiente']);

    if ($autenticado && !empty($_SESSION['admin_id'])) {
        try {
            require_once __DIR__ . '/conexion.php';
            asegurarEsquemaSeguridad($pdo);
            $stmt = $pdo->prepare("SELECT totp_activo, activo FROM administradores WHERE id_admin = :id LIMIT 1");
            $stmt->execute([':id' => (int)$_SESSION['admin_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int)$row['activo'] !== 1) {
                cerrarSesionCompleta();
                $autenticado = false;
                $totpActivo = false;
            } else {
                $totpActivo = ((int)$row['totp_activo'] === 1);
                $_SESSION['admin_totp_activo'] = $totpActivo;
            }
        } catch (Exception $e) {
            error_log('Error verificando estado de sesión: ' . $e->getMessage());
        }
    }

    responderJson(200, [
        'status'        => 'success',
        'autenticado'   => $autenticado,
        'pendiente_2fa' => $pendiente2fa,
        'usuario'       => $autenticado ? ($_SESSION['admin_usuario'] ?? '') : '',
        'nombre'        => $autenticado ? ($_SESSION['admin_nombre'] ?? '') : '',
        'totp_activo'   => $totpActivo,
        'csrf_token'    => obtenerCsrfToken(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ['status' => 'error', 'mensaje' => 'Método no permitido.']);
}

$csrfRecibido = $payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verificarCsrfToken($csrfRecibido)) {
    responderJson(403, [
        'status'     => 'error',
        'mensaje'    => 'Token de seguridad expirado o inválido. Recarga la página e inténtalo de nuevo.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

if ($action === 'logout') {
    cerrarSesionCompleta();
    $nuevoToken = obtenerCsrfToken();
    responderJson(200, [
        'status'     => 'success',
        'mensaje'    => 'Sesión cerrada de forma segura.',
        'csrf_token' => $nuevoToken,
    ]);
}

require_once __DIR__ . '/conexion.php';
asegurarEsquemaSeguridad($pdo);

$ip = obtenerIpCliente();

if ($action === 'login') {
    // Campo trampa anti-bots (honeypot)
    if (!empty($payload['website'] ?? '')) {
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $usuario = trim((string)($payload['usuario'] ?? ''));
    $password = (string)($payload['password'] ?? '');

    if ($usuario === '' || $password === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa tu usuario y contraseña.']);
    }

    $clavesRate = ['ip:' . $ip, 'user:' . strtolower($usuario)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Demasiados intentos fallidos. Por seguridad espera {$minutos} min antes de reintentar.",
        ]);
    }

    try {
        $stmt = $pdo->prepare("SELECT id_admin, usuario, password_hash, nombre_completo, activo, totp_secret, totp_activo FROM administradores WHERE usuario = :usuario LIMIT 1");
        $stmt->execute([':usuario' => $usuario]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin || (int)$admin['activo'] !== 1 || !password_verify($password, $admin['password_hash'])) {
            registrarIntentoFallido($pdo, $clavesRate);
            responderJson(401, ['status' => 'error', 'mensaje' => 'Credenciales incorrectas o cuenta inactiva.']);
        }

        if ((int)($admin['totp_activo'] ?? 0) === 1 && !empty($admin['totp_secret'])) {
            session_regenerate_id(true);
            $_SESSION['admin_2fa_pendiente'] = [
                'id_admin' => (int)$admin['id_admin'],
                'usuario'  => $admin['usuario'],
                'expira'   => time() + 300, // 5 minutos para ingresar código 2FA
            ];
            responderJson(200, [
                'status'     => '2fa_required',
                'mensaje'    => 'Ingresa el código de 6 dígitos de tu aplicación autenticadora.',
                'csrf_token' => obtenerCsrfToken(),
            ]);
        }

        limpiarIntentosFallidos($pdo, $clavesRate);
        completarLoginSesion($pdo, $admin);
        responderJson(200, [
            'status'      => 'success',
            'usuario'     => $admin['usuario'],
            'nombre'      => $admin['nombre_completo'],
            'totp_activo' => false,
            'csrf_token'  => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error en login admin_auth: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'Error interno al validar credenciales.']);
    }
}

if ($action === 'verify_2fa') {
    $pendiente = $_SESSION['admin_2fa_pendiente'] ?? null;
    if (!is_array($pendiente) || empty($pendiente['id_admin']) || time() > (int)($pendiente['expira'] ?? 0)) {
        unset($_SESSION['admin_2fa_pendiente']);
        responderJson(401, ['status' => 'error', 'mensaje' => 'La verificación en dos pasos expiró. Inicia sesión nuevamente.']);
    }

    $codigo = trim((string)($payload['codigo'] ?? ''));
    $clavesRate = ['ip:' . $ip, '2fa:' . (int)$pendiente['id_admin']];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Demasiados códigos incorrectos. Espera {$minutos} min antes de reintentar.",
        ]);
    }

    try {
        $stmt = $pdo->prepare("SELECT id_admin, usuario, nombre_completo, activo, totp_secret, totp_activo, totp_ultimo_step FROM administradores WHERE id_admin = :id LIMIT 1");
        $stmt->execute([':id' => (int)$pendiente['id_admin']]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin || (int)$admin['activo'] !== 1 || empty($admin['totp_secret'])) {
            unset($_SESSION['admin_2fa_pendiente']);
            responderJson(401, ['status' => 'error', 'mensaje' => 'Cuenta no disponible para verificación 2FA.']);
        }

        $ultimoStep = isset($admin['totp_ultimo_step']) ? (int)$admin['totp_ultimo_step'] : null;
        $stepValido = verificarCodigoTotp($admin['totp_secret'], $codigo, $ultimoStep);
        if ($stepValido === null) {
            registrarIntentoFallido($pdo, $clavesRate);
            responderJson(401, ['status' => 'error', 'mensaje' => 'Código de autenticación inválido o expirado.']);
        }

        $upd = $pdo->prepare("UPDATE administradores SET totp_ultimo_step = :step WHERE id_admin = :id");
        $upd->execute([':step' => $stepValido, ':id' => (int)$admin['id_admin']]);

        limpiarIntentosFallidos($pdo, $clavesRate);
        limpiarIntentosFallidos($pdo, ['ip:' . $ip, 'user:' . strtolower($admin['usuario'])]);
        completarLoginSesion($pdo, $admin);

        responderJson(200, [
            'status'      => 'success',
            'usuario'     => $admin['usuario'],
            'nombre'      => $admin['nombre_completo'],
            'totp_activo' => true,
            'csrf_token'  => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error en verify_2fa: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'Error interno al verificar código 2FA.']);
    }
}

if ($action === 'reset_password') {
    if (!empty($payload['website'] ?? '')) {
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $usuario = trim((string)($payload['usuario'] ?? ''));
    $codigoVerif = trim((string)($payload['codigo_verificacion'] ?? ''));
    $nuevaPassword = (string)($payload['nueva_password'] ?? '');
    $confirmPassword = (string)($payload['confirmar_password'] ?? '');

    if ($usuario === '' || $codigoVerif === '' || $nuevaPassword === '' || $confirmPassword === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Completa todos los campos obligatorios.']);
    }
    if ($nuevaPassword !== $confirmPassword) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Las contraseñas ingresadas no coinciden.']);
    }

    $errorPolitica = validarPoliticaPassword($nuevaPassword);
    if ($errorPolitica !== null) {
        responderJson(400, ['status' => 'error', 'mensaje' => $errorPolitica]);
    }

    $clavesRate = ['ip:' . $ip, 'reset:' . strtolower($usuario)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Demasiados intentos fallidos. Espera {$minutos} min antes de reintentar.",
        ]);
    }

    try {
        $stmt = $pdo->prepare("SELECT id_admin, usuario, activo, totp_secret, totp_activo, totp_ultimo_step FROM administradores WHERE usuario = :usuario LIMIT 1");
        $stmt->execute([':usuario' => $usuario]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin || (int)$admin['activo'] !== 1) {
            registrarIntentoFallido($pdo, $clavesRate);
            responderJson(401, ['status' => 'error', 'mensaje' => 'No se pudo verificar la identidad del usuario.']);
        }

        $verificado = false;
        $stepUsado = null;

        if ((int)($admin['totp_activo'] ?? 0) === 1 && !empty($admin['totp_secret'])) {
            $ultimoStep = isset($admin['totp_ultimo_step']) ? (int)$admin['totp_ultimo_step'] : null;
            $stepUsado = verificarCodigoTotp($admin['totp_secret'], $codigoVerif, $ultimoStep);
            if ($stepUsado !== null) {
                $verificado = true;
            }
        }

        $recoveryKey = defined('GESMUJER_RECOVERY_KEY') ? GESMUJER_RECOVERY_KEY : '';
        if (!$verificado && $recoveryKey !== '' && hash_equals($recoveryKey, $codigoVerif)) {
            $verificado = true;
        }

        if (!$verificado) {
            registrarIntentoFallido($pdo, $clavesRate);
            $tiene2fa = ((int)($admin['totp_activo'] ?? 0) === 1 && !empty($admin['totp_secret']));
            if (!$tiene2fa && $recoveryKey === '') {
                responderJson(403, [
                    'status'  => 'error',
                    'mensaje' => 'Esta cuenta aún no tiene 2FA activo ni clave de recuperación (recovery_key) configurada en api/config.php.',
                ]);
            }
            responderJson(401, [
                'status'  => 'error',
                'mensaje' => 'Código 2FA o clave de recuperación incorrectos.',
            ]);
        }

        $nuevoHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
        if ($stepUsado !== null) {
            $upd = $pdo->prepare("UPDATE administradores SET password_hash = :hash, totp_ultimo_step = :step WHERE id_admin = :id");
            $upd->execute([':hash' => $nuevoHash, ':step' => $stepUsado, ':id' => (int)$admin['id_admin']]);
        } else {
            $upd = $pdo->prepare("UPDATE administradores SET password_hash = :hash WHERE id_admin = :id");
            $upd->execute([':hash' => $nuevoHash, ':id' => (int)$admin['id_admin']]);
        }

        limpiarIntentosFallidos($pdo, $clavesRate);
        limpiarIntentosFallidos($pdo, ['ip:' . $ip, 'user:' . strtolower($usuario)]);

        responderJson(200, [
            'status'     => 'success',
            'mensaje'    => 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error en reset_password: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'Error interno al restablecer la contraseña.']);
    }
}

// A partir de aquí, todas las acciones requieren sesión autenticada en servidor
if (empty($_SESSION['admin_autenticado']) || $_SESSION['admin_autenticado'] !== true || empty($_SESSION['admin_id'])) {
    responderJson(401, ['status' => 'error', 'mensaje' => 'Sesión no autorizada. Inicia sesión nuevamente.']);
}

$adminId = (int)$_SESSION['admin_id'];

if ($action === 'setup_2fa') {
    $secreto = generarSecretoTotp(20);
    $_SESSION['totp_setup_secret'] = $secreto;
    $usuario = $_SESSION['admin_usuario'] ?? 'admin';
    $uri = construirUriTotp($usuario, $secreto);

    responderJson(200, [
        'status'     => 'success',
        'secret'     => $secreto,
        'uri'        => $uri,
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

if ($action === 'enable_2fa') {
    $secretoPendiente = $_SESSION['totp_setup_secret'] ?? '';
    $passwordActual = (string)($payload['password_actual'] ?? '');
    $codigo = trim((string)($payload['codigo'] ?? ''));

    if ($secretoPendiente === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Primero genera un código QR / clave de configuración 2FA.']);
    }
    if ($passwordActual === '' || $codigo === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa tu contraseña actual y el código de 6 dígitos.']);
    }

    $stmt = $pdo->prepare("SELECT id_admin, password_hash FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmt->execute([':id' => $adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$admin || !password_verify($passwordActual, $admin['password_hash'])) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.']);
    }

    $stepValido = verificarCodigoTotp($secretoPendiente, $codigo, null);
    if ($stepValido === null) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'El código de 6 dígitos no coincide. Verifica la hora de tu teléfono e inténtalo de nuevo.']);
    }

    $upd = $pdo->prepare("UPDATE administradores SET totp_secret = :secret, totp_activo = 1, totp_ultimo_step = :step WHERE id_admin = :id");
    $upd->execute([
        ':secret' => $secretoPendiente,
        ':step'   => $stepValido,
        ':id'     => $adminId,
    ]);
    unset($_SESSION['totp_setup_secret']);
    $_SESSION['admin_totp_activo'] = true;

    responderJson(200, [
        'status'      => 'success',
        'mensaje'     => 'Autenticación en dos pasos (2FA) activada correctamente.',
        'totp_activo' => true,
        'csrf_token'  => obtenerCsrfToken(),
    ]);
}

if ($action === 'disable_2fa') {
    $passwordActual = (string)($payload['password_actual'] ?? '');
    $codigo = trim((string)($payload['codigo'] ?? ''));

    $stmt = $pdo->prepare("SELECT id_admin, password_hash, totp_secret, totp_activo, totp_ultimo_step FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmt->execute([':id' => $adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$admin || !password_verify($passwordActual, $admin['password_hash'])) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.']);
    }

    if ((int)$admin['totp_activo'] === 1 && !empty($admin['totp_secret'])) {
        $ultimoStep = isset($admin['totp_ultimo_step']) ? (int)$admin['totp_ultimo_step'] : null;
        if (verificarCodigoTotp($admin['totp_secret'], $codigo, $ultimoStep) === null) {
            responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa un código 2FA válido para confirmar la desactivación.']);
        }
    }

    $upd = $pdo->prepare("UPDATE administradores SET totp_secret = NULL, totp_activo = 0, totp_ultimo_step = NULL WHERE id_admin = :id");
    $upd->execute([':id' => $adminId]);
    $_SESSION['admin_totp_activo'] = false;

    responderJson(200, [
        'status'      => 'success',
        'mensaje'     => 'Autenticación en dos pasos (2FA) desactivada.',
        'totp_activo' => false,
        'csrf_token'  => obtenerCsrfToken(),
    ]);
}

if ($action === 'change_password') {
    $passwordActual = (string)($payload['password_actual'] ?? '');
    $nuevaPassword = (string)($payload['nueva_password'] ?? '');
    $confirmPassword = (string)($payload['confirmar_password'] ?? '');
    $codigo = trim((string)($payload['codigo'] ?? ''));

    if ($passwordActual === '' || $nuevaPassword === '' || $confirmPassword === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Completa todos los campos de contraseña.']);
    }
    if ($nuevaPassword !== $confirmPassword) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'La nueva contraseña y su confirmación no coinciden.']);
    }

    $errorPolitica = validarPoliticaPassword($nuevaPassword);
    if ($errorPolitica !== null) {
        responderJson(400, ['status' => 'error', 'mensaje' => $errorPolitica]);
    }

    $stmt = $pdo->prepare("SELECT id_admin, password_hash, totp_secret, totp_activo, totp_ultimo_step FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmt->execute([':id' => $adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || !password_verify($passwordActual, $admin['password_hash'])) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.']);
    }

    if ((int)($admin['totp_activo'] ?? 0) === 1 && !empty($admin['totp_secret'])) {
        $ultimoStep = isset($admin['totp_ultimo_step']) ? (int)$admin['totp_ultimo_step'] : null;
        $stepValido = verificarCodigoTotp($admin['totp_secret'], $codigo, $ultimoStep);
        if ($stepValido === null) {
            responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa el código 2FA vigente de 6 dígitos para cambiar tu contraseña.']);
        }
        $pdo->prepare("UPDATE administradores SET totp_ultimo_step = :step WHERE id_admin = :id")
            ->execute([':step' => $stepValido, ':id' => $adminId]);
    }

    $nuevoHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE administradores SET password_hash = :hash WHERE id_admin = :id");
    $upd->execute([':hash' => $nuevoHash, ':id' => $adminId]);

    session_regenerate_id(true);
    responderJson(200, [
        'status'     => 'success',
        'mensaje'    => 'Contraseña actualizada correctamente en el servidor.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

responderJson(400, ['status' => 'error', 'mensaje' => 'Acción de autenticación no reconocida.']);
