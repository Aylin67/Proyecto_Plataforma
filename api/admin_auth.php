<?php
// api/admin_auth.php - Autenticación segura en servidor con CSRF, anti-bots, dispositivo confiable (30 días), verificación por correo (3 min, 3 intentos, 1 uso), rate-limit y auditoría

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

function completarLoginSesion(PDO $pdo, array $admin, int $dispositivoId): void
{
    session_regenerate_id(true);
    $_SESSION['admin_autenticado'] = true;
    $_SESSION['admin_id'] = (int)$admin['id_admin'];
    $_SESSION['admin_dispositivo_id'] = $dispositivoId;
    $_SESSION['admin_usuario'] = $admin['usuario'];
    $_SESSION['admin_correo'] = $admin['correo'] ?? '';
    $_SESSION['admin_nombre'] = $admin['nombre_completo'];
    $_SESSION['admin_rol'] = (string)($admin['rol'] ?? 'usuario');
    $_SESSION['admin_ultima_actividad'] = time();
    unset($_SESSION['admin_2fa_pendiente_id'], $_SESSION['admin_2fa_pendiente_ts']);

    try {
        $upd = $pdo->prepare("UPDATE administradores SET ultimo_login = NOW() WHERE id_admin = :id");
        $upd->execute([':id' => (int)$admin['id_admin']]);
    } catch (Exception $e) {}
}

require_once __DIR__ . '/conexion.php';
asegurarEsquemaSeguridad($pdo);
bloquearSiEsBot($pdo, 'admin_auth:' . ($action !== '' ? $action : 'unknown'), true);

$ip = obtenerIpCliente();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'plataforma_datos') {
    try {
        responderJson(200, [
            'status'    => 'success',
            'registros' => obtenerDatosPlataformaServidor($pdo),
        ]);
    } catch (Exception $e) {
        error_log('Error consultando plataforma_datos: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudieron consultar los datos de la plataforma.']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'status') {
    marcarInicioFormularioAuth();
    $autenticado = validarSesionYDispositivoActivo($pdo);
    $fotoPerfil = '';
    $loginLogo = '';
    $esPrincipal = false;
    $rolActual = '';
    if ($autenticado && !empty($_SESSION['admin_id'])) {
        $aidStatus = (int)$_SESSION['admin_id'];
        $fotoPerfil = obtenerFotoPerfilAdmin($pdo, $aidStatus) ?? '';
        $loginLogo = obtenerLogoLoginAdmin($pdo, $aidStatus) ?? '';
        $esPrincipal = esAdminPrincipal($pdo, $aidStatus);
        $rolActual = $esPrincipal ? 'admin' : (string)($_SESSION['admin_rol'] ?? 'usuario');
    }

    responderJson(200, [
        'status'             => 'success',
        'autenticado'        => $autenticado,
        'usuario'            => $autenticado ? ($_SESSION['admin_usuario'] ?? '') : '',
        'correo'             => $autenticado ? ($_SESSION['admin_correo'] ?? '') : '',
        'nombre'             => $autenticado ? ($_SESSION['admin_nombre'] ?? '') : '',
        'rol'                => $rolActual,
        'es_admin_principal' => $esPrincipal,
        'foto_perfil'        => $fotoPerfil,
        'login_logo'         => $loginLogo,
        'csrf_token'         => obtenerCsrfToken(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ['status' => 'error', 'mensaje' => 'Método no permitido.']);
}

$csrfRecibido = $payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verificarCsrfToken($csrfRecibido)) {
    registrarLogSeguridad($pdo, $_SESSION['admin_id'] ?? null, 'ACCESO_DENEGADO', "CSRF inválido en acción {$action}.");
    responderJson(403, [
        'status'     => 'error',
        'mensaje'    => 'Token de seguridad expirado o inválido. Recarga la página e inténtalo de nuevo.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

if ($action === 'logout') {
    $aid = !empty($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
    if ($aid !== null) {
        registrarLogSeguridad($pdo, $aid, 'LOGOUT', 'Cierre de sesión manual de la administradora.');
    }
    cerrarSesionCompleta();
    $nuevoToken = obtenerCsrfToken();
    marcarInicioFormularioAuth();
    responderJson(200, [
        'status'     => 'success',
        'mensaje'    => 'Sesión cerrada de forma segura.',
        'csrf_token' => $nuevoToken,
    ]);
}

if ($action === 'login') {
    if (!empty($payload['website'] ?? '') || !validarTiempoFormularioAuth(0.25)) {
        registrarLogSeguridad($pdo, null, 'BOT_BLOQUEADO', 'Envío automatizado o honeypot detectado en login.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $identificador = trim((string)($payload['usuario'] ?? $payload['username'] ?? $payload['correo'] ?? ''));
    $password = (string)($payload['password'] ?? '');

    if ($identificador === '' || $password === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa tu correo o usuario y tu contraseña.']);
    }

    $clavesRate = ['ip:' . $ip, 'user:' . strtolower($identificador)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate, 5, 900);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        registrarLogSeguridad($pdo, null, 'BLOQUEO_RATE_LIMIT', "Bloqueo temporal en login para identificador {$identificador}.");
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Demasiados intentos fallidos. Por seguridad espera {$minutos} min antes de reintentar.",
        ]);
    }

    try {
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
        $motivoNoReconocido = null;
        $dispositivo = verificarDispositivoConfiable($pdo, $adminId, $motivoNoReconocido);

        if ($dispositivo !== null) {
            limpiarIntentosFallidos($pdo, $clavesRate);
            completarLoginSesion($pdo, $admin, (int)$dispositivo['id_dispositivo']);
            $infoDisp = (string)($dispositivo['dispositivo_info'] ?? resumirDispositivo(obtenerUserAgentCliente()));
            registrarLogSeguridad($pdo, $adminId, 'LOGIN_OK', "Acceso permitido en dispositivo reconocido ({$infoDisp}).");

            $notificacionEnviada = false;
            if (!empty($admin['correo'])) {
                $notif = enviarCorreoNotificacionInicioSesion(
                    (string)$admin['correo'],
                    (string)($admin['nombre_completo'] ?? ''),
                    $ip,
                    $infoDisp,
                    false
                );
                if (!empty($notif['ok'])) {
                    $notificacionEnviada = true;
                    registrarLogSeguridad($pdo, $adminId, 'NOTIFICACION_LOGIN', 'Notificación de inicio de sesión enviada al correo registrado.');
                } else {
                    error_log('No se pudo enviar notificación de inicio de sesión: ' . ($notif['error'] ?? 'Error desconocido'));
                }
            }

            responderJson(200, [
                'status'                => 'success',
                'usuario'               => $admin['usuario'],
                'correo'                => $admin['correo'] ?? '',
                'nombre'                => $admin['nombre_completo'],
                'rol'                   => (string)($admin['rol'] ?? 'usuario'),
                'es_admin_principal'    => esAdminPrincipal($pdo, $adminId),
                'debe_cambiar_password' => !empty($admin['debe_cambiar_password']),
                'notificacion_correo'   => $notificacionEnviada,
                'csrf_token'            => obtenerCsrfToken(),
            ]);
        }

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

        $detalleMotivo = $motivoNoReconocido ? " ({$motivoNoReconocido})" : '';
        registrarLogSeguridad($pdo, $adminId, '2FA_ENVIADO', 'Dispositivo no reconocido' . $detalleMotivo . '. Código aleatorio de 6 dígitos enviado al correo ' . $envio2fa['correo_enmascarado'] . ' (válido 3 min).');

        $msg2fa = !empty($envio2fa['modo_local'])
            ? 'SMTP no configurado aún en api/config.php (o variables de entorno) para enviar a Gmail. En prueba local, el código aleatorio de 6 dígitos (3 min, 3 intentos) está en el error.log de Apache/PHP.'
            : 'Dispositivo no reconocido. Enviamos un código aleatorio de 6 dígitos a tu correo ' . $envio2fa['correo_enmascarado'] . ' (válido 3 minutos, máximo 3 intentos).';

        responderJson(200, [
            'status'             => 'requires_2fa',
            'correo_enmascarado' => $envio2fa['correo_enmascarado'],
            'mensaje'            => $msg2fa,
            'csrf_token'         => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error en login admin_auth: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'Error interno al validar credenciales.']);
    }
}

if ($action === 'verify_2fa') {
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

    $stmtA = $pdo->prepare("SELECT id_admin, usuario, correo, nombre_completo, activo, rol, debe_cambiar_password FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmtA->execute([':id' => $adminId]);
    $admin = $stmtA->fetch(PDO::FETCH_ASSOC);
    if (!$admin || (int)$admin['activo'] !== 1) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'Cuenta administrativa inactiva o no encontrada.']);
    }

    limpiarIntentosFallidos($pdo, $clavesRate);
    limpiarIntentosFallidos($pdo, ['ip:' . $ip, 'user:' . strtolower((string)$admin['usuario'])]);

    $dispositivoId = autorizarDispositivoActual($pdo, $adminId, 30);
    completarLoginSesion($pdo, $admin, $dispositivoId);

    $infoDispNuevo = resumirDispositivo(obtenerUserAgentCliente());
    registrarLogSeguridad($pdo, $adminId, 'DISPOSITIVO_AUTORIZADO', 'Dispositivo verificado por correo y autorizado durante 30 días (' . $infoDispNuevo . ').');
    registrarLogSeguridad($pdo, $adminId, 'LOGIN_OK', 'Inicio de sesión completado tras verificación por correo.');

    $notificacionEnviada = false;
    if (!empty($admin['correo'])) {
        $notif = enviarCorreoNotificacionInicioSesion(
            (string)$admin['correo'],
            (string)($admin['nombre_completo'] ?? ''),
            $ip,
            $infoDispNuevo,
            true
        );
        if (!empty($notif['ok'])) {
            $notificacionEnviada = true;
            registrarLogSeguridad($pdo, $adminId, 'NOTIFICACION_LOGIN', 'Notificación de inicio de sesión en nuevo dispositivo enviada al correo registrado.');
        } else {
            error_log('No se pudo enviar notificación de inicio de sesión (2FA): ' . ($notif['error'] ?? 'Error desconocido'));
        }
    }

    responderJson(200, [
        'status'                => 'success',
        'usuario'               => $admin['usuario'],
        'correo'                => $admin['correo'] ?? '',
        'nombre'                => $admin['nombre_completo'],
        'rol'                   => (string)($admin['rol'] ?? 'usuario'),
        'es_admin_principal'    => esAdminPrincipal($pdo, $adminId),
        'debe_cambiar_password' => !empty($admin['debe_cambiar_password']),
        'notificacion_correo'   => $notificacionEnviada,
        'csrf_token'            => obtenerCsrfToken(),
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
    if (!empty($payload['website'] ?? '') || !validarTiempoFormularioAuth(0.25)) {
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
        ]);
    }

    try {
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
    }
}

if ($action === 'reset_password') {
    if (!empty($payload['website'] ?? '')) {
        registrarLogSeguridad($pdo, null, 'BOT_BLOQUEADO', 'Honeypot en reset_password.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solicitud bloqueada por seguridad.']);
    }

    $identificador = trim((string)($payload['correo'] ?? $payload['usuario'] ?? ''));
    $codigoCorreo = preg_replace('/\s+/', '', trim((string)($payload['codigo_correo'] ?? $payload['codigo_verificacion'] ?? '')));
    $nuevaPassword = (string)($payload['nueva_password'] ?? '');
    $confirmPassword = (string)($payload['confirmar_password'] ?? '');

    if ($identificador === '' || $codigoCorreo === '' || $nuevaPassword === '' || $confirmPassword === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Completa todos los campos obligatorios.']);
    }
    if ($nuevaPassword !== $confirmPassword) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Las contraseñas ingresadas no coinciden.']);
    }

    $errorPolitica = validarPoliticaPassword($nuevaPassword);
    if ($errorPolitica !== null) {
        responderJson(400, ['status' => 'error', 'mensaje' => $errorPolitica]);
    }

    $clavesRate = ['ip:' . $ip, 'reset:' . strtolower($identificador)];
    $segundosBloqueo = verificarRateLimit($pdo, $clavesRate, 5, 900);
    if ($segundosBloqueo !== null) {
        $minutos = max(1, (int)ceil($segundosBloqueo / 60));
        responderJson(429, [
            'status'  => 'error',
            'mensaje' => "Demasiados intentos fallidos. Espera {$minutos} min antes de reintentar.",
        ]);
    }

    try {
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
            SET password_hash = :hash, debe_cambiar_password = 0, reset_token_hash = NULL, reset_token_expira = NULL
            WHERE id_admin = :id
        ");
        $upd->execute([':hash' => $nuevoHash, ':id' => (int)$admin['id_admin']]);

        // Por seguridad, revocar dispositivos al restablecer contraseña
        revocarTodosLosDispositivos($pdo, (int)$admin['id_admin']);
        limpiarIntentosFallidos($pdo, $clavesRate);
        limpiarIntentosFallidos($pdo, ['ip:' . $ip, 'user:' . strtolower($identificador)]);
        registrarLogSeguridad($pdo, (int)$admin['id_admin'], 'PASSWORD_RESET', 'Contraseña restablecida y dispositivos revocados.');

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

// ACCIONES AUTENTICADAS REQUIEREN SESIÓN ACTIVA Y DISPOSITIVO NO REVOCADO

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
    }

    $stmt = $pdo->prepare("SELECT id_admin, password_hash FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmt->execute([':id' => $adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || !password_verify($passwordActual, $admin['password_hash'])) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.']);
    }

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
    ]);
}

if ($action === 'change_password') {
    $passwordActual = (string)($payload['password_actual'] ?? '');
    $nuevaPassword = (string)($payload['nueva_password'] ?? '');
    $confirmPassword = (string)($payload['confirmar_password'] ?? '');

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

    $stmt = $pdo->prepare("SELECT id_admin, password_hash FROM administradores WHERE id_admin = :id LIMIT 1");
    $stmt->execute([':id' => $adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || !password_verify($passwordActual, $admin['password_hash'])) {
        responderJson(401, ['status' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.']);
    }

    $nuevoHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE administradores SET password_hash = :hash WHERE id_admin = :id");
    $upd->execute([':hash' => $nuevoHash, ':id' => $adminId]);

    revocarOtrosDispositivos($pdo, $adminId, $devActualId);
    registrarLogSeguridad($pdo, $adminId, 'PASSWORD_ACTUALIZADO', 'Contraseña cambiada y otros dispositivos revocados.');
    session_regenerate_id(true);

    responderJson(200, [
        'status'     => 'success',
        'mensaje'    => 'Contraseña actualizada correctamente en el servidor.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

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

if ($action === 'update_profile_photo') {
    $foto = (string)($payload['foto'] ?? '');
    $val = validarImagenDataUrl($foto, 2097152);
    if (!$val['ok']) {
        responderJson(400, ['status' => 'error', 'mensaje' => $val['error'], 'csrf_token' => obtenerCsrfToken()]);
    }
    try {
        guardarFotoPerfilAdmin($pdo, $adminId, $val['data_url']);
        registrarLogSeguridad($pdo, $adminId, 'FOTO_PERFIL_ACTUALIZADA', 'Foto de perfil de administradora guardada en base de datos.');
        responderJson(200, [
            'status'      => 'success',
            'foto_perfil' => $val['data_url'],
            'mensaje'     => 'Foto de perfil guardada permanentemente en la base de datos.',
            'csrf_token'  => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error guardando foto de perfil: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo guardar la foto de perfil en la base de datos.']);
    }
}

if ($action === 'delete_profile_photo') {
    try {
        guardarFotoPerfilAdmin($pdo, $adminId, null);
        registrarLogSeguridad($pdo, $adminId, 'FOTO_PERFIL_ELIMINADA', 'Foto de perfil de administradora eliminada.');
        responderJson(200, [
            'status'      => 'success',
            'foto_perfil' => '',
            'mensaje'     => 'Foto de perfil eliminada correctamente.',
            'csrf_token'  => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error eliminando foto de perfil: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo eliminar la foto de perfil.']);
    }
}

if ($action === 'update_login_logo') {
    if (!esAdminPrincipal($pdo, $adminId)) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Intento no autorizado de modificar el logo del login.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solo la administradora principal puede cambiar el logo del login.', 'csrf_token' => obtenerCsrfToken()]);
    }
    $logo = (string)($payload['logo'] ?? '');
    $val = validarImagenDataUrl($logo, 2097152);
    if (!$val['ok']) {
        responderJson(400, ['status' => 'error', 'mensaje' => $val['error'], 'csrf_token' => obtenerCsrfToken()]);
    }
    try {
        guardarLogoLoginAdmin($pdo, $adminId, $val['data_url']);
        registrarLogSeguridad($pdo, $adminId, 'LOGO_LOGIN_ACTUALIZADO', 'Logo de la pantalla de inicio de sesión actualizado en administradores.');
        responderJson(200, [
            'status'     => 'success',
            'login_logo' => $val['data_url'],
            'mensaje'    => 'Logo del login guardado correctamente.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error guardando logo del login: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo guardar el logo en la base de datos.']);
    }
}

if ($action === 'delete_login_logo') {
    if (!esAdminPrincipal($pdo, $adminId)) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Intento no autorizado de restablecer el logo del login.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solo la administradora principal puede restablecer el logo del login.', 'csrf_token' => obtenerCsrfToken()]);
    }
    try {
        guardarLogoLoginAdmin($pdo, $adminId, null);
        registrarLogSeguridad($pdo, $adminId, 'LOGO_LOGIN_RESTABLECIDO', 'Logo de inicio de sesión restablecido.');
        responderJson(200, [
            'status'     => 'success',
            'login_logo' => '',
            'mensaje'    => 'Logo del login restablecido correctamente.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error restableciendo logo del login: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo restablecer el logo del login.']);
    }
}

if ($action === 'update_profile_name') {
    $nuevoNombre = trim((string)($payload['nombre_completo'] ?? $payload['nombre'] ?? ''));
    if (mb_strlen($nuevoNombre, 'UTF-8') < 2 || mb_strlen($nuevoNombre, 'UTF-8') > 100) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa un nombre válido (entre 2 y 100 caracteres).', 'csrf_token' => obtenerCsrfToken()]);
    }
    try {
        $pdo->prepare("UPDATE administradores SET nombre_completo = :nombre WHERE id_admin = :id")
            ->execute([':nombre' => $nuevoNombre, ':id' => $adminId]);
        $_SESSION['admin_nombre'] = $nuevoNombre;
        registrarLogSeguridad($pdo, $adminId, 'PERFIL_ACTUALIZADO', 'Nombre de perfil actualizado.');
        responderJson(200, [
            'status'     => 'success',
            'nombre'     => $nuevoNombre,
            'mensaje'    => 'Nombre actualizado correctamente.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error actualizando nombre de perfil: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo actualizar el nombre.']);
    }
}

if ($action === 'complete_first_password') {
    $mantenerActual = !empty($payload['mantener_actual']);
    try {
        if ($mantenerActual) {
            $pdo->prepare("UPDATE administradores SET debe_cambiar_password = 0 WHERE id_admin = :id")
                ->execute([':id' => $adminId]);
            responderJson(200, [
                'status'     => 'success',
                'mensaje'    => 'Acceso confirmado. Redirigiendo al panel...',
                'csrf_token' => obtenerCsrfToken(),
            ]);
        }

        $nuevaPassword = (string)($payload['nueva_password'] ?? '');
        $confirmPassword = (string)($payload['confirmar_password'] ?? '');
        if ($nuevaPassword === '' || $confirmPassword === '') {
            responderJson(400, ['status' => 'error', 'mensaje' => 'Completa la nueva contraseña y su confirmación.']);
        }
        if ($nuevaPassword !== $confirmPassword) {
            responderJson(400, ['status' => 'error', 'mensaje' => 'Las contraseñas no coinciden.']);
        }
        $errorPolitica = validarPoliticaPassword($nuevaPassword);
        if ($errorPolitica !== null) {
            responderJson(400, ['status' => 'error', 'mensaje' => $errorPolitica]);
        }

        $nuevoHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE administradores SET password_hash = :hash, debe_cambiar_password = 0 WHERE id_admin = :id")
            ->execute([':hash' => $nuevoHash, ':id' => $adminId]);
        registrarLogSeguridad($pdo, $adminId, 'PASSWORD_ACTUALIZADO', 'Usuaria estableció su contraseña personal en el primer acceso.');
        session_regenerate_id(true);

        responderJson(200, [
            'status'     => 'success',
            'mensaje'    => 'Contraseña guardada correctamente. Redirigiendo al panel...',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error en complete_first_password: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo guardar la nueva contraseña.']);
    }
}

if ($action === 'save_plataforma_categoria' || $action === 'reset_plataforma_categoria') {
    $clave = trim((string)($payload['clave'] ?? ''));
    if (!in_array($clave, clavesDatosPlataformaPermitidas(), true)) {
        responderJson(400, [
            'status'     => 'error',
            'mensaje'    => 'Categoría de datos no permitida.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    }

    try {
        asegurarTablaDatosPlataforma($pdo);

        if ($action === 'reset_plataforma_categoria') {
            $stmt = $pdo->prepare("
                INSERT INTO plataforma_datos_categorias (clave, datos_json, actualizado_por, actualizado_en)
                VALUES (:clave, :json, :admin, NOW())
                ON DUPLICATE KEY UPDATE
                    datos_json = VALUES(datos_json),
                    actualizado_por = VALUES(actualizado_por),
                    actualizado_en = NOW()
            ");
            $stmt->execute([
                ':clave' => $clave,
                ':json'  => '{"__reset":true}',
                ':admin' => $adminId,
            ]);
            registrarLogSeguridad($pdo, $adminId, 'DATOS_RESTABLECIDOS', "Se restableció la categoría {$clave}.");
            responderJson(200, [
                'status'     => 'success',
                'mensaje'    => 'Categoría restablecida en la base de datos.',
                'csrf_token' => obtenerCsrfToken(),
            ]);
        }

        if (!array_key_exists('datos', $payload)) {
            responderJson(400, ['status' => 'error', 'mensaje' => 'Faltan los datos a guardar.']);
        }
        $datos = $payload['datos'];
        if (is_string($datos)) {
            $decodificado = json_decode($datos, true);
            if (!is_array($decodificado)) {
                responderJson(400, ['status' => 'error', 'mensaje' => 'Formato JSON inválido.']);
            }
            $jsonFinal = json_encode($decodificado, JSON_UNESCAPED_UNICODE);
        } elseif (is_array($datos)) {
            $jsonFinal = json_encode($datos, JSON_UNESCAPED_UNICODE);
        } else {
            responderJson(400, ['status' => 'error', 'mensaje' => 'Formato de datos inválido.']);
        }

        if (!is_string($jsonFinal) || strlen($jsonFinal) > 2 * 1024 * 1024) {
            responderJson(400, ['status' => 'error', 'mensaje' => 'El tamaño de los datos excede el límite permitido.']);
        }

        $stmt = $pdo->prepare("
            INSERT INTO plataforma_datos_categorias (clave, datos_json, actualizado_por, actualizado_en)
            VALUES (:clave, :json, :admin, NOW())
            ON DUPLICATE KEY UPDATE
                datos_json = VALUES(datos_json),
                actualizado_por = VALUES(actualizado_por),
                actualizado_en = NOW()
        ");
        $stmt->execute([
            ':clave' => $clave,
            ':json'  => $jsonFinal,
            ':admin' => $adminId,
        ]);
        registrarLogSeguridad($pdo, $adminId, 'DATOS_ACTUALIZADOS', "Se guardaron cambios en {$clave}.");
        responderJson(200, [
            'status'     => 'success',
            'mensaje'    => 'Datos guardados correctamente en la base de datos.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error en plataforma_categoria: ' . $e->getMessage());
        responderJson(500, [
            'status'     => 'error',
            'mensaje'    => 'Error interno al guardar los datos en la base de datos.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    }
}

$LIMITE_USUARIAS = 4;

if ($action === 'list_users') {
    $adminPrincipal = obtenerAdminPrincipalInfo($pdo, $adminId);
    if ($adminPrincipal === null) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Intento no autorizado de listar usuarias.');
        responderJson(403, [
            'status'     => 'error',
            'mensaje'    => 'Solo la administradora principal puede gestionar usuarias.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    }

    try {
        $stmtU = $pdo->query("
            SELECT id_admin, usuario, correo, nombre_completo, foto_perfil, rol, activo, ultimo_login
            FROM administradores
            ORDER BY (rol = 'admin') DESC, id_admin DESC
        ");
        $usuarios = $stmtU ? ($stmtU->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $totalUsuarias = 0;
        foreach ($usuarios as $uItem) {
            if ((string)($uItem['rol'] ?? '') !== 'admin') {
                $totalUsuarias++;
            }
        }
        responderJson(200, [
            'status'          => 'success',
            'correo_admin'    => (string)$adminPrincipal['correo'],
            'limite_usuarias' => $LIMITE_USUARIAS,
            'total_usuarias'  => $totalUsuarias,
            'usuarios'        => $usuarios,
            'csrf_token'      => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error listando usuarios: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo consultar la lista de usuarias.']);
    }
}

if ($action === 'create_user') {
    $adminPrincipal = obtenerAdminPrincipalInfo($pdo, $adminId);
    if ($adminPrincipal === null) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Intento no autorizado de crear una usuaria.');
        responderJson(403, [
            'status'     => 'error',
            'mensaje'    => 'Solo la administradora principal con su correo válido puede crear usuarias.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    }

    $correoAdminConfirmado = trim((string)($payload['correo_admin'] ?? ''));
    if ($correoAdminConfirmado !== '' && strtolower($correoAdminConfirmado) !== strtolower((string)$adminPrincipal['correo'])) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Correo de autorización de administradora no coincide al crear usuaria.');
        responderJson(403, [
            'status'     => 'error',
            'mensaje'    => 'El correo de autorización no coincide con el correo válido de la administradora principal.',
            'csrf_token' => obtenerCsrfToken(),
        ]);
    }

    $totalUsuariasActual = (int)$pdo->query("SELECT COUNT(*) FROM administradores WHERE rol <> 'admin'")->fetchColumn();
    if ($totalUsuariasActual >= $LIMITE_USUARIAS) {
        responderJson(400, [
            'status'     => 'error',
            'mensaje'    => "Se alcanzó el límite máximo de {$LIMITE_USUARIAS} usuarias. Elimina una cuenta existente para registrar una nueva.",
            'csrf_token' => obtenerCsrfToken(),
        ]);
    }

    $nombre = trim((string)($payload['nombre_completo'] ?? $payload['nombre'] ?? ''));
    $usuarioInput = trim((string)($payload['usuario'] ?? ''));
    $correo = trim((string)($payload['correo'] ?? ''));
    $password = trim((string)($payload['password'] ?? ''));
    $confirmPassword = trim((string)($payload['confirmar_password'] ?? ''));
    $cuentaActiva = array_key_exists('activo', $payload) ? (!empty($payload['activo']) ? 1 : 0) : 1;
    $rolesPermitidos = ['Colaboradora', 'Capturista'];
    $rolRecibido = trim((string)($payload['rol'] ?? 'Colaboradora'));
    $rolFinal = in_array($rolRecibido, $rolesPermitidos, true) ? $rolRecibido : 'Colaboradora';

    if ($nombre === '' || $correo === '' || $password === '' || $confirmPassword === '') {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Completa los campos obligatorios para registrar a la usuaria.']);
    }
    if (mb_strlen($nombre, 'UTF-8') > 100) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'El nombre debe tener máximo 100 caracteres.']);
    }
    if ($usuarioInput !== '' && !preg_match('/\A[A-Za-z0-9._@-]{3,50}\z/', $usuarioInput)) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'El nombre de usuario debe tener de 3 a 50 caracteres (letras, números, punto, guion o guion bajo).']);
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Ingresa un correo electrónico válido.']);
    }
    if ($password !== $confirmPassword) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'Las contraseñas ingresadas no coinciden.']);
    }

    // La contraseña temporal es numérica de 6 dígitos para facilitar el primer acceso
    if (!preg_match('/\A[0-9]{6}\z/', $password)) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'La contraseña temporal debe tener exactamente 6 dígitos numéricos.']);
    }

    try {
        $dup = $pdo->prepare("SELECT id_admin FROM administradores WHERE LOWER(correo) = LOWER(:correo) LIMIT 1");
        $dup->execute([':correo' => $correo]);
        if ($dup->fetch()) {
            responderJson(409, ['status' => 'error', 'mensaje' => 'Ese correo electrónico ya está registrado.']);
        }

        if ($usuarioInput !== '') {
            $dupU = $pdo->prepare("SELECT id_admin FROM administradores WHERE LOWER(usuario) = LOWER(:u) LIMIT 1");
            $dupU->execute([':u' => $usuarioInput]);
            if ($dupU->fetch()) {
                responderJson(409, ['status' => 'error', 'mensaje' => 'Ese nombre de usuario ya está en uso.']);
            }
            $usuarioFinal = $usuarioInput;
        } else {
            $usuarioFinal = generarUsuarioUnicoDesdeCorreo($pdo, $correo);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $ins = $pdo->prepare("
            INSERT INTO administradores (usuario, correo, password_hash, nombre_completo, activo, rol, creado_por, debe_cambiar_password)
            VALUES (:usuario, :correo, :hash, :nombre, :activo, :rol, :creado_por, 1)
        ");
        $ins->execute([
            ':usuario'    => $usuarioFinal,
            ':correo'     => $correo,
            ':hash'       => $hash,
            ':nombre'     => $nombre,
            ':activo'     => $cuentaActiva,
            ':rol'        => $rolFinal,
            ':creado_por' => $adminId,
        ]);
        $nuevoId = (int)$pdo->lastInsertId();

        registrarLogSeguridad($pdo, $adminId, 'USUARIO_CREADO', "Administradora creó la cuenta de {$rolFinal} #{$nuevoId} ({$correo}).");

        $stmtU = $pdo->query("
            SELECT id_admin, usuario, correo, nombre_completo, foto_perfil, rol, activo, ultimo_login
            FROM administradores
            ORDER BY (rol = 'admin') DESC, id_admin DESC
        ");
        $usuarios = $stmtU ? ($stmtU->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $totalUsuarias = 0;
        foreach ($usuarios as $uItem) {
            if ((string)($uItem['rol'] ?? '') !== 'admin') {
                $totalUsuarias++;
            }
        }

        $respuestaJson = json_encode([
            'status'          => 'success',
            'mensaje'         => 'Usuaria guardada con éxito.',
            'correo_enviado'  => true,
            'limite_usuarias' => $LIMITE_USUARIAS,
            'total_usuarias'  => $totalUsuarias,
            'usuarios'        => $usuarios,
            'csrf_token'      => obtenerCsrfToken(),
        ], JSON_UNESCAPED_UNICODE);

        // Responder inmediatamente al navegador y enviar el correo de bienvenida sin bloquear la interfaz
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ignore_user_abort(true);
        http_response_code(200);
        header('Content-Length: ' . strlen((string)$respuestaJson));
        header('Connection: close');
        echo $respuestaJson;
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @flush();
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }

        $correoBienvenida = enviarCorreoBienvenidaUsuario($correo, $nombre, $password);
        if (empty($correoBienvenida['ok'])) {
            error_log('No se pudo enviar correo de bienvenida a nueva usuaria (' . $correo . '): ' . ($correoBienvenida['error'] ?? 'Error desconocido'));
        }
        exit;
    } catch (Exception $e) {
        error_log('Error creando usuaria: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'Error interno al crear la cuenta.']);
    }
}

if ($action === 'toggle_user_status') {
    $adminPrincipal = obtenerAdminPrincipalInfo($pdo, $adminId);
    if ($adminPrincipal === null) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Intento no autorizado de cambiar estado de usuaria.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solo la administradora principal puede modificar usuarias.', 'csrf_token' => obtenerCsrfToken()]);
    }

    $targetId = (int)($payload['id_admin'] ?? 0);
    $nuevoEstado = !empty($payload['activo']) ? 1 : 0;
    if ($targetId <= 0 || $targetId === $adminId) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'No puedes modificar el estado de la cuenta principal.']);
    }

    try {
        $stmtT = $pdo->prepare("SELECT id_admin, correo, rol FROM administradores WHERE id_admin = :id LIMIT 1");
        $stmtT->execute([':id' => $targetId]);
        $target = $stmtT->fetch(PDO::FETCH_ASSOC);
        if (!$target || (string)($target['rol'] ?? '') === 'admin') {
            responderJson(404, ['status' => 'error', 'mensaje' => 'Usuaria no encontrada o protegida.']);
        }

        $pdo->prepare("UPDATE administradores SET activo = :act WHERE id_admin = :id")
            ->execute([':act' => $nuevoEstado, ':id' => $targetId]);
        if ($nuevoEstado === 0) {
            revocarTodosLosDispositivos($pdo, $targetId);
        }

        $estadoTxt = $nuevoEstado === 1 ? 'activó' : 'desactivó';
        registrarLogSeguridad($pdo, $adminId, 'USUARIO_ACTUALIZADO', "Se {$estadoTxt} la cuenta de la usuaria #{$targetId} ({$target['correo']}).");

        $stmtU = $pdo->query("
            SELECT id_admin, usuario, correo, nombre_completo, foto_perfil, rol, activo, ultimo_login
            FROM administradores
            ORDER BY (rol = 'admin') DESC, id_admin DESC
        ");
        $usuarios = $stmtU ? ($stmtU->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $totalUsuarias = 0;
        foreach ($usuarios as $uItem) {
            if ((string)($uItem['rol'] ?? '') !== 'admin') {
                $totalUsuarias++;
            }
        }

        responderJson(200, [
            'status'          => 'success',
            'mensaje'         => $nuevoEstado === 1 ? 'Cuenta activada correctamente.' : 'Cuenta desactivada y sesiones cerradas.',
            'limite_usuarias' => $LIMITE_USUARIAS,
            'total_usuarias'  => $totalUsuarias,
            'usuarios'        => $usuarios,
            'csrf_token'      => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        error_log('Error actualizando estado de usuaria: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo actualizar el estado.']);
    }
}

if ($action === 'delete_user') {
    $adminPrincipal = obtenerAdminPrincipalInfo($pdo, $adminId);
    if ($adminPrincipal === null) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Intento no autorizado de eliminar usuaria.');
        responderJson(403, ['status' => 'error', 'mensaje' => 'Solo la administradora principal puede eliminar usuarias.', 'csrf_token' => obtenerCsrfToken()]);
    }

    $targetId = (int)($payload['id_admin'] ?? 0);
    if ($targetId <= 0 || $targetId === $adminId) {
        responderJson(400, ['status' => 'error', 'mensaje' => 'No se puede eliminar la cuenta principal.']);
    }

    try {
        $stmtT = $pdo->prepare("SELECT id_admin, correo, rol FROM administradores WHERE id_admin = :id LIMIT 1");
        $stmtT->execute([':id' => $targetId]);
        $target = $stmtT->fetch(PDO::FETCH_ASSOC);
        if (!$target || (string)($target['rol'] ?? '') === 'admin') {
            responderJson(404, ['status' => 'error', 'mensaje' => 'Usuaria no encontrada o protegida.']);
        }

        $pdo->beginTransaction();
        // Desvincular referencias en otras tablas para evitar errores de clave foránea al eliminar la cuenta
        try {
            $pdo->prepare("UPDATE admin_logs_seguridad SET id_admin = NULL WHERE id_admin = :id")
                ->execute([':id' => $targetId]);
        } catch (Exception $eRef1) {}
        try {
            $pdo->prepare("UPDATE indicadores_mensuales SET actualizado_por = NULL WHERE actualizado_por = :id")
                ->execute([':id' => $targetId]);
        } catch (Exception $eRef2) {
            try {
                $pdo->prepare("UPDATE indicadores_mensuales SET actualizado_por = :admin_id WHERE actualizado_por = :id")
                    ->execute([':admin_id' => $adminId, ':id' => $targetId]);
            } catch (Exception $eRef2b) {}
        }
        try {
            $pdo->prepare("UPDATE administradores SET creado_por = NULL WHERE creado_por = :id")
                ->execute([':id' => $targetId]);
        } catch (Exception $eRef3) {}
        try {
            $pdo->prepare("UPDATE plataforma_datos_categorias SET actualizado_por = NULL WHERE actualizado_por = :id")
                ->execute([':id' => $targetId]);
        } catch (Exception $eRef4) {}

        $pdo->prepare("DELETE FROM admin_dispositivos WHERE id_admin = :id")->execute([':id' => $targetId]);
        $pdo->prepare("DELETE FROM admin_codigos_correos WHERE id_admin = :id")->execute([':id' => $targetId]);
        $pdo->prepare("DELETE FROM administradores WHERE id_admin = :id")->execute([':id' => $targetId]);
        $pdo->commit();

        registrarLogSeguridad($pdo, $adminId, 'USUARIO_ELIMINADO', "Se eliminó la cuenta de la usuaria #{$targetId} ({$target['correo']}).");

        $stmtU = $pdo->query("
            SELECT id_admin, usuario, correo, nombre_completo, foto_perfil, rol, activo, ultimo_login
            FROM administradores
            ORDER BY (rol = 'admin') DESC, id_admin DESC
        ");
        $usuarios = $stmtU ? ($stmtU->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $totalUsuarias = 0;
        foreach ($usuarios as $uItem) {
            if ((string)($uItem['rol'] ?? '') !== 'admin') {
                $totalUsuarias++;
            }
        }

        responderJson(200, [
            'status'          => 'success',
            'mensaje'         => 'Usuaria eliminada correctamente.',
            'limite_usuarias' => $LIMITE_USUARIAS,
            'total_usuarias'  => $totalUsuarias,
            'usuarios'        => $usuarios,
            'csrf_token'      => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Error eliminando usuaria: ' . $e->getMessage());
        responderJson(500, ['status' => 'error', 'mensaje' => 'No se pudo eliminar la cuenta.']);
    }
}

responderJson(400, ['status' => 'error', 'mensaje' => 'Acción de autenticación no reconocida.']);
