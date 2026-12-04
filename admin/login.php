<?php
// admin/login.php - Acceso exclusivo para el personal autorizado de GESMujer

require_once __DIR__ . '/../api/security.php';

aplicarCabecerasSeguridadHtml();
iniciarSesionSegura();

// Si ya está autenticado, redirigir al panel
if (!empty($_SESSION['admin_autenticado']) && $_SESSION['admin_autenticado'] === true) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$paso2fa = !empty($_SESSION['admin_2fa_pendiente']) && time() <= (int)($_SESSION['admin_2fa_pendiente']['expira'] ?? 0);
if (!$paso2fa) {
    unset($_SESSION['admin_2fa_pendiente']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verificarCsrfToken($csrf)) {
        $error = 'Token de seguridad inválido o expirado. Recarga la página.';
    } elseif (!empty($_POST['website'] ?? '')) {
        $error = 'Solicitud rechazada por seguridad.';
    } else {
        require_once __DIR__ . '/../api/conexion.php';
        asegurarEsquemaSeguridad($pdo);
        $ip = obtenerIpCliente();

        if (isset($_POST['cancelar_2fa'])) {
            unset($_SESSION['admin_2fa_pendiente']);
            $paso2fa = false;
        } elseif ($paso2fa && isset($_POST['codigo_2fa'])) {
            $codigo = trim((string)($_POST['codigo_2fa'] ?? ''));
            $pendiente = $_SESSION['admin_2fa_pendiente'];
            $clavesRate = ['ip:' . $ip, '2fa:' . (int)$pendiente['id_admin']];
            $bloqueo = verificarRateLimit($pdo, $clavesRate);

            if ($bloqueo !== null) {
                $min = max(1, (int)ceil($bloqueo / 60));
                $error = "Demasiados intentos. Espera {$min} minutos antes de reintentar.";
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT id_admin, usuario, nombre_completo, activo, totp_secret, totp_ultimo_step FROM administradores WHERE id_admin = :id LIMIT 1");
                    $stmt->execute([':id' => (int)$pendiente['id_admin']]);
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                    $ultimoStep = isset($admin['totp_ultimo_step']) ? (int)$admin['totp_ultimo_step'] : null;
                    $stepValido = ($admin && (int)$admin['activo'] === 1 && !empty($admin['totp_secret']))
                        ? verificarCodigoTotp($admin['totp_secret'], $codigo, $ultimoStep)
                        : null;

                    if ($stepValido !== null) {
                        $pdo->prepare("UPDATE administradores SET totp_ultimo_step = :step, ultimo_login = NOW() WHERE id_admin = :id")
                            ->execute([':step' => $stepValido, ':id' => (int)$admin['id_admin']]);

                        limpiarIntentosFallidos($pdo, $clavesRate);
                        limpiarIntentosFallidos($pdo, ['ip:' . $ip, 'user:' . strtolower($admin['usuario'])]);

                        session_regenerate_id(true);
                        $_SESSION['admin_autenticado'] = true;
                        $_SESSION['admin_id'] = (int)$admin['id_admin'];
                        $_SESSION['admin_usuario'] = $admin['usuario'];
                        $_SESSION['admin_nombre'] = $admin['nombre_completo'];
                        $_SESSION['admin_totp_activo'] = true;
                        $_SESSION['admin_ultima_actividad'] = time();
                        unset($_SESSION['admin_2fa_pendiente']);

                        header('Location: dashboard.php');
                        exit;
                    } else {
                        registrarIntentoFallido($pdo, $clavesRate);
                        $error = 'Código de autenticación inválido o expirado.';
                    }
                } catch (Exception $e) {
                    error_log('Error 2FA login.php: ' . $e->getMessage());
                    $error = 'Error de conexión con el servidor.';
                }
            }
        } else {
            $usuario = trim((string)($_POST['usuario'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($usuario === '' || $password === '') {
                $error = 'Por favor, ingresa tu usuario y contraseña.';
            } else {
                $clavesRate = ['ip:' . $ip, 'user:' . strtolower($usuario)];
                $bloqueo = verificarRateLimit($pdo, $clavesRate);

                if ($bloqueo !== null) {
                    $min = max(1, (int)ceil($bloqueo / 60));
                    $error = "Demasiados intentos fallidos. Espera {$min} minutos antes de reintentar.";
                } else {
                    try {
                        $stmt = $pdo->prepare("SELECT id_admin, usuario, password_hash, nombre_completo, activo, totp_secret, totp_activo FROM administradores WHERE usuario = :usuario LIMIT 1");
                        $stmt->execute([':usuario' => $usuario]);
                        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                        if ($admin && (int)$admin['activo'] === 1 && password_verify($password, $admin['password_hash'])) {
                            if ((int)($admin['totp_activo'] ?? 0) === 1 && !empty($admin['totp_secret'])) {
                                session_regenerate_id(true);
                                $_SESSION['admin_2fa_pendiente'] = [
                                    'id_admin' => (int)$admin['id_admin'],
                                    'usuario'  => $admin['usuario'],
                                    'expira'   => time() + 300,
                                ];
                                $paso2fa = true;
                            } else {
                                limpiarIntentosFallidos($pdo, $clavesRate);
                                $pdo->prepare("UPDATE administradores SET ultimo_login = NOW() WHERE id_admin = :id")
                                    ->execute([':id' => (int)$admin['id_admin']]);

                                session_regenerate_id(true);
                                $_SESSION['admin_autenticado'] = true;
                                $_SESSION['admin_id'] = (int)$admin['id_admin'];
                                $_SESSION['admin_usuario'] = $admin['usuario'];
                                $_SESSION['admin_nombre'] = $admin['nombre_completo'];
                                $_SESSION['admin_totp_activo'] = false;
                                $_SESSION['admin_ultima_actividad'] = time();

                                header('Location: dashboard.php');
                                exit;
                            }
                        } else {
                            registrarIntentoFallido($pdo, $clavesRate);
                            $error = 'Credenciales incorrectas o cuenta inactiva.';
                        }
                    } catch (Exception $e) {
                        error_log('Error login.php: ' . $e->getMessage());
                        $error = 'Error de conexión con el servidor.';
                    }
                }
            }
        }
    }
}

$csrfToken = obtenerCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Administrativo | GESMujer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #2a1127;
            background-image: radial-gradient(#4a154b 1px, transparent 1px);
            background-size: 24px 24px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .card-login {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.35);
            border: none;
            max-width: 420px;
            width: 100%;
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #4a154b 0%, #701d57 100%);
            padding: 30px 20px;
            text-align: center;
            color: white;
        }
        .btn-ges {
            background: linear-gradient(135deg, #701d57 0%, #c2185b 100%);
            color: white;
            font-weight: 700;
            border-radius: 50px;
            padding: 12px;
            border: none;
            transition: all 0.3s;
        }
        .btn-ges:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(112, 29, 87, 0.35);
            color: white;
        }
        .hp-field {
            position: absolute;
            left: -9999px;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
        }
    </style>
</head>
<body>

    <div class="card card-login mx-3">
        <div class="login-header">
            <div class="rounded-circle bg-white text-danger d-inline-flex align-items-center justify-content-center mb-2 shadow-sm" style="width: 50px; height: 50px; font-size: 1.4rem;">
                <i class="fa-solid <?php echo $paso2fa ? 'fa-shield-halved' : 'fa-lock'; ?>" style="color: #701d57;"></i>
            </div>
            <h4 class="fw-bold mb-0">Panel Administrativo</h4>
            <p class="small text-white-50 mb-0">GESMujer Rosario Castellanos</p>
        </div>

        <div class="p-4">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small rounded-3" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <div class="hp-field" aria-hidden="true">
                    <label for="hp_website">Sitio web</label>
                    <input type="text" id="hp_website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <?php if (!$paso2fa): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Usuario</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-user text-muted"></i></span>
                            <input type="text" name="usuario" class="form-control" placeholder="Usuario administrativo" required autofocus autocomplete="username">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-key text-muted"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-ges w-100 mb-3">
                        <i class="fa-solid fa-right-to-bracket me-1"></i> Iniciar Sesión
                    </button>
                <?php else: ?>
                    <div class="alert alert-info py-2 small rounded-3">
                        <i class="fa-solid fa-mobile-screen-button me-1"></i>
                        Ingresa el código de 6 dígitos generado por tu aplicación autenticadora.
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Código de autenticación (2FA)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-shield-halved text-muted"></i></span>
                            <input type="text" name="codigo_2fa" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control text-center fw-bold fs-5" placeholder="000000" required autofocus autocomplete="one-time-code">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-ges w-100 mb-2">
                        <i class="fa-solid fa-circle-check me-1"></i> Verificar Código
                    </button>
                    <button type="submit" name="cancelar_2fa" value="1" formnovalidate class="btn btn-outline-secondary btn-sm w-100 mb-3 rounded-pill">
                        Volver a credenciales
                    </button>
                <?php endif; ?>
            </form>

            <div class="text-center">
                <a href="../index.php" class="small text-decoration-none text-muted">
                    <i class="fa-solid fa-arrow-left me-1"></i> Volver al Portal Ciudadano
                </a>
            </div>
        </div>
    </div>

</body>
</html>
