<?php
<<<<<<< HEAD
// api/admin_auth.php - Autenticación segura en servidor con CSRF, anti-bots, dispositivo confiable (30 días), verificación por correo (3 min, 3 intentos, 1 uso), rate-limit y auditoría
=======
// api/admin_auth.php - Autenticación segura en servidor con CSRF, anti-bots, rate-limit y 2FA (TOTP)
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920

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

<<<<<<< HEAD
function completarLoginSesion(PDO $pdo, array $admin, int $dispositivoId): void
=======
function completarLoginSesion(PDO $pdo, array $admin): void
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
{
    session_regenerate_id(true);
    $_SESSION['admin_autenticado'] = true;
    $_SESSION['admin_id'] = (int)$admin['id_admin'];
<<<<<<< HEAD
    $_SESSION['admin_dispositivo_id'] = $dispositivoId;
    $_SESSION['admin_usuario'] = $admin['usuario'];
    $_SESSION['admin_correo'] = $admin['correo'] ?? '';
    $_SESSION['admin_nombre'] = $admin['nombre_completo'];
    $_SESSION['admin_ultima_actividad'] = time();
    unset($_SESSION['admin_2fa_pendiente_id'], $_SESSION['admin_2fa_pendiente_ts']);
=======
    $_SESSION['admin_usuario'] = $admin['usuario'];
    $_SESSION['admin_nombre'] = $admin['nombre_completo'];
    $_SESSION['admin_totp_activo'] = ((int)($admin['totp_activo'] ?? 0) === 1);
    $_SESSION['admin_ultima_actividad'] = time();
    unset($_SESSION['admin_2fa_pendiente']);
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920

    try {
        $upd = $pdo->prepare("UPDATE administradores SET ultimo_login = NOW() WHERE id_admin = :id");
        $upd->execute([':id' => (int)$admin['id_admin']]);
    } catch (Exception $e) {}
}

<<<<<<< HEAD
require_once __DIR__ . '/conexion.php';
asegurarEsquemaSeguridad($pdo);
bloquearSiEsBot($pdo, 'admin_auth:' . ($action !== '' ? $action : 'unknown'), true);

$ip = obtenerIpCliente();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'status') {
    marcarInicioFormularioAuth();
    $autenticado = validarSesionYDispositivoActivo($pdo);

    responderJson(200, [
        'status'      => 'success',
        'autenticado' => $autenticado,
        'usuario'     => $autenticado ? ($_SESSION['admin_usuario'] ?? '') : '',
        'correo'      => $autenticado ? ($_SESSION['admin_correo'] ?? '') : '',
        'nombre'      => $autenticado ? ($_SESSION['admin_nombre'] ?? '') : '',
        'csrf_token'  => obtenerCsrfToken(),
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ['status' => 'error', 'mensaje' => 'Método no permitido.']);
}

$csrfRecibido = $payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verificarCsrfToken($csrfRecibido)) {
<<<<<<< HEAD
    registrarLogSeguridad($pdo, $_SESSION['admin_id'] ?? null, 'ACCESO_DENEGADO', "CSRF inválido en acción {$action}.");
=======
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    responderJson(403, [
        'status'     => 'error',
        'mensaje'    => 'Token de seguridad expirado o inválido. Recarga la página e inténtalo de nuevo.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

if ($action === 'logout') {
<<<<<<< HEAD
    $aid = !empty($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
    if ($aid !== null) {
        registrarLogSeguridad($pdo, $aid, 'LOGOUT', 'Cierre de sesión manual de la administradora.');
    }
    cerrarSesionCompleta();
    $nuevoToken = obtenerCsrfToken();
    marcarInicioFormularioAuth();
=======
    cerrarSesionCompleta();
    $nuevoToken = obtenerCsrfToken();
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    responderJson(200, [
        'status'     => 'success',
        'mensaje'    => 'Sesión cerrada de forma segura.',
        'csrf_token' => $nuevoToken,
    ]);
}

<<<<<<< HEAD
if ($action === 'login') {
    if (!empty($payload['website'] ?? '') || !validarTiempoFormularioAuth(1)) {
        registrarLogSeguridad($pdo, null, 'BOT_BLOQUEADO', 'Envío automatizado o honeypot detectado en login.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $identificador = trim((string)($payload['usuario'] ?? $payload['correo'] ?? ''));
    $password = (string)($payload['password'] ?? '');

    if ($identificador === '' || $password === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa tu correo o usuario y tu contraseña.']);
    }

    $clavesRate = ['ip:' . $ip, 'user:' . strtolower($identificador)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate, 5, 900);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        registrarLogSeguridad($pdo, null, 'BLOQUEO_RATE_LIMIT', "Bloqueo temporal en login para identificador {$identificador}.");
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Demasiados intentos fallidos. Por seguridad espera {$minutos} min antes de reintentar.",
        ]);
    }

    try {
<<<<<<< HEAD
        $admin = buscarAdminPorIdentificador($pdo, $identificador);

        if (!$admin) {
            $totalAdmins = (int)$pdo->query("SELECT COUNT(*) FROM administradores")->fetchColumn();
            if ($totalAdmins === 0) {
                responderJson(401, [
                    'status'  => 'error',
                    'mensaje' => 'No hay cuenta administrativa registrada. Ejecuta php api\\crear_admin.php en consola para crear el acceso único.',
                ]);
            }
        }

        if (!$admin || (int)$admin['activo'] !== 1 || !password_verify($password, $admin['password_hash'])) {
            registrarIntentoFallido($pdo, $clavesRate, 5, 900);
            registrarLogSeguridad($pdo, $admin ? (int)$admin['id_admin'] : null, 'LOGIN_FAIL', "Credenciales inválidas para {$identificador}.");
            responderJson(401, ['status' => 'error', 'mensaje' => 'Correo, usuario o contraseña incorrectos.']);
        }

        $adminId = (int)$admin['id_admin'];
        $dispositivo = verificarDispositivoConfiable($pdo, $adminId);

        if ($dispositivo !== null) {
            limpiarIntentosFallidos($pdo, $clavesRate);
            completarLoginSesion($pdo, $admin, (int)$dispositivo['id_dispositivo']);
            registrarLogSeguridad($pdo, $adminId, 'LOGIN_OK', "Acceso permitido en dispositivo reconocido ({$dispositivo['dispositivo_info']}).");

            responderJson(200, [
                'status'     => 'success',
                'usuario'    => $admin['usuario'],
                'correo'     => $admin['correo'] ?? '',
                'nombre'     => $admin['nombre_completo'],
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
                'csrf_token' => obtenerCsrfToken(),
            ]);
        }

<<<<<<< HEAD
        // Dispositivo desconocido, revocado o expirado: enviar código aleatorio de 6 dígitos al correo (3 min, 3 intentos)
        $envio2fa = generarYEnviarCodigo2FACorreo($pdo, $admin, $ip);
        if (!$envio2fa['ok']) {
            registrarLogSeguridad($pdo, $adminId, '2FA_FAIL', 'Fallo al enviar código al correo: ' . $envio2fa['error']);
            responderJson(500, [
                'status'     => 'error',
                'mensaje'    => $envio2fa['error'],
                'csrf_token' => obtenerCsrfToken(),
            ]);
        }

        session_regenerate_id(true);
        $_SESSION['admin_2fa_pendiente_id'] = $adminId;
        $_SESSION['admin_2fa_pendiente_ts'] = time();

        registrarLogSeguridad($pdo, $adminId, '2FA_ENVIADO', 'Dispositivo desconocido. Código aleatorio de 6 dígitos enviado al correo ' . $envio2fa['correo_enmascarado'] . ' (válido 3 min).');

        $msg2fa = !empty($envio2fa['modo_local'])
            ? 'SMTP no configurado aún en api/config.php (o variables de entorno) para enviar a Gmail. En prueba local, el código aleatorio de 6 dígitos (3 min, 3 intentos) está en el error.log de Apache/PHP.'
            : 'Dispositivo no reconocido. Enviamos un código aleatorio de 6 dígitos a tu correo ' . $envio2fa['correo_enmascarado'] . ' (válido 3 minutos, máximo 3 intentos).';

        responderJson(200, [
            'status'             => 'requires_2fa',
            'correo_enmascarado' => $envio2fa['correo_enmascarado'],
            'mensaje'            => $msg2fa,
            'csrf_token'         => obtenerCsrfToken(),
=======
        limpiarIntentosFallidos($pdo, $clavesRate);
        completarLoginSesion($pdo, $admin);
        responderJson(200, [
            'status'      => 'success',
            'usuario'     => $admin['usuario'],
            'nombre'      => $admin['nombre_completo'],
            'totp_activo' => false,
            'csrf_token'  => obtenerCsrfToken(),
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
        ]);
    } catch (Exception $e) {
        error_log('Error en login admin_auth: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'Error interno al validar credenciales.']);
    }
}

if ($action === 'verify_2fa') {
<<<<<<< HEAD
    if (!empty($payload['website'] ?? '')) {
        registrarLogSeguridad($pdo, null, 'BOT_BLOQUEADO', 'Honeypot activado en verify_2fa.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $adminId = (int)($_SESSION['admin_2fa_pendiente_id'] ?? 0);
    $pendienteTs = (int)($_SESSION['admin_2fa_pendiente_ts'] ?? 0);
    if ($adminId <= 0 || $pendienteTs <= 0 || (time() - $pendienteTs) > 600) {
        unset($_SESSION['admin_2fa_pendiente_id'], $_SESSION['admin_2fa_pendiente_ts']);
        responderJson(401, ['status' => 'error', 'mensaje' => 'Tu verificación expiró. Ingresa nuevamente tu correo y contraseña.']);
    }

    $clavesRate = ['ip:' . $ip, '2fa:' . $adminId];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate, 3, 900);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        registrarLogSeguridad($pdo, $adminId, 'BLOQUEO_RATE_LIMIT', 'Bloqueo tras 3 intentos incorrectos de código de verificación.');
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Agotaste los 3 intentos permitidos. Espera {$minutos} min antes de reintentar.",
        ]);
    }

    $codigo = (string)($payload['codigo_2fa'] ?? '');
    $verif = verificarCodigo2FA($pdo, $adminId, $codigo);

    if (!$verif['ok']) {
        registrarIntentoFallido($pdo, $clavesRate, 3, 900);
        registrarLogSeguridad($pdo, $adminId, '2FA_FAIL', 'Código de verificación inválido o expirado.');
        responderJson(401, [
            'status'     => 'error',
            'mensaje'    => $verif['mensaje'],
            'csrf_token' => obtenerCsrfToken(),
        ]);
    }

    $stmtA = $pdo->prepare("SELECT id_admin, usuario, correo, nombre_completo, activo FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmtA->execute([':id' => $adminId]);
    $admin = $stmtA->fetch(PDO::FETCH_ASSOC);
    if (!$admin || (int)$admin['activo'] !== 1) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'Cuenta administrativa inactiva o no encontrada.']);
    }

    limpiarIntentosFallidos($pdo, $clavesRate);
    limpiarIntentosFallidos($pdo, ['ip:' . $ip, 'user:' . strtolower((string)$admin['usuario'])]);

    $dispositivoId = autorizarDispositivoActual($pdo, $adminId, 30);
    completarLoginSesion($pdo, $admin, $dispositivoId);

    registrarLogSeguridad($pdo, $adminId, 'DISPOSITIVO_AUTORIZADO', 'Dispositivo verificado por correo y autorizado durante 30 días (' . resumirDispositivo(obtenerUserAgentCliente()) . ').');
    registrarLogSeguridad($pdo, $adminId, 'LOGIN_OK', 'Inicio de sesión completado tras verificación por correo.');

    responderJson(200, [
        'status'     => 'success',
        'usuario'    => $admin['usuario'],
        'correo'     => $admin['correo'] ?? '',
        'nombre'     => $admin['nombre_completo'],
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

if ($action === 'resend_2fa') {
    if (!empty($payload['website'] ?? '')) {
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $adminId = (int)($_SESSION['admin_2fa_pendiente_id'] ?? 0);
    $pendienteTs = (int)($_SESSION['admin_2fa_pendiente_ts'] ?? 0);
    if ($adminId <= 0 || $pendienteTs <= 0 || (time() - $pendienteTs) > 600) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'Sesión de verificación expirada. Inicia sesión nuevamente.']);
    }

    $clavesRate = ['ip:' . $ip, '2fa_resend:' . $adminId];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate, 5, 600);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        responderJson(429, ['status' => 'error', 'mensaje' => "Demasiados reenvíos. Espera {$minutos} min."]);
    }

    $stmtA = $pdo->prepare("SELECT id_admin, usuario, correo, nombre_completo, activo FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmtA->execute([':id' => $adminId]);
    $admin = $stmtA->fetch(PDO::FETCH_ASSOC);
    if (!$admin || (int)$admin['activo'] !== 1) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'Cuenta no disponible.']);
    }

    registrarIntentoFallido($pdo, ['2fa_resend:' . $adminId], 5, 600);
    $envio2fa = generarYEnviarCodigo2FACorreo($pdo, $admin, $ip);
    if (!$envio2fa['ok']) {
        registrarLogSeguridad($pdo, $adminId, '2FA_FAIL', 'Fallo al reenviar código al correo: ' . $envio2fa['error']);
        responderJson(500, ['status' => 'error', 'mensaje' => $envio2fa['error'], 'csrf_token' => obtenerCsrfToken()]);
    }

    $_SESSION['admin_2fa_pendiente_ts'] = time();
    registrarLogSeguridad($pdo, $adminId, '2FA_ENVIADO', 'Código de 6 dígitos reenviado al correo ' . $envio2fa['correo_enmascarado'] . '.');

    $msgResend = !empty($envio2fa['modo_local'])
        ? 'SMTP no configurado aún en api/config.php. El código aleatorio de prueba (3 min, 3 intentos) está en el error.log de Apache/PHP.'
        : 'Enviamos un nuevo código aleatorio de 6 dígitos a tu correo ' . $envio2fa['correo_enmascarado'] . ' (válido 3 minutos, 3 intentos).';

    responderJson(200, [
        'status'             => 'requires_2fa',
        'correo_enmascarado' => $envio2fa['correo_enmascarado'],
        'mensaje'            => $msgResend,
        'csrf_token'         => obtenerCsrfToken(),
    ]);
}

if ($action === 'request_password_reset') {
    if (!empty($payload['website'] ?? '') || !validarTiempoFormularioAuth(1)) {
        registrarLogSeguridad($pdo, null, 'BOT_BLOQUEADO', 'Envío automatizado en request_password_reset.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $identificador = trim((string)($payload['correo'] ?? $payload['usuario'] ?? ''));
    if ($identificador === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa el correo electrónico de tu cuenta administrativa.']);
    }

    $clavesRate = ['ip:' . $ip, 'reset_req:' . strtolower($identificador)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate, 5, 600);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        registrarLogSeguridad($pdo, null, 'BLOQUEO_RATE_LIMIT', "Exceso de solicitudes de recuperación para {$identificador}.");
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Has solicitado demasiados códigos. Espera {$minutos} min antes de volver a intentarlo.",
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
        ]);
    }

    try {
<<<<<<< HEAD
        $admin = buscarAdminPorIdentificador($pdo, $identificador);

        if ($admin && (int)$admin['activo'] === 1 && !empty($admin['correo'])) {
            $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hashCodigo = hash('sha256', $codigo);

            $upd = $pdo->prepare("
                UPDATE administradores
                SET reset_token_hash = :hash, reset_token_expira = DATE_ADD(NOW(), INTERVAL 5 MINUTE)
                WHERE id_admin = :id
            ");
            $upd->execute([':hash' => $hashCodigo, ':id' => (int)$admin['id_admin']]);

            $envio = enviarCorreoCodigoRecuperacion(
                (string)$admin['correo'],
                (string)($admin['nombre_completo'] ?? ''),
                $codigo
            );

            if (!$envio['ok']) {
                $pdo->prepare("UPDATE administradores SET reset_token_hash = NULL, reset_token_expira = NULL WHERE id_admin = :id")
                    ->execute([':id' => (int)$admin['id_admin']]);
                responderJson(500, [
                    'status'     => 'error',
                    'mensaje'    => $envio['error'],
                    'csrf_token' => obtenerCsrfToken(),
                ]);
            }
            registrarLogSeguridad($pdo, (int)$admin['id_admin'], 'PASSWORD_RESET_REQ', 'Código de recuperación enviado por correo.');
        } else {
            registrarIntentoFallido($pdo, $clavesRate, 5, 600);
            registrarLogSeguridad($pdo, null, 'PASSWORD_RESET_FAIL', "Solicitud de recuperación para correo desconocido: {$identificador}.");
        }

        responderJson(200, [
            'status'     => 'success',
            'mensaje'    => 'Si el correo está registrado, enviamos un código de verificación válido por 5 minutos. Revisa tu bandeja de entrada o spam.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error en request_password_reset: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'Error interno al enviar el código por correo.']);
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    }
}

if ($action === 'reset_password') {
    if (!empty($payload['website'] ?? '')) {
<<<<<<< HEAD
        registrarLogSeguridad($pdo, null, 'BOT_BLOQUEADO', 'Honeypot en reset_password.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $identificador = trim((string)($payload['correo'] ?? $payload['usuario'] ?? ''));
    $codigoCorreo = preg_replace('/\s+/', '', trim((string)($payload['codigo_correo'] ?? $payload['codigo_verificacion'] ?? '')));
    $nuevaPassword = (string)($payload['nueva_password'] ?? '');
    $confirmPassword = (string)($payload['confirmar_password'] ?? '');

    if ($identificador === '' || $codigoCorreo === '' || $nuevaPassword === '' || $confirmPassword === '') {
=======
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $usuario = trim((string)($payload['usuario'] ?? ''));
    $codigoVerif = trim((string)($payload['codigo_verificacion'] ?? ''));
    $nuevaPassword = (string)($payload['nueva_password'] ?? '');
    $confirmPassword = (string)($payload['confirmar_password'] ?? '');

    if ($usuario === '' || $codigoVerif === '' || $nuevaPassword === '' || $confirmPassword === '') {
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
        responderJson(400, ['status' => 'error', 'mensaje' => 'Completa todos los campos obligatorios.']);
    }
    if ($nuevaPassword !== $confirmPassword) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Las contraseñas ingresadas no coinciden.']);
    }

    $errorPolitica = validarPoliticaPassword($nuevaPassword);
    if ($errorPolitica !== null) {
        responderJson(400, ['status' => 'error', 'mensaje' => $errorPolitica]);
    }

<<<<<<< HEAD
    $clavesRate = ['ip:' . $ip, 'reset:' . strtolower($identificador)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate, 5, 900);
=======
    $clavesRate = ['ip:' . $ip, 'reset:' . strtolower($usuario)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate);
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Demasiados intentos fallidos. Espera {$minutos} min antes de reintentar.",
        ]);
    }

    try {
<<<<<<< HEAD
        $admin = buscarAdminPorIdentificador($pdo, $identificador);

        if (!$admin || (int)$admin['activo'] !== 1) {
            registrarIntentoFallido($pdo, $clavesRate, 5, 900);
            responderJson(401, ['status' => 'error', 'mensaje' => 'Código inválido o expirado.']);
        }

        $stmtV = $pdo->prepare("
            SELECT reset_token_hash,
                   (reset_token_expira IS NOT NULL AND reset_token_expira >= NOW()) AS token_vigente
            FROM administradores
            WHERE id_admin = :id AND activo = 1
            LIMIT 1
        ");
        $stmtV->execute([':id' => (int)$admin['id_admin']]);
        $estadoToken = $stmtV->fetch(PDO::FETCH_ASSOC);

        $tokenHash = (string)($estadoToken['reset_token_hash'] ?? '');
        $tokenVigente = !empty($estadoToken['token_vigente']);

        if ($tokenHash === '' || !$tokenVigente) {
            registrarIntentoFallido($pdo, $clavesRate, 5, 900);
            responderJson(401, ['status' => 'error', 'mensaje' => 'El código de verificación expiró (5 minutos). Solicita uno nuevo a tu correo.']);
        }

        $hashRecibido = hash('sha256', $codigoCorreo);
        if (!hash_equals($tokenHash, $hashRecibido)) {
            registrarIntentoFallido($pdo, $clavesRate, 5, 900);
            registrarLogSeguridad($pdo, (int)$admin['id_admin'], 'PASSWORD_RESET_FAIL', 'Código de recuperación por correo incorrecto.');
            responderJson(401, ['status' => 'error', 'mensaje' => 'El código recibido por correo es incorrecto.']);
        }

        $nuevoHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("
            UPDATE administradores
            SET password_hash = :hash, reset_token_hash = NULL, reset_token_expira = NULL
            WHERE id_admin = :id
        ");
        $upd->execute([':hash' => $nuevoHash, ':id' => (int)$admin['id_admin']]);

        // Por seguridad, revocar dispositivos al restablecer contraseña
        revocarTodosLosDispositivos($pdo, (int)$admin['id_admin']);
        limpiarIntentosFallidos($pdo, $clavesRate);
        limpiarIntentosFallidos($pdo, ['ip:' . $ip, 'user:' . strtolower($identificador)]);
        registrarLogSeguridad($pdo, (int)$admin['id_admin'], 'PASSWORD_RESET', 'Contraseña restablecida y dispositivos revocados.');
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920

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

<<<<<<< HEAD
// =========================================================================
// ACCIONES AUTENTICADAS (REQUIEREN SESIÓN ACTIVA Y DISPOSITIVO NO REVOCADO)
// =========================================================================
if (!validarSesionYDispositivoActivo($pdo)) {
    responderJson(401, ['status' => 'error', 'mensaje' => 'Sesión o dispositivo no autorizado. Inicia sesión nuevamente.']);
}

$adminId = (int)$_SESSION['admin_id'];
$devActualId = (int)($_SESSION['admin_dispositivo_id'] ?? 0);

if ($action === 'update_email') {
    $passwordActual = (string)($payload['password_actual'] ?? '');
    $nuevoCorreo = trim((string)($payload['nuevo_correo'] ?? ''));

    if ($passwordActual === '' || $nuevoCorreo === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa tu contraseña actual y el nuevo correo electrónico.']);
    }
    if (!filter_var($nuevoCorreo, FILTER_VALIDATE_EMAIL)) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa un correo electrónico válido.']);
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    }

    $stmt = $pdo->prepare("SELECT id_admin, password_hash FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmt->execute([':id' => $adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
<<<<<<< HEAD

=======
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    if (!$admin || !password_verify($passwordActual, $admin['password_hash'])) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.']);
    }

<<<<<<< HEAD
    $dup = $pdo->prepare("SELECT id_admin FROM administradores WHERE LOWER(correo) = LOWER(:correo) AND id_admin <> :id LIMIT 1");
    $dup->execute([':correo' => $nuevoCorreo, ':id' => $adminId]);
    if ($dup->fetch()) {
        responderJson(409, ['status' => 'error', 'mensaje' => 'Ese correo electrónico ya está asociado a otra cuenta.']);
    }

    $upd = $pdo->prepare("UPDATE administradores SET correo = :correo WHERE id_admin = :id");
    $upd->execute([':correo' => $nuevoCorreo, ':id' => $adminId]);
    $_SESSION['admin_correo'] = $nuevoCorreo;
    registrarLogSeguridad($pdo, $adminId, 'CORREO_ACTUALIZADO', 'Correo administrativo actualizado.');

    responderJson(200, [
        'status'     => 'success',
        'mensaje'    => 'Correo electrónico actualizado correctamente.',
        'correo'     => $nuevoCorreo,
        'csrf_token' => obtenerCsrfToken(),
=======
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
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    ]);
}

if ($action === 'change_password') {
    $passwordActual = (string)($payload['password_actual'] ?? '');
    $nuevaPassword = (string)($payload['nueva_password'] ?? '');
    $confirmPassword = (string)($payload['confirmar_password'] ?? '');
<<<<<<< HEAD
=======
    $codigo = trim((string)($payload['codigo'] ?? ''));
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920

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

<<<<<<< HEAD
    $stmt = $pdo->prepare("SELECT id_admin, password_hash FROM administradores WHERE id_admin = :id LIMIT 1");
=======
    $stmt = $pdo->prepare("SELECT id_admin, password_hash, totp_secret, totp_activo, totp_ultimo_step FROM administradores WHERE id_admin = :id LIMIT 1");
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    $stmt->execute([':id' => $adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || !password_verify($passwordActual, $admin['password_hash'])) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.']);
    }

<<<<<<< HEAD
=======
    if ((int)($admin['totp_activo'] ?? 0) === 1 && !empty($admin['totp_secret'])) {
        $ultimoStep = isset($admin['totp_ultimo_step']) ? (int)$admin['totp_ultimo_step'] : null;
        $stepValido = verificarCodigoTotp($admin['totp_secret'], $codigo, $ultimoStep);
        if ($stepValido === null) {
            responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa el código 2FA vigente de 6 dígitos para cambiar tu contraseña.']);
        }
        $pdo->prepare("UPDATE administradores SET totp_ultimo_step = :step WHERE id_admin = :id")
            ->execute([':step' => $stepValido, ':id' => $adminId]);
    }

>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    $nuevoHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE administradores SET password_hash = :hash WHERE id_admin = :id");
    $upd->execute([':hash' => $nuevoHash, ':id' => $adminId]);

<<<<<<< HEAD
    revocarOtrosDispositivos($pdo, $adminId, $devActualId);
    registrarLogSeguridad($pdo, $adminId, 'PASSWORD_ACTUALIZADO', 'Contraseña cambiada y otros dispositivos revocados.');
    session_regenerate_id(true);

=======
    session_regenerate_id(true);
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
    responderJson(200, [
        'status'     => 'success',
        'mensaje'    => 'Contraseña actualizada correctamente en el servidor.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

<<<<<<< HEAD
if ($action === 'list_devices') {
    $dispositivos = listarDispositivosAdmin($pdo, $adminId);
    foreach ($dispositivos as &$d) {
        $d['es_actual'] = ((int)$d['id_dispositivo'] === $devActualId);
    }
    unset($d);

    responderJson(200, [
        'status'            => 'success',
        'dispositivos'      => $dispositivos,
        'current_device_id' => $devActualId,
        'csrf_token'        => obtenerCsrfToken(),
    ]);
}

if ($action === 'revoke_device') {
    $targetId = (int)($payload['id_dispositivo'] ?? 0);
    if ($targetId <= 0) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'ID de dispositivo inválido.']);
    }

    $ok = revocarDispositivo($pdo, $adminId, $targetId);
    if ($ok) {
        registrarLogSeguridad($pdo, $adminId, 'DISPOSITIVO_REVOCADO', "Se revocó el dispositivo #{$targetId}.");
    }

    $revocoActual = ($targetId === $devActualId);
    if ($revocoActual) {
        cerrarSesionCompleta();
        limpiarCookieDispositivo();
        $nuevoCsrf = obtenerCsrfToken();
        responderJson(200, [
            'status'          => 'success',
            'revoked_current' => true,
            'mensaje'         => 'Dispositivo actual revocado. Deberás volver a verificarlo por correo.',
            'csrf_token'      => $nuevoCsrf,
        ]);
    }

    responderJson(200, [
        'status'          => 'success',
        'revoked_current' => false,
        'mensaje'         => $ok ? 'Dispositivo revocado correctamente.' : 'El dispositivo ya estaba revocado.',
        'csrf_token'      => obtenerCsrfToken(),
    ]);
}

if ($action === 'revoke_other_devices') {
    $count = revocarOtrosDispositivos($pdo, $adminId, $devActualId);
    registrarLogSeguridad($pdo, $adminId, 'DISPOSITIVO_REVOCADO', "Se revocaron {$count} dispositivos adicionales.");
    responderJson(200, [
        'status'     => 'success',
        'revocados'  => $count,
        'mensaje'    => $count > 0 ? "Se revocaron {$count} dispositivo(s)." : 'No hay otros dispositivos activos por revocar.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

if ($action === 'security_logs') {
    $logs = obtenerLogsSeguridad($pdo, 50);
    responderJson(200, [
        'status'     => 'success',
        'logs'       => $logs,
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

=======
>>>>>>> 816d154a3e9b2c15ea15e254fdbc1c4d4eb40920
responderJson(400, ['status' => 'error', 'mensaje' => 'Acción de autenticación no reconocida.']);
