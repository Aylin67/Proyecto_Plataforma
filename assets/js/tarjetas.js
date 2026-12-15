(function(window) {
    'use strict';

    function leerDatoServidor(clave) {
        return window.__GESMUJER_DB ? window.__GESMUJER_DB.get(clave) : null;
    }

    if (typeof Chart !== 'undefined') {
        const ajustarBarrasMinimas = (chart, args) => {
            const meta = args && args.meta;
            if (!meta || meta.type !== 'bar') return;
            const dataset = chart.data.datasets[args.index];
            const data = dataset && dataset.data ? dataset.data : [];
            const minPx = 9;
            meta.data.forEach((bar, i) => {
                if (!bar || typeof bar.base !== 'number' || typeof bar.y !== 'number') return;
                const val = Number(data[i]);
                if (!Number.isFinite(val) || val <= 0) {
                    bar.y = bar.base;
                    bar.height = 0;
                } else if ((bar.base - bar.y) < minPx) {
                    bar.y = bar.base - minPx;
                    bar.height = minPx;
                }
            });
        };

        try {
            if (typeof ChartDataLabels !== 'undefined') {
                Chart.register(ChartDataLabels);
                if (Chart.defaults && Chart.defaults.plugins) {
                    Chart.defaults.plugins.datalabels = {
                        display: true,
                        anchor: 'end',
                        align: 'top',
                        offset: 4,
                        color: '#263238',
                        font: { weight: 'bold', size: 10.5 },
                        clip: false
                    };
                }
            }
            Chart.register({
                id: 'minVisibleBar',
                afterDatasetUpdate: ajustarBarrasMinimas,
                beforeDatasetDraw: ajustarBarrasMinimas
            });
            Chart.register({
                id: 'evitarSolapamientoLeyendaValores',
                beforeInit: function(chart) {
                    const legendOpts = chart.options && chart.options.plugins && chart.options.plugins.legend;
                    const posicion = (legendOpts && legendOpts.position) || 'top';
                    const mostrarLeyenda = !legendOpts || legendOpts.display !== false;
                    if (mostrarLeyenda && posicion === 'top' && chart.legend && typeof chart.legend.fit === 'function') {
                        const origFit = chart.legend.fit;
                        chart.legend.fit = function() {
                            origFit.call(this);
                            this.height += 24;
                        };
                    }
                },
                beforeUpdate: function(chart) {
                    const tipo = chart.config && chart.config.type;
                    if (tipo !== 'bar' && tipo !== 'line') return;
                    const scales = chart.options && chart.options.scales;
                    if (!scales) return;
                    const esHorizontal = chart.options.indexAxis === 'y';
                    const ejeValores = esHorizontal ? scales.x : scales.y;
                    if (ejeValores && ejeValores.grace === undefined && ejeValores.max === undefined) {
                        ejeValores.grace = esHorizontal ? '14%' : '18%';
                    }
                    if (!esHorizontal) {
                        if (!chart.options.layout) chart.options.layout = {};
                        if (!chart.options.layout.padding || typeof chart.options.layout.padding !== 'object') {
                            const pad = Number(chart.options.layout.padding) || 0;
                            chart.options.layout.padding = { top: pad, right: pad, bottom: pad, left: pad };
                        }
                        if ((chart.options.layout.padding.top || 0) < 26) {
                            chart.options.layout.padding.top = 26;
                        }
                    }
                }
            });

            const dividirEtiquetaMovil = (etiqueta, maxLinea) => {
                if (Array.isArray(etiqueta)) return etiqueta;
                const texto = String(etiqueta == null ? '' : etiqueta).trim();
                if (!texto || texto.length <= maxLinea) return texto;
                const palabras = texto.split(/\s+/);
                if (palabras.length <= 1) return texto;
                const lineas = [];
                let actual = '';
                palabras.forEach((p) => {
                    if (!actual) {
                        actual = p;
                    } else if ((actual.length + 1 + p.length) <= maxLinea) {
                        actual += ' ' + p;
                    } else {
                        lineas.push(actual);
                        actual = p;
                    }
                });
                if (actual) lineas.push(actual);
                return lineas.length > 1 ? lineas : texto;
            };

            const ajustarContenedorResponsivo = (chart, reiniciarScroll) => {
                const tipo = chart.config && chart.config.type;
                if (tipo !== 'bar' && tipo !== 'line') return;
                if (chart.options && chart.options.indexAxis === 'y') return;
                const canvas = chart.canvas;
                if (!canvas || !canvas.parentElement) return;

                let innerWrap = canvas.parentElement;
                let scrollContainer = innerWrap;

                if (innerWrap.classList.contains('grafica-barras-contenedor')) {
                    const divWrap = document.createElement('div');
                    divWrap.className = 'grafica-canvas-inner';
                    innerWrap.insertBefore(divWrap, canvas);
                    divWrap.appendChild(canvas);
                    scrollContainer = innerWrap;
                    innerWrap = divWrap;
                } else if (innerWrap.parentElement && innerWrap.parentElement.classList.contains('grafica-barras-contenedor')) {
                    scrollContainer = innerWrap.parentElement;
                } else {
                    return;
                }

                if (reiniciarScroll) {
                    scrollContainer.scrollLeft = 0;
                }

                if (innerWrap.id === 'wrapCanvasTematicoPrincipal') return;

                const esMovil = window.innerWidth < 768;
                const labels = Array.isArray(chart.data && chart.data.labels) ? chart.data.labels : [];
                const numCats = Math.max(1, labels.length);
                const datasets = Array.isArray(chart.data && chart.data.datasets) ? chart.data.datasets : [];
                const numSeries = Math.max(1, datasets.filter(ds => !ds.hidden).length);

                let maxCharsLinea = 8;
                labels.forEach((lbl) => {
                    const partes = esMovil ? dividirEtiquetaMovil(lbl, 13) : lbl;
                    const arr = Array.isArray(partes) ? partes : [String(partes || '')];
                    arr.forEach((s) => {
                        const len = String(s || '').trim().length;
                        if (len > maxCharsLinea) maxCharsLinea = len;
                    });
                });
                maxCharsLinea = Math.min(maxCharsLinea, 18);

                const anchoPorCat = numSeries === 1
                    ? Math.max(54, Math.round(maxCharsLinea * 6.2 + 12))
                    : Math.max(numSeries * 30 + 18, Math.round(maxCharsLinea * 6.2 + 14));
                const anchoRequerido = Math.round(numCats * anchoPorCat + 64);
                const anchoVisible = scrollContainer.clientWidth || Math.max(280, window.innerWidth - 48);

                const nuevoMinWidth = (anchoRequerido > anchoVisible + 4) ? (anchoRequerido + 'px') : '';
                if (innerWrap.style.minWidth !== nuevoMinWidth) {
                    innerWrap.style.minWidth = nuevoMinWidth;
                }
            };

            Chart.register({
                id: 'adaptacionResponsivaMovil',
                beforeInit: function(chart) {
                    ajustarContenedorResponsivo(chart, true);
                },
                beforeUpdate: function(chart) {
                    const tipo = chart.config && chart.config.type;
                    if (tipo !== 'bar' && tipo !== 'line') return;
                    if (chart.options && chart.options.indexAxis === 'y') return;

                    ajustarContenedorResponsivo(chart, false);

                    const esMovil = window.innerWidth < 768;
                    const scales = chart.options && chart.options.scales;
                    if (scales && scales.x) {
                        if (!scales.x.ticks) scales.x.ticks = {};
                        if (!chart._origXTickGuardado) {
                            chart._origXTickGuardado = true;
                            chart._origXTickCb = typeof scales.x.ticks.callback === 'function' ? scales.x.ticks.callback : null;
                            chart._origXFontSize = scales.x.ticks.font && scales.x.ticks.font.size ? scales.x.ticks.font.size : null;
                        }
                        const origCb = chart._origXTickCb;
                        scales.x.ticks.callback = function(value, index, ticks) {
                            const raw = origCb ? origCb.call(this, value, index, ticks) : this.getLabelForValue(value);
                            return window.innerWidth < 768 ? dividirEtiquetaMovil(raw, 13) : raw;
                        };
                        if (scales.x.ticks.font && typeof scales.x.ticks.font === 'object') {
                            if (esMovil) {
                                scales.x.ticks.font.size = Math.min(chart._origXFontSize || 10, 9.5);
                            } else if (chart._origXFontSize) {
                                scales.x.ticks.font.size = chart._origXFontSize;
                            }
                        }
                    }

                    if (scales && scales.y && scales.y.ticks && scales.y.ticks.font && typeof scales.y.ticks.font === 'object') {
                        if (!chart._origYFontGuardado) {
                            chart._origYFontGuardado = true;
                            chart._origYFontSize = scales.y.ticks.font.size || null;
                        }
                        if (esMovil) {
                            scales.y.ticks.font.size = Math.min(chart._origYFontSize || 10, 9.5);
                        } else if (chart._origYFontSize) {
                            scales.y.ticks.font.size = chart._origYFontSize;
                        }
                    }

                    const plugins = chart.options && chart.options.plugins;
                    if (plugins && plugins.datalabels && plugins.datalabels.font && typeof plugins.datalabels.font === 'object') {
                        if (!chart._origDlFontGuardado) {
                            chart._origDlFontGuardado = true;
                            chart._origDlFontSize = plugins.datalabels.font.size || null;
                        }
                        if (esMovil) {
                            plugins.datalabels.font.size = Math.min(chart._origDlFontSize || 10, 9);
                        } else if (chart._origDlFontSize) {
                            plugins.datalabels.font.size = chart._origDlFontSize;
                        }
                    }

                    if (plugins && plugins.legend && plugins.legend.labels && typeof plugins.legend.labels === 'object') {
                        if (!chart._origLegGuardado) {
                            chart._origLegGuardado = true;
                            chart._origLegFontSize = plugins.legend.labels.font && plugins.legend.labels.font.size ? plugins.legend.labels.font.size : null;
                            chart._origLegPadding = plugins.legend.labels.padding || null;
                        }
                        if (plugins.legend.labels.font && typeof plugins.legend.labels.font === 'object') {
                            if (esMovil) {
                                plugins.legend.labels.font.size = Math.min(chart._origLegFontSize || 11, 10);
                            } else if (chart._origLegFontSize) {
                                plugins.legend.labels.font.size = chart._origLegFontSize;
                            }
                        }
                        if (esMovil) {
                            plugins.legend.labels.padding = Math.min(chart._origLegPadding || 12, 10);
                        } else if (chart._origLegPadding) {
                            plugins.legend.labels.padding = chart._origLegPadding;
                        }
                    }
                }
            });
        } catch(e) {}
    }

    const datosTematicos = {
        //  USUARIAS ATENDIDAS
        atendidas: {
            titulo: "USUARIAS ATENDIDAS",
            subtitulo: "Atención integral a mujeres, adolescentes y niñas",
            icono: "fa-people-group",
            iconoColor: "#00838f",
            fuenteCorta: "CISGES ",
            kpiTotal: { label: "Total de usuarias registradas", valor: "35" },
            graficaPrincipal: {
                titulo: "Atendidas ",
                labels: ["Mujeres adultas", "Adolescentes", "Madres tutoras", "Niñas y niños"],
                data: [4, 2, 2, 27],
                colores: ["#60ced8", "#e67eb7", "#5aa348", "#ecb0a0"],
                tipo: "bar"
            },
            analisis: "Cada cifra en esta gráfica representa a una mujer, una adolescente o una niña que encontró en GESMujer un espacio seguro para ser escuchada. Atendemos a mujeres adultas, jóvenes, madres tutoras y también a las niñas y niños que forman parte de sus vidas. Detrás de cada número hay una historia de acompañamiento, contención y esperanza. Cada atención brindada es una puerta que se abre para quienes necesitan orientación, apoyo emocional y un lugar donde su voz sea valorada. Porque escuchar también es una forma de transformar realidades, seguimos construyendo juntas un espacio de confianza y respeto."
        },
        // ATENCIÓN PSICOLÓGICA
        psicologia: {
            titulo: "ATENCIÓN Y ASESORÍA PSICOLÓGICA",
            subtitulo: "Citas, sesiones de contención y seguimiento terapéutico",
            icono: "fa-hand-holding-heart",
            iconoColor: "#7b1fa2",
            fuenteCorta: "CISGES ",
            kpiTotal: { label: "Sesiones psicológicas", valor: "0" },
            graficaPrincipal: {
                titulo: "Tipo de atención psicológica",
                labels: ["Asesoría inicial", "Terapia continua", "Contención en crisis", "Canalización clínica"],
                data: [0, 0, 0, 0],
                colores: ["#60ced8", "#e67eb7", "#5aa348", "#ecb0a0"],
                tipo: "bar"
            },
            analisis: "A través del acompañamiento psicológico sostenemos a niñas, adolescentes y mujeres en su proceso de sanación emocional. Ofrecemos asesoría inicial, terapia continua, contención en crisis y canalización a servicios especializados. Cada sesión es un acto de resistencia: un espacio donde el dolor se nombra, se comprende y se transforma. Acompañamos con escucha activa y perspectiva de género, reconociendo que cada historia merece ser atendida con respeto, sin juicios y con profunda empatía. Porque sanar también es un derecho, trabajamos para que ninguna mujer, adolescente o niña enfrente su proceso en soledad.",
        },
        // JUICIOS Y ASESORÍA LEGAL
        juicios: {
            titulo: "JUICIOS Y ASESORÍA LEGAL",
            subtitulo: "Acompañamiento jurídico, litigio familiar y órdenes de protección",
            icono: "fa-scale-balanced",
            iconoColor: "#283593",
            fuenteCorta: "CISGES ",
            kpiTotal: { label: "Servicios jurídicos", valor: "0" },
            graficaPrincipal: {
                titulo: "Materia del litigio y asesorías",
                labels: ["Asesoría legal", "Pensión alimenticia", "Guarda y custodia", "Divorcio incausado", "Órdenes de protección"],
                data: [0, 0, 0, 0, 0],
                colores: ["#3b82f6", "#60ced8", "#e67eb7", "#5aa348", "#ecb0a0"],
                tipo: "bar"
            },
analisis:"El acceso a la justicia no debería ser un privilegio. En GESMujer acompañamos jurídicamente a mujeres que enfrentan litigios familiares, demandas de pensión alimenticia, guarda y custodia, divorcios y solicitudes de órdenes de protección. Cada expediente abierto es una puerta que se abre frente a la impunidad, un paso firme hacia la restitución de derechos y una vida digna para las mujeres y sus hijas e hijos. Brindamos orientación clara y acompañamiento cercano en cada etapa del proceso, para que ninguna mujer enfrente sola los laberintos del sistema de justicia. Porque la ley también debe ser un espacio seguro, seguimos caminando junto a ellas hasta que sus derechos sean reconocidos y garantizados. "        
},    
 // FEMINICIDIOS
        feminicidios: {
            titulo: "REGISTRO HEMEROGRÁFICO DE FEMINICIDIOS",
            subtitulo: "Monitoreo de muertes violentas, armas y alertas de género ",
            icono: "fa-ribbon",
            iconoColor: "#c62828",
            fuenteCorta: "CISGES",
            kpiTotal: { label: "Casos registrados", valor: "157" },
            graficaPrincipal: {
                titulo: "Distribución por regiones de Oaxaca",
                labels: ["Valles Centrales", "Istmo", "Tuxtepec", "Costa", "Mixteca", "Sierra Sur", "Sierra Norte", "Cañada"],
                data: [28, 43, 4, 38, 13, 16, 6, 6],
                colores: ["#60ced8", "#e67eb7", "#5aa348", "#e39d8a", "#c592e6", "#ea8d8d", "#f7ee73", "#e089b7"],
                tipo: "bar"
            },
            analisis:"Documentamos hemerográficamente los feminicidios ocurridos en las 8 regiones de Oaxaca para visibilizar una realidad que no debe ser olvidada. Detrás de cada caso hay una mujer, un nombre, una familia y una historia de violencia estructural. Nombrar lo que ocurre es el primer paso para exigir justicia, prevención y políticas públicas que protejan a las mujeres. Este registro sistemático nos permite dar seguimiento a los hechos, identificar patrones y mantener viva la memoria de quienes ya no están. Porque el silencio no puede ser cómplice, seguimos documentando para que ninguna muerte quede en la impunidad y para que la exigencia de justicia se sostenga con evidencia y memoria."
        },
        // TALLERES
        talleres: {
            titulo: "TALLERES Y CAPACITACIÓN COMUNITARIA",
            subtitulo: "Procesos formativos comunitarios, diplomados y asistencia",
            icono: "fa-chalkboard-user",
            iconoColor: "#e65100",
            fuenteCorta: "CISGES",
            kpiTotal: { label: "Procesos formativos", valor: "0" },
            graficaPrincipal: {
                titulo: "Modalidades de formación impartidas",
                labels: ["Talleres comunitarios", "Diplomados", "Seminarios", "Módulos"],
                data: [0, 0, 0, 0],
                colores: ["#60ced8", "#e67eb7", "#5aa348", "#e39d8a"],
                tipo: "bar"
            },
            analisis:"La formación es una herramienta de liberación. A través de talleres comunitarios, diplomados, seminarios y módulos llegamos a las comunidades más alejadas de Oaxaca para compartir conocimientos sobre derechos humanos, prevención de violencias, salud y autonomía. Cada proceso formativo siembra conciencia, fortalece liderazgos y teje redes de mujeres que se sostienen entre sí. Porque el conocimiento también transforma, llevamos la formación a donde más se necesita, con metodologías cercanas y pertinentes a cada contexto. Así, cada taller se convierte en un espacio donde se comparte lo aprendido, se multiplican los saberes y las mujeres asumen un papel activo en la defensa de sus derechos y en la construcción de comunidades más justas e igualitarias."
        },
        // PROYECTOS
        proyectos: {
            titulo: "PROYECTOS ",
            subtitulo: "Gestión de proyectos, financiamiento y beneficiarias",
            icono: "fa-diagram-project",
            iconoColor: "#00695c",
            fuenteCorta: "CISGES",
            kpiTotal: { label: "Proyectos institucionales", valor: "0" },
            graficaPrincipal: {
                titulo: "Estado de la cartera de proyectos",
                labels: ["Activos", "Concluidos", "En gestión"],
                data: [0, 0, 0],
                colores: ["#60ced8", "#e67eb7", "#5aa348"],
                tipo: "bar"
            },
            analisis:"Gestionamos proyectos que transforman realidades. Con el respaldo de fondos públicos y donaciones privadas, ejecutamos iniciativas de atención directa, formación comunitaria, investigación e incidencia pública. Cada peso invertido se traduce en más mujeres acompañadas, más comunidades informadas y más pasos hacia una Oaxaca con igualdad sustantiva. Trabajamos con transparencia y compromiso, asegurando que cada recurso se convierta en acciones concretas que lleguen a quienes más lo necesitan. Porque la transformación social también se construye con gestión responsable, seguimos articulando esfuerzos entre instituciones, donantes y comunidades para multiplicar el impacto y sostener procesos que generen cambios duraderos en la vida de las mujeres y sus familias."
        },
        // SALUD 
        salud: {
            titulo: "SALUD Y MORTALIDAD EN MUJERES",
            subtitulo: "Mortalidad general, materna e infantil.",
            icono: "fa-heart-pulse",
            iconoColor: "#00897b",
            fuenteCorta: "INEGI · EDR",
            pieFuente: "Fuente: INEGI, Estadísticas de Defunciones Registradas (EDR) 2025",
        },
        // EDUCACIÓN 
        educacion: {
            titulo: "EDUCACIÓN Y TRAYECTORIA ACADÉMICA",
            subtitulo: "Acceso escolar, trayectoria académica y analfabetismo",
            icono: "fa-book-open",
            iconoColor: "#f57c00",
            fuenteCorta: "INEGI / SEP / ANUIES",
        },
        // VIVIENDA 
        vivienda: {
            titulo: " VIVIENDA, SERVICIOS Y PATRIMONIO",
            subtitulo: "Tenencia, servicios básicos y condiciones habitacionales ",
            icono: "fa-house-chimney",
            iconoColor: "#1565c0",
            fuenteCorta: "INEGI / CONEVAL",
        },
        // INGRESO 
        ingreso: {
            titulo: "INGRESOS, INFORMALIDAD DE DESEMPLEO ",
            subtitulo: "Ingresos por hogar y desocupación de desempleo ",
            icono: "fa-sack-dollar",
            iconoColor: "#2e7d32",
            fuenteCorta: "INEGI / ENIGH / ENOE",
        },
        // LENGUAS INDÍGENAS
        lenguas: {
            titulo: "DIMENSIÓN DE LENGUAS INDÍGENAS",
            subtitulo: "Población de 3 años y más hablante de lengua indígena y condición de habla de español ",
            icono: "fa-language",
            iconoColor: "#7b1fa2",
            fuenteCorta: "INEGI / Censos / Intercensal",
            pieFuente: "INEGI · Censos 2010, 2020 y Encuesta Intercensal 2025",
            kpiTotal: { label: "Habla lengua indígena (2025)", valor: "29.39%" }
        },
        // VIOLENCIA CONTRA LAS MUJERES (ENDIREH)
        violencia: {
            titulo: " VIOLENCIA CONTRA LAS MUJERES",
            subtitulo: "Prevalencia de violencia contra las mujeres en el ámbito familiar",
            icono: "fa-shield-heart",
            iconoColor: "#c2185b",
            fuenteCorta: "INEGI / ENDIREH",
            pieFuente: "INEGI · Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares, 2006, 2016 y 2021",
            kpiTotal: { label: "Violencia Total en la Familia (2021)", valor: "12.0" }
        },
        // CIBERACOSO (INEGI MOCIBA)
        ciberacoso: {
            titulo: " CIBERACOSO CONTRA LAS MUJERES ",
            subtitulo: "Prevalencia de ciberacoso en personas de 12 años y más",
            icono: "fa-laptop-code",
            iconoColor: "#d81b60",
            fuenteCorta: "INEGI / MOCIBA 2025",
            pieFuente: "INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025.",
            kpiTotal: { label: "Prevalencia en Mujeres (2025)", valor: "22.4%" }
        },
        // DESARROLLO SUSTENTABLE (SIODS · AGENDA 2030)
        sustentable: {
            titulo: "DESARROLLO SUSTENTABLE",
            subtitulo: " Sistema de Información de los Objetivos de Desarrollo Sostenible",
            icono: "fa-globe",
            iconoColor: "#455a64",
            fuenteCorta: "SIODS / INEGI",
            pieFuente: "México | SIODS | Sistema de Información de los Objetivos de Desarrollo Sostenible (agenda2030.mx)",
            kpiTotal: { label: "Portal Oficial", valor: "SIODS" }
        }
    };

    // ESTADO Y VARIABLES INTERNAS
    let modalTematicoBootstrap = null;
    let timerTarjetaActiva = null;

    const camposCisgesAdministrados = {
        atendidas: ['mujeres_adultas', 'adolescentes', 'madres_tutoras', 'ninas_ninos'],
        psicologia: ['psicologia_asesoria_inicial', 'psicologia_terapia_continua', 'psicologia_contencion_crisis', 'psicologia_canalizacion_clinica'],
        juicios: ['juicios_asesoria_legal', 'juicios_pension_alimenticia', 'juicios_guarda_custodia', 'juicios_divorcio_incausado', 'juicios_ordenes_proteccion'],
        talleres: ['talleres_comunitarios', 'talleres_diplomados', 'talleres_seminarios', 'talleres_modulos'],
        proyectos: ['proyectos_activos', 'proyectos_concluidos', 'proyectos_en_gestion']
    };

    function aplicarDatosCisgesAdministrados(nombreTema, data) {
        const campos = camposCisgesAdministrados[nombreTema];
        if (!campos) return;

        try {
            const raw = leerDatoServidor('gesmujer_' + nombreTema + '_datos');
            if (!raw) return;

            const guardados = JSON.parse(raw);
            const dataAdmin = campos.map(campo => Number(guardados[campo]));
            if (!dataAdmin.every(valor => Number.isSafeInteger(valor) && valor >= 0)) {
                console.error('Los datos administrados de ' + nombreTema + ' deben ser enteros no negativos.');
                return;
            }

            data.kpiTotal.valor = String(dataAdmin.reduce((total, valor) => total + valor, 0));
            data.graficaPrincipal.data = dataAdmin;
        } catch (error) {
            console.error('No se pudieron leer los datos administrados de ' + nombreTema + ':', error);
        }
    }

    // RENDERIZADO DEL MODAL TEMÁTICO (6 DIMENSIONES INSTITUCIONALES: MENSUAL Y ANUAL)
    function renderizarModalTematico(nombreTema, data) {
        if (window.GESMujerInstitucional && window.GESMujerInstitucional.esDimensionInstitucional(nombreTema)) {
            window.GESMujerInstitucional.renderizarPublico(nombreTema, false);
            window.GESMujerInstitucional.sincronizarDesdeServidor(false).then((huboCambios) => {
                if (huboCambios && window.temaActual === nombreTema) {
                    window.GESMujerInstitucional.renderizarPublico(nombreTema, true);
                }
            }).catch(() => {});
            return;
        }
        aplicarDatosCisgesAdministrados(nombreTema, data);

        const labelTotal = document.getElementById('labelTematicaTotal');
        const valorTotal = document.getElementById('valorTematicaTotal');
        const notaTotal  = document.getElementById('notaTematicaTotal');

        if (data.kpiTotal) {
            if (labelTotal) labelTotal.innerHTML = '<i class="fa-solid fa-chart-line me-1"></i> ' + data.kpiTotal.label;
            if (valorTotal) valorTotal.textContent = data.kpiTotal.valor;
            if (notaTotal)  notaTotal.textContent  = data.kpiTotal.nota || '';
        }

        const labelM = document.getElementById('labelTematicaMujeres');
        const valorM = document.getElementById('valorTematicaMujeres');
        const badgeM = document.getElementById('badgeTematicaMujeres');
        const labelH = document.getElementById('labelTematicaHombres');
        const valorH = document.getElementById('valorTematicaHombres');
        const badgeH = document.getElementById('badgeTematicaHombres');

        if (data.kpiSecundario1) {
            if (labelM) labelM.innerHTML = '<i class="fa-solid fa-circle-info me-1"></i> ' + data.kpiSecundario1.label;
            if (valorM) valorM.textContent = data.kpiSecundario1.valor;
            if (badgeM) {
                badgeM.textContent = data.kpiSecundario1.badge || '';
                badgeM.style.background = data.kpiSecundario1.color || '#c2185b';
            }
        }
        if (data.kpiSecundario2) {
            if (labelH) labelH.innerHTML = '<i class="fa-solid fa-circle-info me-1"></i> ' + data.kpiSecundario2.label;
            if (valorH) valorH.textContent = data.kpiSecundario2.valor;
            if (badgeH) {
                badgeH.textContent = data.kpiSecundario2.badge || '';
                badgeH.style.background = data.kpiSecundario2.color || '#00897b';
            }
        }

        const tituloPrincipal = document.getElementById('modalTematicoGraficaTitulo');
        const descPrincipal   = document.getElementById('modalTematicoGraficaDesc');
        const tituloSecundario = document.getElementById('modalTematicoSecundarioTitulo');

        if (tituloPrincipal && data.graficaPrincipal) {
            tituloPrincipal.innerHTML = '<i class="fa-solid fa-chart-column me-1"></i> ' + (data.graficaPrincipal.titulo || 'Gráfica principal');
        }
        if (tituloSecundario && data.graficaSecundaria) {
            tituloSecundario.innerHTML = '<i class="fa-solid fa-chart-pie me-1"></i> ' + (data.graficaSecundaria.titulo || 'Distribución');
        }

        // === LECTURA DE DATOS debajo del KPI morado ===
        const analisisCard = document.getElementById('modalTematicoAnalisisCard');
        if (analisisCard) {
            if (data.analisis) {
                analisisCard.innerHTML = `
                    <div class="d-flex align-items-start gap-2 mb-2">
                        <i class="fa-solid fa-lightbulb" style="color:#e65100; font-size:1.1rem; margin-top:2px;"></i>
                        <div style="flex:1;">
                            <div class="fw-bold small text-uppercase mb-1" style="color:#4a154b;">Lectura de datos</div>
                            <p class="small mb-0" style="color:#444; line-height:1.5; text-align:justify;">${data.analisis}</p>
                        </div>
                    </div>
                `;
            } else {
                analisisCard.innerHTML = '';
            }
        }

        if (window._chartTematicoPrincipal) { window._chartTematicoPrincipal.destroy(); window._chartTematicoPrincipal = null; }
        if (window._chartTematicoSecundario) { window._chartTematicoSecundario.destroy(); window._chartTematicoSecundario = null; }

        const canvasPrincipal = document.getElementById('canvasTematicoPrincipal');
        if (canvasPrincipal && data.graficaPrincipal && data.graficaPrincipal.labels) {
            const ctx = canvasPrincipal.getContext('2d');
            window._chartTematicoPrincipal = new Chart(ctx, {
                type: data.graficaPrincipal.tipo || 'bar',
                data: {
                    labels: data.graficaPrincipal.labels,
                    datasets: [{
                        label: data.graficaPrincipal.titulo || 'Total',
                        data: data.graficaPrincipal.data,
                        backgroundColor: data.graficaPrincipal.colores || ['#4a154b', '#c2185b', '#00897b', '#e65100'],
                        borderRadius: 8, borderWidth: 1, borderColor: '#ffffff', barPercentage: 0.7
                    }]
                },
                options: {
                    animation: false,
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            display: true,
                            anchor: 'end', align: 'top',
                            clip: false,
                            offset: 4, color: '#263238',
                            font: { weight: 'bold', size: 11 },
                            formatter: v => v == null ? '' : Number(v).toLocaleString('es-MX')
                        },
                        tooltip: { callbacks: { label: c => ' ' + Number(c.raw).toLocaleString('es-MX') } }
                    },
                    layout: { padding: { top: 28, bottom: 30 } },
                    scales: data.graficaPrincipal.tipo === 'doughnut' ? {} : {
                        y: {
                            beginAtZero: true,
                            ticks: { callback: v => v >= 1000000 ? (v / 1000000).toFixed(1) + 'M' : v >= 1000 ? (v / 1000).toFixed(0) + 'K' : v, font: { size: 10 } },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: { 
                            ticks: { 
                                font: { size: 9, weight: 'bold' },
                                color: '#4a154b',
                                maxRotation: 0,
                                minRotation: 0,
                                autoSkip: false,
                                padding: 8
                            }, 
                            grid: { display: false } 
                        }
                    }
                }
            });
        }

        const canvasSecundario = document.getElementById('canvasTematicoSecundario');
        if (canvasSecundario && data.graficaSecundaria && data.graficaSecundaria.labels) {
            const ctx2 = canvasSecundario.getContext('2d');
            window._chartTematicoSecundario = new Chart(ctx2, {
                type: data.graficaSecundaria.tipo || 'doughnut',
                data: {
                    labels: data.graficaSecundaria.labels,
                    datasets: [{
                        data: data.graficaSecundaria.data,
                        backgroundColor: data.graficaSecundaria.colores || ['#4a154b', '#c2185b', '#00897b', '#e65100'],
                        borderWidth: 2, borderColor: '#ffffff'
                    }]
                },
                options: {
                    animation: false,
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { display: true, position: 'bottom', labels: { font: { size: 10 }, boxWidth: 12 } },
                        datalabels: {
                            display: true,
                            color: '#fff', font: { weight: 'bold', size: 10 },
                            formatter: (value, ctx) => {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                return total ? (value / total * 100).toFixed(1) + '%' : '';
                            }
                        }
                    }
                }
            });
        }
    }
    // RENDERIZADO DE LAS  GRÁFICAS DE SALUD (INEGI EDR 2025)
   
    let chartSaludCausas = null;
    let chartSaludSuicidio = null;
    let chartSaludMama = null;
    let chartSaludDiabetes = null;
    let chartSaludMaterna = null;
    let chartSaludInfantil = null;
    let chartEduAptitud = null;
    let chartEduAlfabetismo = null;
    let chartEduMatricula = null;
    let chartEduEscolaridad = null;
    let chartEduAsistencia = null;
    let chartVivServicios = null;
    let chartVivPisos = null;
    let chartIngresoRubros = null;
    let chartIngresoDesocupacion = null;
    let chartIngresoOcupacion = null;
    let chartLenguasMonolingues = null;
    let chartLenguasCondicion = null;
    let chartLenguasAutoadscripcion = null;
    let chartLenguasComprension = null;
    let chartViolenciaFamiliar = null;
    let chartViolenciaOcupacion = null;
    let chartViolenciaDefunciones = null;
    let chartViolenciaInfancia = null;
    let chartViolenciaVida = null;

    // 1. TOP 10 CAUSAS DE DEFUNCIÓN EN MUJERES EN OAXACA 
    const causasNombresCompletos = [
        'Enfermedades endocrinas y metabólicas',
        'Enfermedades isquémicas del corazón',
        'Enfermedades de otras partes del aparato digestivo',
        'Otras enfermedades del aparato respiratorio',
        'Enfermedades cerebrovasculares',
        'Enfermedades hipertensivas',
        'Tumores malignos de los órganos digestivos',
        'Tumores malignos de órganos genitourinarios',
        'Enfermedades del aparato urinario',
        'Tumores malignos de huesos, piel y de la mama'
    ];

    const causasLabelsEje = [
        'Enf. endocrinas y metabólicas',
        'Enf. isquémicas del corazón',
        'Otras del aparato digestivo',
        'Otras del aparato respiratorio',
        'Enf. cerebrovasculares',
        'Enf. hipertensivas',
        'Tumores órganos digestivos',
        'Tumores genitourinarios',
        'Enf. del aparato urinario',
        'Tumores mama, piel y huesos'
    ];

    const causasValoresMujeres = [2622, 2367, 894, 862, 799, 707, 606, 367, 337, 287];

    function renderizarSaludINEGI() {
        if (chartSaludCausas) { chartSaludCausas.destroy(); chartSaludCausas = null; }
        if (chartSaludSuicidio) { chartSaludSuicidio.destroy(); chartSaludSuicidio = null; }
        if (chartSaludMama) { chartSaludMama.destroy(); chartSaludMama = null; }
        if (chartSaludDiabetes) { chartSaludDiabetes.destroy(); chartSaludDiabetes = null; }
        if (chartSaludMaterna) { chartSaludMaterna.destroy(); chartSaludMaterna = null; }
        if (chartSaludInfantil) { chartSaludInfantil.destroy(); chartSaludInfantil = null; }

        let saludData = {};
        try {
            const rawSalud = leerDatoServidor('gesmujer_salud_datos');
            if (rawSalud) saludData = JSON.parse(rawSalud);
        } catch(e) {
            console.error('Error al leer datos de salud:', e);
        }
        const valorSalud = (id, valorPredeterminado) => {
            const valor = Number(saludData[id]);
            return Number.isFinite(valor) ? valor : valorPredeterminado;
        };

        // 1. 10 Principales Causas de Defunción en Mujeres 
        const ctx0 = document.getElementById('canvasSaludCausas');
        if (ctx0) {
            const causasValoresActuales = [
                'salud_enf_endocrinas', 'salud_enf_corazon', 'salud_enf_digestivo',
                'salud_enf_respiratorio', 'salud_enf_cerebrovascular', 'salud_enf_hipertensiva',
                'salud_enf_tumores_dig', 'salud_enf_tumores_gen', 'salud_enf_urinario',
                'salud_enf_tumores_mama'
            ].map((id, index) => valorSalud(id, causasValoresMujeres[index]));

            chartSaludCausas = new Chart(ctx0.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: causasLabelsEje,
                    datasets: [{
                        label: 'Defunciones registradas (Mujeres)',
                        data: causasValoresActuales,
                        backgroundColor: '#48b5c4',
                        hoverBackgroundColor: '#369da8',
                        borderRadius: 4,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.72,
                        categoryPercentage: 0.85
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    const idx = items[0].dataIndex;
                                    return causasNombresCompletos[idx] || items[0].label;
                                },
                                label: function(context) {
                                    return ' ' + Number(context.raw).toLocaleString('es-MX') + ' defunciones registradas';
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
                            font: { weight: 'bold', size: 9.5 },
                            formatter: function(val) {
                                return Number(val).toLocaleString('es-MX');
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Número de defunciones registradas',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) {
                                    return Number(val).toLocaleString('es-MX');
                                }
                            },
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            ticks: {
                                font: { size: 9, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 45,
                                minRotation: 35
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 2. Suicidio por Causa 
        const ctx1 = document.getElementById('canvasSaludSuicidio');
        if (ctx1) {
            const suicidioCausasNombres = [
                'Ahorcamiento, estrangulamiento o sofocación',
                'Envenenamiento',
                'Disparo de arma de fuego',
                'Otras causas'
            ];
            const suicidioValores = [
                valorSalud('salud_suicidio_ahorcamiento', 33),
                valorSalud('salud_suicidio_envenenamiento', 7),
                valorSalud('salud_suicidio_arma', 1),
                valorSalud('salud_Otra_causa', 0)
            ];
            chartSaludSuicidio = new Chart(ctx1.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        ['Ahorcamiento,', 'estrangulamiento', 'o sofocación'],
                        'Envenenamiento',
                        ['Disparo de arma', 'de fuego'],
                        'Otras causas'
                    ],
                    datasets: [{
                        label: 'Defunciones registradas ',
                        data: suicidioValores,
                        backgroundColor: ['#60ced8', '#e67eb7', '#5aa348', '#ecb0a0'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    const idx = items[0].dataIndex;
                                    return suicidioCausasNombres[idx] || items[0].label;
                                },
                                label: function(c) {
                                    return ' ' + Number(c.raw).toLocaleString('es-MX') + ' defunciones registradas';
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
                            font: { weight: 'bold', size: 10.5 },
                            formatter: function(v) {
                                return v != null ? Number(v).toLocaleString('es-MX') : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Número de defunciones registradas',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) {
                                    return Number(val).toLocaleString('es-MX');
                                }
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
                }
            });
        }

        // 3. Tumor maligno de la mama
        const ctx2 = document.getElementById('canvasSaludMama');
        if (ctx2) {
            const mamaValores = [
                'salud_mama_15_19', 'salud_mama_20_24', 'salud_mama_25_29', 'salud_mama_30_34',
                'salud_mama_35_39', 'salud_mama_40_44', 'salud_mama_45_49', 'salud_mama_50_54',
                'salud_mama_55_59', 'salud_mama_60_64', 'salud_mama_65_69', 'salud_mama_70_74',
                'salud_mama_75_79', 'salud_mama_80_84', 'salud_mama_85_mas', 'salud_mama_noesp'
            ].map((id, index) => valorSalud(id, [0, 0, 2, 4, 11, 19, 18, 23, 19, 24, 30, 22, 10, 16, 12, 0][index]));

            chartSaludMama = new Chart(ctx2.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        '15 a 19', '20 a 24', '25 a 29', '30 a 34', '35 a 39',
                        '40 a 44', '45 a 49', '50 a 54', '55 a 59', '60 a 64',
                        '65 a 69', '70 a 74', '75 a 79', '80 a 84', '85 y más', 'No especificado'
                    ],
                    datasets: [{
                        label: 'Defunciones por grupo quinquenal',
                        data: mamaValores,
                        backgroundColor: [
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a',
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a',
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a',
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a'
                        ],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.7
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 25, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            display: true,
                            anchor: 'end', align: 'top',
                            clip: false,
                            offset: 4, color: '#263238',
                            font: { weight: 'bold', size: 9 },
                            formatter: v => v != null ? Number(v).toLocaleString('es-MX') : ''
                        },
                        tooltip: { callbacks: { label: c => ' ' + Number(c.raw).toLocaleString('es-MX') + ' defunciones' } }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 35,
                            ticks: { font: { size: 10 }, stepSize: 5 },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 9, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 45,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 4. Diabetes mellitus
        const ctx3 = document.getElementById('canvasSaludDiabetes');
        if (ctx3) {
            const diabetesValores = [
                'salud_diabetes_0_4', 'salud_diabetes_5_9', 'salud_diabetes_10_14',
                'salud_diabetes_15_19', 'salud_diabetes_20_24', 'salud_diabetes_25_29',
                'salud_diabetes_30_34', 'salud_diabetes_35_39', 'salud_diabetes_40_44',
                'salud_diabetes_45_49', 'salud_diabetes_50_54', 'salud_diabetes_55_59',
                'salud_diabetes_60_64', 'salud_diabetes_65_69', 'salud_diabetes_70_74',
                'salud_diabetes_75_79', 'salud_diabetes_80_84', 'salud_diabetes_85_mas',
                'salud_diabetes_noesp'
            ].map((id, index) => valorSalud(id, [0, 0, 0, 3, 3, 8, 10, 17, 59, 80, 170, 230, 291, 336, 359, 313, 294, 347, 0][index]));

            chartSaludDiabetes = new Chart(ctx3.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        '0 a 4', '5 a 9', '10 a 14', '15 a 19', '20 a 24', '25 a 29',
                        '30 a 34', '35 a 39', '40 a 44', '45 a 49', '50 a 54', '55 a 59',
                        '60 a 64', '65 a 69', '70 a 74', '75 a 79', '80 a 84', '85 y más', 'No especificado'
                    ],
                    datasets: [{
                        label: 'Defunciones por grupo quinquenal',
                        data: diabetesValores,
                        backgroundColor: [
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a',
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a',
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a',
                            '#60ced8', '#e67eb7', '#5aa348', '#e39d8a',
                            '#60ced8', '#e67eb7', '#5aa348'
                        ],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.7
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 25, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            display: true,
                            anchor: 'end', align: 'top',
                            clip: false,
                            offset: 4, color: '#263238',
                            font: { weight: 'bold', size: 9 },
                            formatter: v => v != null ? Number(v).toLocaleString('es-MX') : ''
                        },
                        tooltip: { callbacks: { label: c => ' ' + Number(c.raw).toLocaleString('es-MX') + ' defunciones' } }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 390,
                            ticks: { font: { size: 10 } },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 9, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 45,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 5. Defunciones maternas por todas las causas
        const ctx4 = document.getElementById('canvasSaludMaterna');
        if (ctx4) {
            const causasMaternasCompletas = [
                'Tumores malignos de los órganos genitourinarios',
                'Tumor maligno de la placenta',
                'Causas obstétricas directas',
                'Otro aborto',
                'Edema, proteinuria y trastornos hipertensivos en el embarazo, parto y puerperio',
                'Otra atención materna relacionada con el feto y con la cavidad amniótica',
                'Infección de las vías genitourinarias en el embarazo',
                'Diabetes mellitus en el embarazo',
                'Hemorragia postparto',
                'Otras complicaciones del embarazo y del parto',
                'Causas obstétricas directas, excepto aborto',
                'Muerte obstétrica de causa no especificada',
                'Causas obstétricas indirectas'
            ];

            const causasMaternasLabelsEje = [
                'Tumores genitourinarios ',
                'Tumor de la placenta ',
                'Causas obstétricas directas ',
                'Otro aborto ',
                'Trastornos hipertensivos',
                'Atención al feto',
                'Infección vías urinarias',
                'Diabetes en embarazo ',
                'Hemorragia postparto ',
                'Otras complicaciones parto ',
                'Causas directas no aborto ',
                'Causa no especificada ',
                'Causas indirectas '
            ];

            const causasMaternasValores = [
                'salud_materna_genitourinarios', 'salud_materna_placenta', 'salud_materna_directas',
                'salud_materna_aborto', 'salud_materna_hipertensivos', 'salud_materna_feto',
                'salud_materna_infeccion', 'salud_materna_diabetes', 'salud_materna_hemorragia',
                'salud_materna_complicaciones', 'salud_materna_directas_no_aborto',
                'salud_materna_no_especificada', 'salud_materna_indirectas'
            ].map((id, index) => valorSalud(id, [2, 2, 24, 1, 3, 1, 1, 1, 6, 3, 7, 1, 6][index]));
            chartSaludMaterna = new Chart(ctx4.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: causasMaternasLabelsEje,
                    datasets: [{
                        label: 'Defunciones maternas registradas',
                        data: causasMaternasValores,
                        backgroundColor: [
                            '#7b1fa2', '#ab47bc', '#c2185b', '#e91e63',
                            '#e53935', '#f57c00', '#fb8c00', '#ffa726',
                            '#d81b60', '#ad1457', '#8e24aa', '#78909c', '#00897b'
                        ],
                        hoverBackgroundColor: [
                            '#6a1b9a', '#9c27b0', '#ad1457', '#d81b60',
                            '#d32f2f', '#e65100', '#f57c00', '#ff9800',
                            '#c2185b', '#880e4f', '#7b1fa2', '#607d8b', '#00796b'
                        ],
                        borderRadius: 5,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.72,
                        categoryPercentage: 0.85
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            display: true,
                            anchor: 'end',
                            align: 'top',
                            clip: false,
                            offset: 4,
                            color: '#263238',
                            font: { weight: 'bold', size: 9.5 },
                            formatter: function(val) {
                                return Number(val).toLocaleString('es-MX');
                            }
                        },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    const idx = items[0].dataIndex;
                                    return causasMaternasCompletas[idx] || items[0].label;
                                },
                                label: function(c) {
                                    return ' ' + c.raw + ' defunciones maternas';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 27,
                            title: {
                                display: true,
                                text: 'Número de defunciones maternas',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                stepSize: 2
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 8, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 45,
                                minRotation: 35
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 6. 10 Principales causas de defunción infantil
        const ctx5 = document.getElementById('canvasSaludInfantil');
        if (ctx5) {
            const infantilNombresCompletos = [
                ' Ciertas afecciones originadas en el período perinatal',
                ' Malformaciones congénitas, deformidades y anomalías cromosómicas',
                ' Otras enfermedades del aparato respiratorio',
                ' Enfermedades infecciosas intestinales',
                ' Otros accidentes, incluso los efectos tardíos',
                ' Enfermedades víricas',
                ' Síntomas, signos y hallazgos anormales clínicos y de laboratorio',
                'Otras enfermedades bacterianas',
                'Enfermedades endocrinas y metabólicas',
                'Enfermedades del sistema nervioso'
            ];

            const infantilLabelsEje = [
                'Afecciones período perinatal',
                'Malformaciones congénitas',
                'Otras del aparato respiratorio',
                'Infecciosas intestinales',
                'Otros accidentes y tardíos',
                'Enfermedades víricas',
                'Síntomas y signos anormales',
                'Otras enf. bacterianas',
                'Endocrinas y metabólicas',
                'Enf. del sistema nervioso'
            ];
            const infantilValores = [
                'salud_infantil_perinatal', 'salud_infantil_malformaciones', 'salud_infantil_respiratorio',
                'salud_infantil_intestinales', 'salud_infantil_accidentes', 'salud_infantil_viricas',
                'salud_infantil_sintomas', 'salud_infantil_bacterianas', 'salud_infantil_endocrinas',
                'salud_infantil_nervioso'
            ].map((id, index) => valorSalud(id, [105, 53, 31, 10, 7, 5, 5, 4, 4, 3][index]));
            chartSaludInfantil = new Chart(ctx5.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: infantilLabelsEje,
                    datasets: [{
                        label: 'Defunciones infantiles (Niñas)',
                        data: infantilValores,
                        backgroundColor: [
                            '#c2185b', '#8e24aa', '#00acc1', '#fb8c00', '#e53935',
                            '#3949ab', '#546e7a', '#43a047', '#7cb342', '#d81b60'
                        ],
                        hoverBackgroundColor: [
                            '#ad1457', '#7b1fa2', '#0097a7', '#f57c00', '#d32f2f',
                            '#303f9f', '#455a64', '#388e3c', '#689f38', '#c2185b'
                        ],
                        borderRadius: 5,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.72,
                        categoryPercentage: 0.85
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            display: true,
                            anchor: 'end',
                            align: 'top',
                            clip: false,
                            offset: 4,
                            color: '#263238',
                            font: { weight: 'bold', size: 9.5 },
                            formatter: function(v) {
                                return Number(v).toLocaleString('es-MX');
                            }
                        },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    const idx = items[0].dataIndex;
                                    return infantilNombresCompletos[idx] || items[0].label;
                                },
                                label: function(c) {
                                    const pct = ['43.57%', '21.99%', '12.86%', '4.15%', '2.90%', '2.07%', '2.07%', '1.66%', '1.66%', '1.24%'];
                                    return ' ' + Number(c.raw).toLocaleString('es-MX') + ' defunciones de niñas ';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 118,
                            title: {
                                display: true,
                                text: 'Número de defunciones registradas ',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) {
                                    return Number(val).toLocaleString('es-MX');
                                }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 8.5, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 45,
                                minRotation: 35
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    }

    
    // RENDERIZADO DE LAS  GRÁFICAS DE EDUCACIÓN (INEGI )
    
    function renderizarEducacionINEGI() {
        if (chartEduAptitud) { chartEduAptitud.destroy(); chartEduAptitud = null; }
        if (chartEduAlfabetismo) { chartEduAlfabetismo.destroy(); chartEduAlfabetismo = null; }
        if (chartEduMatricula) { chartEduMatricula.destroy(); chartEduMatricula = null; }
        if (chartEduEscolaridad) { chartEduEscolaridad.destroy(); chartEduEscolaridad = null; }
        if (chartEduAsistencia) { chartEduAsistencia.destroy(); chartEduAsistencia = null; }

        let eduData = {};
        try {
            const rawEdu = leerDatoServidor('gesmujer_educacion_datos');
            if (rawEdu) eduData = JSON.parse(rawEdu);
        } catch(e) {}

        const valAptitud = [
            eduData.edu_aptitud_sabe !== undefined ? parseFloat(eduData.edu_aptitud_sabe) : 89.19,
            eduData.edu_aptitud_nosabe !== undefined ? parseFloat(eduData.edu_aptitud_nosabe) : 10.23,
            eduData.edu_aptitud_noesp !== undefined ? parseFloat(eduData.edu_aptitud_noesp) : 0.58
        ];
        const valAlfabetismo = [
            eduData.edu_alfa_si !== undefined ? parseFloat(eduData.edu_alfa_si) : 88.35,
            eduData.edu_alfa_no !== undefined ? parseFloat(eduData.edu_alfa_no) : 11.32,
            eduData.edu_alfa_noesp !== undefined ? parseFloat(eduData.edu_alfa_noesp) : 0.33
        ];
        const valMatricula = [
            eduData.edu_mat_inicial !== undefined ? parseFloat(eduData.edu_mat_inicial) : 3938,
            eduData.edu_mat_preescolar !== undefined ? parseFloat(eduData.edu_mat_preescolar) : 84019,
            eduData.edu_mat_primaria !== undefined ? parseFloat(eduData.edu_mat_primaria) : 239800,
            eduData.edu_mat_secundaria !== undefined ? parseFloat(eduData.edu_mat_secundaria) : 110641,
            eduData.edu_mat_mediasup !== undefined ? parseFloat(eduData.edu_mat_mediasup) : 78735,
            eduData.edu_mat_superior !== undefined ? parseFloat(eduData.edu_mat_superior) : 48973
        ];
        const valEscolaridad = [
            eduData.edu_esc_sinesc !== undefined ? parseFloat(eduData.edu_esc_sinesc) : 9.78,
            eduData.edu_esc_basica !== undefined ? parseFloat(eduData.edu_esc_basica) : 52.72,
            eduData.edu_esc_mediasup !== undefined ? parseFloat(eduData.edu_esc_mediasup) : 20.19,
            eduData.edu_esc_superior !== undefined ? parseFloat(eduData.edu_esc_superior) : 16.98,
            eduData.edu_esc_noesp !== undefined ? parseFloat(eduData.edu_esc_noesp) : 0.33
        ];
        const valAsistencia = [
            eduData.edu_asist_si !== undefined ? parseFloat(eduData.edu_asist_si) : 25.55,
            eduData.edu_asist_no !== undefined ? parseFloat(eduData.edu_asist_no) : 74.13,
            eduData.edu_asist_noesp !== undefined ? parseFloat(eduData.edu_asist_noesp) : 0.32
        ];

        // 1. Población de 6 a 14 años según aptitud para leer y escribir
        const ctx0 = document.getElementById('canvasEduAptitud');
        if (ctx0) {
            chartEduAptitud = new Chart(ctx0.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Sabe leer y escribir', 'No sabe leer y escribir', 'No especificado'],
                    datasets: [{
                        label: 'Valor porcentual (%)',
                        data: valAptitud,
                        backgroundColor: ['#48b5c4', '#e67eb7', '#b0bec5'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55,
                        minBarLength: 6
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + c.raw + '%';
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
                            font: { weight: 'bold', size: 10.5 },
                            formatter: function(v) {
                                return v != null ? v + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val; }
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
                }
            });
        }

        // 2. Población  alfabetismo
        const ctx1 = document.getElementById('canvasEduAlfabetismo');
        if (ctx1) {
            chartEduAlfabetismo = new Chart(ctx1.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Alfabeta', 'Analfabeta', 'No especificado'],
                    datasets: [{
                        label: 'Valor porcentual (%)',
                        data: valAlfabetismo,
                        backgroundColor: ['#5aa348', '#e65100', '#b0bec5'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55,
                        minBarLength: 6
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + c.raw + '%';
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
                            font: { weight: 'bold', size: 10.5 },
                            formatter: function(v) {
                                return v != null ? v + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val; }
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
                }
            });
        }

        // 3. Matrícula escolar de mujeres según nivel educativo (SEP / INEGI)
        const ctx2 = document.getElementById('canvasEduMatricula');
        if (ctx2) {
            chartEduMatricula = new Chart(ctx2.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Inicial', 'Preescolar', 'Primaria', 'Secundaria', 'Media superior', 'Superior'],
                    datasets: [{
                        label: 'Alumnas matriculadas',
                        data: valMatricula,
                        backgroundColor: ['#ecb0a0', '#60ced8', '#48b5c4', '#5aa348', '#f57c00', '#7b1fa2'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.65
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + Number(c.raw).toLocaleString('es-MX') ;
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
                            font: { weight: 'bold', size: 9.5 },
                            formatter: function(v) {
                                return v != null ? Number(v).toLocaleString('es-MX') : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Número de alumnas matriculadas',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return Number(val).toLocaleString('es-MX'); }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 9.5, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 0,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 4. Población de 15 años y más según nivel de escolaridad
        const ctx3 = document.getElementById('canvasEduEscolaridad');
        if (ctx3) {
            chartEduEscolaridad = new Chart(ctx3.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        'Sin escolaridad',
                        'Educación básica',
                        ['Media', 'superior'],
                        ['Educación', 'superior'],
                        'No especificado'
                    ],
                    datasets: [{
                        label: '',
                        data: valEscolaridad,
                        backgroundColor: ['#e65100', '#48b5c4', '#5aa348', '#7b1fa2', '#b0bec5'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.6,
                        minBarLength: 6
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + c.raw + '%';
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
                            formatter: function(v) {
                                return v != null ? v + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 60,
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val + '%'; }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 9.5, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 0,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 5. Población de 3 años y más según condición de asistencia escolar
        const ctx4 = document.getElementById('canvasEduAsistencia');
        if (ctx4) {
            chartEduAsistencia = new Chart(ctx4.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Asiste a la escuela', 'No asiste a la escuela', 'No especificado'],
                    datasets: [{
                        label: '',
                        data: valAsistencia,
                        backgroundColor: ['#60ced8', '#e67eb7', '#b0bec5'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55,
                        minBarLength: 6
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + c.raw + '%';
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
                            font: { weight: 'bold', size: 10.5 },
                            formatter: function(v) {
                                return v != null ? v + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 85,
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val + '%'; }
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
                }
            });
        }
    }
    // RENDERIZADO DE LAS  GRÁFICAS DE VIVIENDA 
    
    function renderizarViviendaINEGI() {
        if (chartVivServicios) { chartVivServicios.destroy(); chartVivServicios = null; }
        if (chartVivPisos) { chartVivPisos.destroy(); chartVivPisos = null; }

        let viviendaData = {};
        try {
            const rawViv = leerDatoServidor('gesmujer_vivienda_datos');
            if (rawViv) viviendaData = JSON.parse(rawViv);
        } catch(e) {
            console.error('Error al leer datos de vivienda:', e);
        }
        const valorVivienda = (id, valorPredeterminado) => {
            const valor = Number(viviendaData[id]);
            return Number.isFinite(valor) ? valor : valorPredeterminado;
        };

        // 1. Viviendas según disponibilidad de servicios
        const ctx0 = document.getElementById('canvasVivServicios');
        if (ctx0) {
            chartVivServicios = new Chart(ctx0.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        'Energía eléctrica',
                        'Sanitario',
                        'Drenaje',
                        ['Agua entubada dentro', 'de la vivienda']
                    ],
                    datasets: [{
                        label: '',
                        data: [
                            valorVivienda('viv_serv_electricidad', 1093796),
                            valorVivienda('viv_serv_sanitario', 1090470),
                            valorVivienda('viv_serv_drenaje', 901346),
                            valorVivienda('viv_serv_agua', 455703)
                        ],
                        backgroundColor: ['#48b5c4', '#60ced8', '#5aa348', '#ecb0a0'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + Number(c.raw).toLocaleString('es-MX');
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
                            formatter: function(v) {
                                return v != null ? Number(v).toLocaleString('es-MX') : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Número de viviendas particulares habitadas',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return Number(val).toLocaleString('es-MX'); }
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
                }
            });
        }

        // 2. Viviendas según material en pisos
        const ctx1 = document.getElementById('canvasVivPisos');
        if (ctx1) {
            const vivPisosData = [
                valorVivienda('viv_pisos_firme', 969778),
                valorVivienda('viv_pisos_tierra', 149170),
                valorVivienda('viv_pisos_noesp', 2898)
            ];

            chartVivPisos = new Chart(ctx1.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        ['Material durable', '(cemento, madera, mosaico)'],
                        'Piso de tierra',
                        'No especificado'
                    ],
                    datasets: [{
                        label: '',
                        data: vivPisosData,
                        backgroundColor: ['#5aa348', '#e65100', '#78909c'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55,
                        minBarLength: 8
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + Number(c.raw).toLocaleString('es-MX');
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
                            formatter: function(v) {
                                return v != null ? Number(v).toLocaleString('es-MX') : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Número de viviendas particulares habitadas',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return Number(val).toLocaleString('es-MX'); }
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
                }
            });
        }
    }
    // DATOS DE TASA DE DESOCUPACIÓN EN OAXACA (ENOE/INEGI)
const desocupacionOaxaca = {
    labels: [
        '2023-I', '2023-II', '2023-III', '2023-IV',
        '2024-I', '2024-II', '2024-III', '2024-IV',
        '2025-I', '2025-II', '2025-III', '2025-IV',
        '2026-I', '2026-II'
    ],
    valores: [1.35, 1.22, 1.94, 1.54, 1.42, 1.20, 1.05, 1.87, 1.63, 1.08, 1.66, 1.32, 1.16, 0.80],
    anios: ['2023', '2023', '2023', '2023', '2024', '2024', '2024', '2024',
            '2025', '2025', '2025', '2025', '2026', '2026']
};

let chartDesocupacionOaxaca = null;

function renderizarDesocupacionOaxaca() {
    if (chartDesocupacionOaxaca) { chartDesocupacionOaxaca.destroy(); chartDesocupacionOaxaca = null; }

    const ctx = document.getElementById('canvasDesocupacionOaxaca');
    if (!ctx) return;

    // Colores por año para distinguir visualmente los trimestres
    const coloresPorAnio = {
        '2023': '#48b5c4',
        '2024': '#5aa348',
        '2025': '#f57c00',
        '2026': '#7b1fa2'
    };
    const colores = desocupacionOaxaca.anios.map(a => coloresPorAnio[a]);

    chartDesocupacionOaxaca = new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            labels: desocupacionOaxaca.labels,
            datasets: [{
                label: 'Tasa de desocupación (%)',
                data: desocupacionOaxaca.valores,
                borderColor: '#c2185b',
                backgroundColor: 'rgba(194, 24, 91, 0.10)',
                borderWidth: 2.5,
                tension: 0.35,
                fill: true,
                pointBackgroundColor: colores,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
            }]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { top: 28, bottom: 5, left: 5, right: 10 } },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: items => 'Trimestre ' + items[0].label,
                        label: c => ' Tasa de desocupación: ' + Number(c.raw).toFixed(2) + '%'
                    }
                },
                datalabels: {
                            display: true,
                    anchor: 'end',
                    align: 'top',
                            clip: false,
                    offset: 4,
                    color: '#4a154b',
                    font: { weight: 'bold', size: 9.5 },
                    formatter: v => v != null ? v.toFixed(2) + '%' : ''
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    suggestedMax: 2.2,
                    title: {
                        display: true,
                        text: 'Tasa de desocupación (%)',
                        color: '#666',
                        font: { size: 10.5, weight: '500' }
                    },
                    ticks: {
                        font: { size: 10 },
                        callback: v => v + '%'
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: {
                    ticks: {
                        font: { size: 9, weight: 'bold' },
                        color: '#4a154b',
                        autoSkip: false,
                        maxRotation: 45,
                        minRotation: 35
                    },
                    grid: { display: false }
                }
            }
        }
    });
}

    // 4. INGRESO CORRIENTE PROMEDIO TRIMESTRAL SEGÚN RUBROS 
    function renderizarIngresoINEGI() {
        if (typeof Chart === 'undefined') return;

        if (chartIngresoRubros) {
            chartIngresoRubros.destroy();
            chartIngresoRubros = null;
        }

        const ctx = document.getElementById('canvasIngresoRubros');
        if (ctx) {
            let ingRubrosData = [32613, 1992, 11587, 5811, 22];
            try {
                const rawIng = leerDatoServidor('gesmujer_ingreso_datos');
                if (rawIng) {
                    const dI = JSON.parse(rawIng);
                    if (dI.ing_rubro_trabajo !== undefined) {
                        ingRubrosData = [
                            parseFloat(dI.ing_rubro_trabajo) || 0,
                            parseFloat(dI.ing_rubro_renta) || 0,
                            parseFloat(dI.ing_rubro_transf) || 0,
                            parseFloat(dI.ing_rubro_alquiler) || 0,
                            dI.ing_rubro_otros !== undefined ? (parseFloat(dI.ing_rubro_otros) || 0) : 22
                        ];
                    }
                }
            } catch(e) {}

            chartIngresoRubros = new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [
                        ['Ingreso', 'del trabajo'],
                        ['Renta de la', 'propiedad'],
                        'Transferencias',
                        ['Estimación alquiler', 'de la vivienda'],
                        ['Otros ingresos', 'corrientes']
                    ],
                    datasets: [{
                        label: 'Ingreso promedio trimestral ($ MXN)',
                        data: ingRubrosData,
                        backgroundColor: [
                            '#dadf8c',
                            '#0288d1',
                            '#7b1fa2',
                            '#f57c00',
                            '#78909c'
                        ],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55,
                        minBarLength: 8
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' $' + Number(c.raw).toLocaleString('es-MX');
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
                            formatter: function(v) {
                                return v != null ? '$' + Number(v).toLocaleString('es-MX') : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Pesos mexicanos ($ MXN)',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return '$' + Number(val).toLocaleString('es-MX'); }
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
                }
            });
        }

        // 2. TASA DE DESOCUPACIÓN TOTAL TRIMESTRAL SEGÚN ENTIDAD FEDERATIVA 
        if (chartIngresoDesocupacion) {
            chartIngresoDesocupacion.destroy();
            chartIngresoDesocupacion = null;
        }

        const ctx2 = document.getElementById('canvasIngresoDesocupacion');
        if (ctx2) {
            let savedDesoc = {};
            try {
                const rawDesoc = leerDatoServidor('gesmujer_ingreso_datos');
                if (rawDesoc) savedDesoc = JSON.parse(rawDesoc);
            } catch(e) {}

            const aniosDesoc = (Array.isArray(savedDesoc.desoc_anios) && savedDesoc.desoc_anios.length >= 4)
                ? savedDesoc.desoc_anios.slice(-4)
                : [2023, 2024, 2025, 2026];

            const defaultsDesoc = {
                '2023_1': 1.35, '2023_2': 1.22, '2023_3': 1.94, '2023_4': 1.54,
                '2024_1': 1.42, '2024_2': 1.20, '2024_3': 1.05, '2024_4': 1.87,
                '2025_1': 1.63, '2025_2': 1.08, '2025_3': 1.66, '2025_4': 1.32,
                '2026_1': 1.16, '2026_2': 0.80
            };
            const coloresDesoc = ['#38e385', '#49d7f0', '#cd87e0', '#f5896e'];
            const romanos = ['I', 'II', 'III', 'IV'];
            const labelsDesoc = [];
            const valsDesoc = [];
            const bgDesoc = [];

            aniosDesoc.forEach((yr, idx) => {
                for (let q = 1; q <= 4; q++) {
                    const k = yr + '_' + q;
                    const stored = savedDesoc['desoc_' + k];
                    const hasStored = stored !== undefined && stored !== null && stored !== '' && Number(stored) > 0;
                    const hasDef = defaultsDesoc[k] !== undefined;
                    if (hasStored || hasDef) {
                        const val = stored !== undefined && stored !== null && stored !== '' ? Number(stored) : defaultsDesoc[k];
                        if (val > 0 || hasDef) {
                            labelsDesoc.push([String(yr), romanos[q - 1]]);
                            valsDesoc.push(val);
                            bgDesoc.push(coloresDesoc[idx % coloresDesoc.length]);
                        }
                    }
                }
            });

            chartIngresoDesocupacion = new Chart(ctx2.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labelsDesoc,
                    datasets: [{
                        label: 'Tasa de desocupación (%)',
                        data: valsDesoc,
                        backgroundColor: bgDesoc,
                        borderRadius: 6,
                        borderWidth: 1.5,
                        borderColor: '#ffffff',
                        barPercentage: 0.65
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    const l = items[0].label;
                                    return Array.isArray(l) ? ('Año ' + l[0] + ' · Trimestre ' + l[1]) : l;
                                },
                                label: function(c) {
                                    return ' ' + Number(c.raw).toFixed(2) + '%';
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
                            font: { weight: 'bold', size: 9 },
                            formatter: function(v) {
                                return v != null ? Number(v).toFixed(2) + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 2.3,
                            title: {
                                display: true,
                                text: 'Tasa de desocupación (% de la PEA)',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val + '%'; }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 8.5, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 0,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 3. POSICIÓN EN LA OCUPACIÓN DE LAS MUJERES TRABAJADORAS EN OAXACA (Ventana de 4 años, 8 barras)
        if (chartIngresoOcupacion) {
            chartIngresoOcupacion.destroy();
            chartIngresoOcupacion = null;
        }

        const ctxIngOcup = document.getElementById('canvasIngresoOcupacion');
        if (ctxIngOcup) {
            try {
                if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
                    const existing = Chart.getChart(ctxIngOcup);
                    if (existing) existing.destroy();
                }

                let savedIng = {};
                try {
                    const rawIng = leerDatoServidor('gesmujer_ingreso_datos');
                    if (rawIng) savedIng = JSON.parse(rawIng);
                } catch(e) {}
                let savedVio = {};
                try {
                    const rawVio = leerDatoServidor('gesmujer_violencia_datos');
                    if (rawVio) savedVio = JSON.parse(rawVio);
                } catch(e) {}

                const anios = (Array.isArray(savedIng.ocup_anios) && savedIng.ocup_anios.length > 0)
                    ? savedIng.ocup_anios.slice(-4)
                    : [2006, 2011, 2016, 2021];

                const defaultsAsal = { 2006: 39.9, 2011: 50.5, 2016: 60.9, 2021: 50.8 };
                const defaultsInf = { 2006: 60.1, 2011: 49.3, 2016: 39.1, 2021: 49.2 };

                const dataAsal = anios.map(yr => {
                    if (savedIng['ing_ocu_asalariada_' + yr] !== undefined) return Number(savedIng['ing_ocu_asalariada_' + yr]);
                    if (savedVio['violencia_asalariada_' + yr] !== undefined) return Number(savedVio['violencia_asalariada_' + yr]);
                    return defaultsAsal[yr] ?? 0;
                });

                const dataInf = anios.map(yr => {
                    if (savedIng['ing_ocu_informal_' + yr] !== undefined) return Number(savedIng['ing_ocu_informal_' + yr]);
                    if (savedVio['violencia_informal_' + yr] !== undefined) return Number(savedVio['violencia_informal_' + yr]);
                    return defaultsInf[yr] ?? 0;
                });

                const kpiIngOcup = document.getElementById('kpiIngresoOcupacion');
                if (kpiIngOcup && dataAsal.length > 0) {
                    kpiIngOcup.textContent = dataAsal[dataAsal.length - 1].toFixed(1) + '%';
                }

                chartIngresoOcupacion = new Chart(ctxIngOcup.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: anios.map(String),
                        datasets: [
                            {
                                label: 'Empleada, obrera o jornalera (Asalariada)',
                                data: dataAsal,
                                backgroundColor: '#2e7d32',
                                borderRadius: 5,
                                borderWidth: 1,
                                borderColor: '#ffffff',
                                minBarLength: 12,
                                barPercentage: 0.65,
                                categoryPercentage: 0.75
                            },
                            {
                                label: 'Por cuenta propia, patrona o trabajó sin pago (Informal)',
                                data: dataInf,
                                backgroundColor: '#00897b',
                                borderRadius: 5,
                                borderWidth: 1,
                                borderColor: '#ffffff',
                                minBarLength: 12,
                                barPercentage: 0.65,
                                categoryPercentage: 0.75
                            }
                        ]
                    },
                    options: {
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
                                    label: function(c) {
                                        return ' ' + c.dataset.label + ': ' + Number(c.raw).toFixed(1) + '%';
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
                                formatter: function(v) {
                                    return v != null ? Number(v).toFixed(1) + '%' : '';
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 75,
                                title: {
                                    display: true,
                                    text: 'Porcentaje (%)',
                                    color: '#666',
                                    font: { size: 10.5, weight: '500' }
                                },
                                ticks: {
                                    font: { size: 10 },
                                    callback: function(val) { return val + '%'; }
                                },
                                grid: { color: 'rgba(0,0,0,0.05)' }
                            },
                            x: {
                                ticks: {
                                    font: { size: 11, weight: 'bold' },
                                    color: '#4a154b',
                                    autoSkip: false,
                                    maxRotation: 0,
                                    minRotation: 0
                                },
                                grid: { display: false }
                            }
                        }
                    }
                });
            } catch (err) {
                console.error('Error al inicializar gráfica de Ocupación en Ingreso:', err);
            }
        }
    }

    // RENDERIZADO DE LAS GRÁFICAS DE LENGUAS INDÍGENAS (INEGI)
    function renderizarLenguasINEGI() {
        if (chartLenguasMonolingues) { chartLenguasMonolingues.destroy(); chartLenguasMonolingues = null; }
        if (chartLenguasCondicion) { chartLenguasCondicion.destroy(); chartLenguasCondicion = null; }
        if (chartLenguasAutoadscripcion) { chartLenguasAutoadscripcion.destroy(); chartLenguasAutoadscripcion = null; }
        if (chartLenguasComprension) { chartLenguasComprension.destroy(); chartLenguasComprension = null; }

        let saved = {};
        try {
            const raw = leerDatoServidor('gesmujer_lenguas_datos');
            if (raw) saved = JSON.parse(raw);
        } catch(e) {}

        // 1. Población de 3 años y más hablante de lengua indígena que no habla español 
        const ctx0 = document.getElementById('canvasLenguasMonolingues');
        if (ctx0) {
            const anios = (Array.isArray(saved.mono_anios) && saved.mono_anios.length > 0)
                ? saved.mono_anios.slice(-4)
                : [2010, 2020];

            const defaultVals = { 2010: 128050, 2020: 87809 };
            const dataVals = anios.map(yr => {
                if (saved['lenguas_mono_' + yr] !== undefined) return Number(saved['lenguas_mono_' + yr]);
                if (saved['lenguas_monolingues_' + yr] !== undefined) return Number(saved['lenguas_monolingues_' + yr]);
                return defaultVals[yr] ?? 0;
            });

            const palette = ['#7b1fa2', '#ab47bc', '#00897b', '#26a69a'];
            const bgColors = anios.map((_, i) => palette[i % palette.length]);

            chartLenguasMonolingues = new Chart(ctx0.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: anios.map(String),
                    datasets: [{
                        label: 'Población que no habla español',
                        data: dataVals,
                        backgroundColor: bgColors,
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.45
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + Number(c.raw).toLocaleString('es-MX');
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
                            font: { weight: 'bold', size: 10.5 },
                            formatter: function(v) {
                                return v != null ? Number(v).toLocaleString('es-MX') : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return Number(val).toLocaleString('es-MX'); }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 11, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 0,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 2. Población de 3 años y más según condición de habla indígena 
        const ctx1 = document.getElementById('canvasLenguasCondicion');
        if (ctx1) {
            const condSi = saved['lenguas_cond_si'] !== undefined ? Number(saved['lenguas_cond_si']) : 29.39;
            const condNo = saved['lenguas_cond_no'] !== undefined ? Number(saved['lenguas_cond_no']) : 70.29;
            const condNoesp = saved['lenguas_cond_noesp'] !== undefined ? Number(saved['lenguas_cond_noesp']) : 0.32;

            chartLenguasCondicion = new Chart(ctx1.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Habla lengua indígena', 'No habla lengua indígena', 'No especificado'],
                    datasets: [{
                        label: 'Valor porcentual (%)',
                        data: [condSi, condNo, condNoesp],
                        backgroundColor: ['#00897b', '#48b5c4', '#b0bec5'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        barPercentage: 0.55
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + c.raw + '%';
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
                            formatter: function(v) {
                                return v != null ? v + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 85,
                            title: {
                                display: true,
                                text: 'Valor porcentual (%)',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val + '%'; }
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
                }
            });
        }

        // 3. Autoadscripción indígena en mujeres según condición de habla 
        const ctx2 = document.getElementById('canvasLenguasAutoadscripcion');
        if (ctx2) {
            const autoHablaSi = saved['lenguas_auto_habla_si'] !== undefined ? Number(saved['lenguas_auto_habla_si']) : 97.76;
            const autoHablaNo = saved['lenguas_auto_habla_no'] !== undefined ? Number(saved['lenguas_auto_habla_no']) : 2.13;
            const autoHablaNoesp = saved['lenguas_auto_habla_noesp'] !== undefined ? Number(saved['lenguas_auto_habla_noesp']) : 0.11;

            const autoNoHablaSi = saved['lenguas_auto_nohabla_si'] !== undefined ? Number(saved['lenguas_auto_nohabla_si']) : 56.52;
            const autoNoHablaNo = saved['lenguas_auto_nohabla_no'] !== undefined ? Number(saved['lenguas_auto_nohabla_no']) : 43.17;
            const autoNoHablaNoesp = saved['lenguas_auto_nohabla_noesp'] !== undefined ? Number(saved['lenguas_auto_nohabla_noesp']) : 0.32;

            const autoNoespSi = saved['lenguas_auto_noesp_si'] !== undefined ? Number(saved['lenguas_auto_noesp_si']) : 4.72;
            const autoNoespNo = saved['lenguas_auto_noesp_no'] !== undefined ? Number(saved['lenguas_auto_noesp_no']) : 8.04;
            const autoNoespNoesp = saved['lenguas_auto_noesp_noesp'] !== undefined ? Number(saved['lenguas_auto_noesp_noesp']) : 87.24;

            const kpiAutoTotal = document.getElementById('kpiLenguasAutoTotal');
            if (kpiAutoTotal) kpiAutoTotal.textContent = autoHablaSi.toFixed(2);

            chartLenguasAutoadscripcion = new Chart(ctx2.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Habla lengua indígena', 'No habla lengua indígena', 'No especificado'],
                    datasets: [
                        {
                            label: 'Se considera indígena',
                            data: [autoHablaSi, autoNoHablaSi, autoNoespSi],
                            backgroundColor: '#7b1fa2',
                            borderRadius: 5,
                            borderWidth: 1,
                            borderColor: '#ffffff',
                            minBarLength: 14,
                            barPercentage: 0.72,
                            categoryPercentage: 0.82
                        },
                        {
                            label: 'No se considera indígena',
                            data: [autoHablaNo, autoNoHablaNo, autoNoespNo],
                            backgroundColor: '#00897b',
                            borderRadius: 5,
                            borderWidth: 1,
                            borderColor: '#ffffff',
                            minBarLength: 14,
                            barPercentage: 0.72,
                            categoryPercentage: 0.82
                        },
                        {
                            label: 'No especificado',
                            data: [autoHablaNoesp, autoNoHablaNoesp, autoNoespNoesp],
                            backgroundColor: '#546e7a',
                            borderRadius: 5,
                            borderWidth: 1,
                            borderColor: '#ffffff',
                            minBarLength: 14,
                            barPercentage: 0.72,
                            categoryPercentage: 0.82
                        }
                    ]
                },
                options: {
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
                                label: function(c) {
                                    return ' ' + Number(c.raw).toFixed(2) + '%';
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
                            formatter: function(v) {
                                return v != null ? Number(v).toFixed(2) + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 112,
                            title: {
                                display: true,
                                text: 'Porcentaje (%)',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val <= 100 ? val + '%' : ''; }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            ticks: {
                                font: { size: 11, weight: 'bold' },
                                color: '#4a154b',
                                autoSkip: false,
                                maxRotation: 0,
                                minRotation: 0
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 4. Condición de comprensión de lengua indígena en mujeres no hablantes 
        const ctx3 = document.getElementById('canvasLenguasComprension');
        if (ctx3) {
            const compEntiende = saved['lenguas_comp_entiende'] !== undefined ? Number(saved['lenguas_comp_entiende']) : 9.76;
            const compNoentiende = saved['lenguas_comp_noentiende'] !== undefined ? Number(saved['lenguas_comp_noentiende']) : 89.79;
            const compNoesp = saved['lenguas_comp_noesp'] !== undefined ? Number(saved['lenguas_comp_noesp']) : 0.45;

            const kpiCompTotal = document.getElementById('kpiLenguasCompTotal');
            if (kpiCompTotal) kpiCompTotal.textContent = compEntiende.toFixed(2);

            chartLenguasComprension = new Chart(ctx3.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Entiende lengua indígena', 'No entiende lengua indígena', 'No especificado'],
                    datasets: [{
                        label: 'Valor',
                        data: [compEntiende, compNoentiende, compNoesp],
                        backgroundColor: ['#00897b', '#7b1fa2', '#546e7a'],
                        borderRadius: 6,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        minBarLength: 14,
                        barPercentage: 0.55
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + Number(c.raw).toFixed(2) + '%';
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
                            formatter: function(v) {
                                return v != null ? Number(v).toFixed(2) + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 105,
                            title: {
                                display: true,
                                text: 'Porcentaje (%)',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val <= 100 ? val + '%' : ''; }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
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
                }
            });
        }    }


    // ABRIR MODAL TEMÁTICO

    // RENDERIZADO DE LAS GRÁFICAS DE VIOLENCIA 
    function renderizarViolenciaINEGI() {
        if (chartViolenciaFamiliar) { chartViolenciaFamiliar.destroy(); chartViolenciaFamiliar = null; }

        let saved = {};
        try {
            const raw = leerDatoServidor('gesmujer_violencia_datos');
            if (raw) saved = JSON.parse(raw);
        } catch(e) {}

        const paletteAnios = ['#c2185b', '#7b1fa2', '#00897b', '#e65100'];

        // 1. PREVALENCIA POR TIPO DE VIOLENCIA EN EL ÁMBITO FAMILIAR 
        const ctx0 = document.getElementById('canvasViolenciaFamiliar');
        if (ctx0) {
            const famAnios = (Array.isArray(saved.fam_anios) && saved.fam_anios.length > 0)
                ? saved.fam_anios.slice(-4)
                : [2006, 2016, 2021];

            const famDefaults = {
                2006: { psico: 15.8, econ: 0.8, fisica: 2.7, total: 16.3 },
                2016: { psico: 8.7, econ: 4.1, fisica: 2.9, total: 11.3 },
                2021: { psico: 9.8, econ: 2.8, fisica: 2.7, total: 12.0 }
            };

            const datasetsFam = famAnios.map((yr, idx) => {
                const p = saved['violencia_psico_' + yr] !== undefined ? Number(saved['violencia_psico_' + yr]) : (famDefaults[yr]?.psico ?? 0);
                const e = saved['violencia_econ_' + yr] !== undefined ? Number(saved['violencia_econ_' + yr]) : (famDefaults[yr]?.econ ?? 0);
                const f = saved['violencia_fisica_' + yr] !== undefined ? Number(saved['violencia_fisica_' + yr]) : (famDefaults[yr]?.fisica ?? 0);
                const t = saved['violencia_total_' + yr] !== undefined ? Number(saved['violencia_total_' + yr]) : (famDefaults[yr]?.total ?? 0);
                return {
                    label: 'Año ' + yr,
                    data: [p, e, f, t],
                    backgroundColor: paletteAnios[idx % paletteAnios.length],
                    borderRadius: 5,
                    borderWidth: 1,
                    borderColor: '#ffffff',
                    minBarLength: 12,
                    barPercentage: 0.72,
                    categoryPercentage: 0.82
                };
            });

            const kpiTot = document.getElementById('kpiViolenciaTotal');
            if (kpiTot && famAnios.length > 0) {
                const ultFamYr = famAnios[famAnios.length - 1];
                const valTot = saved['violencia_total_' + ultFamYr] !== undefined ? Number(saved['violencia_total_' + ultFamYr]) : (famDefaults[ultFamYr]?.total ?? 12.0);
                kpiTot.textContent = valTot.toFixed(1);
            }

            chartViolenciaFamiliar = new Chart(ctx0.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Violencia Psicológica', 'Violencia Económica ', 'Violencia Física', 'Violencia Familiar'],
                    datasets: datasetsFam
                },
                options: {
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
                                label: function(c) {
                                    return ' ' + c.dataset.label + ': ' + Number(c.raw).toFixed(1);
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
                            formatter: function(v) {
                                return v != null ? Number(v).toFixed(1) : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 20,
                            title: {
                                display: true,
                                text: 'Prevalencia',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val; }
                            },
                            grid: { color: 'rgba(0,0,0,0.05)' }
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
                }
            });
        }

        // 2. DEFUNCIONES POR CAUSAS EXTERNAS EN MUJERES
        if (chartViolenciaDefunciones) { chartViolenciaDefunciones.destroy(); chartViolenciaDefunciones = null; }

        const ctxDef = document.getElementById('canvasViolenciaDefunciones');
        if (ctxDef) {
            try {
                if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
                    const exDef = Chart.getChart(ctxDef);
                    if (exDef) exDef.destroy();
                }

                const defAnios = (Array.isArray(saved.def_anios) && saved.def_anios.length > 0)
                    ? saved.def_anios.slice(-4)
                    : [2022, 2023, 2024];

                const defDefaults = {
                    2022: { suicidio: 32, homicidio: 123, accidentes: 414 },
                    2023: { suicidio: 42, homicidio: 95, accidentes: 461 },
                    2024: { suicidio: 33, homicidio: 93, accidentes: 443 }
                };

                const datasetsDef = defAnios.map((yr, idx) => {
                    const s = saved['violencia_suicidio_' + yr] !== undefined ? Number(saved['violencia_suicidio_' + yr]) : (defDefaults[yr]?.suicidio ?? 0);
                    const h = saved['violencia_homicidio_' + yr] !== undefined ? Number(saved['violencia_homicidio_' + yr]) : (defDefaults[yr]?.homicidio ?? 0);
                    const a = saved['violencia_accidentes_' + yr] !== undefined ? Number(saved['violencia_accidentes_' + yr]) : (defDefaults[yr]?.accidentes ?? 0);
                    return {
                        label: 'Año ' + yr,
                        data: [s, h, a],
                        backgroundColor: paletteAnios[idx % paletteAnios.length],
                        borderRadius: 5,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        minBarLength: 12,
                        barPercentage: 0.72,
                        categoryPercentage: 0.82
                    };
                });

                const kpiDef = document.getElementById('kpiViolenciaHomicidios');
                if (kpiDef && defAnios.length > 0) {
                    const ultDefYr = defAnios[defAnios.length - 1];
                    const valHomi = saved['violencia_homicidio_' + ultDefYr] !== undefined ? Number(saved['violencia_homicidio_' + ultDefYr]) : (defDefaults[ultDefYr]?.homicidio ?? 93);
                    kpiDef.textContent = valHomi.toLocaleString('es-MX');
                }

                chartViolenciaDefunciones = new Chart(ctxDef.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['Defunciones por Suicidio', 'Defunciones por Homicidio', 'Defunciones por Causas Accidentales'],
                        datasets: datasetsDef
                    },
                    options: {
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
                                    label: function(c) {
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
                                formatter: function(v) {
                                    return v != null ? Number(v).toLocaleString('es-MX') : '';
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 520,
                                title: {
                                    display: true,
                                    text: 'Número de defunciones',
                                    color: '#666',
                                    font: { size: 10.5, weight: '500' }
                                },
                                ticks: {
                                    font: { size: 10 },
                                    callback: function(val) { return Number(val).toLocaleString('es-MX'); }
                                },
                                grid: { color: 'rgba(0,0,0,0.05)' }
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
                    }
                });
            } catch (err) {
                console.error('Error al renderizar canvasViolenciaDefunciones:', err);
            }
        }

        // 3. PREVALENCIA DE VIOLENCIA DURANTE LA INFANCIA 
        if (chartViolenciaInfancia) { chartViolenciaInfancia.destroy(); chartViolenciaInfancia = null; }

        const ctxInf = document.getElementById('canvasViolenciaInfancia');
        if (ctxInf) {
            try {
                if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
                    const exInf = Chart.getChart(ctxInf);
                    if (exInf) exInf.destroy();
                }

                const infAnios = (Array.isArray(saved.inf_anios) && saved.inf_anios.length > 0)
                    ? saved.inf_anios.slice(-4)
                    : [2016, 2021];

                const infDefaults = {
                    2016: { total: 44.9, psico: 24.2, fisica: 38.5, sexual: 7.3 },
                    2021: { total: 46.1, psico: 24.4, fisica: 38.9, sexual: 9.8 }
                };

                const datasetsInf = infAnios.map((yr, idx) => {
                    const tot = saved['violencia_infancia_total_' + yr] !== undefined ? Number(saved['violencia_infancia_total_' + yr]) : (infDefaults[yr]?.total ?? 0);
                    const psi = saved['violencia_infancia_psico_' + yr] !== undefined ? Number(saved['violencia_infancia_psico_' + yr]) : (infDefaults[yr]?.psico ?? 0);
                    const fis = saved['violencia_infancia_fisica_' + yr] !== undefined ? Number(saved['violencia_infancia_fisica_' + yr]) : (infDefaults[yr]?.fisica ?? 0);
                    const sex = saved['violencia_infancia_sexual_' + yr] !== undefined ? Number(saved['violencia_infancia_sexual_' + yr]) : (infDefaults[yr]?.sexual ?? 0);
                    return {
                        label: 'Año ' + yr,
                        data: [psi, fis, sex, tot],
                        backgroundColor: paletteAnios[idx % paletteAnios.length],
                        borderRadius: 5,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        minBarLength: 12,
                        barPercentage: 0.72,
                        categoryPercentage: 0.82
                    };
                });

                const kpiInf = document.getElementById('kpiViolenciaInfancia');
                if (kpiInf && infAnios.length > 0) {
                    const ultInfYr = infAnios[infAnios.length - 1];
                    const valInfTot = saved['violencia_infancia_total_' + ultInfYr] !== undefined ? Number(saved['violencia_infancia_total_' + ultInfYr]) : (infDefaults[ultInfYr]?.total ?? 46.1);
                    kpiInf.textContent = valInfTot.toFixed(1) + '%';
                }

                chartViolenciaInfancia = new Chart(ctxInf.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['Violencia Psicológica', 'Violencia Física', 'Violencia Sexual', 'Violencia en la  Infancia'],
                        datasets: datasetsInf
                    },
                    options: {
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
                                    label: function(c) {
                                        return ' ' + c.dataset.label + ': ' + Number(c.raw).toFixed(1) + '%';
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
                                formatter: function(v) {
                                    return v != null ? Number(v).toFixed(1) + '%' : '';
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 60,
                                title: {
                                    display: true,
                                    text: 'Porcentaje (%)',
                                    color: '#666',
                                    font: { size: 10.5, weight: '500' }
                                },
                                ticks: {
                                    font: { size: 10 },
                                    callback: function(val) { return val + '%'; }
                                },
                                grid: { color: 'rgba(0,0,0,0.05)' }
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
                    }
                });
            } catch (err) {
                console.error('Error al renderizar canvasViolenciaInfancia:', err);
            }
        }

        // 4. PREVALENCIA TOTAL DE VIOLENCIA A LO LARGO DE LA VIDA 
        if (chartViolenciaVida) { chartViolenciaVida.destroy(); chartViolenciaVida = null; }

        const ctxVida = document.getElementById('canvasViolenciaVida');
        if (ctxVida) {
            try {
                if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
                    const exVida = Chart.getChart(ctxVida);
                    if (exVida) exVida.destroy();
                }

                const vidaAnios = (Array.isArray(saved.vida_anios) && saved.vida_anios.length > 0)
                    ? saved.vida_anios.slice(-4)
                    : [2006, 2011, 2016, 2021];

                const vidaDefaults = { 2006: 61.2, 2011: 55.7, 2016: 63.7, 2021: 67.1 };
                const dataVida = vidaAnios.map(yr => {
                    return saved['violencia_vida_' + yr] !== undefined ? Number(saved['violencia_vida_' + yr]) : (vidaDefaults[yr] ?? 0);
                });

                // Colores diferentes por cada barra de año según requerimiento exacto
                const coloresPorAnio = ['#7b1fa2', '#00897b', '#c2185b', '#e65100'];
                const bgColoresVida = vidaAnios.map((_, i) => coloresPorAnio[i % coloresPorAnio.length]);

                chartViolenciaVida = new Chart(ctxVida.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: vidaAnios.map(yr => 'Año ' + yr),
                        datasets: [
                            {
                                label: 'Prevalencia Total en Oaxaca (%)',
                                data: dataVida,
                                backgroundColor: bgColoresVida,
                                borderRadius: 6,
                                borderWidth: 1,
                                borderColor: '#ffffff',
                                barPercentage: 0.55
                            }
                        ]
                    },
                    options: {
                        animation: false,
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: { top: 28, bottom: 5, left: 5, right: 10 }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(c) {
                                        return ' ' + Number(c.raw).toFixed(1) + '%';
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
                                font: { weight: 'bold', size: 11 },
                                formatter: function(v) {
                                    return v != null ? Number(v).toFixed(1) + '%' : '';
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 80,
                                title: {
                                    display: true,
                                    text: 'Porcentaje (%)',
                                    color: '#666',
                                    font: { size: 10.5, weight: '500' }
                                },
                                ticks: {
                                    font: { size: 10 },
                                    callback: function(val) { return val + '%'; }
                                },
                                grid: { color: 'rgba(0,0,0,0.05)' }
                            },
                            x: {
                                ticks: {
                                    font: { size: 11, weight: 'bold' },
                                    color: '#4a154b',
                                    autoSkip: false,
                                    maxRotation: 0,
                                    minRotation: 0
                                },
                                grid: { display: false }
                            }
                        }
                    }
                });
            } catch (err) {
                console.error('Error al renderizar canvasViolenciaVida:', err);
            }
        }
    }

    
    let chartCiberacosoPrincipal = null;
    let chartCiberacosoTipoPersona = null;
    let chartCiberacosoMedios = null;
    let chartCiberacosoEscolaridad = null;

    // RENDERIZADO DE GRÁFICA DE CIBERACOSO 
    function renderizarCiberacosoINEGI() {
        if (typeof Chart === 'undefined') return;

        if (chartCiberacosoPrincipal) {
            chartCiberacosoPrincipal.destroy();
            chartCiberacosoPrincipal = null;
        }

        const ctx = document.getElementById('canvasCiberacosoPrincipal');
        if (!ctx) return;

        try {
            if (typeof Chart.getChart === 'function') {
                const ex = Chart.getChart(ctx);
                if (ex) ex.destroy();
            }

            let saved = {};
            try {
                const raw = leerDatoServidor('gesmujer_ciberacoso_datos');
                if (raw) saved = JSON.parse(raw);
            } catch(e) {}

            const est = saved['ciber_estimacion'] !== undefined ? Number(saved['ciber_estimacion']) : 22.4;
            const inf = saved['ciber_lim_inf'] !== undefined ? Number(saved['ciber_lim_inf']) : 19.4;
            const sup = saved['ciber_lim_sup'] !== undefined ? Number(saved['ciber_lim_sup']) : 25.4;
            const cv  = saved['ciber_coef_var'] !== undefined ? Number(saved['ciber_coef_var']) : 8.1;
            const err = saved['ciber_error_std'] !== undefined ? Number(saved['ciber_error_std']) : 1.8;

            const kpiEst = document.getElementById('kpiCiberacosoEstimacion');
            if (kpiEst) kpiEst.textContent = est.toFixed(1) + '%';
            const kpiRango = document.getElementById('kpiCiberacosoRango');
            if (kpiRango) kpiRango.textContent = inf.toFixed(1) + '% - ' + sup.toFixed(1) + '%';

            const labels = [
                ['Estimaciones', 'puntuales'],
                ['Límite', 'inferior'],
                ['Límite', 'superior'],
                ['Coeficiente', 'de variación'],
                ['Error', 'estándar']
            ];
            const dataVals = [est, inf, sup, cv, err];
            const colores = [
                '#d81b60', 
                '#7b1fa2', 
                '#ad1457', 
                '#00897b', 
                '#e65100'  
            ];

            chartCiberacosoPrincipal = new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Porcentaje (%)',
                        data: dataVals,
                        backgroundColor: colores,
                        borderRadius: 6,
                        borderWidth: 1.5,
                        borderColor: '#ffffff',
                        minBarLength: 12,
                        barPercentage: 0.55
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 32, bottom: 5, left: 5, right: 10 }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    const l = items[0].label;
                                    return Array.isArray(l) ? l.join(' ') : l;
                                },
                                label: function(c) {
                                    return ' ' + Number(c.raw).toFixed(1) + '%';
                                }
                            }
                        },
                        datalabels: {
                            display: true,
                            anchor: 'end',
                            align: 'top',
                            clip: false,
                            offset: 5,
                            color: '#263238',
                            font: { weight: 'bold', size: 12 },
                            formatter: function(v) {
                                return v != null ? Number(v).toFixed(1) + '%' : '';
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 30,
                            title: {
                                display: true,
                                text: 'Porcentaje (%)',
                                color: '#666',
                                font: { size: 10.5, weight: '500' }
                            },
                            ticks: {
                                font: { size: 10 },
                                callback: function(val) { return val + '%'; }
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
                }
            });
        } catch(err) {
            console.error('Error al renderizar canvasCiberacosoPrincipal:', err);
        }

        
        // 2. RENDERIZADO DE GRÁFICA 2: TIPO DE PERSONA (CUADRO 1.27)
        
        const ctxTipo = document.getElementById('canvasCiberacosoTipoPersona');
        if (ctxTipo) {
            try {
                if (chartCiberacosoTipoPersona) {
                    chartCiberacosoTipoPersona.destroy();
                    chartCiberacosoTipoPersona = null;
                }
                if (typeof Chart.getChart === 'function') {
                    const exTipo = Chart.getChart(ctxTipo);
                    if (exTipo) exTipo.destroy();
                }

                let saved = {};
                try {
                    const raw = leerDatoServidor('gesmujer_ciberacoso_datos');
                    if (raw) saved = JSON.parse(raw);
                } catch(e) {}

                const pDesc = saved['ciber_tipo_desconocidas_pct'] !== undefined ? Number(saved['ciber_tipo_desconocidas_pct']) : 62.3;
                const aDesc = saved['ciber_tipo_desconocidas_abs'] !== undefined ? Number(saved['ciber_tipo_desconocidas_abs']) : 200855;
                const pCono = saved['ciber_tipo_conocidas_pct'] !== undefined ? Number(saved['ciber_tipo_conocidas_pct']) : 30.1;
                const aCono = saved['ciber_tipo_conocidas_abs'] !== undefined ? Number(saved['ciber_tipo_conocidas_abs']) : 97010;
                const pAmbos = saved['ciber_tipo_ambas_pct'] !== undefined ? Number(saved['ciber_tipo_ambas_pct']) : 7.5;
                const aAmbos = saved['ciber_tipo_ambas_abs'] !== undefined ? Number(saved['ciber_tipo_ambas_abs']) : 24312;

                const labelsTipo = [
                    ['Solo', 'desconocidas(os)'],
                    ['Solo', 'conocidas(os)'],
                    ['Conocidas(os) y', 'desconocidas(os)']
                ];
                const dataTipoVals = [pDesc, pCono, pAmbos];
                const dataTipoAbs  = [aDesc, aCono, aAmbos];
                const coloresTipo = [
                    '#d81b60', // Solo desconocidas(os)
                    '#8e24aa', // Solo conocidas(os)
                    '#e65100'  // Conocidas(os) y desconocidas(os)
                ];

                chartCiberacosoTipoPersona = new Chart(ctxTipo.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labelsTipo,
                        datasets: [{
                            label: 'Porcentaje (%)',
                            data: dataTipoVals,
                            backgroundColor: coloresTipo,
                            borderRadius: 6,
                            borderWidth: 1.5,
                            borderColor: '#ffffff',
                            minBarLength: 12,
                            barPercentage: 0.55
                        }]
                    },
                    options: {
                        animation: false,
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: { top: 32, bottom: 5, left: 5, right: 10 }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: function(items) {
                                        const l = items[0].label;
                                        return Array.isArray(l) ? l.join(' ') : l;
                                    },
                                    label: function(c) {
                                        return ' ' + Number(c.raw).toFixed(1) + '%';
                                    }
                                }
                            },
                            datalabels: {
                                display: true,
                                anchor: 'end',
                                align: 'top',
                                clip: false,
                                offset: 5,
                                color: '#263238',
                                font: { weight: 'bold', size: 12 },
                                formatter: function(v) {
                                    return v != null ? Number(v).toFixed(1) + '%' : '';
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                suggestedMax: 70,
                                title: {
                                    display: true,
                                    text: 'Porcentaje (%)',
                                    color: '#666',
                                    font: { size: 10.5, weight: '500' }
                                },
                                ticks: {
                                    font: { size: 10 },
                                    callback: function(val) { return val + '%'; }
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
                    }
                });
            } catch (err2) {
                console.error('Error al renderizar canvasCiberacosoTipoPersona:', err2);
            }
        }

        
        // 3. RENDERIZADO DE GRÁFICA 3: SITUACIONES Y MEDIO DIGITAL
       
        const ctxMedios = document.getElementById('canvasCiberacosoMedios');
        if (ctxMedios) {
            try {
                if (chartCiberacosoMedios) {
                    chartCiberacosoMedios.destroy();
                    chartCiberacosoMedios = null;
                }
                if (typeof Chart.getChart === 'function') {
                    const exMedios = Chart.getChart(ctxMedios);
                    if (exMedios) exMedios.destroy();
                }

                let saved = {};
                try {
                    const raw = leerDatoServidor('gesmujer_ciberacoso_datos');
                    if (raw) saved = JSON.parse(raw);
                } catch(e) {}

                const situacionesCiberacosoNombres = [
                    'Mensajes ofensivos',
                    'Llamadas ofensivas',
                    'Críticas por apariencia o clase social',
                    'Suplantación de identidad',
                    'Contacto mediante identidades falsas',
                    'Rastreo de cuentas o sitios web',
                    'Provocaciones para reaccionar de forma negativa',
                    'Insinuaciones o propuestas sexuales',
                    'Recibir contenido sexual',
                    'Publicar o vender imágenes o videos de contenido sexual',
                    'Publicar y/o enviar información personal, fotos o videos',
                    'Amenazar con publicar información personal, audios o videos para extorsionar',
                    'Otra situación'
                ];

                const situacionesMedios = [
                    'WhatsApp',
                    'Llamadas de teléfono celular',
                    'Facebook',
                    'Facebook',
                    'Llamadas de teléfono celular',
                    'WhatsApp',
                    'Llamadas de teléfono celular',
                    'Facebook',
                    'Facebook',
                    'Facebook',
                    'Facebook',
                    'Llamadas de teléfono celular',
                    'Llamadas de teléfono celular'
                ];

                const situacionesLabelsEje = [
                    ['Mensajes', 'ofensivos'],
                    ['Llamadas', 'ofensivas'],
                    ['Críticas', 'apariencia'],
                    ['Suplantación', 'identidad'],
                    ['Identidades', 'falsas'],
                    ['Rastreo', 'cuentas/web'],
                    ['Provocación', 'negativa'],
                    ['Insinuación', 'sexual'],
                    ['Contenido', 'sexual'],
                    ['Vender/publicar', 'video sexual'],
                    ['Publicar fotos', 'o videos'],
                    ['Amenaza con', 'extorsión'],
                    ['Otra', 'situación']
                ];

                const defaultsMedios = [45.3, 77.0, 45.2, 40.2, 50.2, 29.3, 33.8, 39.3, 40.9, 84.2, 83.0, 49.1, 71.4];
                const keysMedios = [
                    'ciber_sit_mensajes_ofensivos', 'ciber_sit_llamadas_ofensivas', 'ciber_sit_criticas_apariencia',
                    'ciber_sit_suplantacion', 'ciber_sit_identidades_falsas', 'ciber_sit_rastreo_cuentas',
                    'ciber_sit_provocaciones', 'ciber_sit_insinuaciones_sex', 'ciber_sit_contenido_sexual',
                    'ciber_sit_vender_sexual', 'ciber_sit_publicar_personal', 'ciber_sit_amenazar_extorsion',
                    'ciber_sit_otra_situacion'
                ];
                const dataValsMedios = keysMedios.map((k, idx) => (saved[k] !== undefined ? Number(saved[k]) : defaultsMedios[idx]));

                const coloresMedios = situacionesMedios.map(m => {
                    if (m === 'Facebook') return '#1877f2'; // Azul Facebook
                    if (m === 'WhatsApp') return '#25d366'; // Verde WhatsApp
                    return '#e65100'; // Naranja llamadas celular
                });

                chartCiberacosoMedios = new Chart(ctxMedios.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: situacionesLabelsEje,
                        datasets: [{
                            label: 'Porcentaje (%)',
                            data: dataValsMedios,
                            backgroundColor: coloresMedios,
                            borderRadius: 6,
                            borderWidth: 1.5,
                            borderColor: '#ffffff',
                            minBarLength: 10,
                            barPercentage: 0.72
                        }]
                    },
                    options: {
                        animation: false,
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: { top: 32, bottom: 5, left: 5, right: 10 }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: function(items) {
                                        const idx = items[0].dataIndex;
                                        return situacionesCiberacosoNombres[idx];
                                    },
                                    label: function(c) {
                                        const idx = c.dataIndex;
                                        return ' Porcentaje: ' + Number(c.raw).toFixed(1) + '%';
                                    },
                                    afterLabel: function(c) {
                                        const idx = c.dataIndex;
                                        return ' Medio digital más frecuente: ' + situacionesMedios[idx];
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
                                font: { weight: 'bold', size: 9.5 },
                                formatter: function(v) {
                                    return v != null ? Number(v).toFixed(1) + '%' : '';
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                suggestedMax: 95,
                                title: {
                                    display: true,
                                    text: 'Porcentaje (%)',
                                    color: '#666',
                                    font: { size: 10.5, weight: '500' }
                                },
                                ticks: {
                                    font: { size: 10 },
                                    callback: function(val) { return val + '%'; }
                                },
                                grid: { color: 'rgba(0,0,0,0.05)' }
                            },
                            x: {
                                ticks: {
                                    font: { size: 8.5, weight: 'bold' },
                                    color: '#4a154b',
                                    autoSkip: false,
                                    maxRotation: 45,
                                    minRotation: 25
                                },
                                grid: { display: false }
                            }
                        }
                    }
                });
            } catch (err3) {
                console.error('Error al renderizar canvasCiberacosoMedios:', err3);
            }
        }

        // 4. RENDERIZADO DE GRÁFICA 4: NIVEL DE ESCOLARIDAD 
      
        const ctxEsc = document.getElementById('canvasCiberacosoEscolaridad');
        if (ctxEsc) {
            try {
                if (chartCiberacosoEscolaridad) {
                    chartCiberacosoEscolaridad.destroy();
                    chartCiberacosoEscolaridad = null;
                }
                if (typeof Chart.getChart === 'function') {
                    const exEsc = Chart.getChart(ctxEsc);
                    if (exEsc) exEsc.destroy();
                }

                let saved = {};
                try {
                    const raw = leerDatoServidor('gesmujer_ciberacoso_datos');
                    if (raw) saved = JSON.parse(raw);
                } catch(e) {}

                const titulosCompletosEsc = [
                    'Mensajes ofensivos',
                    'Llamadas ofensivas',
                    'Críticas por apariencia o clase social',
                    'Suplantación de identidad',
                    'Contacto mediante identidades falsas',
                    'Rastreo de cuentas o sitios web',
                    'Provocaciones para reaccionar de forma negativa',
                    'Insinuaciones o propuestas sexuales',
                    'Recibir contenido sexual',
                    'Publicar o vender imágenes o videos de contenido sexual',
                    'Publicar y/o enviar información personal, fotos o videos',
                    'Amenazar con publicar información personal, audios o videos para extorsionar',
                    'Otra situación'
                ];

                const labelsEjeEsc = [
                    ['Mensajes', 'ofensivos'],
                    ['Llamadas', 'ofensivas'],
                    ['Críticas', 'apariencia'],
                    ['Suplantación', 'identidad'],
                    ['Identidades', 'falsas'],
                    ['Rastreo', 'cuentas/web'],
                    ['Provocación', 'negativa'],
                    ['Insinuaciones', 'sexuales'],
                    ['Contenido', 'sexual'],
                    ['Vender/publicar', 'video sexual'],
                    ['Publicar fotos', 'o videos'],
                    ['Amenaza', 'extorsión'],
                    ['Otra', 'situación']
                ];

                const defaultsBasica = [49.0, 44.3, 39.3, 39.5, 37.9, 37.8, 33.8, 25.8, 40.6, 30.0, 52.9, 45.7, 64.0];
                const defaultsMedia  = [27.2, 24.4, 16.8, 24.1, 25.7, 23.5, 27.5, 19.5, 23.9, 70.0, 9.9,  29.5, 28.6];
                const defaultsSuper  = [22.3, 27.8, 41.4, 36.4, 33.4, 36.5, 37.5, 54.7, 35.6, 0.0,  37.1, 21.2, 7.4];

                const keysBasica = [
                    'ciber_esc_mensajes_bas', 'ciber_esc_llamadas_bas', 'ciber_esc_criticas_bas',
                    'ciber_esc_suplantacion_bas', 'ciber_esc_identidades_bas', 'ciber_esc_rastreo_bas', 'ciber_esc_provocaciones_bas',
                    'ciber_esc_insinuaciones_bas', 'ciber_esc_contenido_bas', 'ciber_esc_vender_bas', 'ciber_esc_publicar_bas',
                    'ciber_esc_amenazar_bas', 'ciber_esc_otra_bas'
                ];
                const keysMedia = [
                    'ciber_esc_mensajes_med', 'ciber_esc_llamadas_med', 'ciber_esc_criticas_med',
                    'ciber_esc_suplantacion_med', 'ciber_esc_identidades_med', 'ciber_esc_rastreo_med', 'ciber_esc_provocaciones_med',
                    'ciber_esc_insinuaciones_med', 'ciber_esc_contenido_med', 'ciber_esc_vender_med', 'ciber_esc_publicar_med',
                    'ciber_esc_amenazar_med', 'ciber_esc_otra_med'
                ];
                const keysSuper = [
                    'ciber_esc_mensajes_sup', 'ciber_esc_llamadas_sup', 'ciber_esc_criticas_sup',
                    'ciber_esc_suplantacion_sup', 'ciber_esc_identidades_sup', 'ciber_esc_rastreo_sup', 'ciber_esc_provocaciones_sup',
                    'ciber_esc_insinuaciones_sup', 'ciber_esc_contenido_sup', 'ciber_esc_vender_sup', 'ciber_esc_publicar_sup',
                    'ciber_esc_amenazar_sup', 'ciber_esc_otra_sup'
                ];

                const dataValsBas = keysBasica.map((k, idx) => (saved[k] !== undefined ? Number(saved[k]) : defaultsBasica[idx]));
                const dataValsMed = keysMedia.map((k, idx) => (saved[k] !== undefined ? Number(saved[k]) : defaultsMedia[idx]));
                const dataValsSup = keysSuper.map((k, idx) => (saved[k] !== undefined ? Number(saved[k]) : defaultsSuper[idx]));

                const absolutosBas = [85975, 77769, 27137, 47019, 111225, 41853, 45973, 23883, 49491, 3243, 14550, 21167, 14614];
                const absolutosMed = [47753, 42835, 11584, 28616, 75426,  26025, 37331, 18051, 29104, 7557, 2726,  13664, 6542];
                const absolutosSup = [39161, 48760, 28588, 43313, 97809,  40369, 50978, 50698, 43373, 0,    10203, 9822,  1694];

                chartCiberacosoEscolaridad = new Chart(ctxEsc.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labelsEjeEsc,
                        datasets: [
                            {
                                label: 'Básica',
                                data: dataValsBas,
                                backgroundColor: '#1565c0',
                                borderRadius: 4,
                                borderWidth: 1,
                                borderColor: '#ffffff',
                                minBarLength: 4
                            },
                            {
                                label: 'Media Superior',
                                data: dataValsMed,
                                backgroundColor: '#f57c00',
                                borderRadius: 4,
                                borderWidth: 1,
                                borderColor: '#ffffff',
                                minBarLength: 4
                            },
                            {
                                label: 'Superior',
                                data: dataValsSup,
                                backgroundColor: '#7b1fa2',
                                borderRadius: 4,
                                borderWidth: 1,
                                borderColor: '#ffffff',
                                minBarLength: 4
                            }
                        ]
                    },
                    options: {
                        animation: false,
                        responsive: true,
                        maintainAspectRatio: false,
                        barPercentage: 0.85,
                        categoryPercentage: 0.82,
                        layout: {
                            padding: { top: 28, bottom: 5, left: 5, right: 10 }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: function(items) {
                                        const idx = items[0].dataIndex;
                                        return titulosCompletosEsc[idx];
                                    },
                                    label: function(c) {
                                        const dLabel = c.dataset.label;
                                        const pct = Number(c.raw).toFixed(1) + '%';
                                        return ' ' + dLabel + ': ' + pct;
                                    }
                                }
                            },
                            datalabels: {
                                display: true,
                                anchor: 'end',
                                align: 'top',
                                clip: false,
                                offset: 2,
                                color: '#263238',
                                font: { weight: 'bold', size: 7.5 },
                                formatter: function(v) {
                                    return v != null ? Number(v).toFixed(1) + '%' : '';
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                suggestedMax: 80,
                                title: {
                                    display: true,
                                    text: 'Porcentaje (%)',
                                    color: '#666',
                                    font: { size: 10.5, weight: '500' }
                                },
                                ticks: {
                                    font: { size: 10 },
                                    callback: function(val) { return val + '%'; }
                                },
                                grid: { color: 'rgba(0,0,0,0.05)' }
                            },
                            x: {
                                ticks: {
                                    font: { size: 8, weight: 'bold' },
                                    color: '#4a154b',
                                    autoSkip: false,
                                    maxRotation: 45,
                                    minRotation: 25
                                },
                                grid: { display: false }
                            }
                        }
                    }
                });
            } catch (err4) {
                console.error('Error al renderizar canvasCiberacosoEscolaridad:', err4);
            }
        }
    }

    function abrirModalTematico(nombreTema) {
        const data = datosTematicos[nombreTema];
        if (!data) { console.warn("No hay configuración: " + nombreTema); return; }

        const elTitulo = document.getElementById("modalTematicoLabel");
        const elSub = document.getElementById("modalTematicoSubtitulo");
        const elBadge = document.getElementById("modalTematicoBadge");
        const elIcono = document.getElementById("modalTematicoIcono");
        const elFuenteCorta = document.getElementById("modalTematicoFuenteCorta");
        const elPieFuente = document.getElementById("modalTematicoPieFuente");
        const footerTematico = document.getElementById("modalTematicoFooter");

        if (elTitulo) elTitulo.innerText = data.titulo || "";
        if (elSub) elSub.innerText = data.subtitulo || "";
        if (elBadge) elBadge.innerText = data.badge || "";
        if (elIcono) {
            elIcono.className = "fa-solid " + (data.icono || "fa-chart-pie");
            elIcono.style.color = data.iconoColor || "#c2185b";
        }
        if (elFuenteCorta) elFuenteCorta.innerText = data.fuenteCorta || "";
        if (elPieFuente) elPieFuente.innerHTML = data.pieFuente ? ('<i class="fa-solid fa-landmark text-secondary me-1"></i> ' + data.pieFuente) : "";

        const layoutSalud = document.getElementById("layoutTematicoSalud");
        const layoutEducacion = document.getElementById("layoutTematicoEducacion");
        const layoutVivienda = document.getElementById("layoutTematicoVivienda");
        const layoutIngreso = document.getElementById("layoutTematicoIngreso");
        const layoutLenguas = document.getElementById("layoutTematicoLenguas");
        const layoutViolencia = document.getElementById("layoutTematicoViolencia");
        const layoutCiberacoso = document.getElementById("layoutTematicoCiberacoso");
        const layoutSustentable = document.getElementById("layoutTematicoSustentable");
        const layoutStd = document.getElementById("layoutTematicoEstandar");

        if (layoutSalud) layoutSalud.classList.add("d-none");
        if (layoutEducacion) layoutEducacion.classList.add("d-none");
        if (layoutVivienda) layoutVivienda.classList.add("d-none");
        if (layoutIngreso) layoutIngreso.classList.add("d-none");
        if (layoutLenguas) layoutLenguas.classList.add("d-none");
        if (layoutViolencia) layoutViolencia.classList.add("d-none");
        if (layoutCiberacoso) layoutCiberacoso.classList.add("d-none");
        if (layoutSustentable) layoutSustentable.classList.add("d-none");
        if (layoutStd) layoutStd.classList.add("d-none");

        const esDimensionCISGES = ['atendidas', 'psicologia', 'juicios', 'feminicidios', 'talleres', 'proyectos'].indexOf(nombreTema) !== -1;

        if (nombreTema === 'salud') {
            if (layoutSalud) layoutSalud.classList.remove("d-none");
        } else if (nombreTema === 'educacion') {
            if (layoutEducacion) layoutEducacion.classList.remove("d-none");
        } else if (nombreTema === 'vivienda') {
            if (layoutVivienda) layoutVivienda.classList.remove("d-none");
        } else if (nombreTema === 'ingreso') {
            if (layoutIngreso) layoutIngreso.classList.remove("d-none");
        } else if (nombreTema === 'lenguas') {
            if (layoutLenguas) layoutLenguas.classList.remove("d-none");
        } else if (nombreTema === 'violencia') {
            if (layoutViolencia) layoutViolencia.classList.remove("d-none");
        } else if (nombreTema === 'ciberacoso') {
            if (layoutCiberacoso) layoutCiberacoso.classList.remove("d-none");
        } else if (nombreTema === 'sustentable') {
            if (layoutSustentable) layoutSustentable.classList.remove("d-none");
        } else if (esDimensionCISGES) {
            if (layoutStd) layoutStd.classList.remove("d-none");
        }

        if (footerTematico) {
            if (esDimensionCISGES) {
                footerTematico.classList.remove("modal-footer-salud-limpio");
            } else {
                footerTematico.classList.add("modal-footer-salud-limpio");
            }
        }

        const modalEl = document.getElementById("modalTematico");
        if (!modalEl) return;
        if (!modalTematicoBootstrap && typeof bootstrap !== 'undefined') {
            modalTematicoBootstrap = new bootstrap.Modal(modalEl);
        }
        if (modalTematicoBootstrap) {
            modalTematicoBootstrap.show();
            const esRecargaRapida = document.documentElement.classList.contains('recarga-modal-activa');
            const ejecutarRenderTema = function() {
                if (nombreTema === 'sustentable' && typeof renderizarSustentableSIODS === 'function') {
                    renderizarSustentableSIODS();
                } else if (nombreTema === 'ciberacoso' && typeof renderizarCiberacosoINEGI === 'function') {
                    renderizarCiberacosoINEGI();
                } else if (nombreTema === 'violencia' && typeof renderizarViolenciaINEGI === 'function') {
                    renderizarViolenciaINEGI();
                } else if (nombreTema === 'lenguas' && typeof renderizarLenguasINEGI === 'function') {
                    renderizarLenguasINEGI();
                } else if (nombreTema === 'ingreso' && typeof renderizarIngresoINEGI === 'function') {
                    renderizarIngresoINEGI();
                } else if (nombreTema === 'vivienda' && typeof renderizarViviendaINEGI === 'function') {
                    renderizarViviendaINEGI();
                } else if (nombreTema === 'educacion' && typeof renderizarEducacionINEGI === 'function') {
                    renderizarEducacionINEGI();
                } else if (nombreTema === 'salud' && typeof renderizarSaludINEGI === 'function') {
                    renderizarSaludINEGI();
                } else if (esDimensionCISGES) {
                    renderizarModalTematico(nombreTema, data);
                }
            };
            if (esRecargaRapida) {
                ejecutarRenderTema();
            } else {
                requestAnimationFrame(ejecutarRenderTema);
            }
        }
    }

    // MOSTRAR TEMA
    function mostrarTema(nombreTema, elemento) {
        window.temaActual = nombreTema;
        try {
            sessionStorage.setItem('plataforma_vista_activa', JSON.stringify({ tipo: 'tema', id: nombreTema }));
            history.replaceState(null, document.title, '#tema-' + nombreTema);
        } catch(e) {}
        document.querySelectorAll(".tema-card").forEach(card => {
            card.classList.remove("active");
            card.blur();
        });
        if (elemento) {
            elemento.classList.add("active");
            if (timerTarjetaActiva) clearTimeout(timerTarjetaActiva);
            timerTarjetaActiva = setTimeout(function() {
                if (elemento) { elemento.classList.remove("active"); elemento.blur(); }
            }, 1600);
        }
        if (datosTematicos[nombreTema]) {
            abrirModalTematico(nombreTema);
        } else {
            console.warn("La dimensión '" + nombreTema + "' no tiene configuración todavía.");
        }
    }

    // RENDERIZADO DE DESARROLLO SUSTENTABLE (SIODS · AGENDA 2030)
    function renderizarSustentableSIODS() {
        const url = 'https://agenda2030.mx/#/home';
        const iframe = document.getElementById('iframeSiodsPortal');
        if (iframe && (!iframe.src || iframe.src === 'about:blank' || iframe.src.indexOf('agenda2030.mx') === -1)) {
            iframe.src = url;
        }
    }

    // Limpiar cualquier caché previa de sincronización externa obsoleta
    try {
        sessionStorage.removeItem('gesmujer_cisges_cache_v1');
    } catch(e) {}

    window.datosTematicos = datosTematicos;
    window.abrirModalTematico = abrirModalTematico;
    window.mostrarTema = mostrarTema;
    window.renderizarSaludINEGI = typeof renderizarSaludINEGI === 'function' ? renderizarSaludINEGI : null;
    window.renderizarEducacionINEGI = typeof renderizarEducacionINEGI === 'function' ? renderizarEducacionINEGI : null;
    window.renderizarViviendaINEGI = typeof renderizarViviendaINEGI === 'function' ? renderizarViviendaINEGI : null;
    window.renderizarIngresoINEGI = renderizarIngresoINEGI;
    window.renderizarLenguasINEGI = renderizarLenguasINEGI;
    window.renderizarViolenciaINEGI = renderizarViolenciaINEGI;
    window.renderizarCiberacosoINEGI = renderizarCiberacosoINEGI;
    window.renderizarSustentableSIODS = renderizarSustentableSIODS;
})(window);