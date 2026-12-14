// assets/js/login.js - Controlador de autenticación dedicado para login.php (GESMujer)
(function (window, document) {
    'use strict';

    const cfg = window.__GESMUJER_LOGIN || {};
    const AUTH_URL = cfg.auth_url || 'api/admin_auth.php';
    const REDIRECT_URL = cfg.redirect_url || 'index.php#admin';

    const state = {
        csrfToken: cfg.csrf_token || '',
        loading: false,
        ultimoLoginCred: null,
    };

    const soportaTextSecurity = Boolean(
        window.CSS && typeof window.CSS.supports === 'function' && window.CSS.supports('-webkit-text-security', 'disc')
    );

    const $ = (id) => document.getElementById(id);

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[ch]));
    }

    function mostrarAlerta(el, mensaje, icono) {
        if (!el) return;
        if (!mensaje) {
            el.classList.add('is-hidden');
            el.innerHTML = '';
            return;
        }
        el.innerHTML = `<i class="fa-solid ${icono}" aria-hidden="true"></i><span>${escapeHtml(mensaje)}</span>`;
        el.classList.remove('is-hidden');
    }

    function ocultarAlertas(ids) {
        ids.forEach((id) => {
            const el = $(id);
            if (el) {
                el.classList.add('is-hidden');
                el.innerHTML = '';
            }
        });
    }

    function setButtonLoading(btn, isLoading, loadingText, defaultHtml) {
        if (!btn) return;
        if (isLoading) {
            if (!btn.dataset.defaultHtml) {
                btn.dataset.defaultHtml = defaultHtml || btn.innerHTML;
            }
            btn.disabled = true;
            btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>${escapeHtml(loadingText)}</span>`;
        } else {
            btn.disabled = false;
            if (btn.dataset.defaultHtml) {
                btn.innerHTML = btn.dataset.defaultHtml;
            }
        }
    }

    async function obtenerEstadoServidor() {
        const res = await fetch(`${AUTH_URL}?action=status`, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
        });
        const data = await res.json().catch(() => null);
        if (data && data.csrf_token) {
            state.csrfToken = data.csrf_token;
        }
        return data;
    }

    async function postAuth(action, payload, reintento = false) {
        if (!state.csrfToken) {
            await obtenerEstadoServidor();
        }
        const body = Object.assign({ action, csrf_token: state.csrfToken }, payload || {});
        const res = await fetch(AUTH_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': state.csrfToken || '',
            },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        });
        const data = await res.json().catch(() => ({
            status: 'error',
            mensaje: 'Respuesta inválida del servidor.',
        }));
        if (data && data.csrf_token) {
            state.csrfToken = data.csrf_token;
        }
        if (res.status === 403 && !reintento && data && data.csrf_token) {
            return postAuth(action, payload, true);
        }
        return { ok: res.ok, statusCode: res.status, data };
    }

    async function guardarCredencialesNavegador(usuario, password) {
        if (!window.PasswordCredential || !navigator.credentials || typeof navigator.credentials.store !== 'function') {
            return;
        }
        try {
            const cred = new window.PasswordCredential({
                id: usuario,
                name: usuario,
                password: password,
            });
            await navigator.credentials.store(cred);
        } catch (e) {}
    }

    function aplicarMascaraPassword(input, ocultar) {
        if (!input) return;
        if (input.dataset.maskedPass === 'true' && soportaTextSecurity) {
            input.type = 'text';
            input.classList.toggle('is-pass-masked', ocultar);
        } else {
            input.classList.remove('is-pass-masked');
            input.type = ocultar ? 'password' : 'text';
        }
    }

    function estaOcultoPassword(input) {
        if (!input) return true;
        if (input.dataset.maskedPass === 'true' && soportaTextSecurity) {
            return input.classList.contains('is-pass-masked');
        }
        return input.type === 'password';
    }

    function alternarPassword(inputId, iconId, btnEl) {
        const input = $(inputId);
        const icon = $(iconId);
        if (!input || !icon) return;
        const mostrar = estaOcultoPassword(input);
        aplicarMascaraPassword(input, !mostrar);
        icon.classList.toggle('fa-eye', !mostrar);
        icon.classList.toggle('fa-eye-slash', mostrar);
        if (btnEl) {
            btnEl.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
        }
    }

    function resetearPasswordOculto(inputId, iconId, btnId) {
        const input = $(inputId);
        const icon = $(iconId);
        const btn = $(btnId);
        if (input) aplicarMascaraPassword(input, true);
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
        if (btn) btn.setAttribute('aria-pressed', 'false');
    }

    function bloquearCopiarPegar(inputEl) {
        if (!inputEl) return;
        ['paste', 'copy', 'cut', 'drop', 'dragover'].forEach((evt) => {
            inputEl.addEventListener(evt, (e) => {
                e.preventDefault();
            });
        });
        inputEl.addEventListener('beforeinput', (e) => {
            if (e.inputType === 'insertFromPaste' || e.inputType === 'insertFromDrop') {
                e.preventDefault();
            }
        });
        inputEl.addEventListener('keydown', (e) => {
            const k = String(e.key || '').toLowerCase();
            if ((e.ctrlKey || e.metaKey) && (k === 'c' || k === 'v' || k === 'x')) {
                e.preventDefault();
                return;
            }
            if ((e.shiftKey || e.ctrlKey) && e.key === 'Insert') {
                e.preventDefault();
            }
        });
    }

    function cambiarVista(vistaId) {
        ['loginMainView', 'login2faView', 'loginResetView', 'loginFirstPassView'].forEach((id) => {
            const el = $(id);
            if (!el) return;
            el.classList.toggle('is-hidden', id !== vistaId);
        });
    }

    function abrirVistaLogin() {
        cambiarVista('loginMainView');
        ocultarAlertas(['loginError', 'loginSuccess']);
        resetearPasswordOculto('inputLoginPassword', 'iconToggleLoginPass', 'btnToggleLoginPass');
        const userInput = $('inputLoginUser');
        if (userInput) setTimeout(() => userInput.focus(), 60);
    }

    function abrirVista2fa(correoMask, mensaje) {
        cambiarVista('login2faView');
        ocultarAlertas(['login2faError', 'login2faSuccess']);
        const maskEl = $('login2faCorreoMask');
        const codeEl = $('input2faCode');
        const hpEl = $('input2faWebsite');
        if (maskEl) maskEl.textContent = correoMask || 'tu correo registrado';
        if (codeEl) codeEl.value = '';
        if (hpEl) hpEl.value = '';
        mostrarAlerta($('login2faInfo'), mensaje || '', 'fa-circle-info');
        if (codeEl) setTimeout(() => codeEl.focus(), 80);
    }

    function abrirVistaReset() {
        cambiarVista('loginResetView');
        ocultarAlertas(['resetInfo', 'resetError', 'resetSuccess']);

        const loginVal = ($('inputLoginUser')?.value || '').trim();
        const inEmail = $('inputResetEmail');
        const inCode = $('inputResetCode');
        const inNew = $('inputResetNewPass');
        const inConf = $('inputResetConfirmPass');
        const inHp = $('inputResetWebsite');

        if (inEmail) inEmail.value = loginVal.includes('@') ? loginVal : '';
        if (inCode) inCode.value = '';
        if (inNew) inNew.value = '';
        if (inConf) inConf.value = '';
        if (inHp) inHp.value = '';

        $('resetStep2Block')?.classList.add('is-hidden');
        $('btnResetSubmit')?.classList.add('is-hidden');
        resetearPasswordOculto('inputResetNewPass', 'iconToggleResetNew', 'btnToggleResetNew');
        resetearPasswordOculto('inputResetConfirmPass', 'iconToggleResetConfirm', 'btnToggleResetConfirm');

        validarReglasPassword('');
        validarCoincidenciaReset();

        if (inEmail) setTimeout(() => inEmail.focus(), 80);
    }

    function abrirVistaFirstPass(correoUsuario) {
        state.correoActual = correoUsuario || state.correoActual || '';
        cambiarVista('loginFirstPassView');
        ocultarAlertas(['firstPassError', 'firstPassSuccess']);
        const inNew = $('inputFirstNewPass');
        const inConf = $('inputFirstConfirmPass');
        if (inNew) inNew.value = '';
        if (inConf) inConf.value = '';
        resetearPasswordOculto('inputFirstNewPass', 'iconToggleFirstNew', 'btnToggleFirstNew');
        resetearPasswordOculto('inputFirstConfirmPass', 'iconToggleFirstConfirm', 'btnToggleFirstConfirm');
        validarReglasFirstPass('');
        validarCoincidenciaFirstPass();
        if (inNew) setTimeout(() => inNew.focus(), 80);
    }

    function completarAccesoYRedirigir(alertEl, notificacionEnviada) {
        try {
            sessionStorage.setItem('plataforma_admin_modal_abierto', 'true');
        } catch (e) {}

        const msg = notificacionEnviada
            ? 'Sesión iniciada correctamente. Enviamos una notificación a tu correo. Redirigiendo al panel...'
            : 'Sesión iniciada correctamente. Redirigiendo al panel administrativo...';

        mostrarAlerta(alertEl, msg, 'fa-circle-check');

        setTimeout(() => {
            window.location.href = REDIRECT_URL;
        }, 750);
    }

    async function manejarLogin(event) {
        event.preventDefault();
        if (state.loading) return;

        const userInput = $('inputLoginUser');
        const passInput = $('inputLoginPassword');
        const hpInput = $('inputLoginWebsite');
        const errEl = $('loginError');
        const okEl = $('loginSuccess');
        const submitBtn = $('btnLoginSubmit');

        const usuario = (userInput?.value || '').trim();
        const password = passInput?.value || '';
        const website = hpInput?.value || '';

        ocultarAlertas(['loginError', 'loginSuccess']);

        if (!usuario) {
            mostrarAlerta(errEl, 'Por favor ingresa tu correo electrónico o usuario.', 'fa-circle-exclamation');
            userInput?.focus();
            return;
        }
        if (!password) {
            mostrarAlerta(errEl, 'Por favor ingresa tu contraseña.', 'fa-circle-exclamation');
            passInput?.focus();
            return;
        }

        resetearPasswordOculto('inputLoginPassword', 'iconToggleLoginPass', 'btnToggleLoginPass');
        state.loading = true;
        setButtonLoading(submitBtn, true, 'Verificando acceso...');

        try {
            const { ok, data } = await postAuth('login', { usuario, password, website });

            if (ok && data && data.status === 'success') {
                if (data.debe_cambiar_password) {
                    state.ultimoLoginCred = { usuario: data.correo || usuario, password };
                    abrirVistaFirstPass(data.correo || usuario);
                    return;
                }
                state.ultimoLoginCred = null;
                await guardarCredencialesNavegador(usuario, password);
                completarAccesoYRedirigir(okEl, Boolean(data.notificacion_correo));
                return;
            }

            if (ok && data && data.status === 'requires_2fa') {
                state.ultimoLoginCred = { usuario, password };
                abrirVista2fa(data.correo_enmascarado || '', data.mensaje || '');
                return;
            }

            mostrarAlerta(
                errEl,
                (data && data.mensaje) || 'Correo, usuario o contraseña incorrectos.',
                'fa-circle-exclamation'
            );
            if (passInput) {
                passInput.value = '';
                passInput.focus();
            }
        } catch (err) {
            mostrarAlerta(
                errEl,
                'No se pudo contactar al servidor de autenticación. Verifica tu conexión e inténtalo nuevamente.',
                'fa-circle-exclamation'
            );
        } finally {
            state.loading = false;
            setButtonLoading(submitBtn, false);
        }
    }

    async function manejar2fa(event) {
        event.preventDefault();
        if (state.loading) return;

        const codeEl = $('input2faCode');
        const hpEl = $('input2faWebsite');
        const errEl = $('login2faError');
        const okEl = $('login2faSuccess');
        const btn = $('btn2faSubmit');

        const codigo = (codeEl?.value || '').replace(/\s+/g, '');
        const website = hpEl?.value || '';

        ocultarAlertas(['login2faError', 'login2faSuccess']);

        if (!/^[0-9]{6}$/.test(codigo)) {
            mostrarAlerta(errEl, 'Ingresa un código numérico válido de 6 dígitos.', 'fa-circle-exclamation');
            codeEl?.focus();
            return;
        }

        state.loading = true;
        setButtonLoading(btn, true, 'Validando código...');

        try {
            const { ok, data } = await postAuth('verify_2fa', { codigo_2fa: codigo, website });
            if (ok && data && data.status === 'success') {
                if (codeEl) codeEl.value = '';
                if (data.debe_cambiar_password) {
                    abrirVistaFirstPass(data.correo || '');
                    return;
                }
                if (state.ultimoLoginCred) {
                    await guardarCredencialesNavegador(state.ultimoLoginCred.usuario, state.ultimoLoginCred.password);
                    state.ultimoLoginCred = null;
                }
                completarAccesoYRedirigir(okEl, Boolean(data.notificacion_correo));
                return;
            }

            mostrarAlerta(errEl, (data && data.mensaje) || 'Código incorrecto o expirado.', 'fa-circle-exclamation');
            if (codeEl) {
                codeEl.value = '';
                codeEl.focus();
            }
        } catch (err) {
            mostrarAlerta(errEl, 'Error de conexión al validar el código.', 'fa-circle-exclamation');
        } finally {
            state.loading = false;
            setButtonLoading(btn, false);
        }
    }

    async function manejarReenviar2fa() {
        const btn = $('btnResend2fa');
        const infoEl = $('login2faInfo');
        const errEl = $('login2faError');
        const hpEl = $('input2faWebsite');

        ocultarAlertas(['login2faError']);
        if (btn) btn.disabled = true;

        try {
            const { ok, data } = await postAuth('resend_2fa', { website: hpEl?.value || '' });
            if (ok && data && data.status === 'requires_2fa') {
                mostrarAlerta(infoEl, data.mensaje || 'Enviamos un nuevo código a tu correo.', 'fa-circle-info');
            } else {
                mostrarAlerta(errEl, (data && data.mensaje) || 'No se pudo reenviar el código.', 'fa-circle-exclamation');
            }
        } catch (err) {
            mostrarAlerta(errEl, 'Error de conexión al reenviar el código.', 'fa-circle-exclamation');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function validarReglasPassword(pass) {
        const valor = String(pass || '');
        const reglas = [
            { id: 'ruleMin', ok: valor.length >= 10 },
            { id: 'ruleUpper', ok: /[A-Z]/.test(valor) },
            { id: 'ruleLower', ok: /[a-z]/.test(valor) },
            { id: 'ruleNum', ok: /[0-9]/.test(valor) },
            { id: 'ruleSym', ok: /[^A-Za-z0-9]/.test(valor) },
        ];

        reglas.forEach((r) => {
            const li = $(r.id);
            if (!li) return;
            li.classList.toggle('is-valid', r.ok);
            const icon = li.querySelector('i');
            if (icon) {
                icon.className = r.ok ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark';
            }
        });

        return reglas.every((r) => r.ok);
    }

    function validarCoincidenciaReset() {
        const p1 = $('inputResetNewPass')?.value || '';
        const p2 = $('inputResetConfirmPass')?.value || '';
        const badge = $('resetMatchBadge');
        const msg = $('resetMatchMsg');

        if (!p2) {
            badge?.classList.add('is-hidden');
            msg?.classList.add('is-hidden');
            return false;
        }

        const iguales = p1 === p2;
        if (badge) {
            badge.textContent = iguales ? 'Coinciden' : 'No coinciden';
            badge.className = `match-badge ${iguales ? 'is-ok' : 'is-bad'}`;
        }
        if (msg) {
            msg.textContent = iguales
                ? 'Las contraseñas coinciden correctamente.'
                : 'Las contraseñas aún no coinciden.';
            msg.className = `match-msg ${iguales ? 'is-ok' : 'is-bad'}`;
        }
        return iguales;
    }

    async function manejarEnviarCodigoReset() {
        const emailEl = $('inputResetEmail');
        const hpEl = $('inputResetWebsite');
        const btn = $('btnSendResetCode');
        const infoEl = $('resetInfo');
        const errEl = $('resetError');

        const correo = (emailEl?.value || '').trim();
        const website = hpEl?.value || '';

        ocultarAlertas(['resetInfo', 'resetError', 'resetSuccess']);

        if (!correo) {
            mostrarAlerta(errEl, 'Ingresa tu correo electrónico administrativo.', 'fa-circle-exclamation');
            emailEl?.focus();
            return;
        }

        setButtonLoading(btn, true, 'Enviando...');
        try {
            const { ok, data } = await postAuth('request_password_reset', { correo, website });
            if (!ok || !data || data.status !== 'success') {
                mostrarAlerta(errEl, (data && data.mensaje) || 'No se pudo enviar el código de verificación.', 'fa-circle-exclamation');
                return;
            }
            mostrarAlerta(
                infoEl,
                data.mensaje || 'Si el correo está registrado, enviamos un código válido por 5 minutos.',
                'fa-circle-info'
            );
            $('resetStep2Block')?.classList.remove('is-hidden');
            $('btnResetSubmit')?.classList.remove('is-hidden');
            setTimeout(() => $('inputResetCode')?.focus(), 80);
        } catch (err) {
            mostrarAlerta(errEl, 'Error de conexión con el servidor.', 'fa-circle-exclamation');
        } finally {
            setButtonLoading(btn, false);
        }
    }

    async function manejarResetPassword(event) {
        event.preventDefault();
        if (state.loading) return;

        const emailEl = $('inputResetEmail');
        const codeEl = $('inputResetCode');
        const newEl = $('inputResetNewPass');
        const confEl = $('inputResetConfirmPass');
        const hpEl = $('inputResetWebsite');
        const errEl = $('resetError');
        const okEl = $('resetSuccess');
        const btn = $('btnResetSubmit');

        const correo = (emailEl?.value || '').trim();
        const codigo = (codeEl?.value || '').replace(/\s+/g, '');
        const nueva = newEl?.value || '';
        const confirmar = confEl?.value || '';
        const website = hpEl?.value || '';

        ocultarAlertas(['resetError', 'resetSuccess']);

        if (!correo || !codigo) {
            mostrarAlerta(errEl, 'Ingresa tu correo y el código de verificación enviado.', 'fa-circle-exclamation');
            return;
        }
        if (!validarReglasPassword(nueva)) {
            mostrarAlerta(errEl, 'La nueva contraseña debe cumplir todos los requisitos de seguridad.', 'fa-circle-exclamation');
            newEl?.focus();
            return;
        }
        if (nueva !== confirmar) {
            mostrarAlerta(errEl, 'Las contraseñas ingresadas no coinciden.', 'fa-circle-exclamation');
            confEl?.focus();
            return;
        }

        state.loading = true;
        setButtonLoading(btn, true, 'Guardando...');

        try {
            const { ok, data } = await postAuth('reset_password', {
                correo,
                codigo_correo: codigo,
                nueva_password: nueva,
                confirmar_password: confirmar,
                website,
            });

            if (!ok || !data || data.status !== 'success') {
                mostrarAlerta(errEl, (data && data.mensaje) || 'No se pudo restablecer la contraseña.', 'fa-circle-exclamation');
                return;
            }

            await guardarCredencialesNavegador(correo, nueva);

            if (codeEl) codeEl.value = '';
            if (newEl) newEl.value = '';
            if (confEl) confEl.value = '';
            resetearPasswordOculto('inputResetNewPass', 'iconToggleResetNew', 'btnToggleResetNew');
            resetearPasswordOculto('inputResetConfirmPass', 'iconToggleResetConfirm', 'btnToggleResetConfirm');

            mostrarAlerta(
                okEl,
                data.mensaje || 'Contraseña actualizada correctamente. Volviendo al inicio de sesión...',
                'fa-circle-check'
            );

            setTimeout(() => {
                abrirVistaLogin();
                const loginUser = $('inputLoginUser');
                if (loginUser) loginUser.value = correo;
                $('inputLoginPassword')?.focus();
            }, 1350);
        } catch (err) {
            mostrarAlerta(errEl, 'Error de conexión con el servidor.', 'fa-circle-exclamation');
        } finally {
            state.loading = false;
            setButtonLoading(btn, false);
        }
    }

    function validarReglasFirstPass(pass) {
        const valor = String(pass || '');
        const reglas = [
            { id: 'firstRuleMin', ok: valor.length >= 10 },
            { id: 'firstRuleUpper', ok: /[A-Z]/.test(valor) },
            { id: 'firstRuleLower', ok: /[a-z]/.test(valor) },
            { id: 'firstRuleNum', ok: /[0-9]/.test(valor) },
            { id: 'firstRuleSym', ok: /[^A-Za-z0-9]/.test(valor) },
        ];
        reglas.forEach((r) => {
            const li = $(r.id);
            if (!li) return;
            li.classList.toggle('is-valid', r.ok);
            const icon = li.querySelector('i');
            if (icon) {
                icon.className = r.ok ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark';
            }
        });
        return reglas.every((r) => r.ok);
    }

    function validarCoincidenciaFirstPass() {
        const p1 = $('inputFirstNewPass')?.value || '';
        const p2 = $('inputFirstConfirmPass')?.value || '';
        const badge = $('firstMatchBadge');
        const msg = $('firstMatchMsg');

        if (!p2) {
            badge?.classList.add('is-hidden');
            msg?.classList.add('is-hidden');
            return false;
        }
        const iguales = p1 === p2;
        if (badge) {
            badge.textContent = iguales ? 'Coinciden' : 'No coinciden';
            badge.className = `match-badge ${iguales ? 'is-ok' : 'is-bad'}`;
        }
        if (msg) {
            msg.textContent = iguales
                ? 'Las contraseñas coinciden correctamente.'
                : 'Las contraseñas aún no coinciden.';
            msg.className = `match-msg ${iguales ? 'is-ok' : 'is-bad'}`;
        }
        return iguales;
    }

    async function manejarGuardarFirstPass(event) {
        event.preventDefault();
        if (state.loading) return;

        const newEl = $('inputFirstNewPass');
        const confEl = $('inputFirstConfirmPass');
        const errEl = $('firstPassError');
        const okEl = $('firstPassSuccess');
        const btn = $('btnFirstPassSubmit');

        const nueva = newEl?.value || '';
        const confirmar = confEl?.value || '';

        ocultarAlertas(['firstPassError', 'firstPassSuccess']);
        if (!validarReglasFirstPass(nueva)) {
            mostrarAlerta(errEl, 'La nueva contraseña debe cumplir todos los requisitos de seguridad.', 'fa-circle-exclamation');
            newEl?.focus();
            return;
        }
        if (nueva !== confirmar) {
            mostrarAlerta(errEl, 'Las contraseñas ingresadas no coinciden.', 'fa-circle-exclamation');
            confEl?.focus();
            return;
        }

        state.loading = true;
        setButtonLoading(btn, true, 'Guardando...');
        try {
            const { ok, data } = await postAuth('complete_first_password', {
                nueva_password: nueva,
                confirmar_password: confirmar,
            });
            if (!ok || !data || data.status !== 'success') {
                mostrarAlerta(errEl, (data && data.mensaje) || 'No se pudo guardar la nueva contraseña.', 'fa-circle-exclamation');
                return;
            }
            if (state.correoActual) {
                await guardarCredencialesNavegador(state.correoActual, nueva);
            }
            state.ultimoLoginCred = null;
            if (newEl) newEl.value = '';
            if (confEl) confEl.value = '';
            resetearPasswordOculto('inputFirstNewPass', 'iconToggleFirstNew', 'btnToggleFirstNew');
            resetearPasswordOculto('inputFirstConfirmPass', 'iconToggleFirstConfirm', 'btnToggleFirstConfirm');
            completarAccesoYRedirigir(okEl, false);
        } catch (err) {
            mostrarAlerta(errEl, 'Error de conexión con el servidor.', 'fa-circle-exclamation');
        } finally {
            state.loading = false;
            setButtonLoading(btn, false);
        }
    }

    async function manejarMantenerTempPass() {
        if (state.loading) return;
        const errEl = $('firstPassError');
        const okEl = $('firstPassSuccess');
        const btn = $('btnKeepTempPass');
        ocultarAlertas(['firstPassError', 'firstPassSuccess']);
        state.loading = true;
        if (btn) btn.disabled = true;
        try {
            const { ok, data } = await postAuth('complete_first_password', { mantener_actual: true });
            if (!ok || !data || data.status !== 'success') {
                mostrarAlerta(errEl, (data && data.mensaje) || 'No se pudo continuar.', 'fa-circle-exclamation');
                return;
            }
            if (state.ultimoLoginCred) {
                await guardarCredencialesNavegador(state.ultimoLoginCred.usuario, state.ultimoLoginCred.password);
                state.ultimoLoginCred = null;
            }
            completarAccesoYRedirigir(okEl, false);
        } catch (err) {
            mostrarAlerta(errEl, 'Error de conexión con el servidor.', 'fa-circle-exclamation');
        } finally {
            state.loading = false;
            if (btn) btn.disabled = false;
        }
    }

    function limitarSoloDigitos(inputEl) {
        if (!inputEl) return;
        inputEl.addEventListener('input', () => {
            const limpio = inputEl.value.replace(/\D+/g, '').slice(0, 6);
            if (inputEl.value !== limpio) inputEl.value = limpio;
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        $('formLoginMain')?.addEventListener('submit', manejarLogin);
        $('formLogin2fa')?.addEventListener('submit', manejar2fa);
        $('formLoginReset')?.addEventListener('submit', manejarResetPassword);
        $('formLoginFirstPass')?.addEventListener('submit', manejarGuardarFirstPass);

        $('btnToggleLoginPass')?.addEventListener('click', function () {
            alternarPassword('inputLoginPassword', 'iconToggleLoginPass', this);
        });
        $('btnToggleResetNew')?.addEventListener('click', function () {
            alternarPassword('inputResetNewPass', 'iconToggleResetNew', this);
        });
        $('btnToggleResetConfirm')?.addEventListener('click', function () {
            alternarPassword('inputResetConfirmPass', 'iconToggleResetConfirm', this);
        });
        $('btnToggleFirstNew')?.addEventListener('click', function () {
            alternarPassword('inputFirstNewPass', 'iconToggleFirstNew', this);
        });
        $('btnToggleFirstConfirm')?.addEventListener('click', function () {
            alternarPassword('inputFirstConfirmPass', 'iconToggleFirstConfirm', this);
        });

        $('btnGoReset')?.addEventListener('click', abrirVistaReset);
        $('btnBackToLogin')?.addEventListener('click', abrirVistaLogin);
        $('btnCancel2fa')?.addEventListener('click', abrirVistaLogin);
        $('btnResend2fa')?.addEventListener('click', manejarReenviar2fa);
        $('btnSendResetCode')?.addEventListener('click', manejarEnviarCodigoReset);
        $('btnKeepTempPass')?.addEventListener('click', manejarMantenerTempPass);

        $('inputResetNewPass')?.addEventListener('input', function () {
            validarReglasPassword(this.value);
            validarCoincidenciaReset();
        });
        $('inputResetConfirmPass')?.addEventListener('input', validarCoincidenciaReset);
        $('inputFirstNewPass')?.addEventListener('input', function () {
            validarReglasFirstPass(this.value);
            validarCoincidenciaFirstPass();
        });
        $('inputFirstConfirmPass')?.addEventListener('input', validarCoincidenciaFirstPass);

        limitarSoloDigitos($('input2faCode'));
        limitarSoloDigitos($('inputResetCode'));

        ['inputResetNewPass', 'inputResetConfirmPass', 'inputFirstNewPass', 'inputFirstConfirmPass'].forEach((id) => {
            const el = $(id);
            if (!el) return;
            aplicarMascaraPassword(el, true);
            bloquearCopiarPegar(el);
        });

        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                obtenerEstadoServidor().catch(() => {});
            }
        });
    });
})(window, document);
