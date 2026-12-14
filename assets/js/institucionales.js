// assets/js/institucionales.js - Gráficas (Por Mes y Por Año) y panel administrativo
// con la misma estructura y paleta visual de las demás categorías de la plataforma GESMujer
(function (window, document) {
    'use strict';

    const API_URL = 'api/indicadores_institucionales.php';
    const STORAGE_KEY = 'gesmujer_institucionales_v2';
    const STORAGE_PREV_KEY = 'gesmujer_institucionales_prev_v2';
    const MAX_ANIOS_ADMIN = 3;
    // Paleta pastel suave y armoniosa para las 6 categorías institucionales
    const PALETTE_PASTEL = ['#64C7D2', '#E88DB8', '#7EC99B', '#F4A98B', '#B39DDB', '#F6D277', '#7EB6E8', '#EF9A9A'];
    const MESES_CORTOS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    const MESES_LARGOS = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
    ];

    const CATALOGO = {
        atendidas: {
            clave: 'atendidas',
            titulo: 'Usuarias Atendidas',
            ejeY: 'Usuarias',
            icono: 'fa-people-group',
            colorIcono: '#00838f',
            subcategorias: [
                { key: 'mujeres_adultas', label: 'Mujeres adultas', color: '#64C7D2' },
                { key: 'adolescentes',    label: 'Adolescentes',    color: '#E88DB8' },
                { key: 'madres_tutoras',  label: 'Madres tutoras',  color: '#7EC99B' },
                { key: 'ninas_ninos',     label: 'Niñas y niños',   color: '#F4A98B' }
            ],
            defaults2026: { mujeres_adultas: 4, adolescentes: 2, madres_tutoras: 2, ninas_ninos: 27 },
            descMensual: 'Cada registro mensual refleja a mujeres adultas, adolescentes, madres tutoras, así como niñas y niños que acuden a GESMujer en busca de escucha, orientación y acompañamiento integral. Observar esta distribución mes a mes permite identificar la demanda de atención en cada grupo poblacional y fortalecer la respuesta institucional con calidez, respeto y perspectiva de género.',
            descAnual: 'El consolidado anual reúne el acompañamiento brindado a mujeres adultas, adolescentes, madres tutoras, niñas y niños que encontraron en GESMujer un espacio seguro y libre de violencia. Esta mirada panorámica facilita valorar el alcance acumulado de los servicios de atención y orientar acciones continuas para construir entornos de bienestar, confianza y ejercicio pleno de derechos.'
        },
        psicologia: {
            clave: 'psicologia',
            titulo: 'Atención y Asesoría Psicológica',
            ejeY: 'Sesiones',
            icono: 'fa-hand-holding-heart',
            colorIcono: '#7b1fa2',
            subcategorias: [
                { key: 'psicologia_asesoria_inicial',     label: 'Asesoría inicial',     color: '#B39DDB' },
                { key: 'psicologia_terapia_continua',     label: 'Terapia continua',     color: '#E88DB8' },
                { key: 'psicologia_contencion_crisis',    label: 'Contención en crisis', color: '#64C7D2' },
                { key: 'psicologia_canalizacion_clinica', label: 'Canalización clínica', color: '#F4A98B' }
            ],
            defaults2026: { psicologia_asesoria_inicial: 0, psicologia_terapia_continua: 0, psicologia_contencion_crisis: 0, psicologia_canalizacion_clinica: 0 },
            descMensual: 'A través del seguimiento mensual en asesoría inicial, terapia continua, contención en crisis y canalización clínica, GESMujer acompaña a niñas, adolescentes y mujeres en sus procesos de recuperación emocional. Analizar la evolución por mes permite adaptar la atención terapéutica a las necesidades emergentes y garantizar una escucha activa, ética y con enfoque de derechos humanos.',
            descAnual: 'El balance anual muestra la labor sostenida del área psicológica en orientación inicial, procesos terapéuticos continuos, atención en crisis y derivaciones clínicas especializadas. Este panorama ayuda a comprender el impacto acumulado del acompañamiento emocional y a reforzar estrategias que promuevan la salud mental, la autonomía y una vida libre de violencias.'
        },
        juicios: {
            clave: 'juicios',
            titulo: 'Juicios y Asesoría Legal',
            ejeY: 'Servicios',
            icono: 'fa-scale-balanced',
            colorIcono: '#283593',
            subcategorias: [
                { key: 'juicios_asesoria_legal',      label: 'Asesoría legal',        color: '#7EB6E8' },
                { key: 'juicios_pension_alimenticia', label: 'Pensión alimenticia',   color: '#64C7D2' },
                { key: 'juicios_guarda_custodia',     label: 'Guarda y custodia',     color: '#E88DB8' },
                { key: 'juicios_divorcio_incausado',  label: 'Divorcio incausado',    color: '#7EC99B' },
                { key: 'juicios_ordenes_proteccion',  label: 'Órdenes de protección', color: '#F4A98B' }
            ],
            defaults2026: { juicios_asesoria_legal: 0, juicios_pension_alimenticia: 0, juicios_guarda_custodia: 0, juicios_divorcio_incausado: 0, juicios_ordenes_proteccion: 0 },
            descMensual: 'El seguimiento mensual del área jurídica visibiliza las asesorías legales, procesos de pensión alimenticia, guarda y custodia, divorcio incausado y solicitudes de órdenes de protección acompañadas por GESMujer. Consultar este comportamiento mes a mes contribuye a identificar las necesidades legales más frecuentes y brindar orientación oportuna hacia el acceso efectivo a la justicia.',
            descAnual: 'El consolidado anual concentra los servicios jurídicos brindados en materia familiar y de protección a mujeres y sus familias frente a situaciones de vulneración de derechos. Esta visión integral permite dimensionar el esfuerzo legal sostenido en la defensa de la dignidad, la seguridad y la restitución plena de derechos ante las instancias correspondientes.'
        },
        feminicidios: {
            clave: 'feminicidios',
            titulo: 'Registro Hemerográfico de Feminicidios',
            ejeY: 'Casos',
            icono: 'fa-ribbon',
            colorIcono: '#c62828',
            subcategorias: [
                { key: 'valles_centrales', label: 'Valles Centrales', color: '#64C7D2' },
                { key: 'istmo',            label: 'Istmo',            color: '#E88DB8' },
                { key: 'Papaloapan',       label: 'Papaloapan',       color: '#7EC99B' },
                { key: 'costa',            label: 'Costa',            color: '#F4A98B' },
                { key: 'mixteca',          label: 'Mixteca',          color: '#B39DDB' },
                { key: 'sierra_sur',       label: 'Sierra Sur',       color: '#EF9A9A' },
                { key: 'sierra_norte',     label: 'Sierra Norte',     color: '#F6D277' },
                { key: 'canada',           label: 'Cañada',           color: '#7EB6E8' }
            ],
            defaults2026: { valles_centrales: 28, istmo: 43, Papaloapan: 4, costa: 38, mixteca: 13, sierra_sur: 16, sierra_norte: 6, canada: 6 },
            descMensual: 'El monitoreo hemerográfico mensual documenta la ocurrencia de feminicidios en las distintas regiones de Oaxaca con el propósito de visibilizar una problemática que exige atención urgente. El seguimiento por mes permite reconocer dinámicas territoriales, sostener la memoria colectiva y fortalecer la exigencia ciudadana de prevención, investigación diligente y acceso a la justicia.',
            descAnual: 'El concentrado anual por regiones refleja la distribución territorial de los feminicidios documentados hemerográficamente en la entidad. Mantener este registro sistemático ofrece evidencia clara para impulsar políticas públicas de prevención, proteger la vida de niñas, adolescentes y mujeres, y combatir la impunidad con memoria y compromiso social.'
        },
        talleres: {
            clave: 'talleres',
            titulo: 'Talleres y Capacitación Comunitaria',
            ejeY: 'Procesos',
            icono: 'fa-chalkboard-user',
            colorIcono: '#e65100',
            subcategorias: [
                { key: 'talleres_comunitarios', label: 'Talleres comunitarios', color: '#64C7D2' },
                { key: 'talleres_diplomados',   label: 'Diplomados',            color: '#E88DB8' },
                { key: 'talleres_seminarios',   label: 'Seminarios',            color: '#7EC99B' },
                { key: 'talleres_modulos',      label: 'Módulos',               color: '#F4A98B' }
            ],
            defaults2026: { talleres_comunitarios: 0, talleres_diplomados: 0, talleres_seminarios: 0, talleres_modulos: 0 },
            descMensual: 'Mediante talleres comunitarios, diplomados, seminarios y módulos formativos, GESMujer impulsa mes a mes espacios de aprendizaje colectivo en comunidades de Oaxaca. El registro mensual permite dar seguimiento a la labor educativa en derechos humanos, prevención de violencias y autonomía, fortaleciendo liderazgos locales y redes solidarias de mujeres.',
            descAnual: 'El resumen anual reúne todos los procesos formativos realizados en sus distintas modalidades educativas y comunitarias. Esta perspectiva evidencia cómo la formación continua siembra conciencia, multiplica saberes y consolida comunidades más informadas, participativas y comprometidas con la igualdad sustantiva.'
        },
        proyectos: {
            clave: 'proyectos',
            titulo: 'Proyectos Institucionales',
            ejeY: 'Proyectos',
            icono: 'fa-diagram-project',
            colorIcono: '#00695c',
            subcategorias: [
                { key: 'proyectos_activos',    label: 'Activos',    color: '#64C7D2' },
                { key: 'proyectos_concluidos', label: 'Concluidos', color: '#E88DB8' },
                { key: 'proyectos_en_gestion', label: 'En gestión', color: '#7EC99B' }
            ],
            defaults2026: { proyectos_activos: 0, proyectos_concluidos: 0, proyectos_en_gestion: 0 },
            descMensual: 'El reporte mensual muestra la situación de la cartera de proyectos institucionales activos, concluidos y en gestión que ejecuta GESMujer en favor de las mujeres de Oaxaca. Dar seguimiento mes a mes favorece una administración transparente, ordenada y orientada a convertir cada iniciativa en acciones concretas de impacto social.',
            descAnual: 'El consolidado anual resume el avance y la continuidad de los proyectos impulsados mediante la articulación institucional, fondos públicos y alianzas solidarias. Esta visión global respalda la rendición de cuentas y refleja el compromiso permanente por sostener programas que transforman realidades en las comunidades.'
        }
    };

    const ANIO_ACTUAL = new Date().getFullYear() >= 2026 ? new Date().getFullYear() : 2026;
    const MES_ACTUAL = new Date().getMonth() + 1;

    let _store = null;
    let _cargaPromise = null;
    let _chartMensual = null;
    let _chartAnual = null;
    let _publicoEstado = {
        dimension: null,
        anioMensual: String(ANIO_ACTUAL),
        anioAnual: String(ANIO_ACTUAL)
    };
    let _adminEstado = {};

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    function crearRegistroCero(dimKey) {
        const obj = {};
        CATALOGO[dimKey].subcategorias.forEach(s => { obj[s.key] = 0; });
        return obj;
    }

    function sumarObjeto(obj) {
        return Object.values(obj || {}).reduce((acc, v) => acc + (Number(v) || 0), 0);
    }

    function crearBaselineDimension(dimKey) {
        const meta = CATALOGO[dimKey];
        const registros = {};
        registros[String(ANIO_ACTUAL)] = {};
        if (meta && sumarObjeto(meta.defaults2026) > 0) {
            registros[String(ANIO_ACTUAL)][String(MES_ACTUAL)] = Object.assign({}, meta.defaults2026);
        }
        return registros;
    }

    function crearBaselineStore() {
        const base = {};
        Object.keys(CATALOGO).forEach(dimKey => {
            base[dimKey] = {
                registros: crearBaselineDimension(dimKey)
            };
        });
        return base;
    }

    function guardarSnapshotDimension(dimKey) {
        if (!_store || !_store[dimKey]) return;
        try {
            const raw = localStorage.getItem(STORAGE_PREV_KEY);
            const prevMap = raw ? JSON.parse(raw) : {};
            prevMap[dimKey] = JSON.parse(JSON.stringify(_store[dimKey].registros || {}));
            localStorage.setItem(STORAGE_PREV_KEY, JSON.stringify(prevMap));
        } catch (e) {}
    }

    function cargarLocalStore() {
        const base = crearBaselineStore();
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object') {
                    Object.keys(CATALOGO).forEach(dimKey => {
                        if (parsed[dimKey] && typeof parsed[dimKey] === 'object') {
                            if (parsed[dimKey].registros && typeof parsed[dimKey].registros === 'object') {
                                base[dimKey].registros = parsed[dimKey].registros;
                            }
                        }
                    });
                }
            }
        } catch (e) {}
        _store = base;
        return _store;
    }

    function guardarLocalStore() {
        try {
            if (_store) localStorage.setItem(STORAGE_KEY, JSON.stringify(_store));
        } catch (e) {}
    }

    function fusionarDesdeServidor(dimensionesServidor, reemplazarVacios = false) {
        if (!_store) cargarLocalStore();
        if (!dimensionesServidor || typeof dimensionesServidor !== 'object') return;
        Object.keys(CATALOGO).forEach(dimKey => {
            const srv = dimensionesServidor[dimKey];
            if (!srv || typeof srv !== 'object') return;
            const regsSrv = srv.registros && typeof srv.registros === 'object' ? srv.registros : {};
            const tieneRegistrosSrv = Object.keys(regsSrv).length > 0;
            if (tieneRegistrosSrv) {
                _store[dimKey].registros = regsSrv;
            } else if (reemplazarVacios) {
                _store[dimKey].registros = crearBaselineDimension(dimKey);
            }
        });
        guardarLocalStore();
    }

    function sincronizarDesdeServidor(forzar) {
        if (!_store) cargarLocalStore();
        if (_cargaPromise && !forzar) return _cargaPromise;
        const antesJson = JSON.stringify(_store);
        _cargaPromise = fetch(API_URL, { method: 'GET', cache: 'no-store', credentials: 'same-origin' })
            .then(res => res.ok ? res.json() : null)
            .then(json => {
                if (json && json.status === 'success' && json.dimensiones) {
                    fusionarDesdeServidor(json.dimensiones, true);
                }
                return JSON.stringify(_store) !== antesJson;
            })
            .catch(() => false);
        return _cargaPromise;
    }

    function ordenarAniosParaVistaPublica(anios) {
        const actual = String(ANIO_ACTUAL);
        const otros = anios.filter(a => a !== actual).sort((a, b) => Number(b) - Number(a));
        return [actual, ...otros];
    }

    function obtenerAniosDisponibles(dimKey) {
        if (!_store) cargarLocalStore();
        const regs = (_store[dimKey] && _store[dimKey].registros) ? _store[dimKey].registros : {};
        const set = new Set(Object.keys(regs).map(a => String(a)).filter(a => /^\d{4}$/.test(a)));
        set.add(String(ANIO_ACTUAL));
        return Array.from(set).sort((a, b) => Number(a) - Number(b));
    }

    function obtenerValoresMes(dimKey, anio, mes) {
        if (!_store) cargarLocalStore();
        const cero = crearRegistroCero(dimKey);
        const regs = _store[dimKey]?.registros?.[String(anio)]?.[String(mes)];
        if (!regs || typeof regs !== 'object') return cero;
        Object.keys(cero).forEach(k => {
            const v = Number(regs[k]);
            cero[k] = Number.isFinite(v) && v >= 0 ? Math.round(v) : 0;
        });
        return cero;
    }

    function obtenerMesesConDatos(dimKey, anio) {
        const lista = [];
        for (let m = 1; m <= 12; m++) {
            const vals = obtenerValoresMes(dimKey, anio, m);
            if (sumarObjeto(vals) > 0) lista.push(m);
        }
        return lista;
    }

    function obtenerAcumuladoAnual(dimKey, anio) {
        const meta = CATALOGO[dimKey];
        const suma = crearRegistroCero(dimKey);
        let hayMensuales = false;

        for (let m = 1; m <= 12; m++) {
            const regsMes = _store?.[dimKey]?.registros?.[String(anio)]?.[String(m)];
            if (regsMes && typeof regsMes === 'object') {
                const vals = obtenerValoresMes(dimKey, anio, m);
                if (sumarObjeto(vals) > 0) hayMensuales = true;
                meta.subcategorias.forEach(s => { suma[s.key] += vals[s.key]; });
            }
        }

        const regCero = _store?.[dimKey]?.registros?.[String(anio)]?.['0'];
        if (regCero && typeof regCero === 'object') {
            const valsCero = obtenerValoresMes(dimKey, anio, 0);
            if (!hayMensuales) {
                meta.subcategorias.forEach(s => { suma[s.key] = valsCero[s.key]; });
            } else {
                meta.subcategorias.forEach(s => { suma[s.key] += valsCero[s.key]; });
            }
        }

        return suma;
    }

    function crearOpcionesEstiloViolencia(ejeY) {
        return {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { top: 28, bottom: 5, left: 5, right: 10 }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        font: { size: 11, weight: 'bold' },
                        boxWidth: 12,
                        padding: 12
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function (c) {
                            return ' ' + c.dataset.label + ': ' + Number(c.raw).toLocaleString('es-MX');
                        }
                    }
                },
                datalabels: {
                    display: true,
                    anchor: 'end',
                    align: 'top',
                    clip: false,
                    offset: 4,
                    color: '#263238',
                    font: { weight: 'bold', size: 10 },
                    formatter: function (v) {
                        return v != null ? Number(v).toLocaleString('es-MX') : '';
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grace: '18%',
                    title: {
                        display: true,
                        text: ejeY,
                        color: '#666',
                        font: { size: 10.5, weight: '500' }
                    },
                    ticks: {
                        precision: 0,
                        font: { size: 10 },
                        callback: v => v >= 1000000 ? (v / 1000000).toFixed(1) + 'M' : v >= 1000 ? (v / 1000).toFixed(0) + 'K' : v
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: {
                    ticks: {
                        font: { size: 10, weight: 'bold' },
                        color: '#4a154b',
                        autoSkip: false,
                        maxRotation: 0,
                        minRotation: 0
                    },
                    grid: { display: false }
                }
            }
        };
    }

    function renderizarLecturaSimple(texto) {
        return `
            <div class="d-flex align-items-start gap-2 mb-2">
                <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                <div style="flex:1;">
                    <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                    <p class="small mb-0" style="color:#444; line-height:1.55; text-align:justify;">${escapeHtml(texto)}</p>
                </div>
            </div>
        `;
    }

    function crearOpcionesBarrasAgrupadas(ejeY, tituloTooltipFn, mostrarLeyendaInterna = true) {
        return {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { top: 28, bottom: 6, left: 6, right: 10 }
            },
            plugins: {
                legend: {
                    display: mostrarLeyendaInterna,
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        font: { size: 11, weight: '600' },
                        color: '#3a2240',
                        boxWidth: 9,
                        boxHeight: 9,
                        padding: 16
                    }
                },
                tooltip: {
                    mode: 'nearest',
                    intersect: true,
                    callbacks: {
                        title: tituloTooltipFn || (items => (items.length ? items[0].label : '')),
                        label: c => ` ${c.dataset.label}: ${Number(c.raw).toLocaleString('es-MX')}`
                    }
                },
                datalabels: {
                    display: function (ctx) {
                        const val = ctx.dataset.data[ctx.dataIndex];
                        return val !== null && val !== undefined && Number(val) > 0;
                    },
                    anchor: 'end',
                    align: 'top',
                    clip: false,
                    offset: 3,
                    color: '#263238',
                    font: { weight: 'bold', size: 10 },
                    formatter: v => (v !== null && v !== undefined ? Number(v).toLocaleString('es-MX') : '')
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grace: '18%',
                    title: {
                        display: true,
                        text: ejeY,
                        color: '#666',
                        font: { size: 10.5, weight: '500' }
                    },
                    ticks: {
                        precision: 0,
                        font: { size: 10 },
                        callback: v => v >= 1000000 ? (v / 1000000).toFixed(1) + 'M' : v >= 1000 ? (v / 1000).toFixed(0) + 'K' : v
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.06)',
                        borderDash: [3, 3]
                    }
                },
                x: {
                    ticks: {
                        font: { size: 10.5, weight: 'bold' },
                        color: '#4a154b',
                        autoSkip: false,
                        maxRotation: 0,
                        minRotation: 0
                    },
                    grid: { display: false }
                }
            }
        };
    }

    function dibujarGraficaMensual(dimKey) {
        const meta = CATALOGO[dimKey];
        const anio = _publicoEstado.anioMensual;

        const tituloEl = document.getElementById('modalTematicoGraficaTitulo');
        const badgeEl = document.getElementById('modalTematicoFuenteCorta');
        const analisisEl = document.getElementById('modalTematicoAnalisisCard');

        if (tituloEl) {
            tituloEl.innerHTML = `<i class="fa-solid ${meta.icono} me-2" style="color: ${meta.colorIcono};"></i> ${escapeHtml(meta.titulo)} por Mes`;
        }
        if (badgeEl) badgeEl.textContent = 'CISGES';
        if (analisisEl) analisisEl.innerHTML = renderizarLecturaSimple(meta.descMensual);

        if (_chartMensual) { _chartMensual.destroy(); _chartMensual = null; }
        const canvas = document.getElementById('canvasTematicoPrincipal');
        if (!canvas) return;

        // Leyenda superior fija fuera del scroll horizontal para que siempre quede visible y centrada
        const leyendaMensualEl = document.getElementById('leyendaInstitucionalMensual');
        if (leyendaMensualEl) {
            leyendaMensualEl.innerHTML = meta.subcategorias.map((sub, idx) => {
                const color = sub.color || PALETTE_PASTEL[idx % PALETTE_PASTEL.length];
                return `
                    <span class="d-inline-flex align-items-center gap-2" style="font-size: 0.78rem; font-weight: 600; color: #3a2240;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: ${color}; display: inline-block; flex-shrink: 0;"></span>
                        ${escapeHtml(sub.label)}
                    </span>
                `;
            }).join('');
        }

        // Ajustar ancho mínimo según número de subcategorías para que las barras luzcan anchas y legibles
        const wrapMensual = document.getElementById('wrapCanvasTematicoPrincipal');
        if (wrapMensual) {
            wrapMensual.style.minWidth = meta.subcategorias.length >= 6 ? '1380px' : '980px';
        }

        // 12 meses (Ene-Dic) con barras agrupadas lado a lado en colores pasteles por subcategoría
        const valoresPorMes = [];
        for (let m = 1; m <= 12; m++) {
            valoresPorMes.push(obtenerValoresMes(dimKey, anio, m));
        }

        const datasets = meta.subcategorias.map((sub, idx) => ({
            label: sub.label,
            data: valoresPorMes.map(v => (v[sub.key] > 0 ? v[sub.key] : null)),
            backgroundColor: sub.color || PALETTE_PASTEL[idx % PALETTE_PASTEL.length],
            borderRadius: 6,
            borderSkipped: false,
            borderWidth: 1,
            borderColor: '#ffffff',
            minBarLength: 10,
            barPercentage: 0.9,
            categoryPercentage: 0.84
        }));

        _chartMensual = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: MESES_CORTOS,
                datasets: datasets
            },
            options: crearOpcionesBarrasAgrupadas(
                meta.ejeY,
                items => (items.length ? `${MESES_LARGOS[items[0].dataIndex]} ${anio}` : ''),
                false
            )
        });
    }

    function dibujarGraficaAnual(dimKey) {
        const meta = CATALOGO[dimKey];
        const anio = _publicoEstado.anioAnual;
        const tituloEl = document.getElementById('modalTematicoAnualTitulo');
        const analisisEl = document.getElementById('modalTematicoAnalisisAnualCard');

        if (tituloEl) {
            tituloEl.innerHTML = `<i class="fa-solid ${meta.icono} me-2" style="color: ${meta.colorIcono};"></i> ${escapeHtml(meta.titulo)} por Año`;
        }
        if (analisisEl) analisisEl.innerHTML = renderizarLecturaSimple(meta.descAnual);

        if (_chartAnual) { _chartAnual.destroy(); _chartAnual = null; }
        const canvas = document.getElementById('canvasTematicoAnual');
        if (!canvas) return;

        const acum = obtenerAcumuladoAnual(dimKey, anio);

        const datasets = meta.subcategorias.map((sub, idx) => ({
            label: sub.label,
            data: [acum[sub.key] > 0 ? acum[sub.key] : null],
            backgroundColor: sub.color || PALETTE_PASTEL[idx % PALETTE_PASTEL.length],
            borderRadius: 8,
            borderSkipped: false,
            borderWidth: 1,
            borderColor: '#ffffff',
            minBarLength: 12,
            barPercentage: 0.72,
            categoryPercentage: 0.65
        }));

        _chartAnual = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: [String(anio)],
                datasets: datasets
            },
            options: crearOpcionesBarrasAgrupadas(
                meta.ejeY,
                items => (items.length ? `Año ${items[0].label}` : '')
            )
        });
    }

    function renderizarPublico(dimKey, mantenerSeleccion = false) {
        if (!CATALOGO[dimKey]) return;
        if (!_store) cargarLocalStore();

        const anios = obtenerAniosDisponibles(dimKey);
        const aniosOrdenPublico = ordenarAniosParaVistaPublica(anios);
        const anioCurso = String(ANIO_ACTUAL);

        if (_publicoEstado.dimension !== dimKey || !mantenerSeleccion) {
            _publicoEstado.dimension = dimKey;
            _publicoEstado.anioMensual = anioCurso;
            _publicoEstado.anioAnual = anioCurso;
        } else {
            if (!anios.includes(_publicoEstado.anioMensual)) _publicoEstado.anioMensual = anioCurso;
            if (!anios.includes(_publicoEstado.anioAnual)) _publicoEstado.anioAnual = anioCurso;
        }

        const opcionesSoloAnios = aniosOrdenPublico.map(a => `<option value="${escapeHtml(a)}">Año ${escapeHtml(a)}</option>`).join('');
        const selAnioM = document.getElementById('selectPublicoAnioMensual');
        const selAnioA = document.getElementById('selectPublicoFiltroAnual');

        if (selAnioM) {
            selAnioM.innerHTML = opcionesSoloAnios;
            selAnioM.value = _publicoEstado.anioMensual;
            selAnioM.onchange = function () {
                _publicoEstado.anioMensual = this.value;
                dibujarGraficaMensual(dimKey);
            };
        }

        if (selAnioA) {
            selAnioA.innerHTML = opcionesSoloAnios;
            selAnioA.value = _publicoEstado.anioAnual;
            selAnioA.onchange = function () {
                _publicoEstado.anioAnual = this.value;
                dibujarGraficaAnual(dimKey);
            };
        }

        dibujarGraficaMensual(dimKey);
        dibujarGraficaAnual(dimKey);
    }

    // ==================== PANEL DE ADMINISTRACIÓN (MISMO ESTILO QUE VIOLENCIA) ====================

    function obtenerEstadoAdmin(dimKey) {
        const anioCurso = String(ANIO_ACTUAL);
        if (!_adminEstado[dimKey]) {
            _adminEstado[dimKey] = { anio: anioCurso, mes: String(MES_ACTUAL) };
        } else {
            const anioNum = parseInt(_adminEstado[dimKey].anio, 10);
            if (isNaN(anioNum) || anioNum < 2000 || anioNum > 2100) {
                _adminEstado[dimKey].anio = anioCurso;
            }
        }
        return _adminEstado[dimKey];
    }

    function construirHtmlTarjetasAniosAdmin(dimKey) {
        const meta = CATALOGO[dimKey];
        const aniosOrdenados = obtenerAniosDisponibles(dimKey).slice().reverse();
        const aniosVisibles = aniosOrdenados.slice(0, MAX_ANIOS_ADMIN);
        const colCls = 'col-6 col-md-3';

        return aniosVisibles.map(anio => {
            const acum = obtenerAcumuladoAnual(dimKey, anio);
            return `
                <div class="p-2 rounded-2 bg-white border mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small" style="color: #4a154b;">Año ${escapeHtml(anio)}</span>
                        <span class="badge bg-light text-dark border">Total anual: ${sumarObjeto(acum).toLocaleString('es-MX')}</span>
                    </div>
                    <div class="row g-2">
                        ${meta.subcategorias.map(s => `
                            <div class="${colCls}">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.72rem;">${escapeHtml(s.label)}:</label>
                                <input type="text" class="form-control form-control-sm fw-semibold bg-light" value="${Number(acum[s.key]) || 0}" readonly title="Se calcula automáticamente con los meses o acumulado anual de ${escapeHtml(anio)}">
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }).join('');
    }

    function actualizarResumenAniosAdmin(dimKey) {
        const anios = obtenerAniosDisponibles(dimKey);
        const aniosOrdenados = anios.slice().reverse();
        const aniosVisibles = aniosOrdenados.slice(0, MAX_ANIOS_ADMIN);

        const listaEl = document.getElementById('instBloqueAnios_' + dimKey);
        if (listaEl) {
            listaEl.innerHTML = construirHtmlTarjetasAniosAdmin(dimKey);
        }

        ['instBadgeMeses_' + dimKey, 'instBadgeAnios_' + dimKey].forEach(badgeId => {
            const badgeEl = document.getElementById(badgeId);
            if (!badgeEl) return;
            if (aniosOrdenados.length > MAX_ANIOS_ADMIN) {
                badgeEl.textContent = `Últimos ${MAX_ANIOS_ADMIN} de ${aniosOrdenados.length} años (todos en BD)`;
                badgeEl.classList.remove('d-none');
            } else {
                badgeEl.classList.add('d-none');
            }
        });

        const datalistEl = document.getElementById('instListaAnios_' + dimKey);
        if (datalistEl) {
            datalistEl.innerHTML = aniosVisibles.map(a => `<option value="${escapeHtml(a)}"></option>`).join('');
        }

        const inpNuevoAnio = document.getElementById('inst_nuevo_anio_' + dimKey);
        if (inpNuevoAnio && anios.length > 0) {
            const prox = Number(anios[anios.length - 1]) + 1;
            inpNuevoAnio.placeholder = `Ej. ${prox}`;
        }
    }

    function sincronizarInputsMesEnDom(dimKey) {
        const meta = CATALOGO[dimKey];
        const est = obtenerEstadoAdmin(dimKey);
        const valsMes = obtenerValoresMes(dimKey, est.anio, Number(est.mes));

        meta.subcategorias.forEach(s => {
            const inp = document.getElementById(`inst_${dimKey}_${s.key}`);
            const v = Number(valsMes[s.key]) || 0;
            if (inp) inp.value = v > 0 ? String(v) : '';
        });
    }

    function renderizarAdmin(dimKey) {
        if (!CATALOGO[dimKey]) return;
        if (!_store) cargarLocalStore();

        const cont = document.getElementById('adminInstContainer_' + dimKey);
        if (!cont) return;

        const meta = CATALOGO[dimKey];
        const est = obtenerEstadoAdmin(dimKey);
        const anios = obtenerAniosDisponibles(dimKey);
        const aniosOrdenados = anios.slice().reverse();
        const aniosVisibles = aniosOrdenados.slice(0, MAX_ANIOS_ADMIN);
        const proximoAnio = anios.length > 0 ? Number(anios[anios.length - 1]) + 1 : ANIO_ACTUAL + 1;
        const valsMes = obtenerValoresMes(dimKey, est.anio, Number(est.mes));

        const colCls = 'col-6 col-md-3';

        cont.innerHTML = `
            <div class="p-4 bg-white rounded-3 shadow-sm border mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0" style="color: #4a154b;">
                        <i class="fa-solid ${meta.icono} me-2" style="color: ${meta.colorIcono};"></i> ${escapeHtml(meta.titulo)}
                    </h5>
                </div>

                <!-- BLOQUE 1: GRÁFICA 1 POR MES (MÁX. 3 AÑOS EN PANEL, EL 4.º OCUPA EL 1.º; TODOS EN BD Y VISTAS) -->
                <div class="p-3 rounded-3 mb-4 bg-light border">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <span class="badge me-2" style="background-color: #c2185b;">1</span> Gráfica 1: Registro por Mes
                        </h6>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span id="instBadgeMeses_${dimKey}" class="badge bg-white text-muted border px-2 py-1 small ${aniosOrdenados.length > MAX_ANIOS_ADMIN ? '' : 'd-none'}" title="En el panel se muestran los 3 años más recientes; todos los años se conservan en la base de datos y en las gráficas públicas">
                                Últimos ${MAX_ANIOS_ADMIN} de ${aniosOrdenados.length} años (todos en BD)
                            </span>
                        </div>
                    </div>

                    <div class="p-3 rounded-2 bg-white border">
                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-6 col-md-4">
                                <label class="form-label small fw-bold text-muted mb-1" for="instSelAnio_${dimKey}">Año:</label>
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="4" data-solo-enteros="true" list="instListaAnios_${dimKey}" id="instSelAnio_${dimKey}" class="form-control form-control-sm fw-bold" value="${escapeHtml(est.anio)}" placeholder="Ej. ${proximoAnio}" onchange="GESMujerInstitucional.cambiarAnioInputAdmin('${dimKey}', this)" onkeydown="if(event.key==='Enter'){event.preventDefault(); this.blur();}">
                                <datalist id="instListaAnios_${dimKey}">
                                    ${aniosVisibles.map(a => `<option value="${escapeHtml(a)}"></option>`).join('')}
                                </datalist>
                            </div>
                            <div class="col-6 col-md-5">
                                <label class="form-label small fw-bold text-muted mb-1" for="instSelMes_${dimKey}">Mes:</label>
                                <select id="instSelMes_${dimKey}" class="form-select form-select-sm fw-semibold" onchange="GESMujerInstitucional.cambiarPeriodoAdmin('${dimKey}', null, this.value)">
                                    ${MESES_LARGOS.map((nom, idx) => `<option value="${idx + 1}" ${String(idx + 1) === est.mes ? 'selected' : ''}>${nom}</option>`).join('')}
                                </select>
                            </div>
                        </div>

                        <div class="row g-2">
                            ${meta.subcategorias.map(s => {
                                const v = Number(valsMes[s.key]) || 0;
                                return `
                                    <div class="${colCls}">
                                        <label class="form-label small text-muted mb-1" for="inst_${dimKey}_${s.key}">${escapeHtml(s.label)}:</label>
                                        <input type="text" inputmode="numeric" pattern="[0-9]*" data-solo-enteros="true" id="inst_${dimKey}_${s.key}" class="form-control form-control-sm fw-semibold" value="${v > 0 ? v : ''}" placeholder="Ej. 10">
                                    </div>
                                `;
                            }).join('')}
                        </div>
                    </div>
                </div>

                <!-- BLOQUE 2: GRÁFICA 2 POR AÑO (MÁX. 3 AÑOS VISIBLES, EL MÁS RECIENTE PRIMERO; TODOS EN BD) -->
                <div class="p-3 rounded-3 mb-4 bg-light border">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <span class="badge me-2" style="background-color: #7b1fa2;">2</span> Gráfica 2: Comparativa por Año
                        </h6>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span id="instBadgeAnios_${dimKey}" class="badge bg-white text-muted border px-2 py-1 small ${aniosOrdenados.length > MAX_ANIOS_ADMIN ? '' : 'd-none'}" title="Todos los años permanecen guardados en la base de datos y disponibles en el selector de año de las gráficas">
                                Últimos ${MAX_ANIOS_ADMIN} de ${aniosOrdenados.length} años (todos en BD)
                            </span>
                        </div>
                    </div>

                    <div id="instBloqueAnios_${dimKey}">
                        ${construirHtmlTarjetasAniosAdmin(dimKey)}
                    </div>

                    <!-- REGISTRAR PRÓXIMO AÑO -->
                    <div class="p-3 rounded-2 border mt-2 bg-white">
                        <div class="fw-bold small mb-2" style="color: #00897b;">
                            <i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año:
                        </div>
                        <div class="row g-2 align-items-end">
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;" for="inst_nuevo_anio_${dimKey}">Año:</label>
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="4" data-solo-enteros="true" id="inst_nuevo_anio_${dimKey}" class="form-control form-control-sm" placeholder="Ej. ${proximoAnio}">
                            </div>
                            ${meta.subcategorias.map(s => `
                                <div class="col-6 col-md-2">
                                    <label class="form-label mb-1 text-muted text-truncate d-block" style="font-size: 0.72rem;" for="inst_nuevo_${dimKey}_${s.key}" title="${escapeHtml(s.label)}">${escapeHtml(s.label)}:</label>
                                    <input type="text" inputmode="numeric" pattern="[0-9]*" data-solo-enteros="true" id="inst_nuevo_${dimKey}_${s.key}" class="form-control form-control-sm" placeholder="Ej. 10">
                                </div>
                            `).join('')}
                            <div class="col-12 col-md-2">
                                <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold" onclick="GESMujerInstitucional.agregarAnioCompletoAdmin('${dimKey}')" title="Agregar Año">
                                    + Agregar Año
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="button" id="btnGuardarInst_${dimKey}" class="btn text-white fw-bold px-4 py-2" style="background: linear-gradient(135deg, #00897b, #00695c); border-radius: 8px;" onclick="GESMujerInstitucional.guardarTodoAdmin('${dimKey}')">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                    </button>
                </div>
            </div>
        `;
    }

    function cambiarAnioInputAdmin(dimKey, inputEl) {
        const est = obtenerEstadoAdmin(dimKey);
        const limpio = String(inputEl?.value || '').replace(/\D+/g, '').slice(0, 4);
        const anioNum = parseInt(limpio, 10);
        if (isNaN(anioNum) || anioNum < 2000 || anioNum > 2100) {
            window.AdminDatosUI?.mostrarToast?.('Ingresa un año válido (entre 2000 y 2100).');
            if (inputEl) inputEl.value = est.anio;
            return;
        }
        est.anio = String(anioNum);
        if (inputEl) inputEl.value = est.anio;
        sincronizarInputsMesEnDom(dimKey);
    }

    function cambiarPeriodoAdmin(dimKey, nuevoAnio, nuevoMes) {
        const est = obtenerEstadoAdmin(dimKey);
        if (nuevoAnio !== null && nuevoAnio !== undefined) {
            const anioNum = parseInt(String(nuevoAnio).replace(/\D+/g, ''), 10);
            if (!isNaN(anioNum) && anioNum >= 2000 && anioNum <= 2100) {
                est.anio = String(anioNum);
            }
        }
        if (nuevoMes !== null && nuevoMes !== undefined) {
            est.mes = String(nuevoMes);
        }
        sincronizarInputsMesEnDom(dimKey);
    }

    async function enviarAccionServidor(bodyPayload, reemplazarVacios = false) {
        try {
            const csrf = window.AdminDatosUI?._csrfToken || window.__ADMIN_SESION_INICIAL?.csrf_token || '';
            const res = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                credentials: 'same-origin',
                body: JSON.stringify(Object.assign({}, bodyPayload, { csrf_token: csrf }))
            });
            const json = await res.json().catch(() => null);
            if (json && json.csrf_token && window.AdminDatosUI) window.AdminDatosUI._csrfToken = json.csrf_token;
            if (res.ok && json && json.status === 'success') {
                if (json.dimensiones) fusionarDesdeServidor(json.dimensiones, reemplazarVacios);
                return true;
            }
        } catch (e) {}
        return false;
    }

    async function enviarMesAServidor(dimKey, anioNum, mesNum, valores) {
        return enviarAccionServidor({
            action: 'save_month',
            dimension: dimKey,
            anio: anioNum,
            mes: mesNum,
            valores: valores
        }, false);
    }

    async function guardarMesAdmin(dimKey) {
        const meta = CATALOGO[dimKey];
        const est = obtenerEstadoAdmin(dimKey);

        const inpAnio = document.getElementById('instSelAnio_' + dimKey);
        if (inpAnio) {
            const limpioAnio = inpAnio.value.replace(/\D+/g, '').slice(0, 4);
            const anioEscrito = parseInt(limpioAnio, 10);
            if (isNaN(anioEscrito) || anioEscrito < 2000 || anioEscrito > 2100) {
                window.AdminDatosUI?.mostrarToast?.('Ingresa un año válido (entre 2000 y 2100).');
                inpAnio.value = est.anio;
                inpAnio.focus();
                return false;
            }
            est.anio = String(anioEscrito);
            inpAnio.value = est.anio;
        }

        const valores = {};
        for (const s of meta.subcategorias) {
            const inp = document.getElementById(`inst_${dimKey}_${s.key}`);
            const raw = inp ? inp.value.trim() : '';
            if (raw !== '' && !/^\d+$/.test(raw)) {
                window.AdminDatosUI?.mostrarToast?.(`Ingresa solo números enteros para ${s.label}.`);
                inp?.focus();
                return false;
            }
            const val = raw === '' ? 0 : Number(raw);
            if (!inp || !Number.isSafeInteger(val) || val < 0) {
                window.AdminDatosUI?.mostrarToast?.(`Ingresa un número entero válido para ${s.label}.`);
                inp?.focus();
                return false;
            }
            valores[s.key] = val;
        }

        guardarSnapshotDimension(dimKey);
        if (!_store[dimKey].registros[est.anio]) _store[dimKey].registros[est.anio] = {};
        _store[dimKey].registros[est.anio][est.mes] = valores;
        guardarLocalStore();

        actualizarResumenAniosAdmin(dimKey);
        await enviarMesAServidor(dimKey, Number(est.anio), Number(est.mes), valores);
        actualizarResumenAniosAdmin(dimKey);

        if (_publicoEstado.dimension === dimKey && document.getElementById('modalTematico')?.classList.contains('show')) {
            renderizarPublico(dimKey, true);
        }
        window.AdminDatosUI?.mostrarToast?.('Guardado con éxito.');
        return true;
    }

    async function guardarTodoAdmin(dimKey) {
        const btn = document.getElementById('btnGuardarInst_' + dimKey);
        if (btn) btn.disabled = true;
        try {
            const okMes = await guardarMesAdmin(dimKey);
            if (!okMes) return;

            const inpNuevoAnio = document.getElementById('inst_nuevo_anio_' + dimKey);
            if (inpNuevoAnio && inpNuevoAnio.value.trim() !== '') {
                await agregarAnioCompletoAdmin(dimKey);
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function agregarAnioCompletoAdmin(dimKey) {
        const meta = CATALOGO[dimKey];
        const inpAnio = document.getElementById('inst_nuevo_anio_' + dimKey);
        const limpioAnio = (inpAnio?.value || '').replace(/\D+/g, '').slice(0, 4);
        const anioNum = parseInt(limpioAnio, 10);
        if (isNaN(anioNum) || anioNum < 2000 || anioNum > 2100) {
            window.AdminDatosUI?.mostrarToast?.('Ingresa un año válido (por ejemplo 2027).');
            inpAnio?.focus();
            return;
        }

        const valores = {};
        for (const s of meta.subcategorias) {
            const inp = document.getElementById(`inst_nuevo_${dimKey}_${s.key}`);
            const raw = (inp?.value || '').trim();
            if (raw !== '' && !/^\d+$/.test(raw)) {
                window.AdminDatosUI?.mostrarToast?.(`Ingresa solo números enteros para ${s.label}.`);
                inp?.focus();
                return;
            }
            const val = raw === '' ? 0 : Number(raw);
            if (!Number.isSafeInteger(val) || val < 0) {
                window.AdminDatosUI?.mostrarToast?.(`Valor inválido para ${s.label}.`);
                inp?.focus();
                return;
            }
            valores[s.key] = val;
        }

        guardarSnapshotDimension(dimKey);
        const anioStr = String(anioNum);
        if (!_store[dimKey].registros[anioStr]) _store[dimKey].registros[anioStr] = {};
        _store[dimKey].registros[anioStr]['0'] = valores;
        guardarLocalStore();

        await enviarMesAServidor(dimKey, anioNum, 0, valores);

        const est = obtenerEstadoAdmin(dimKey);
        est.anio = anioStr;
        renderizarAdmin(dimKey);
        if (_publicoEstado.dimension === dimKey && document.getElementById('modalTematico')?.classList.contains('show')) {
            renderizarPublico(dimKey, true);
        }
        window.AdminDatosUI?.mostrarToast?.(`Año ${anioStr} registrado correctamente.`);
    }

    async function restablecerDimensionAdmin(dimKey) {
        if (!CATALOGO[dimKey]) return false;
        if (!_store) cargarLocalStore();

        guardarSnapshotDimension(dimKey);
        _store[dimKey].registros = crearBaselineDimension(dimKey);
        guardarLocalStore();

        await enviarAccionServidor({
            action: 'reset_dimension',
            dimension: dimKey
        }, true);

        _adminEstado[dimKey] = {
            anio: String(ANIO_ACTUAL),
            mes: String(MES_ACTUAL)
        };
        renderizarAdmin(dimKey);
        if (_publicoEstado.dimension === dimKey && document.getElementById('modalTematico')?.classList.contains('show')) {
            renderizarPublico(dimKey, false);
        }
        return true;
    }

    async function deshacerDimensionAdmin(dimKey) {
        if (!CATALOGO[dimKey]) return false;
        if (!_store) cargarLocalStore();

        try {
            const raw = localStorage.getItem(STORAGE_PREV_KEY);
            const prevMap = raw ? JSON.parse(raw) : {};
            if (!prevMap[dimKey] || typeof prevMap[dimKey] !== 'object') {
                return false;
            }
            const actual = JSON.parse(JSON.stringify(_store[dimKey].registros || {}));
            const restaurado = prevMap[dimKey];
            prevMap[dimKey] = actual;
            localStorage.setItem(STORAGE_PREV_KEY, JSON.stringify(prevMap));

            _store[dimKey].registros = restaurado;
            guardarLocalStore();

            await enviarAccionServidor({
                action: 'restore_dimension',
                dimension: dimKey,
                registros: restaurado
            }, true);

            _adminEstado[dimKey] = {
                anio: String(ANIO_ACTUAL),
                mes: _adminEstado[dimKey]?.mes || String(MES_ACTUAL)
            };
            renderizarAdmin(dimKey);
            if (_publicoEstado.dimension === dimKey && document.getElementById('modalTematico')?.classList.contains('show')) {
                renderizarPublico(dimKey, true);
            }
            return true;
        } catch (e) {
            return false;
        }
    }

    function obtenerDatosExportacion(dimKey) {
        if (!CATALOGO[dimKey]) return null;
        if (!_store) cargarLocalStore();
        const meta = CATALOGO[dimKey];
        const est = obtenerEstadoAdmin(dimKey);
        const anios = obtenerAniosDisponibles(dimKey);

        const mesNumActual = Number(est.mes) || MES_ACTUAL;
        const mesNombreActual = MESES_LARGOS[mesNumActual - 1] || String(mesNumActual);
        const valsActual = obtenerValoresMes(dimKey, est.anio, mesNumActual);
        const totalActual = sumarObjeto(valsActual);

        const filasHistorialMensual = [];
        anios.forEach(anio => {
            let primerMes = 0;
            let ultimoMes = 0;
            for (let m = 1; m <= 12; m++) {
                const tot = sumarObjeto(obtenerValoresMes(dimKey, anio, m));
                if (tot > 0) {
                    if (primerMes === 0) primerMes = m;
                    ultimoMes = m;
                }
            }
            if (primerMes > 0) {
                for (let m = primerMes; m <= ultimoMes; m++) {
                    const vals = obtenerValoresMes(dimKey, anio, m);
                    const tot = sumarObjeto(vals);
                    filasHistorialMensual.push([
                        MESES_LARGOS[m - 1],
                        Number(anio),
                        ...meta.subcategorias.map(s => Number(vals[s.key]) || 0),
                        tot
                    ]);
                }
            }
        });
        if (filasHistorialMensual.length === 0) {
            filasHistorialMensual.push([
                mesNombreActual,
                Number(est.anio),
                ...meta.subcategorias.map(s => Number(valsActual[s.key]) || 0),
                totalActual
            ]);
        }

        const filasAnuales = anios.map(anio => {
            const acum = obtenerAcumuladoAnual(dimKey, anio);
            return [
                Number(anio),
                ...meta.subcategorias.map(s => Number(acum[s.key]) || 0),
                sumarObjeto(acum)
            ];
        });

        return {
            titulo: meta.titulo,
            columnasMensual: ['Mes', 'Año', ...meta.subcategorias.map(s => s.label), 'Total del mes'],
            columnasAnual: ['Año', ...meta.subcategorias.map(s => s.label), 'Total anual'],
            filasHistorialMensual: filasHistorialMensual,
            filasAnuales: filasAnuales
        };
    }

    function esDimensionInstitucional(clave) {
        return Boolean(CATALOGO[clave]);
    }

    cargarLocalStore();
    sincronizarDesdeServidor(false);

    window.GESMujerInstitucional = {
        CATALOGO: CATALOGO,
        esDimensionInstitucional: esDimensionInstitucional,
        sincronizarDesdeServidor: sincronizarDesdeServidor,
        renderizarPublico: renderizarPublico,
        renderizarAdmin: renderizarAdmin,
        cambiarAnioInputAdmin: cambiarAnioInputAdmin,
        cambiarPeriodoAdmin: cambiarPeriodoAdmin,
        guardarMesAdmin: guardarMesAdmin,
        guardarTodoAdmin: guardarTodoAdmin,
        agregarAnioCompletoAdmin: agregarAnioCompletoAdmin,
        restablecerDimensionAdmin: restablecerDimensionAdmin,
        deshacerDimensionAdmin: deshacerDimensionAdmin,
        obtenerDatosExportacion: obtenerDatosExportacion
    };
})(window, document);
