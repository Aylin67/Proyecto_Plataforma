<?php
// api/security.php - Utilidades centralizadas de seguridad, sesiones, CSRF, anti-bots y 2FA (TOTP)

function esConexionHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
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

function aplicarCabecerasSeguridadHtml(): void
{
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

function aplicarCabecerasSeguridadJson(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
}

function obtenerIpCliente(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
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
    } catch (Exception $e) {
        error_log('Error asegurando tabla auth_intentos: ' . $e->getMessage());
    }

    $columnasRequeridas = [
        'totp_secret'        => "ALTER TABLE `administradores` ADD COLUMN `totp_secret` VARCHAR(64) NULL AFTER `activo`",
        'totp_activo'        => "ALTER TABLE `administradores` ADD COLUMN `totp_activo` TINYINT(1) NOT NULL DEFAULT 0 AFTER `totp_secret`",
        'totp_ultimo_step'   => "ALTER TABLE `administradores` ADD COLUMN `totp_ultimo_step` BIGINT NULL AFTER `totp_activo`",
        'ultimo_login'       => "ALTER TABLE `administradores` ADD COLUMN `ultimo_login` DATETIME NULL AFTER `totp_ultimo_step`",
    ];

    try {
        $stmtCols = $pdo->query("SHOW COLUMNS FROM `administradores`");
        $existentes = [];
        while ($col = $stmtCols->fetch(PDO::FETCH_ASSOC)) {
            $existentes[$col['Field']] = true;
        }
        foreach ($columnasRequeridas as $campo => $sqlAlter) {
            if (empty($existentes[$campo])) {
                $pdo->exec($sqlAlter);
            }
        }
    } catch (Exception $e) {
        error_log('Error asegurando columnas de seguridad en administradores: ' . $e->getMessage());
    }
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

// =========================================================================
// TOTP 2FA (RFC 6238) - Compatible con Google Authenticator / Authy / MS Auth
// =========================================================================

function base32Encode(string $data): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $binary = '';
    $len = strlen($data);
    for ($i = 0; $i < $len; $i++) {
        $binary .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
    }
    $output = '';
    $chunks = str_split($binary, 5);
    foreach ($chunks as $chunk) {
        if (strlen($chunk) < 5) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        }
        $output .= $alphabet[bindec($chunk)];
    }
    return $output;
}

function base32Decode(string $base32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $base32));
    $binary = '';
    $len = strlen($clean);
    for ($i = 0; $i < $len; $i++) {
        $pos = strpos($alphabet, $clean[$i]);
        if ($pos === false) {
            continue;
        }
        $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $bytes = '';
    $octets = str_split($binary, 8);
    foreach ($octets as $octet) {
        if (strlen($octet) === 8) {
            $bytes .= chr(bindec($octet));
        }
    }
    return $bytes;
}

function generarSecretoTotp(int $numBytes = 20): string
{
    return base32Encode(random_bytes($numBytes));
}

function calcularCodigoTotp(string $secretBase32, int $timeSlice): string
{
    $secretKey = base32Decode($secretBase32);
    if ($secretKey === '') {
        return '';
    }
    $timeBytes = pack('N*', 0) . pack('N*', $timeSlice);
    $hmac = hash_hmac('sha1', $timeBytes, $secretKey, true);
    $offset = ord(substr($hmac, -1)) & 0x0F;
    $part = substr($hmac, $offset, 4);
    $value = unpack('N', $part)[1] & 0x7FFFFFFF;
    return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
}

function verificarCodigoTotp(string $secretBase32, string $code, ?int $ultimoStepUsado = null, int $discrepancy = 1): ?int
{
    $cleanCode = preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{6}$/', $cleanCode)) {
        return null;
    }

    $currentTimeSlice = (int)floor(time() / 30);
    for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
        $slice = $currentTimeSlice + $i;
        if ($ultimoStepUsado !== null && $slice <= $ultimoStepUsado) {
            continue;
        }
        $expected = calcularCodigoTotp($secretBase32, $slice);
        if ($expected !== '' && hash_equals($expected, $cleanCode)) {
            return $slice;
        }
    }
    return null;
}

function construirUriTotp(string $usuario, string $secretBase32, string $issuer = 'GESMujer Plataforma'): string
{
    $label = rawurlencode($issuer . ':' . $usuario);
    return sprintf(
        'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
        $label,
        rawurlencode($secretBase32),
        rawurlencode($issuer)
    );
}
