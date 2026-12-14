<?php
// api/security.php - Utilidades centralizadas de seguridad, sesiones,  y recuperación por correo

function esConexionHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['REQUEST_SCHEME']) && strtolower((string)$_SERVER['REQUEST_SCHEME']) === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $proto = strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($proto === 'https') {
            return true;
        }
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    if (!empty($_SERVER['HTTP_CF_VISITOR']) && stripos((string)$_SERVER['HTTP_CF_VISITOR'], '"https"') !== false) {
        return true;
    }
    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    return false;
}

function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => esConexionHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // Expiración por inactividad (30 minutos)
    $timeoutSegundos = 1800;
    if (!empty($_SESSION['admin_autenticado']) && isset($_SESSION['admin_ultima_actividad'])) {
        if ((time() - (int)$_SESSION['admin_ultima_actividad']) > $timeoutSegundos) {
            cerrarSesionCompleta();
            session_start();
            return;
        }
    }

    if (!empty($_SESSION['admin_autenticado'])) {
        $_SESSION['admin_ultima_actividad'] = time();
    }
}

function cerrarSesionCompleta(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function obtenerCsrfToken(): string
{
    iniciarSesionSegura();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verificarCsrfToken(?string $token): bool
{
    iniciarSesionSegura();
    $sesionToken = $_SESSION['csrf_token'] ?? '';
    if ($sesionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sesionToken, $token);
}

function aplicarCabecerasSeguridadHtml(bool $esRutaAdmin = false): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    if ($esRutaAdmin) {
        header('X-Frame-Options: DENY');
        header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    } else {
        header('X-Frame-Options: SAMEORIGIN');
    }
}

function aplicarCabecerasSeguridadJson(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
}

function obtenerIpCliente(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function obtenerUserAgentCliente(): string
{
    $ua = preg_replace('/[\x00-\x1F\x7F]/', '', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    return substr(trim((string)$ua), 0, 255);
}

function esPeticionDeBot(bool $permitirSinUa = false): ?string
{
    $ua = obtenerUserAgentCliente();
    if ($ua === '') {
        return $permitirSinUa ? null : 'User-Agent ausente';
    }

    $patronesBot = [
        'GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'ClaudeBot', 'Claude-Web',
        'anthropic-ai', 'Google-Extended', 'CCBot', 'PerplexityBot', 'Bytespider',
        'Meta-ExternalAgent', 'FacebookBot', 'Applebot-Extended', 'cohere-ai',
        'HeadlessChrome', 'PhantomJS', 'Puppeteer', 'Playwright', 'Selenium',
        'curl/', 'Wget/', 'python-requests', 'python-urllib', 'httpx/', 'aiohttp',
        'Scrapy', 'Go-http-client', 'Java/', 'libwww-perl', 'sqlmap', 'nikto',
        'nmap', 'masscan', 'MJ12bot', 'AhrefsBot', 'SemrushBot', 'DotBot'
    ];
    foreach ($patronesBot as $patron) {
        if (stripos($ua, $patron) !== false) {
            return 'Firma de bot/automatización detectada (' . $patron . ')';
        }
    }

    return null;
}

function bloquearSiEsBot(?PDO $pdo = null, string $contexto = 'ruta', bool $respuestaJson = false, bool $permitirSinUa = false): void
{
    $motivo = esPeticionDeBot($permitirSinUa);
    if ($motivo === null) {
        return;
    }

    if ($pdo !== null) {
        registrarLogSeguridad($pdo, null, 'BOT_BLOQUEADO', "Contexto: {$contexto}. {$motivo}");
    }

    http_response_code(403);
    if ($respuestaJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'mensaje' => 'Acceso denegado por política de seguridad anti-bots.',
        ], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="robots" content="noindex,nofollow"><title>Acceso denegado</title></head><body style="font-family:sans-serif;padding:2rem;text-align:center;"><h2>Acceso restringido</h2><p>Esta plataforma bloquea accesos automatizados o de chatbots.</p></body></html>';
    }
    exit;
}

function marcarInicioFormularioAuth(): void
{
    iniciarSesionSegura();
    if (empty($_SESSION['auth_form_init_ts'])) {
        $_SESSION['auth_form_init_ts'] = microtime(true);
    }
}

function validarTiempoFormularioAuth(float $minSegundos = 0.25): bool
{
    iniciarSesionSegura();
    $ts = $_SESSION['auth_form_init_ts'] ?? null;
    if (!is_int($ts) && !is_float($ts) && !is_numeric($ts)) {
        // Si la sesión ya pasó verificación CSRF pero no tenía marca de tiempo, permitir y registrar
        $_SESSION['auth_form_init_ts'] = microtime(true);
        return true;
    }
    return (microtime(true) - (float)$ts) >= $minSegundos;
}

function validarPoliticaPassword(string $password): ?string
{
    if (strlen($password) < 10) {
        return 'La contraseña debe tener al menos 10 caracteres.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'La contraseña debe incluir al menos una letra mayúscula.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'La contraseña debe incluir al menos una letra minúscula.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'La contraseña debe incluir al menos un número.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'La contraseña debe incluir al menos un símbolo o carácter especial.';
    }
    return null;
}

function asegurarEsquemaSeguridad(PDO $pdo): void
{
    static $verificado = false;
    if ($verificado) {
        return;
    }
    $verificado = true;

    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['gesmujer_schema_v7_ok'])) {
        return;
    }

    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `auth_intentos` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `clave_rate` VARCHAR(120) NOT NULL,
                `intentos` INT NOT NULL DEFAULT 0,
                `bloqueado_hasta` DATETIME NULL,
                `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_auth_clave_rate` (`clave_rate`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `admin_dispositivos` (
                `id_dispositivo` INT NOT NULL AUTO_INCREMENT,
                `id_admin` INT NOT NULL,
                `selector` VARCHAR(32) NOT NULL,
                `token_hash` VARCHAR(64) NOT NULL,
                `user_agent_hash` VARCHAR(64) NOT NULL,
                `dispositivo_info` VARCHAR(180) NOT NULL,
                `ip_ultimo` VARCHAR(45) NOT NULL,
                `autorizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `expira_en` DATETIME NOT NULL,
                `ultimo_uso` DATETIME NULL,
                `revocado` TINYINT(1) NOT NULL DEFAULT 0,
                `revocado_en` DATETIME NULL,
                PRIMARY KEY (`id_dispositivo`),
                UNIQUE KEY `uk_dispositivo_selector` (`selector`),
                KEY `idx_dispositivo_admin` (`id_admin`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `admin_codigos_sms` (
                `id_codigo` INT NOT NULL AUTO_INCREMENT,
                `id_admin` INT NOT NULL,
                `codigo_hash` VARCHAR(64) NOT NULL,
                `codigo_salt` VARCHAR(32) NOT NULL,
                `ip` VARCHAR(45) NOT NULL,
                `intentos` INT NOT NULL DEFAULT 0,
                `usado` TINYINT(1) NOT NULL DEFAULT 0,
                `expira_en` DATETIME NOT NULL,
                `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_codigo`),
                KEY `idx_sms_admin_uso` (`id_admin`, `usado`, `expira_en`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `admin_logs_seguridad` (
                `id_log` INT NOT NULL AUTO_INCREMENT,
                `id_admin` INT NULL,
                `evento` VARCHAR(50) NOT NULL,
                `ip` VARCHAR(45) NOT NULL,
                `user_agent` VARCHAR(255) NOT NULL,
                `detalles` VARCHAR(500) NOT NULL,
                `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_log`),
                KEY `idx_seg_fecha` (`fecha`),
                KEY `idx_seg_evento` (`evento`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Exception $e) {
        error_log('Error asegurando tablas de seguridad: ' . $e->getMessage());
    }

    $columnasRequeridas = [
        'correo'             => "ALTER TABLE `administradores` ADD COLUMN `correo` VARCHAR(150) NULL AFTER `usuario`",
        'foto_perfil'        => "ALTER TABLE `administradores` ADD COLUMN `foto_perfil` MEDIUMTEXT NULL AFTER `nombre_completo`",
        'login_logo'         => "ALTER TABLE `administradores` ADD COLUMN `login_logo` MEDIUMTEXT NULL AFTER `foto_perfil`",
        'rol'                   => "ALTER TABLE `administradores` ADD COLUMN `rol` VARCHAR(20) NOT NULL DEFAULT 'usuario' AFTER `activo`",
        'creado_por'            => "ALTER TABLE `administradores` ADD COLUMN `creado_por` INT NULL AFTER `rol`",
        'debe_cambiar_password' => "ALTER TABLE `administradores` ADD COLUMN `debe_cambiar_password` TINYINT(1) NOT NULL DEFAULT 0 AFTER `creado_por`",
        'reset_token_hash'   => "ALTER TABLE `administradores` ADD COLUMN `reset_token_hash` VARCHAR(64) NULL AFTER `activo`",
        'reset_token_expira' => "ALTER TABLE `administradores` ADD COLUMN `reset_token_expira` DATETIME NULL AFTER `reset_token_hash`",
        'ultimo_login'       => "ALTER TABLE `administradores` ADD COLUMN `ultimo_login` DATETIME NULL AFTER `reset_token_expira`",
    ];

    try {
        $stmtCols = $pdo->query("SHOW COLUMNS FROM `administradores`");
        $existentes = [];
        while ($col = $stmtCols->fetch(PDO::FETCH_ASSOC)) {
            $existentes[$col['Field']] = true;
        }
        $agregadoCorreo = empty($existentes['correo']);
        foreach ($columnasRequeridas as $campo => $sqlAlter) {
            if (empty($existentes[$campo])) {
                $pdo->exec($sqlAlter);
            }
        }
        if ($agregadoCorreo) {
            try {
                $pdo->exec("ALTER TABLE `administradores` ADD UNIQUE KEY `uk_admin_correo` (`correo`)");
            } catch (Exception $e) {}
        }

        // Garantizar que siempre exista una administradora principal (la cuenta original más antigua)
        try {
            $hayPrincipal = (int)$pdo->query("SELECT COUNT(*) FROM `administradores` WHERE `rol` = 'admin'")->fetchColumn();
            if ($hayPrincipal === 0) {
                $stmtPrimero = $pdo->query("SELECT id_admin FROM `administradores` ORDER BY id_admin ASC LIMIT 1");
                $idPrimero = $stmtPrimero ? $stmtPrimero->fetchColumn() : false;
                if ($idPrimero) {
                    $pdo->prepare("UPDATE `administradores` SET `rol` = 'admin' WHERE id_admin = :id")
                        ->execute([':id' => (int)$idPrimero]);
                }
            }
        } catch (Exception $e) {}

        // Migrar si existía tabla temporal plataforma_config y eliminarla para no generar tablas extra
        try {
            $stmtChk = $pdo->query("SHOW TABLES LIKE 'plataforma_config'");
            if ($stmtChk && $stmtChk->fetchColumn()) {
                $stmtLogo = $pdo->query("SELECT valor FROM plataforma_config WHERE clave = 'login_logo' LIMIT 1");
                $logoViejo = $stmtLogo ? $stmtLogo->fetchColumn() : null;
                if (is_string($logoViejo) && $logoViejo !== '') {
                    $pdo->prepare("UPDATE administradores SET login_logo = :logo WHERE (login_logo IS NULL OR login_logo = '') ORDER BY id_admin ASC LIMIT 1")
                        ->execute([':logo' => $logoViejo]);
                }
                $pdo->exec("DROP TABLE IF EXISTS `plataforma_config`");
            }
        } catch (Exception $e) {}

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['gesmujer_schema_v7_ok'] = true;
        }
    } catch (Exception $e) {
        error_log('Error asegurando esquema de seguridad en administradores: ' . $e->getMessage());
    }
}

function validarImagenDataUrl(string $dataUrl, int $maxBytes = 2097152): array
{
    $limpio = trim($dataUrl);
    if ($limpio === '') {
        return ['ok' => false, 'error' => 'No se recibió ninguna imagen.'];
    }
    if (strlen($limpio) > ($maxBytes * 1.45)) {
        return ['ok' => false, 'error' => 'La imagen es demasiado pesada (máximo 2 MB).'];
    }
    if (!preg_match('/\Adata:image\/(png|jpeg|jpg|webp|gif);base64,([A-Za-z0-9+\/=\r\n]+)\z/', $limpio, $m)) {
        return ['ok' => false, 'error' => 'Formato de imagen no permitido. Usa PNG, JPG, WEBP o GIF.'];
    }

    $b64 = preg_replace('/\s+/', '', $m[2]);
    $bin = base64_decode($b64, true);
    if ($bin === false || strlen($bin) === 0 || strlen($bin) > $maxBytes) {
        return ['ok' => false, 'error' => 'Imagen inválida o supera el tamaño máximo permitido (2 MB).'];
    }

    $info = @getimagesizefromstring($bin);
    if ($info === false || empty($info[0]) || empty($info[1])) {
        return ['ok' => false, 'error' => 'El archivo enviado no corresponde a una imagen válida.'];
    }

    $tipoPermitido = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true);
    if (!$tipoPermitido) {
        return ['ok' => false, 'error' => 'Formato de imagen no soportado. Usa PNG, JPG, WEBP o GIF.'];
    }

    $mime = image_type_to_mime_type($info[2]);
    return ['ok' => true, 'data_url' => 'data:' . $mime . ';base64,' . $b64];
}

function obtenerLogoLoginAdmin(PDO $pdo, ?int $adminId = null): ?string
{
    asegurarEsquemaSeguridad($pdo);
    try {
        if ($adminId !== null && $adminId > 0) {
            $stmt = $pdo->prepare("SELECT login_logo FROM administradores WHERE id_admin = :id LIMIT 1");
            $stmt->execute([':id' => $adminId]);
            $val = $stmt ? $stmt->fetchColumn() : false;
            if (is_string($val) && $val !== '') {
                return $val;
            }
        }
        $stmt = $pdo->query("SELECT login_logo FROM administradores WHERE activo = 1 AND login_logo IS NOT NULL AND login_logo <> '' ORDER BY (rol = 'admin') DESC, id_admin ASC LIMIT 1");
        $val = $stmt ? $stmt->fetchColumn() : false;
        return (is_string($val) && $val !== '') ? $val : null;
    } catch (Exception $e) {
        return null;
    }
}

function guardarLogoLoginAdmin(PDO $pdo, int $adminId, ?string $logoDataUrl): void
{
    asegurarEsquemaSeguridad($pdo);
    $stmt = $pdo->prepare("UPDATE administradores SET login_logo = :logo WHERE id_admin = :id");
    $stmt->execute([
        ':logo' => ($logoDataUrl !== null && $logoDataUrl !== '') ? $logoDataUrl : null,
        ':id'   => $adminId,
    ]);
}

function obtenerFotoPerfilAdmin(PDO $pdo, int $adminId): ?string
{
    asegurarEsquemaSeguridad($pdo);
    try {
        $stmt = $pdo->prepare("SELECT foto_perfil FROM administradores WHERE id_admin = :id LIMIT 1");
        $stmt->execute([':id' => $adminId]);
        $val = $stmt->fetchColumn();
        return (is_string($val) && $val !== '') ? $val : null;
    } catch (Exception $e) {
        return null;
    }
}

function guardarFotoPerfilAdmin(PDO $pdo, int $adminId, ?string $fotoDataUrl): void
{
    asegurarEsquemaSeguridad($pdo);
    $stmt = $pdo->prepare("UPDATE administradores SET foto_perfil = :foto WHERE id_admin = :id");
    $stmt->execute([
        ':foto' => ($fotoDataUrl !== null && $fotoDataUrl !== '') ? $fotoDataUrl : null,
        ':id'   => $adminId,
    ]);
}

function registrarLogSeguridad(PDO $pdo, ?int $idAdmin, string $evento, string $detalles): void
{
    try {
        asegurarEsquemaSeguridad($pdo);
        $stmt = $pdo->prepare("
            INSERT INTO admin_logs_seguridad (id_admin, evento, ip, user_agent, detalles, fecha)
            VALUES (:id_admin, :evento, :ip, :ua, :detalles, NOW())
        ");
        $stmt->execute([
            ':id_admin' => $idAdmin,
            ':evento'   => substr($evento, 0, 50),
            ':ip'       => obtenerIpCliente(),
            ':ua'       => obtenerUserAgentCliente(),
            ':detalles' => substr($detalles, 0, 500),
        ]);
    } catch (Exception $e) {
        error_log('Error registrando log seguridad: ' . $e->getMessage());
    }
}

function obtenerLogsSeguridad(PDO $pdo, int $limite = 40): array
{
    asegurarEsquemaSeguridad($pdo);
    $lim = max(1, min(100, $limite));
    try {
        $stmt = $pdo->query("SELECT id_log, id_admin, evento, ip, user_agent, detalles, fecha FROM admin_logs_seguridad ORDER BY id_log DESC LIMIT {$lim}");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        return [];
    }
}

function buscarAdminPorIdentificador(PDO $pdo, string $identificador): ?array
{
    $limpio = trim($identificador);
    if ($limpio === '') {
        return null;
    }
    $stmt = $pdo->prepare("
        SELECT id_admin, usuario, correo, password_hash, nombre_completo, activo, rol, debe_cambiar_password, reset_token_hash, reset_token_expira
        FROM administradores
        WHERE LOWER(usuario) = LOWER(:id1) OR LOWER(correo) = LOWER(:id2)
        ORDER BY id_admin ASC
        LIMIT 1
    ");
    $stmt->execute([':id1' => $limpio, ':id2' => $limpio]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($fila) ? $fila : null;
}

function obtenerAdminPrincipalInfo(PDO $pdo, int $adminId): ?array
{
    asegurarEsquemaSeguridad($pdo);
    try {
        $stmt = $pdo->prepare("
            SELECT id_admin, usuario, correo, nombre_completo, activo, rol
            FROM administradores
            WHERE id_admin = :id AND activo = 1 AND rol = 'admin'
            LIMIT 1
        ");
        $stmt->execute([':id' => $adminId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($fila)) {
            return null;
        }
        $correo = trim((string)($fila['correo'] ?? ''));
        if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return $fila;
    } catch (Exception $e) {
        return null;
    }
}

function esAdminPrincipal(PDO $pdo, int $adminId): bool
{
    return obtenerAdminPrincipalInfo($pdo, $adminId) !== null;
}

function generarUsuarioUnicoDesdeCorreo(PDO $pdo, string $correo): string
{
    $parteLocal = explode('@', strtolower(trim($correo)))[0] ?? 'usuario';
    $base = preg_replace('/[^a-z0-9._-]/', '', $parteLocal);
    if ($base === '') {
        $base = 'usuario';
    }
    $base = substr($base, 0, 42);
    $candidato = $base;
    $intento = 1;

    $stmt = $pdo->prepare("SELECT id_admin FROM administradores WHERE LOWER(usuario) = LOWER(:u) LIMIT 1");
    while (true) {
        $stmt->execute([':u' => $candidato]);
        if (!$stmt->fetch()) {
            return $candidato;
        }
        $intento++;
        $sufijo = '_' . $intento;
        $candidato = substr($base, 0, 50 - strlen($sufijo)) . $sufijo;
    }
}

function enmascararCorreo(string $correo): string
{
    $limpio = trim($correo);
    $pos = strpos($limpio, '@');
    if ($pos === false) {
        return '***';
    }
    $local = substr($limpio, 0, $pos);
    $dominio = substr($limpio, $pos);
    if (strlen($local) <= 2) {
        return substr($local, 0, 1) . '***' . $dominio;
    }
    return substr($local, 0, 2) . str_repeat('*', max(3, strlen($local) - 4)) . substr($local, -2) . $dominio;
}

function resumirDispositivo(string $ua): string
{
    $navegador = 'Navegador desconocido';
    if (stripos($ua, 'Edg/') !== false) $navegador = 'Microsoft Edge';
    elseif (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) $navegador = 'Opera';
    elseif (stripos($ua, 'Chrome/') !== false && stripos($ua, 'Chromium') === false) $navegador = 'Google Chrome';
    elseif (stripos($ua, 'Firefox/') !== false) $navegador = 'Mozilla Firefox';
    elseif (stripos($ua, 'Safari/') !== false && stripos($ua, 'Chrome/') === false) $navegador = 'Safari';

    $so = 'Sistema desconocido';
    if (stripos($ua, 'Windows') !== false) $so = 'Windows';
    elseif (stripos($ua, 'Android') !== false) $so = 'Android';
    elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) $so = 'iOS';
    elseif (stripos($ua, 'Mac OS X') !== false || stripos($ua, 'Macintosh') !== false) $so = 'macOS';
    elseif (stripos($ua, 'Linux') !== false) $so = 'Linux';

    return "{$navegador} en {$so}";
}

function leerCookieDispositivo(): ?array
{
    $raw = (string)($_COOKIE['ges_dev'] ?? '');
    if (!preg_match('/\A([a-f0-9]{24}):([a-f0-9]{64})\z/', $raw, $m)) {
        return null;
    }
    return ['selector' => $m[1], 'validator' => $m[2]];
}

function establecerCookieDispositivo(string $selector, string $validator, int $dias = 30): void
{
    $valor = $selector . ':' . $validator;
    $_COOKIE['ges_dev'] = $valor;
    setcookie('ges_dev', $valor, [
        'expires'  => time() + ($dias * 86400),
        'path'     => '/',
        'domain'   => '',
        'secure'   => esConexionHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function limpiarCookieDispositivo(): void
{
    unset($_COOKIE['ges_dev']);
    setcookie('ges_dev', '', [
        'expires'  => time() - 42000,
        'path'     => '/',
        'domain'   => '',
        'secure'   => esConexionHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function coincideDispositivoNavegador(array $row, string $uaActual): bool
{
    $hashUaActual = hash('sha256', $uaActual);
    if (!empty($row['user_agent_hash']) && hash_equals((string)$row['user_agent_hash'], $hashUaActual)) {
        return true;
    }

    // Permitir actualizaciones automáticas menores del mismo navegador y sistema operativo
    // (por ejemplo Chrome/Edge al cambiar de versión), manteniendo la validación del token criptográfico de 256 bits.
    $infoGuardada = trim((string)($row['dispositivo_info'] ?? ''));
    $infoActual = resumirDispositivo($uaActual);
    if (
        $infoGuardada !== '' &&
        $infoActual === $infoGuardada &&
        $infoActual !== 'Navegador desconocido en Sistema desconocido'
    ) {
        return true;
    }

    return false;
}

function verificarDispositivoConfiable(PDO $pdo, int $adminId, ?string &$motivoFallo = null): ?array
{
    asegurarEsquemaSeguridad($pdo);
    $motivoFallo = null;
    $cookie = leerCookieDispositivo();
    if ($cookie === null) {
        $motivoFallo = 'sin cookie de dispositivo confiable en este navegador';
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT id_dispositivo, id_admin, selector, token_hash, user_agent_hash, dispositivo_info, autorizado_en, expira_en, revocado,
               (expira_en > NOW()) AS vigente
        FROM admin_dispositivos
        WHERE selector = :sel AND id_admin = :id_admin
        LIMIT 1
    ");
    $stmt->execute([':sel' => $cookie['selector'], ':id_admin' => $adminId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $motivoFallo = 'dispositivo no registrado para esta cuenta';
        return null;
    }

    if ((int)$row['revocado'] === 1) {
        $motivoFallo = 'dispositivo revocado previamente';
        return null;
    }

    if (empty($row['vigente'])) {
        $motivoFallo = 'autorización de 30 días expirada';
        return null;
    }

    $hashValidador = hash('sha256', $cookie['validator']);
    if (!hash_equals((string)$row['token_hash'], $hashValidador)) {
        $motivoFallo = 'token de dispositivo no coincide';
        return null;
    }

    $uaActual = obtenerUserAgentCliente();
    if (!coincideDispositivoNavegador($row, $uaActual)) {
        $motivoFallo = 'navegador o sistema distinto al autorizado';
        return null;
    }

    $hashUaActual = hash('sha256', $uaActual);
    try {
        $upd = $pdo->prepare("
            UPDATE admin_dispositivos
            SET ultimo_uso = NOW(),
                ip_ultimo = :ip,
                user_agent_hash = :ua_hash,
                expira_en = DATE_ADD(NOW(), INTERVAL 30 DAY)
            WHERE id_dispositivo = :id
        ");
        $upd->execute([
            ':ip'      => obtenerIpCliente(),
            ':ua_hash' => $hashUaActual,
            ':id'      => (int)$row['id_dispositivo'],
        ]);
    } catch (Exception $e) {}

    // Renovar cookie de dispositivo confiable por 30 días más en cada acceso exitoso
    establecerCookieDispositivo($cookie['selector'], $cookie['validator'], 30);

    return $row;
}

function autorizarDispositivoActual(PDO $pdo, int $adminId, int $dias = 30): int
{
    asegurarEsquemaSeguridad($pdo);
    $diasSeguro = max(1, min(365, $dias));
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $validator);
    $ua = obtenerUserAgentCliente();
    $uaHash = hash('sha256', $ua);
    $info = resumirDispositivo($ua);

    $stmt = $pdo->prepare("
        INSERT INTO admin_dispositivos (id_admin, selector, token_hash, user_agent_hash, dispositivo_info, ip_ultimo, autorizado_en, expira_en, ultimo_uso, revocado)
        VALUES (:id_admin, :selector, :token_hash, :ua_hash, :info, :ip, NOW(), DATE_ADD(NOW(), INTERVAL {$diasSeguro} DAY), NOW(), 0)
    ");
    $stmt->bindValue(':id_admin', $adminId, PDO::PARAM_INT);
    $stmt->bindValue(':selector', $selector, PDO::PARAM_STR);
    $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
    $stmt->bindValue(':ua_hash', $uaHash, PDO::PARAM_STR);
    $stmt->bindValue(':info', $info, PDO::PARAM_STR);
    $stmt->bindValue(':ip', obtenerIpCliente(), PDO::PARAM_STR);
    $stmt->execute();

    $dispositivoId = (int)$pdo->lastInsertId();
    establecerCookieDispositivo($selector, $validator, $diasSeguro);
    return $dispositivoId;
}

function validarSesionYDispositivoActivo(PDO $pdo): bool
{
    iniciarSesionSegura();
    if (empty($_SESSION['admin_autenticado']) || $_SESSION['admin_autenticado'] !== true || empty($_SESSION['admin_id'])) {
        return false;
    }

    $adminId = (int)$_SESSION['admin_id'];
    $devId = (int)($_SESSION['admin_dispositivo_id'] ?? 0);
    $cookie = leerCookieDispositivo();

    if ($devId <= 0 || $cookie === null) {
        registrarLogSeguridad($pdo, $adminId, 'ACCESO_DENEGADO', 'Sesión sin identificador de dispositivo confiable.');
        cerrarSesionCompleta();
        return false;
    }

    try {
        asegurarEsquemaSeguridad($pdo);
        $stmtA = $pdo->prepare("SELECT usuario, correo, nombre_completo, activo, rol FROM administradores WHERE id_admin = :id LIMIT 1");
        $stmtA->execute([':id' => $adminId]);
        $admin = $stmtA->fetch(PDO::FETCH_ASSOC);
        if (!$admin || (int)$admin['activo'] !== 1) {
            cerrarSesionCompleta();
            limpiarCookieDispositivo();
            return false;
        }

        $stmtD = $pdo->prepare("
            SELECT id_dispositivo, selector, token_hash, user_agent_hash, dispositivo_info
            FROM admin_dispositivos
            WHERE id_dispositivo = :dev_id AND id_admin = :admin_id AND revocado = 0 AND expira_en > NOW()
            LIMIT 1
        ");
        $stmtD->execute([':dev_id' => $devId, ':admin_id' => $adminId]);
        $dev = $stmtD->fetch(PDO::FETCH_ASSOC);

        $uaActual = obtenerUserAgentCliente();
        $devValido = (
            $dev &&
            hash_equals((string)$dev['selector'], $cookie['selector']) &&
            hash_equals((string)$dev['token_hash'], hash('sha256', $cookie['validator'])) &&
            coincideDispositivoNavegador($dev, $uaActual)
        );

        if (!$devValido) {
            // Verificar si la cookie actual corresponde a otro dispositivo confiable vigente de esta misma cuenta
            // antes de invalidar la sesión o borrar la cookie (evita borrar cookies válidas por desfases de pestaña).
            $dispCookieValido = verificarDispositivoConfiable($pdo, $adminId);
            if ($dispCookieValido !== null) {
                $_SESSION['admin_dispositivo_id'] = (int)$dispCookieValido['id_dispositivo'];
                $_SESSION['admin_usuario'] = $admin['usuario'];
                $_SESSION['admin_correo'] = $admin['correo'] ?? '';
                $_SESSION['admin_nombre'] = $admin['nombre_completo'];
                $_SESSION['admin_rol'] = (string)($admin['rol'] ?? 'usuario');
                return true;
            }

            registrarLogSeguridad($pdo, $adminId, 'SESION_REVOCADA', 'El dispositivo fue revocado, expiró o no coincide.');
            cerrarSesionCompleta();
            limpiarCookieDispositivo();
            return false;
        }

        $hashUaActual = hash('sha256', $uaActual);
        if (!hash_equals((string)$dev['user_agent_hash'], $hashUaActual)) {
            try {
                $pdo->prepare("UPDATE admin_dispositivos SET user_agent_hash = :ua_hash, ultimo_uso = NOW() WHERE id_dispositivo = :id")
                    ->execute([':ua_hash' => $hashUaActual, ':id' => (int)$dev['id_dispositivo']]);
            } catch (Exception $e) {}
        }

        $_SESSION['admin_usuario'] = $admin['usuario'];
        $_SESSION['admin_correo'] = $admin['correo'] ?? '';
        $_SESSION['admin_nombre'] = $admin['nombre_completo'];
        $_SESSION['admin_rol'] = (string)($admin['rol'] ?? 'usuario');
        return true;
    } catch (Exception $e) {
        error_log('Error validando dispositivo en sesión: ' . $e->getMessage());
        return false;
    }
}

function listarDispositivosAdmin(PDO $pdo, int $adminId): array
{
    asegurarEsquemaSeguridad($pdo);
    $stmt = $pdo->prepare("
        SELECT id_dispositivo, dispositivo_info, ip_ultimo, autorizado_en, expira_en, ultimo_uso, revocado, revocado_en
        FROM admin_dispositivos
        WHERE id_admin = :id
        ORDER BY revocado ASC, COALESCE(ultimo_uso, autorizado_en) DESC
        LIMIT 30
    ");
    $stmt->execute([':id' => $adminId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function revocarDispositivo(PDO $pdo, int $adminId, int $dispositivoId): bool
{
    asegurarEsquemaSeguridad($pdo);
    $stmt = $pdo->prepare("
        UPDATE admin_dispositivos
        SET revocado = 1, revocado_en = NOW()
        WHERE id_dispositivo = :dev_id AND id_admin = :admin_id AND revocado = 0
    ");
    $stmt->execute([':dev_id' => $dispositivoId, ':admin_id' => $adminId]);
    return $stmt->rowCount() > 0;
}

function revocarOtrosDispositivos(PDO $pdo, int $adminId, int $dispositivoActualId): int
{
    asegurarEsquemaSeguridad($pdo);
    $stmt = $pdo->prepare("
        UPDATE admin_dispositivos
        SET revocado = 1, revocado_en = NOW()
        WHERE id_admin = :admin_id AND id_dispositivo <> :actual_id AND revocado = 0
    ");
    $stmt->execute([':admin_id' => $adminId, ':actual_id' => $dispositivoActualId]);
    return $stmt->rowCount();
}

function revocarTodosLosDispositivos(PDO $pdo, int $adminId): int
{
    asegurarEsquemaSeguridad($pdo);
    $stmt = $pdo->prepare("
        UPDATE admin_dispositivos
        SET revocado = 1, revocado_en = NOW()
        WHERE id_admin = :admin_id AND revocado = 0
    ");
    $stmt->execute([':admin_id' => $adminId]);
    return $stmt->rowCount();
}

function generarReferenciaUnicaCorreo(): string
{
    try {
        $ahora = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
        $fecha = $ahora->format('d/m/Y H:i:s');
    } catch (Exception $e) {
        $fecha = date('d/m/Y H:i:s');
    }
    $folio = strtoupper(bin2hex(random_bytes(2)));
    return "{$fecha} · Ref. {$folio}";
}

function construirPlantillaCorreoGesmujer(string $subtitulo, string $contenidoHtml, string $referencia = ''): string
{
    $subtituloSeguro = htmlspecialchars($subtitulo, ENT_QUOTES, 'UTF-8');
    $refFinal = $referencia !== '' ? $referencia : generarReferenciaUnicaCorreo();
    $refSegura = htmlspecialchars($refFinal, ENT_QUOTES, 'UTF-8');

    return "
    <div style='font-family: Segoe UI, Arial, sans-serif; max-width: 540px; margin: 0 auto; border: 1px solid #ead8e8; border-radius: 12px; overflow: hidden; background: #ffffff;'>
        <div style='background: #4a154b; padding: 20px; color: #ffffff; text-align: center; border-bottom: 4px solid #7c3aed;'>
            <h2 style='margin: 0; font-size: 19px; letter-spacing: 0.3px;'>GESMujer Rosario Castellanos</h2>
            <p style='margin: 5px 0 0; font-size: 13px; opacity: 0.92;'>{$subtituloSeguro}</p>
        </div>
        <div style='padding: 22px 24px; color: #2a1127; background: #ffffff; line-height: 1.55; font-size: 14px;'>
            {$contenidoHtml}
        </div>
        <div style='background: #f4eaf3; padding: 12px 20px; text-align: center; font-size: 12px; color: #6b4a6e;'>
            Plataforma GESMujer · {$refSegura}
        </div>
    </div>";
}

function enviarCorreoCodigo2FA(string $destinatario, string $nombre, string $codigo): array
{
    $destinatario = str_replace(["\r", "\n"], '', trim($destinatario));
    if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'La cuenta no tiene un correo electrónico válido configurado.'];
    }

    $nombreTexto = $nombre !== '' ? $nombre : 'Usuaria';
    $nombreSeguro = htmlspecialchars($nombreTexto, ENT_QUOTES, 'UTF-8');
    $codigoSeguro = htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8');
    $refCorreo = generarReferenciaUnicaCorreo();
    $asunto = 'Tu código de verificación · Plataforma GESMujer';

    $contenidoHtml = "
            <p style='margin-top: 0;'>Hola, <strong>{$nombreSeguro}</strong>:</p>
            <p>Usa el siguiente código de verificación de <strong>un solo uso</strong> para confirmar tu navegador (válido por <strong>3 minutos</strong>):</p>
            <div style='text-align: center; margin: 20px 0;'>
                <span style='display: inline-block; font-size: 28px; font-weight: 800; letter-spacing: 6px; color: #4a154b; background: #f6effc; border: 1px dashed #7c3aed; border-radius: 10px; padding: 12px 24px;'>{$codigoSeguro}</span>
            </div>
            <p style='margin-bottom: 0; font-size: 13px; color: #666;'>Tienes un máximo de 3 intentos. Si no solicitaste este acceso, cambia tu contraseña.</p>";

    $cuerpoHtml = construirPlantillaCorreoGesmujer('Verificación de acceso', $contenidoHtml, $refCorreo);

    $cuerpoTexto = "Hola, {$nombreTexto}:\n\n"
        . "Usa el siguiente código de verificación de un solo uso para confirmar tu navegador en la Plataforma GESMujer (válido por 3 minutos):\n\n"
        . "Código: {$codigo}\n\n"
        . "Tienes un máximo de 3 intentos. Si no solicitaste este acceso, cambia tu contraseña.\n\n"
        . "Plataforma GESMujer · {$refCorreo}";

    $cfg = defined('GESMUJER_MAIL_CONFIG') && is_array(GESMUJER_MAIL_CONFIG) ? GESMUJER_MAIL_CONFIG : [];
    return enviarCorreoConRespaldo($cfg, $destinatario, $asunto, $cuerpoHtml, $codigo, $cuerpoTexto);
}

function generarYEnviarCodigo2FACorreo(PDO $pdo, array $admin, string $ip): array
{
    asegurarEsquemaSeguridad($pdo);
    $adminId = (int)$admin['id_admin'];
    $correo = trim((string)($admin['correo'] ?? ''));
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        return [
            'ok'    => false,
            'error' => 'La cuenta no tiene un correo válido configurado para enviar el código de verificación.',
        ];
    }

    $pdo->prepare("UPDATE admin_codigos_sms SET usado = 1 WHERE id_admin = :id AND usado = 0")
        ->execute([':id' => $adminId]);

    $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $salt = bin2hex(random_bytes(16));
    $codigoHash = hash('sha256', $salt . ':' . $codigo);

    $ins = $pdo->prepare("
        INSERT INTO admin_codigos_sms (id_admin, codigo_hash, codigo_salt, ip, intentos, usado, expira_en, creado_en)
        VALUES (:id_admin, :hash, :salt, :ip, 0, 0, DATE_ADD(NOW(), INTERVAL 3 MINUTE), NOW())
    ");
    $ins->execute([
        ':id_admin' => $adminId,
        ':hash'     => $codigoHash,
        ':salt'     => $salt,
        ':ip'       => $ip,
    ]);
    $idCodigo = (int)$pdo->lastInsertId();

    $envio = enviarCorreoCodigo2FA($correo, (string)($admin['nombre_completo'] ?? ''), $codigo);
    if (!$envio['ok']) {
        $pdo->prepare("UPDATE admin_codigos_sms SET usado = 1 WHERE id_codigo = :id")
            ->execute([':id' => $idCodigo]);
        return ['ok' => false, 'error' => $envio['error']];
    }

    return [
        'ok'                 => true,
        'modo_local'         => !empty($envio['modo_local']),
        'correo_enmascarado' => enmascararCorreo($correo),
    ];
}

function verificarCodigo2FA(PDO $pdo, int $adminId, string $codigoIngresado): array
{
    asegurarEsquemaSeguridad($pdo);
    $limpio = preg_replace('/\s+/', '', trim($codigoIngresado));
    if (!preg_match('/\A[0-9]{6}\z/', (string)$limpio)) {
        return ['ok' => false, 'mensaje' => 'Ingresa un código válido de 6 dígitos.'];
    }

    $stmt = $pdo->prepare("
        SELECT id_codigo, codigo_hash, codigo_salt, intentos
        FROM admin_codigos_sms
        WHERE id_admin = :id AND usado = 0 AND expira_en >= NOW()
        ORDER BY id_codigo DESC
        LIMIT 1
    ");
    $stmt->execute([':id' => $adminId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return ['ok' => false, 'mensaje' => 'El código expiró (3 minutos) o ya fue utilizado. Solicita uno nuevo.'];
    }

    if ((int)$row['intentos'] >= 3) {
        $pdo->prepare("UPDATE admin_codigos_sms SET usado = 1 WHERE id_codigo = :id")->execute([':id' => (int)$row['id_codigo']]);
        return ['ok' => false, 'mensaje' => 'Agotaste los 3 intentos permitidos para este código. Solicita uno nuevo.'];
    }

    $hashIngresado = hash('sha256', (string)$row['codigo_salt'] . ':' . $limpio);
    if (!hash_equals((string)$row['codigo_hash'], $hashIngresado)) {
        $nuevosIntentos = (int)$row['intentos'] + 1;
        $marcarUsado = $nuevosIntentos >= 3 ? 1 : 0;
        $pdo->prepare("UPDATE admin_codigos_sms SET intentos = :int, usado = :usado WHERE id_codigo = :id")
            ->execute([':int' => $nuevosIntentos, ':usado' => $marcarUsado, ':id' => (int)$row['id_codigo']]);
        $restantes = max(0, 3 - $nuevosIntentos);
        $msg = $restantes > 0
            ? "Código incorrecto. Te quedan {$restantes} intento(s)."
            : 'Código incorrecto. Agotaste los 3 intentos; solicita un código nuevo.';
        return ['ok' => false, 'mensaje' => $msg];
    }

    $upd = $pdo->prepare("UPDATE admin_codigos_sms SET usado = 1 WHERE id_codigo = :id AND usado = 0");
    $upd->execute([':id' => (int)$row['id_codigo']]);
    if ($upd->rowCount() !== 1) {
        return ['ok' => false, 'mensaje' => 'Este código ya fue utilizado.'];
    }

    return ['ok' => true, 'mensaje' => 'Código verificado correctamente.'];
}

function verificarRateLimit(PDO $pdo, array $claves, int $maxIntentos = 5, int $bloqueoSegundos = 900): ?int
{
    asegurarEsquemaSeguridad($pdo);
    $ahora = time();
    $maxRestante = null;

    foreach ($claves as $clave) {
        try {
            $stmt = $pdo->prepare("SELECT intentos, bloqueado_hasta FROM auth_intentos WHERE clave_rate = :clave LIMIT 1");
            $stmt->execute([':clave' => $clave]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($fila && !empty($fila['bloqueado_hasta'])) {
                $tsBloqueo = strtotime($fila['bloqueado_hasta']);
                if ($tsBloqueo !== false && $tsBloqueo > $ahora) {
                    $restante = $tsBloqueo - $ahora;
                    if ($maxRestante === null || $restante > $maxRestante) {
                        $maxRestante = $restante;
                    }
                }
            }
        } catch (Exception $e) {
            error_log('RateLimit check error: ' . $e->getMessage());
        }
    }

    return $maxRestante;
}

function registrarIntentoFallido(PDO $pdo, array $claves, int $maxIntentos = 5, int $bloqueoSegundos = 900): void
{
    asegurarEsquemaSeguridad($pdo);
    foreach ($claves as $clave) {
        try {
            $stmt = $pdo->prepare("SELECT intentos, bloqueado_hasta FROM auth_intentos WHERE clave_rate = :clave LIMIT 1");
            $stmt->execute([':clave' => $clave]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            $intentos = 1;
            if ($fila) {
                $tsBloqueo = !empty($fila['bloqueado_hasta']) ? strtotime($fila['bloqueado_hasta']) : 0;
                $intentos = ($tsBloqueo > 0 && $tsBloqueo <= time()) ? 1 : ((int)$fila['intentos'] + 1);
            }

            $bloqueadoHasta = ($intentos >= $maxIntentos)
                ? date('Y-m-d H:i:s', time() + $bloqueoSegundos)
                : null;

            $up = $pdo->prepare("
                INSERT INTO auth_intentos (clave_rate, intentos, bloqueado_hasta, actualizado_en)
                VALUES (:clave, :intentos, :bloqueo, NOW())
                ON DUPLICATE KEY UPDATE
                    intentos = VALUES(intentos),
                    bloqueado_hasta = VALUES(bloqueado_hasta),
                    actualizado_en = NOW()
            ");
            $up->execute([
                ':clave'    => $clave,
                ':intentos' => $intentos,
                ':bloqueo'  => $bloqueadoHasta,
            ]);
        } catch (Exception $e) {
            error_log('RateLimit record error: ' . $e->getMessage());
        }
    }
}

function limpiarIntentosFallidos(PDO $pdo, array $claves): void
{
    foreach ($claves as $clave) {
        try {
            $stmt = $pdo->prepare("DELETE FROM auth_intentos WHERE clave_rate = :clave");
            $stmt->execute([':clave' => $clave]);
        } catch (Exception $e) {}
    }
}


// ENVÍO SEGURO DE CÓDIGO DE VERIFICACIÓN POR CORREO (gmail)

function leerRespuestaSmtp($socket): string
{
    $respuesta = '';
    while ($linea = fgets($socket, 515)) {
        $respuesta .= $linea;
        if (isset($linea[3]) && $linea[3] === ' ') {
            break;
        }
    }
    return $respuesta;
}

function comandoSmtp($socket, string $comando, array $codigosEsperados): array
{
    fwrite($socket, $comando . "\r\n");
    $resp = leerRespuestaSmtp($socket);
    $codigo = (int)substr($resp, 0, 3);
    if (!in_array($codigo, $codigosEsperados, true)) {
        return ['ok' => false, 'error' => trim($resp)];
    }
    return ['ok' => true, 'respuesta' => $resp];
}

function construirDocumentoHtmlCorreo(string $asunto, string $cuerpoHtml): string
{
    if (stripos($cuerpoHtml, '<html') !== false) {
        return $cuerpoHtml;
    }
    $asuntoSeguro = htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8');
    return "<!DOCTYPE html>\r\n<html lang=\"es\">\r\n<head>\r\n<meta charset=\"UTF-8\">\r\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\r\n<title>{$asuntoSeguro}</title>\r\n</head>\r\n<body style=\"margin:0;padding:16px;background-color:#f8f5f9;font-family:Segoe UI,Arial,sans-serif;color:#2a1127;\">\r\n{$cuerpoHtml}\r\n</body>\r\n</html>";
}

function generarTextoPlanoDesdeHtml(string $cuerpoHtml): string
{
    $texto = preg_replace('/<(br|\/p|\/div|\/tr|\/h[1-6]|\/li)\b[^>]*>/i', "\n", $cuerpoHtml);
    $texto = strip_tags((string)$texto);
    $texto = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $texto = preg_replace("/[ \t]+/", ' ', $texto);
    $texto = preg_replace("/\n{3,}/", "\n\n", (string)$texto);
    return trim((string)$texto);
}

function construirCuerpoMultipartCorreo(string $asunto, string $cuerpoHtml, string $cuerpoTexto = ''): array
{
    $boundary = 'gesmujer_alt_' . bin2hex(random_bytes(12));
    $htmlCompleto = construirDocumentoHtmlCorreo($asunto, $cuerpoHtml);
    $textoPlano = trim($cuerpoTexto) !== '' ? trim($cuerpoTexto) : generarTextoPlanoDesdeHtml($cuerpoHtml);

    $parteTexto = quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $textoPlano));
    $parteTexto = str_replace("\n", "\r\n", $parteTexto);

    $parteHtml = quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $htmlCompleto));
    $parteHtml = str_replace("\n", "\r\n", $parteHtml);

    $body = "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: quoted-printable\r\n\r\n"
        . $parteTexto . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: quoted-printable\r\n\r\n"
        . $parteHtml . "\r\n\r\n"
        . "--{$boundary}--";

    return ['boundary' => $boundary, 'body' => $body];
}

function enviarViaSmtp(array $cfg, string $para, string $asunto, string $cuerpoHtml, string $cuerpoTexto = ''): array
{
    $host = (string)($cfg['smtp_host'] ?? '');
    $port = (int)($cfg['smtp_port'] ?? 587);
    $secure = strtolower((string)($cfg['smtp_secure'] ?? 'tls'));
    $user = trim((string)($cfg['smtp_user'] ?? ''));
    $pass = (string)($cfg['smtp_pass'] ?? '');
    // Las contraseñas de aplicación de Gmail tienen 16 letras y deben enviarse sin espacios
    if (stripos($host, 'gmail.com') !== false) {
        $pass = preg_replace('/\s+/', '', $pass);
    }
    $from = str_replace(["\r", "\n"], '', (string)($cfg['mail_from'] ?: $user));
    $fromName = str_replace(["\r", "\n"], '', (string)($cfg['mail_from_name'] ?? 'Plataforma GESMujer'));

    $transport = ($secure === 'ssl') ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($transport, $errno, $errstr, 10);
    if (!$socket) {
        return ['ok' => false, 'error' => "No se pudo conectar al servidor SMTP ({$errstr})."];
    }

    stream_set_timeout($socket, 10);
    $saludo = leerRespuestaSmtp($socket);
    if ((int)substr($saludo, 0, 3) !== 220) {
        error_log('SMTP saludo inesperado (' . $host . ':' . $port . '): ' . trim($saludo));
        fclose($socket);
        return ['ok' => false, 'error' => 'El servidor SMTP rechazó la conexión inicial.'];
    }

    $dominio = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $ehlo = comandoSmtp($socket, "EHLO {$dominio}", [250]);
    if (!$ehlo['ok']) {
        fclose($socket);
        return ['ok' => false, 'error' => 'Error EHLO SMTP: ' . $ehlo['error']];
    }

    if ($secure === 'tls') {
        $starttls = comandoSmtp($socket, 'STARTTLS', [220]);
        if (!$starttls['ok']) {
            fclose($socket);
            return ['ok' => false, 'error' => 'No se pudo iniciar cifrado STARTTLS.'];
        }
        $metodoTls = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        $cryptoOk = @stream_socket_enable_crypto($socket, true, $metodoTls);
        if (!$cryptoOk) {
            fclose($socket);
            return ['ok' => false, 'error' => 'Fallo en la negociación TLS con el servidor SMTP.'];
        }
        $ehlo = comandoSmtp($socket, "EHLO {$dominio}", [250]);
        if (!$ehlo['ok']) {
            fclose($socket);
            return ['ok' => false, 'error' => 'Error EHLO tras STARTTLS.'];
        }
    }

    if ($user !== '' && $pass !== '') {
        $auth = comandoSmtp($socket, 'AUTH LOGIN', [334]);
        if (!$auth['ok']) {
            fclose($socket);
            return ['ok' => false, 'error' => 'El servidor SMTP no aceptó AUTH LOGIN.'];
        }
        $uResp = comandoSmtp($socket, base64_encode($user), [334]);
        if (!$uResp['ok']) {
            fclose($socket);
            return ['ok' => false, 'error' => 'Usuario SMTP rechazado.'];
        }
        $pResp = comandoSmtp($socket, base64_encode($pass), [235]);
        if (!$pResp['ok']) {
            error_log('SMTP AUTH rechazado (' . $host . '): ' . ($pResp['error'] ?? ''));
            fclose($socket);
            return ['ok' => false, 'error' => 'Contraseña SMTP rechazada.'];
        }
    }

    $mailFrom = comandoSmtp($socket, "MAIL FROM:<{$from}>", [250]);
    if (!$mailFrom['ok']) {
        fclose($socket);
        return ['ok' => false, 'error' => 'MAIL FROM rechazado: ' . $mailFrom['error']];
    }

    $rcptTo = comandoSmtp($socket, "RCPT TO:<{$para}>", [250, 251]);
    if (!$rcptTo['ok']) {
        fclose($socket);
        return ['ok' => false, 'error' => 'RCPT TO rechazado: ' . $rcptTo['error']];
    }

    $dataCmd = comandoSmtp($socket, 'DATA', [354]);
    if (!$dataCmd['ok']) {
        fclose($socket);
        return ['ok' => false, 'error' => 'DATA rechazado: ' . $dataCmd['error']];
    }

    $asuntoCodificado = '=?UTF-8?B?' . base64_encode($asunto) . '?=';
    $fromNameCodificado = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $dominioMsgId = 'gesmujer.org';
    if (strpos($from, '@') !== false) {
        $parteDom = substr(strrchr($from, '@'), 1);
        if ($parteDom !== '') {
            $dominioMsgId = $parteDom;
        }
    }
    $messageId = '<' . bin2hex(random_bytes(12)) . '.' . time() . '@' . $dominioMsgId . '>';
    $entityRefId = bin2hex(random_bytes(10)) . '.' . time();
    $fechaRfc = gmdate('D, d M Y H:i:s +0000');
    $multipart = construirCuerpoMultipartCorreo($asunto, $cuerpoHtml, $cuerpoTexto);
    $headers = [
        "Date: {$fechaRfc}",
        "Message-ID: {$messageId}",
        "X-Entity-Ref-ID: {$entityRefId}",
        "From: {$fromNameCodificado} <{$from}>",
        "Reply-To: {$fromNameCodificado} <{$from}>",
        "To: <{$para}>",
        "Subject: {$asuntoCodificado}",
        'MIME-Version: 1.0',
        'Auto-Submitted: auto-generated',
        'X-Auto-Response-Suppress: OOF, AutoReply',
        "Content-Type: multipart/alternative; boundary=\"{$multipart['boundary']}\"",
    ];
    // Dot-stuffing RFC 5321 para evitar cortes prematuros en SMTP
    $bodySeguro = preg_replace('/^\./m', '..', $multipart['body']);
    $mensajeCompleto = implode("\r\n", $headers) . "\r\n\r\n" . $bodySeguro . "\r\n.";
    $envio = comandoSmtp($socket, $mensajeCompleto, [250]);
    comandoSmtp($socket, 'QUIT', [221, 250]);
    fclose($socket);

    if (!$envio['ok']) {
        return ['ok' => false, 'error' => 'Error al enviar el correo SMTP: ' . $envio['error']];
    }
    return ['ok' => true, 'error' => ''];
}

function resolverRemitenteLocalMail(array $cfg): array
{
    $configurado = str_replace(["\r", "\n"], '', trim((string)($cfg['mail_from'] ?? '')));
    $fromName = str_replace(["\r", "\n"], '', (string)($cfg['mail_from_name'] ?? 'Plataforma GESMujer'));

    $dominioHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'gesmujer.org'));
    $dominioHost = preg_replace('/:\d+$/', '', $dominioHost);
    $dominioHost = preg_replace('/^www\./', '', (string)$dominioHost);
    if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', (string)$dominioHost)) {
        $dominioHost = 'gesmujer.org';
    }

    $esWebmailPublico = (bool)preg_match('/@(gmail|googlemail|hotmail|outlook|live|msn|yahoo)\./i', $configurado);
    $from = ($configurado !== '' && filter_var($configurado, FILTER_VALIDATE_EMAIL) && !$esWebmailPublico)
        ? $configurado
        : 'no-reply@' . $dominioHost;
    $replyTo = ($configurado !== '' && filter_var($configurado, FILTER_VALIDATE_EMAIL)) ? $configurado : $from;

    return ['from' => $from, 'from_name' => $fromName, 'reply_to' => $replyTo];
}

function enviarCorreoConRespaldo(array $cfg, string $destinatario, string $asunto, string $cuerpoHtml, ?string $codigoLocal = null, string $cuerpoTexto = ''): array
{
    $ipCliente = obtenerIpCliente();
    $esLocal = in_array($ipCliente, ['127.0.0.1', '::1'], true);
    $errorSmtp = '';

    if (!empty($cfg['smtp_host']) && (!empty($cfg['smtp_user']) || !empty($cfg['smtp_pass']) || (string)$cfg['smtp_host'] === 'localhost')) {
        $resSmtp = enviarViaSmtp($cfg, $destinatario, $asunto, $cuerpoHtml, $cuerpoTexto);
        if (!empty($resSmtp['ok'])) {
            return $resSmtp;
        }
        $errorSmtp = (string)($resSmtp['error'] ?? 'Error SMTP desconocido');
        error_log("Fallo SMTP ({$cfg['smtp_host']}:{$cfg['smtp_port']}), intentando mail() local: {$errorSmtp}");
    } elseif ($esLocal && $codigoLocal !== null) {
        error_log("[GESMujer PRUEBA LOCAL 2FA CORREO] Para {$destinatario} | Código aleatorio de 6 dígitos (3 min, 3 intentos, 1 uso): {$codigoLocal}");
        return ['ok' => true, 'error' => '', 'modo_local' => true];
    }

    if ($esLocal && $errorSmtp !== '') {
        return ['ok' => false, 'error' => $errorSmtp];
    }

    $rem = resolverRemitenteLocalMail($cfg);
    $fromEncoded = '=?UTF-8?B?' . base64_encode($rem['from_name']) . "?= <{$rem['from']}>";
    $dominioMsgId = 'gesmujer.org';
    if (strpos($rem['from'], '@') !== false) {
        $parteDom = substr(strrchr($rem['from'], '@'), 1);
        if ($parteDom !== '') {
            $dominioMsgId = $parteDom;
        }
    }
    $messageId = '<' . bin2hex(random_bytes(12)) . '.' . time() . '@' . $dominioMsgId . '>';
    $entityRefId = bin2hex(random_bytes(10)) . '.' . time();
    $multipart = construirCuerpoMultipartCorreo($asunto, $cuerpoHtml, $cuerpoTexto);
    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        "Message-ID: {$messageId}",
        "X-Entity-Ref-ID: {$entityRefId}",
        "From: {$fromEncoded}",
        "Reply-To: {$rem['reply_to']}",
        'Auto-Submitted: auto-generated',
        'X-Auto-Response-Suppress: OOF, AutoReply',
        "Content-Type: multipart/alternative; boundary=\"{$multipart['boundary']}\"",
    ]);

    $paramEnvelope = filter_var($rem['from'], FILTER_VALIDATE_EMAIL) ? ('-f' . $rem['from']) : '';
    $enviado = $paramEnvelope !== ''
        ? @mail($destinatario, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $multipart['body'], $headers, $paramEnvelope)
        : @mail($destinatario, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $multipart['body'], $headers);
    if (!$enviado) {
        return [
            'ok'    => false,
            'error' => $errorSmtp !== ''
                ? $errorSmtp . ' Además, el envío nativo del servidor tampoco estuvo disponible.'
                : 'El servidor no pudo enviar el correo. Configura un correo @gesmujer.org en api/config.php.',
        ];
    }
    return ['ok' => true, 'error' => ''];
}

function enviarCorreoCodigoRecuperacion(string $destinatario, string $nombre, string $codigo): array
{
    $destinatario = str_replace(["\r", "\n"], '', trim($destinatario));
    if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'La cuenta no tiene un correo electrónico válido configurado.'];
    }

    $nombreTexto = $nombre !== '' ? $nombre : 'Usuaria';
    $nombreSeguro = htmlspecialchars($nombreTexto, ENT_QUOTES, 'UTF-8');
    $codigoSeguro = htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8');
    $refCorreo = generarReferenciaUnicaCorreo();
    $asunto = 'Código de recuperación de contraseña · Plataforma GESMujer';

    $contenidoHtml = "
            <p style='margin-top: 0;'>Hola, <strong>{$nombreSeguro}</strong>:</p>
            <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta en la <strong>Plataforma GESMujer</strong>. Usa el siguiente código de verificación (válido por <strong>5 minutos</strong>):</p>
            <div style='text-align: center; margin: 20px 0;'>
                <span style='display: inline-block; font-size: 28px; font-weight: 800; letter-spacing: 6px; color: #4a154b; background: #f6effc; border: 1px dashed #7c3aed; border-radius: 10px; padding: 12px 24px;'>{$codigoSeguro}</span>
            </div>
            <p style='margin-bottom: 0; font-size: 13px; color: #666;'>Si no solicitaste este cambio, puedes ignorar este mensaje. Tu contraseña actual seguirá intacta.</p>";

    $cuerpoHtml = construirPlantillaCorreoGesmujer('Recuperación de contraseña', $contenidoHtml, $refCorreo);

    $cuerpoTexto = "Hola, {$nombreTexto}:\n\n"
        . "Recibimos una solicitud para restablecer la contraseña de tu cuenta en la Plataforma GESMujer (válido por 5 minutos):\n\n"
        . "Código: {$codigo}\n\n"
        . "Si no solicitaste este cambio, puedes ignorar este mensaje.\n\n"
        . "Plataforma GESMujer · {$refCorreo}";

    $cfg = defined('GESMUJER_MAIL_CONFIG') && is_array(GESMUJER_MAIL_CONFIG)
        ? GESMUJER_MAIL_CONFIG
        : [];

    return enviarCorreoConRespaldo($cfg, $destinatario, $asunto, $cuerpoHtml, null, $cuerpoTexto);
}

function enviarCorreoNotificacionInicioSesion(
    string $destinatario,
    string $nombre,
    string $ip,
    string $dispositivoInfo,
    bool $esDispositivoNuevo = false
): array {
    $destinatario = str_replace(["\r", "\n"], '', trim($destinatario));
    if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'La cuenta no tiene un correo electrónico válido configurado.'];
    }

    try {
        $ahora = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
        $fechaTexto = $ahora->format('d/m/Y H:i:s') . ' (hora de Oaxaca / Centro)';
    } catch (Exception $e) {
        $fechaTexto = date('d/m/Y H:i:s');
    }

    $nombreTexto = $nombre !== '' ? $nombre : 'Usuaria';
    $nombreSeguro = htmlspecialchars($nombreTexto, ENT_QUOTES, 'UTF-8');
    $dispSeguro = htmlspecialchars($dispositivoInfo !== '' ? $dispositivoInfo : 'Navegador web', ENT_QUOTES, 'UTF-8');
    $fechaSegura = htmlspecialchars($fechaTexto, ENT_QUOTES, 'UTF-8');
    $refCorreo = generarReferenciaUnicaCorreo();
    $tipoAcceso = $esDispositivoNuevo
        ? 'Dispositivo nuevo autorizado por código de 6 dígitos (30 días)'
        : 'Dispositivo confiable reconocido';

    $asunto = $esDispositivoNuevo
        ? 'Aviso de inicio de sesión en nuevo dispositivo · Plataforma GESMujer'
        : 'Notificación de inicio de sesión · Plataforma GESMujer';
    $subtitulo = $esDispositivoNuevo
        ? 'Inicio de sesión en nuevo dispositivo'
        : 'Notificación de inicio de sesión';

    $contenidoHtml = "
            <p style='margin-top: 0;'>Hola, <strong>{$nombreSeguro}</strong>:</p>
            <p>Te notificamos que se inició sesión correctamente en la <strong>Plataforma GESMujer</strong> con tu cuenta.</p>
            <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='margin: 16px 0; border-collapse: collapse; background: #fbf8fa; border: 1px solid #ead8e8; border-radius: 10px;'>
                <tr>
                    <td style='padding: 10px 14px; font-size: 13px; color: #682260; font-weight: 700; width: 38%; border-bottom: 1px solid #f0e3ef;'>Fecha y hora:</td>
                    <td style='padding: 10px 14px; font-size: 13px; color: #2a1127; border-bottom: 1px solid #f0e3ef;'>{$fechaSegura}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 14px; font-size: 13px; color: #682260; font-weight: 700; border-bottom: 1px solid #f0e3ef;'>Dispositivo:</td>
                    <td style='padding: 10px 14px; font-size: 13px; color: #2a1127; border-bottom: 1px solid #f0e3ef;'>{$dispSeguro}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 14px; font-size: 13px; color: #682260; font-weight: 700;'>Tipo de acceso:</td>
                    <td style='padding: 10px 14px; font-size: 13px; color: #2a1127;'>{$tipoAcceso}</td>
                </tr>
            </table>
            <div style='background: #fdf2f7; border-left: 4px solid #c2185b; padding: 11px 14px; border-radius: 6px; font-size: 13px; color: #4a154b;'>
                <strong>¿No reconoces este acceso?</strong> Cambia tu contraseña inmediatamente.
            </div>";

    $cuerpoHtml = construirPlantillaCorreoGesmujer($subtitulo, $contenidoHtml, $refCorreo);

    $cuerpoTexto = "Hola, {$nombreTexto}:\n\n"
        . "Te notificamos que se inició sesión en la Plataforma GESMujer con tu cuenta.\n\n"
        . "Fecha y hora: {$fechaTexto}\n"
        . "Dispositivo: " . ($dispositivoInfo !== '' ? $dispositivoInfo : 'Navegador web') . "\n"
        . "Tipo de acceso: {$tipoAcceso}\n\n"
        . "Si no reconoces este acceso, cambia tu contraseña inmediatamente.\n\n"
        . "Plataforma GESMujer · {$refCorreo}";

    $cfg = defined('GESMUJER_MAIL_CONFIG') && is_array(GESMUJER_MAIL_CONFIG)
        ? GESMUJER_MAIL_CONFIG
        : [];

    return enviarCorreoConRespaldo($cfg, $destinatario, $asunto, $cuerpoHtml, null, $cuerpoTexto);
}

function construirUrlLoginPlataforma(): string
{
    $esHttps = esConexionHttps();
    $esquema = $esHttps ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
    if ($host === '') {
        return '';
    }
    $scriptDir = dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/api/admin_auth.php'));
    $basePath = preg_replace('#/api/?$#', '', str_replace('\\', '/', $scriptDir));
    $basePath = rtrim((string)$basePath, '/');
    return "{$esquema}://{$host}{$basePath}/login.php";
}

function enviarCorreoBienvenidaUsuario(
    string $destinatario,
    string $nombre,
    string $passwordTemporal = ''
): array {
    $destinatario = str_replace(["\r", "\n"], '', trim($destinatario));
    if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Correo electrónico del usuario no válido.'];
    }

    $nombreTexto = $nombre !== '' ? $nombre : 'Usuaria';
    $nombreSeguro = htmlspecialchars($nombreTexto, ENT_QUOTES, 'UTF-8');
    $correoUsuarioSeguro = htmlspecialchars($destinatario, ENT_QUOTES, 'UTF-8');
    $passSeguro = htmlspecialchars($passwordTemporal, ENT_QUOTES, 'UTF-8');
    $refCorreo = generarReferenciaUnicaCorreo();

    $asunto = 'Bienvenida a la Plataforma GESMujer';

    $bloquePassHtml = $passwordTemporal !== ''
        ? "<div style='text-align: center; margin: 18px 0;'>
                <div style='font-size: 12px; color: #682260; font-weight: 700; margin-bottom: 6px;'>Contraseña temporal</div>
                <span style='display: inline-block; font-size: 24px; font-weight: 800; letter-spacing: 5px; color: #4a154b; background: #f6effc; border: 1px dashed #7c3aed; border-radius: 10px; padding: 10px 22px;'>{$passSeguro}</span>
           </div>"
        : '';

    $contenidoHtml = "
            <p style='margin-top: 0;'>Hola, <strong>{$nombreSeguro}</strong>:</p>
            <p>Tu cuenta ha sido registrada con el correo <strong>{$correoUsuarioSeguro}</strong>.</p>
            {$bloquePassHtml}
            <p style='margin-bottom: 0;'>Al iniciar sesión recibirás un código de verificación de 6 dígitos (3 minutos) y podrás cambiar tu contraseña por una personal.</p>";

    $cuerpoHtml = construirPlantillaCorreoGesmujer('Bienvenida a la Plataforma', $contenidoHtml, $refCorreo);

    $cuerpoTexto = "Hola, {$nombreTexto}:\n\n"
        . "Tu cuenta en la Plataforma GESMujer ha sido registrada con el correo {$destinatario}.\n"
        . ($passwordTemporal !== '' ? "\nContraseña temporal: {$passwordTemporal}\n" : '')
        . "\nAl iniciar sesión recibirás un código de verificación de 6 dígitos (3 minutos) y podrás cambiar tu contraseña por una personal.\n\n"
        . "Plataforma GESMujer · {$refCorreo}";

    $cfg = defined('GESMUJER_MAIL_CONFIG') && is_array(GESMUJER_MAIL_CONFIG)
        ? GESMUJER_MAIL_CONFIG
        : [];

    return enviarCorreoConRespaldo($cfg, $destinatario, $asunto, $cuerpoHtml, null, $cuerpoTexto);
}

function clavesDatosPlataformaPermitidas(): array
{
    return [
        'gesmujer_plataforma_admin_datos_v2',
        'gesmujer_salud_datos',
        'gesmujer_educacion_datos',
        'gesmujer_vivienda_datos',
        'gesmujer_ingreso_datos',
        'gesmujer_lenguas_datos',
        'gesmujer_violencia_datos',
        'gesmujer_ciberacoso_datos',
        'gesmujer_fuentes_datos',
    ];
}

function asegurarTablaDatosPlataforma(PDO $pdo): void
{
    static $creada = false;
    if ($creada) {
        return;
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plataforma_datos_categorias (
            clave VARCHAR(80) NOT NULL PRIMARY KEY,
            datos_json LONGTEXT NOT NULL,
            actualizado_por INT NULL,
            actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $creada = true;
}

function obtenerDatosPlataformaServidor(PDO $pdo): array
{
    asegurarTablaDatosPlataforma($pdo);
    $permitidas = clavesDatosPlataformaPermitidas();
    $placeholders = implode(',', array_fill(0, count($permitidas), '?'));
    $stmt = $pdo->prepare("SELECT clave, datos_json FROM plataforma_datos_categorias WHERE clave IN ({$placeholders})");
    $stmt->execute($permitidas);
    $mapa = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $clave = (string)($row['clave'] ?? '');
        $json = (string)($row['datos_json'] ?? '');
        if ($clave !== '' && $json !== '') {
            $mapa[$clave] = $json;
        }
    }
    return $mapa;
}
