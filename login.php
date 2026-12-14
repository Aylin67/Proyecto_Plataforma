<?php
// login.php - Página dedicada de inicio de sesión administrativo para la Plataforma GESMujer
require_once __DIR__ . '/api/security.php';

aplicarCabecerasSeguridadHtml(true);
iniciarSesionSegura();
bloquearSiEsBot(null, 'login.php', false, true);
marcarInicioFormularioAuth();

// Si ya existe una sesión administrativa válida en este dispositivo, redirigir directo al panel
$pdoLogin = null;
try {
    require_once __DIR__ . '/api/conexion.php';
    if (isset($pdo) && $pdo instanceof PDO) {
        $pdoLogin = $pdo;
    }
} catch (Throwable $e) {
    $pdoLogin = null;
}

if (!empty($_SESSION['admin_autenticado']) && $_SESSION['admin_autenticado'] === true && $pdoLogin !== null) {
    if (validarSesionYDispositivoActivo($pdoLogin)) {
        header('Location: index.php#admin');
        exit;
    }
}

$logoLoginSrc = 'assets/img/Logo.png';
$esLogoPersonalizado = false;
if ($pdoLogin !== null) {
    $logoGuardado = obtenerLogoLoginAdmin($pdoLogin);
    if (is_string($logoGuardado) && $logoGuardado !== '') {
        $logoLoginSrc = $logoGuardado;
        $esLogoPersonalizado = true;
    }
}

$csrfToken = obtenerCsrfToken();
$verLoginCss = @filemtime(__DIR__ . '/assets/css/login.css') ?: '3';
$verLoginJs  = @filemtime(__DIR__ . '/assets/js/login.js') ?: '3';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Iniciar sesión | GESMujer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css?v=<?= $verLoginCss ?>">
    <script>
        window.__GESMUJER_LOGIN = <?= json_encode([
            'csrf_token'   => $csrfToken,
            'auth_url'     => 'api/admin_auth.php',
            'redirect_url' => 'index.php#admin',
        ], JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script defer src="assets/js/login.js?v=<?= $verLoginJs ?>"></script>
</head>
<body class="login-page">
    <main class="login-container">
        <section class="login-card" aria-label="Inicio de sesión administrativo GESMujer">
            <!-- Círculo de perfil con logotipo institucional (cambia la ruta en src para usar otro logo) -->
            <div class="avatar-logo-block">
                <div class="avatar-circle<?= $esLogoPersonalizado ? ' is-custom-logo' : '' ?>">
                    <img
                        src="<?= htmlspecialchars($logoLoginSrc, ENT_QUOTES, 'UTF-8') ?>"
                        alt="GESMujer Rosario Castellanos"
                        class="avatar-logo-img"
                    >
                </div>
            </div>

            <!-- 1. VISTA PRINCIPAL: INICIO DE SESIÓN -->
            <div id="loginMainView" class="auth-view">
                <h1 class="sr-only">Iniciar sesión en Plataforma GESMujer</h1>

                <form id="formLoginMain" action="api/admin_auth.php" method="post" autocomplete="on" novalidate>
                    <div class="honeypot-field" aria-hidden="true">
                        <input type="text" id="inputLoginWebsite" name="hp_check" tabindex="-1" autocomplete="off" readonly data-lpignore="true" data-1p-ignore="true">
                    </div>

                    <div class="field-group">
                        <label for="inputLoginUser" class="field-label">Correo</label>
                        <div class="input-bar">
                            <span class="input-icon-box" aria-hidden="true">
                                <i class="fa-solid fa-user"></i>
                            </span>
                            <input
                                type="text"
                                id="inputLoginUser"
                                name="username"
                                class="field-input"
                                placeholder="correo@ejemplo.com"
                                autocomplete="username"
                                inputmode="email"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                enterkeyhint="next"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="inputLoginPassword" class="field-label">Contraseña</label>
                        <div class="input-bar">
                            <span class="input-icon-box" aria-hidden="true">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input
                                type="password"
                                id="inputLoginPassword"
                                name="password"
                                class="field-input"
                                placeholder="Ingresa tu contraseña"
                                autocomplete="current-password"
                                enterkeyhint="done"
                                required
                            >
                            <button
                                type="button"
                                id="btnToggleLoginPass"
                                class="password-toggle-btn"
                                aria-pressed="false"
                                aria-label="Mostrar u ocultar contraseña"
                                title="Mostrar u ocultar contraseña"
                            >
                                <i class="fa-regular fa-eye" id="iconToggleLoginPass" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="options-row">
                        <a href="index.php" class="option-link">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Plataforma
                        </a>
                        <button type="button" id="btnGoReset" class="option-link option-link-italic">
                            ¿Olvidaste tu contraseña?
                        </button>
                    </div>

                    <div id="loginError" class="status-alert alert-error is-hidden" role="alert" aria-live="polite"></div>
                    <div id="loginSuccess" class="status-alert alert-success is-hidden" role="status" aria-live="polite"></div>

                    <button type="submit" id="btnLoginSubmit" class="btn-login-ges">
                        INICIAR SESIÓN
                    </button>
                </form>
            </div>

            <!-- 2. VISTA DE VERIFICACIÓN EN DOS PASOS (DISPOSITIVO NUEVO) -->
            <div id="login2faView" class="auth-view is-hidden">
                <h2 class="view-title">Verificación</h2>
                <p class="view-subtitle">
                    Ingresa el código de <strong>6 dígitos</strong> enviado a
                    <strong id="login2faCorreoMask">tu correo</strong>.
                </p>

                <form id="formLogin2fa" action="javascript:void(0)" autocomplete="off" novalidate>
                    <div class="honeypot-field" aria-hidden="true">
                        <input type="text" id="input2faWebsite" name="hp_check_2fa" tabindex="-1" autocomplete="off" readonly data-lpignore="true" data-1p-ignore="true">
                    </div>

                    <div class="field-group">
                        <label for="input2faCode" class="sr-only">Código de 6 dígitos</label>
                        <div class="input-bar">
                            <input
                                type="text"
                                id="input2faCode"
                                class="field-input code-otp-input"
                                inputmode="numeric"
                                pattern="[0-9]{6}"
                                maxlength="6"
                                placeholder="000000"
                                autocomplete="one-time-code"
                                required
                            >
                        </div>
                    </div>

                    <div id="login2faInfo" class="status-alert alert-info is-hidden" role="status" aria-live="polite"></div>
                    <div id="login2faError" class="status-alert alert-error is-hidden" role="alert" aria-live="polite"></div>
                    <div id="login2faSuccess" class="status-alert alert-success is-hidden" role="status" aria-live="polite"></div>

                    <button type="submit" id="btn2faSubmit" class="btn-login-ges">
                        VERIFICAR
                    </button>

                    <div class="options-row options-row-bottom">
                        <button type="button" id="btnResend2fa" class="option-link">
                            Reenviar código
                        </button>
                        <button type="button" id="btnCancel2fa" class="option-link">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>

            <!-- 3. VISTA DE RECUPERACIÓN DE CONTRASEÑA POR CORREO -->
            <div id="loginResetView" class="auth-view is-hidden">
                <h2 class="view-title">Recuperar contraseña</h2>
                <p class="view-subtitle">
                    Te enviaremos un código seguro a tu correo administrativo (válido 5 minutos).
                </p>

                <form id="formLoginReset" action="javascript:void(0)" autocomplete="off" novalidate>
                    <div class="honeypot-field" aria-hidden="true">
                        <input type="text" id="inputResetWebsite" name="hp_check_reset" tabindex="-1" autocomplete="off" readonly data-lpignore="true" data-1p-ignore="true">
                    </div>

                    <div class="field-group">
                        <label for="inputResetEmail" class="sr-only">Correo electrónico</label>
                        <div class="email-send-row">
                            <div class="input-bar">
                                <span class="input-icon-box" aria-hidden="true">
                                    <i class="fa-solid fa-envelope"></i>
                                </span>
                                <input
                                    type="email"
                                    id="inputResetEmail"
                                    class="field-input"
                                    placeholder="Correo registrado"
                                    autocomplete="email"
                                    required
                                >
                            </div>
                            <button type="button" id="btnSendResetCode" class="btn-send-code">
                                Enviar
                            </button>
                        </div>
                    </div>

                    <div id="resetInfo" class="status-alert alert-info is-hidden" role="status" aria-live="polite"></div>

                    <div id="resetStep2Block" class="is-hidden">
                        <div class="field-group">
                            <label for="inputResetCode" class="sr-only">Código recibido</label>
                            <div class="input-bar">
                                <input
                                    type="text"
                                    id="inputResetCode"
                                    class="field-input code-otp-input code-otp-sm"
                                    inputmode="numeric"
                                    maxlength="6"
                                    placeholder="Código de 6 dígitos"
                                    autocomplete="one-time-code"
                                    required
                                >
                            </div>
                        </div>

                        <div class="field-group">
                            <label for="inputResetNewPass" class="sr-only">Nueva contraseña</label>
                            <div class="input-bar">
                                <span class="input-icon-box" aria-hidden="true">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input
                                    type="text"
                                    id="inputResetNewPass"
                                    class="field-input is-pass-masked"
                                    data-masked-pass="true"
                                    placeholder="Nueva contraseña (mín. 10)"
                                    autocomplete="off"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    data-lpignore="true"
                                    data-1p-ignore="true"
                                    required
                                >
                                <button
                                    type="button"
                                    id="btnToggleResetNew"
                                    class="password-toggle-btn"
                                    aria-pressed="false"
                                    aria-label="Mostrar u ocultar nueva contraseña"
                                >
                                    <i class="fa-regular fa-eye" id="iconToggleResetNew" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="password-rules-box" aria-live="polite">
                            <ul class="rules-list">
                                <li id="ruleMin" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Mínimo 10 caracteres</li>
                                <li id="ruleUpper" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Una mayúscula (A-Z)</li>
                                <li id="ruleLower" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Una minúscula (a-z)</li>
                                <li id="ruleNum" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Un número (0-9)</li>
                                <li id="ruleSym" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Un símbolo (!@#$%...)</li>
                            </ul>
                        </div>

                        <div class="field-group">
                            <label for="inputResetConfirmPass" class="sr-only">Confirmar contraseña</label>
                            <div class="input-bar">
                                <span class="input-icon-box" aria-hidden="true">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </span>
                                <input
                                    type="text"
                                    id="inputResetConfirmPass"
                                    class="field-input is-pass-masked"
                                    data-masked-pass="true"
                                    placeholder="Confirmar contraseña"
                                    autocomplete="off"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    data-lpignore="true"
                                    data-1p-ignore="true"
                                    required
                                >
                                <button
                                    type="button"
                                    id="btnToggleResetConfirm"
                                    class="password-toggle-btn"
                                    aria-pressed="false"
                                    aria-label="Mostrar u ocultar confirmación"
                                >
                                    <i class="fa-regular fa-eye" id="iconToggleResetConfirm" aria-hidden="true"></i>
                                </button>
                            </div>
                            <span id="resetMatchBadge" class="match-badge is-hidden"></span>
                            <div id="resetMatchMsg" class="match-msg is-hidden" aria-live="polite"></div>
                        </div>
                    </div>

                    <div id="resetError" class="status-alert alert-error is-hidden" role="alert" aria-live="polite"></div>
                    <div id="resetSuccess" class="status-alert alert-success is-hidden" role="status" aria-live="polite"></div>

                    <button type="submit" id="btnResetSubmit" class="btn-login-ges is-hidden">
                        GUARDAR CONTRASEÑA
                    </button>

                    <div class="options-row options-row-center">
                        <button type="button" id="btnBackToLogin" class="option-link">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión
                        </button>
                    </div>
                </form>
            </div>

            <!-- 4. VISTA DE CAMBIO DE CONTRASEÑA TEMPORAL (PRIMER ACCESO DE NUEVA USUARIA) -->
            <div id="loginFirstPassView" class="auth-view is-hidden">
                <h2 class="view-title">Contraseña personal</h2>
                <p class="view-subtitle">
                    Ingresaste con una contraseña temporal. Cambia tu contraseña ahora o continúa con la actual.
                </p>

                <form id="formLoginFirstPass" action="javascript:void(0)" autocomplete="off" novalidate>
                    <div class="field-group">
                        <label for="inputFirstNewPass" class="sr-only">Nueva contraseña</label>
                        <div class="input-bar">
                            <span class="input-icon-box" aria-hidden="true">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input
                                type="text"
                                id="inputFirstNewPass"
                                class="field-input is-pass-masked"
                                data-masked-pass="true"
                                placeholder="Nueva contraseña (mín. 10)"
                                autocomplete="off"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                data-lpignore="true"
                                data-1p-ignore="true"
                                required
                            >
                            <button
                                type="button"
                                id="btnToggleFirstNew"
                                class="password-toggle-btn"
                                aria-pressed="false"
                                aria-label="Mostrar u ocultar nueva contraseña"
                            >
                                <i class="fa-regular fa-eye" id="iconToggleFirstNew" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="password-rules-box" aria-live="polite">
                        <ul class="rules-list">
                            <li id="firstRuleMin" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Mínimo 10 caracteres</li>
                            <li id="firstRuleUpper" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Una mayúscula (A-Z)</li>
                            <li id="firstRuleLower" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Una minúscula (a-z)</li>
                            <li id="firstRuleNum" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Un número (0-9)</li>
                            <li id="firstRuleSym" class="rule-item"><i class="fa-solid fa-circle-xmark"></i> Un símbolo (!@#$%...)</li>
                        </ul>
                    </div>

                    <div class="field-group">
                        <label for="inputFirstConfirmPass" class="sr-only">Confirmar nueva contraseña</label>
                        <div class="input-bar">
                            <span class="input-icon-box" aria-hidden="true">
                                <i class="fa-solid fa-shield-halved"></i>
                            </span>
                            <input
                                type="text"
                                id="inputFirstConfirmPass"
                                class="field-input is-pass-masked"
                                data-masked-pass="true"
                                placeholder="Confirmar nueva contraseña"
                                autocomplete="off"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                data-lpignore="true"
                                data-1p-ignore="true"
                                required
                            >
                            <button
                                type="button"
                                id="btnToggleFirstConfirm"
                                class="password-toggle-btn"
                                aria-pressed="false"
                                aria-label="Mostrar u ocultar confirmación"
                            >
                                <i class="fa-regular fa-eye" id="iconToggleFirstConfirm" aria-hidden="true"></i>
                            </button>
                        </div>
                        <span id="firstMatchBadge" class="match-badge is-hidden"></span>
                        <div id="firstMatchMsg" class="match-msg is-hidden" aria-live="polite"></div>
                    </div>

                    <div id="firstPassError" class="status-alert alert-error is-hidden" role="alert" aria-live="polite"></div>
                    <div id="firstPassSuccess" class="status-alert alert-success is-hidden" role="status" aria-live="polite"></div>

                    <button type="submit" id="btnFirstPassSubmit" class="btn-login-ges">
                        GUARDAR CONTRASEÑA
                    </button>

                    <div class="options-row options-row-center">
                        <button type="button" id="btnKeepTempPass" class="option-link">
                            Mantener contraseña actual y continuar
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
