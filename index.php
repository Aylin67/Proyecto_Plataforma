<?php
require_once __DIR__ . '/api/security.php';
aplicarCabecerasSeguridadHtml();
iniciarSesionSegura();
bloquearSiEsBot(null, 'index.php', false, true);
marcarInicioFormularioAuth();

$sesionValida = false;
$fotoPerfilInicial = '';
$loginLogoInicial = '';
$esAdminPrincipalInicial = false;
$rolInicial = '';
$datosPlataformaInicial = [];
$datosInstitucionalesInicial = null;
$pdoIndex = null;
try {
    require_once __DIR__ . '/api/conexion.php';
    if (isset($pdo) && $pdo instanceof PDO) {
        $pdoIndex = $pdo;
    }
} catch (Throwable $e) {
    $pdoIndex = null;
}

if ($pdoIndex !== null) {
    try {
        $datosPlataformaInicial = obtenerDatosPlataformaServidor($pdoIndex);
    } catch (Throwable $e) {
        $datosPlataformaInicial = [];
    }
    try {
        $clavesInst = ['atendidas', 'psicologia', 'juicios', 'feminicidios', 'talleres', 'proyectos'];
        $stmtDimInst = $pdoIndex->query("SELECT id, clave FROM dimensiones WHERE clave IN ('atendidas','psicologia','juicios','feminicidios','talleres','proyectos')");
        $idToClaveInst = [];
        while ($rDim = $stmtDimInst->fetch(PDO::FETCH_ASSOC)) {
            $idToClaveInst[(int)$rDim['id']] = $rDim['clave'];
        }
        $instInit = [];
        foreach ($clavesInst as $cInst) {
            $instInit[$cInst] = ['registros' => []];
        }
        if (!empty($idToClaveInst)) {
            $idsInstSql = implode(',', array_map('intval', array_keys($idToClaveInst)));
            $stmtRegInst = $pdoIndex->query("SELECT dimension_id, anio, mes, subcategoria, valor FROM indicadores_mensuales WHERE dimension_id IN ({$idsInstSql}) ORDER BY anio ASC, mes ASC");
            while ($rReg = $stmtRegInst->fetch(PDO::FETCH_ASSOC)) {
                $cl = $idToClaveInst[(int)$rReg['dimension_id']] ?? null;
                if ($cl === null) continue;
                $aStr = (string)(int)$rReg['anio'];
                $mStr = (string)(int)$rReg['mes'];
                if (!isset($instInit[$cl]['registros'][$aStr])) $instInit[$cl]['registros'][$aStr] = [];
                if (!isset($instInit[$cl]['registros'][$aStr][$mStr])) $instInit[$cl]['registros'][$aStr][$mStr] = [];
                $instInit[$cl]['registros'][$aStr][$mStr][$rReg['subcategoria']] = (int)$rReg['valor'];
            }
        }
        $datosInstitucionalesInicial = $instInit;
    } catch (Throwable $e) {
        $datosInstitucionalesInicial = null;
    }
    if (!empty($_SESSION['admin_autenticado']) && $_SESSION['admin_autenticado'] === true) {
        $sesionValida = validarSesionYDispositivoActivo($pdoIndex);
        if ($sesionValida && !empty($_SESSION['admin_id'])) {
            $aidInicial = (int)$_SESSION['admin_id'];
            $fotoPerfilInicial = obtenerFotoPerfilAdmin($pdoIndex, $aidInicial) ?? '';
            $loginLogoInicial = obtenerLogoLoginAdmin($pdoIndex, $aidInicial) ?? '';
            $esAdminPrincipalInicial = esAdminPrincipal($pdoIndex, $aidInicial);
            $rolInicial = $esAdminPrincipalInicial ? 'admin' : (string)($_SESSION['admin_rol'] ?? 'usuario');
        }
    }
}

$adminSesionInicial = [
    'autenticado'        => $sesionValida,
    'usuario'            => $sesionValida ? (string)($_SESSION['admin_usuario'] ?? '') : '',
    'correo'             => $sesionValida ? (string)($_SESSION['admin_correo'] ?? '') : '',
    'nombre'             => $sesionValida ? (string)($_SESSION['admin_nombre'] ?? '') : '',
    'rol'                => $rolInicial,
    'es_admin_principal' => $esAdminPrincipalInicial,
    'foto_perfil'        => $fotoPerfilInicial,
    'login_logo'         => $loginLogoInicial,
    'csrf_token'         => obtenerCsrfToken(),
];
$verTarjetas = @filemtime(__DIR__ . '/assets/js/tarjetas.js') ?: '1';
$verAdminDatos = @filemtime(__DIR__ . '/assets/js/admin_datos.js') ?: '1';
$verInstitucionales = @filemtime(__DIR__ . '/assets/js/institucionales.js') ?: '1';
$verEstilos = @filemtime(__DIR__ . '/assets/css/estilos.css') ?: '20261202_ui_v4';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GESMujer | Plataforma Web de Transparencia e Indicadores Públicos para GESMujer</title>
    <script>
        window.__ADMIN_SESION_INICIAL = <?= json_encode($adminSesionInicial, JSON_UNESCAPED_UNICODE) ?>;
        window.__GESMUJER_DATOS_SERVIDOR = <?= json_encode($datosPlataformaInicial, JSON_UNESCAPED_UNICODE) ?>;
        window.__GESMUJER_INSTITUCIONALES_INICIAL = <?= json_encode($datosInstitucionalesInicial, JSON_UNESCAPED_UNICODE) ?>;
        window.__GESMUJER_DB = (function() {
            var cache = (window.__GESMUJER_DATOS_SERVIDOR && typeof window.__GESMUJER_DATOS_SERVIDOR === 'object')
                ? Object.assign({}, window.__GESMUJER_DATOS_SERVIDOR)
                : {};
            var prevCache = {};
            return {
                get: function(clave) {
                    var val = cache[clave];
                    if (!val || val === '{"__reset":true}') return null;
                    return val;
                },
                set: function(clave, jsonStr) {
                    if (typeof jsonStr === 'string') cache[clave] = jsonStr;
                },
                remove: function(clave) {
                    cache[clave] = '{"__reset":true}';
                },
                getPrev: function(clave) {
                    return prevCache[clave] || null;
                },
                setPrev: function(clave, jsonStr) {
                    if (typeof jsonStr === 'string' && jsonStr) {
                        prevCache[clave] = jsonStr;
                    } else {
                        delete prevCache[clave];
                    }
                },
                removePrev: function(clave) {
                    delete prevCache[clave];
                }
            };
        })();
        (function() {
            try {
                var guardada = sessionStorage.getItem('plataforma_vista_activa');
                var adminModalAbierto = sessionStorage.getItem('plataforma_admin_modal_abierto') === 'true';
                var hash = window.location.hash;
                var adminActivo = window.__ADMIN_SESION_INICIAL && window.__ADMIN_SESION_INICIAL.autenticado && (adminModalAbierto || hash === '#admin');
                if (!window.__ADMIN_SESION_INICIAL || !window.__ADMIN_SESION_INICIAL.autenticado) {
                    sessionStorage.removeItem('plataforma_admin_modal_abierto');
                }
                if (adminActivo || guardada || (hash && (hash === '#nacional' || hash === '#estatal' || hash.indexOf('#tema-') === 0))) {
                    document.documentElement.classList.add('recarga-modal-activa');
                }
            } catch(e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Montserrat:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script defer src="assets/js/institucionales.js?v=<?= $verInstitucionales ?>"></script>
    <script defer src="assets/js/tarjetas.js?v=<?= $verTarjetas ?>"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="assets/js/mexico_estados.js"></script>
    <script defer src="assets/js/admin_datos.js?v=<?= $verAdminDatos ?>"></script>
    <link rel="stylesheet" href="assets/css/estilos.css?v=<?= $verEstilos ?>">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-ges sticky-top">
    <div class="container">
        <div class="navbar-brand-container d-flex align-items-center justify-content-between w-100">
            <div class="logo-ges-wrapper-izq">
                <img src="assets/img/lo.png" alt="GESMujer emblema" class="navbar-logo-emblema" title="GESMujer">
            </div>
            <div class="brand-text-block text-center">
                <span class="brand-titulo-superior">TRANSPARENCIA E INDICADORES PÚBLICOS</span>
            </div>
            <div class="logo-ges-wrapper-der">
                <img src="assets/img/Logo.png" alt="GESMujer Rosario Castellanos" class="navbar-logo-texto">
            </div>
        </div>
    </div>
</nav>
    <header class="header-atlas text-center">
         <div class="emblema-ges mx-auto mb-3" title="GESMujer">
            <div class="emblema-interior">
                <i class="fa-solid fa-chart-line emblema-icono"></i>
                <span class="emblema-siglas">GES</span> 
                <span class="emblema-sub">MUJER</span>
            </div>
        </div>
        <div class="container">
<h1 class="titulo-atlas-naranja">¿Quiénes Somos?</h1>
<p class="descripcion-GES-oaxaca mx-auto ">El <strong>
    Grupo de Estudios sobre la Mujer "Rosario Castellanos" A.C.</strong>
    Es una organización feminista fundada en 1977 en Oaxaca de Juárez. 
    Durante más de 45 años hemos acompañado a niñas,
    jóvenes y mujeres en la defensa de sus derechos humanos,
    ofreciendo atención psicológica,asesoría jurídica
    y acompañamiento comunitario en el estado.
    Trabajamos por una sociedad libre de violencia,
    con igualdad sustantiva y con las mujeres en el centro de la toma de decisiones.</p>

            <div class="d-flex flex-wrap justify-content-center align-items-center gap-3 mt-4 mb-2">
                <button class="btn btn-territorial btn-nacional" id="btnNacional" onclick="cambiarAmbito('NACIONAL', this)">
                    <i class="fa-solid fa-earth-americas me-1"></i> NACIONAL
                </button>
                <button class="btn btn-territorial btn-estatal " id="btnEstatal" onclick="cambiarAmbito('ESTATAL', this)">
                    <i class="fa-solid fa-location-dot me-1"></i> ESTATAL
                </button>
            </div>
        </div>
    </header>
    <div class="cenefa-oaxaca"></div>
    <main class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold" style="color: var(--ges-naranja-alerta); font-size: 1.50rem;">
            SELECCIONA UNA DIMENSIÓN PARA EXPLORAR SUS INDICADORES EN GRÁFICAS 

            </h2>
            <p class="text-muted small mx-auto" style="max-width: 1100px; text-align: justify;">
            Esta sección reúne información estadística sobre salud, 
            educación, vivienda, ingresos en Oaxaca,así como datos sobre
            las atenciones psicológicas y jurídicas,talleres,femicidios, proyectos 
            y otras acciones realizadas por GESMujer Rosario Castellanos. Mediante gráficas facilita la
            consulta y comprensión de información relevante sobre las 
            condiciones de vida de la población y las actividades
            de la organización, contribuyendo a la difusión de información de interés público.
          </p>
        </div>

<div class="row g-3 justify-content-center mb-5" id="contenedorTarjetas">

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-cisges">
        <div class="tema-card" onclick="mostrarTema('atendidas', this)">
            <div class="tema-icon-wrapper tema-atendidas">
                <i class="fa-solid fa-people-group"></i>
            </div>
            <span class="tema-nombre">Atendidas</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-cisges">
        <div class="tema-card" onclick="mostrarTema('psicologia', this)">
            <div class="tema-icon-wrapper tema-psicologia">
                <i class="fa-solid fa-hand-holding-heart"></i>
            </div>
            <span class="tema-nombre">Psicología </span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-cisges">
        <div class="tema-card" onclick="mostrarTema('juicios', this)">
            <div class="tema-icon-wrapper tema-legal">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
            <span class="tema-nombre">Juicios  Legal </span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-cisges">
        <div class="tema-card" onclick="mostrarTema('feminicidios', this)">
            <div class="tema-icon-wrapper tema-feminicidios">
                <i class="fa-solid fa-ribbon"></i>
            </div>
            <span class="tema-nombre">Feminicidios</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-cisges">
        <div class="tema-card" onclick="mostrarTema('talleres', this)">
            <div class="tema-icon-wrapper tema-talleres">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
            <span class="tema-nombre">Talleres</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-cisges">
        <div class="tema-card" onclick="mostrarTema('proyectos', this)">
            <div class="tema-icon-wrapper tema-proyectos">
                <i class="fa-solid fa-diagram-project"></i>
            </div>
            <span class="tema-nombre">Proyectos</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card " onclick="mostrarTema('salud', this)">
            <div class="tema-icon-wrapper tema-salud">
                <i class="fa-solid fa-heart-pulse"></i>
            </div>
            <span class="tema-nombre">Salud</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card" onclick="mostrarTema('educacion', this)">
            <div class="tema-icon-wrapper tema-educacion">
                <i class="fa-solid fa-book-open"></i>
            </div>
            <span class="tema-nombre">Educación</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card" onclick="mostrarTema('vivienda', this)">
            <div class="tema-icon-wrapper tema-vivienda">
                <i class="fa-solid fa-house-chimney"></i>
            </div>
            <span class="tema-nombre">Vivienda</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card" onclick="mostrarTema('ingreso', this)">
            <div class="tema-icon-wrapper tema-ingreso">
                <i class="fa-solid fa-sack-dollar"></i>
            </div>
            <span class="tema-nombre">Ingreso</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card" onclick="mostrarTema('lenguas', this)">
            <div class="tema-icon-wrapper tema-lenguas">
                <i class="fa-solid fa-language"></i>
            </div>
            <span class="tema-nombre">Lenguas</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card" onclick="mostrarTema('violencia', this)">
            <div class="tema-icon-wrapper tema-violencia">
                <i class="fa-solid fa-shield-heart"></i>
            </div>
            <span class="tema-nombre">Violencia</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card" onclick="mostrarTema('ciberacoso', this)">
            <div class="tema-icon-wrapper tema-ciberacoso">
                <i class="fa-solid fa-laptop-code"></i>
            </div>
            <span class="tema-nombre">Ciberacoso</span>
        </div>
    </div>

    <div class="col-6 col-sm-4 col-md-3 col-lg-2 item-fuente-inegi">
        <div class="tema-card" onclick="mostrarTema('sustentable', this)">
            <div class="tema-icon-wrapper tema-sustentable">
                <i class="fa-solid fa-globe"></i>
            </div>
            <span class="tema-nombre">Desarrollo Sustentable</span>
        </div>
    </div>

    </div>

    </main>
    <div class="cenefa-oaxaca mb-0"></div>

    <footer class="footer-ges mt-0">
        <div class="container">
            <div class="row g-4 text-start justify-content-between mb-4">
                
                <!-- COLUMNA 1: LOGO E IDENTIDAD INSTITUCIONAL -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="mb-3">
                        <img src="assets/img/logo_blanco.png" alt="GESMujer Rosario Castellanos" style="height: 52px; max-width: 100%; object-fit: contain;" class="img-fluid">
                    </div>
                    <p class="mb-2 fst-italic" style="color: #fce4ec; font-size: 0.85rem; line-height: 1.5;">
                        "Por la vida y la libertad de las mujeres de Oaxaca y México."
                    </p>
                    <p class="small text-white-50 mb-0" style="font-size: 0.8rem; line-height: 1.5;">
                        Asociación civil feminista autónoma dedicada a la defensa y ejercicio pleno de los derechos humanos de las mujeres y niñas oaxaqueñas.
                    </p>
                </div>

                <!-- COLUMNA 2: SOMOS DONATARIAS AUTORIZADAS -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="footer-col-titulo">
                        Somos Donatarias autorizadas
                    </div>
                    <p class="small mb-2" style="color: #ebdbe8; font-size: 0.82rem; line-height: 1.55; text-align: justify;">
                        Contamos con personalidad jurídica propia y autorizada por la Secretaría de Hacienda para recibir donativos libres de impuestos.
                    </p>
                    <p class="small mb-0" style="color: #ebdbe8; font-size: 0.82rem; line-height: 1.55; text-align: justify;">
                        Nuestras acciones y atenciones se sostienen de donativos y ejecución de proyectos sociales, para que las mujeres y las niñas logren su empoderamiento y su agencia.
                    </p>
                </div>

                <!-- COLUMNA 3: DATOS DE CONTACTO Y REDES -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="footer-col-titulo">Datos de contacto</div>
                    <p class="small mb-2 text-white-50" style="font-size: 0.8rem; line-height: 1.45;">
                        <i class="fa-solid fa-location-dot me-1" style="color: var(--ges-naranja);"></i> Tercera privada de Guadalupe Victoria número 107, colonia Libertad, código postal 68090, Oaxaca, México.
                    </p>
                    <p class="small mb-1 text-white-50" style="font-size: 0.8rem;">
                        <i class="fa-solid fa-clock me-1" style="color: var(--ges-turquesa);"></i> Horario: Lun-viernes de 09:00 am a 03:00 pm.
                    </p>
                    <p class="small mb-1" style="font-size: 0.8rem;">
                        <i class="fa-solid fa-envelope me-1" style="color: var(--ges-rosa);"></i> <a href="mailto:contacto@gesmujer.org">contacto@gesmujer.org</a>
                    </p>
                    <p class="small mb-1" style="font-size: 0.8rem;">
                        <i class="fa-solid fa-phone me-1" style="color: var(--ges-cian);"></i> Tel. oficina: <a href="tel:+529515166810">(+52) 951 516 6810</a>
                    </p>
                    <p class="small mb-3" style="font-size: 0.8rem;">
                        <i class="fa-brands fa-whatsapp me-1 text-success fw-bold"></i> WhatsApp: <a href="https://wa.me/529512722665" target="_blank" rel="noopener noreferrer">(+52) (951) 272 26 65</a>
                    </p>

                    <div class="fw-bold text-white small mb-2" style="font-size: 0.82rem;">Síguenos y comparte</div>
                    <div class="footer-social-row">
                        <a href="https://x.com/GES_Mujer" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-x" title="X (Twitter)">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" style="vertical-align: middle;"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 24.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <a href="https://www.facebook.com/gesmujer.rosario.castellanos.ac" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-facebook" title="Facebook">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                        <a href="https://www.instagram.com/ges_mujer/?hl=es" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-instagram" title="Instagram">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                        <a href="https://www.youtube.com/c/gesmujerrosariocastellanos" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-youtube" title="YouTube">
                            <i class="fa-brands fa-youtube"></i>
                        </a>
                        <a href="https://www.tiktok.com/@gesmujer" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-tiktok" title="TikTok">
                            <i class="fa-brands fa-tiktok"></i>
                        </a>
                        <a href="https://soundcloud.com/gesmujerac" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-podcast" title="Podcast / Soundcloud">
                            <i class="fa-brands fa-soundcloud"></i>
                        </a>
                    </div>
                </div>

                <!-- COLUMNA 4: UBICACIÓN -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="footer-col-titulo">Ubicación</div>
                    <div class="footer-map-wrapper">
                        <a href="https://maps.google.com/?q=Tercera+Privada+de+Guadalupe+Victoria+107,+Col.+Libertad,+Oaxaca+de+Juarez,+Oaxaca" target="_blank" rel="noopener noreferrer" class="footer-map-btn">
                            Abrir en Maps <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                        </a>
                        <iframe 
                            src="https://maps.google.com/maps?q=Tercera+Privada+de+Guadalupe+Victoria+107,+Col.+Libertad,+Oaxaca+de+Ju%C3%A1rez,+Oax.&t=&z=15&ie=UTF8&iwloc=&output=embed"
                            width="100%" 
                            height="100%" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Mapa de ubicación GESMujer">
                        </iframe>
                    </div>
                </div>

            </div>
            
            <hr class="my-3" style="border-color: rgba(255,255,255,0.15);">

            <div class="text-center py-2">
                <p class="small mb-0 text-white" style="font-size: 0.78rem;">
                    Copyright GESMujer © 2026  IACL
                </p>
            </div>
        </div>
    </footer>

   
    <div class="modal fade" id="modalNacional" tabindex="-1" aria-labelledby="modalNacionalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content border-0">
                
                <div class="modal-header modal-nacional-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="modal-nacional-icon" id="modalTerritorialIcon">
                            <i class="fa-solid fa-earth-americas"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0 text-white" id="modalNacionalLabel">
                                POBLACIÓN TOTAL EN MÉXICO
                            </h5>
                            <small class="modal-header-subtitulo">INEGI</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body modal-nacional-body">
                    <!-- CONTENIDO VISTA NACIONAL -->
                    <div id="contenidoTerritorialNacional" class="row g-4 align-items-stretch">
                        
                        <div class="col-12 col-xl-7 col-lg-6">
                            <div class="card modal-nacional-card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="modal-nacional-titulo-seccion">
                                        <i class="fa-solid fa-map me-1"></i> Mapa de la República Mexicana
                                    </h6>
                                </div>
                                <p class="small text-muted mb-2">
                                    Haz clic para consultar sus indicadores demográficos.
                                </p>
                                
                                <div id="mapaMexico"></div>
                                <div class="mapa-mexico-leyenda">
                                    <span><i class="fa-solid fa-square me-1" style="color: #682260;"></i> Mapa de la República Mexicana</span>
                                </div>
                                <div class="mt-3 pt-2 border-top">
                                    <div class="small fw-bold text-muted mb-2"><i class="fa-solid fa-arrows-left-right me-1"></i> Cambiar vista territorial:</div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm rounded-pill px-3 fw-bold" style="background:#f3e8f1;color:#4a154b;border:1px solid #682260;" onclick="cambiarAmbito('ESTATAL', null)">
                                            <i class="fa-solid fa-location-dot me-1"></i> Estatal
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-xl-5 col-lg-6">
                            <div class="card modal-nacional-card">

                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <div class="modal-nacional-icon" style="width:36px;height:36px;font-size:1rem;" id="iconoPanelNacional">
                                        <i class="fa-solid fa-earth-americas"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="color:#4a154b;font-size:1.05rem;" id="tituloPanelNacional">POBLACIÓN TOTAL EN MÉXICO</div>
                                        <div class="small text-muted" id="subtituloPanelNacional">Haz clic en un estado para ver sus datos</div>
                                    </div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-12">
                                        <div class="card-metrica-total">
                                            <div class="small text-uppercase fw-bold opacity-75">
                                                <i class="fa-solid fa-users me-1"></i> <span id="labelNacionalTotal">Población Total </span>
                                            </div>
                                            <div class="fs-2 fw-bold my-1" id="kpiNacionalTotal">126,014,024</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card-metrica-mujeres">
                                            <div class="small text-uppercase fw-bold text-danger">
                                                <i class="fa-solid fa-venus me-1"></i> Mujeres
                                            </div>
                                            <div class="fs-4 fw-bold text-danger my-1" id="kpiNacionalMujeres">64,540,634</div>
                                            <div class="badge bg-danger px-2 py-1 rounded-pill" id="kpiNacionalPctMujeres">51.22% del total</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card-metrica-hombres">
                                            <div class="small text-uppercase fw-bold" style="color: #00897b;">
                                                <i class="fa-solid fa-mars me-1"></i> Hombres
                                            </div>
                                            <div class="fs-4 fw-bold my-1" style="color: #00897b;" id="kpiNacionalHombres">61,473,390</div>
                                            <div class="badge px-2 py-1 rounded-pill text-white" style="background: #00897b;" id="kpiNacionalPctHombres">48.78% del total</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="grafica-barras-contenedor">
                                    <canvas id="canvasNacional"></canvas>
                                </div>

                                <div class="mt-2 text-center" id="btnVolverMexicoWrap" style="display:none;">
                                    <button type="button" class="btn btn-sm rounded-pill px-3 fw-bold" style="background:#f3e8f1;color:#4a154b;border:1px solid #682260;" onclick="mostrarDatosMexicoNacional()">
                                        <i class="fa-solid fa-earth-americas me-1"></i> Ver datos de México
                                    </button>
                                </div>

                                <div class="mt-3 pt-3 border-top">
                                    <a href="https://inegi.org.mx/app/tabulados/interactivos/?pxq=Poblacion_Poblacion_01_e60cd8cf-927f-4b94-823e-972457a12d4b&idrt=123&opc=t" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                        <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #682260;"></i> Consultar fuente interactiva (INEGI)
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CONTENIDO VISTA ESTATAL (OAXACA) -->
                    <div id="contenidoTerritorialEstatal" class="row g-4 align-items-stretch d-none">
                        
                        <div class="col-12 col-xl-7 col-lg-6">
                            <div class="card modal-nacional-card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="modal-nacional-titulo-seccion">
                                        <i class="fa-solid fa-map-location-dot me-1"></i> Mapa del Estado de Oaxaca
                                    </h6>
                                </div>
                                <p class="small text-muted mb-2">
                                    Haz clic para consultar sus indicadores demográficos.
                                </p>
                                <div id="mapaEstatal"></div>
                                <div class="mapa-mexico-leyenda">
                                    <span><i class="fa-solid fa-square me-1" style="color: #8e24aa;"></i> Estado de Oaxaca</span>
                                </div>
                                <div class="mt-3 pt-2 border-top">
                                    <div class="small fw-bold text-muted mb-2"><i class="fa-solid fa-arrows-left-right me-1"></i> Cambiar vista territorial:</div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm rounded-pill px-3 fw-bold" style="background:#f3e8f1;color:#4a154b;border:1px solid #682260;" onclick="cambiarAmbito('NACIONAL', null)">
                                            <i class="fa-solid fa-earth-americas me-1"></i> Nacional
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-xl-5 col-lg-6">
                            <div class="card modal-nacional-card">
                                <div class="row g-2 mb-3">
                                    <div class="col-12">
                                        <div class="card-metrica-total">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="small text-uppercase fw-bold opacity-75">
                                                    <i class="fa-solid fa-users me-1"></i> Población Total en Oaxaca
                                                </div>
                                            </div>
                                            <div class="fs-2 fw-bold my-1" id="kpiEstatalTotal">4,132,148</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card-metrica-mujeres">
                                            <div class="small text-uppercase fw-bold text-danger">
                                                <i class="fa-solid fa-venus me-1"></i> Mujeres
                                            </div>
                                            <div class="fs-4 fw-bold text-danger my-1" id="kpiEstatalMujeres">2,157,305</div>
                                            <div class="badge bg-danger px-2 py-1 rounded-pill" id="kpiEstatalPctMujeres">52.21% del total</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card-metrica-hombres">
                                            <div class="small text-uppercase fw-bold" style="color: #00897b;">
                                                <i class="fa-solid fa-mars me-1"></i> Hombres
                                            </div>
                                            <div class="fs-4 fw-bold my-1" style="color: #00897b;" id="kpiEstatalHombres">1,974,843</div>
                                            <div class="badge px-2 py-1 rounded-pill text-white" style="background: #00897b;" id="kpiEstatalPctHombres">47.79% del total</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="grafica-barras-contenedor">
                                    <canvas id="canvasEstatalModal"></canvas>
                                </div>

                                <div class="mt-3 pt-3 border-top">
                                    <a href="https://inegi.org.mx/app/tabulados/interactivos/?pxq=Poblacion_Poblacion_01_e60cd8cf-927f-4b94-823e-972457a12d4b&idrt=123&opc=t" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                        <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #8e24aa;"></i> Consultar fuente interactiva (INEGI)
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI (FIJO PARA NACIONAL Y ESTATAL) -->
                    <div class="card p-3 border-0 mt-4 mb-2 shadow-sm" data-fuente-cuadro="territorial" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                    <a href="https://inegi.org.mx/app/tabulados/interactivos/?pxq=Poblacion_Poblacion_01_e60cd8cf-927f-4b94-823e-972457a12d4b&idrt=123&opc=t" target="_blank" rel="noopener noreferrer" class="text-white text-decoration-underline">1. INEGI. Población total por entidad federativa y grupo quinquenal de edad según sexo, serie de años censales de 1990 a 2020.</a>
                                </div>
                            </div>
                            <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                Derechos Reservados © INEGI
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white px-4 py-3 border-top d-flex justify-content-end align-items-center">
                    <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" data-bs-dismiss="modal">
                        Cerrar <i class="fa-solid fa-arrow-down ms-1"></i>
                    </button>
                </div>

            </div>
        </div>
    </div>

    <div class="modal" id="modalTematico" tabindex="-1" aria-labelledby="modalTematicoLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content border-0">
                
                <div class="modal-header modal-nacional-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="modal-nacional-icon" id="modalTematicoIconoWrapper">
                            <i class="fa-solid fa-heart-pulse" id="modalTematicoIcono"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="modal-title fw-bold mb-0 text-white" id="modalTematicoLabel">
                                    DIMENSIÓN TEMÁTICA
                                </h5>
                                <span class="badge bg-warning text-dark fw-bold rounded-pill" id="modalTematicoBadge" style="font-size: 0.72rem;">INEGI 2020</span>
                            </div>
                            <small class="modal-header-subtitulo" id="modalTematicoSubtitulo">Indicadores con Perspectiva de Género: Oaxaca vs. Nacional</small>
                        </div>
                    </div>
                </div>

                <!-- BARRA FIJA STICKY SUPERIOR CON LAS 14 TARJETAS -->
                <div class="tarjetas-modal-sticky-bar bg-white border-bottom py-2 px-3 shadow-sm d-flex align-items-center justify-content-between gap-2" style="position: sticky; top: 0; z-index: 1040;">
                    <div class="flex-grow-1" id="contenedorTarjetasModal"></div>
                    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Cerrar" title="Cerrar modal" style="font-size: 0.95rem; opacity: 0.75; cursor: pointer;"></button>
                </div>

                <div class="modal-body modal-nacional-body">

                    <!-- LAYOUT DE 2 GRÁFICAS (POR MES Y POR AÑO) — MISMA ESTRUCTURA QUE LAS DEMÁS CATEGORÍAS -->
                    <div id="layoutTematicoEstandar">

                        <!-- 1. GRÁFICA 1: VISTA POR MES -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" id="modalTematicoGraficaTitulo" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chart-column me-2" style="color: #c2185b;"></i>
                                                Indicadores por Mes
                                            </h6>
                                        </div>
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <select id="selectPublicoAnioMensual" class="form-select form-select-sm fw-semibold" style="width: auto; font-size: 0.78rem; border-color: #dee2e6; color: #4a154b;" aria-label="Seleccionar año"></select>
                                            <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0" id="modalTematicoFuenteCorta">CISGES</span>
                                        </div>
                                    </div>
                                    <div id="leyendaInstitucionalMensual" class="d-flex flex-wrap justify-content-center align-items-center gap-3 pt-1 pb-2"></div>
                                    <div class="grafica-barras-contenedor mb-2 mt-1" style="height: 335px; overflow-x: auto; overflow-y: hidden;">
                                        <div id="wrapCanvasTematicoPrincipal" style="height: 320px; width: 100%; min-width: 960px; position: relative;">
                                            <canvas id="canvasTematicoPrincipal"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2" id="modalTematicoAnalisisCard"></div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. GRÁFICA 2: VISTA POR AÑO -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" id="modalTematicoAnualTitulo" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chart-column me-2" style="color: #7b1fa2;"></i>
                                                Comparativa por Año
                                            </h6>
                                        </div>
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <select id="selectPublicoFiltroAnual" class="form-select form-select-sm fw-semibold" style="width: auto; font-size: 0.78rem; border-color: #dee2e6; color: #4a154b;" aria-label="Seleccionar años a visualizar"></select>
                                            <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">CISGES</span>
                                        </div>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasTematicoAnual"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2" id="modalTematicoAnalisisAnualCard"></div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- LAYOUT EXCLUSIVO PARA SALUD -->
                    <div id="layoutTematicoSalud" class="d-none">

                        <!-- 1. 10 PRINCIPALES CAUSAS DE DEFUNCIÓN EN MUJERES (INEGI EDR 2025) -->
                        <div class="row g-4 align-items-stretch mb-4 salud-row-2025" data-salud-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chart-column me-2" style="color: #48b5c4;"></i>
                                                10 Principales causas de defunción en mujeres en Oaxaca
                                            </h6>
                    
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · EDR 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 380px;">
                                        <canvas id="canvasSaludCausas"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.5; text-align:justify;">
                                           Las enfermedades endocrinas y metabólicas presentan el valor más alto entre las causas, 
                                           seguidas por las enfermedades isquémicas del corazón. En conjunto, estas causas destacan
                                         entre las principales causas de defunción de mujeres en Oaxaca. Las cifras corresponden a datos preliminares del INEGI (EDR 2025).
                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Estadísticas de Defunciones Registradas EDR 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?#Regreso&c=11144" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #48b5c4;"></i> Consultar fuente oficial (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. DEFUNCIONES POR SUICIDIO -->
                        <div class="row g-4 align-items-stretch mb-4 salud-row-2025" data-salud-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chart-column me-2" style="color: #60ced8;"></i>
                                                Defunciones registradas por suicidio 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · EDR 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasSaludSuicidio"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.5; text-align:justify;">
                                     De acuerdo con las Estadísticas de Defunciones Registradas (EDR) del INEGI, se registraron defunciones por lesiones autoinfligidas intencionalmente en mujeres en Oaxaca. El principal mecanismo registrado fue ahorcamiento, estrangulamiento o sofocación, seguido por envenenamiento y disparo de arma de fuego.                                                 </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente INEGI. Estadísticas de Defunciones Registradas EDR 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Salud_Mental_07_2cc5c0fc-a84a-4905-90fa-5aa74491c824" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g2" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #60ced8;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. TUMOR MALIGNO DE LA MAMA -->
                        <div class="row g-4 align-items-stretch mb-4 salud-row-2025" data-salud-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chart-column me-2" style="color: #e67eb7;"></i>
                                                Defunciones registradas por tumor maligno de la mama
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · EDR 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasSaludMama"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.5; text-align:justify;">
                                      Se contabilizaron defunciones de mujeres por tumor maligno de la mama (cifras preliminares INEGI EDR). La distribución por grupos de edad evidencia una concentración en edades adultas avanzadas, lo que resalta la urgencia de detección temprana y mastografías oportunas.
                                      El tumor maligno de la mama representa una de las principales causas de mortalidad entre la población femenina, y su comportamiento por grupos de edad sugiere que el riesgo se incrementa conforme avanza la edad.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente INEGI. Estadísticas de Defunciones Registradas EDR 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=mortalidad_Mortalidad_05_31099426-f9d4-491e-bf34-214a85a7bc0f" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g3" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #e67eb7;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. DIABETES MELLITUS -->
                        <div class="row g-4 align-items-stretch mb-4 salud-row-2025" data-salud-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chart-column me-2" style="color: #5aa348;"></i>
                                                Defunciones registradas por diabetes mellitus
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · EDR 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasSaludDiabetes"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.5; text-align:justify;">
                             La diabetes mellitus representó un número importante de defunciones en mujeres  (EDR preliminar). La curva por grupos quinquenales refleja un incremento sostenido a partir de la edad adulta, con un impacto creciente conforme avanza la edad y concentrando el mayor efecto en edades adultas avanzadas, lo que la sitúa como una de las principales problemáticas de salud en la entidad.                                                    </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente INEGI. Estadísticas de Defunciones Registradas EDR 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=mortalidad_Mortalidad_04_1e3bddc9-7bd7-482b-aef6-77e9f55315e1" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g4" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #5aa348;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. DEFUNCIONES MATERNAS REGISTRADAS -->
                        <div class="row g-4 align-items-stretch mb-4 salud-row-2024" data-salud-grupo="2024">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-person-pregnant me-2" style="color: #d81b60;"></i>
                                                Defunciones maternas registradas 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · EDR 2024</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 380px;">
                                        <canvas id="canvasSaludMaterna"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.5; text-align:justify;">
                   Se registraron defunciones maternas distribuidas en las diversas causas y categorías clínicas del catálogo oficial (INEGI, EDR). El documento desglosa los tumores malignos de órganos genitourinarios, entre ellos el tumor maligno de la placenta; las causas obstétricas directas, que incluyen causas directas no abortivas, hemorragia postparto, trastornos hipertensivos y edema, otras complicaciones del parto, así como aborto, atención al feto, infección urinaria, diabetes gestacional y causa no especificada; y las causas obstétricas indirectas.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente INEGI.Estadisticas deDefunciones Registradas EDR  2024.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?proy=mortgral_mg" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g5" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #d81b60;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 6. DEFUNCIONES INFANTILES REGISTRADAS  -->
                        <div class="row g-4 align-items-stretch mb-4 salud-row-2024" data-salud-grupo="2024">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-baby me-2" style="color: #ab47bc;"></i>
                                               10 Principales  causas de defunciones infantil 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · EDR 2024</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 380px;">
                                        <canvas id="canvasSaludInfantil"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.5; text-align:justify;">
Se registraron defunciones infantiles de niñas, de las cuales la mayoría se concentra en las principales causas del catálogo oficial (INEGI, EDR). La principal causa fue por afecciones en el período perinatal (dificultad respiratoria, asfixia o prematurez extrema). La segunda causa fueron malformaciones congénitas y anomalías cromosómicas, seguidas por enfermedades respiratorias, infecciones intestinales, accidentes, afecciones víricas y síntomas anormales, enfermedades bacterianas y endocrinas, y enfermedades del sistema nervioso.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Estadísticas de Defunciones Registradas (EDR) 2024.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?#Regreso&c=11144" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #ab47bc;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
                                                <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI -->
                        <div class="card p-3 border-0 mt-3 mb-2 shadow-sm" data-fuente-cuadro="salud" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                    <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?#Regreso&c=11144" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g1" class="text-white text-decoration-underline">1. INEGI. Estadísticas de Defunciones Registradas (EDR) 2025 preliminar (Causas generales, suicidios, mama y diabetes en mujeres).</a>
                                    </div>
                                    <div data-cuadro-linea="2" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?proy=mortgral_mg" target="_blank" rel="noopener noreferrer" data-fuente-link="link_salud_g5" class="text-white text-decoration-underline">2. INEGI. Estadísticas de Defunciones Registradas (EDR) 2024 (Defunciones maternas totales y defunciones infantiles en niñas).</a>
                                    </div>
                                </div>
                                <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                    Derechos Reservados © INEGI
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- GRAFICAS DE EDUCACIÓN -->
                    <div id="layoutTematicoEducacion" class="d-none">

                        <!-- 1. POBLACIÓN DE 6 A 14 AÑOS  LEER Y ESCRIBIR -->
                        <div class="row g-4 align-items-stretch mb-4 edu-row-2025" data-edu-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-book-open me-2" style="color: #48b5c4;"></i>
                                                Población de 6 a 14 años para leer y escribir
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Intercensal 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasEduAptitud"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
De acuerdo con la Encuesta Intercensal del INEGI, en Oaxaca reside un número importante de mujeres de 6 a 14 años. De ellas, la mayoría sabe leer y escribir, mientras que una parte no cuenta con esta aptitud y otra no fue especificada. Cifras con nivel de precisión alta.
La alfabetización en la infancia y la adolescencia constituye un indicador fundamental del desarrollo educativo y social de la entidad. Que la mayor parte de las niñas y adolescentes de este grupo de edad sepa leer y escribir refleja avances en el acceso a la educación básica; sin embargo, la existencia de un segmento que aún no desarrolla esta habilidad evidencia la necesidad de reforzar las estrategias de inclusión educativa, así como de atender las brechas que puedan derivarse de factores territoriales, económicos o de género.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Intercensal 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_01_72199959-16b9-47e6-8cfa-2a4d5fb27958" target="_blank" rel="noopener noreferrer" data-fuente-link="link_edu_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #48b5c4;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. POBLACIÓN DE 15 AÑOS Y MÁS SEGÚN CONDICIÓN DE ALFABETISMO -->
                        <div class="row g-4 align-items-stretch mb-4 edu-row-2025" data-edu-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-graduation-cap me-2" style="color: #5aa348;"></i>
                                               Alfabetismo en personas de 15 años y más
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Intercensal 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasEduAlfabetismo"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                             <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
             La población femenina de 15 años y más representa un segmento significativo de la entidad (INEGI, Encuesta Intercensal). La mayoría de estas mujeres es alfabeta, mientras que una parte se encuentra en condición de analfabetismo y otra no fue especificada. Erradicar el analfabetismo femenino persiste como un eje estratégico prioritario en la entidad.
             El analfabetismo femenino constituye una expresión de desigualdad estructural que limita el ejercicio pleno de derechos y restringe el acceso a oportunidades educativas, laborales y de participación social.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Intercensal 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_02_75e5d2bc-f8f5-43bb-b105-c40515ff8023" target="_blank" rel="noopener noreferrer" data-fuente-link="link_edu_g2" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #5aa348;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. MATRÍCULA ESCOLAR SEGÚN NIVEL EDUCATIVO -->
                        <div class="row g-4 align-items-stretch mb-4 edu-row-2024-2025" data-edu-grupo="2024_2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chalkboard-user me-2" style="color: #60ced8;"></i>
                                                Mujeres inscritas por nivel educativo
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">SEP / INEGI · 2024/2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasEduMatricula"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                               Durante el ciclo escolar se registraron alumnas en el esquema escolarizado (SEP / INEGI). La educación primaria concentra la mayor proporción, seguida por secundaria, preescolar, media superior, superior e inicial.
                               La distribución de la matrícula femenina por nivel educativo refleja la trayectoria de las estudiantes a lo largo del sistema escolar y permite identificar en qué etapas se concentra la mayor participación.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: SEP. Sistema Interactivo de Consulta de Estadística Educativa / INEGI.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Educacion_Educacion_06_b2f874c8-0871-4ccf-8dd2-ca367cc21f7f" target="_blank" rel="noopener noreferrer" data-fuente-link="link_edu_g3" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #60ced8;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. POBLACIÓN DE 15 AÑOS Y MÁS SEGÚN NIVEL DE ESCOLARIDAD -->
                        <div class="row g-4 align-items-stretch mb-4 edu-row-2025" data-edu-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-award me-2" style="color: #7b1fa2;"></i>
                                                Población de 15 años y más según nivel de escolaridad
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Intercensal 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasEduEscolaridad"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
         En la entidad, las mujeres de 15 años y más presentan distintos niveles de escolaridad. Más de la mitad tiene como máximo nivel la educación básica, mientras que una parte alcanzó educación media superior, otra educación superior y un segmento no cuenta con escolaridad, lo que denota la brecha de permanencia hacia niveles avanzados.
        La concentración de la población femenina en los niveles básicos de escolaridad refleja tanto los avances en la cobertura educativa como los desafíos persistentes en la continuidad de las trayectorias escolares.                                                 </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Intercensal 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_04_484be2f6-9811-4ab4-8310-0aa56305b50e" target="_blank" rel="noopener noreferrer" data-fuente-link="link_edu_g4" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #7b1fa2;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. POBLACIÓN DE 3 AÑOS Y MÁS SEGÚN ASISTENCIA ESCOLAR -->
                        <div class="row g-4 align-items-stretch mb-4 edu-row-2025" data-edu-grupo="2025">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-user-check me-2" style="color: #f57c00;"></i>
                                                Población de 3 años y más según asistencia escolar
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Intercensal 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasEduAsistencia"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
           La asistencia escolar constituye un indicador central para analizar el acceso efectivo a la educación a lo largo del ciclo de vida. Que una proporción minoritaria de la población femenina de 3 años y más se encuentre cursando estudios responde, en gran medida, a la estructura por edad de la población: la mayoría de las mujeres adultas y mayores ya concluyó su trayecto escolar o no tuvo oportunidad de continuarlo, por lo que su condición de no asistencia no necesariamente implica exclusión del sistema educativo en el presente                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Intercensal 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_03_f7d23e0c-311b-4799-82d3-a3af566a1fbf" target="_blank" rel="noopener noreferrer" data-fuente-link="link_edu_g5" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #f57c00;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI / SEP -->
                        <div class="card p-3 border-0 mt-3 mb-2 shadow-sm" data-fuente-cuadro="educacion" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                    <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_01_72199959-16b9-47e6-8cfa-2a4d5fb27958" target="_blank" rel="noopener noreferrer" data-fuente-link="link_edu_g1" class="text-white text-decoration-underline">1. INEGI. Encuesta Intercensal 2025 · Actualización: 22 de septiembre de 2026.</a>
                                    </div>
                                    <div data-cuadro-linea="2" style="font-size: 0.78rem; opacity: 0.88;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Educacion_Educacion_06_b2f874c8-0871-4ccf-8dd2-ca367cc21f7f" target="_blank" rel="noopener noreferrer" data-fuente-link="link_edu_g3" class="text-white text-decoration-underline">2. SEP. Sistema Interactivo de Consulta de Estadística Educativa · Matrícula escolarizada ciclo 2024/2025.</a>
                                    </div>
                                </div>
                                <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                    Derechos Reservados © INEGI / SEP
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- GRAFICAS DE VIVIENDA -->
                    <div id="layoutTematicoVivienda" class="d-none">

                        <!-- 1. VIVIENDAS PARTICULARES HABITADAS SEGÚN DISPONIBILIDAD DE SERVICIOS -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-faucet-drip me-2" style="color: #1565c0;"></i>
                                                Viviendas particulares según disponibilidad de servicios
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Censo 2020</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasVivServicios"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
            La cobertura de energía eléctrica y sanitario presentan los niveles más altos. Una parte importante cuenta con drenaje, mientras que el acceso a agua entubada dentro de la vivienda registra una marcada brecha estructural, incidiendo directamente en las cargas de trabajo doméstico y cuidados asumidas preponderantemente por mujeres.
            La disponibilidad de servicios básicos en la vivienda constituye un factor determinante para el bienestar de los hogares y, de manera particular, para la vida cotidiana de las mujeres, quienes asumen de forma desproporcionada las tareas domésticas y de cuidados.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Censo de Población y Vivienda 2020.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_04_1fb94584-4816-4435-a1b7-4689b8d2ee81&idrt=56&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_viv_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #1565c0;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. VIVIENDAS PARTICULARES HABITADAS SEGÚN MATERIAL EN PISOS -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-layer-group me-2" style="color: #5aa348;"></i>
                                                Viviendas particulares habitadas según material 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Censo 2020</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 330px;">
                                        <canvas id="canvasVivPisos"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
    La calidad de los materiales de construcción de la vivienda constituye un indicador fundamental de las condiciones de habitabilidad y del bienestar de los hogares. Contar con pisos de material durable reduce los riesgos asociados a enfermedades, facilita la limpieza y el mantenimiento del hogar y contribuye a un entorno más seguro, especialmente para niñas, niños y personas adultas mayores.                                                  </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Censo de Población y Vivienda 2020.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_03_216bf423-3a75-4264-a709-f02295e98275&idrt=56&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_viv_g2" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #5aa348;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI CENSO 2020 -->
                        <div class="card p-3 border-0 mt-3 mb-2 shadow-sm" data-fuente-cuadro="vivienda" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                    <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_04_1fb94584-4816-4435-a1b7-4689b8d2ee81&idrt=56&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_viv_g1" class="text-white text-decoration-underline">1. INEGI. Censo de Población y Vivienda 2020 · Disponibilidad de servicios básicos en viviendas.</a>
                                    </div>
                                    <div data-cuadro-linea="2" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_03_216bf423-3a75-4264-a709-f02295e98275&idrt=56&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_viv_g2" class="text-white text-decoration-underline">2. INEGI. Censo de Población y Vivienda 2020 · Material durable en pisos.</a>
                                    </div>
                                </div>
                                <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                    Derechos Reservados © INEGI
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- GRAFICAS DE  INGRESO -->
                    <div id="layoutTematicoIngreso" class="d-none">

                        <!-- 1. INGRESO CORRIENTE PROMEDIO TRIMESTRAL SEGÚN RUBROS (ENIGH / INEGI) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-sack-dollar me-2" style="color: #2e7d32;"></i>
                                                Ingreso corriente promedio trimestral por hogar según rubros
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · ENIGH</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasIngresoRubros"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
       La estructura del ingreso de los hogares refleja las condiciones económicas en las que se desenvuelven las familias y permite identificar su grado de dependencia de determinadas fuentes de recursos. Que el ingreso del trabajo represente la principal fuente indica que la participación en el mercado laboral constituye el pilar fundamental de la economía de los hogares; sin embargo, también evidencia la vulnerabilidad frente a condiciones como el desempleo, la informalidad o la precariedad salarial.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Nacional de Ingresos y Gastos de los Hogares (ENIGH).</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Hogares_Hogares_11_861f5732-c3db-4614-be03-741f649d605c&idrt=54&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_ing_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #2e7d32;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. TASA DE DESOCUPACIÓN TOTAL TRIMESTRAL EN OAXACA (ENOE / INEGI) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-chart-line me-2" style="color: #0288d1;"></i>
                                                Tasa de desocupación total 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · ENOE</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasIngresoDesocupacion"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
   La interpretación de la desocupación requiere considerar el contexto estructural del mercado laboral en la entidad. Una tasa de desocupación abierta baja no necesariamente indica mejores condiciones de empleo, sino que puede reflejar la ausencia de mecanismos de protección al desempleo y la necesidad inmediata de las personas de obtener ingresos, aun en condiciones de precariedad.                                                 </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Nacional de Ocupación y Empleo (ENOE).</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/default.html?nc=624&idrt=18&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_ing_g2" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #0288d1;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. POSICIÓN EN LA OCUPACIÓN DE LAS MUJERES TRABAJADORAS EN OAXACA (2006-2021) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-briefcase me-2" style="color: #2e7d32;"></i>
                                                Posición en la ocupación de las mujeres trabajadoras en Oaxaca 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · ENDIREH</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasIngresoOcupacion"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
La evolución en la inserción laboral de las mujeres en Oaxaca muestra cambios significativos entre el trabajo asalariado subordinado y las ocupaciones por cuenta propia, patronales o no remuneradas. El incremento en la proporción de mujeres que se desempeñan como empleadas, obreras o jornaleras refleja avances en su integración a esquemas laborales estructurados; no obstante, la persistencia del trabajo independiente y familiar sin remuneración evidencia los retos estructurales del mercado de trabajo, caracterizado por altos niveles de informalidad y limitaciones en el acceso a la seguridad social y a la estabilidad en el empleo.
                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2011, 2016 y 2021.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=52&c=52&i=738" target="_blank" rel="noopener noreferrer" data-fuente-link="link_ing_g3" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #2e7d32;"></i> Consultar fuente oficial (INEGI / SIESVIM)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI ENIGH & ENOE -->
                        <div class="card p-3 border-0 mt-3 mb-2 shadow-sm" data-fuente-cuadro="ingreso" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                    <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Hogares_Hogares_11_861f5732-c3db-4614-be03-741f649d605c&idrt=54&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_ing_g1" class="text-white text-decoration-underline">1. INEGI. Encuesta Nacional de Ingresos y Gastos de los Hogares (ENIGH) · Ingreso corriente promedio trimestral según rubros.</a>
                                    </div>
                                    <div data-cuadro-linea="2" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/default.html?nc=624&idrt=18&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_ing_g2" class="text-white text-decoration-underline">2. INEGI. Encuesta Nacional de Ocupación y Empleo (ENOE) · Desocupación: Tasa de desocupación total trimestral según entidad federativa (2023 - 2026).</a>
                                    </div>
                                    <div data-cuadro-linea="3" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=52&c=52&i=738" target="_blank" rel="noopener noreferrer" data-fuente-link="link_ing_g3" class="text-white text-decoration-underline">3. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2011, 2016 y 2021 · Posición en la ocupación de las mujeres trabajadoras en Oaxaca.</a>
                                    </div>
                                </div>
                                <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                    Derechos Reservados © INEGI
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- LAYOUT TEMÁTICO LENGUAS INDÍGENAS (INEGI) -->
                    <div id="layoutTematicoLenguas" class="d-none">

                        <!-- 1. POBLACIÓN HABLANTE DE LENGUA INDÍGENA QUE NO HABLA ESPAÑOL (CENSOS 2010 Y 2020) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-language me-2" style="color: #7b1fa2;"></i>
                                                Población de 3 años y más que no habla español
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Censos 2010 - 2020</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasLenguasMonolingues"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
         El número de mujeres de 3 años y más hablantes de lengua indígena que no hablan español presentó variaciones entre los periodos censales comparados, lo que refleja cambios en la condición de monolingüismo indígena en ese lapso. Esta situación visibiliza la persistencia de una población significativa de mujeres que requiere atención pública, servicios de salud, justicia e iniciativas comunitarias con pertinencia cultural y lingüística.
         El monolingüismo indígena constituye una condición que puede limitar el ejercicio pleno de derechos, especialmente cuando los servicios públicos no cuentan con personal hablante de las lenguas originarias ni con materiales traducidos.                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuentes: INEGI. Censo de Población y Vivienda 2010. INEGI. Censo de Población y Vivienda 2020.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=LenguaIndigena_Lengua_02_2fc3e39a-e279-413e-897d-6240bc5bf881&idrt=132&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #7b1fa2;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. POBLACIÓN SEGÚN CONDICIÓN DE HABLA INDÍGENA (INTERCENSAL 2025) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-comments me-2" style="color: #00897b;"></i>
                                               Hablantes de lenguas indígenas de 3 años y más
                                            </h6>
                                         </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Intercensal 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasLenguasCondicion"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
   El INEGI registra a mujeres de 3 años y más. De ellas, una parte habla alguna lengua indígena, mientras que la mayoría no habla lengua indígena y un segmento no lo especificó. Este panorama sociolingüístico confirma que una proporción significativa de mujeres son hablantes de una lengua originaria, sustentando la necesidad de proyectos y acompañamientos comunitarios con pertinencia intercultural.
   La diversidad lingüística constituye uno de los rasgos más distintivos del territorio y de su población, y su reconocimiento resulta indispensable para el diseño de políticas públicas incluyentes.                                                 </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Intercensal 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=lenguaindigena_Lengua_09_613a9c34-5499-4906-ac3d-1dbc5fa75c50" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g2" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #00897b;"></i> Consultar fuente interactiva (INEGI)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. AUTOADSCRIPCIÓN INDÍGENA EN MUJERES SEGÚN CONDICIÓN DE HABLA (CENSO 2020) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-id-card-clip me-2" style="color: #7b1fa2;"></i>
                                                Autoadscripción indígena en mujeres según condición de habla
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Censo 2020</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasLenguasAutoadscripcion"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                    La gran mayoría de las mujeres hablantes de una lengua originaria se asume y reconoce con autoadscripción indígena, donde el habla materna fortalece de forma directa la pertenencia comunitaria. A su vez, una proporción considerable de mujeres no hablantes también se reconoce con identidad originaria, evidenciando que el sentido de pertenencia trasciende el aspecto lingüístico y se sustenta en la memoria colectiva, los vínculos territoriales y la cosmovisión compartida.
                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Censo de Población y Vivienda 2020. Tabulados del Cuestionario Ampliado (Etnicidad 2).</small>
                                        <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-1">
                                            <a href="https://www.inegi.org.mx/programas/ccpv/2020/#tabulados" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g3" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #7b1fa2;"></i> Portal Tabulados
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. CONDICIÓN DE COMPRENSIÓN DE LENGUA INDÍGENA EN NO HABLANTES (CENSO 2020) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-ear-listen me-2" style="color: #00897b;"></i>
                                                Comprensión de lengua indígena en mujeres no hablantes
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · Censo 2020</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasLenguasComprension"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                    Una parte de las mujeres que no hablan de manera activa una lengua originaria declara comprender lo que escucha en la lengua indígena de su comunidad familiar o entorno social. Este sector de mujeres oyentes y comprensivas constituye un puente indispensable para las iniciativas de revitalización lingüística, el arraigo cultural y la preservación de la memoria colectiva en los pueblos de la entidad.
                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Censo de Población y Vivienda 2020. Tabulados del Cuestionario Ampliado (Etnicidad 4).</small>
                                        <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-1">
                                            <a href="https://www.inegi.org.mx/programas/ccpv/2020/#tabulados" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g3" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #00897b;"></i> Portal Tabulados
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI -->
                        <div class="card p-3 border-0 mt-3 mb-2 shadow-sm" data-fuente-cuadro="lenguas" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                    <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=LenguaIndigena_Lengua_02_2fc3e39a-e279-413e-897d-6240bc5bf881&idrt=132&opc=t" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g1" class="text-white text-decoration-underline">1. INEGI. Censo de Población y Vivienda 2010 y Censo de Población y Vivienda 2020.</a>
                                    </div>
                                    <div data-cuadro-linea="2" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=lenguaindigena_Lengua_09_613a9c34-5499-4906-ac3d-1dbc5fa75c50" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g2" class="text-white text-decoration-underline">2. INEGI. Encuesta Intercensal 2025.</a>
                                    </div>
                                    <div data-cuadro-linea="3" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/programas/ccpv/2020/#tabulados" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g3" class="text-white text-decoration-underline">3. INEGI. Censo de Población y Vivienda 2020. Tabulados del Cuestionario Ampliado (Etnicidad 2: Autoadscripción indígena).</a>
                                    </div>
                                    <div data-cuadro-linea="4" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/programas/ccpv/2020/#tabulados" target="_blank" rel="noopener noreferrer" data-fuente-link="link_len_g3" class="text-white text-decoration-underline">4. INEGI. Censo de Población y Vivienda 2020. Tabulados del Cuestionario Ampliado (Etnicidad 4: Comprensión de lengua indígena).</a>
                                    </div>
                                </div>
                                <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                    Derechos Reservados © INEGI
                                </div>
                            </div>
                        </div>

                    </div>
                    </div>

                    <!-- LAYOUT TEMÁTICO VIOLENCIA CONTRA LAS MUJERES (INEGI ENDIREH)  Inicia Violencia-->
                    <div id="layoutTematicoViolencia" class="d-none">

                        <!-- 1. PREVALENCIA POR TIPO DE VIOLENCIA EN EL ÁMBITO FAMILIAR (2006, 2016, 2021) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-shield-heart me-2" style="color: #c2185b;"></i>
                                                Tipo de Violencia en el Ámbito Familiar 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · ENDIREH</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasViolenciaFamiliar"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                    La violencia en el ámbito familiar representa una problemática estructural persistente que vulnera la seguridad e integridad de las mujeres en sus propios hogares. A lo largo de las distintas mediciones de la encuesta, la violencia psicológica se mantiene como la manifestación más recurrente y cotidiana, frecuentemente invisibilizada o normalizada frente a las agresiones físicas o patrimoniales. La presencia continua de estas conductas agresivas subraya la urgencia de fortalecer los mecanismos de prevención comunitaria, atención psicológica oportuna, redes de acompañamiento y acceso efectivo a la justicia para las mujeres y sus familias en la entidad.
                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares, 2006, 2016 y 2021.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=50&c=50" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #c2185b;"></i> Consultar fuente oficial (INEGI / SIESVIM)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. DEFUNCIONES POR CAUSAS EXTERNAS EN MUJERES (2022-2024) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-triangle-exclamation me-2" style="color: #c2185b;"></i>
                                                Defunciones por Causas Externas en Mujeres 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">SSA / INEGI · EDR</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasViolenciaDefunciones"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                    El registro de defunciones por causas externas permite dimensionar el impacto de la violencia extrema y los eventos fortuitos en la pérdida de vidas de mujeres en la entidad. El seguimiento de las defunciones por homicidio y suicidio evidencia la necesidad apremiante de consolidar políticas públicas de seguridad ciudadana, erradicación de las violencias basadas en género y atención integral a la salud mental con enfoque preventivo y comunitario. Al mismo tiempo, la persistencia de defunciones por causas accidentales subraya la importancia de fortalecer la seguridad vial y la protección en espacios colectivos y domésticos para resguardar la integridad y vida de las mujeres en todos los entornos.
                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: SSA/INEGI. Estadísticas de Defunciones Registradas (EDR), 1990-2024.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=231&c=231&i=725" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g2" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #c2185b;"></i> Consultar fuente oficial (INEGI / SIESVIM)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. PREVALENCIA DE VIOLENCIA DURANTE LA INFANCIA (2016 Y 2021) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-child-reaching me-2" style="color: #7b1fa2;"></i>
                                                Prevalencia de Violencia durante la Infancia en Mujeres 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · ENDIREH</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasViolenciaInfancia"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                    La experiencia de violencia durante las etapas tempranas del desarrollo constituye uno de los antecedentes más lesivos en la vida de las mujeres, marcando patrones de vulnerabilidad que trascienden hacia la adultez. Las manifestaciones de agresiones físicas y psicológicas en la niñez reflejan dinámicas familiares y entornos comunitarios donde los castigos corporales y el maltrato emocional han sido normalizados como métodos de disciplina y convivencia. Asimismo, la presencia de violencia sexual sufrida en la infancia evidencia la urgencia inaplazable de consolidar protocolos de detección temprana, garantías de salvaguarda integral de niñas y adolescentes, y programas de intervención psicosocial que restituyan plenamente sus derechos a una vida libre de violencia.
                                                </p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2016 y 2021.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=424&c=424" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g3" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #7b1fa2;"></i> Consultar fuente oficial (INEGI / SIESVIM)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. PREVALENCIA TOTAL DE VIOLENCIA A LO LARGO DE LA VIDA (ENDIREH 2006-2021) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h6 class="fw-bold mb-0 text-dark">
                                            <span class="badge me-2" ></span>Prevalencia  de Violencia contra las Mujeres a lo Largo de la Vida 
                                        </h6>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · ENDIREH</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasViolenciaVida"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100 d-flex flex-column justify-content-center p-3 p-md-4">
                                    <div class="d-flex align-items-start gap-2 mb-2">
                                        <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                        <div style="flex:1;">
                                            <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                            <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
A lo largo del periodo analizado, la prevalencia de violencia contra las mujeres a lo largo de su vida en Oaxaca muestra una tendencia sostenida y preocupante, transitando de una mayoría significativa a una cifra aún mayor, con variaciones intermedias. Esto significa que casi siete de cada diez mujeres oaxaqueñas de quince años y más han enfrentado agresiones psicológicas, físicas, sexuales, económicas o patrimoniales a lo largo de su existencia, evidenciando la urgencia de fortalecer las estrategias integrales de prevención, atención y erradicación de las violencias de género en el estado.                                            </p>
                                        </div>
                                    </div>
                                    <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2011, 2016 y 2021.</small>
                                    <div class="mt-4 pt-3 border-top">
                                        <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=425&c=425&i=922" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g4" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                            <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #c2185b;"></i> Consultar fuente oficial (INEGI / SIESVIM)
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI -->
                        <div class="card p-3 border-0 mt-3 mb-2 shadow-sm" data-fuente-cuadro="violencia" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                    <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=50&c=50" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g1" class="text-white text-decoration-underline">1. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2016 y 2021 (Violencia contra las mujeres en el ámbito familiar).</a>
                                    </div>
                                    <div data-cuadro-linea="2" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=231&c=231&i=725" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g2" class="text-white text-decoration-underline">2. SSA/INEGI. Estadísticas de Defunciones Registradas (EDR), 1990-2024 (Defunciones por Suicidio, Homicidio y Causas Accidentales según sexo).</a>
                                    </div>
                                    <div data-cuadro-linea="3" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=424&c=424" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g3" class="text-white text-decoration-underline">3. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2016 y 2021 (Prevalencia de violencia durante la infancia en mujeres de 15 años y más).</a>
                                    </div>
                                    <div data-cuadro-linea="4" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=425&c=425&i=922" target="_blank" rel="noopener noreferrer" data-fuente-link="link_vio_g4" class="text-white text-decoration-underline">4. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2011, 2016 y 2021 (Prevalencia total de violencia contra las mujeres a lo largo de la vida en Oaxaca).</a>
                                    </div>
                                </div>
                                <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                    Derechos Reservados © INEGI
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- LAYOUT TEMÁTICO CIBERACOSO (INEGI MOCIBA) Inicia Ciberacoso -->
                    <div id="layoutTematicoCiberacoso" class="d-none">

                        <!-- 1. PREVALENCIA DE CIBERACOSO EN MUJERES DE 12 AÑOS Y MÁS (OAXACA) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-laptop-code me-2" style="color: #d81b60;"></i>
                                                Prevalencia de Ciberacoso en Mujeres 
                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · MOCIBA 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasCiberacosoPrincipal"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                En el estado de Oaxaca un sector significativo de las mujeres y adolescentes usuarias de internet vive situaciones de ciberacoso. Esta realidad visibiliza que un número alarmante de mujeres experimenta agresiones en el espacio digital, lo que evidencia la apremiante necesidad de garantizar entornos virtuales seguros, promover la alfabetización digital preventiva y establecer mecanismos ágiles de denuncia y sanción ante la violencia digital por razones de género.</p>
                                            </div>
                                        </div>

                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025.</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?px=MOCIBA2025_pre-cib_es&bd=mociba" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g1" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #d81b60;"></i> Consultar fuente interactiva (INEGI · MOCIBA)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. POBLACIÓN DE MUJERES QUE VIVIÓ CIBERACOSO SEGÚN TIPO DE PERSONA IDENTIFICADA (CUADRO 1.27) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-users-viewfinder me-2" style="color: #8e24aa;"></i>
                                       Ciberacoso en mujeres de 12 años y más por tipo de agresor y entidad                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · MOCIBA 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 350px;">
                                        <canvas id="canvasCiberacosoTipoPersona"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                Un total de mujeres de 12 años y más manifestaron haber vivido alguna situación de ciberacoso durante los últimos doce meses. Al clasificar la identidad de las personas agresoras, la mayoría reportó agresiones perpetradas exclusivamente por personas desconocidas, seguidas por quienes señalaron a personas conocidas, y en menor medida quienes identificaron agresiones provenientes de ambos tipos. El predominio del ciberacoso por personas desconocidas subraya la necesidad de fortalecer los mecanismos de denuncia, rastreo digital y medidas de seguridad y privacidad en plataformas virtuales.
                                                </p>
                                            </div>
                                        </div>

                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos (Cuadro 1.27).</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g2" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #8e24aa;"></i> Consultar Cuadro 1.27 oficial (MOCIBA)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. SITUACIONES DE CIBERACOSO SEGÚN MEDIO DIGITAL MÁS FRECUENTE (CUADRO 1.45) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-tower-broadcast me-2" style="color: #d81b60;"></i>
                          Ciberacoso por situación y medio digital del agresor, según entidad federativa                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · MOCIBA 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 390px;">
                                        <canvas id="canvasCiberacosoMedios"></canvas>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-2 pt-2 border-top">
                                        <span class="badge" style="background:#5c85bb; font-size: 0.78rem; font-weight: 600;">Facebook</span>
                                        <span class="badge" style="background:#25d366; font-size: 0.78rem; font-weight: 600;">WhatsApp</span>
                                        <span class="badge" style="background:#e65100; font-size: 0.78rem; font-weight: 600;">Llamadas de teléfono celular</span>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                Al analizar las distintas modalidades de ciberacoso experimentadas en el estado de Oaxaca según el medio digital más recurrente, se observa que las conductas de mayor gravedad asociadas a la difusión no consentida y comercialización de imágenes o videos íntimos, así como la publicación no autorizada de información personal, fotos o videos, se concentran predominantemente a través de Facebook, al igual que las conductas de insinuaciones o propuestas sexuales y la suplantación de identidad. Por su parte, las llamadas de teléfono celular constituyen la principal vía empleada para efectuar llamadas ofensivas, hostigamiento mediante identidades encubiertas y amenazas de extorsión digital. Asimismo, aplicaciones de mensajería como WhatsApp fungen como conducto primordial para el envío reiterado de mensajes hostiles y el rastreo de cuentas.
                                                </p>
                                            </div>
                                        </div>

                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos (Cuadro 1.45).</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g3" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #d81b60;"></i> Consultar Cuadro 1.45 oficial (MOCIBA)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. POBLACIÓN QUE VIVIÓ CIBERACOSO SEGÚN NIVEL DE ESCOLARIDAD (CUADRO 1.46) -->
                        <div class="row g-4 align-items-stretch mb-4">
                            <!-- DIVISIÓN 1: GRÁFICA -->
                            <div class="col-12 col-xl-7 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                        <div>
                                            <h6 class="modal-nacional-titulo-seccion mb-1" style="color: #4a154b; font-weight: 700;">
                                                <i class="fa-solid fa-graduation-cap me-2" style="color: #7b1fa2;"></i>
                     Ciberacoso por situación experimentada y escolaridad, según entidad federativa                                            </h6>
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0">INEGI · MOCIBA 2025</span>
                                    </div>
                                    <div class="grafica-barras-contenedor mb-2 mt-2" style="height: 420px;">
                                        <canvas id="canvasCiberacosoEscolaridad"></canvas>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-2 pt-2 border-top">
                                        <span class="badge" style="background:#1565c0; font-size: 0.78rem; font-weight: 600;">Básica</span>
                                        <span class="badge" style="background:#f57c00; font-size: 0.78rem; font-weight: 600;">Media Superior</span>
                                        <span class="badge" style="background:#7b1fa2; font-size: 0.78rem; font-weight: 600;">Superior</span>
                                    </div>
                                </div>
                            </div>

                            <!-- DIVISIÓN 2: MÉTRICA Y LECTURA DE DATOS -->
                            <div class="col-12 col-xl-5 col-lg-6">
                                <div class="card modal-nacional-card h-100">
                                    <div class="mt-2">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                                            <div style="flex:1;">
                                                <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                                                <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">
                                                Al desagregar las experiencias de ciberacoso en el estado de Oaxaca según el nivel de escolaridad de las víctimas, se evidencia una distribución diferenciada según la complejidad de las conductas agresivas. La población con educación básica concentra la mayor proporción general de situaciones de ciberacoso, destacando principalmente en la recepción de mensajes y llamadas ofensivas, difusión no consentida de información personal y agresiones directas. Por su parte, en el nivel medio superior sobresale con especial intensidad la problemática vinculada a la comercialización o publicación no consentida de material con contenido sexual íntimo. En contraste, las personas con estudios de nivel superior presentan una incidencia marcadamente más alta en conductas de insinuaciones o propuestas sexuales no deseadas, críticas basadas en apariencia o condición social, y rastreo o suplantación en plataformas digitales. 
                                                </p>
                                            </div>
                                        </div>

                                        <small class="text-muted d-block mt-3" style="font-size: 0.74rem;">Fuente: INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos (Cuadro 1.46).</small>
                                        <div class="mt-4 pt-3 border-top">
                                            <a href="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g4" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-decoration-none py-1 px-2" style="font-size: 0.72rem; border-radius: 6px;">
                                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; color: #7b1fa2;"></i> Consultar Cuadro 1.46 oficial (MOCIBA)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CUADRO DE CRÉDITOS Y FUENTES INEGI -->
                        <div class="card p-3 border-0 mt-3 mb-2 shadow-sm" data-fuente-cuadro="ciberacoso" style="background-color: #6c757d; color: #ffffff; border-radius: 8px;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="fw-bold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px;">Fuentes oficiales:</div>
                                    <div data-cuadro-linea="1" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?px=MOCIBA2025_pre-cib_es&bd=mociba" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g1" class="text-white text-decoration-underline">1. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Prevalencia de ciberacoso en las personas de 12 años y más durante los últimos 12 meses por entidad federativa y sexo de la víctima (Oaxaca · Mujeres).</a>
                                    </div>
                                    <div data-cuadro-linea="2" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g2" class="text-white text-decoration-underline">2. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.27: Población de mujeres de 12 años y más según tipo de persona identificada (Oaxaca · Estimaciones puntuales).</a>
                                    </div>
                                    <div data-cuadro-linea="3" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g3" class="text-white text-decoration-underline">3. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.45: Situaciones de ciberacoso según el medio digital más frecuente (Oaxaca · Estimaciones puntuales).</a>
                                    </div>
                                    <div data-cuadro-linea="4" style="font-size: 0.8rem; line-height: 1.4;">
                                        <a href="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" target="_blank" rel="noopener noreferrer" data-fuente-link="link_cib_g4" class="text-white text-decoration-underline">4. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.46: Situaciones de ciberacoso experimentadas según nivel de escolaridad (Oaxaca · Estimaciones puntuales).</a>
                                    </div>
                                </div>
                                <div class="text-end" data-cuadro-derechos="true" style="font-size: 0.78rem; opacity: 0.95;">
                                    Derechos Reservados © INEGI
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- LAYOUT TEMÁTICO DESARROLLO SUSTENTABLE (PORTAL OFICIAL SIODS AGENDA 2030) -->
                    <div id="layoutTematicoSustentable" class="d-none">

                        <div class="card bg-white border rounded-3 p-3 shadow-sm mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
                                <div>
                                    <h5 class="fw-bold mb-1 text-dark">
                                        <i class="fa-solid fa-globe text-secondary me-2"></i>
                                        México | SIODS | Sistema de Información de los Objetivos de Desarrollo Sostenible
                                    </h5>
                                    <div class="small text-muted">
                                        Plataforma oficial: <a href="https://agenda2030.mx/#/home" target="_blank" rel="noopener noreferrer" class="text-decoration-underline text-dark fw-bold">https://agenda2030.mx/#/home</a>
                                    </div>
                                </div>
                                <div>
                                    <a href="https://agenda2030.mx/#/home" target="_blank" rel="noopener noreferrer" class="btn btn-dark fw-bold px-3 py-2 btn-sm rounded-2">
                                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Abrir portal en ventana completa
                                    </a>
                                </div>
                            </div>

                            <!-- Visor del Portal SIODS -->
                            <div class="border rounded-2 overflow-hidden bg-light position-relative" style="height: 680px;">
                                <iframe id="iframeSiodsPortal"
                                        src="about:blank" 
                                        data-src="https://agenda2030.mx/#/home"
                                        style="width: 100%; height: 100%; border: none;" 
                                        title="México | SIODS | Sistema de Información de los Objetivos de Desarrollo Sostenible"
                                        loading="lazy">
                                </iframe>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top text-muted small flex-wrap gap-2">
                                <span>
                                    <i class="fa-solid fa-circle-info me-1"></i> Si el portal oficial no carga dentro del recuadro por políticas de seguridad del sitio, haz clic en el botón superior para visitarlo directamente.
                                </span>
                                <a href="https://agenda2030.mx/#/home" target="_blank" rel="noopener noreferrer" class="text-dark fw-bold">
                                    Visitar agenda2030.mx <i class="fa-solid fa-chevron-right ms-1"></i>
                                </a>
                            </div>
                        </div>

                    </div>

                </div> <!-- Cierra modal-body -->

                <div class="modal-footer bg-white px-4 py-3 border-top d-flex justify-content-end align-items-center" id="modalTematicoFooter">
                    <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" data-bs-dismiss="modal">
                        Cerrar <i class="fa-solid fa-arrow-down ms-1"></i>
                    </button>
                </div>

            </div> <!-- modal-content -->
        </div> <!-- modal-dialog -->
    </div> 
    <!-- modalTematico -->
    <!-- El acceso administrativo (login, 2FA y recuperación) reside en login.php -->


    <!-- MODAL PRINCIPAL: PANEL DE CONTROL Y ADMINISTRADOR SAAS  -->
   
    <div class="modal" id="modalAdmin" tabindex="-1" aria-labelledby="modalAdminLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content admin-fullscreen-content border-0 p-0">
                
                <div class="admin-dashboard-layout">

                    <!-- SIDEBAR IZQUIERDA -->
                    <aside class="admin-sidebar" id="adminSidebar">
                        <!-- Perfil Administradora -->
                        <div class="admin-sidebar-header-profile">
                            <div class="admin-perfil-card mb-0">
                                <div class="admin-avatar-container" onclick="document.getElementById('adminAvatarInput').click()" title="Haz clic para cambiar foto">
                                    <img id="adminAvatarImg" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 128 128'%3E%3Ccircle cx='64' cy='64' r='64' fill='%23f3e8f1'/%3E%3Cpath d='M64 26a24 24 0 100 48 24 24 0 000-48zm0 58c-26.7 0-50 14.7-50 34v10h100v-10c0-19.3-23.3-34-50-34z' fill='%23c2185b'/%3E%3C/svg%3E" class="admin-avatar-img" alt="Foto Administradora">
                                    <div class="admin-avatar-camera-badge" title="Cambiar foto">
                                        <i class="fa-solid fa-camera"></i>
                                    </div>
                                    <input type="file" id="adminAvatarInput" accept="image/*" class="d-none" onchange="AdminDatosUI.subirFotoPerfil(event)">
                                </div>
                                <div class="admin-perfil-info">
                                    <div class="admin-perfil-saludo">Bienvenida,</div>
                                    <div class="admin-perfil-nombre" id="adminSidebarNombre"><?= htmlspecialchars($sesionValida && !empty($_SESSION['admin_nombre']) ? (string)$_SESSION['admin_nombre'] : 'Soledad Venegas', ENT_QUOTES, 'UTF-8') ?></div>
                                    <span class="badge admin-perfil-rol" id="adminSidebarRol"><?= htmlspecialchars($esAdminPrincipalInicial || !$sesionValida ? 'Administradora General' : (($rolInicial !== '' && $rolInicial !== 'usuario') ? $rolInicial : 'Colaboradora'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="mt-1">
                                        <button type="button" id="btnEliminarFotoPerfil" class="btn btn-link p-0 text-decoration-none d-none" style="font-size: 0.72rem; color: #5b21b6;" onclick="AdminDatosUI.eliminarFotoPerfil()" title="Eliminar foto de perfil">
                                            <i class="fa-solid fa-trash-can me-1"></i>Eliminar foto
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Buscador de categorías -->
                        <div class="admin-sidebar-search">
                            <div class="admin-search-wrapper">
                                <i class="fa-solid fa-magnifying-glass admin-search-icon"></i>
                                <input type="text" class="admin-search-input" placeholder="Buscar categoría..." oninput="AdminMenuDashboard.filtrarCategorias(this.value)">
                            </div>
                        </div>

                        <!-- MENÚ LATERAL DE CATEGORÍAS ADMINISTRATIVAS -->
                        <div class="admin-sidebar-nav">
                            <ul class="admin-menu-list" id="adminSidebarMenu">
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn active" data-cat="inicio" onclick="AdminMenuDashboard.seleccionar('inicio')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-house menu-icon"></i>
                                            <span class="menu-label">Inicio</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <!-- CREAR USUARIA (EXCLUSIVO ADMINISTRADORA PRINCIPAL, DEBAJO DE INICIO) -->
                                <li class="admin-menu-item<?= $esAdminPrincipalInicial ? '' : ' d-none' ?>" id="menuItemCrearUsuario">
                                    <button type="button" class="admin-menu-btn" data-cat="usuarios" onclick="AdminMenuDashboard.seleccionar('usuarios')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-user-plus menu-icon"></i>
                                            <span class="menu-label">Crear Usuaria</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <!-- 2 BOTONES INICIALES: NACIONAL Y ESTATAL -->
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="nacional" onclick="AdminMenuDashboard.seleccionar('nacional')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-earth-americas menu-icon"></i>
                                            <span class="menu-label">Nivel Nacional</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="estatal" onclick="AdminMenuDashboard.seleccionar('estatal')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-location-dot menu-icon"></i>
                                            <span class="menu-label">Nivel Estatal (Oaxaca)</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <!-- LAS 6 CATEGORÍAS INSTITUCIONALES (MENSUAL Y ANUAL) -->
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="atendidas" onclick="AdminMenuDashboard.seleccionar('atendidas')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-people-group menu-icon"></i>
                                            <span class="menu-label">Atendidas</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="psicologia" onclick="AdminMenuDashboard.seleccionar('psicologia')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-hand-holding-heart menu-icon"></i>
                                            <span class="menu-label">Psicología</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="juicios" onclick="AdminMenuDashboard.seleccionar('juicios')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-scale-balanced menu-icon"></i>
                                            <span class="menu-label">Juicios y Asesoría Legal</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="feminicidios" onclick="AdminMenuDashboard.seleccionar('feminicidios')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-ribbon menu-icon"></i>
                                            <span class="menu-label">Feminicidios</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="talleres" onclick="AdminMenuDashboard.seleccionar('talleres')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-chalkboard-user menu-icon"></i>
                                            <span class="menu-label">Talleres y Capacitación</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="proyectos" onclick="AdminMenuDashboard.seleccionar('proyectos')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-diagram-project menu-icon"></i>
                                            <span class="menu-label">Proyectos</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <!-- DIMENSIONES ESTADÍSTICAS INEGI -->
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="salud" onclick="AdminMenuDashboard.seleccionar('salud')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-heart-pulse menu-icon"></i>
                                            <span class="menu-label">Salud (Mujeres y Niñas)</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="educacion" onclick="AdminMenuDashboard.seleccionar('educacion')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-graduation-cap menu-icon"></i>
                                            <span class="menu-label">Educación y STEM</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="vivienda" onclick="AdminMenuDashboard.seleccionar('vivienda')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-house-chimney menu-icon"></i>
                                            <span class="menu-label">Vivienda y Servicios</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="ingreso" onclick="AdminMenuDashboard.seleccionar('ingreso')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-hand-holding-dollar menu-icon"></i>
                                            <span class="menu-label">Ingreso y Empleo</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="lenguas" onclick="AdminMenuDashboard.seleccionar('lenguas')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-language menu-icon"></i>
                                            <span class="menu-label">Lenguas Indígenas</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="violencia" onclick="AdminMenuDashboard.seleccionar('violencia')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-shield-heart menu-icon"></i>
                                            <span class="menu-label">Violencia Familiar</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <li class="admin-menu-item">
                                    <button type="button" class="admin-menu-btn" data-cat="ciberacoso" onclick="AdminMenuDashboard.seleccionar('ciberacoso')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-laptop-code menu-icon"></i>
                                            <span class="menu-label">Ciberacoso</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <!-- ACTUALIZACIÓN DE FUENTES Y METADATOS -->
                                <li class="admin-menu-item" id="menuItemFuentes">
                                    <button type="button" class="admin-menu-btn" data-cat="fuentes" onclick="AdminMenuDashboard.seleccionar('fuentes')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-book-bookmark menu-icon"></i>
                                            <span class="menu-label">Fuentes Oficiales</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                                <!-- LOGO DEL LOGIN (EXCLUSIVO ADMINISTRADORA) -->
                                <li class="admin-menu-item<?= ($esAdminPrincipalInicial || !$sesionValida) ? '' : ' d-none' ?>" id="menuItemApariencia">
                                    <button type="button" class="admin-menu-btn" data-cat="apariencia" onclick="AdminMenuDashboard.seleccionar('apariencia')">
                                        <div class="admin-btn-left">
                                            <i class="fa-solid fa-image menu-icon"></i>
                                            <span class="menu-label">Logo del Login</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right menu-chevron"></i>
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="admin-sidebar-footer">
                            <button type="button" class="btn-sidebar-logout" onclick="AdminDatosUI.cerrarSesion()" title="Cerrar sesión de administración">
                                <i class="fa-solid fa-right-from-bracket me-2"></i> Cerrar Sesión
                            </button>
                        </div>
                    </aside>

                    <!-- WORKSPACE DERECHO -->
                    <main class="admin-workspace">
                        
                        <header class="admin-workspace-topbar">
                            <div>
                                <h4 class="admin-topbar-title mb-0" id="adminWorkspaceTitle">
                                    Panel de Administración General
                                </h4>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="admin-topbar-quick-actions d-flex align-items-center gap-2 d-none" id="adminQuickActionsGroup">
                                    <button type="button" class="btn-topbar-action" onclick="AdminDatosUI.deshacerCambioPrevio()" title="Deshacer último cambio">
                                        <i class="fa-solid fa-rotate-left"></i> Deshacer
                                    </button>
                                    <button type="button" class="btn-topbar-action" onclick="AdminDatosUI.exportarCategoria()" title="Respaldo">
                                        <i class="fa-solid fa-file-excel"></i> Respaldo
                                    </button>
                                    <button type="button" class="btn-topbar-action btn-topbar-reset" onclick="AdminDatosUI.solicitarRestablecer()" title="Restablecer">
                                        <i class="fa-solid fa-arrows-rotate"></i> Restablecer
                                    </button>
                                </div>
                                <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" onclick="AdminDatosUI.cerrarModalAdmin()" aria-label="Cerrar" title="Cerrar panel"></button>
                            </div>
                        </header>

                        <!-- Toast Flotante de Acciones -->
                        <div id="adminToastAuto" class="admin-toast-flotante d-none">
                            <i class="fa-solid fa-circle-check text-success fs-4"></i>
                            <span id="adminToastAutoTexto">¡Cambios guardados con éxito!</span>
                        </div>

                        <!-- Banner de Confirmación Restablecer -->
                        <div id="adminConfirmBanner" class="admin-confirm-banner d-none mx-4 mt-2">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 28px; height: 28px; background: #fff3e0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #e65100; font-size: 0.95rem; flex-shrink: 0;">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                </div>
                                <div>
                                    <strong class="text-dark d-block" style="font-size: 0.86rem; line-height: 1.2;">¿Deseas restablecer los datos?</strong>
                                    <span class="text-muted" style="font-size: 0.76rem;">Sustituirá las modificaciones por los datos originales.</span>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1" style="font-size: 0.8rem;" onclick="AdminDatosUI.cancelarRestablecer()">
                                    Cancelar
                                </button>
                                <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 py-1 fw-bold" style="font-size: 0.8rem;" onclick="AdminDatosUI.confirmarRestablecer()">
                                    <i class="fa-solid fa-arrows-rotate me-1"></i> Restablecer
                                </button>
                            </div>
                        </div>

                        <div class="admin-workspace-scroll">
                
                            <!-- PANTALLA DETALLE Y RECUADRO DE CATEGORÍA -->
                            <div id="adminPantallaDetalle">
                                <div class="d-flex justify-content-center mb-4">
                                    <div class="admin-categoria-recuadro recuadro-nacional" id="adminDetalleRecuadro">
                                        <span id="adminDetalleTitulo">
                                            <i class="fa-solid fa-earth-americas me-2"></i>NIVEL NACIONAL
                                        </span>
                                    </div>
                                </div>

                                <!-- 0. VISTA: INICIO / BIENVENIDA GENERAL -->
                                <div id="adminView_inicio" class="admin-form-box">
                                    <div class="text-center py-5" style="min-height: 480px; display: flex; flex-direction: column; align-items: center; justify-content: center; background: #ffffff; border-radius: 16px; border: 1.5px dashed #cbd5e1; padding: 3rem 2rem;">
                                        <div style="width: 76px; height: 76px; border-radius: 50%; background: #fce4ec; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem; box-shadow: 0 4px 14px rgba(225, 29, 72, 0.15);">
                                            <i class="fa-solid fa-house" style="font-size: 2.2rem; color: #c2185b;"></i>
                                        </div>
                                        <h4 class="fw-bold text-dark mb-2" id="adminInicioTitulo"><?= htmlspecialchars($sesionValida && !empty($_SESSION['admin_nombre']) ? ($esAdminPrincipalInicial ? 'Panel de Administración General' : 'Portal de ' . (string)$_SESSION['admin_nombre']) : 'Panel de Administración General', ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p class="text-muted fs-6 mb-0" style="max-width: 580px; line-height: 1.6;">
                                            Bienvenida, <span id="adminInicioSaludoNombre"><?= htmlspecialchars($sesionValida && !empty($_SESSION['admin_nombre']) ? (string)$_SESSION['admin_nombre'] : 'Soledad Venegas', ENT_QUOTES, 'UTF-8') ?></span>. Selecciona una categoría del menú lateral para consultar o editar la información oficial en tiempo real.
                                        </p>
                                    </div>
                                </div>

                                <!-- 1. VISTA: NIVEL NACIONAL -->
                                <div id="adminView_nacional" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-earth-americas me-2" style="color: #c2185b;"></i> Selecciona la Entidad Federativa
                                            </h5>
                                            <span class="badge bg-light text-secondary border px-3 py-1">INEGI Censo 2020</span>
                                        </div>

                                        <div class="mb-4">
                                            <label class="form-label fw-bold text-dark mb-1" for="selectAdminEstado">
                                            </label>
                                            <select id="selectAdminEstado" class="form-select form-select-lg fw-bold" style="border: 2px solid #ebdbe9; border-radius: 12px; color: #4a154b;" onchange="AdminDatosUI.cambiarEstadoNacional(this.value)">
                                            </select>
                                        </div>

                                        <div class="row g-3 mb-3">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label small fw-bold text-muted mb-1">Población Total:</label>
                                                <input type="number" step="1" id="inputAdminPobTotal" class="form-control form-control-lg fw-bold" placeholder="0" oninput="AdminDatosUI.recalcularNacional('total')">
                                            </div>
                                            <div class="col-12 col-md-4">
                                                <label class="form-label small fw-bold text-muted mb-1">Población Mujeres:</label>
                                                <input type="number" step="1" id="inputAdminMujeres" class="form-control form-control-lg fw-bold" placeholder="0" oninput="AdminDatosUI.recalcularNacional('mujeres')">
                                            </div>
                                            <div class="col-12 col-md-4">
                                                <label class="form-label small fw-bold text-muted mb-1">Población Hombres:</label>
                                                <input type="number" step="1" id="inputAdminHombres" class="form-control form-control-lg fw-bold" placeholder="0" oninput="AdminDatosUI.recalcularNacional('hombres')">
                                            </div>
                                        </div>

                                        <!-- Cálculo Automático -->
                                        <div class="p-3 rounded-3 mb-4" style="background: #fdf8fb; border: 1px solid #ebdbe9;">
                                            <div class="d-flex flex-wrap gap-4 align-items-center">
                                                <div>
                                                    <span class="small text-muted fw-bold d-block">Cálculo Automático % Mujeres:</span>
                                                    <span id="calcNacPctMujeres" class="fs-5 fw-bold" style="color: #c2185b;">51.2%</span>
                                                </div>
                                                <div>
                                                    <span class="small text-muted fw-bold d-block">Cálculo Automático % Hombres:</span>
                                                    <span id="calcNacPctHombres" class="fs-5 fw-bold text-primary">48.8%</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarNacional()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. VISTA: NIVEL ESTATAL (OAXACA) -->
                                <div id="adminView_estatal" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-location-dot me-2 text-danger"></i> Indicadores Demográficos - Nivel Estatal (Oaxaca)
                                            </h5>
                                            <span class="badge bg-light text-secondary border px-3 py-1">INEGI Censo 2020</span>
                                        </div>
                                        <div class="row g-3 mb-3">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label small fw-bold text-muted mb-1">Población Total Oaxaca:</label>
                                                <input type="number" step="1" id="inputAdminOaxTotal" class="form-control form-control-lg fw-bold" placeholder="0" oninput="AdminDatosUI.recalcularEstatal('total')">
                                            </div>
                                            <div class="col-12 col-md-4">
                                                <label class="form-label small fw-bold text-muted mb-1">Mujeres Oaxaca:</label>
                                                <input type="number" step="1" id="inputAdminOaxMujeres" class="form-control form-control-lg fw-bold" placeholder="0" oninput="AdminDatosUI.recalcularEstatal('mujeres')">
                                            </div>
                                            <div class="col-12 col-md-4">
                                                <label class="form-label small fw-bold text-muted mb-1">Hombres Oaxaca:</label>
                                                <input type="number" step="1" id="inputAdminOaxHombres" class="form-control form-control-lg fw-bold" placeholder="0" oninput="AdminDatosUI.recalcularEstatal('hombres')">
                                            </div>
                                        </div>

                                        <!-- Cálculo Automático Estatal -->
                                        <div class="p-3 rounded-3 mb-4" style="background: #fdf8fb; border: 1px solid #ebdbe9;">
                                            <div class="d-flex flex-wrap gap-4 align-items-center">
                                                <div>
                                                    <span class="small text-muted fw-bold d-block">Cálculo Automático % Mujeres:</span>
                                                    <span id="calcEstPctMujeres" class="fs-5 fw-bold" style="color: #c2185b;">52.2%</span>
                                                </div>
                                                <div>
                                                    <span class="small text-muted fw-bold d-block">Cálculo Automático % Hombres:</span>
                                                    <span id="calcEstPctHombres" class="fs-5 fw-bold text-primary">47.8%</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarEstatal()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- VISTAS DE LAS 6 CATEGORÍAS INSTITUCIONALES (REGISTRO MENSUAL Y ANUAL) -->
                                <div id="adminView_atendidas" class="admin-form-box d-none">
                                    <div id="adminInstContainer_atendidas"></div>
                                </div>

                                <div id="adminView_psicologia" class="admin-form-box d-none">
                                    <div id="adminInstContainer_psicologia"></div>
                                </div>

                                <div id="adminView_juicios" class="admin-form-box d-none">
                                    <div id="adminInstContainer_juicios"></div>
                                </div>

                                <div id="adminView_feminicidios" class="admin-form-box d-none">
                                    <div id="adminInstContainer_feminicidios"></div>
                                </div>

                                <div id="adminView_talleres" class="admin-form-box d-none">
                                    <div id="adminInstContainer_talleres"></div>
                                </div>

                                <div id="adminView_proyectos" class="admin-form-box d-none">
                                    <div id="adminInstContainer_proyectos"></div>
                                </div>

                                <!-- 4. VISTA: SALUD  -->
                                <div id="adminView_salud" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-heart-pulse me-2" style="color: #c2185b;"></i> Salud y Mortalidad en Mujeres 
                                            </h5>
                                        </div>

                                        <!-- Cat 1: Principales Causas de Defunción (10 Enfermedades) -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-danger me-2">1</span> 10 Principales Causas de Defunción en Mujeres 
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Enfermedades endocrinas y metabólicas:</label>
                                                    <input type="number" step="1" id="salud_enf_endocrinas" class="form-control form-control-sm fw-semibold" value="2622">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Enfermedades isquémicas del corazón:</label>
                                                    <input type="number" step="1" id="salud_enf_corazon" class="form-control form-control-sm fw-semibold" value="2367">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otras del aparato digestivo:</label>
                                                    <input type="number" step="1" id="salud_enf_digestivo" class="form-control form-control-sm fw-semibold" value="894">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otras del aparato respiratorio:</label>
                                                    <input type="number" step="1" id="salud_enf_respiratorio" class="form-control form-control-sm fw-semibold" value="862">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Enfermedades cerebrovasculares:</label>
                                                    <input type="number" step="1" id="salud_enf_cerebrovascular" class="form-control form-control-sm fw-semibold" value="799">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Enfermedades hipertensivas:</label>
                                                    <input type="number" step="1" id="salud_enf_hipertensiva" class="form-control form-control-sm fw-semibold" value="707">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Tumores de órganos digestivos:</label>
                                                    <input type="number" step="1" id="salud_enf_tumores_dig" class="form-control form-control-sm fw-semibold" value="606">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Tumores de órganos genitourinarios:</label>
                                                    <input type="number" step="1" id="salud_enf_tumores_gen" class="form-control form-control-sm fw-semibold" value="367">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Enfermedades del aparato urinario:</label>
                                                    <input type="number" step="1" id="salud_enf_urinario" class="form-control form-control-sm fw-semibold" value="337">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Tumores mama, piel y tejidos blandos:</label>
                                                    <input type="number" step="1" id="salud_enf_tumores_mama" class="form-control form-control-sm fw-semibold" value="287">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 2: Suicidio en Mujeres -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-secondary me-2">2</span> Defunciones por Suicidio en Mujeres
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Ahorcamiento o sofocación:</label>
                                                    <input type="number" step="1" id="salud_suicidio_ahorcamiento" class="form-control form-control-sm" value="33">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Envenenamiento:</label>
                                                    <input type="number" step="1" id="salud_suicidio_envenenamiento" class="form-control form-control-sm" value="7">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Disparo de arma de fuego:</label>
                                                    <input type="number" step="1" id="salud_suicidio_arma" class="form-control form-control-sm" value="1">
                                                </div>
                                                  <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Otra causa:</label>
                                                    <input type="number" step="1" id="salud_Otra_causa" class="form-control form-control-sm" value="0">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 3: Cáncer de Mama -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-primary me-2">3</span> Defunciones registradas por tumor maligno de la mama
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">15-19 años:</label>
                                                    <input type="number" step="1" id="salud_mama_15_19" class="form-control form-control-sm" value="0">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">20 a 24 años:</label>
                                                    <input type="number" step="1" id="salud_mama_20_24" class="form-control form-control-sm" value="0">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">25 a 29 años:</label>
                                                    <input type="number" step="1" id="salud_mama_25_29" class="form-control form-control-sm" value="2">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">30 a 34 años:</label>
                                                    <input type="number" step="1" id="salud_mama_30_34" class="form-control form-control-sm" value="4">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">35 a 39 años:</label>
                                                    <input type="number" step="1" id="salud_mama_35_39" class="form-control form-control-sm" value="11">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">40 a 44 años:</label>
                                                    <input type="number" step="1" id="salud_mama_40_44" class="form-control form-control-sm" value="19">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">45 a 49 años:</label>
                                                    <input type="number" step="1" id="salud_mama_45_49" class="form-control form-control-sm" value="18">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">50 a 54 años:</label>
                                                    <input type="number" step="1" id="salud_mama_50_54" class="form-control form-control-sm" value="23">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">55 a 59 años:</label> 
                                                    <input type="number" step="1" id="salud_mama_55_59" class="form-control form-control-sm" value="19">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">60 a 64 años:</label> 
                                                    <input type="number" step="1" id="salud_mama_60_64" class="form-control form-control-sm" value="24">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">65 a 69 años:</label> 
                                                    <input type="number" step="1" id="salud_mama_65_69" class="form-control form-control-sm" value="30">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">70 a 74 años:</label>
                                                    <input type="number" step="1" id="salud_mama_70_74" class="form-control form-control-sm" value="22">
                                                </div>
                                                <div class="col-6 col-md-3"> 
                                                    <label class="small text-muted">75 a 79 años:</label>
                                                    <input type="number" step="1" id="salud_mama_75_79" class="form-control form-control-sm" value="10">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">80 a 84 años:</label> 
                                                    <input type="number" step="1" id="salud_mama_80_84" class="form-control form-control-sm" value="16">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">85 años y más:</label>
                                                    <input type="number" step="1" id="salud_mama_85_mas" class="form-control form-control-sm" value="12">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">No especificado:</label>
                                                    <input type="number" step="1" id="salud_mama_noesp" class="form-control form-control-sm" value="0">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 4: Diabetes Mellitus -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-warning text-dark me-2">4</span> Defunciones registradas por Diabetes Mellitus en Mujeres
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">0 a 4 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_0_4" class="form-control form-control-sm" value="0">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">5 a 9 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_5_9" class="form-control form-control-sm" value="0">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">10 a 14 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_10_14" class="form-control form-control-sm" value="0">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">15 a 19 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_15_19" class="form-control form-control-sm" value="3">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">20 a 24 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_20_24" class="form-control form-control-sm" value="3">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">25 a 29 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_25_29" class="form-control form-control-sm" value="8">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">30 a 34 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_30_34" class="form-control form-control-sm" value="10">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">35 a 39 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_35_39" class="form-control form-control-sm" value="17">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">40 a 44 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_40_44" class="form-control form-control-sm" value="59">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">45 a 49 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_45_49" class="form-control form-control-sm" value="80">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">50 a 54 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_50_54" class="form-control form-control-sm" value="170">
                                                </div> 
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">55 a 59 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_55_59" class="form-control form-control-sm" value="230">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">60 a 64 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_60_64" class="form-control form-control-sm" value="291">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">65 a 69 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_65_69" class="form-control form-control-sm" value="336">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">70 a 74 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_70_74" class="form-control form-control-sm" value="359">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">75 a 79 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_75_79" class="form-control form-control-sm" value="313">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">80 a 84 años:</label>
                                                    <input type="number" step="1" id="salud_diabetes_80_84" class="form-control form-control-sm" value="294">
                                                </div>
                                                 <div class="col-6 col-md-3">
                                                    <label class="small text-muted">85 y más:</label>
                                                    <input type="number" step="1" id="salud_diabetes_85_mas" class="form-control form-control-sm" value="347">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">No especificado:</label>
                                                    <input type="number" step="1" id="salud_diabetes_noesp" class="form-control form-control-sm" value="1">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 5: Mortalidad Materna -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-info text-dark me-2">5</span> Mortalidad Materna
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Tumores genitourinarios:</label>
                                                    <input type="number" step="1" id="salud_materna_genitourinarios" class="form-control form-control-sm" value="2">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Tumor de la placenta:</label>
                                                    <input type="number" step="1" id="salud_materna_placenta" class="form-control form-control-sm" value="2">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Causas obstétricas directas:</label>
                                                    <input type="number" step="1" id="salud_materna_directas" class="form-control form-control-sm" value="24">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otro aborto:</label>
                                                    <input type="number" step="1" id="salud_materna_aborto" class="form-control form-control-sm" value="1">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Edema, proteinuria y trastornos hipertensivos:</label>
                                                    <input type="number" step="1" id="salud_materna_hipertensivos" class="form-control form-control-sm" value="3">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Atención al feto:</label>
                                                    <input type="number" step="1" id="salud_materna_feto" class="form-control form-control-sm" value="1">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Infección de las vías urinarias:</label>
                                                    <input type="number" step="1" id="salud_materna_infeccion" class="form-control form-control-sm" value="1">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Diabetes mellitus en el embarazo:</label>
                                                    <input type="number" step="1" id="salud_materna_diabetes" class="form-control form-control-sm" value="1">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Hemorragia postparto:</label>
                                                    <input type="number" step="1" id="salud_materna_hemorragia" class="form-control form-control-sm" value="6">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otras complicaciones del parto:</label>
                                                    <input type="number" step="1" id="salud_materna_complicaciones" class="form-control form-control-sm" value="3">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Causas directas no aborto:</label>
                                                    <input type="number" step="1" id="salud_materna_directas_no_aborto" class="form-control form-control-sm" value="7">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Muerte obstétrica no especificada:</label>
                                                    <input type="number" step="1" id="salud_materna_no_especificada" class="form-control form-control-sm" value="1">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Causas obstétricas indirectas:</label>
                                                    <input type="number" step="1" id="salud_materna_indirectas" class="form-control form-control-sm" value="6">
                                                </div>

                                            </div>
                                        </div>

                                        <!-- Cat 6: Mortalidad Infantil -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-success me-2">6</span> Mortalidad Infantil
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Afecciones período perinatal:</label>
                                                    <input type="number" step="1" id="salud_infantil_perinatal" class="form-control form-control-sm" value="105">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Malformaciones congénitas:</label>
                                                    <input type="number" step="1" id="salud_infantil_malformaciones" class="form-control form-control-sm" value="53">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otras del aparato respiratorio:</label>
                                                    <input type="number" step="1" id="salud_infantil_respiratorio" class="form-control form-control-sm" value="31">
                                                </div>
                                                 <div class="col-12 col-md-6"> 
                                                    <label class="small text-muted">Infecciosas intestinales:</label>
                                                    <input type="number" step="1" id="salud_infantil_intestinales" class="form-control form-control-sm" value="10">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otros accidentes y tardíos:</label>
                                                    <input type="number" step="1" id="salud_infantil_accidentes" class="form-control form-control-sm" value="7">
                                                </div>
                                                 <div class="col-12 col-md-6"> 
                                                    <label class="small text-muted">Enfermedades víricas:</label>
                                                    <input type="number" step="1" id="salud_infantil_viricas" class="form-control form-control-sm" value="5">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Síntomas y signos anormales:</label>
                                                    <input type="number" step="1" id="salud_infantil_sintomas" class="form-control form-control-sm" value="5">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otras enfermedades bacterianas:</label>
                                                    <input type="number" step="1" id="salud_infantil_bacterianas" class="form-control form-control-sm" value="4">
                                                </div>
                                                 <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Endocrinas y metabólicas:</label>
                                                    <input type="number" step="1" id="salud_infantil_endocrinas" class="form-control form-control-sm" value="4">
                                                </div> <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Enfermedades del sistema nervioso:</label>
                                                    <input type="number" step="1" id="salud_infantil_nervioso" class="form-control form-control-sm" value="3">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarSalud()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 5. VISTA: EDUCACIÓN  -->
                                <div id="adminView_educacion" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-graduation-cap me-2" style="color: #f57c00;"></i> Educación 
                                            </h5>
                                        </div>

                                        <!-- Cat 1: Aptitud para leer y escribir (6 a 14 años) -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-primary me-2">1</span> Aptitud para Leer y Escribir 
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Sabe leer y escribir:</label>
                                                    <input type="number" step="0.01" id="edu_aptitud_sabe" class="form-control form-control-sm" value="89.19">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No sabe leer y escribir:</label>
                                                    <input type="number" step="0.01" id="edu_aptitud_nosabe" class="form-control form-control-sm" value="10.23">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado :</label>
                                                    <input type="number" step="0.01" id="edu_aptitud_noesp" class="form-control form-control-sm" value="0">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 2: Tasa de Alfabetismo -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-success me-2">2</span> Alfabetismo en personas de 15 años y más
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Alfabeta:</label>
                                                    <input type="number" step="0.01" id="edu_alfa_si" class="form-control form-control-sm" value="88.35">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Analfabeta:</label>
                                                    <input type="number" step="0.01" id="edu_alfa_no" class="form-control form-control-sm" value="11.32">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado:</label>
                                                    <input type="number" step="0.01" id="edu_alfa_noesp" class="form-control form-control-sm" value="0">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 3: Matrícula Escolar por Nivel -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-warning text-dark me-2">3</span>  Mujeres inscritas por nivel educativo
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-6 col-md-4">
                                                    <label class="small text-muted">Inicial:</label>
                                                    <input type="number" step="1" id="edu_mat_inicial" class="form-control form-control-sm" value="3938">
                                                </div>
                                                <div class="col-6 col-md-4">
                                                    <label class="small text-muted">Preescolar:</label>
                                                    <input type="number" step="1" id="edu_mat_preescolar" class="form-control form-control-sm" value="84019">
                                                </div>
                                                <div class="col-6 col-md-4">
                                                    <label class="small text-muted">Primaria:</label>
                                                    <input type="number" step="1" id="edu_mat_primaria" class="form-control form-control-sm" value="239800">
                                                </div>
                                                <div class="col-6 col-md-4">
                                                    <label class="small text-muted">Secundaria:</label>
                                                    <input type="number" step="1" id="edu_mat_secundaria" class="form-control form-control-sm" value="110641">
                                                </div>
                                                <div class="col-6 col-md-4">
                                                    <label class="small text-muted">Media Superior:</label>
                                                    <input type="number" step="1" id="edu_mat_mediasup" class="form-control form-control-sm" value="78735">
                                                </div>
                                                <div class="col-6 col-md-4">
                                                    <label class="small text-muted">Superior:</label>
                                                    <input type="number" step="1" id="edu_mat_superior" class="form-control form-control-sm" value="48973">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 4: Grado Promedio y Nivel de Escolaridad -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-info text-dark me-2">4</span> Población de 15 años y más según nivel de escolaridad
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">Sin escolaridad:</label>
                                                    <input type="number" step="0.01" id="edu_esc_sinesc" class="form-control form-control-sm" value="9.78">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">Educación básica:</label>
                                                    <input type="number" step="0.01" id="edu_esc_basica" class="form-control form-control-sm" value="52.72">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">Media superior:</label>
                                                    <input type="number" step="0.01" id="edu_esc_mediasup" class="form-control form-control-sm" value="20.19">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">Superior:</label>
                                                    <input type="number" step="0.01" id="edu_esc_superior" class="form-control form-control-sm" value="16.98">
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="small text-muted">No especificado:</label>
                                                    <input type="number" step="0.01" id="edu_esc_noesp" class="form-control form-control-sm" value="0">
                                                </div>
                                            </div>
                                        </div> 

                                        <!-- Cat 5: Asistencia Escolar -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-dark me-2">5</span> Población de 3 años y más según asistencia escolar
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Asiste a la escuela:</label>
                                                    <input type="number" step="0.01" id="edu_asist_si" class="form-control form-control-sm" value="25.55">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No asiste a la escuela:</label>
                                                    <input type="number" step="0.01" id="edu_asist_no" class="form-control form-control-sm" value="74.13">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado:</label>
                                                    <input type="number" step="0.01" id="edu_asist_noesp" class="form-control form-control-sm" value="0">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarEducacion()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 6. VISTA: VIVIENDA  -->
                                <div id="adminView_vivienda" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-house-chimney me-2" style="color: #1565c0;"></i> Vivienda y Servicios 
                                            </h5>
                                        </div>

                                        <!-- Cat 1: Disponibilidad de Servicios Básicos -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-primary me-2">1</span> Viviendas Particulares según Disponibilidad de Servicios
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Disponen de energía eléctrica:</label>
                                                    <input type="number" step="1" id="viv_serv_electricidad" class="form-control form-control-sm" value="1093796">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Disponen de servicio sanitario:</label>
                                                    <input type="number" step="1" id="viv_serv_sanitario" class="form-control form-control-sm" value="1090470">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Disponen de drenaje:</label>
                                                    <input type="number" step="1" id="viv_serv_drenaje" class="form-control form-control-sm" value="901346">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Agua entubada dentro de la vivienda:</label>
                                                    <input type="number" step="1" id="viv_serv_agua" class="form-control form-control-sm" value="455703">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 2: Material Predominante en Pisos -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-secondary me-2">2</span> Material Predominante en Pisos de Vivienda
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Piso firme (cemento, madera, mosaico):</label>
                                                    <input type="number" step="1" id="viv_pisos_firme" class="form-control form-control-sm" value="969778">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Piso de tierra:</label>
                                                    <input type="number" step="1" id="viv_pisos_tierra" class="form-control form-control-sm" value="149170">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado:</label>
                                                    <input type="number" step="1" id="viv_pisos_noesp" class="form-control form-control-sm" value="2898">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarVivienda()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 7. VISTA: INGRESO   -->
                                <div id="adminView_ingreso" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-sack-dollar me-2" style="color: #2e7d32;"></i> Ingreso y Empleo
                                            </h5>
                                        </div>

                                        <!-- Cat 1: Ingreso Promedio Trimestral por Rubro -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-primary me-2">1</span> Ingreso Promedio Trimestral 
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Ingreso del trabajo:</label>
                                                    <input type="number" step="1" id="ing_rubro_trabajo" class="form-control form-control-sm" value="32613">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Renta de la propiedad:</label>
                                                    <input type="number" step="1" id="ing_rubro_renta" class="form-control form-control-sm" value="1992">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Transferencias:</label>
                                                    <input type="number" step="1" id="ing_rubro_transf" class="form-control form-control-sm" value="11587">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Estimación del alquiler de la vivienda:</label>
                                                    <input type="number" step="1" id="ing_rubro_alquiler" class="form-control form-control-sm" value="5811">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="small text-muted">Otros ingresos corrientes:</label>
                                                    <input type="number" step="1" id="ing_rubro_otros" class="form-control form-control-sm" value="22">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 2: Tasa de Desocupación Trimestral -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge bg-success me-2">2</span> Tasa de Desocupación Trimestral 
                                                </h6>
                                                
                                            </div>
                                            <div id="contenedorDesocupacionAnios">
<div class="row g-2 mb-2">
                                                <div class="col-12 fw-bold small text-muted" style="color: #2b7a78;">Año 2023 (Trimestres I a IV):</div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2023_1" class="form-control form-control-sm" placeholder="2023-I" value="1.35"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2023_2" class="form-control form-control-sm" placeholder="2023-II" value="1.22"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2023_3" class="form-control form-control-sm" placeholder="2023-III" value="1.94"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2023_4" class="form-control form-control-sm" placeholder="2023-IV" value="1.54"></div>
                                            </div>

                                            <div class="row g-2 mb-2">
                                                <div class="col-12 fw-bold small text-muted" style="color: #0077b6;">Año 2024 (Trimestres I a IV):</div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2024_1" class="form-control form-control-sm" placeholder="2024-I" value="1.42"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2024_2" class="form-control form-control-sm" placeholder="2024-II" value="1.20"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2024_3" class="form-control form-control-sm" placeholder="2024-III" value="1.05"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2024_4" class="form-control form-control-sm" placeholder="2024-IV" value="1.87"></div>
                                            </div>

                                            <div class="row g-2 mb-2">
                                                <div class="col-12 fw-bold small text-muted" style="color: #7b1fa2;">Año 2025 (Trimestres I a IV):</div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2025_1" class="form-control form-control-sm" placeholder="2025-I" value="1.63"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2025_2" class="form-control form-control-sm" placeholder="2025-II" value="1.08"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2025_3" class="form-control form-control-sm" placeholder="2025-III" value="1.66"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2025_4" class="form-control form-control-sm" placeholder="2025-IV" value="1.32"></div>
                                            </div>

                                            <div class="row g-2 mb-3">
                                                <div class="col-12 fw-bold small text-muted" style="color: #e65100;">Año 2026 (Trimestres I y II vigentes):</div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2026_1" class="form-control form-control-sm" placeholder="2026-I" value="1.16"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2026_2" class="form-control form-control-sm" placeholder="2026-II" value="0.80"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2026_3" class="form-control form-control-sm" placeholder="2026-III" value="0"></div>
                                                <div class="col-3"><input type="number" step="0.01" id="desoc_2026_4" class="form-control form-control-sm" placeholder="2026-IV" value="0"></div>
                                            </div>
                                            </div>
                                            <!-- Formulario dinámico para registrar Año 2027  -->
                                            <div class="p-2 rounded-2 border" style="background: #ffffff;">
                                                <div class="fw-bold small mb-1" style="color: #00897b;">
                                                    <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año (Ej. 2027):
                                                </div>
                                                <div class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-3">
                                                        <input type="number" step="1" id="desoc_nuevo_anio" class="form-control form-control-sm" placeholder="Año (ej. 2027)" value="2027">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.01" id="desoc_nuevo_q1" class="form-control form-control-sm" placeholder="Trim I">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.01" id="desoc_nuevo_q2" class="form-control form-control-sm" placeholder="Trim II">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.01" id="desoc_nuevo_q3" class="form-control form-control-sm" placeholder="Trim III">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.01" id="desoc_nuevo_q4" class="form-control form-control-sm" placeholder="Trim IV">
                                                    </div>
                                                </div>
                                                
                                            </div>
                                        </div>

                                <!-- Cat 3: Posición en la Ocupación de las Mujeres Trabajadoras -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge bg-success me-2">3</span> Posición en la Ocupación de las Mujeres Trabajadoras
                                                </h6>
                                            </div>
                                            <div id="contenedorIngresoOcupacionAnios"></div>
                                            <div class="p-2 rounded-2 border mt-2" style="background: #ffffff;">
                                                <div class="fw-bold small mb-2" style="color: #00897b;">
                                                    <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año:
                                                </div>
                                                <div class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-3">
                                                        <input type="number" step="1" id="ing_ocu_nuevo_anio" class="form-control form-control-sm" placeholder="Año (ej. 2026)">
                                                    </div>
                                                    <div class="col-6 col-md-4">
                                                        <input type="number" step="0.1" id="ing_ocu_nuevo_asalariada" class="form-control form-control-sm" placeholder="Asalariada (%)">
                                                    </div>
                                                    <div class="col-6 col-md-4">
                                                        <input type="number" step="0.1" id="ing_ocu_nuevo_informal" class="form-control form-control-sm" placeholder="Informal (%)">
                                                    </div>
                                                    <div class="col-12 col-md-1">
                                                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold" onclick="AdminDatosUI.agregarAnioIngresoOcupacion()" title="Agregar Año">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarIngreso()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 8. VISTA: LENGUAS INDÍGENAS  -->
                                <div id="adminView_lenguas" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-language me-2" style="color: #7b1fa2;"></i> Lenguas Indígenas 
                                            </h5>
                                        </div>

                                        <!-- Cat 1: Población Monolingüe -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge bg-primary me-2">1</span> Población de 3 años y más que no habla español
                                                </h6>
                                            </div>
                                            <div id="contenedorLenguasMonoAnios"></div>
                                            <div class="p-2 rounded-2 border mt-2" style="background: #ffffff;">
                                                <div class="fw-bold small mb-2" style="color: #00897b;">
                                                    <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año:
                                                </div>
                                                <div class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-4">
                                                        <input type="number" step="1" id="lenguas_mono_nuevo_anio" class="form-control form-control-sm" placeholder="Año (ej. 2025)">
                                                    </div>
                                                    <div class="col-12 col-md-7">
                                                        <input type="number" step="1" id="lenguas_mono_nuevo_val" class="form-control form-control-sm" placeholder="Población sin español">
                                                    </div>
                                                    <div class="col-12 col-md-1">
                                                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold" onclick="AdminDatosUI.agregarAnioLenguasMono()" title="Agregar Año">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 2: Condición de habla de lengua indígena y español -->
                                        <div class="p-3 rounded-3 mb-3 bg-light border">
                                            <h6 class="fw-bold mb-2 text-dark">
                                                <span class="badge bg-secondary me-2">2</span> Hablantes de lenguas indígenas de 3 años y más
                                            </h6>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Habla lengua indígena (%):</label>
                                                    <input type="number" step="0.01" id="lenguas_cond_si" class="form-control form-control-sm" value="29.39">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No habla lengua indígena (%):</label>
                                                    <input type="number" step="0.01" id="lenguas_cond_no" class="form-control form-control-sm" value="70.29">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado (%):</label>
                                                    <input type="number" step="0.01" id="lenguas_cond_noesp" class="form-control form-control-sm" value="0.32">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 3: Condición de autoadscripción indígena según condición de habla  -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #7b1fa2;">3</span> Gráfica 3: Autoadscripción indígena según condición de habla (Censo 2020)
                                                </h6>
                                            </div>

                                            <!-- Subcategoría 1: Habla lengua indígena -->
                                            <div class="fw-bold small text-muted mb-1 mt-2">
                                                <i class="fa-solid fa-comments me-1" style="color: #7b1fa2;"></i> Habla lengua indígena:
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Se considera indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_habla_si" class="form-control form-control-sm" value="97.76">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No se considera indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_habla_no" class="form-control form-control-sm" value="2.13">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_habla_noesp" class="form-control form-control-sm" value="0.11">
                                                </div>
                                            </div>

                                            <!-- Subcategoría 2: No habla lengua indígena -->
                                            <div class="fw-bold small text-muted mb-1">
                                                <i class="fa-solid fa-comment-slash me-1" style="color: #00897b;"></i> No habla lengua indígena:
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Se considera indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_nohabla_si" class="form-control form-control-sm" value="56.52">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No se considera indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_nohabla_no" class="form-control form-control-sm" value="43.17">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_nohabla_noesp" class="form-control form-control-sm" value="0.32">
                                                </div>
                                            </div>

                                            <!-- Subcategoría 3: No especificado -->
                                            <div class="fw-bold small text-muted mb-1">
                                                <i class="fa-solid fa-circle-question me-1" style="color: #546e7a;"></i> No especificado:
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Se considera indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_noesp_si" class="form-control form-control-sm" value="4.72">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No se considera indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_noesp_no" class="form-control form-control-sm" value="8.04">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_auto_noesp_noesp" class="form-control form-control-sm" value="87.24">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 4: Condición de comprensión de lengua indígena en no hablantes  -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #00897b;">4</span> Gráfica 4: Comprensión de lengua indígena en mujeres no hablantes (Censo 2020)
                                                </h6>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">Entiende lengua indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_comp_entiende" class="form-control form-control-sm" value="9.76">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No entiende lengua indígena (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_comp_noentiende" class="form-control form-control-sm" value="89.79">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="small text-muted">No especificado (Valor):</label>
                                                    <input type="number" step="0.01" id="lenguas_comp_noesp" class="form-control form-control-sm" value="0.45">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarLenguas()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 9. VISTA: VIOLENCIA CONTRA LAS MUJERES -->
                                <div id="adminView_violencia" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-shield-heart me-2" style="color: #c2185b;"></i> Violencia en el Ámbito Familiar
                                            </h5>
                                        </div>

                                        <!-- Cat 1: Prevalencia por Tipo de Violencia en el Ámbito Familiar  -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #c2185b;">1</span> Gráfica 1: Prevalencia por Tipo de Violencia en el Ámbito Familiar
                                                </h6>
                                            </div>
                                            <div id="contenedorViolenciaFamAnios"></div>
                                            <div class="p-2 rounded-2 border mt-2" style="background: #ffffff;">
                                                <div class="fw-bold small mb-2" style="color: #00897b;">
                                                    <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año:
                                                </div>
                                                <div class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-2">
                                                        <input type="number" step="1" id="violencia_fam_nuevo_anio" class="form-control form-control-sm" placeholder="Año (ej. 2026)">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.1" id="violencia_fam_nuevo_psico" class="form-control form-control-sm" placeholder="Psicológica (%)">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.1" id="violencia_fam_nuevo_econ" class="form-control form-control-sm" placeholder="Económica (%)">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.1" id="violencia_fam_nuevo_fisica" class="form-control form-control-sm" placeholder="Física (%)">
                                                    </div>
                                                    <div class="col-6 col-md-3">
                                                        <input type="number" step="0.1" id="violencia_fam_nuevo_total" class="form-control form-control-sm" placeholder="Total Familiar (%)">
                                                    </div>
                                                    <div class="col-12 col-md-1">
                                                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold" onclick="AdminDatosUI.agregarAnioViolenciaFam()" title="Agregar Año">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 2: Defunciones por Causas Externas  -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #c2185b;">2</span> Gráfica 2: Defunciones por Causas Externas en Mujeres
                                                </h6>
                                            </div>
                                            <div id="contenedorViolenciaDefAnios"></div>
                                            <div class="p-2 rounded-2 border mt-2" style="background: #ffffff;">
                                                <div class="fw-bold small mb-2" style="color: #00897b;">
                                                    <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año:
                                                </div>
                                                <div class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-3">
                                                        <input type="number" step="1" id="violencia_def_nuevo_anio" class="form-control form-control-sm" placeholder="Año (ej. 2025)">
                                                    </div>
                                                    <div class="col-4 col-md-2">
                                                        <input type="number" step="1" id="violencia_def_nuevo_suicidio" class="form-control form-control-sm" placeholder="Suicidios">
                                                    </div>
                                                    <div class="col-4 col-md-3">
                                                        <input type="number" step="1" id="violencia_def_nuevo_homicidio" class="form-control form-control-sm" placeholder="Homicidios">
                                                    </div>
                                                    <div class="col-4 col-md-3">
                                                        <input type="number" step="1" id="violencia_def_nuevo_accidentes" class="form-control form-control-sm" placeholder="Accidentales">
                                                    </div>
                                                    <div class="col-12 col-md-1">
                                                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold" onclick="AdminDatosUI.agregarAnioViolenciaDef()" title="Agregar Año">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 3: Prevalencia de Violencia durante la Infancia  -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #7b1fa2;">3</span> Gráfica 3: Prevalencia de Violencia durante la Infancia en Mujeres de Oaxaca
                                                </h6>
                                            </div>
                                            <div id="contenedorViolenciaInfAnios"></div>
                                            <div class="p-2 rounded-2 border mt-2" style="background: #ffffff;">
                                                <div class="fw-bold small mb-2" style="color: #00897b;">
                                                    <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año:
                                                </div>
                                                <div class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-2">
                                                        <input type="number" step="1" id="violencia_inf_nuevo_anio" class="form-control form-control-sm" placeholder="Año (ej. 2026)">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.1" id="violencia_inf_nuevo_total" class="form-control form-control-sm" placeholder="Total Infancia (%)">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.1" id="violencia_inf_nuevo_psico" class="form-control form-control-sm" placeholder="Psicológica (%)">
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <input type="number" step="0.1" id="violencia_inf_nuevo_fisica" class="form-control form-control-sm" placeholder="Física (%)">
                                                    </div>
                                                    <div class="col-6 col-md-3">
                                                        <input type="number" step="0.1" id="violencia_inf_nuevo_sexual" class="form-control form-control-sm" placeholder="Sexual (%)">
                                                    </div>
                                                    <div class="col-12 col-md-1">
                                                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold" onclick="AdminDatosUI.agregarAnioViolenciaInf()" title="Agregar Año">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 4: Prevalencia Total de Violencia a lo Largo de la Vida  -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #7b1fa2;">4</span> Gráfica 4: Prevalencia Total de Violencia contra las Mujeres a lo Largo de la Vida en Oaxaca
                                                </h6>
                                            </div>
                                            <div id="contenedorViolenciaVidaAnios"></div>
                                            <div class="p-2 rounded-2 border mt-2" style="background: #ffffff;">
                                                <div class="fw-bold small mb-2" style="color: #00897b;">
                                                    <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año:
                                                </div>
                                                <div class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-4">
                                                        <input type="number" step="1" id="violencia_vida_nuevo_anio" class="form-control form-control-sm" placeholder="Año (ej. 2026)">
                                                    </div>
                                                    <div class="col-12 col-md-7">
                                                        <input type="number" step="0.1" id="violencia_vida_nuevo_val" class="form-control form-control-sm" placeholder="Prevalencia Total (%)">
                                                    </div>
                                                    <div class="col-12 col-md-1">
                                                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold" onclick="AdminDatosUI.agregarAnioViolenciaVida()" title="Agregar Año">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarViolencia()">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 10. VISTA: CIBERACOSO (MOCIBA INEGI) -->
                                <div id="adminView_ciberacoso" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-laptop-code me-2" style="color: #d81b60;"></i> Ciberacoso contra las Mujeres 
                                            </h5>
                                        </div>

                                        <!-- Cat 1: Indicadores de Prevalencia -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #d81b60;">1</span> Gráfica 1: Prevalencia en Oaxaca (Mujeres de 12 años y más)
                                                </h6>
                                            </div>
                                            <div class="p-3 bg-white rounded-2 border mb-3">
                                                <div class="row g-3">
                                                    <div class="col-12 col-md-4">
                                                        <label class="form-label small fw-bold text-muted mb-1">
                                                            <i class="fa-solid fa-chart-column me-1" style="color: #d81b60;"></i> Estimaciones Puntuales (%):
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_estimacion" class="form-control" value="22.4">
                                                    </div>
                                                    <div class="col-6 col-md-4">
                                                        <label class="form-label small fw-bold text-muted mb-1">
                                                            <i class="fa-solid fa-arrow-down-short-wide me-1" style="color: #7b1fa2;"></i> Límite Inferior (%):
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_lim_inf" class="form-control" value="19.4">
                                                    </div>
                                                    <div class="col-6 col-md-4">
                                                        <label class="form-label small fw-bold text-muted mb-1">
                                                            <i class="fa-solid fa-arrow-up-wide-short me-1" style="color: #ad1457;"></i> Límite Superior (%):
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_lim_sup" class="form-control" value="25.4">
                                                    </div>
                                                    <div class="col-6 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1">
                                                            <i class="fa-solid fa-percent me-1" style="color: #00897b;"></i> Coeficiente de Variación (%):
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_coef_var" class="form-control" value="8.1">
                                                    </div>
                                                    <div class="col-6 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1">
                                                            <i class="fa-solid fa-calculator me-1" style="color: #e65100;"></i> Error Estándar (%):
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_error_std" class="form-control" value="1.8">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 2: Tipo de Persona Identificada que Efectuó el Ciberacoso (Cuadro 1.27) -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #8e24aa;">2</span> Gráfica 2: Tipo de Persona Identificada que Efectuó el Ciberacoso (Cuadro 1.27 · Oaxaca)
                                                </h6>
                                            </div>
                                            <div class="p-3 bg-white rounded-2 border mb-3">
                                                <div class="row g-3">
                                                    <div class="col-12">
                                                        <label class="form-label small fw-bold text-muted mb-1">
                                                            <i class="fa-solid fa-venus me-1" style="color: #4a154b;"></i> Población de mujeres que vivió ciberacoso en Oaxaca (Total):
                                                        </label>
                                                        <input type="number" step="1" id="ciber_tipo_total" class="form-control" value="322177">
                                                    </div>
                                                    <div class="col-12 col-md-4">
                                                        <div class="p-3 bg-light rounded-2 border h-100">
                                                            <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                                <span><i class="fa-solid fa-user-secret me-1" style="color: #d81b60;"></i> Solo desconocidas(os) (%):</span>
                                                            </label>
                                                            <input type="number" step="0.1" id="ciber_tipo_desconocidas_pct" class="form-control" value="62.3">
                                                            <label class="form-label small text-muted mt-2 mb-1" style="min-height: 22px; display: flex; align-items: flex-end;">Casos absolutos:</label>
                                                            <input type="number" step="1" id="ciber_tipo_desconocidas_abs" class="form-control form-control-sm" value="200855">
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-4">
                                                        <div class="p-3 bg-light rounded-2 border h-100">
                                                            <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                                <span><i class="fa-solid fa-user-group me-1" style="color: #8e24aa;"></i> Solo conocidas(os) (%):</span>
                                                            </label>
                                                            <input type="number" step="0.1" id="ciber_tipo_conocidas_pct" class="form-control" value="30.1">
                                                            <label class="form-label small text-muted mt-2 mb-1" style="min-height: 22px; display: flex; align-items: flex-end;">Casos absolutos:</label>
                                                            <input type="number" step="1" id="ciber_tipo_conocidas_abs" class="form-control form-control-sm" value="97010">
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-4">
                                                        <div class="p-3 bg-light rounded-2 border h-100">
                                                            <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                                <span><i class="fa-solid fa-people-arrows me-1" style="color: #e65100;"></i> Conocidas(os) y desconocidas(os) (%):</span>
                                                            </label>
                                                            <input type="number" step="0.1" id="ciber_tipo_ambas_pct" class="form-control" value="7.5">
                                                            <label class="form-label small text-muted mt-2 mb-1" style="min-height: 22px; display: flex; align-items: flex-end;">Casos absolutos:</label>
                                                            <input type="number" step="1" id="ciber_tipo_ambas_abs" class="form-control form-control-sm" value="24312">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 3: Situaciones de Ciberacoso y Medio Digital Más Frecuente (Cuadro 1.45) -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #d81b60;">3</span> Gráfica 3: Situaciones de ciberacoso y medio digital más frecuente (Cuadro 1.45 · Oaxaca)
                                                </h6>
                                            </div>
                                            <div class="p-3 bg-white rounded-2 border mb-3">
                                                <div class="row g-3">
                                                    <!-- 1. Mensajes ofensivos -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-whatsapp text-success me-1"></i> 1. Mensajes ofensivos (% · WhatsApp):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_mensajes_ofensivos" class="form-control form-control-sm" value="45.3">
                                                    </div>
                                                    <!-- 2. Llamadas ofensivas -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-solid fa-phone text-warning me-1"></i> 2. Llamadas ofensivas (% · Llamadas celular):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_llamadas_ofensivas" class="form-control form-control-sm" value="77.0">
                                                    </div>
                                                    <!-- 3. Críticas por apariencia o clase social -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-facebook text-primary me-1"></i> 3. Críticas apariencia/clase social (% · Facebook):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_criticas_apariencia" class="form-control form-control-sm" value="45.2">
                                                    </div>
                                                    <!-- 4. Suplantación de identidad -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-facebook text-primary me-1"></i> 4. Suplantación de identidad (% · Facebook):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_suplantacion" class="form-control form-control-sm" value="40.2">
                                                    </div>
                                                    <!-- 5. Contacto mediante identidades falsas -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-solid fa-phone text-warning me-1"></i> 5. Contacto identidades falsas (% · Llamadas celular):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_identidades_falsas" class="form-control form-control-sm" value="50.2">
                                                    </div>
                                                    <!-- 6. Rastreo de cuentas o sitios web -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-whatsapp text-success me-1"></i> 6. Rastreo cuentas o sitios web (% · WhatsApp):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_rastreo_cuentas" class="form-control form-control-sm" value="29.3">
                                                    </div>
                                                    <!-- 7. Provocaciones para reaccionar de forma negativa -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-solid fa-phone text-warning me-1"></i> 7. Provocaciones reacción negativa (% · Llamadas celular):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_provocaciones" class="form-control form-control-sm" value="33.8">
                                                    </div>
                                                    <!-- 8. Insinuaciones o propuestas sexuales -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-facebook text-primary me-1"></i> 8. Insinuaciones/propuestas sexuales (% · Facebook):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_insinuaciones_sex" class="form-control form-control-sm" value="39.3">
                                                    </div>
                                                    <!-- 9. Recibir contenido sexual -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-facebook text-primary me-1"></i> 9. Recibir contenido sexual (% · Facebook):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_contenido_sexual" class="form-control form-control-sm" value="40.9">
                                                    </div>
                                                    <!-- 10. Publicar o vender imágenes o videos de contenido sexual -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-facebook text-primary me-1"></i> 10. Publicar/vender contenido sexual (% · Facebook):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_vender_sexual" class="form-control form-control-sm" value="84.2">
                                                    </div>
                                                    <!-- 11. Publicar y/o enviar información personal, fotos o videos -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-brands fa-facebook text-primary me-1"></i> 11. Publicar info personal, fotos/videos (% · Facebook):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_publicar_personal" class="form-control form-control-sm" value="83.0">
                                                    </div>
                                                    <!-- 12. Amenazar con publicar información personal, audios o videos para extorsionar -->
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small fw-bold text-muted mb-1" style="min-height: 42px; display: flex; align-items: flex-end;">
                                                            <span><i class="fa-solid fa-phone text-warning me-1"></i> 12. Amenazar publicar info/extorsionar (% · Llamadas celular):</span>
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_amenazar_extorsion" class="form-control form-control-sm" value="49.1">
                                                    </div>
                                                    <!-- 13. Otra situación -->
                                                    <div class="col-12">
                                                        <label class="form-label small fw-bold text-muted mb-1">
                                                            <i class="fa-solid fa-phone text-warning me-1"></i> 13. Otra situación (% · Llamadas celular):
                                                        </label>
                                                        <input type="number" step="0.1" id="ciber_sit_otra_situacion" class="form-control form-control-sm" value="71.4">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cat 4: Situaciones de Ciberacoso según Nivel de Escolaridad (Cuadro 1.46) -->
                                        <div class="p-3 rounded-3 mb-4 bg-light border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0 text-dark">
                                                    <span class="badge me-2" style="background-color: #7b1fa2;">4</span> Gráfica 4: Población que vivió ciberacoso según nivel de escolaridad (Cuadro 1.46 · Oaxaca)
                                                </h6>
                                            </div>
                                            <div class="p-3 bg-white rounded-2 border mb-3">
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 0.82rem;">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th style="min-width: 220px;">Situación de Ciberacoso</th>
                                                                <th class="text-center" style="color: #1565c0; width: 110px;">Básica (%)</th>
                                                                <th class="text-center" style="color: #f57c00; width: 110px;">Media Sup. (%)</th>
                                                                <th class="text-center" style="color: #7b1fa2; width: 110px;">Superior (%)</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr>
                                                                <td>1. Mensajes ofensivos</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_mensajes_bas" class="form-control form-control-sm text-center" value="49.0"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_mensajes_med" class="form-control form-control-sm text-center" value="27.2"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_mensajes_sup" class="form-control form-control-sm text-center" value="22.3"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>2. Llamadas ofensivas</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_llamadas_bas" class="form-control form-control-sm text-center" value="44.3"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_llamadas_med" class="form-control form-control-sm text-center" value="24.4"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_llamadas_sup" class="form-control form-control-sm text-center" value="27.8"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>3. Críticas por apariencia o clase social</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_criticas_bas" class="form-control form-control-sm text-center" value="39.3"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_criticas_med" class="form-control form-control-sm text-center" value="16.8"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_criticas_sup" class="form-control form-control-sm text-center" value="41.4"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>4. Suplantación de identidad</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_suplantacion_bas" class="form-control form-control-sm text-center" value="39.5"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_suplantacion_med" class="form-control form-control-sm text-center" value="24.1"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_suplantacion_sup" class="form-control form-control-sm text-center" value="36.4"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>5. Contacto mediante identidades falsas</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_identidades_bas" class="form-control form-control-sm text-center" value="37.9"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_identidades_med" class="form-control form-control-sm text-center" value="25.7"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_identidades_sup" class="form-control form-control-sm text-center" value="33.4"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>6. Rastreo de cuentas o sitios web</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_rastreo_bas" class="form-control form-control-sm text-center" value="37.8"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_rastreo_med" class="form-control form-control-sm text-center" value="23.5"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_rastreo_sup" class="form-control form-control-sm text-center" value="36.5"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>7. Provocaciones para reaccionar de forma negativa</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_provocaciones_bas" class="form-control form-control-sm text-center" value="33.8"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_provocaciones_med" class="form-control form-control-sm text-center" value="27.5"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_provocaciones_sup" class="form-control form-control-sm text-center" value="37.5"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>8. Insinuaciones o propuestas sexuales</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_insinuaciones_bas" class="form-control form-control-sm text-center" value="25.8"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_insinuaciones_med" class="form-control form-control-sm text-center" value="19.5"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_insinuaciones_sup" class="form-control form-control-sm text-center" value="54.7"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>9. Recibir contenido sexual</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_contenido_bas" class="form-control form-control-sm text-center" value="40.6"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_contenido_med" class="form-control form-control-sm text-center" value="23.9"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_contenido_sup" class="form-control form-control-sm text-center" value="35.6"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>10. Publicar o vender imágenes o videos de contenido sexual</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_vender_bas" class="form-control form-control-sm text-center" value="30.0"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_vender_med" class="form-control form-control-sm text-center" value="70.0"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_vender_sup" class="form-control form-control-sm text-center" value="0.0"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>11. Publicar y/o enviar información personal, fotos o videos</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_publicar_bas" class="form-control form-control-sm text-center" value="52.9"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_publicar_med" class="form-control form-control-sm text-center" value="9.9"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_publicar_sup" class="form-control form-control-sm text-center" value="37.1"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>12. Amenazar con publicar información personal, audios o videos para extorsionar</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_amenazar_bas" class="form-control form-control-sm text-center" value="45.7"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_amenazar_med" class="form-control form-control-sm text-center" value="29.5"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_amenazar_sup" class="form-control form-control-sm text-center" value="21.2"></td>
                                                            </tr>
                                                            <tr>
                                                                <td>13. Otra situación</td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_otra_bas" class="form-control form-control-sm text-center" value="64.0"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_otra_med" class="form-control form-control-sm text-center" value="28.6"></td>
                                                                <td><input type="number" step="0.1" id="ciber_esc_otra_sup" class="form-control form-control-sm text-center" value="7.4"></td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-end">
                                                <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #d81b60, #8e24aa); border-radius: 8px;" onclick="AdminDatosUI.guardarCiberacoso()">
                                                    <i class="fa-solid fa-floppy-disk me-2"></i> Guardar
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="adminView_fuentes" class="admin-form-box d-none">
                                    <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                <i class="fa-solid fa-book-bookmark me-2" style="color: #c2185b;"></i> Actualización de Fuentes Oficiales y Metadatos
                                            </h5>
                                            
                                        </div>
                                        <p class="text-muted small mb-4">
                                            Gestiona las etiquetas, notas al pie de descripciones y cuadros oficiales de fuentes. Al actualizar la fuente de una dimensión, se sincronizará automáticamente en la tarjeta pública.
                                        </p>

                                        <!-- Selector de Pestañas para las Dimensiones -->
                                        <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3" id="pillsFuentesTab" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link active fw-bold px-3 py-2" id="pill-fuente-salud-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-salud" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-heart-pulse me-1 text-danger"></i> 1. Salud
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold px-3 py-2" id="pill-fuente-educacion-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-educacion" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-graduation-cap me-1 text-warning"></i> 2. Educación
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold px-3 py-2" id="pill-fuente-vivienda-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-vivienda" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-house-chimney me-1 text-primary"></i> 3. Vivienda
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold px-3 py-2" id="pill-fuente-ingreso-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-ingreso" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-hand-holding-dollar me-1 text-success"></i> 4. Ingreso
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold px-3 py-2" id="pill-fuente-lenguas-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-lenguas" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-language me-1" style="color: #7b1fa2;"></i> 5. Lenguas
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold px-3 py-2" id="pill-fuente-violencia-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-violencia" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-shield-heart me-1" style="color: #c2185b;"></i> 6. Violencia
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold px-3 py-2" id="pill-fuente-ciberacoso-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-ciberacoso" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-laptop-code me-1" style="color: #d81b60;"></i> 7. Ciberacoso
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold px-3 py-2" id="pill-fuente-links-tab" data-bs-toggle="pill" data-bs-target="#pill-fuente-links" type="button" role="tab" style="border-radius: 8px;">
                                                    <i class="fa-solid fa-link me-1" style="color: #5c35a0;"></i> 8. Links Oficiales
                                                </button>
                                            </li>
                                        </ul>

                                        <!-- Contenido de las 7 Dimensiones -->
                                        <div class="tab-content" id="pillsFuentesTabContent">
                                            <!-- PESTAÑA 1: SALUD -->
                                            <div class="tab-pane fade show active" id="pill-fuente-salud" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <!-- GRUPO 1: GRÁFICAS 1, 2, 3 Y 4 (EDR 2025) -->
                                                    <div class="p-3 rounded-3 mb-3 bg-white border">
                                                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.9rem;">
                                                            <span class="badge bg-danger me-2">2025</span> Gráficas 1, 2, 3 y 4 (Causas, Suicidio, Mama y Diabetes)
                                                        </h6>
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-bold text-dark mb-1">Etiqueta 2025:</label>
                                                            <input type="text" id="fuente_badge_salud_2025" class="form-control form-control-sm fw-semibold" value="INEGI · EDR 2025" placeholder="INEGI · EDR 2025" oninput="AdminDatosUI.sincronizarFuenteBadge('salud_2025', this.value)">
                                                        </div>
                                                        <div>
                                                            <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción 2025:</label>
                                                            <textarea id="fuente_desc_salud_2025" class="form-control form-control-sm" rows="2" placeholder="Fuente: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('salud_2025', this.value)">Fuente: INEGI. Estadísticas de Defunciones Registradas EDR 2025.</textarea>
                                                        </div>
                                                    </div>

                                                    <!-- GRUPO 2: GRÁFICAS 5 Y 6 (EDR 2024) -->
                                                    <div class="p-3 rounded-3 mb-3 bg-white border">
                                                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.9rem;">
                                                            <span class="badge me-2" style="background: #ab47bc;">2024</span> Gráficas 5 y 6 (Defunciones Maternas e Infantiles)
                                                        </h6>
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-bold text-dark mb-1">Etiqueta 2024:</label>
                                                            <input type="text" id="fuente_badge_salud_2024" class="form-control form-control-sm fw-semibold" value="INEGI · EDR 2024" placeholder="INEGI · EDR 2024" oninput="AdminDatosUI.sincronizarFuenteBadge('salud_2024', this.value)">
                                                        </div>
                                                        <div>
                                                            <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción 2024:</label>
                                                            <textarea id="fuente_desc_salud_2024" class="form-control form-control-sm" rows="2" placeholder="Fuente: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('salud_2024', this.value)">Fuente: INEGI. Estadísticas de Defunciones Registradas EDR 2024.</textarea>
                                                        </div>
                                                    </div>

                                                    <!-- CUADRO OFICIAL INFERIOR -->
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Cuadro oficial inferior:</label>
                                                        <div class="p-2 rounded-2 border bg-white">
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 1:</label>
                                                                <input type="text" id="fuente_cuadro1_salud" class="form-control form-control-sm" value="1. INEGI. Estadísticas de Defunciones Registradas (EDR) 2025 preliminar (Causas generales, suicidios, mama y diabetes en mujeres)." oninput="AdminDatosUI.sincronizarFuenteCuadro('salud', 'cuadro1', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 2:</label>
                                                                <input type="text" id="fuente_cuadro2_salud" class="form-control form-control-sm" value="2. INEGI. Estadísticas de Defunciones Registradas (EDR) 2024 (Defunciones maternas totales y defunciones infantiles en niñas)." oninput="AdminDatosUI.sincronizarFuenteCuadro('salud', 'cuadro2', this.value)">
                                                            </div>
                                                            <div>
                                                                <label class="small text-muted d-block mb-1">Derechos reservados:</label>
                                                                <input type="text" id="fuente_cuadro_derechos_salud" class="form-control form-control-sm" value="Derechos Reservados © INEGI" oninput="AdminDatosUI.sincronizarFuenteCuadro('salud', 'derechos', this.value)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('salud')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- PESTAÑA 2: EDUCACIÓN -->
                                            <div class="tab-pane fade" id="pill-fuente-educacion" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <!-- GRUPO 1: GRÁFICAS 1, 2, 4 Y 5 (2025) -->
                                                    <div class="p-3 rounded-3 mb-3 bg-white border">
                                                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.9rem;">
                                                            <span class="badge bg-primary me-2">2025</span> Gráficas 1, 2, 4 y 5
                                                        </h6>
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-bold text-dark mb-1">Etiqueta 2025:</label>
                                                            <input type="text" id="fuente_badge_educacion_2025" class="form-control form-control-sm fw-semibold" value="INEGI · Intercensal 2025" placeholder="INEGI · Intercensal 2025" oninput="AdminDatosUI.sincronizarFuenteBadge('educacion_2025', this.value)">
                                                        </div>
                                                        <div>
                                                            <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción 2025:</label>
                                                            <textarea id="fuente_desc_educacion_2025" class="form-control form-control-sm" rows="2" placeholder="Fuente: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('educacion_2025', this.value)">Fuente: INEGI. Encuesta Intercensal 2025.</textarea>
                                                        </div>
                                                    </div>

                                                    <!-- GRUPO 2: GRÁFICA 3 (2024/2025) -->
                                                    <div class="p-3 rounded-3 mb-3 bg-white border">
                                                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.9rem;">
                                                            <span class="badge bg-warning text-dark me-2">2024/2025</span> Gráfica 3 (Matrícula Escolar)
                                                        </h6>
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-bold text-dark mb-1">Etiqueta 2024/2025:</label>
                                                            <input type="text" id="fuente_badge_educacion_2024" class="form-control form-control-sm fw-semibold" value="SEP / INEGI · 2024/2025" placeholder="SEP / INEGI · 2024/2025" oninput="AdminDatosUI.sincronizarFuenteBadge('educacion_2024', this.value)">
                                                        </div>
                                                        <div>
                                                            <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción 2024/2025:</label>
                                                            <textarea id="fuente_desc_educacion_2024" class="form-control form-control-sm" rows="2" placeholder="Fuente: SEP..." oninput="AdminDatosUI.sincronizarFuenteDesc('educacion_2024', this.value)">Fuente: SEP. Sistema Interactivo de Consulta de Estadística Educativa / INEGI.</textarea>
                                                        </div>
                                                    </div>

                                                    <!-- CUADRO OFICIAL INFERIOR -->
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Cuadro oficial inferior:</label>
                                                        <div class="p-2 rounded-2 border bg-white">
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 1:</label>
                                                                <input type="text" id="fuente_cuadro1_educacion" class="form-control form-control-sm" value="INEGI. Encuesta Intercensal 2025 · Actualización: 22 de septiembre de 2026." oninput="AdminDatosUI.sincronizarFuenteCuadro('educacion', 'cuadro1', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 2:</label>
                                                                <input type="text" id="fuente_cuadro2_educacion" class="form-control form-control-sm" value="SEP. Sistema Interactivo de Consulta de Estadística Educativa · Matrícula escolarizada ciclo 2024/2025." oninput="AdminDatosUI.sincronizarFuenteCuadro('educacion', 'cuadro2', this.value)">
                                                            </div>
                                                            <div>
                                                                <label class="small text-muted d-block mb-1">Derechos reservados:</label>
                                                                <input type="text" id="fuente_cuadro_derechos_educacion" class="form-control form-control-sm" value="Derechos Reservados © INEGI / SEP" oninput="AdminDatosUI.sincronizarFuenteCuadro('educacion', 'derechos', this.value)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('educacion')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- PESTAÑA 3: VIVIENDA -->
                                            <div class="tab-pane fade" id="pill-fuente-vivienda" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Etiqueta:</label>
                                                        <input type="text" id="fuente_badge_vivienda" class="form-control form-control-sm fw-semibold" value="INEGI · Censo 2020" placeholder="INEGI · Censo 2020">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción:</label>
                                                        <textarea id="fuente_desc_vivienda" class="form-control form-control-sm" rows="2" placeholder="Fuente: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('vivienda', this.value)">Fuente: INEGI. Censo de Población y Vivienda 2020.</textarea>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Cuadro oficial inferior:</label>
                                                        <div class="p-2 rounded-2 border bg-white">
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 1:</label>
                                                                <input type="text" id="fuente_cuadro1_vivienda" class="form-control form-control-sm" value="INEGI. Censo de Población y Vivienda 2020 · Información referida al 15 de marzo de 2020." oninput="AdminDatosUI.sincronizarFuenteCuadro('vivienda', 'cuadro1', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 2:</label>
                                                                <input type="text" id="fuente_cuadro2_vivienda" class="form-control form-control-sm" value="Consulta de: Viviendas particulares habitadas según disponibilidad de servicios y material durable en pisos." oninput="AdminDatosUI.sincronizarFuenteCuadro('vivienda', 'cuadro2', this.value)">
                                                            </div>
                                                            <div>
                                                                <label class="small text-muted d-block mb-1">Derechos reservados:</label>
                                                                <input type="text" id="fuente_cuadro_derechos_vivienda" class="form-control form-control-sm" value="Derechos Reservados © INEGI" oninput="AdminDatosUI.sincronizarFuenteCuadro('vivienda', 'derechos', this.value)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('vivienda')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- PESTAÑA 4: INGRESO -->
                                            <div class="tab-pane fade" id="pill-fuente-ingreso" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Etiqueta:</label>
                                                        <input type="text" id="fuente_badge_ingreso" class="form-control form-control-sm fw-semibold" value="INEGI · ENIGH & ENOE" placeholder="INEGI · ENIGH & ENOE">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción:</label>
                                                        <textarea id="fuente_desc_ingreso" class="form-control form-control-sm" rows="2" placeholder="Fuente: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('ingreso', this.value)">Fuente: INEGI. Encuesta Nacional de Ingresos y Gastos de los Hogares (ENIGH) / ENOE.</textarea>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Cuadro oficial inferior:</label>
                                                        <div class="p-2 rounded-2 border bg-white">
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 1:</label>
                                                                <input type="text" id="fuente_cuadro1_ingreso" class="form-control form-control-sm" value="1. INEGI. Encuesta Nacional de Ingresos y Gastos de los Hogares (ENIGH) · Ingreso corriente promedio trimestral según rubros." oninput="AdminDatosUI.sincronizarFuenteCuadro('ingreso', 'cuadro1', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 2:</label>
                                                                <input type="text" id="fuente_cuadro2_ingreso" class="form-control form-control-sm" value="2. INEGI. Encuesta Nacional de Ocupación y Empleo (ENOE) · Desocupación: Tasa de desocupación total trimestral según entidad federativa (2023 - 2026)." oninput="AdminDatosUI.sincronizarFuenteCuadro('ingreso', 'cuadro2', this.value)">
                                                            </div>
                                                            <div>
                                                                <label class="small text-muted d-block mb-1">Derechos reservados:</label>
                                                                <input type="text" id="fuente_cuadro_derechos_ingreso" class="form-control form-control-sm" value="Derechos Reservados © INEGI" oninput="AdminDatosUI.sincronizarFuenteCuadro('ingreso', 'derechos', this.value)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('ingreso')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- PESTAÑA 5: LENGUAS INDÍGENAS -->
                                            <div class="tab-pane fade" id="pill-fuente-lenguas" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Etiqueta:</label>
                                                        <input type="text" id="fuente_badge_lenguas" class="form-control form-control-sm fw-semibold" value="INEGI · Censos 2010 – 2020" placeholder="INEGI · Censos 2010 – 2020">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción:</label>
                                                        <textarea id="fuente_desc_lenguas" class="form-control form-control-sm" rows="2" placeholder="Fuentes: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('lenguas', this.value)">Fuentes: INEGI. Censo de Población y Vivienda 2010. INEGI. Censo de Población y Vivienda 2020.</textarea>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Cuadro oficial inferior:</label>
                                                        <div class="p-2 rounded-2 border bg-white">
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 1:</label>
                                                                <input type="text" id="fuente_cuadro1_lenguas" class="form-control form-control-sm" value="1. INEGI. Censo de Población y Vivienda 2010 y Censo de Población y Vivienda 2020." oninput="AdminDatosUI.sincronizarFuenteCuadro('lenguas', 'cuadro1', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 2:</label>
                                                                <input type="text" id="fuente_cuadro2_lenguas" class="form-control form-control-sm" value="2. INEGI. Encuesta Intercensal 2025." oninput="AdminDatosUI.sincronizarFuenteCuadro('lenguas', 'cuadro2', this.value)">
                                                            </div>
                                                            <div>
                                                                <label class="small text-muted d-block mb-1">Derechos reservados:</label>
                                                                <input type="text" id="fuente_cuadro_derechos_lenguas" class="form-control form-control-sm" value="Derechos Reservados © INEGI" oninput="AdminDatosUI.sincronizarFuenteCuadro('lenguas', 'derechos', this.value)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('lenguas')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- PESTAÑA 6: VIOLENCIA -->
                                            <div class="tab-pane fade" id="pill-fuente-violencia" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Etiqueta:</label>
                                                        <input type="text" id="fuente_badge_violencia" class="form-control form-control-sm fw-semibold" value="INEGI · ENDIREH" placeholder="INEGI · ENDIREH" oninput="AdminDatosUI.sincronizarFuenteBadge('violencia', this.value)">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción:</label>
                                                        <textarea id="fuente_desc_violencia" class="form-control form-control-sm" rows="2" placeholder="Fuente: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('violencia', this.value)">Fuente: INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH).</textarea>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Cuadro oficial inferior:</label>
                                                        <div class="p-2 rounded-2 border bg-white">
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 1:</label>
                                                                <input type="text" id="fuente_cuadro1_violencia" class="form-control form-control-sm" value="1. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2016 y 2021 (Violencia contra las mujeres en el ámbito familiar)." oninput="AdminDatosUI.sincronizarFuenteCuadro('violencia', 'cuadro1', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 2:</label>
                                                                <input type="text" id="fuente_cuadro2_violencia" class="form-control form-control-sm" value="2. SSA/INEGI. Estadísticas de Defunciones Registradas (EDR), 1990-2024 (Defunciones por Suicidio, Homicidio y Causas Accidentales según sexo)." oninput="AdminDatosUI.sincronizarFuenteCuadro('violencia', 'cuadro2', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 3:</label>
                                                                <input type="text" id="fuente_cuadro3_violencia" class="form-control form-control-sm" value="3. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2016 y 2021 (Prevalencia de violencia durante la infancia en mujeres de 15 años y más)." oninput="AdminDatosUI.sincronizarFuenteCuadro('violencia', 'cuadro3', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 4:</label>
                                                                <input type="text" id="fuente_cuadro4_violencia" class="form-control form-control-sm" value="4. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2011, 2016 y 2021 (Prevalencia total de violencia contra las mujeres a lo largo de la vida en Oaxaca)." oninput="AdminDatosUI.sincronizarFuenteCuadro('violencia', 'cuadro4', this.value)">
                                                            </div>
                                                            <div>
                                                                <label class="small text-muted d-block mb-1">Derechos reservados:</label>
                                                                <input type="text" id="fuente_cuadro_derechos_violencia" class="form-control form-control-sm" value="Derechos Reservados © INEGI" oninput="AdminDatosUI.sincronizarFuenteCuadro('violencia', 'derechos', this.value)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #c2185b, #880e4f); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('violencia')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- PESTAÑA 7: CIBERACOSO -->
                                            <div class="tab-pane fade" id="pill-fuente-ciberacoso" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Etiqueta:</label>
                                                        <input type="text" id="fuente_badge_ciberacoso" class="form-control form-control-sm fw-semibold" value="INEGI · MOCIBA 2025" placeholder="INEGI · MOCIBA 2025" oninput="AdminDatosUI.sincronizarFuenteBadge('ciberacoso', this.value)">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1">Fuente debajo de la descripción:</label>
                                                        <textarea id="fuente_desc_ciberacoso" class="form-control form-control-sm" rows="2" placeholder="Fuente: INEGI..." oninput="AdminDatosUI.sincronizarFuenteDesc('ciberacoso', this.value)">Fuente: INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025.</textarea>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Cuadro oficial inferior:</label>
                                                        <div class="p-2 rounded-2 border bg-white">
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 1:</label>
                                                                <input type="text" id="fuente_cuadro1_ciberacoso" class="form-control form-control-sm" value="1. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Prevalencia de ciberacoso en las personas de 12 años y más durante los últimos 12 meses por entidad federativa y sexo de la víctima (Oaxaca · Mujeres)." oninput="AdminDatosUI.sincronizarFuenteCuadro('ciberacoso', 'cuadro1', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 2:</label>
                                                                <input type="text" id="fuente_cuadro2_ciberacoso" class="form-control form-control-sm" value="2. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.27: Población de mujeres de 12 años y más según tipo de persona identificada (Oaxaca · Estimaciones puntuales)." oninput="AdminDatosUI.sincronizarFuenteCuadro('ciberacoso', 'cuadro2', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 3:</label>
                                                                <input type="text" id="fuente_cuadro3_ciberacoso" class="form-control form-control-sm" value="3. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.45: Situaciones de ciberacoso según el medio digital más frecuente (Oaxaca · Estimaciones puntuales)." oninput="AdminDatosUI.sincronizarFuenteCuadro('ciberacoso', 'cuadro3', this.value)">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small text-muted d-block mb-1">Línea 4:</label>
                                                                <input type="text" id="fuente_cuadro4_ciberacoso" class="form-control form-control-sm" value="4. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.46: Situaciones de ciberacoso experimentadas según nivel de escolaridad (Oaxaca · Estimaciones puntuales)." oninput="AdminDatosUI.sincronizarFuenteCuadro('ciberacoso', 'cuadro4', this.value)">
                                                            </div>
                                                            <div>
                                                                <label class="small text-muted d-block mb-1">Derechos reservados:</label>
                                                                <input type="text" id="fuente_cuadro_derechos_ciberacoso" class="form-control form-control-sm" value="Derechos Reservados © INEGI" oninput="AdminDatosUI.sincronizarFuenteCuadro('ciberacoso', 'derechos', this.value)">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #d81b60, #8e24aa); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('ciberacoso')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- PESTAÑA 8: LINKS OFICIALES -->
                                            <div class="tab-pane fade" id="pill-fuente-links" role="tabpanel">
                                                <div class="p-3 rounded-3 mb-3 bg-light border">
                                                    <p class="small text-muted mb-3"><i class="fa-solid fa-circle-info me-1"></i> Escribe o pega la URL de cada gráfica. Puedes actualizarlas cuando cambie la fuente oficial.</p>

                                                    <!-- SALUD -->
                                                    <div class="mb-4">
                                                        <h6 class="fw-bold mb-2" style="color:#00695c; font-size:0.85rem;"><i class="fa-solid fa-heart-pulse me-1"></i> 1. Salud</h6>
                                                        <div class="d-flex flex-column gap-2">
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 1 y 6:</label><input type="url" id="link_salud_g1" class="form-control form-control-sm" value="https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?#Regreso&c=11144" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 2:</label><input type="url" id="link_salud_g2" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Salud_Mental_07_2cc5c0fc-a84a-4905-90fa-5aa74491c824" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 3:</label><input type="url" id="link_salud_g3" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=mortalidad_Mortalidad_05_31099426-f9d4-491e-bf34-214a85a7bc0f" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 4:</label><input type="url" id="link_salud_g4" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=mortalidad_Mortalidad_04_1e3bddc9-7bd7-482b-aef6-77e9f55315e1" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 5:</label><input type="url" id="link_salud_g5" class="form-control form-control-sm" value="https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?proy=mortgral_mg" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                        </div>
                                                    </div>

                                                    <!-- EDUCACIÓN -->
                                                    <div class="mb-4">
                                                        <h6 class="fw-bold mb-2" style="color:#f57f17; font-size:0.85rem;"><i class="fa-solid fa-graduation-cap me-1"></i> 2. Educación</h6>
                                                        <div class="d-flex flex-column gap-2">
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 1:</label><input type="url" id="link_edu_g1" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_01_72199959-16b9-47e6-8cfa-2a4d5fb27958" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 2:</label><input type="url" id="link_edu_g2" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_02_75e5d2bc-f8f5-43bb-b105-c40515ff8023" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 3:</label><input type="url" id="link_edu_g3" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Educacion_Educacion_06_b2f874c8-0871-4ccf-8dd2-ca367cc21f7f" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 4:</label><input type="url" id="link_edu_g4" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_04_484be2f6-9811-4ab4-8310-0aa56305b50e" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 5:</label><input type="url" id="link_edu_g5" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_03_f7d23e0c-311b-4799-82d3-a3af566a1fbf" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                        </div>
                                                    </div>

                                                    <!-- VIVIENDA -->
                                                    <div class="mb-4">
                                                        <h6 class="fw-bold mb-2" style="color:#1565c0; font-size:0.85rem;"><i class="fa-solid fa-house-chimney me-1"></i> 3. Vivienda</h6>
                                                        <div class="d-flex flex-column gap-2">
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 1:</label><input type="url" id="link_viv_g1" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_04_1fb94584-4816-4435-a1b7-4689b8d2ee81&idrt=56&opc=t" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 2:</label><input type="url" id="link_viv_g2" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_03_216bf423-3a75-4264-a709-f02295e98275&idrt=56&opc=t" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                        </div>
                                                    </div>

                                                    <!-- INGRESO -->
                                                    <div class="mb-4">
                                                        <h6 class="fw-bold mb-2" style="color:#2e7d32; font-size:0.85rem;"><i class="fa-solid fa-hand-holding-dollar me-1"></i> 4. Ingreso</h6>
                                                        <div class="d-flex flex-column gap-2">
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 1:</label><input type="url" id="link_ing_g1" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Hogares_Hogares_11_861f5732-c3db-4614-be03-741f649d605c&idrt=54&opc=t" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 2:</label><input type="url" id="link_ing_g2" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/default.html?nc=624&idrt=18&opc=t" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 3:</label><input type="url" id="link_ing_g3" class="form-control form-control-sm" value="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=52&c=52&i=738" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                        </div>
                                                    </div>

                                                    <!-- LENGUAS -->
                                                    <div class="mb-4">
                                                        <h6 class="fw-bold mb-2" style="color:#7b1fa2; font-size:0.85rem;"><i class="fa-solid fa-language me-1"></i> 5. Lenguas Indígenas</h6>
                                                        <div class="d-flex flex-column gap-2">
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 1:</label><input type="url" id="link_len_g1" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=LenguaIndigena_Lengua_02_2fc3e39a-e279-413e-897d-6240bc5bf881&idrt=132&opc=t" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 2:</label><input type="url" id="link_len_g2" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=lenguaindigena_Lengua_09_613a9c34-5499-4906-ac3d-1dbc5fa75c50" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráficas 3 y 4 (Portal Tabulados):</label><input type="url" id="link_len_g3" class="form-control form-control-sm" value="https://www.inegi.org.mx/programas/ccpv/2020/#tabulados" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                        </div>
                                                    </div>

                                                    <!-- VIOLENCIA -->
                                                    <div class="mb-4">
                                                        <h6 class="fw-bold mb-2" style="color:#c2185b; font-size:0.85rem;"><i class="fa-solid fa-shield-heart me-1"></i> 6. Violencia</h6>
                                                        <div class="d-flex flex-column gap-2">
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 1:</label><input type="url" id="link_vio_g1" class="form-control form-control-sm" value="https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=50&c=50" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 2:</label><input type="url" id="link_vio_g2" class="form-control form-control-sm" value="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=231&c=231&i=725" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 3:</label><input type="url" id="link_vio_g3" class="form-control form-control-sm" value="https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=424&c=424" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 4:</label><input type="url" id="link_vio_g4" class="form-control form-control-sm" value="https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=425&c=425&i=922" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                        </div>
                                                    </div>

                                                    <!-- CIBERACOSO -->
                                                    <div class="mb-3">
                                                        <h6 class="fw-bold mb-2" style="color:#d81b60; font-size:0.85rem;"><i class="fa-solid fa-laptop-code me-1"></i> 7. Ciberacoso</h6>
                                                        <div class="d-flex flex-column gap-2">
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 1:</label><input type="url" id="link_cib_g1" class="form-control form-control-sm" value="https://www.inegi.org.mx/app/tabulados/interactivos/?px=MOCIBA2025_pre-cib_es&bd=mociba" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 2 (Cuadro 1.27):</label><input type="url" id="link_cib_g2" class="form-control form-control-sm" value="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 3 (Cuadro 1.45):</label><input type="url" id="link_cib_g3" class="form-control form-control-sm" value="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                            <div><label class="small text-muted d-block mb-1">Gráfica 4 (Cuadro 1.46):</label><input type="url" id="link_cib_g4" class="form-control form-control-sm" value="https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK" oninput="AdminDatosUI.sincronizarLinkOficial(this.id, this.value)"></div>
                                                        </div>
                                                    </div>

                                                </div>
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #5c35a0, #3a1a7a); border-radius: 8px;" onclick="AdminDatosUI.guardarFuentes('links')">
                                                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- VISTA: LOGO DEL LOGIN -->
                                <div id="adminView_apariencia" class="admin-form-box d-none">
                                    <div class="mx-auto" style="max-width: 640px;">
                                        <div class="p-4 bg-white rounded-4 shadow-sm border">
                                            <div class="text-center mb-3">
                                                <h5 class="fw-bold mb-1" style="color: #4a154b;">
                                                    <i class="fa-solid fa-image me-2" style="color: #c2185b;"></i> Logo de Inicio de Sesión
                                                </h5>
                                                <p class="small text-muted mb-0">
                                                    Agrega un logotipo personalizado para la pantalla de inicio de sesión. La imagen se ajustará automáticamente al círculo del login.
                                                </p>
                                            </div>

                                            <div class="d-flex flex-column align-items-center justify-content-center p-4 mb-4 rounded-4" style="background: linear-gradient(135deg, #f8f1fb, #efe4f5); border: 1px dashed #cfa8d8;">
                                                <div id="previewLogoLoginCircle" style="width: 122px; height: 122px; border-radius: 50%; background: #ffffff; border: 2px solid rgba(82, 23, 105, 0.24); box-shadow: 0 10px 24px rgba(42, 10, 56, 0.16); display: flex; align-items: center; justify-content: center; padding: 12px; overflow: hidden;">
                                                    <img id="previewLogoLoginAdmin" src="assets/img/Logo.png" alt="Vista previa logo del login" style="width: 100%; height: 100%; object-fit: contain; object-position: center; display: block;">
                                                </div>
                                                <span id="estadoLogoLoginAdmin" class="small fw-medium text-muted mt-3">Logo institucional actual</span>
                                            </div>

                                            <input type="file" id="inputLogoLoginAdmin" accept="image/png,image/jpeg,image/webp,image/gif" class="d-none" onchange="AdminDatosUI.seleccionarLogoLogin(event)">

                                            <div class="d-flex flex-wrap gap-2 justify-content-center align-items-center pt-3 border-top">
                                                <button type="button" class="btn btn-sm fw-semibold text-white px-3 py-2" style="background: linear-gradient(135deg, #4a154b, #c2185b); border-radius: 8px;" onclick="document.getElementById('inputLogoLoginAdmin').click()">
                                                    <i class="fa-solid fa-plus me-1"></i> Agregar
                                                </button>
                                                <button type="button" id="btnEliminarLogoLoginAdmin" class="btn btn-sm btn-outline-danger fw-semibold px-3 py-2" style="border-radius: 8px;" onclick="AdminDatosUI.eliminarLogoLogin()">
                                                    <i class="fa-solid fa-trash-can me-1"></i> Eliminar
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold px-3 py-2" style="border-radius: 8px;" onclick="AdminDatosUI.restablecerLogoLogin()">
                                                    <i class="fa-solid fa-arrows-rotate me-1"></i> Restablecer
                                                </button>
                                                <button type="button" id="btnGuardarLogoLoginAdmin" class="btn btn-sm text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.guardarLogoLogin()">
                                                    <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- VISTA: SEGURIDAD DE CUENTA Y CORREO -->
                                <div id="adminView_seguridad" class="admin-form-box d-none">
                                    <div class="row g-4">
                                        <!-- Tarjeta 1: Correo de Acceso y Recuperación -->
                                        <div class="col-12 col-lg-6">
                                            <div class="p-4 bg-white rounded-3 shadow-sm border h-100">
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                        <i class="fa-solid fa-envelope me-2" style="color: #00897b;"></i> Correo de Acceso y Recuperación
                                                    </h5>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">Verificado</span>
                                                </div>
                                                <p class="small text-muted mb-3">
                                                    Usa este correo para iniciar sesión y recibir códigos de verificación si necesitas restablecer tu contraseña.
                                                </p>

                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold text-muted mb-1">Correo electrónico actual:</label>
                                                    <input type="email" id="inputSecCorreoActual" class="form-control form-control-sm bg-light" readonly>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold text-muted mb-1">Nuevo correo electrónico:</label>
                                                    <input type="email" id="inputSecNuevoCorreo" class="form-control form-control-sm" placeholder="nuevo@gesmujer.org" autocomplete="email">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold text-muted mb-1">Contraseña actual para confirmar:</label>
                                                    <input type="password" id="inputSecCorreoPass" class="form-control form-control-sm" placeholder="Confirma tu contraseña actual" autocomplete="current-password">
                                                </div>

                                                <div id="msgSeguridadCorreo" class="small mb-3 d-none"></div>

                                                <button type="button" class="btn text-white fw-bold w-100 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="AdminDatosUI.actualizarCorreoAdmin()">
                                                    <i class="fa-solid fa-envelope-circle-check me-1"></i> Actualizar Correo Electrónico
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Tarjeta 2: Cambiar Contraseña -->
                                        <div class="col-12 col-lg-6">
                                            <div class="p-4 bg-white rounded-3 shadow-sm border h-100">
                                                <h5 class="fw-bold mb-2" style="color: #4a154b;">
                                                    <i class="fa-solid fa-key me-2" style="color: #c2185b;"></i> Cambiar Contraseña
                                                </h5>
                                                <p class="small text-muted mb-3">
                                                    La nueva contraseña se guarda cifrada (<code>bcrypt</code>) en la base de datos del servidor.
                                                </p>

                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold text-muted mb-1">Contraseña actual:</label>
                                                    <input type="password" id="inputSecPassActual" class="form-control form-control-sm" placeholder="Contraseña actual" autocomplete="current-password">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small fw-bold text-muted mb-1">Nueva contraseña:</label>
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" id="inputResetNuevaPass" class="form-control pass-masked-input" data-masked-pass="true" data-no-copy-paste="true" placeholder="Mínimo 10 caracteres" oninput="AdminDatosUI.validarRequisitosInput(this.value); AdminDatosUI.validarCoincidenciaPassword();" autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false" data-lpignore="true" data-1p-ignore="true">
                                                        <button type="button" class="btn btn-outline-secondary" onclick="AdminDatosUI.alternarVisibilidadPassword('inputResetNuevaPass', 'toggleResetNewIcon')">
                                                            <i class="fa-solid fa-eye" id="toggleResetNewIcon"></i>
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="p-2 rounded-2 mb-2" style="background: #fdf8fb; border: 1px solid #f2e1ed; font-size: 0.72rem;">
                                                    <div class="fw-bold text-muted mb-1">Requisitos mínimos:</div>
                                                    <div id="reqMin8" class="text-muted mb-1"><i class="fa-solid fa-circle-xmark me-1 text-danger"></i> Mínimo 10 caracteres</div>
                                                    <div id="reqMayus" class="text-muted mb-1"><i class="fa-solid fa-circle-xmark me-1 text-danger"></i> Al menos una letra mayúscula (A-Z)</div>
                                                    <div id="reqMinus" class="text-muted mb-1"><i class="fa-solid fa-circle-xmark me-1 text-danger"></i> Al menos una letra minúscula (a-z)</div>
                                                    <div id="reqNum" class="text-muted mb-1"><i class="fa-solid fa-circle-xmark me-1 text-danger"></i> Al menos un número (0-9)</div>
                                                    <div id="reqSimbolo" class="text-muted"><i class="fa-solid fa-circle-xmark me-1 text-danger"></i> Al menos un símbolo (!@#$%...)</div>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold text-muted mb-1 d-flex justify-content-between align-items-center">
                                                        <span>Confirmar nueva contraseña:</span>
                                                        <span id="badgeCoincidenciaPass" class="badge bg-light text-muted border d-none" style="font-size: 0.70rem;"></span>
                                                    </label>
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" id="inputResetConfirmPass" class="form-control pass-masked-input" data-masked-pass="true" data-no-copy-paste="true" placeholder="Repite la nueva contraseña" oninput="AdminDatosUI.validarCoincidenciaPassword()" autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false" data-lpignore="true" data-1p-ignore="true">
                                                        <button type="button" class="btn btn-outline-secondary" onclick="AdminDatosUI.alternarVisibilidadPassword('inputResetConfirmPass', 'toggleResetConfirmIcon')">
                                                            <i class="fa-solid fa-eye" id="toggleResetConfirmIcon"></i>
                                                        </button>
                                                    </div>
                                                    <div id="msgCoincidenciaPass" class="small mt-1 d-none" style="font-size: 0.74rem;"></div>
                                                </div>

                                                <div id="adminResetError" class="alert alert-danger py-1 px-2 small mb-2 d-none" style="font-size: 0.76rem;"></div>
                                                <div id="adminResetSuccess" class="alert alert-success py-1 px-2 small mb-2 d-none" style="font-size: 0.76rem;"></div>

                                                <button type="button" class="btn text-white fw-bold w-100 py-2" style="background: linear-gradient(135deg, #4a154b, #c2185b); border-radius: 8px;" onclick="AdminDatosUI.procesarRestablecerPassword()">
                                                    <i class="fa-solid fa-floppy-disk me-1"></i> Actualizar Contraseña en Servidor
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Tarjeta 3: Dispositivos Autorizados (30 días) -->
                                        <div class="col-12">
                                            <div class="p-4 bg-white rounded-3 shadow-sm border h-100">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                                    <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                        <i class="fa-solid fa-laptop-file me-2" style="color: #0288d1;"></i> Dispositivos Autorizados (30 días)
                                                    </h5>
                                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill fw-semibold" onclick="AdminDatosUI.revocarOtrosDispositivos()">
                                                        <i class="fa-solid fa-ban me-1"></i> Revocar otros dispositivos
                                                    </button>
                                                </div>
                                                <p class="small text-muted mb-3">
                                                    Si revocas un dispositivo, deberá volver a verificarse con un código aleatorio de 6 dígitos (3 min) al iniciar sesión.
                                                </p>
                                                <div id="msgSeguridadDispositivos" class="small mb-2 d-none"></div>
                                                <div id="listaDispositivosAdmin" class="table-responsive" style="max-height: 260px;">
                                                    <div class="text-center text-muted small py-3">Cargando dispositivos...</div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tarjeta 5: Bitácora de Accesos y Actividades Sospechosas -->
                                        <div class="col-12">
                                            <div class="p-4 bg-white rounded-3 shadow-sm border">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                                    <h5 class="fw-bold mb-0" style="color: #4a154b;">
                                                        <i class="fa-solid fa-user-secret me-2" style="color: #c2185b;"></i> Registro de Accesos y Actividades Sospechosas
                                                    </h5>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" onclick="AdminDatosUI.cargarLogsSeguridad()">
                                                        <i class="fa-solid fa-rotate me-1"></i> Actualizar registro
                                                    </button>
                                                </div>
                                                <div id="listaLogsSeguridadAdmin" class="table-responsive" style="max-height: 280px;">
                                                    <div class="text-center text-muted small py-3">Cargando bitácora de seguridad...</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- VISTA: CREAR USUARIA Y USUARIAS REGISTRADAS (EXCLUSIVO ADMINISTRADORA PRINCIPAL) -->
                                <div id="adminView_usuarios" class="admin-form-box d-none">
                                    <input type="hidden" id="inputUsuarioCorreoAdmin" value="">

                                    <!-- TARJETA 1: CREAR USUARIA -->
                                    <div class="usr-panel-card" id="cardCrearUsuariaForm">
                                        <div class="usr-header-banner">
                                            <div class="usr-header-left">
                                                <div class="usr-header-icon">
                                                    <i class="fa-solid fa-user-plus"></i>
                                                </div>
                                                <div>
                                                    <h5 class="usr-header-title">Crear Usuaria</h5>
                                                    <p class="usr-header-sub">Registra una nueva usuaria en la plataforma.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-4">
                                            <div class="row g-4">
                                                <!-- COLUMNA IZQUIERDA: INFORMACIÓN DE LA USUARIA -->
                                                <div class="col-12 col-lg-6">
                                                    <div class="usr-section-pill">
                                                        <i class="fa-solid fa-user-pen"></i>
                                                        <span>Información de la Usuaria</span>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1" for="inputNuevoUsuarioNombre">Nombre completo <span class="text-danger">*</span></label>
                                                        <div class="input-group usr-input-group">
                                                            <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                                                            <input type="text" id="inputNuevoUsuarioNombre" class="form-control" maxlength="100" placeholder="Ej. María López" autocomplete="off">
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1" for="inputNuevoUsuarioUsername">Nombre de usuario <span class="text-danger">*</span></label>
                                                        <div class="input-group usr-input-group">
                                                            <span class="input-group-text"><i class="fa-solid fa-at"></i></span>
                                                            <input type="text" id="inputNuevoUsuarioUsername" class="form-control" maxlength="50" placeholder="Ej. maria.lopez" autocomplete="off">
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1" for="inputNuevoUsuarioCorreo">Correo electrónico <span class="text-danger">*</span></label>
                                                        <div class="input-group usr-input-group">
                                                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                                                            <input type="email" id="inputNuevoUsuarioCorreo" class="form-control" maxlength="150" placeholder="usuaria@ejemplo.com" autocomplete="off">
                                                        </div>
                                                    </div>

                                                    <div class="mb-2">
                                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                                            <label class="form-label small fw-bold text-dark mb-0" for="inputNuevoUsuarioPass">Contraseña temporal <span class="text-danger">*</span></label>
                                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="color: #6d28d9; font-size: 0.76rem;" onclick="AdminDatosUI.generarPasswordTemporalEnFormulario()" title="Generar otra contraseña numérica aleatoria">
                                                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Generar aleatoria
                                                            </button>
                                                        </div>
                                                        <div class="input-group usr-input-group">
                                                            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                                                            <input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" data-solo-enteros="true" id="inputNuevoUsuarioPass" class="form-control fw-semibold" placeholder="Ej. 482915" autocomplete="off" data-lpignore="true" data-1p-ignore="true" oninput="AdminDatosUI.validarFormularioNuevoUsuario()">
                                                            <button type="button" class="btn btn-outline-secondary" style="border-color: #e2d8f0;" onclick="AdminDatosUI.alternarVisibilidadInput('inputNuevoUsuarioPass', 'icoNuevoUsuarioPass')" aria-label="Mostrar u ocultar contraseña">
                                                                <i class="fa-regular fa-eye-slash" id="icoNuevoUsuarioPass"></i>
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div class="small text-muted mb-3 ps-1" id="usrRuleNumericHint" style="font-size: 0.73rem;">
                                                        <i class="fa-solid fa-hashtag me-1" style="color: #7c3aed;"></i>6 dígitos numéricos. Se envía al correo al guardar.
                                                    </div>

                                                    <div class="mb-0">
                                                        <label class="form-label small fw-bold text-dark mb-1" for="inputNuevoUsuarioPassConfirm">Confirmar contraseña <span class="text-danger">*</span></label>
                                                        <div class="input-group usr-input-group">
                                                            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                                                            <input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" data-solo-enteros="true" id="inputNuevoUsuarioPassConfirm" class="form-control fw-semibold" placeholder="Repite los 6 dígitos" autocomplete="off" data-lpignore="true" data-1p-ignore="true" oninput="AdminDatosUI.validarFormularioNuevoUsuario()">
                                                            <button type="button" class="btn btn-outline-secondary" style="border-color: #e2d8f0;" onclick="AdminDatosUI.alternarVisibilidadInput('inputNuevoUsuarioPassConfirm', 'icoNuevoUsuarioPassConfirm')" aria-label="Mostrar u ocultar confirmación">
                                                                <i class="fa-regular fa-eye-slash" id="icoNuevoUsuarioPassConfirm"></i>
                                                            </button>
                                                        </div>
                                                        <div id="usrPassMatchMsg" class="small mt-1 d-none" style="font-size: 0.74rem;"></div>
                                                    </div>
                                                </div>

                                                <!-- COLUMNA DERECHA: ROL Y PERMISOS -->
                                                <div class="col-12 col-lg-6">
                                                    <div class="usr-section-pill">
                                                        <i class="fa-solid fa-shield-check"></i>
                                                        <span>Rol y Permisos</span>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1" for="selectNuevoUsuarioRol">Rol de la usuaria <span class="text-danger">*</span></label>
                                                        <div class="input-group usr-input-group">
                                                            <span class="input-group-text"><i class="fa-solid fa-users"></i></span>
                                                            <select id="selectNuevoUsuarioRol" class="form-select fw-semibold">
                                                                <option value="Colaboradora" selected>Colaboradora</option>
                                                                <option value="Capturista">Capturista</option>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark mb-1 d-block">Estado de la cuenta</label>
                                                        <div class="form-check form-switch usr-switch d-flex align-items-center gap-2 ps-5">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="inputNuevoUsuarioActivo" checked>
                                                            <label class="form-check-label small fw-semibold text-dark" for="inputNuevoUsuarioActivo">Cuenta activa</label>
                                                        </div>
                                                    </div>

                                                    <div class="usr-info-box mb-3">
                                                        <i class="fa-solid fa-circle-info"></i>
                                                        <div>
                                                            Puede administrar las categorías asignadas, cambiar su foto de perfil y actualizar su contraseña temporal al ingresar.
                                                        </div>
                                                    </div>

                                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-2 py-2 rounded-3" style="background: #faf7ff; border: 1px solid #ede5f8; font-size: 0.78rem;">
                                                        <span class="text-muted">Cupo disponible:</span>
                                                        <span class="fw-bold" style="color: #5b21b6;" id="badgeCupoUsuarias">0 / 4 usuarias</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div id="msgCrearUsuarioAdmin" class="small mt-3 mb-0 d-none"></div>

                                            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                                                <button type="button" class="btn usr-btn-cancel" onclick="AdminDatosUI.cancelarFormularioUsuario()">
                                                    <i class="fa-solid fa-xmark me-1"></i> Cancelar
                                                </button>
                                                <button type="button" id="btnCrearUsuarioAdmin" class="btn usr-btn-primary" onclick="AdminDatosUI.crearNuevoUsuarioAdmin()">
                                                    <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Usuaria
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- TARJETA 2: USUARIAS REGISTRADAS (DISEÑO CAP 4) -->
                                    <div class="usr-panel-card mb-0">
                                        <div class="usr-header-banner">
                                            <div class="usr-header-left">
                                                <div class="usr-header-icon">
                                                    <i class="fa-solid fa-users"></i>
                                                </div>
                                                <div>
                                                    <h5 class="usr-header-title">Usuarias Registradas</h5>
                                                    <p class="usr-header-sub">Límite máximo: 4 usuarias.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-4">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                                <button type="button" id="btnNuevaUsuariaScroll" class="btn usr-btn-primary" onclick="AdminDatosUI.enfocarFormularioUsuaria()">
                                                    <i class="fa-solid fa-user-plus me-1"></i> Nueva Usuaria
                                                </button>

                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <div class="input-group input-group-sm usr-input-group" style="width: 230px;">
                                                        <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                                                        <input type="text" id="inputBuscarUsuariaAdmin" class="form-control" placeholder="Buscar usuaria..." oninput="AdminDatosUI.filtrarTablaUsuariosAdmin(this.value)">
                                                    </div>
                                                    <button type="button" class="btn btn-sm usr-btn-cancel" onclick="AdminDatosUI.cargarUsuariosAdmin()" title="Actualizar lista">
                                                        <i class="fa-solid fa-rotate"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <div id="confirmEliminarUsuariaBanner" class="d-none mb-2 py-2 px-3 rounded-3 border d-flex justify-content-between align-items-center gap-2" style="background: #fdf2f7; border-color: #f8bbd0 !important; max-width: 360px;">
                                                <span class="small fw-semibold text-dark">
                                                    <i class="fa-solid fa-trash-can text-danger me-1"></i>¿Eliminar usuaria?
                                                </span>
                                                <div class="d-flex gap-1">
                                                    <button type="button" id="btnConfirmarEliminarUsuaria" class="btn btn-sm btn-danger rounded-pill px-3 py-0 fw-bold" style="font-size: 0.78rem;" onclick="AdminDatosUI.confirmarEliminarUsuarioAdmin()">Aceptar</button>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-0" style="font-size: 0.78rem;" onclick="AdminDatosUI.cancelarEliminarUsuarioAdmin()">Cancelar</button>
                                                </div>
                                            </div>

                                            <div id="msgListaUsuariosAdmin" class="small mb-2 d-none"></div>

                                            <div class="usr-table-wrap">
                                                <div id="listaUsuariosAdmin" class="table-responsive">
                                                    <div class="text-center text-muted small py-4">Cargando usuarias...</div>
                                                </div>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 small text-muted" id="footerUsuariasAdmin">
                                                <span id="contadorUsuariasAdmin">Mostrando 0 usuarias</span>
                                                <span id="cupoFooterUsuariasAdmin" class="fw-semibold" style="color: #5b21b6;">Cupo: 0 / 4 usuarias</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </main>

                </div>

            </div>
        </div>
    </div>


    <!-- CONTROLADOR DEL DASHBOARD DE ADMINISTRACIÓN -->
    <script>
        const AdminMenuDashboard = {
            categoriaActiva: 'inicio',

            metaCategorias: {
                inicio: {
                    label: '<i class="fa-solid fa-house me-2"></i>INICIO',
                    clase: 'recuadro-nacional',
                    titulo: 'Panel de Administración General',
                    kpi1: { label: 'Categorías del Menú', sub: 'Módulos activos' },
                    kpi2: { label: 'Sesión Activa', sub: 'Soledad Venegas' },
                    kpi3: { label: 'Estado del Sistema', sub: 'Sincronizado' }
                },
                nacional: {
                    label: '<i class="fa-solid fa-earth-americas me-2"></i>NIVEL NACIONAL',
                    clase: 'recuadro-nacional',
                    titulo: 'Nivel Nacional (México)',
                    kpi1: { label: 'Población Total Registrada', sub: 'Censo Oficial INEGI' },
                    kpi2: { label: 'Mujeres en el País', sub: 'Cálculo porcentual automático' },
                    kpi3: { label: 'Hombres en el País', sub: 'Cálculo porcentual automático' }
                },
                estatal: {
                    label: '<i class="fa-solid fa-location-dot me-2"></i>NIVEL ESTATAL (OAXACA)',
                    clase: 'recuadro-estatal',
                    titulo: 'Nivel Estatal (Oaxaca)',
                    kpi1: { label: 'Población Total Oaxaca', sub: 'Censo Oficial INEGI' },
                    kpi2: { label: 'Mujeres en Oaxaca', sub: 'Cálculo porcentual automático' },
                    kpi3: { label: 'Hombres en Oaxaca', sub: 'Cálculo porcentual automático' }
                },
                atendidas: {
                    label: '<i class="fa-solid fa-people-group me-2"></i>USUARIAS ATENDIDAS',
                    clase: 'recuadro-estatal',
                    titulo: 'Usuarias Atendidas',
                    kpi1: { label: 'Personas atendidas', sub: 'Total registrado' },
                    kpi2: { label: 'Mujeres adultas y adolescentes', sub: 'Atención directa' },
                    kpi3: { label: 'Madres tutoras y niñas/os', sub: 'Atención familiar' }
                },
                psicologia: {
                    label: '<i class="fa-solid fa-hand-holding-heart me-2"></i>ATENCIÓN PSICOLÓGICA',
                    clase: 'recuadro-estatal',
                    titulo: 'Atención psicológica',
                    kpi1: { label: 'Sesiones psicológicas', sub: 'Total registrado' },
                    kpi2: { label: 'Asesoría inicial', sub: 'Primer indicador' },
                    kpi3: { label: 'Terapia continua', sub: 'Segundo indicador' }
                },
                juicios: {
                    label: '<i class="fa-solid fa-scale-balanced me-2"></i>JUICIOS Y ASESORÍA LEGAL',
                    clase: 'recuadro-estatal',
                    titulo: 'Juicios y asesoría legal',
                    kpi1: { label: 'Servicios jurídicos', sub: 'Total registrado' },
                    kpi2: { label: 'Asesoría legal', sub: 'Primer indicador' },
                    kpi3: { label: 'Pensión alimenticia', sub: 'Segundo indicador' }
                },
                feminicidios: {
                    label: '<i class="fa-solid fa-ribbon me-2"></i>REGISTRO DE FEMINICIDIOS',
                    clase: 'recuadro-salud',
                    titulo: 'Registro Hemerográfico de Feminicidios',
                    kpi1: { label: 'Casos registrados', sub: '8 regiones de Oaxaca' },
                    kpi2: { label: 'Registro mensual', sub: 'Mes seleccionado' },
                    kpi3: { label: 'Acumulado anual', sub: 'Año seleccionado' }
                },
                talleres: {
                    label: '<i class="fa-solid fa-chalkboard-user me-2"></i>TALLERES Y CAPACITACIÓN',
                    clase: 'recuadro-estatal',
                    titulo: 'Talleres y capacitación',
                    kpi1: { label: 'Procesos formativos', sub: 'Total registrado' },
                    kpi2: { label: 'Talleres comunitarios', sub: 'Primer indicador' },
                    kpi3: { label: 'Diplomados', sub: 'Segundo indicador' }
                },
                proyectos: {
                    label: '<i class="fa-solid fa-diagram-project me-2"></i>PROYECTOS',
                    clase: 'recuadro-estatal',
                    titulo: 'Proyectos institucionales',
                    kpi1: { label: 'Proyectos', sub: 'Total registrado' },
                    kpi2: { label: 'Activos', sub: 'Primer indicador' },
                    kpi3: { label: 'Concluidos', sub: 'Segundo indicador' }
                },
                salud: {
                    label: '<i class="fa-solid fa-heart-pulse me-2"></i>SALUD (MUJERES Y NIÑAS)',
                    clase: 'recuadro-salud',
                    titulo: 'Salud ',
                    kpi1: { label: 'Defunciones Registradas', sub: 'EDR Preliminar INEGI' },
                    kpi2: { label: 'Causas Cardiovasculares', sub: 'Mayor incidencia' },
                    kpi3: { label: 'Cáncer de Mama', sub: 'Detección oportuna' }
                },
                educacion: {
                    label: '<i class="fa-solid fa-graduation-cap me-2"></i>EDUCACIÓN ',
                    clase: 'recuadro-educacion',
                    titulo: 'Educación y Participación Académica',
                    kpi1: { label: 'Población 6 a 14 Años', sub: 'Aptitud lectoescritura' },
                    kpi2: { label: 'Asistencia Escolar', sub: 'Tasa estatal' },
                    kpi3: { label: 'Rezago Educativo', sub: 'Brecha de género' }
                },
                vivienda: {
                    label: '<i class="fa-solid fa-house-chimney me-2"></i>VIVIENDA Y SERVICIOS',
                    clase: 'recuadro-vivienda',
                    titulo: 'Vivienda y Servicios Básicos',
                    kpi1: { label: 'Viviendas Particulares', sub: 'Censo INEGI' },
                    kpi2: { label: 'Agua Entubada', sub: 'Cobertura estatal' },
                    kpi3: { label: 'Pisos de Tierra', sub: 'Condición vulnerable' }
                },
                ingreso: {
                    label: '<i class="fa-solid fa-hand-holding-dollar me-2"></i>INGRESO Y EMPLEO',
                    clase: 'recuadro-ingreso',
                    titulo: 'Ingresos y Tasa de Desocupación',
                    kpi1: { label: 'Ingreso Promedio Trimestral', sub: 'ENIGH INEGI' },
                    kpi2: { label: 'Tasa de Desocupación', sub: 'ENOE Trimestral (Pastel)' },
                    kpi3: { label: 'Brecha de Género', sub: 'Disparidad de ingreso' }
                },
                lenguas: {
                    label: '<i class="fa-solid fa-language me-2"></i>LENGUAS INDÍGENAS',
                    clase: 'recuadro-lenguas',
                    titulo: 'Población Hablante de Lengua Indígena',
                    kpi1: { label: 'Población Hablante', sub: 'INEGI 2020' },
                    kpi2: { label: 'Mujeres Hablantes', sub: '52.5% del total' },
                    kpi3: { label: 'Hombres Hablantes', sub: '47.5% del total' }
                },
                violencia: {
                    label: '<i class="fa-solid fa-shield-heart me-2"></i>VIOLENCIA FAMILIAR',
                    clase: 'recuadro-violencia',
                    titulo: 'Violencia contra las Mujeres en el Ámbito Familiar',
                    kpi1: { label: 'Violencia Total (2021)', sub: 'Ámbito familiar' },
                    kpi2: { label: 'Violencia Psicológica', sub: 'Mayor prevalencia' },
                    kpi3: { label: 'Fuente Oficial', sub: 'ENDIREH INEGI' }
                },
                ciberacoso: {
                    label: '<i class="fa-solid fa-laptop-code me-2"></i>CIBERACOSO (MOCIBA)',
                    clase: 'recuadro-ciberacoso',
                    titulo: 'Ciberacoso contra las Mujeres (MOCIBA 2025)',
                    kpi1: { label: 'Prevalencia en Mujeres', sub: 'Oaxaca (12 años y más)' },
                    kpi2: { label: 'Mujeres Víctimas', sub: 'Cuadro 1.27 MOCIBA' },
                    kpi3: { label: 'Principal Agresor', sub: 'Solo personas desconocidas' }
                },
                fuentes: {
                    label: '<i class="fa-solid fa-book-bookmark me-2"></i>FUENTES OFICIALES',
                    clase: 'recuadro-fuentes',
                    titulo: 'Fuentes Oficiales y Metadatos',
                    sub: 'Gestión en tiempo real de badges, notas al pie y cuadros de fuentes de las 7 dimensiones'
                },
                apariencia: {
                    label: '<i class="fa-solid fa-image me-2"></i>LOGO DEL LOGIN',
                    clase: 'recuadro-nacional',
                    titulo: 'Logo del Login',
                    sub: 'Personaliza el logotipo que aparece en la pantalla de inicio de sesión'
                },
                usuarios: {
                    label: '<i class="fa-solid fa-user-plus me-2"></i>CREAR USUARIA',
                    clase: 'recuadro-nacional',
                    titulo: 'Crear Usuaria',
                    sub: 'Gestión de usuarias autorizadas'
                },
                seguridad: {
                    label: '<i class="fa-solid fa-shield-halved me-2"></i>SEGURIDAD DE CUENTA',
                    clase: 'recuadro-nacional',
                    titulo: 'Seguridad de la Cuenta y Correo',
                    sub: 'Administra tu correo de acceso y recuperación, y actualiza tu contraseña'
                }
            },

            formatearNumero(num) {
                if (num === null || num === undefined || isNaN(num)) return '0';
                return Number(num).toLocaleString('es-MX');
            },

            seleccionar(cat) {
                if (!cat) cat = 'inicio';
                const esAdminP = Boolean(window.AdminDatosUI && window.AdminDatosUI._esAdminPrincipal);
                if ((cat === 'usuarios' || cat === 'apariencia') && !esAdminP) {
                    cat = 'inicio';
                }
                const categoriaDisponible = Array.from(
                    document.querySelectorAll('#adminSidebarMenu .admin-menu-btn')
                ).some(btn => btn.dataset.cat === cat && !btn.closest('.admin-menu-item')?.classList.contains('d-none'));
                if (!categoriaDisponible) cat = 'inicio';
                this.categoriaActiva = cat;
                sessionStorage.setItem('plataforma_admin_categoria', cat);

                document.querySelectorAll('#adminSidebarMenu .admin-menu-btn').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.cat === cat);
                });

                const vistas = ['inicio', 'nacional', 'estatal', 'atendidas', 'psicologia', 'juicios', 'feminicidios', 'talleres', 'proyectos', 'salud', 'educacion', 'vivienda', 'ingreso', 'lenguas', 'violencia', 'ciberacoso', 'fuentes', 'apariencia', 'usuarios', 'seguridad'];
                vistas.forEach(v => {
                    const el = document.getElementById('adminView_' + v);
                   if (el) el.classList.toggle('d-none', v !== cat);
                });

                const kpiRow = document.getElementById('adminKpiCardsRow');
                const recuadroWrap = document.getElementById('adminDetalleRecuadro')?.parentElement;
                const quickActions = document.getElementById('adminQuickActionsGroup');
                const confirmBanner = document.getElementById('adminConfirmBanner');
                if (confirmBanner) confirmBanner.classList.add('d-none');
                
                // En INICIO, APARIENCIA, USUARIOS y SEGURIDAD: ocultar KPIs y los botones Deshacer, Respaldar, Restablecer
                const ocultarAcciones = (cat === 'inicio' || cat === 'seguridad' || cat === 'apariencia' || cat === 'usuarios');
                if (kpiRow) kpiRow.classList.toggle('d-none', ocultarAcciones);
                if (recuadroWrap) recuadroWrap.classList.toggle('d-none', cat === 'inicio' || cat === 'usuarios');
                if (quickActions) quickActions.classList.toggle('d-none', ocultarAcciones);

                const pantallaDetalle = document.getElementById('adminPantallaDetalle');
                if (pantallaDetalle) {
                    pantallaDetalle.classList.remove('d-none');
                }

                const meta = this.metaCategorias[cat];
                const recuadro = document.getElementById('adminDetalleRecuadro');
                const titulo = document.getElementById('adminDetalleTitulo');
                if (recuadro && meta) {
                    recuadro.className = 'admin-categoria-recuadro ' + meta.clase;
                }
                if (titulo && meta) {
                    titulo.innerHTML = meta.label;
                }

                const wTitle = document.getElementById('adminWorkspaceTitle');
                const wSub = document.getElementById('adminWorkspaceSubtitle');
                if (wTitle && meta) {
                    if (cat === 'inicio' && window.AdminDatosUI && window.AdminDatosUI._sesionServidorActiva) {
                        const nomActivo = window.AdminDatosUI._nombreServidor || 'Soledad Venegas';
                        wTitle.textContent = esAdminP ? 'Panel de Administración General' : `Portal de ${nomActivo}`;
                    } else {
                        wTitle.textContent = meta.titulo;
                    }
                }
                if (wSub && meta) wSub.textContent = meta.sub || 'Sincronización en tiempo real para Mapas Geoespaciales, Gráficas y Métricas';

                if (window.AdminDatosUI && typeof window.AdminDatosUI.abrirCategoria === 'function' && cat !== 'inicio') {
                    try {
                        window.AdminDatosUI.abrirCategoria(cat);
                    } catch (e) {
                        console.warn('AdminDatosUI.abrirCategoria aviso:', e);
                    }
                }

                if (cat !== 'inicio') {
                    this.actualizarKpis(cat);
                }
            },

            actualizarKpis(cat) {
                const meta = this.metaCategorias[cat];
                if (!meta) return;

                const t1 = document.getElementById('kpiCard1Title');
                const s1 = document.getElementById('kpiCard1Sub');
                const v1 = document.getElementById('kpiCard1Val');

                const t2 = document.getElementById('kpiCard2Title');
                const s2 = document.getElementById('kpiCard2Sub');
                const v2 = document.getElementById('kpiCard2Val');
                const b2 = document.getElementById('kpiCard2Badge');

                const t3 = document.getElementById('kpiCard3Title');
                const s3 = document.getElementById('kpiCard3Sub');
                const v3 = document.getElementById('kpiCard3Val');
                const b3 = document.getElementById('kpiCard3Badge');

                if (t1) t1.textContent = meta.kpi1.label;
                if (s1) s1.textContent = meta.kpi1.sub;
                if (t2) t2.textContent = meta.kpi2.label;
                if (s2) s2.textContent = meta.kpi2.sub;
                if (t3) t3.textContent = meta.kpi3.label;
                if (s3) s3.textContent = meta.kpi3.sub;

                if (cat === 'nacional') {
                    const pob = parseFloat(document.getElementById('inputAdminPobTotal')?.value) || 126014024;
                    const muj = parseFloat(document.getElementById('inputAdminMujeres')?.value) || 64540634;
                    const hom = parseFloat(document.getElementById('inputAdminHombres')?.value) || 61473390;
                    const pM = pob > 0 ? ((muj / pob) * 100).toFixed(1) + '%' : '0%';
                    const pH = pob > 0 ? ((hom / pob) * 100).toFixed(1) + '%' : '0%';
                    if (v1) v1.textContent = this.formatearNumero(pob);
                    if (v2) v2.textContent = this.formatearNumero(muj);
                    if (b2) b2.textContent = pM;
                    if (v3) v3.textContent = this.formatearNumero(hom);
                    if (b3) b3.textContent = pH;
                } else if (cat === 'estatal') {
                    const pob = parseFloat(document.getElementById('inputAdminOaxTotal')?.value) || 4132148;
                    const muj = parseFloat(document.getElementById('inputAdminOaxMujeres')?.value) || 2157305;
                    const hom = parseFloat(document.getElementById('inputAdminOaxHombres')?.value) || 1974843;
                    const pM = pob > 0 ? ((muj / pob) * 100).toFixed(1) + '%' : '0%';
                    const pH = pob > 0 ? ((hom / pob) * 100).toFixed(1) + '%' : '0%';
                    if (v1) v1.textContent = this.formatearNumero(pob);
                    if (v2) v2.textContent = this.formatearNumero(muj);
                    if (b2) b2.textContent = pM;
                    if (v3) v3.textContent = this.formatearNumero(hom);
                    if (b3) b3.textContent = pH;
                } else if (cat === 'atendidas') {
                    const adultas = Number(document.getElementById('atendidas_mujeres_adultas')?.value) || 0;
                    const adolescentes = Number(document.getElementById('atendidas_adolescentes')?.value) || 0;
                    const madres = Number(document.getElementById('atendidas_madres_tutoras')?.value) || 0;
                    const ninasNinos = Number(document.getElementById('atendidas_ninas_ninos')?.value) || 0;
                    if (v1) v1.textContent = this.formatearNumero(adultas + adolescentes + madres + ninasNinos);
                    if (v2) v2.textContent = this.formatearNumero(adultas + adolescentes);
                    if (b2) b2.textContent = 'Mujeres adultas + adolescentes';
                    if (v3) v3.textContent = this.formatearNumero(madres + ninasNinos);
                    if (b3) b3.textContent = 'Madres tutoras + niñas/os';
                } else if (['psicologia', 'juicios', 'talleres', 'proyectos'].indexOf(cat) !== -1) {
                    const valores = Array.from(document.querySelectorAll('#adminView_' + cat + ' input[type="number"]'))
                        .map(input => Number(input.value) || 0);
                    if (v1) v1.textContent = this.formatearNumero(valores.reduce((total, valor) => total + valor, 0));
                    if (v2) v2.textContent = this.formatearNumero(valores[0]);
                    if (v3) v3.textContent = this.formatearNumero(valores[1]);
                    if (b2) b2.textContent = 'Primer indicador';
                    if (b3) b3.textContent = 'Segundo indicador';
                } else if (cat === 'salud') {
                    if (v1) v1.textContent = '9,848 defunciones';
                    if (v2) v2.textContent = '2,521 diabetes';
                    if (b2) b2.textContent = '25.6%';
                    if (v3) v3.textContent = '210 mama';
                    if (b3) b3.textContent = '2.1%';
                } else if (cat === 'educacion') {
                    if (v1) v1.textContent = '330,116 menores';
                    if (v2) v2.textContent = '77.3% escolarización';
                    if (b2) b2.textContent = 'Asistencia';
                    if (v3) v3.textContent = '36.3% rezago';
                    if (b3) b3.textContent = 'Crítico';
                } else if (cat === 'vivienda') {
                    if (v1) v1.textContent = '1,125,480 viv.';
                    if (v2) v2.textContent = '64.8% agua entub.';
                    if (b2) b2.textContent = 'Básico';
                    if (v3) v3.textContent = '14.2% tierra';
                    if (b3) b3.textContent = 'Rezago';
                } else if (cat === 'ingreso') {
                    if (v1) v1.textContent = '$11,850 trimestral';
                    if (v2) v2.textContent = '1.16% desocupación';
                    if (b2) b2.textContent = 'ENOE 2026';
                    if (v3) v3.textContent = '32.4% brecha';
                    if (b3) b3.textContent = 'Desigualdad';
                } else if (cat === 'lenguas') {
                    if (v1) v1.textContent = '1,221,555 hablantes';
                    if (v2) v2.textContent = '641,200 mujeres';
                    if (b2) b2.textContent = '52.5%';
                    if (v3) v3.textContent = '580,355 hombres';
                    if (b3) b3.textContent = '47.5%';
                } else if (cat === 'ciberacoso') {
                    const est = parseFloat(document.getElementById('ciber_estimacion')?.value) || 22.4;
                    const tot = parseInt(document.getElementById('ciber_tipo_total')?.value, 10) || 322177;
                    const desc = parseFloat(document.getElementById('ciber_tipo_desconocidas_pct')?.value) || 62.3;
                    if (v1) v1.textContent = est.toFixed(1) + '%';
                    if (v2) v2.textContent = this.formatearNumero(tot) + ' mujeres';
                    if (b2) b2.textContent = 'Oaxaca';
                    if (v3) v3.textContent = desc.toFixed(1) + '% descon.';
                    if (b3) b3.textContent = 'MOCIBA 2025';
                }
            },

            filtrarCategorias(term) {
                term = (term || '').toLowerCase().trim();
                const items = document.querySelectorAll('#adminSidebarMenu .admin-menu-item');
                items.forEach(item => {
                    const text = (item.textContent || '').toLowerCase();
                    item.style.display = (!term || text.includes(term)) ? '' : 'none';
                });
            }
        };
        window.AdminMenuDashboard = AdminMenuDashboard;

        ['inputAdminPobTotal', 'inputAdminMujeres', 'inputAdminHombres'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', () => AdminMenuDashboard.actualizarKpis('nacional'));
        });
        ['inputAdminOaxTotal', 'inputAdminOaxMujeres', 'inputAdminOaxHombres'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', () => AdminMenuDashboard.actualizarKpis('estatal'));
        });
        ['atendidas_mujeres_adultas', 'atendidas_adolescentes', 'atendidas_madres_tutoras', 'atendidas_ninas_ninos'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', () => AdminMenuDashboard.actualizarKpis('atendidas'));
        });
        ['psicologia', 'juicios', 'talleres', 'proyectos'].forEach(cat => {
            document.querySelectorAll('#adminView_' + cat + ' input[type="number"]').forEach(input => {
                input.addEventListener('input', () => AdminMenuDashboard.actualizarKpis(cat));
            });
        });

        document.addEventListener('DOMContentLoaded', () => {
            const modalAdminEl = document.getElementById('modalAdmin');
            if (modalAdminEl) {
                modalAdminEl.addEventListener('show.bs.modal', (e) => {
                    if (!window.AdminDatosUI || !window.AdminDatosUI._sesionServidorActiva) {
                        if (e && e.preventDefault) e.preventDefault();
                        if (window.AdminDatosUI) window.AdminDatosUI.solicitarAccesoAdmin(true);
                        return;
                    }
                    sessionStorage.setItem('plataforma_admin_modal_abierto', 'true');
                    try {
                        history.replaceState(null, document.title, '#admin');
                    } catch(err) {}
                });
                modalAdminEl.addEventListener('shown.bs.modal', () => {
                    const catGuardada = sessionStorage.getItem('plataforma_admin_categoria') || 'inicio';
                    AdminMenuDashboard.seleccionar(catGuardada);
                });
                modalAdminEl.addEventListener('hidden.bs.modal', () => {
                    sessionStorage.setItem('plataforma_admin_modal_abierto', 'false');
                    try {
                        if (window.location.hash === '#admin') {
                            history.replaceState(null, document.title, window.location.pathname + window.location.search);
                        }
                    } catch(e) {}
                });
            }
        });
    </script>

<script>
        let miGrafica = null;
        let mapaLeaflet = null;
        let temaActual = 'poblacion';
        let estadoSeleccionado = null;
        let ambitoActual = 'ESTATAL';

     function crearOpcionesBarras(titleY, colorX) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: {
                display: true,
                anchor: 'end',
                align: 'top',
                offset: 4,
                color: '#263238',
                font: { weight: 'bold', size: 10.5 },
                formatter: function(value) {
                    if (!value && value !== 0) return '';
                    return Number(value).toLocaleString('es-MX');
                },
                clip: false
            },
            tooltip: {
                callbacks: {
                    label: function(c) {
                        return ' ' + Number(c.raw).toLocaleString('es-MX') + ' hab.';
                    }
                }
            }
        },
        layout: { padding: { top: 24, bottom: 10 } },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(v) {
                        return v >= 1000000 ? (v / 1000000).toFixed(1) + 'M'
                             : v >= 1000 ? (v / 1000).toFixed(0) + 'K' : v;
                    },
                    font: { size: 10 }
                },
                title: { display: true, text: titleY || 'Habitantes', font: { size: 11, weight: 'bold' } },
                grid: { color: 'rgba(0,0,0,0.05)' }
            },
            x: {
                ticks: { 
                    font: { size: 9, weight: 'bold' },
                    color: colorX || '#4a154b', 
                    maxRotation: 0,
                    minRotation: 0,
                    autoSkip: false,
                    padding: 5
                },
                grid: { display: false }
            }
        }
    };
}
        const regionesOaxacaCoordenadas = [
            { id: 1, clave: 'REG-01', nombre: 'Valles C', lat: 17.0732, lng: -96.7266, pob: '1,033,884', mujeresHab: '549,000', hombresHab: '484,884', mujeres: '53.1%', hombres: '46.9%', psic: 1147, juicios: 598, casos: 420 },
            { id: 2, clave: 'REG-02', nombre: 'Istmo', lat: 16.4360, lng: -95.2400, pob: '622,464', mujeresHab: '322,000', hombresHab: '300,464', mujeres: '51.7%', hombres: '48.3%', psic: 185, juicios: 120, casos: 198 },
            { id: 3, clave: 'REG-03', nombre: 'Tuxtepec', lat: 18.1000, lng: -96.1000, pob: '492,028', mujeresHab: '257,000', hombresHab: '235,028', mujeres: '52.2%', hombres: '47.8%', psic: 92, juicios: 45, casos: 99 },
            { id: 4, clave: 'REG-04', nombre: 'Costa', lat: 15.8500, lng: -96.3200, pob: '597,975', mujeresHab: '309,000', hombresHab: '288,975', mujeres: '51.7%', hombres: '48.3%', psic: 148, juicios: 74, casos: 165 },
            { id: 5, clave: 'REG-05', nombre: 'Mixteca', lat: 17.5000, lng: -97.5000, pob: '483,163', mujeresHab: '258,000', hombresHab: '225,163', mujeres: '53.4%', hombres: '46.6%', psic: 142, juicios: 82, casos: 121 },
            { id: 6, clave: 'REG-06', nombre: 'Sierra S', lat: 16.2000, lng: -96.5000, pob: '341,202', mujeresHab: '177,000', hombresHab: '164,202', mujeres: '51.9%', hombres: '48.1%', psic: 74, juicios: 38, casos: 55 },
            { id: 7, clave: 'REG-07', nombre: 'Sierra N', lat: 17.5000, lng: -96.3000, pob: '181,048', mujeresHab: '94,000', hombresHab: '87,048', mujeres: '51.9%', hombres: '48.1%', psic: 37, juicios: 18, casos: 44 },
            { id: 8, clave: 'REG-08', nombre: 'Cañada', lat: 17.8000, lng: -96.8000, pob: '179,384', mujeresHab: '93,000', hombresHab: '86,384', mujeres: '51.8%', hombres: '48.2%', psic: 25, juicios: 15, casos: 33 }
        ];

        let timerBotonTerritorial = null;
        function cambiarAmbito(ambito, elemento) {
            ambitoActual = ambito;
            try {
                sessionStorage.setItem('plataforma_vista_activa', JSON.stringify({ tipo: 'territorial', id: ambito }));
                history.replaceState(null, document.title, '#' + ambito.toLowerCase());
            } catch(e) {}

            document.querySelectorAll(".btn-territorial").forEach(btn => {
                btn.classList.remove("active");
                btn.blur();
            });

            if (elemento) {
                elemento.classList.add("active");
                if (timerBotonTerritorial) {
                    clearTimeout(timerBotonTerritorial);
                }
                timerBotonTerritorial = setTimeout(function() {
                    if (elemento) {
                        elemento.classList.remove("active");
                        elemento.blur();
                    }
                }, 1600);
            }

            if (ambito === "NACIONAL") {
                abrirVentanaNacional();
            } else if (ambito === "ESTATAL") {
                abrirVentanaEstatal();
            }
        }

        function configurarAutoCierrePopup(mapa) {
            if (!mapa) return;
            mapa.on('popupopen', function (e) {
                const popup = e.popup;
                if (popup && popup._timerAutoCierre) {
                    clearTimeout(popup._timerAutoCierre);
                }
                if (popup) {
                    popup._timerAutoCierre = setTimeout(function () {
                        if (mapa && popup && mapa.hasLayer(popup)) {
                            mapa.closePopup(popup);
                        }
                    }, 4500);
                }
            });
        }

        let modalNacionalBootstrap = null;
        let mapaMexicoLeaflet = null;
        let chartPoblacionNacional = null;
        let vistaTerritorialActiva = 'NACIONAL';

        function activarVistaTerritorialEnModal(modo) {
            vistaTerritorialActiva = (modo === 'ESTATAL') ? 'ESTATAL' : 'NACIONAL';
            const esEstatal = (vistaTerritorialActiva === 'ESTATAL');

            const contNac = document.getElementById('contenidoTerritorialNacional');
            const contEst = document.getElementById('contenidoTerritorialEstatal');
            const tituloEl = document.getElementById('modalNacionalLabel');
            const iconoEl = document.getElementById('modalTerritorialIcon');

            if (contNac) contNac.classList.toggle('d-none', esEstatal);
            if (contEst) contEst.classList.toggle('d-none', !esEstatal);
            if (tituloEl) {
                tituloEl.textContent = esEstatal ? 'POBLACIÓN TOTAL EN OAXACA' : 'POBLACIÓN TOTAL EN MÉXICO';
            }
            if (iconoEl) {
                iconoEl.innerHTML = esEstatal
                    ? '<i class="fa-solid fa-location-dot"></i>'
                    : '<i class="fa-solid fa-earth-americas"></i>';
            }
        }

        function renderizarVistaTerritorialActiva() {
            if (vistaTerritorialActiva === 'ESTATAL') {
                inicializarMapaEstatal();
                renderizarGraficaEstatalModal();
                if (mapaEstatalLeaflet) {
                    mapaEstatalLeaflet.closePopup();
                    mapaEstatalLeaflet.invalidateSize();
                }
            } else {
                inicializarMapaMexico();
                renderizarGraficaNacional();
                if (mapaMexicoLeaflet) {
                    mapaMexicoLeaflet.closePopup();
                    mapaMexicoLeaflet.invalidateSize();
                }
            }
        }

        function abrirVentanaTerritorial(modo) {
            const modalEl = document.getElementById('modalNacional');
            if (!modalEl) return;

            activarVistaTerritorialEnModal(modo);

            if (!modalNacionalBootstrap) {
                modalNacionalBootstrap = new bootstrap.Modal(modalEl);
                modalEl.addEventListener('shown.bs.modal', function () {
                    renderizarVistaTerritorialActiva();
                });
                modalEl.addEventListener('hidden.bs.modal', function () {
                    if (mapaMexicoLeaflet) mapaMexicoLeaflet.closePopup();
                    if (mapaEstatalLeaflet) mapaEstatalLeaflet.closePopup();
                });
            }

            if (modalEl.classList.contains('show')) {
                requestAnimationFrame(renderizarVistaTerritorialActiva);
            } else {
                modalNacionalBootstrap.show();
            }
        }

        function abrirVentanaNacional() {
            abrirVentanaTerritorial('NACIONAL');
        }

        function inicializarMapaMexico() {
            if (!mapaMexicoLeaflet) {
                mapaMexicoLeaflet = L.map('mapaMexico').setView([23.6345, -102.5528], 5);
                configurarAutoCierrePopup(mapaMexicoLeaflet);

                L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
                    attribution: '&copy; Esri | INEGI Censo 2020',
                    maxZoom: 18
                }).addTo(mapaMexicoLeaflet);

                if (typeof geojsonEstadosMexico !== 'undefined') {
                    L.geoJSON(geojsonEstadosMexico, {
                        style: function (feature) {
                            return {
                                color: '#682260',
                                weight: 1.5,
                                fillColor: '#f3e8f1',
                                fillOpacity: 0.25
                            };
                        },
                    
                        onEachFeature: function (feature, layer) {
                            const nombreRaw = (feature.properties && feature.properties.name) ? feature.properties.name : "Entidad Federativa";
                            
                            layer.bindPopup(function() {
                                return AdminDatos.generarHtmlPopupEstado(nombreRaw);
                            });

                            layer.on('mouseover', function () {
                                if (this !== estadoSeleccionado) {
                                    this.setStyle({ weight: 3, fillOpacity: 0.65 });
                                }
                            });

                            layer.on('mouseout', function () {
                                if (this !== estadoSeleccionado) {
                                    this.setStyle({ weight: 1.5, fillOpacity: 0.25 });
                                }
                            });

                            layer.on('click', function () {
                                if (estadoSeleccionado && estadoSeleccionado !== this) {
                                    estadoSeleccionado.setStyle({
                                        color: '#682260',
                                        weight: 1.5,
                                        fillColor: '#f3e8f1',
                                        fillOpacity: 0.25
                                    });
                                }
                                this.setStyle({ weight: 3, fillColor: '#c2185b', fillOpacity: 0.45 });
                                estadoSeleccionado = this;

                                if (mapaMexicoLeaflet) mapaMexicoLeaflet.closePopup();
                                actualizarPanelEstadoNacional(nombreRaw);
                            });
                        }
                    }).addTo(mapaMexicoLeaflet);
                }
            }
        }

        function actualizarKpisNacional() {
            if (!window.AdminDatos) return;
            const nac = AdminDatos.getNacional();
            const elTot = document.getElementById('kpiNacionalTotal');
            const elMuj = document.getElementById('kpiNacionalMujeres');
            const elPctM = document.getElementById('kpiNacionalPctMujeres');
            const elHom = document.getElementById('kpiNacionalHombres');
            const elPctH = document.getElementById('kpiNacionalPctHombres');

            if (elTot) elTot.textContent = nac.pobFormateada;
            if (elMuj) elMuj.textContent = nac.mujeresFormateada;
            if (elPctM) elPctM.textContent = nac.pctMujeres + ' del total';
            if (elHom) elHom.textContent = nac.hombresFormateada;
            if (elPctH) elPctH.textContent = nac.pctHombres + ' del total';
        }

        function actualizarPanelEstadoNacional(nombreEstado) {
            if (!window.AdminDatos) return;

            var est = AdminDatos.getEstado(nombreEstado);

            const titulo = document.getElementById('tituloPanelNacional');
            const subtitulo = document.getElementById('subtituloPanelNacional');
            const labelTotal = document.getElementById('labelNacionalTotal');
            const iconoWrapper = document.getElementById('iconoPanelNacional');
            const elTot = document.getElementById('kpiNacionalTotal');
            const elMuj = document.getElementById('kpiNacionalMujeres');
            const elPctM = document.getElementById('kpiNacionalPctMujeres');
            const elHom = document.getElementById('kpiNacionalHombres');
            const elPctH = document.getElementById('kpiNacionalPctHombres');
            const btnWrap = document.getElementById('btnVolverMexicoWrap');

            if (titulo) titulo.textContent = nombreEstado.toUpperCase();
            if (subtitulo) subtitulo.textContent = 'Datos demográficos · INEGI Censo 2020';
            if (labelTotal) labelTotal.textContent = 'Población Total';
            if (iconoWrapper) iconoWrapper.innerHTML = '<i class="fa-solid fa-location-dot"></i>';
            if (btnWrap) btnWrap.style.display = '';

            var pobNum = 0, mujNum = 0, homNum = 0, pctM = '--', pctH = '--';

            if (est) {
                pobNum = Number(est.pob) || 0;
                mujNum = Number(est.mujeres) || 0;
                homNum = Number(est.hombres) || 0;
                pctM = est.pctMujeres || (pobNum > 0 ? ((mujNum / pobNum) * 100).toFixed(1) + '%' : '--');
                pctH = est.pctHombres || (pobNum > 0 ? ((homNum / pobNum) * 100).toFixed(1) + '%' : '--');
            }

            if (elTot) elTot.textContent = pobNum.toLocaleString('es-MX');
            if (elMuj) elMuj.textContent = mujNum.toLocaleString('es-MX');
            if (elPctM) elPctM.textContent = pctM;
            if (elHom) elHom.textContent = homNum.toLocaleString('es-MX');
            if (elPctH) elPctH.textContent = pctH;

            if (chartPoblacionNacional) chartPoblacionNacional.destroy();
            const ctx = document.getElementById('canvasNacional');
            if (ctx) {
                var opts = crearOpcionesBarras('Habitantes');
                chartPoblacionNacional = new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['Total ' + nombreEstado, 'Mujeres', 'Hombres'],
                        datasets: [{
                            label: nombreEstado,
                            data: [pobNum, mujNum, homNum],
                            backgroundColor: ['#4a154b', '#c2185b', '#00897b'],
                            borderRadius: 8, borderWidth: 1, borderColor: '#ffffff', barPercentage: 0.65
                        }]
                    },
                    options: opts
                });
            }
        }

        function mostrarDatosMexicoNacional() {
            const titulo = document.getElementById('tituloPanelNacional');
            const subtitulo = document.getElementById('subtituloPanelNacional');
            const labelTotal = document.getElementById('labelNacionalTotal');
            const iconoWrapper = document.getElementById('iconoPanelNacional');
            const btnWrap = document.getElementById('btnVolverMexicoWrap');

            if (titulo) titulo.textContent = 'MÉXICO';
            if (subtitulo) subtitulo.textContent = 'Haz clic en un estado para ver sus datos';
            if (labelTotal) labelTotal.textContent = ' México';
            if (iconoWrapper) iconoWrapper.innerHTML = '<i class="fa-solid fa-earth-americas"></i>';
            if (btnWrap) btnWrap.style.display = 'none';

            if (estadoSeleccionado) {
                estadoSeleccionado.setStyle({ color:'#682260', weight:1.5, fillColor:'#f3e8f1', fillOpacity:0.25 });
                estadoSeleccionado = null;
            }

            actualizarKpisNacional();
            renderizarGraficaNacional();
        }

        function actualizarKpisEstatal() {
            if (!window.AdminDatos) return;
            const est = AdminDatos.getEstatal();
            const elTot = document.getElementById('kpiEstatalTotal');
            const elMuj = document.getElementById('kpiEstatalMujeres');
            const elPctM = document.getElementById('kpiEstatalPctMujeres');
            const elHom = document.getElementById('kpiEstatalHombres');
            const elPctH = document.getElementById('kpiEstatalPctHombres');

            if (elTot) elTot.textContent = est.pobFormateada;
            if (elMuj) elMuj.textContent = est.mujeresFormateada;
            if (elPctM) elPctM.textContent = est.pctMujeres + ' del total';
            if (elHom) elHom.textContent = est.hombresFormateada;
            if (elPctH) elPctH.textContent = est.pctHombres + ' del total';
        }

        function renderizarGraficaNacional() {
            actualizarKpisNacional();
            if (chartPoblacionNacional) chartPoblacionNacional.destroy();
            const ctxNacional = document.getElementById('canvasNacional').getContext('2d');
            const nac = AdminDatos.getNacional();
            const opts = crearOpcionesBarras('Millones de Habitantes');
            opts.plugins.tooltip.callbacks.label = function(c) {
                const nacCur = AdminDatos.getNacional();
                const val = Number(c.raw).toLocaleString('es-MX');
                let sub = '';
                if (c.dataIndex === 1) sub = ' (' + nacCur.pctMujeres + ')';
                if (c.dataIndex === 2) sub = ' (' + nacCur.pctHombres + ')';
                return ' ' + val + ' hab.' + sub;
            };
            chartPoblacionNacional = new Chart(ctxNacional, {
                type: 'bar',
                data: {
                    labels: ['Población Total', 'Mujeres en México', 'Hombres en México'],
                    datasets: [{
                        label: 'Habitantes',
                        data: [nac.pob, nac.mujeres, nac.hombres],
                        backgroundColor: ['#4a154b', '#c2185b', '#00897b'],
                        borderRadius: 8, borderWidth: 1, borderColor: '#ffffff', barPercentage: 0.65
                    }]
                },
                options: opts
            });
        }

        let mapaEstatalLeaflet = null;
        let chartPoblacionEstatalModal = null;

        function abrirVentanaEstatal() {
            abrirVentanaTerritorial('ESTATAL');
        }

        function inicializarMapaEstatal() {
            if (!mapaEstatalLeaflet) {
                mapaEstatalLeaflet = L.map('mapaEstatal').setView([17.0732, -96.7266], 7);
                configurarAutoCierrePopup(mapaEstatalLeaflet);

                L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
                    attribution: '&copy; Esri | INEGI Censo 2020',
                    maxZoom: 18
                }).addTo(mapaEstatalLeaflet);

                if (typeof geojsonEstadosMexico !== 'undefined') {
                    const featureOaxaca = geojsonEstadosMexico.features.filter(f => f.properties && f.properties.name && f.properties.name.toLowerCase().includes('oaxaca'));
                    if (featureOaxaca.length > 0) {
                        const capaOaxaca = L.geoJSON({ type: "FeatureCollection", features: featureOaxaca }, {
                            style: {
                                color: '#8e24aa',
                                weight: 4,
                                fillColor: '#ce93d8',
                                fillOpacity: 0.35
                            },
                            onEachFeature: function(feature, layer) {
                                layer.bindPopup(function() {
                                    return AdminDatos.generarHtmlPopupEstatal();
                                });
                            }
                        }).addTo(mapaEstatalLeaflet);

                        try {
                            mapaEstatalLeaflet.fitBounds(capaOaxaca.getBounds(), { padding: [15, 15] });
                        } catch(e) {}
                    }
                }
            } else {
                setTimeout(() => { mapaEstatalLeaflet.invalidateSize(); }, 200);
            }
        }

        function renderizarGraficaEstatalModal() {
            actualizarKpisEstatal();
            if (chartPoblacionEstatalModal) chartPoblacionEstatalModal.destroy();
            const ctxEstatal = document.getElementById('canvasEstatalModal').getContext('2d');
            const est = AdminDatos.getEstatal();
            const opts = crearOpcionesBarras('Millones de Habitantes');
            opts.plugins.tooltip.callbacks.label = function(c) {
                const estCur = AdminDatos.getEstatal();
                const val = Number(c.raw).toLocaleString('es-MX');
                let sub = '';
                if (c.dataIndex === 1) sub = ' (' + estCur.pctMujeres + ')';
                if (c.dataIndex === 2) sub = ' (' + estCur.pctHombres + ')';
                return ' ' + val + ' hab.' + sub;
            };
            chartPoblacionEstatalModal = new Chart(ctxEstatal, {
                type: 'bar',
                data: {
                    labels: ['Población Total Oaxaca', 'Mujeres en Oaxaca', 'Hombres en Oaxaca'],
                    datasets: [{
                        label: 'Habitantes',
                        data: [est.pob, est.mujeres, est.hombres],
                        backgroundColor: ['#4a154b', '#c2185b', '#00897b'],
                        borderRadius: 8, borderWidth: 1, borderColor: '#ffffff', barPercentage: 0.65
                    }]
                },
                options: opts
            });
        }

        document.addEventListener("show.bs.modal", function () {
            document.documentElement.style.overflow = "hidden";
        });
        document.addEventListener("shown.bs.modal", function () {
            document.querySelectorAll(".btn-territorial").forEach(btn => {
                btn.classList.remove("active");
                btn.blur();
            });
            document.querySelectorAll(".tema-card").forEach(card => {
                card.classList.remove("active");
                card.blur();
            });
        });
        document.addEventListener("hidden.bs.modal", function (event) {
            try {
                sessionStorage.removeItem('plataforma_vista_activa');
                
                if (window.location.hash) {
                    history.replaceState(null, document.title, window.location.pathname + window.location.search);
                }
            } catch(e) {}

            document.querySelectorAll(".btn-territorial").forEach(btn => {
                btn.classList.remove("active");
                btn.blur();
            });
            document.querySelectorAll(".tema-card").forEach(card => {
                card.classList.remove("active");
                card.blur();
            });
            if (!document.querySelector(".modal.show")) {
                document.documentElement.style.overflow = "";
            }
        });

        function restaurarVistaGuardada() {
            const adminModalAbierto = sessionStorage.getItem('plataforma_admin_modal_abierto') === 'true';
            const hash = window.location.hash;

            // Validar siempre contra el servidor PHP antes de restaurar el panel administrativo
            if (adminModalAbierto || hash === '#admin') {
                if (window.AdminDatosUI && typeof window.AdminDatosUI.restaurarAdminDesdeServidor === 'function') {
                    window.AdminDatosUI.restaurarAdminDesdeServidor(hash === '#admin');
                }
                return;
            }

            let vista = null;
            try {
                const guardada = sessionStorage.getItem('plataforma_vista_activa');
                if (guardada) vista = JSON.parse(guardada);
            } catch(e) {}

            

            if (hash) {
                if (hash === '#nacional') vista = { tipo: 'territorial', id: 'NACIONAL' };
                else if (hash === '#estatal') vista = { tipo: 'territorial', id: 'ESTATAL' };
                else if (hash.startsWith('#tema-')) {
                    vista = { tipo: 'tema', id: hash.replace('#tema-', '') };
                }
            }

            if (vista) {
                if (vista.tipo === 'territorial') {
                    const btn = document.getElementById(vista.id === 'NACIONAL' ? 'btnNacional' : 'btnEstatal');
                    cambiarAmbito(vista.id, btn);
                } else if (vista.tipo === 'tema') {
                    const card = document.querySelector(`.tema-card[onclick*="'${vista.id}'"]`);
                    if (typeof mostrarTema === 'function') {
                        mostrarTema(vista.id, card);
                    }
                }
            }
        }



        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Chart !== 'undefined' && typeof ChartDataLabels !== 'undefined') {
                Chart.register(ChartDataLabels);
            }
            if (window.AdminDatos) {
                AdminDatos.onCambio(function() {
                    actualizarKpisNacional();
                    actualizarKpisEstatal();

                    const modalNacEl = document.getElementById('modalNacional');
                    if (modalNacEl && modalNacEl.classList.contains('show')) {
                        if (vistaTerritorialActiva === 'ESTATAL') {
                            renderizarGraficaEstatalModal();
                        } else {
                            renderizarGraficaNacional();
                        }
                    }
                });
            }

            actualizarKpisNacional();
            actualizarKpisEstatal();
            restaurarVistaGuardada();

            requestAnimationFrame(function() {
                document.documentElement.classList.remove('recarga-modal-activa');
            });
        });
    </script>
<!-- SCRIPT OPTIMIZADO PARA GENERAR LAS TARJETAS MINI EN EL FOOTER -->
<script>
    const DIMENSIONES = [
        { id: 'atendidas',    nombre: 'Atendidas',    icono: 'fa-people-group',       color: 'tema-atendidas' },
        { id: 'psicologia',   nombre: 'Psicología',   icono: 'fa-hand-holding-heart', color: 'tema-psicologia' },
        { id: 'juicios',      nombre: 'Juicios',      icono: 'fa-scale-balanced',     color: 'tema-legal' },
        { id: 'feminicidios', nombre: 'Feminicidios', icono: 'fa-ribbon',             color: 'tema-feminicidios' },
        { id: 'talleres',     nombre: 'Talleres',     icono: 'fa-chalkboard-user',    color: 'tema-talleres' },
        { id: 'proyectos',    nombre: 'Proyectos',    icono: 'fa-diagram-project',    color: 'tema-proyectos' },
        { id: 'salud',        nombre: 'Salud',        icono: 'fa-heart-pulse',        color: 'tema-salud' },
        { id: 'educacion',    nombre: 'Educación',    icono: 'fa-book-open',          color: 'tema-educacion' },
        { id: 'vivienda',     nombre: 'Vivienda',     icono: 'fa-house-chimney',      color: 'tema-vivienda' },
        { id: 'ingreso',      nombre: 'Ingreso',      icono: 'fa-sack-dollar',        color: 'tema-ingreso' },
        { id: 'lenguas',      nombre: 'Lenguas',      icono: 'fa-language',           color: 'tema-lenguas' },
        { id: 'violencia',    nombre: 'Violencia',    icono: 'fa-shield-heart',       color: 'tema-violencia' },
        { id: 'ciberacoso',  nombre: 'Ciberacoso',   icono: 'fa-laptop-code',        color: 'tema-ciberacoso' },
        { id: 'sustentable', nombre: 'Sustentable',  icono: 'fa-globe',              color: 'tema-sustentable' }
    ];

    let timerTarjetaMiniActiva = null;

    function crearTarjetaMini(dim) {
        return `
            <div class="tema-card-mini"
                 data-dim="${dim.id}"
                 onclick="seleccionarTarjetaMini('${dim.id}', this)"
                 title="${dim.nombre}">
                <div class="tema-icon-wrapper ${dim.color}">
                    <i class="fa-solid ${dim.icono}"></i>
                </div>
                <span class="tema-nombre-mini">${dim.nombre}</span>
            </div>
        `;
    }

    function renderizarTarjetasFooter() {
        const contenedores = document.querySelectorAll('#contenedorTarjetasModal');
        contenedores.forEach(contenedor => {
            contenedor.innerHTML = DIMENSIONES.map(d => crearTarjetaMini(d)).join('');
        });
    }

    function seleccionarTarjetaMini(idDim, elemento) {
        document.querySelectorAll('.tema-card-mini').forEach(t => t.classList.remove('active'));

        if (elemento) {
            elemento.classList.add('active');

            if (timerTarjetaMiniActiva) clearTimeout(timerTarjetaMiniActiva);
            timerTarjetaMiniActiva = setTimeout(function () {
                if (elemento) {
                    elemento.classList.remove('active');
                    elemento.blur();
                }
            }, 1600);
        }

        if (typeof mostrarTema === 'function') {
            mostrarTema(idDim, null);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        renderizarTarjetasFooter();
    });
</script>
</body>
</html>