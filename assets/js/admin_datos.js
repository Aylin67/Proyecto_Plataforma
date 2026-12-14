(function(window) {
    'use strict';

    const STORAGE_KEY = 'gesmujer_plataforma_admin_datos_v2';
    const STORAGE_SNAPSHOT_KEY = 'gesmujer_admin_version_anterior';
    const STORAGE_FOTO_KEY = 'gesmujer_admin_foto';

    // Almacén en memoria sincronizado con MySQL (api/admin_auth.php + index.php) — sin usar localStorage para categorías
    function dbGet(clave) {
        return window.__GESMUJER_DB ? window.__GESMUJER_DB.get(clave) : null;
    }
    function dbSet(clave, val) {
        if (window.__GESMUJER_DB) window.__GESMUJER_DB.set(clave, val);
    }
    function dbRemove(clave) {
        if (window.__GESMUJER_DB) window.__GESMUJER_DB.remove(clave);
    }
    function dbGetPrev(clave) {
        return window.__GESMUJER_DB ? window.__GESMUJER_DB.getPrev(clave) : null;
    }
    function dbSetPrev(clave, val) {
        if (window.__GESMUJER_DB) window.__GESMUJER_DB.setPrev(clave, val);
    }
    function dbRemovePrev(clave) {
        if (window.__GESMUJER_DB) window.__GESMUJER_DB.removePrev(clave);
    }

    // DATOS DE FÁBRICA / BASELINE OFICIAL (INEGI Censo de Población y Vivienda )
    const DATOS_DEFAULT = {
        nacionalTotal: {
            id: 'nacional',
            claveGeo: 'MX-NAC',
            nombre: 'Estados Unidos Mexicanos (Total Nacional)',
            pob: 126014024,
            mujeres: 64540634,
            hombres: 61473390,
            tipo: 'nacional'
        },
        estados: [
            { id: 'aguascalientes',       claveGeo: 'MX-AGU', nombre: 'Aguascalientes',         lat: 21.8853, lng: -102.2916, pob: 1425607,  mujeres: 728924,  hombres: 696683  },
            { id: 'baja_california',      claveGeo: 'MX-BCN', nombre: 'Baja California',        lat: 30.8406, lng: -115.2838, pob: 3769020,  mujeres: 1868431, hombres: 1900589 },
            { id: 'baja_california_sur',  claveGeo: 'MX-BCS', nombre: 'Baja California Sur',    lat: 26.0444, lng: -111.6661, pob: 798447,   mujeres: 392568,  hombres: 405879  },
            { id: 'campeche',             claveGeo: 'MX-CAM', nombre: 'Campeche',               lat: 19.8301, lng: -90.5349,  pob: 928363,   mujeres: 471424,  hombres: 456939  },
            { id: 'chiapas',              claveGeo: 'MX-CHP', nombre: 'Chiapas',                lat: 16.7569, lng: -93.1292,  pob: 5543828,  mujeres: 2837881, hombres: 2705947 },
            { id: 'chihuahua',            claveGeo: 'MX-CHH', nombre: 'Chihuahua',              lat: 28.6330, lng: -106.0691, pob: 3741869,  mujeres: 1888047, hombres: 1853822 },
            { id: 'ciudad_de_mexico',     claveGeo: 'MX-CMX', nombre: 'Ciudad de México',       lat: 19.4326, lng: -99.1332,  pob: 9209944,  mujeres: 4805017, hombres: 4404927 },
            { id: 'coahuila',             claveGeo: 'MX-COA', nombre: 'Coahuila de Zaragoza',   lat: 27.0587, lng: -101.7068, pob: 3146771,  mujeres: 1583102, hombres: 1563669 },
            { id: 'colima',               claveGeo: 'MX-COL', nombre: 'Colima',                 lat: 19.2452, lng: -103.7241, pob: 731391,   mujeres: 370769,  hombres: 360622  },
            { id: 'durango',              claveGeo: 'MX-DUR', nombre: 'Durango',                lat: 24.0277, lng: -104.6532, pob: 1832650,  mujeres: 927784,  hombres: 904866  },
            { id: 'estado_de_mexico',     claveGeo: 'MX-MEX', nombre: 'Estado de México',       lat: 19.3553, lng: -99.6450,  pob: 16992418, mujeres: 8741123, hombres: 8251295 },
            { id: 'guanajuato',           claveGeo: 'MX-GUA', nombre: 'Guanajuato',             lat: 21.0190, lng: -101.2574, pob: 6166934,  mujeres: 3170480, hombres: 2996454 },
            { id: 'guerrero',             claveGeo: 'MX-GRO', nombre: 'Guerrero',               lat: 17.4392, lng: -99.5451,  pob: 3540685,  mujeres: 1840073, hombres: 1700612 },
            { id: 'hidalgo',              claveGeo: 'MX-HID', nombre: 'Hidalgo',                lat: 20.0911, lng: -98.7624,  pob: 3082841,  mujeres: 1601462, hombres: 1481379 },
            { id: 'jalisco',              claveGeo: 'MX-JAL', nombre: 'Jalisco',                lat: 20.6597, lng: -103.3496, pob: 8348151,  mujeres: 4249696, hombres: 4098455 },
            { id: 'michoacan',            claveGeo: 'MX-MIC', nombre: 'Michoacán de Ocampo',    lat: 19.5665, lng: -101.7068, pob: 5004980,  mujeres: 2575944, hombres: 2429036 },
            { id: 'morelos',              claveGeo: 'MX-MOR', nombre: 'Morelos',                lat: 18.6813, lng: -99.1013,  pob: 1971520,  mujeres: 1020673, hombres: 950847  },
            { id: 'nayarit',              claveGeo: 'MX-NAY', nombre: 'Nayarit',                lat: 21.7514, lng: -104.8455, pob: 1235456,  mujeres: 623178,  hombres: 612278  },
            { id: 'nuevo_leon',           claveGeo: 'MX-NLE', nombre: 'Nuevo León',             lat: 25.5922, lng: -99.9962,  pob: 5784442,  mujeres: 2893492, hombres: 2890950 },
            { id: 'oaxaca',               claveGeo: 'MX-OAX', nombre: 'Oaxaca',                 lat: 17.0732, lng: -96.7266,  pob: 4132148,  mujeres: 2157305, hombres: 1974843, tipo: 'oaxaca' },
            { id: 'puebla',               claveGeo: 'MX-PUE', nombre: 'Puebla',                 lat: 19.0414, lng: -98.2063,  pob: 6583278,  mujeres: 3423163, hombres: 3160115 },
            { id: 'queretaro',            claveGeo: 'MX-QUE', nombre: 'Querétaro',              lat: 20.5888, lng: -100.3899, pob: 2368467,  mujeres: 1211647, hombres: 1156820 },
            { id: 'quintana_roo',         claveGeo: 'MX-ROO', nombre: 'Quintana Roo',           lat: 19.1817, lng: -88.4791,  pob: 1857985,  mujeres: 921206,  hombres: 936779  },
            { id: 'san_luis_potosi',      claveGeo: 'MX-SLP', nombre: 'San Luis Potosí',        lat: 22.1565, lng: -100.9855, pob: 2822255,  mujeres: 1449804, hombres: 1372451 },
            { id: 'sinaloa',              claveGeo: 'MX-SIN', nombre: 'Sinaloa',                lat: 25.1721, lng: -107.4795, pob: 3026943,  mujeres: 1532128, hombres: 1494815 },
            { id: 'sonora',               claveGeo: 'MX-SON', nombre: 'Sonora',                 lat: 29.2972, lng: -110.3309, pob: 2944840,  mujeres: 1472643, hombres: 1472197 },
            { id: 'tabasco',              claveGeo: 'MX-TAB', nombre: 'Tabasco',                lat: 17.8409, lng: -92.6189,  pob: 2402598,  mujeres: 1228927, hombres: 1173671 },
            { id: 'tamaulipas',           claveGeo: 'MX-TAM', nombre: 'Tamaulipas',             lat: 24.2669, lng: -98.8363,  pob: 3527735,  mujeres: 1791595, hombres: 1736140 },
            { id: 'tlaxcala',             claveGeo: 'MX-TLA', nombre: 'Tlaxcala',               lat: 19.3182, lng: -98.2375,  pob: 1342977,  mujeres: 693083,  hombres: 649894  },
            { id: 'veracruz',             claveGeo: 'MX-VER', nombre: 'Veracruz',               lat: 19.1738, lng: -96.1342,  pob: 8060000,  mujeres: 4190000, hombres: 3870000 },
            { id: 'yucatan',              claveGeo: 'MX-YUC', nombre: 'Yucatán',                lat: 20.7099, lng: -89.0943,  pob: 2320898,  mujeres: 1180619, hombres: 1140279 },
            { id: 'zacatecas',            claveGeo: 'MX-ZAC', nombre: 'Zacatecas',              lat: 22.7709, lng: -102.5832, pob: 1622138,  mujeres: 831080,  hombres: 791058  }
        ],
        estatal: {
            id: 'oaxaca_estatal',
            nombre: 'Estado de Oaxaca',
            pob: 4132148,
            mujeres: 2157305,
            hombres: 1974843,
            titulo: 'POBLACIÓN TOTAL EN OAXACA',
            subtitulo: 'Censo de Población y Vivienda 2020 · INEGI'
        },
        regiones: [
            { id: 1, clave: 'REG-01', nombre: 'Valles Centrales',      lat: 17.0732, lng: -96.7266, pob: 1033884, mujeresHab: 549000, hombresHab: 484884, psic: 1147, juicios: 598, casos: 420 },
            { id: 2, clave: 'REG-02', nombre: 'Istmo de Tehuantepec',  lat: 16.4360, lng: -95.2400, pob: 622464,  mujeresHab: 322000, hombresHab: 300464, psic: 185,  juicios: 120, casos: 198 },
            { id: 3, clave: 'REG-03', nombre: 'Tuxtepec (Papaloapan)', lat: 18.1000, lng: -96.1000, pob: 492028,  mujeresHab: 257000, hombresHab: 235028, psic: 92,   juicios: 45,  casos: 99  },
            { id: 4, clave: 'REG-04', nombre: 'Costa',                 lat: 15.8500, lng: -96.3200, pob: 597975,  mujeresHab: 309000, hombresHab: 288975, psic: 148,  juicios: 74,  casos: 165 },
            { id: 5, clave: 'REG-05', nombre: 'Mixteca',               lat: 17.5000, lng: -97.5000, pob: 483163,  mujeresHab: 258000, hombresHab: 225163, psic: 142,  juicios: 82,  casos: 121 },
            { id: 6, clave: 'REG-06', nombre: 'Sierra Sur',            lat: 16.2000, lng: -96.5000, pob: 341202,  mujeresHab: 177000, hombresHab: 164202, psic: 74,   juicios: 38,  casos: 55  },
            { id: 7, clave: 'REG-07', nombre: 'Sierra Norte',          lat: 17.5000, lng: -96.3000, pob: 181048,  mujeresHab: 94000,  hombresHab: 87048,  psic: 37,   juicios: 18,  casos: 44  },
            { id: 8, clave: 'REG-08', nombre: 'Cañada',                lat: 17.8000, lng: -96.8000, pob: 179384,  mujeresHab: 93000,  hombresHab: 86384,  psic: 25,   juicios: 15,  casos: 33  }
        ]
    };

    // Objeto central de datos
    const AdminDatos = {
        _datos: null,
        _listeners: [],

        init: function() {
            this.cargar();
        },

        // Cargar datos desde el servidor (MySQL) con fallback al baseline original
        cargar: function() {
            try {
                const raw = dbGet(STORAGE_KEY);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (parsed && parsed.estados && parsed.estatal && parsed.regiones) {
                        if (!parsed.nacionalTotal) {
                            parsed.nacionalTotal = JSON.parse(JSON.stringify(DATOS_DEFAULT.nacionalTotal));
                        }
                        this._datos = parsed;
                        return;
                    }
                }
            } catch(e) {
                console.warn('Error al leer datos del servidor, usando configuración por defecto:', e);
            }
            this._datos = JSON.parse(JSON.stringify(DATOS_DEFAULT));
        },

        guardarEnStorage: function() {
            try {
                dbSet(STORAGE_KEY, JSON.stringify(this._datos));
            } catch(e) {
                console.error('Error al actualizar caché de datos:', e);
            }
            if (window.AdminDatosUI && typeof window.AdminDatosUI._sincronizarDatosServidor === 'function') {
                window.AdminDatosUI._sincronizarDatosServidor(STORAGE_KEY, 'save', this._datos);
            }
        },

        normalizarTexto: function(texto) {
            if (!texto) return '';
            return texto.toString()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        },

        onCambio: function(fn) {
            if (typeof fn === 'function') {
                this._listeners.push(fn);
            }
        },

        notificarCambio: function(tipo, detalle) {
            this.guardarEnStorage();
            this._listeners.forEach(fn => {
                try {
                    fn(tipo, detalle);
                } catch(err) {
                    console.error('Error en listener de sincronización:', err);
                }
            });
        },

       
        // MÉTODOS NIVEL NACIONAL Y ESTADOS
        // Aliases de conveniencia y compatibilidad
        obtenerEstados: function() {
            return this.getEstados();
        },
        obtenerEstado: function(id) {
            return this.getEstado(id);
        },
        obtenerNacional: function() {
            return this.getNacional();
        },
        obtenerEstatal: function() {
            return this.getEstatal();
        },
        actualizarEstado: function(id, data, muj, hom) {
            if (typeof data === 'number' || (data !== null && typeof data !== 'object')) {
                return this.guardarEstado(id, { pob: data, mujeres: muj, hombres: hom });
            }
            return this.guardarEstado(id, data);
        },
        actualizarEstatal: function(data, muj, hom) {
            if (typeof data === 'number' || (data !== null && typeof data !== 'object')) {
                return this.guardarEstatal({ pob: data, mujeres: muj, hombres: hom });
            }
            return this.guardarEstatal(data);
        },
        persistir: function() {
            return this.guardarEnStorage();
        },

        getNacional: function() {
            if (!this._datos) this.cargar();
            if (!this._datos.nacionalTotal) {
                this._datos.nacionalTotal = JSON.parse(JSON.stringify(DATOS_DEFAULT.nacionalTotal));
            }
            const n = this._datos.nacionalTotal;
            const total = Number(n.pob) || 0;
            const mujeres = Number(n.mujeres) || 0;
            const hombres = Number(n.hombres) || 0;
            const pctMujeres = total > 0 ? (mujeres / total * 100).toFixed(2) + '%' : '0%';
            const pctHombres = total > 0 ? (hombres / total * 100).toFixed(2) + '%' : '0%';

            return {
                ...n,
                pob: total,
                mujeres: mujeres,
                hombres: hombres,
                pctMujeres: pctMujeres,
                pctHombres: pctHombres,
                pobFormateada: total.toLocaleString('es-MX'),
                mujeresFormateada: mujeres.toLocaleString('es-MX'),
                hombresFormateada: hombres.toLocaleString('es-MX')
            };
        },

        guardarNacional: function(pob, mujeres, hombres) {
            if (!this._datos) this.cargar();
            if (!this._datos.nacionalTotal) {
                this._datos.nacionalTotal = JSON.parse(JSON.stringify(DATOS_DEFAULT.nacionalTotal));
            }
            let nuevoPob, nuevoMuj, nuevoHom;
            if (pob !== null && typeof pob === 'object') {
                nuevoPob = Number(pob.pob) || 0;
                nuevoMuj = Number(pob.mujeres) || 0;
                nuevoHom = Number(pob.hombres) || 0;
            } else {
                nuevoPob = Number(pob) || 0;
                nuevoMuj = Number(mujeres) || 0;
                nuevoHom = Number(hombres) || 0;
            }
            if (
                this._datos.nacionalTotal.pob === nuevoPob &&
                this._datos.nacionalTotal.mujeres === nuevoMuj &&
                this._datos.nacionalTotal.hombres === nuevoHom
            ) {
                return;
            }
            this.guardarSnapshot();
            this._datos.nacionalTotal.pob = nuevoPob;
            this._datos.nacionalTotal.mujeres = nuevoMuj;
            this._datos.nacionalTotal.hombres = nuevoHom;
            this.notificarCambio('nacional', this.getNacional());
        },

        getEstados: function() {
            if (!this._datos) this.cargar();
            return this._datos.estados.map(e => {
                const total = Number(e.pob) || 0;
                const mujeres = Number(e.mujeres) || 0;
                const hombres = Number(e.hombres) || 0;
                const pctM = total > 0 ? (mujeres / total * 100).toFixed(2) + '%' : '0%';
                const pctH = total > 0 ? (hombres / total * 100).toFixed(2) + '%' : '0%';
                return {
                    ...e,
                    pob: total,
                    mujeres: mujeres,
                    hombres: hombres,
                    pctMujeres: pctM,
                    pctHombres: pctH,
                    pobFormateada: total.toLocaleString('es-MX'),
                    mujeresFormateada: mujeres.toLocaleString('es-MX'),
                    hombresFormateada: hombres.toLocaleString('es-MX')
                };
            });
        },

        getEstado: function(identificador) {
            if (!identificador) return null;
            if (!this._datos) this.cargar();

            const query = this.normalizarTexto(identificador);
            const estados = this.getEstados();

            let encontrado = estados.find(e =>
                this.normalizarTexto(e.id) === query ||
                this.normalizarTexto(e.claveGeo) === query
            );

            if (!encontrado) {
                encontrado = estados.find(e => this.normalizarTexto(e.nombre) === query);
            }

            if (!encontrado) {
                if (query === 'mexico' || query === 'edo mex' || query === 'estado de mexico') {
                    encontrado = estados.find(e => e.id === 'estado_de_mexico');
                } else if (query === 'cdmx' || query === 'df' || query === 'distrito federal' || query === 'ciudad de mexico') {
                    encontrado = estados.find(e => e.id === 'ciudad_de_mexico');
                } else if (query.includes('oaxaca')) {
                    encontrado = estados.find(e => e.id === 'oaxaca');
                } else {
                    encontrado = estados.find(e => this.normalizarTexto(e.nombre).includes(query) || query.includes(this.normalizarTexto(e.nombre)));
                }
            }

            return encontrado || null;
        },

        guardarEstado: function(identificador, nuevosDatos) {
            if (!this._datos) this.cargar();
            const est = this.getEstado(identificador);
            if (!est) return false;

            const idx = this._datos.estados.findIndex(e => e.id === est.id);
            if (idx !== -1) {
                const cur = this._datos.estados[idx];
                const nextPob = nuevosDatos.pob !== undefined ? (Number(nuevosDatos.pob) || 0) : cur.pob;
                const nextMuj = nuevosDatos.mujeres !== undefined ? (Number(nuevosDatos.mujeres) || 0) : cur.mujeres;
                const nextHom = nuevosDatos.hombres !== undefined ? (Number(nuevosDatos.hombres) || 0) : cur.hombres;
                if (cur.pob === nextPob && cur.mujeres === nextMuj && cur.hombres === nextHom) {
                    return true;
                }
                this.guardarSnapshot();
                cur.pob = nextPob;
                cur.mujeres = nextMuj;
                cur.hombres = nextHom;

                if (est.id === 'oaxaca') {
                    this._datos.estatal.pob = cur.pob;
                    this._datos.estatal.mujeres = cur.mujeres;
                    this._datos.estatal.hombres = cur.hombres;
                }

                this.notificarCambio('estado', this.getEstado(est.id));
                return true;
            }
            return false;
        },

        generarHtmlPopupEstado: function(identificador) {
            const est = this.getEstado(identificador);
            if (!est) {
                return `<strong>${identificador || 'Entidad Federativa'}</strong>`;
            }

            const esOaxaca = (est.id === 'oaxaca' || est.nombre.toLowerCase().includes('oaxaca'));
            const colorTitulo = esOaxaca ? '#c2185b' : '#4a154b';

            return `
                <div style="min-width: 215px; font-family: 'Segoe UI', system-ui, sans-serif; line-height: 1.35;">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <h6 class="fw-bold mb-0" style="color: ${colorTitulo}; font-size: 0.95rem;">${est.nombre}</h6>
                        <span class="badge" style="background-color: ${esOaxaca ? '#c2185b' : '#682260'}; font-size: 0.68rem;">${est.claveGeo}</span>
                    </div>
                    <hr class="my-1" style="border-color: rgba(0,0,0,0.12);">
                    <div class="small mb-1">
                        <strong>Población Total:</strong> <span class="fw-bold text-dark">${est.pobFormateada}</span>
                    </div>
                    <div class="small mb-1 text-danger">
                        <strong>Mujeres:</strong> <span class="fw-bold">${est.mujeresFormateada}</span> <span class="opacity-75">(${est.pctMujeres})</span>
                    </div>
                    <div class="small" style="color: #00897b;">
                        <strong>Hombres:</strong> <span class="fw-bold">${est.hombresFormateada}</span> <span class="opacity-75">(${est.pctHombres})</span>
                    </div>
                    <div class="mt-1 pt-1 border-top text-end" style="font-size: 0.65rem; color: #888;">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Actualizado en Plataforma
                    </div>
                </div>
            `;
        },

        
        // MÉTODOS NIVEL ESTATAL (OAXACA)
       
        getEstatal: function() {
            if (!this._datos) this.cargar();
            const est = this._datos.estatal;
            const total = Number(est.pob) || 0;
            const mujeres = Number(est.mujeres) || 0;
            const hombres = Number(est.hombres) || 0;
            const pctM = total > 0 ? (mujeres / total * 100).toFixed(2) + '%' : '0%';
            const pctH = total > 0 ? (hombres / total * 100).toFixed(2) + '%' : '0%';

            return {
                ...est,
                pob: total,
                mujeres: mujeres,
                hombres: hombres,
                pctMujeres: pctM,
                pctHombres: pctH,
                pobFormateada: total.toLocaleString('es-MX'),
                mujeresFormateada: mujeres.toLocaleString('es-MX'),
                hombresFormateada: hombres.toLocaleString('es-MX')
            };
        },

        guardarEstatal: function(nuevosDatos) {
            if (!this._datos) this.cargar();
            const cur = this._datos.estatal;
            const nextPob = nuevosDatos.pob !== undefined ? (Number(nuevosDatos.pob) || 0) : cur.pob;
            const nextMuj = nuevosDatos.mujeres !== undefined ? (Number(nuevosDatos.mujeres) || 0) : cur.mujeres;
            const nextHom = nuevosDatos.hombres !== undefined ? (Number(nuevosDatos.hombres) || 0) : cur.hombres;
            if (cur.pob === nextPob && cur.mujeres === nextMuj && cur.hombres === nextHom) {
                return true;
            }
            this.guardarSnapshot();
            cur.pob = nextPob;
            cur.mujeres = nextMuj;
            cur.hombres = nextHom;

            const idxOax = this._datos.estados.findIndex(e => e.id === 'oaxaca');
            if (idxOax !== -1) {
                this._datos.estados[idxOax].pob     = cur.pob;
                this._datos.estados[idxOax].mujeres = cur.mujeres;
                this._datos.estados[idxOax].hombres = cur.hombres;
            }

            this.notificarCambio('estatal', this.getEstatal());
            return true;
        },

        generarHtmlPopupEstatal: function() {
            const est = this.getEstatal();
            return `
                <div style="min-width: 220px; font-family: 'Segoe UI', system-ui, sans-serif;">
                    <h6 class="fw-bold mb-1" style="color: #c2185b;">${est.nombre}</h6>
                    <hr class="my-1">
                    <div class="small"><strong>Población Total:</strong> ${est.pobFormateada} habitantes</div>
                    <div class="small text-danger"><strong>Mujeres:</strong> ${est.mujeresFormateada} (${est.pctMujeres})</div>
                    <div class="small" style="color: #00897b;"><strong>Hombres:</strong> ${est.hombresFormateada} (${est.pctHombres})</div>
                    <div class="mt-1 pt-1 border-top text-end" style="font-size: 0.65rem; color: #888;">
                        <i class="fa-solid fa-check me-1"></i> Datos consolidados GESMujer
                    </div>
                </div>
            `;
        },

        // MÉTODOS NIVEL REGIONAL (8 REGIONES DE OAXACA)
       
        getRegiones: function() {
            if (!this._datos) this.cargar();
            return this._datos.regiones.map(r => {
                const total = Number(r.pob) || 0;
                const mujeres = Number(r.mujeresHab) || 0;
                const hombres = Number(r.hombresHab) || 0;
                const pctM = total > 0 ? (mujeres / total * 100).toFixed(1) + '%' : '0%';
                const pctH = total > 0 ? (hombres / total * 100).toFixed(1) + '%' : '0%';

                return {
                    ...r,
                    pob: total,
                    mujeresHab: mujeres,
                    hombresHab: hombres,
                    mujeres: pctM,
                    hombres: pctH,
                    pobFormateada: total.toLocaleString('es-MX'),
                    mujeresFormateada: mujeres.toLocaleString('es-MX'),
                    hombresFormateada: hombres.toLocaleString('es-MX')
                };
            });
        },

        getRegion: function(identificador) {
            if (!identificador && identificador !== 0) return null;
            if (!this._datos) this.cargar();

            const regiones = this.getRegiones();
            const idNum = Number(identificador);
            const query = this.normalizarTexto(identificador);

            let encontrada = null;
            if (!isNaN(idNum) && idNum > 0) {
                encontrada = regiones.find(r => r.id === idNum);
            }
            if (!encontrada) {
                encontrada = regiones.find(r =>
                    this.normalizarTexto(r.clave) === query ||
                    this.normalizarTexto(r.nombre) === query
                );
            }
            if (!encontrada) {
                encontrada = regiones.find(r => this.normalizarTexto(r.nombre).includes(query));
            }
            return encontrada || null;
        },

        guardarRegion: function(identificador, nuevosDatos) {
            if (!this._datos) this.cargar();
            const reg = this.getRegion(identificador);
            if (!reg) return false;

            const idx = this._datos.regiones.findIndex(r => r.id === reg.id);
            if (idx !== -1) {
                this.guardarSnapshot();
                if (nuevosDatos.pob !== undefined)        this._datos.regiones[idx].pob        = Number(nuevosDatos.pob) || 0;
                if (nuevosDatos.mujeresHab !== undefined) this._datos.regiones[idx].mujeresHab = Number(nuevosDatos.mujeresHab) || 0;
                if (nuevosDatos.hombresHab !== undefined) this._datos.regiones[idx].hombresHab = Number(nuevosDatos.hombresHab) || 0;
                if (nuevosDatos.casos !== undefined)      this._datos.regiones[idx].casos      = Number(nuevosDatos.casos) || 0;
                if (nuevosDatos.psic !== undefined)       this._datos.regiones[idx].psic       = Number(nuevosDatos.psic) || 0;
                if (nuevosDatos.juicios !== undefined)    this._datos.regiones[idx].juicios    = Number(nuevosDatos.juicios) || 0;

                this.notificarCambio('regional', this.getRegion(reg.id));
                return true;
            }
            return false;
        },

        generarHtmlPopupRegion: function(identificador) {
            const reg = this.getRegion(identificador);
            if (!reg) return '<strong>Región de Oaxaca</strong>';

            return `
                <div style="min-width: 215px; font-family: 'Segoe UI', system-ui, sans-serif; line-height: 1.35;">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="badge bg-danger text-uppercase" style="font-size: 0.68rem;">${reg.clave}</span>
                        <small class="text-muted">Región ${reg.id} de 8</small>
                    </div>
                    <h6 class="fw-bold mb-1" style="color: #4a154b; font-size: 0.95rem;">${reg.nombre}</h6>
                    <hr class="my-1" style="border-color: rgba(0,0,0,0.12);">
                    <div class="small mb-1">
                        <strong>Población Total:</strong> <span class="fw-bold text-dark">${reg.pobFormateada}</span>
                    </div>
                    <div class="small mb-1 text-danger">
                        <strong>Mujeres:</strong> <span class="fw-bold">${reg.mujeresFormateada}</span> <span class="opacity-75">(${reg.mujeres})</span>
                    </div>
                    <div class="small" style="color: #00897b;">
                        <strong>Hombres:</strong> <span class="fw-bold">${reg.hombresFormateada}</span> <span class="opacity-75">(${reg.hombres})</span>
                    </div>
                    <div class="mt-1 pt-1 border-top text-end" style="font-size: 0.65rem; color: #888;">
                        <i class="fa-solid fa-chart-line me-1"></i> CISGES / INEGI 2020
                    </div>
                </div>
            `;
        },

        // HISTORIAL DE CAMBIOS Y DESHACER (UNDO)
       
        guardarSnapshot: function() {
            try {
                if (this._datos) {
                    dbSetPrev(STORAGE_SNAPSHOT_KEY, JSON.stringify(this._datos));
                }
            } catch(e) {
                console.warn('Error guardando snapshot previo:', e);
            }
        },

        haySnapshotPrevio: function() {
            try {
                return !!dbGetPrev(STORAGE_SNAPSHOT_KEY);
            } catch(e) {
                return false;
            }
        },

        deshacer: function() {
            return this.deshacerCambio();
        },

        deshacerCambio: function() {
            try {
                const raw = dbGetPrev(STORAGE_SNAPSHOT_KEY);
                if (!raw) return false;
                const parsed = JSON.parse(raw);
                if (parsed && parsed.estados && parsed.estatal && parsed.regiones) {
                    if (!parsed.nacionalTotal) {
                        parsed.nacionalTotal = JSON.parse(JSON.stringify(DATOS_DEFAULT.nacionalTotal));
                    }
                    const actual = JSON.stringify(this._datos);
                    this._datos = parsed;
                    this.guardarEnStorage();
                    dbSetPrev(STORAGE_SNAPSHOT_KEY, actual);
                    this.notificarCambio('deshacer', this._datos);
                    return true;
                }
            } catch(e) {
                console.error('Error al deshacer cambio:', e);
            }
            return false;
        },

        // RESTABLECIMIENTO Y RESPALDO
        
        restablecerFabrica: function() {
            this.restablecerTodo();
        },

        restablecerTodo: function() {
            this.guardarSnapshot();
            this._datos = JSON.parse(JSON.stringify(DATOS_DEFAULT));
            this.guardarEnStorage();
            this.notificarCambio('reset_todo', this._datos);
        },

        restablecerNivel: function(nivel, idSubitem) {
            this.guardarSnapshot();
            if (nivel === 'nacional') {
                if (idSubitem === 'nacional') {
                    this._datos.nacionalTotal = JSON.parse(JSON.stringify(DATOS_DEFAULT.nacionalTotal));
                    this.notificarCambio('nacional', this.getNacional());
                } else {
                    const estDef = DATOS_DEFAULT.estados.find(e => e.id === idSubitem);
                    if (estDef) {
                        const idx = this._datos.estados.findIndex(e => e.id === idSubitem);
                        if (idx !== -1) {
                            this._datos.estados[idx] = JSON.parse(JSON.stringify(estDef));
                            this.notificarCambio('estado', this.getEstado(idSubitem));
                        }
                    }
                }
            } else if (nivel === 'estatal') {
                this._datos.estatal = JSON.parse(JSON.stringify(DATOS_DEFAULT.estatal));
                const oaxDef = DATOS_DEFAULT.estados.find(e => e.id === 'oaxaca');
                const idxO = this._datos.estados.findIndex(e => e.id === 'oaxaca');
                if (idxO !== -1 && oaxDef) this._datos.estados[idxO] = JSON.parse(JSON.stringify(oaxDef));
                this.notificarCambio('estatal', this.getEstatal());
            } else if (nivel === 'regional') {
                const regDef = DATOS_DEFAULT.regiones.find(r => r.id === Number(idSubitem));
                if (regDef) {
                    const idx = this._datos.regiones.findIndex(r => r.id === Number(idSubitem));
                    if (idx !== -1) {
                        this._datos.regiones[idx] = JSON.parse(JSON.stringify(regDef));
                        this.notificarCambio('regional', this.getRegion(idSubitem));
                    }
                }
            }
        },

        exportarJSON: function() {
            const dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(this._datos, null, 2));
            const dlAnchorElem = document.createElement('a');
            dlAnchorElem.setAttribute("href", dataStr);
            dlAnchorElem.setAttribute("download", `gesmujer_respaldo_datos_${new Date().toISOString().slice(0,10)}.json`);
            dlAnchorElem.click();
        },

        importarJSON: function(jsonString) {
            try {
                const parsed = JSON.parse(jsonString);
                if (parsed && parsed.estados && parsed.estatal && parsed.regiones) {
                    this.guardarSnapshot();
                    this._datos = parsed;
                    this.guardarEnStorage();
                    this.notificarCambio('importacion', this._datos);
                    return true;
                }
            } catch(e) {
                console.error('JSON inválido:', e);
            }
            return false;
        }
    };

    // Inicializar singleton de datos
    AdminDatos.init();

    
    // INTERFAZ DE USUARIO: CONTROLADOR DEL PANEL Y DASHBOARD
   
    const AdminDatosUI = {
        modalAdminBootstrap: null,
        modalPinBootstrap: null,
        categoriaActiva: null,
        _toastTimer: null,
        _baselinePorCategoria: {},
        _sesionServidorActiva: false,
        _csrfToken: '',
        _usuarioServidor: '',
        _correoServidor: '',
        _nombreServidor: '',
        _rolServidor: '',
        _esAdminPrincipal: false,
        _statusPromise: null,
        _camposCisges: {
            psicologia: ['psicologia_asesoria_inicial', 'psicologia_terapia_continua', 'psicologia_contencion_crisis', 'psicologia_canalizacion_clinica'],
            juicios: ['juicios_asesoria_legal', 'juicios_pension_alimenticia', 'juicios_guarda_custodia', 'juicios_divorcio_incausado', 'juicios_ordenes_proteccion'],
            talleres: ['talleres_comunitarios', 'talleres_diplomados', 'talleres_seminarios', 'talleres_modulos'],
            proyectos: ['proyectos_activos', 'proyectos_concluidos', 'proyectos_en_gestion']
        },

        _storageKeyPorCategoria: function(cat) {
            if (!cat) return null;
            if (cat === 'fuentes') return 'gesmujer_fuentes_datos';
            return 'gesmujer_' + cat + '_datos';
        },

        _capturarBaselineSiFalta: function(cat) {
            const key = this._storageKeyPorCategoria(cat);
            if (!key || dbGet(key) || this._baselinePorCategoria[cat]) return;
            if (cat === 'lenguas') {
                const d = this.obtenerLenguasDefault();
                d.mono_anios = [2010, 2020];
                this._baselinePorCategoria[cat] = JSON.stringify(d);
            } else if (cat === 'violencia') {
                const d = this.obtenerViolenciaDefault();
                d.fam_anios = [2006, 2016, 2021];
                d.def_anios = [2022, 2023, 2024];
                d.inf_anios = [2016, 2021];
                d.vida_anios = [2006, 2011, 2016, 2021];
                this._baselinePorCategoria[cat] = JSON.stringify(d);
            } else if (cat === 'ciberacoso') {
                this._baselinePorCategoria[cat] = JSON.stringify(this.obtenerCiberacosoDefault());
            } else if (cat === 'fuentes') {
                this._baselinePorCategoria[cat] = JSON.stringify(this.obtenerFuentesDefault());
            } else {
                const vista = document.getElementById('adminView_' + cat);
                if (!vista) return;
                const snap = {};
                vista.querySelectorAll('input[type="number"][id]').forEach(el => {
                    if (el.id.indexOf('_nuevo_') === -1) {
                        const v = parseFloat(el.value);
                        snap[el.id] = !isNaN(v) ? v : 0;
                    }
                });
                if (cat === 'ingreso') {
                    snap.desoc_anios = [2023, 2024, 2025, 2026];
                    snap.ocup_anios = [2006, 2011, 2016, 2021];
                }
                this._baselinePorCategoria[cat] = JSON.stringify(snap);
            }
        },

        _clavesServidorPermitidas: [
            'gesmujer_plataforma_admin_datos_v2',
            'gesmujer_salud_datos',
            'gesmujer_educacion_datos',
            'gesmujer_vivienda_datos',
            'gesmujer_ingreso_datos',
            'gesmujer_lenguas_datos',
            'gesmujer_violencia_datos',
            'gesmujer_ciberacoso_datos',
            'gesmujer_fuentes_datos'
        ],
        _ultimoSyncServidor: {},

        _sincronizarDatosServidor: async function(clave, action = 'save', datos = null, reintento = false) {
            if (!clave || !this._clavesServidorPermitidas.includes(clave)) return false;
            try {
                const firma = action === 'reset' ? '__reset__' : JSON.stringify(datos);
                if (!reintento && this._ultimoSyncServidor[clave] === firma) {
                    return true;
                }
                if (!this._csrfToken && typeof this.verificarSesionServidor === 'function') {
                    await this.verificarSesionServidor();
                }
                if (!this._sesionServidorActiva && !this._csrfToken) {
                    return false;
                }
                const accionApi = action === 'reset' ? 'reset_plataforma_categoria' : 'save_plataforma_categoria';
                const payload = {
                    action: accionApi,
                    clave: clave,
                    csrf_token: this._csrfToken || ''
                };
                if (action === 'save') {
                    payload.datos = datos;
                }
                const res = await fetch('api/admin_auth.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': this._csrfToken || ''
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });
                const json = await res.json().catch(() => null);
                if (json && json.csrf_token) {
                    this._csrfToken = json.csrf_token;
                }
                if (res.status === 403 && !reintento && json && json.csrf_token) {
                    return this._sincronizarDatosServidor(clave, action, datos, true);
                }
                if (res.ok && json && json.status === 'success') {
                    this._ultimoSyncServidor[clave] = firma;
                    return true;
                }
                this.mostrarToast((json && json.mensaje) || 'No se pudo guardar en la base de datos.');
                return false;
            } catch (e) {
                console.warn('No se pudo sincronizar categoría con el servidor:', clave, e);
                this.mostrarToast('Error de conexión al guardar en la base de datos.');
                return false;
            }
        },

        _guardarCategoriaConHistorial: function(cat, data) {
            const key = this._storageKeyPorCategoria(cat);
            if (!key) return;
            const newJson = JSON.stringify(data);
            const currentRaw = dbGet(key);
            const prevRaw = currentRaw || this._baselinePorCategoria[cat] || null;
            if (prevRaw && prevRaw !== newJson) {
                dbSetPrev(key, prevRaw);
            }
            dbSet(key, newJson);
            this._sincronizarDatosServidor(key, 'save', data);
        },

        _limpiarTextoExcel: function(texto) {
            return String(texto || '').replace(/\s+/g, ' ').replace(/[:\s]+$/, '').trim();
        },

        _obtenerEtiquetaCampoExcel: function(elemento) {
            if (!elemento) return '';
            const id = elemento.id || '';

            const td = elemento.closest('td');
            const tr = td ? td.closest('tr') : null;
            const tabla = tr ? tr.closest('table') : null;
            if (td && tr && tabla) {
                const celdaConcepto = tr.cells && tr.cells[0] && tr.cells[0] !== td
                    ? this._limpiarTextoExcel(tr.cells[0].textContent)
                    : '';
                const ths = tabla.querySelectorAll('thead th');
                const colHeader = ths[td.cellIndex] ? this._limpiarTextoExcel(ths[td.cellIndex].textContent) : '';
                if (celdaConcepto && colHeader) return `${celdaConcepto} — ${colHeader}`;
                if (celdaConcepto) return celdaConcepto;
                if (colHeader) return colHeader;
            }

            let etiqueta = '';
            const prev = elemento.previousElementSibling;
            if (prev && prev.tagName === 'LABEL') {
                etiqueta = this._limpiarTextoExcel(prev.textContent);
            }
            if (!etiqueta) {
                const contCol = elemento.closest('[class*="col-"], .p-2, .p-3');
                const lbl = contCol ? contCol.querySelector('label.form-label, label') : null;
                if (lbl && (!lbl.contains(elemento))) {
                    etiqueta = this._limpiarTextoExcel(lbl.textContent);
                }
            }

            if (etiqueta && etiqueta.toLowerCase() === 'casos absolutos') {
                const caja = elemento.closest('.p-3');
                const lblPrincipal = caja ? caja.querySelector('label') : null;
                if (lblPrincipal && lblPrincipal !== prev) {
                    const base = this._limpiarTextoExcel(lblPrincipal.textContent);
                    if (base) etiqueta = `${base} — ${etiqueta}`;
                }
            }

            if (!etiqueta) {
                etiqueta = this._limpiarTextoExcel(elemento.getAttribute('placeholder') || id);
            }

            let grupo = '';
            const row = elemento.closest('.row');
            if (row) {
                const encRow = Array.from(row.children).find(ch => ch.classList && ch.classList.contains('col-12') && ch.classList.contains('fw-bold') && !ch.querySelector('input, select, textarea'));
                if (encRow) {
                    grupo = this._limpiarTextoExcel(encRow.textContent);
                }
            }
            if (!grupo) {
                const cajaAnio = elemento.closest('.p-2.border, .p-3.rounded-3.bg-white.border');
                if (cajaAnio) {
                    const titAnio = cajaAnio.querySelector(':scope > .fw-bold, :scope > h6');
                    if (titAnio && !titAnio.contains(elemento)) {
                        grupo = this._limpiarTextoExcel(titAnio.textContent);
                    }
                }
            }

            if (grupo && !etiqueta.toLowerCase().includes(grupo.toLowerCase())) {
                return `${grupo} — ${etiqueta}`;
            }
            return etiqueta || id;
        },

        _extraerFilasBloqueExcel: function(bloque, datos, camposRegistrados) {
            const filas = [];
            if (!bloque) return filas;

            bloque.querySelectorAll('input[id], select[id], textarea[id]').forEach(elemento => {
                const id = elemento.id;
                if (!id || id.indexOf('_nuevo_') !== -1) return;
                let valor = (datos && datos[id] !== undefined && datos[id] !== null) ? datos[id] : elemento.value;
                if (elemento.type === 'number' || elemento.dataset.soloEnteros === 'true' || elemento.dataset.soloDecimales === 'true') {
                    const num = parseFloat(valor);
                    valor = !isNaN(num) ? num : 0;
                } else {
                    valor = valor !== undefined && valor !== null ? String(valor) : '';
                }
                if (camposRegistrados) camposRegistrados.add(id);
                filas.push({
                    campo: id,
                    indicador: this._obtenerEtiquetaCampoExcel(elemento),
                    valor: valor
                });
            });
            return filas;
        },

        _agruparGraficasCategoria: function(cat, datos) {
            const vista = document.getElementById('adminView_' + cat);
            if (!vista) throw new Error('No se encontró el formulario de la categoría ' + cat + '.');

            const bloques = Array.from(vista.querySelectorAll('div.p-3.rounded-3.bg-light.border'));
            if (bloques.length === 0) {
                throw new Error('No se encontraron gráficas para la categoría ' + cat + '.');
            }

            const camposRegistrados = new Set();
            const graficas = bloques.map((bloque, indice) => {
                const tituloEl = bloque.querySelector('h6');
                let titulo = 'Gráfica ' + (indice + 1);
                if (tituloEl) {
                    const clon = typeof tituloEl.cloneNode === 'function' ? tituloEl.cloneNode(true) : tituloEl;
                    if (typeof clon.querySelectorAll === 'function') {
                        clon.querySelectorAll('.badge').forEach(b => {
                            if (typeof b.remove === 'function') b.remove();
                            else b.textContent = '';
                        });
                    }
                    const txt = (clon.textContent || '').replace(/\s+/g, ' ').trim();
                    if (txt) titulo = txt;
                }
                const filas = this._extraerFilasBloqueExcel(bloque, datos, camposRegistrados);
                const valores = {};
                filas.forEach(f => {
                    valores[f.campo] = f.valor;
                });
                return {
                    id: cat + '_' + (indice + 1),
                    titulo: titulo,
                    datos: valores,
                    filas: filas
                };
            });

            const extras = [];
            Object.keys(datos || {}).forEach(campo => {
                if (camposRegistrados.has(campo) || campo.indexOf('_nuevo_') !== -1) return;
                const val = datos[campo];
                if (val === undefined || val === null) return;
                extras.push({
                    campo: campo,
                    indicador: campo,
                    valor: Array.isArray(val) ? val.join(', ') : val
                });
            });
            if (extras.length > 0 && graficas.length > 0) {
                const tieneAniosActivos = extras.some(e => !e.campo.endsWith('_anios'));
                if (tieneAniosActivos) {
                    graficas.push({
                        id: cat + '_adicionales',
                        titulo: 'Registros históricos / adicionales guardados',
                        datos: extras.reduce((acc, item) => { acc[item.campo] = item.valor; return acc; }, {}),
                        filas: extras
                    });
                }
            }

            return graficas;
        },

        _nombreLegibleCategoria: function(cat) {
            const mapa = {
                nacional: 'Nivel Nacional (México y 32 Entidades)',
                estatal: 'Nivel Estatal (Oaxaca y 8 Regiones)',
                atendidas: 'Mujeres Atendidas (CISGES)',
                psicologia: 'Atención Psicológica (CISGES)',
                juicios: 'Juicios y Asesoría Legal (CISGES)',
                talleres: 'Talleres y Capacitación (CISGES)',
                proyectos: 'Proyectos Estratégicos (CISGES)',
                salud: 'Salud (INEGI)',
                educacion: 'Educación (INEGI)',
                vivienda: 'Vivienda (INEGI)',
                ingreso: 'Ingreso y Trabajo (INEGI)',
                lenguas: 'Lenguas Indígenas (INEGI)',
                violencia: 'Violencia contra las Mujeres (INEGI)',
                ciberacoso: 'Ciberacoso (INEGI MOCIBA)',
                fuentes: 'Fuentes Oficiales y Metadatos'
            };
            return mapa[cat] || String(cat || '').toUpperCase();
        },

        _normalizarNombreHojaExcel: function(nombre, usados) {
            let base = String(nombre || 'Hoja')
                .replace(/[\\/?*[\]:]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            if (!base) base = 'Hoja';
            let candidato = base.slice(0, 31).trim();
            let contador = 2;
            while (usados.has(candidato.toLowerCase())) {
                const sufijo = ' (' + contador + ')';
                candidato = base.slice(0, Math.max(1, 31 - sufijo.length)).trim() + sufijo;
                contador++;
            }
            usados.add(candidato.toLowerCase());
            return candidato;
        },

        _prepararHojasExcelCategoria: function(cat, fechaIso, seccionesExport) {
            const fechaCorta = fechaIso.slice(0, 10);
            const tituloCat = this._nombreLegibleCategoria(cat);
            const nombresUsados = new Set();
            const hojas = [];

            const resumenFilas = [
                ['Plataforma GESMujer — Respaldo Oficial de Categoría'],
                ['Categoría', tituloCat],
                ['Clave de categoría', cat],
                ['Fecha de respaldo', fechaCorta],
                ['Total de gráficas / secciones', seccionesExport.length],
                []
            ];

            seccionesExport.forEach((sec, idx) => {
                const encabezadoSec = (idx + 1) + '. ' + sec.titulo;
                resumenFilas.push([encabezadoSec]);
                resumenFilas.push(sec.columnas);
                sec.filas.forEach(f => resumenFilas.push(f));
                resumenFilas.push([]);
            });

            const nombreResumen = this._normalizarNombreHojaExcel(
                seccionesExport.length > 1 ? 'Todas las graficas' : 'Resumen ' + cat,
                nombresUsados
            );
            hojas.push({ nombre: nombreResumen, filas: resumenFilas });

            seccionesExport.forEach((sec, idx) => {
                const prefijo = (idx + 1) + '. ';
                const tituloLimpio = String(sec.titulo || ('Seccion ' + (idx + 1)))
                    .replace(/^Gr[aá]fica\s*\d+\s*:\s*/i, '');
                const nombreHoja = this._normalizarNombreHojaExcel(prefijo + tituloLimpio, nombresUsados);
                const filasHoja = [
                    [sec.titulo],
                    ['Categoría', tituloCat, 'Fecha', fechaCorta],
                    [],
                    sec.columnas,
                    ...sec.filas
                ];
                hojas.push({ nombre: nombreHoja, filas: filasHoja });
            });

            return {
                archivoBase: `gesmujer_respaldo_${cat}_${fechaCorta}`,
                hojas: hojas
            };
        },

        _calcularAnchosColumnasExcel: function(filas) {
            const maximos = [];
            filas.forEach((fila, rowIdx) => {
                if (!Array.isArray(fila) || rowIdx === 0) return;
                fila.forEach((celda, colIdx) => {
                    const largo = celda !== null && celda !== undefined ? String(celda).length : 0;
                    maximos[colIdx] = Math.max(maximos[colIdx] || 12, Math.min(largo + 4, 65));
                });
            });
            return maximos.map(w => ({ wch: w }));
        },

        _generarXmlSpreadsheetML: function(hojas) {
            const escapar = (v) => String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&apos;');

            let xml = '<?xml version="1.0" encoding="UTF-8"?>\n' +
                '<?mso-application progid="Excel.Sheet"?>\n' +
                '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"\n' +
                ' xmlns:o="urn:schemas-microsoft-com:office:office"\n' +
                ' xmlns:x="urn:schemas-microsoft-com:office:excel"\n' +
                ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">\n' +
                ' <Styles>\n' +
                '  <Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center" ss:WrapText="1"/></Style>\n' +
                ' </Styles>\n';

            hojas.forEach(hoja => {
                xml += ` <Worksheet ss:Name="${escapar(hoja.nombre)}">\n  <Table>\n`;
                (hoja.filas || []).forEach(fila => {
                    xml += '   <Row>';
                    if (Array.isArray(fila)) {
                        fila.forEach(celda => {
                            if (typeof celda === 'number' && Number.isFinite(celda)) {
                                xml += `<Cell><Data ss:Type="Number">${celda}</Data></Cell>`;
                            } else {
                                xml += `<Cell><Data ss:Type="String">${escapar(celda)}</Data></Cell>`;
                            }
                        });
                    }
                    xml += '</Row>\n';
                });
                xml += '  </Table>\n </Worksheet>\n';
            });

            xml += '</Workbook>';
            return xml;
        },

        _descargarLibroExcel: function(archivoBase, hojas) {
            if (typeof window !== 'undefined' && window.XLSX && window.XLSX.utils && typeof window.XLSX.writeFile === 'function') {
                const wb = window.XLSX.utils.book_new();
                hojas.forEach(hoja => {
                    const ws = window.XLSX.utils.aoa_to_sheet(hoja.filas);
                    ws['!cols'] = this._calcularAnchosColumnasExcel(hoja.filas);
                    window.XLSX.utils.book_append_sheet(wb, ws, hoja.nombre);
                });
                window.XLSX.writeFile(wb, archivoBase + '.xlsx');
                return archivoBase + '.xlsx';
            }

            const xml = this._generarXmlSpreadsheetML(hojas);
            const blob = new Blob(['\uFEFF' + xml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const enlace = document.createElement('a');
            enlace.href = url;
            enlace.download = archivoBase + '.xls';
            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            return archivoBase + '.xls';
        },

        _cargarLibreriaXlsx: function() {
            if (typeof window !== 'undefined' && window.XLSX && window.XLSX.utils) {
                return Promise.resolve(true);
            }
            if (this._xlsxPromise) return this._xlsxPromise;
            this._xlsxPromise = new Promise((resolve) => {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js';
                script.async = true;
                script.onload = () => resolve(Boolean(window.XLSX && window.XLSX.utils));
                script.onerror = () => resolve(false);
                document.head.appendChild(script);
            });
            return this._xlsxPromise;
        },

        exportarCategoria: async function() {
            const cat = this.categoriaActiva || window.AdminMenuDashboard?.categoriaActiva || '';
            if (!cat || cat === 'inicio') {
                this.mostrarToast('Selecciona una categoría para generar el respaldo.');
                return;
            }
            await this._cargarLibreriaXlsx();

            const fechaIso = new Date().toISOString();
            const seccionesExport = [];

            if (cat === 'nacional') {
                const nac = AdminDatos.getNacional();
                const estados = AdminDatos.getEstados() || [];
                seccionesExport.push({
                    titulo: 'Total Nacional',
                    columnas: ['Clave Geo', 'Entidad', 'Población Total', 'Mujeres', 'Hombres', '% Mujeres', '% Hombres'],
                    filas: [[nac.claveGeo || 'MX-NAC', nac.nombre, nac.pob, nac.mujeres, nac.hombres, nac.pctMujeres, nac.pctHombres]]
                });
                seccionesExport.push({
                    titulo: 'Entidades Federativas (' + estados.length + ' estados)',
                    columnas: ['Clave Geo', 'Entidad Federativa', 'Población Total', 'Mujeres', 'Hombres', '% Mujeres', '% Hombres'],
                    filas: estados.map(e => [e.claveGeo || e.id, e.nombre, e.pob, e.mujeres, e.hombres, e.pctMujeres, e.pctHombres])
                });
            } else if (cat === 'estatal') {
                const est = AdminDatos.getEstatal();
                const regiones = AdminDatos.getRegiones() || [];
                seccionesExport.push({
                    titulo: 'Nivel Estatal (Oaxaca)',
                    columnas: ['Indicador', 'Clave', 'Valor'],
                    filas: [
                        ['Entidad', 'nombre', est.nombre || 'Estado de Oaxaca'],
                        ['Población Total Oaxaca', 'pob', est.pob],
                        ['Mujeres Oaxaca', 'mujeres', est.mujeres],
                        ['Hombres Oaxaca', 'hombres', est.hombres],
                        ['Porcentaje Mujeres', 'pctMujeres', est.pctMujeres],
                        ['Porcentaje Hombres', 'pctHombres', est.pctHombres]
                    ]
                });
                seccionesExport.push({
                    titulo: '8 Regiones de Oaxaca',
                    columnas: ['Clave', 'Región', 'Población Total', 'Mujeres', 'Hombres', '% Mujeres', '% Hombres', 'Atención Psicológica', 'Juicios', 'Casos'],
                    filas: regiones.map(r => [r.clave, r.nombre, r.pob, r.mujeresHab, r.hombresHab, r.mujeres, r.hombres, r.psic, r.juicios, r.casos])
                });
            } else if (window.GESMujerInstitucional && window.GESMujerInstitucional.esDimensionInstitucional(cat)) {
                const exp = window.GESMujerInstitucional.obtenerDatosExportacion(cat);
                if (!exp) {
                    this.mostrarToast('No hay datos disponibles para respaldar esta categoría.');
                    return;
                }
                seccionesExport.push({
                    titulo: 'Gráfica 1: Registro por Mes',
                    columnas: exp.columnasMensual,
                    filas: exp.filasHistorialMensual
                });
                seccionesExport.push({
                    titulo: 'Gráfica 2: Comparativa por Año',
                    columnas: exp.columnasAnual,
                    filas: exp.filasAnuales
                });
            } else {
                const key = this._storageKeyPorCategoria(cat);
                if (!key) {
                    this.mostrarToast('No se pudo identificar la categoría seleccionada.');
                    return;
                }

                try {
                    this._capturarBaselineSiFalta(cat);
                    const raw = dbGet(key) || this._baselinePorCategoria[cat];
                    if (!raw) {
                        this.mostrarToast('No hay datos disponibles para respaldar esta categoría.');
                        return;
                    }
                    let datos = JSON.parse(raw);

                    if (cat === 'fuentes') {
                        if (!datos || typeof datos !== 'object' || Array.isArray(datos)) {
                            throw new Error('Los datos de Fuentes no tienen un formato válido.');
                        }
                        const defaults = this.obtenerFuentesDefault();
                        datos = Object.keys(defaults).reduce((resultado, dimension) => {
                            resultado[dimension] = Object.assign({}, defaults[dimension], datos[dimension] || {});
                            return resultado;
                        }, Object.assign({}, datos));

                        const mapaFuentes = {
                            salud: {
                                titulo: 'Salud',
                                campos: [
                                    ['Etiqueta 2025', 'badge_2025', 'fuente_badge_salud_2025'],
                                    ['Fuente debajo descripción 2025', 'desc_2025', 'fuente_desc_salud_2025'],
                                    ['Etiqueta 2024', 'badge_2024', 'fuente_badge_salud_2024'],
                                    ['Fuente debajo descripción 2024', 'desc_2024', 'fuente_desc_salud_2024'],
                                    ['Cuadro oficial Línea 1', 'cuadro1', 'fuente_cuadro1_salud'],
                                    ['Cuadro oficial Línea 2', 'cuadro2', 'fuente_cuadro2_salud'],
                                    ['Derechos reservados', 'derechos', 'fuente_cuadro_derechos_salud']
                                ]
                            },
                            educacion: {
                                titulo: 'Educación',
                                campos: [
                                    ['Etiqueta 2025', 'badge_2025', 'fuente_badge_educacion_2025'],
                                    ['Fuente debajo descripción 2025', 'desc_2025', 'fuente_desc_educacion_2025'],
                                    ['Etiqueta 2024', 'badge_2024', 'fuente_badge_educacion_2024'],
                                    ['Fuente debajo descripción 2024', 'desc_2024', 'fuente_desc_educacion_2024'],
                                    ['Cuadro oficial Línea 1', 'cuadro1', 'fuente_cuadro1_educacion'],
                                    ['Cuadro oficial Línea 2', 'cuadro2', 'fuente_cuadro2_educacion'],
                                    ['Derechos reservados', 'derechos', 'fuente_cuadro_derechos_educacion']
                                ]
                            },
                            vivienda: {
                                titulo: 'Vivienda',
                                campos: [
                                    ['Etiqueta', 'badge', 'fuente_badge_vivienda'],
                                    ['Fuente debajo descripción', 'desc', 'fuente_desc_vivienda'],
                                    ['Cuadro oficial Línea 1', 'cuadro1', 'fuente_cuadro1_vivienda'],
                                    ['Cuadro oficial Línea 2', 'cuadro2', 'fuente_cuadro2_vivienda'],
                                    ['Derechos reservados', 'derechos', 'fuente_cuadro_derechos_vivienda']
                                ]
                            },
                            ingreso: {
                                titulo: 'Ingreso',
                                campos: [
                                    ['Etiqueta', 'badge', 'fuente_badge_ingreso'],
                                    ['Fuente debajo descripción', 'desc', 'fuente_desc_ingreso'],
                                    ['Cuadro oficial Línea 1', 'cuadro1', 'fuente_cuadro1_ingreso'],
                                    ['Cuadro oficial Línea 2', 'cuadro2', 'fuente_cuadro2_ingreso'],
                                    ['Derechos reservados', 'derechos', 'fuente_cuadro_derechos_ingreso']
                                ]
                            },
                            lenguas: {
                                titulo: 'Lenguas Indígenas',
                                campos: [
                                    ['Etiqueta', 'badge', 'fuente_badge_lenguas'],
                                    ['Fuente debajo descripción', 'desc', 'fuente_desc_lenguas'],
                                    ['Cuadro oficial Línea 1', 'cuadro1', 'fuente_cuadro1_lenguas'],
                                    ['Cuadro oficial Línea 2', 'cuadro2', 'fuente_cuadro2_lenguas'],
                                    ['Derechos reservados', 'derechos', 'fuente_cuadro_derechos_lenguas']
                                ]
                            },
                            violencia: {
                                titulo: 'Violencia',
                                campos: [
                                    ['Etiqueta', 'badge', 'fuente_badge_violencia'],
                                    ['Fuente debajo descripción', 'desc', 'fuente_desc_violencia'],
                                    ['Cuadro oficial Línea 1', 'cuadro1', 'fuente_cuadro1_violencia'],
                                    ['Cuadro oficial Línea 2', 'cuadro2', 'fuente_cuadro2_violencia'],
                                    ['Cuadro oficial Línea 3', 'cuadro3', 'fuente_cuadro3_violencia'],
                                    ['Cuadro oficial Línea 4', 'cuadro4', 'fuente_cuadro4_violencia'],
                                    ['Derechos reservados', 'derechos', 'fuente_cuadro_derechos_violencia']
                                ]
                            },
                            ciberacoso: {
                                titulo: 'Ciberacoso',
                                campos: [
                                    ['Etiqueta', 'badge', 'fuente_badge_ciberacoso'],
                                    ['Fuente debajo descripción', 'desc', 'fuente_desc_ciberacoso'],
                                    ['Cuadro oficial Línea 1', 'cuadro1', 'fuente_cuadro1_ciberacoso'],
                                    ['Cuadro oficial Línea 2', 'cuadro2', 'fuente_cuadro2_ciberacoso'],
                                    ['Cuadro oficial Línea 3', 'cuadro3', 'fuente_cuadro3_ciberacoso'],
                                    ['Cuadro oficial Línea 4', 'cuadro4', 'fuente_cuadro4_ciberacoso'],
                                    ['Derechos reservados', 'derechos', 'fuente_cuadro_derechos_ciberacoso']
                                ]
                            },
                            links: {
                                titulo: 'Links Oficiales',
                                campos: [
                                    ['Salud — Gráfica 1 y 6', 'link_salud_g1', 'link_salud_g1'],
                                    ['Salud — Gráfica 2', 'link_salud_g2', 'link_salud_g2'],
                                    ['Salud — Gráfica 3', 'link_salud_g3', 'link_salud_g3'],
                                    ['Salud — Gráfica 4', 'link_salud_g4', 'link_salud_g4'],
                                    ['Salud — Gráfica 5', 'link_salud_g5', 'link_salud_g5'],
                                    ['Educación — Gráfica 1', 'link_edu_g1', 'link_edu_g1'],
                                    ['Educación — Gráfica 2', 'link_edu_g2', 'link_edu_g2'],
                                    ['Educación — Gráfica 3', 'link_edu_g3', 'link_edu_g3'],
                                    ['Educación — Gráfica 4', 'link_edu_g4', 'link_edu_g4'],
                                    ['Educación — Gráfica 5', 'link_edu_g5', 'link_edu_g5'],
                                    ['Vivienda — Gráfica 1', 'link_viv_g1', 'link_viv_g1'],
                                    ['Vivienda — Gráfica 2', 'link_viv_g2', 'link_viv_g2'],
                                    ['Ingreso — Gráfica 1', 'link_ing_g1', 'link_ing_g1'],
                                    ['Ingreso — Gráfica 2', 'link_ing_g2', 'link_ing_g2'],
                                    ['Ingreso — Gráfica 3', 'link_ing_g3', 'link_ing_g3'],
                                    ['Lenguas Indígenas — Gráfica 1', 'link_len_g1', 'link_len_g1'],
                                    ['Lenguas Indígenas — Gráfica 2', 'link_len_g2', 'link_len_g2'],
                                    ['Lenguas Indígenas — Gráficas 3 y 4 (Portal Tabulados)', 'link_len_g3', 'link_len_g3'],
                                    ['Violencia — Gráfica 1', 'link_vio_g1', 'link_vio_g1'],
                                    ['Violencia — Gráfica 2', 'link_vio_g2', 'link_vio_g2'],
                                    ['Violencia — Gráfica 3', 'link_vio_g3', 'link_vio_g3'],
                                    ['Violencia — Gráfica 4', 'link_vio_g4', 'link_vio_g4'],
                                    ['Ciberacoso — Gráfica 1', 'link_cib_g1', 'link_cib_g1'],
                                    ['Ciberacoso — Gráfica 2 (Cuadro 1.27)', 'link_cib_g2', 'link_cib_g2'],
                                    ['Ciberacoso — Gráfica 3 (Cuadro 1.45)', 'link_cib_g3', 'link_cib_g3'],
                                    ['Ciberacoso — Gráfica 4 (Cuadro 1.46)', 'link_cib_g4', 'link_cib_g4']
                                ]
                            }
                        };

                        Object.keys(mapaFuentes).forEach(dim => {
                            const conf = mapaFuentes[dim];
                            const reg = datos[dim] || {};
                            const filasDim = conf.campos.map(([etiqueta, prop, domId]) => {
                                const el = document.getElementById(domId);
                                const val = el ? el.value : (reg[prop] ?? '');
                                return [etiqueta, prop, val];
                            });
                            seccionesExport.push({
                                titulo: 'Fuentes — ' + conf.titulo,
                                columnas: ['Campo', 'Clave', 'Contenido'],
                                filas: filasDim
                            });
                        });
                    } else {
                        const vista = document.getElementById('adminView_' + cat);
                        if (vista) {
                            vista.querySelectorAll('input[type="number"][id]').forEach(elemento => {
                                if (elemento.id.indexOf('_nuevo_') === -1 && elemento.value !== '') {
                                    const num = parseFloat(elemento.value);
                                    if (!isNaN(num)) {
                                        if (cat === 'atendidas' && elemento.id.startsWith('atendidas_')) {
                                            datos[elemento.id.replace('atendidas_', '')] = num;
                                        } else {
                                            datos[elemento.id] = num;
                                        }
                                    }
                                }
                            });
                        }

                        const categoriasConGraficas = ['salud', 'educacion', 'vivienda', 'ingreso', 'lenguas', 'violencia', 'ciberacoso'];
                        if (categoriasConGraficas.includes(cat)) {
                            if (!datos || typeof datos !== 'object' || Array.isArray(datos)) {
                                throw new Error('Los datos de ' + cat + ' no tienen un formato válido.');
                            }
                            const graficas = this._agruparGraficasCategoria(cat, datos);
                            graficas.forEach(g => {
                                seccionesExport.push({
                                    titulo: g.titulo,
                                    columnas: ['Indicador / Concepto', 'Clave interna', 'Valor'],
                                    filas: (g.filas || []).map(f => [f.indicador, f.campo, f.valor])
                                });
                            });
                        } else if (vista) {
                            const filasVista = this._extraerFilasBloqueExcel(vista, datos, new Set());
                            const totalSuma = filasVista.reduce((acc, f) => acc + (typeof f.valor === 'number' ? f.valor : 0), 0);
                            const filasTabla = filasVista.map(f => [f.indicador, f.campo, f.valor]);
                            filasTabla.push(['Total acumulado', 'total', totalSuma]);
                            seccionesExport.push({
                                titulo: this._nombreLegibleCategoria(cat),
                                columnas: ['Indicador / Concepto', 'Clave interna', 'Valor'],
                                filas: filasTabla
                            });
                        } else {
                            seccionesExport.push({
                                titulo: this._nombreLegibleCategoria(cat),
                                columnas: ['Concepto', 'Valor'],
                                filas: Object.keys(datos).map(k => [k, datos[k]])
                            });
                        }
                    }
                } catch (error) {
                    console.error('Error al preparar el respaldo en Excel de la categoría:', error);
                    this.mostrarToast('No se pudo preparar el respaldo en Excel de esta categoría.');
                    return;
                }
            }

            if (seccionesExport.length === 0) {
                this.mostrarToast('No hay datos disponibles para exportar en Excel.');
                return;
            }

            const libro = this._prepararHojasExcelCategoria(cat, fechaIso, seccionesExport);
            this._descargarLibroExcel(libro.archivoBase, libro.hojas);
            this.mostrarToast('Respaldo exitoso.');
        },

        _reRenderizarCategoria: function(cat) {
            if (cat === 'educacion' && typeof window.renderizarEducacionINEGI === 'function') {
                window.renderizarEducacionINEGI();
            } else if (cat === 'salud' && typeof window.renderizarSaludINEGI === 'function') {
                window.renderizarSaludINEGI();
            } else if (cat === 'vivienda' && typeof window.renderizarViviendaINEGI === 'function') {
                window.renderizarViviendaINEGI();
            } else if (cat === 'ingreso' && typeof window.renderizarIngresoINEGI === 'function') {
                window.renderizarIngresoINEGI();
            } else if (cat === 'lenguas' && typeof window.renderizarLenguasINEGI === 'function') {
                window.renderizarLenguasINEGI();
            } else if (cat === 'violencia' && typeof window.renderizarViolenciaINEGI === 'function') {
                window.renderizarViolenciaINEGI();
            } else if (cat === 'ciberacoso' && typeof window.renderizarCiberacosoINEGI === 'function') {
                window.renderizarCiberacosoINEGI();
            } else if (cat === 'fuentes') {
                this.aplicarFuentesEnPlataforma(true);
            }
        },

        init: function() {
            this._limpiarClavesInsegurasLegacy();
            this._cargarEstadoInicialServidor();
            this.configurarAtajosTeclado();
            this.configurarRutaHash();
            if (!window.__ADMIN_SESION_INICIAL) {
                this.verificarSesionServidor();
            }

            // Auto-pérdida de selección en el buscador tras segundos de inactividad
            setTimeout(() => {
                const searchInp = document.getElementById('adminSidebarSearch');
                if (searchInp && typeof searchInp.addEventListener === 'function') {
                    let timerSearch = null;
                    const limpiarFoco = () => {
                        clearTimeout(timerSearch);
                        timerSearch = setTimeout(() => {
                            if (document.activeElement === searchInp) {
                                searchInp.blur();
                            }
                        }, 2500);
                    };
                    searchInp.addEventListener('focus', limpiarFoco);
                    searchInp.addEventListener('input', limpiarFoco);
                }
            }, 500);
            this.cargarFotoPerfil();
            this.cargarLogoLoginEnVista();
            this.aplicarFuentesEnPlataforma();
        },

        _fotoPerfilDefault: "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 128 128'%3E%3Ccircle cx='64' cy='64' r='64' fill='%23f3e8f1'/%3E%3Cpath d='M64 26a24 24 0 100 48 24 24 0 000-48zm0 58c-26.7 0-50 14.7-50 34v10h100v-10c0-19.3-23.3-34-50-34z' fill='%23c2185b'/%3E%3C/svg%3E",
        _logoLoginDefault: 'assets/img/Logo.png',
        _fotoPerfilServidor: '',
        _loginLogoServidor: '',
        _fotoPerfilPendiente: null,
        _loginLogoPendiente: null,

        _cargarEstadoInicialServidor: function() {
            const init = window.__ADMIN_SESION_INICIAL;
            if (!init || typeof init !== 'object') return;
            if (init.csrf_token) this._csrfToken = init.csrf_token;
            this._sesionServidorActiva = Boolean(init.autenticado === true);
            this._usuarioServidor = init.usuario || '';
            this._correoServidor = init.correo || '';
            this._nombreServidor = init.nombre || '';
            this._rolServidor = init.rol || '';
            this._esAdminPrincipal = Boolean(init.es_admin_principal === true);
            this._fotoPerfilServidor = init.foto_perfil || '';
            this._loginLogoServidor = init.login_logo || '';
            this.sincronizarPerfilYPermisosRol();
        },

        _etiquetaRolVisible: function(rolRaw, esPrincipal) {
            if (esPrincipal || String(rolRaw || '').toLowerCase() === 'admin') {
                return 'Administradora General';
            }
            const limpio = String(rolRaw || '').trim();
            if (!limpio || limpio.toLowerCase() === 'usuario') {
                return 'Colaboradora';
            }
            return limpio;
        },

        sincronizarPerfilYPermisosRol: function() {
            const elNombre = document.getElementById('adminSidebarNombre');
            const elSaludo = document.getElementById('adminInicioSaludoNombre');
            const elInicioTitulo = document.getElementById('adminInicioTitulo');
            const elWorkspaceTitle = document.getElementById('adminWorkspaceTitle');
            const elRol = document.getElementById('adminSidebarRol');
            const menuCrear = document.getElementById('menuItemCrearUsuario');
            const menuFuentes = document.getElementById('menuItemFuentes');
            const menuApariencia = document.getElementById('menuItemApariencia');

            const nombreMostrar = this._nombreServidor || 'Soledad Venegas';
            const esPrincipal = Boolean(this._esAdminPrincipal);
            const tituloPortal = (esPrincipal || !this._sesionServidorActiva)
                ? 'Panel de Administración General'
                : `Portal de ${nombreMostrar}`;

            if (elNombre) elNombre.textContent = nombreMostrar;
            if (elSaludo) elSaludo.textContent = nombreMostrar;
            if (elInicioTitulo) elInicioTitulo.textContent = tituloPortal;
            if (elWorkspaceTitle && (!window.AdminMenuDashboard || window.AdminMenuDashboard.categoriaActiva === 'inicio')) {
                elWorkspaceTitle.textContent = tituloPortal;
            }
            if (elRol) {
                elRol.textContent = (esPrincipal || !this._sesionServidorActiva)
                    ? 'Administradora General'
                    : this._etiquetaRolVisible(this._rolServidor, false);
            }
            if (menuCrear) menuCrear.classList.toggle('d-none', !esPrincipal);
            if (menuFuentes) menuFuentes.classList.remove('d-none');
            if (menuApariencia) menuApariencia.classList.toggle('d-none', !esPrincipal && this._sesionServidorActiva);

            const restringidas = ['usuarios', 'apariencia'];
            if (!esPrincipal && this._sesionServidorActiva) {
                try {
                    const guardada = sessionStorage.getItem('plataforma_admin_categoria');
                    if (restringidas.includes(guardada)) {
                        sessionStorage.setItem('plataforma_admin_categoria', 'inicio');
                    }
                } catch(e) {}
                if (restringidas.includes(this.categoriaActiva) && window.AdminMenuDashboard) {
                    window.AdminMenuDashboard.seleccionar('inicio');
                }
            }
        },

        editarNombrePerfil: async function() {
            const actual = this._nombreServidor || document.getElementById('adminSidebarNombre')?.textContent?.trim() || '';
            const nuevo = window.prompt('Escribe el nombre que deseas mostrar en tu perfil:', actual);
            if (nuevo === null) return;
            const limpio = nuevo.trim();
            if (limpio.length < 2 || limpio.length > 100) {
                this.mostrarToast('Ingresa un nombre válido (entre 2 y 100 caracteres).');
                return;
            }
            try {
                const { ok, data } = await this._postAuth('update_profile_name', { nombre_completo: limpio });
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo actualizar el nombre.');
                    return;
                }
                this._nombreServidor = data.nombre || limpio;
                this.sincronizarPerfilYPermisosRol();
                this.mostrarToast('Nombre actualizado correctamente.');
            } catch(e) {
                this.mostrarToast('Error de conexión al actualizar el nombre.');
            }
        },

        _limpiarClavesInsegurasLegacy: function() {
            const clavesLegacy = [
                'gesmujer_admin_password',
                'gesmujer_admin_pin_recordado',
                'gesmujer_admin_user_recordado',
                'gesmujer_admin_autenticado',
                'plataforma_admin_sesion_activa'
            ];
            clavesLegacy.forEach(k => {
                try { localStorage.removeItem(k); } catch(e) {}
                try { sessionStorage.removeItem(k); } catch(e) {}
            });
        },

        _postAuth: async function(action, payload = {}, reintento = false) {
            if (!this._csrfToken) {
                await this.verificarSesionServidor();
            }
            const body = Object.assign({ action, csrf_token: this._csrfToken }, payload);
            const res = await fetch('api/admin_auth.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this._csrfToken || ''
                },
                credentials: 'same-origin',
                body: JSON.stringify(body)
            });
            const data = await res.json().catch(() => ({
                status: 'error',
                mensaje: 'Respuesta inválida del servidor.'
            }));
            if (data && data.csrf_token) {
                this._csrfToken = data.csrf_token;
            }
            if (res.status === 403 && !reintento && data && data.csrf_token) {
                return this._postAuth(action, payload, true);
            }
            return { ok: res.ok, statusCode: res.status, data };
        },

        verificarSesionServidor: function() {
            if (this._statusPromise) {
                return this._statusPromise;
            }
            this._statusPromise = (async () => {
                try {
                    const res = await fetch('api/admin_auth.php?action=status', {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const data = await res.json();
                    if (data && data.csrf_token) {
                        this._csrfToken = data.csrf_token;
                    }
                    this._sesionServidorActiva = Boolean(data && data.autenticado === true);
                    this._usuarioServidor = (data && data.usuario) ? data.usuario : '';
                    this._correoServidor = (data && data.correo) ? data.correo : '';
                    this._nombreServidor = (data && data.nombre) ? data.nombre : '';
                    this._rolServidor = (data && data.rol) ? data.rol : '';
                    this._esAdminPrincipal = Boolean(data && data.es_admin_principal === true);
                    this.sincronizarPerfilYPermisosRol();
                    if (this._sesionServidorActiva) {
                        this._fotoPerfilServidor = (data && typeof data.foto_perfil === 'string') ? data.foto_perfil : '';
                        this._loginLogoServidor = (data && typeof data.login_logo === 'string') ? data.login_logo : '';
                        this.cargarFotoPerfil();
                        this.cargarLogoLoginEnVista();
                    }
                    return this._sesionServidorActiva;
                } catch(e) {
                    this._sesionServidorActiva = false;
                    return false;
                } finally {
                    this._statusPromise = null;
                }
            })();
            return this._statusPromise;
        },

        restaurarAdminDesdeServidor: async function(forzarLogin = false) {
            if (this._sesionServidorActiva) {
                this.abrirModalAdmin();
                return;
            }
            const autenticado = await this.verificarSesionServidor();
            if (autenticado) {
                this.abrirModalAdmin();
            } else {
                sessionStorage.removeItem('plataforma_admin_modal_abierto');
                document.documentElement.classList.remove('recarga-modal-activa');
                if (forzarLogin) {
                    this.solicitarAccesoAdmin(true);
                }
            }
        },

        configurarAtajosTeclado: function() {
            let ultimoAtajo = 0;
            const ejecutarAcceso = (e) => {
                const key = (e.key || '').toLowerCase();
                const code = e.code || '';
                const esG = (key === 'g' || code === 'KeyG');
                const esF12 = (key === 'f12' || code === 'F12');

                // Si ya está abierto el panel de admin o el login, permitir el comportamiento normal
                const adminModalEl = document.getElementById('modalAdmin');
                const pinModalEl = document.getElementById('modalAdminPin');
                const adminAbierto = (adminModalEl && adminModalEl.classList.contains('show') && adminModalEl.style.display !== 'none');
                const pinAbierto = (pinModalEl && pinModalEl.classList.contains('show') && pinModalEl.style.display !== 'none');
                if (adminAbierto || pinAbierto) {
                    return;
                }

                // Atajo complejo recomendado: Ctrl + Alt + Shift + G (principal) o Ctrl + Alt + Shift + F12
                const modificador = (e.ctrlKey || e.metaKey) && e.altKey && e.shiftKey;
                if (modificador && (esG || esF12)) {
                    const ahora = Date.now();
                    if (ahora - ultimoAtajo < 300) return;
                    ultimoAtajo = ahora;

                    if (e.preventDefault) e.preventDefault();
                    if (e.stopPropagation) e.stopPropagation();
                    this.solicitarAccesoAdmin();
                }
            };
            window.addEventListener('keydown', ejecutarAcceso, true);
            document.addEventListener('keydown', ejecutarAcceso, true);
        },

        configurarRutaHash: function() {
            const verificarHash = async () => {
                if (window.location.hash === '#admin') {
                    const autenticado = this._sesionServidorActiva || await this.verificarSesionServidor();
                    if (autenticado) {
                        this.abrirModalAdmin();
                    } else {
                        this.abrirModalPin();
                    }
                }
            };
            window.addEventListener('hashchange', verificarHash);
        },

        solicitarAccesoAdmin: async function(forzarLogin = false) {
            const sesionActiva = (this._sesionServidorActiva && !forzarLogin)
                ? true
                : (window.__ADMIN_SESION_INICIAL && !forzarLogin ? this._sesionServidorActiva : await this.verificarSesionServidor());

            if (sesionActiva && !forzarLogin) {
                // Cerrar cualquier modal público abierto para evitar superposiciones o pantallas oscuras
                ['modalNacional', 'modalEstatal', 'modalTematico'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) {
                        if (window.bootstrap && bootstrap.Modal) {
                            const inst = bootstrap.Modal.getInstance(el);
                            if (inst) {
                                try { inst.hide(); } catch(err) {}
                            }
                        }
                        el.classList.remove('show');
                        el.style.display = 'none';
                        el.setAttribute('aria-hidden', 'true');
                    }
                });

                document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('overflow');
                document.body.style.removeProperty('padding-right');

                this.abrirModalAdmin();
            } else {
                this.abrirModalPin();
            }
        },

        abrirModalPin: function() {
            window.location.href = 'login.php';
        },

        cerrarModalPin: function() {
            // El acceso ahora se gestiona desde el archivo dedicado login.php
        },

        _soportaTextSecurity: function() {
            return Boolean(
                window.CSS && typeof window.CSS.supports === 'function' && window.CSS.supports('-webkit-text-security', 'disc')
            );
        },

        _aplicarMascaraPasswordAdmin: function(input, ocultar) {
            if (!input) return;
            if (input.dataset.maskedPass === 'true' && this._soportaTextSecurity()) {
                input.type = 'text';
                input.classList.toggle('pass-masked-input', ocultar);
            } else {
                input.classList.remove('pass-masked-input');
                input.type = ocultar ? 'password' : 'text';
            }
        },

        alternarVisibilidadPassword: function(inputId = 'inputAdminPin', iconId = 'togglePasswordIcon', btnEl = null) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;
            const usaMascaraCss = input.dataset.maskedPass === 'true' && this._soportaTextSecurity();
            const estaOculto = usaMascaraCss ? input.classList.contains('pass-masked-input') : (input.type === 'password');
            if (estaOculto) {
                this._aplicarMascaraPasswordAdmin(input, false);
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                if (btnEl) btnEl.setAttribute('aria-pressed', 'true');
            } else {
                this._aplicarMascaraPasswordAdmin(input, true);
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                if (btnEl) btnEl.setAttribute('aria-pressed', 'false');
            }
        },

        _guardarCredencialesNavegador: async function(formEl, usuario, password) {
            if (typeof window === 'undefined' || !window.PasswordCredential || !navigator.credentials || typeof navigator.credentials.store !== 'function') {
                return;
            }
            try {
                const cred = new window.PasswordCredential({
                    id: usuario,
                    name: usuario,
                    password: password
                });
                await navigator.credentials.store(cred);
            } catch (e) {}
        },

        verificarPin: function(event) {
            if (event && event.preventDefault) event.preventDefault();
            const formEl = document.getElementById('formAdminLogin');
            const pinInput = document.getElementById('inputAdminPin');
            const userInput = document.getElementById('inputAdminUsername');
            const hpInput = document.getElementById('inputAdminWebsite');
            const pinError = document.getElementById('adminPinError');
            const submitBtn = document.getElementById('btnAdminLoginSubmit');
            if (!pinInput) return false;

            const password = pinInput.value;
            const usuario = userInput ? userInput.value.trim() : '';
            const website = hpInput ? hpInput.value : '';

            if (!usuario) {
                if (pinError) {
                    pinError.className = 'text-danger small mt-2 fw-semibold';
                    pinError.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> Por favor ingresa tu correo o usuario.';
                    pinError.classList.remove('d-none');
                }
                if (userInput) userInput.focus();
                return false;
            }
            if (!password) {
                if (pinError) {
                    pinError.className = 'text-danger small mt-2 fw-semibold';
                    pinError.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> Por favor ingresa tu contraseña.';
                    pinError.classList.remove('d-none');
                }
                pinInput.focus();
                return false;
            }

            if (pinInput.type !== 'password') {
                pinInput.type = 'password';
                const icon = document.getElementById('togglePasswordIcon');
                const btnToggle = document.getElementById('btnToggleAdminPin');
                if (icon) {
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
                if (btnToggle) btnToggle.setAttribute('aria-pressed', 'false');
            }

            if (pinError) pinError.classList.add('d-none');
            if (submitBtn) submitBtn.disabled = true;

            this._postAuth('login', { usuario, password, website })
                .then(async ({ ok, data }) => {
                    if (ok && data && data.status === 'success') {
                        await this._guardarCredencialesNavegador(formEl, usuario, password);
                        this._sesionServidorActiva = true;
                        this._usuarioServidor = data.usuario || usuario;
                        this._correoServidor = data.correo || '';
                        this._nombreServidor = data.nombre || '';
                        this._rolServidor = data.rol || '';
                        this._esAdminPrincipal = Boolean(data.es_admin_principal === true);
                        this.sincronizarPerfilYPermisosRol();
                        this.cerrarModalPin();
                        this.abrirModalAdmin();
                        return;
                    }
                    if (ok && data && data.status === 'requires_2fa') {
                        await this._guardarCredencialesNavegador(formEl, usuario, password);
                        this.mostrarVista2fa(data.correo_enmascarado || '', data.mensaje || '');
                        return;
                    }
                    if (pinError) {
                        pinError.className = 'text-danger small mt-2 fw-semibold';
                        pinError.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> ' +
                            this.escapeHtml((data && data.mensaje) || 'Credenciales incorrectas.');
                        pinError.classList.remove('d-none');
                    }
                    pinInput.value = '';
                    pinInput.focus();
                })
                .catch(() => {
                    if (pinError) {
                        pinError.className = 'text-danger small mt-2 fw-semibold';
                        pinError.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> No se pudo contactar al servidor de autenticación.';
                        pinError.classList.remove('d-none');
                    }
                })
                .finally(() => {
                    if (submitBtn) submitBtn.disabled = false;
                });

            return false;
        },

        escapeHtml: function(str) {
            return String(str || '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[c]);
        },

        _validarCoincidenciaConIds: function(passId, confId, badgeId, msgId) {
            const inPass = document.getElementById(passId);
            const inConf = document.getElementById(confId);
            const badge = document.getElementById(badgeId);
            const msg = document.getElementById(msgId);

            const pass = inPass ? inPass.value : '';
            const conf = inConf ? inConf.value : '';

            if (!inConf || conf.length === 0) {
                if (badge) badge.classList.add('d-none');
                if (msg) msg.classList.add('d-none');
                return false;
            }

            if (pass === conf) {
                if (badge) {
                    badge.className = 'badge bg-success-subtle text-success border border-success-subtle fw-semibold';
                    badge.innerHTML = '<i class="fa-solid fa-check me-1"></i> Coinciden';
                    badge.classList.remove('d-none');
                }
                if (msg) {
                    msg.className = 'small mt-1 text-success fw-semibold';
                    msg.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Las contraseñas coinciden correctamente.';
                    msg.classList.remove('d-none');
                }
                return true;
            } else {
                if (badge) {
                    badge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold';
                    badge.innerHTML = '<i class="fa-solid fa-xmark me-1"></i> No coinciden';
                    badge.classList.remove('d-none');
                }
                if (msg) {
                    msg.className = 'small mt-1 text-danger fw-semibold';
                    msg.innerHTML = '<i class="fa-solid fa-circle-xmark me-1"></i> Las contraseñas aún no coinciden.';
                    msg.classList.remove('d-none');
                }
                return false;
            }
        },

        validarCoincidenciaPassword: function() {
            return this._validarCoincidenciaConIds('inputResetNuevaPass', 'inputResetConfirmPass', 'badgeCoincidenciaPass', 'msgCoincidenciaPass');
        },

        validarCoincidenciaModal: function() {
            return this._validarCoincidenciaConIds('inputModalResetNuevaPass', 'inputModalResetConfirmPass', 'modalBadgeCoincidencia', 'modalMsgCoincidencia');
        },

        mostrarVistaLogin: function() {
            const loginV = document.getElementById('adminPinLoginView');
            const resetV = document.getElementById('adminPinResetView');
            const v2fa = document.getElementById('adminPin2faView');
            if (resetV) resetV.classList.add('d-none');
            if (v2fa) v2fa.classList.add('d-none');
            if (loginV) loginV.classList.remove('d-none');

            const userInput = document.getElementById('inputAdminUsername');
            const pinInput = document.getElementById('inputAdminPin');
            const pinError = document.getElementById('adminPinError');
            if (pinInput) pinInput.type = 'password';
            if (pinError) pinError.classList.add('d-none');
            if (userInput) {
                setTimeout(() => userInput.focus(), 80);
            }
        },

        mostrarVista2fa: function(correoMask = '', mensaje = '') {
            const loginV = document.getElementById('adminPinLoginView');
            const resetV = document.getElementById('adminPinResetView');
            const v2fa = document.getElementById('adminPin2faView');
            if (loginV) loginV.classList.add('d-none');
            if (resetV) resetV.classList.add('d-none');
            if (v2fa) v2fa.classList.remove('d-none');

            const maskEl = document.getElementById('admin2faCorreoMask');
            const codEl = document.getElementById('inputAdmin2faCodigo');
            const hpEl = document.getElementById('inputAdmin2faWebsite');
            const errEl = document.getElementById('admin2faError');
            const infoEl = document.getElementById('admin2faInfo');

            if (maskEl) maskEl.textContent = correoMask || 'tu correo registrado';
            if (codEl) codEl.value = '';
            if (hpEl) hpEl.value = '';
            if (errEl) errEl.classList.add('d-none');
            if (infoEl) {
                if (mensaje) {
                    infoEl.textContent = mensaje;
                    infoEl.classList.remove('d-none');
                } else {
                    infoEl.classList.add('d-none');
                }
            }
            if (codEl) setTimeout(() => codEl.focus(), 100);
        },

        verificarCodigo2faModal: async function(event) {
            if (event && event.preventDefault) event.preventDefault();
            const codEl = document.getElementById('inputAdmin2faCodigo');
            const hpEl = document.getElementById('inputAdmin2faWebsite');
            const errEl = document.getElementById('admin2faError');
            const infoEl = document.getElementById('admin2faInfo');
            const btn = document.getElementById('btnAdmin2faSubmit');

            const codigo_2fa = (codEl?.value || '').trim();
            const website = hpEl?.value || '';

            if (errEl) errEl.classList.add('d-none');
            if (infoEl) infoEl.classList.add('d-none');

            if (!/^[0-9]{6}$/.test(codigo_2fa)) {
                if (errEl) {
                    errEl.textContent = 'Ingresa un código numérico de 6 dígitos.';
                    errEl.classList.remove('d-none');
                }
                if (codEl) codEl.focus();
                return false;
            }

            if (btn) btn.disabled = true;
            try {
                const { ok, data } = await this._postAuth('verify_2fa', { codigo_2fa, website });
                if (ok && data && data.status === 'success') {
                    if (codEl) codEl.value = '';
                    this._sesionServidorActiva = true;
                    this._usuarioServidor = data.usuario || this._usuarioServidor;
                    this._correoServidor = data.correo || this._correoServidor;
                    this._nombreServidor = data.nombre || this._nombreServidor;
                    this._rolServidor = data.rol || this._rolServidor;
                    this._esAdminPrincipal = Boolean(data.es_admin_principal === true);
                    this.sincronizarPerfilYPermisosRol();
                    this.cerrarModalPin();
                    this.abrirModalAdmin();
                    return false;
                }
                if (errEl) {
                    errEl.textContent = (data && data.mensaje) || 'Código incorrecto o expirado.';
                    errEl.classList.remove('d-none');
                }
                if (codEl) {
                    codEl.value = '';
                    codEl.focus();
                }
            } catch(e) {
                if (errEl) {
                    errEl.textContent = 'Error de conexión al validar el código.';
                    errEl.classList.remove('d-none');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
            return false;
        },

        reenviarCodigo2faModal: async function() {
            const link = document.getElementById('linkReenviar2faModal');
            const errEl = document.getElementById('admin2faError');
            const infoEl = document.getElementById('admin2faInfo');
            const hpEl = document.getElementById('inputAdmin2faWebsite');

            if (errEl) errEl.classList.add('d-none');
            if (infoEl) infoEl.classList.add('d-none');
            if (link) link.style.pointerEvents = 'none';

            try {
                const { ok, data } = await this._postAuth('resend_2fa', { website: hpEl?.value || '' });
                if (ok && data && data.status === 'requires_2fa') {
                    if (infoEl) {
                        infoEl.textContent = data.mensaje || 'Nuevo código enviado a tu correo.';
                        infoEl.classList.remove('d-none');
                    }
                } else if (errEl) {
                    errEl.textContent = (data && data.mensaje) || 'No se pudo reenviar el código.';
                    errEl.classList.remove('d-none');
                }
            } catch(e) {
                if (errEl) {
                    errEl.textContent = 'Error de conexión al reenviar el código.';
                    errEl.classList.remove('d-none');
                }
            } finally {
                if (link) link.style.pointerEvents = '';
            }
        },

        mostrarVistaRestablecer: function() {
            const loginV = document.getElementById('adminPinLoginView');
            const resetV = document.getElementById('adminPinResetView');
            const v2fa = document.getElementById('adminPin2faView');
            if (loginV) loginV.classList.add('d-none');
            if (v2fa) v2fa.classList.add('d-none');
            if (resetV) resetV.classList.remove('d-none');

            const inUser = document.getElementById('inputModalResetUsuario');
            const inCod = document.getElementById('inputModalResetCodigo');
            const inPass = document.getElementById('inputModalResetNuevaPass');
            const inConf = document.getElementById('inputModalResetConfirmPass');
            const inHp = document.getElementById('inputModalResetWebsite');
            const err = document.getElementById('modalResetError');
            const succ = document.getElementById('modalResetSuccess');
            const infoCorreo = document.getElementById('modalResetInfoCorreo');
            const bloqueCodigo = document.getElementById('bloqueResetCodigoYPass');
            const bloqueBtn = document.getElementById('bloqueBtnModalReset');

            const loginVal = document.getElementById('inputAdminUsername')?.value.trim() || '';
            if (inUser) inUser.value = loginVal.includes('@') ? loginVal : '';
            if (inCod) inCod.value = '';
            if (inPass) inPass.value = '';
            if (inConf) inConf.value = '';
            if (inHp) inHp.value = '';
            if (err) err.classList.add('d-none');
            if (succ) succ.classList.add('d-none');
            if (infoCorreo) infoCorreo.classList.add('d-none');
            if (bloqueCodigo) bloqueCodigo.classList.add('d-none');
            if (bloqueBtn) bloqueBtn.classList.add('d-none');

            this.validarRequisitosModal('');
            this.validarCoincidenciaModal();

            setTimeout(() => {
                if (inUser) inUser.focus();
            }, 100);
        },

        solicitarCodigoResetCorreo: async function() {
            const inUser = document.getElementById('inputModalResetUsuario');
            const inHp = document.getElementById('inputModalResetWebsite');
            const btn = document.getElementById('btnEnviarCodigoCorreo');
            const err = document.getElementById('modalResetError');
            const infoCorreo = document.getElementById('modalResetInfoCorreo');
            const bloqueCodigo = document.getElementById('bloqueResetCodigoYPass');
            const bloqueBtn = document.getElementById('bloqueBtnModalReset');
            const inCod = document.getElementById('inputModalResetCodigo');

            const correo = inUser?.value.trim() || '';
            const website = inHp?.value || '';

            if (err) err.classList.add('d-none');
            if (infoCorreo) infoCorreo.classList.add('d-none');

            if (!correo) {
                if (err) {
                    err.textContent = 'Ingresa tu correo electrónico administrativo.';
                    err.classList.remove('d-none');
                }
                if (inUser) inUser.focus();
                return;
            }

            if (btn) btn.disabled = true;
            try {
                const { ok, data } = await this._postAuth('request_password_reset', { correo, website });
                if (!ok || !data || data.status !== 'success') {
                    if (err) {
                        err.textContent = (data && data.mensaje) || 'No se pudo enviar el código de verificación.';
                        err.classList.remove('d-none');
                    }
                    return;
                }
                if (infoCorreo) {
                    infoCorreo.textContent = data.mensaje || 'Código enviado. Revisa tu bandeja de entrada o spam.';
                    infoCorreo.classList.remove('d-none');
                }
                if (bloqueCodigo) bloqueCodigo.classList.remove('d-none');
                if (bloqueBtn) bloqueBtn.classList.remove('d-none');
                if (inCod) setTimeout(() => inCod.focus(), 80);
            } catch(e) {
                if (err) {
                    err.textContent = 'Error de conexión con el servidor.';
                    err.classList.remove('d-none');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        _validarRequisitosConIds: function(pass, ids) {
            pass = pass || '';
            const tieneMin10 = pass.length >= 10;
            const tieneMayus = /[A-Z]/.test(pass);
            const tieneMinus = /[a-z]/.test(pass);
            const tieneNum = /[0-9]/.test(pass);
            const tieneSimbolo = /[^A-Za-z0-9]/.test(pass);

            const actualizarItem = (id, cumple, texto) => {
                const el = document.getElementById(id);
                if (!el) return;
                if (cumple) {
                    el.className = 'text-success mb-1 fw-semibold';
                    el.innerHTML = `<i class="fa-solid fa-circle-check me-1 text-success"></i> ${texto}`;
                } else {
                    el.className = 'text-muted mb-1';
                    el.innerHTML = `<i class="fa-solid fa-circle-xmark me-1 text-danger"></i> ${texto}`;
                }
            };

            actualizarItem(ids.min, tieneMin10, 'Mínimo 10 caracteres');
            actualizarItem(ids.mayus, tieneMayus, 'Al menos una letra mayúscula (A-Z)');
            actualizarItem(ids.minus, tieneMinus, 'Al menos una letra minúscula (a-z)');
            actualizarItem(ids.num, tieneNum, 'Al menos un número (0-9)');
            actualizarItem(ids.simbolo, tieneSimbolo, 'Al menos un símbolo o carácter especial (!@#$%...)');

            return tieneMin10 && tieneMayus && tieneMinus && tieneNum && tieneSimbolo;
        },

        validarRequisitosInput: function(pass) {
            return this._validarRequisitosConIds(pass, {
                min: 'reqMin8',
                mayus: 'reqMayus',
                minus: 'reqMinus',
                num: 'reqNum',
                simbolo: 'reqSimbolo'
            });
        },

        validarRequisitosModal: function(pass) {
            return this._validarRequisitosConIds(pass, {
                min: 'modalReqMin',
                mayus: 'modalReqMayus',
                minus: 'modalReqMinus',
                num: 'modalReqNum',
                simbolo: 'modalReqSimbolo'
            });
        },

        procesarRestablecerModal: async function(event) {
            if (event && event.preventDefault) event.preventDefault();
            const inUser = document.getElementById('inputModalResetUsuario');
            const inCod = document.getElementById('inputModalResetCodigo');
            const inPass = document.getElementById('inputModalResetNuevaPass');
            const inConf = document.getElementById('inputModalResetConfirmPass');
            const inHp = document.getElementById('inputModalResetWebsite');
            const err = document.getElementById('modalResetError');
            const succ = document.getElementById('modalResetSuccess');
            const btn = document.getElementById('btnModalResetSubmit');

            const usuario = inUser?.value.trim() || '';
            const codigoVerif = inCod?.value.trim() || '';
            const nuevaPass = inPass?.value || '';
            const confPass = inConf?.value || '';
            const website = inHp?.value || '';

            if (err) err.classList.add('d-none');
            if (succ) succ.classList.add('d-none');

            if (!usuario || !codigoVerif) {
                if (err) {
                    err.textContent = 'Ingresa tu correo electrónico y el código de verificación enviado.';
                    err.classList.remove('d-none');
                }
                return false;
            }
            if (!this.validarRequisitosModal(nuevaPass)) {
                if (err) {
                    err.textContent = 'La nueva contraseña debe cumplir todos los requisitos de seguridad.';
                    err.classList.remove('d-none');
                }
                if (inPass) inPass.focus();
                return false;
            }
            if (nuevaPass !== confPass) {
                if (err) {
                    err.textContent = 'Las contraseñas ingresadas no coinciden.';
                    err.classList.remove('d-none');
                }
                if (inConf) inConf.focus();
                return false;
            }

            if (btn) btn.disabled = true;
            try {
                const { ok, data } = await this._postAuth('reset_password', {
                    correo: usuario,
                    codigo_correo: codigoVerif,
                    nueva_password: nuevaPass,
                    confirmar_password: confPass,
                    website
                });
                if (!ok || !data || data.status !== 'success') {
                    if (err) {
                        err.textContent = (data && data.mensaje) || 'No se pudo restablecer la contraseña.';
                        err.classList.remove('d-none');
                    }
                    return false;
                }
                if (inCod) inCod.value = '';
                if (inPass) inPass.value = '';
                if (inConf) inConf.value = '';
                if (succ) {
                    succ.textContent = data.mensaje || 'Contraseña actualizada. Redirigiendo al inicio de sesión...';
                    succ.classList.remove('d-none');
                }
                setTimeout(() => {
                    this.mostrarVistaLogin();
                    const userInput = document.getElementById('inputAdminUsername');
                    if (userInput) userInput.value = usuario;
                }, 1300);
            } catch(e) {
                if (err) {
                    err.textContent = 'Error de conexión con el servidor.';
                    err.classList.remove('d-none');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
            return false;
        },

        cargarVistaSeguridad: async function() {
            await this.verificarSesionServidor();
            const inCorreoActual = document.getElementById('inputSecCorreoActual');
            const msgCorreo = document.getElementById('msgSeguridadCorreo');
            const msgDev = document.getElementById('msgSeguridadDispositivos');
            if (inCorreoActual) {
                inCorreoActual.value = this._correoServidor || this._usuarioServidor || '';
            }
            if (msgCorreo) msgCorreo.classList.add('d-none');
            if (msgDev) msgDev.classList.add('d-none');

            this.cargarDispositivosAdmin();
            this.cargarLogsSeguridad();
        },

        cargarDispositivosAdmin: async function() {
            const cont = document.getElementById('listaDispositivosAdmin');
            if (!cont) return;
            try {
                const { ok, data } = await this._postAuth('list_devices', {});
                if (!ok || !data || data.status !== 'success') {
                    cont.innerHTML = '<div class="text-danger small py-2">No se pudieron cargar los dispositivos.</div>';
                    return;
                }
                const lista = Array.isArray(data.dispositivos) ? data.dispositivos : [];
                if (lista.length === 0) {
                    cont.innerHTML = '<div class="text-muted small py-2">No hay dispositivos registrados.</div>';
                    return;
                }
                let html = '<table class="table table-sm table-hover align-middle mb-0"><thead class="table-light small"><tr><th>Dispositivo</th><th>IP / Expira</th><th class="text-end">Acción</th></tr></thead><tbody>';
                lista.forEach(d => {
                    const rev = Number(d.revocado) === 1;
                    const badge = d.es_actual
                        ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Este dispositivo</span>'
                        : (rev ? '<span class="badge bg-secondary-subtle text-secondary">Revocado</span>' : '<span class="badge bg-info-subtle text-info-emphasis">Activo</span>');
                    const btn = !rev
                        ? `<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="AdminDatosUI.revocarDispositivo(${Number(d.id_dispositivo)})">Revocar</button>`
                        : '<span class="text-muted small">—</span>';
                    html += `<tr><td><div class="fw-semibold small">${this.escapeHtml(d.dispositivo_info)}</div>${badge}</td><td class="small text-muted"><div>${this.escapeHtml(d.ip_ultimo)}</div><div>Exp: ${this.escapeHtml(d.expira_en)}</div></td><td class="text-end">${btn}</td></tr>`;
                });
                html += '</tbody></table>';
                cont.innerHTML = html;
            } catch(e) {
                cont.innerHTML = '<div class="text-danger small py-2">Error al consultar dispositivos.</div>';
            }
        },

        revocarDispositivo: async function(idDispositivo) {
            const msg = document.getElementById('msgSeguridadDispositivos');
            try {
                const { ok, data } = await this._postAuth('revoke_device', { id_dispositivo: idDispositivo });
                if (ok && data && data.revoked_current) {
                    this.cerrarSesion();
                    return;
                }
                if (msg) {
                    msg.className = (ok && data && data.status === 'success') ? 'alert alert-success py-1 px-2 small mb-2' : 'alert alert-danger py-1 px-2 small mb-2';
                    msg.textContent = (data && data.mensaje) || 'Operación completada.';
                    msg.classList.remove('d-none');
                }
                this.cargarDispositivosAdmin();
                this.cargarLogsSeguridad();
            } catch(e) {}
        },

        revocarOtrosDispositivos: async function() {
            const msg = document.getElementById('msgSeguridadDispositivos');
            try {
                const { ok, data } = await this._postAuth('revoke_other_devices', {});
                if (msg) {
                    msg.className = (ok && data && data.status === 'success') ? 'alert alert-success py-1 px-2 small mb-2' : 'alert alert-danger py-1 px-2 small mb-2';
                    msg.textContent = (data && data.mensaje) || 'Operación completada.';
                    msg.classList.remove('d-none');
                }
                this.cargarDispositivosAdmin();
                this.cargarLogsSeguridad();
            } catch(e) {}
        },

        cargarLogsSeguridad: async function() {
            const cont = document.getElementById('listaLogsSeguridadAdmin');
            if (!cont) return;
            try {
                const { ok, data } = await this._postAuth('security_logs', {});
                if (!ok || !data || data.status !== 'success') {
                    cont.innerHTML = '<div class="text-danger small py-2">No se pudo cargar la bitácora de seguridad.</div>';
                    return;
                }
                const logs = Array.isArray(data.logs) ? data.logs : [];
                if (logs.length === 0) {
                    cont.innerHTML = '<div class="text-muted small py-2">No hay eventos de seguridad registrados aún.</div>';
                    return;
                }
                let html = '<table class="table table-sm table-hover align-middle mb-0"><thead class="table-light small"><tr><th>Fecha</th><th>Evento</th><th>IP</th><th>Detalle</th></tr></thead><tbody>';
                logs.forEach(l => {
                    const ev = String(l.evento || '');
                    const alerta = /FAIL|BOT|BLOQUEO|DENEGADO|REVOCAD/.test(ev);
                    const cls = alerta ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle';
                    html += `<tr><td class="small text-muted text-nowrap">${this.escapeHtml(l.fecha)}</td><td><span class="badge ${cls}">${this.escapeHtml(ev)}</span></td><td class="small text-nowrap">${this.escapeHtml(l.ip)}</td><td class="small text-muted">${this.escapeHtml(l.detalles)}</td></tr>`;
                });
                html += '</tbody></table>';
                cont.innerHTML = html;
            } catch(e) {
                cont.innerHTML = '<div class="text-danger small py-2">Error al cargar la bitácora de seguridad.</div>';
            }
        },

        // ==================== GESTIÓN DE USUARIAS (EXCLUSIVO ADMINISTRADORA PRINCIPAL) ====================

        _usuariosCache: [],
        _limiteUsuarias: 4,
        _totalUsuarias: 0,
        _usuarioPendienteEliminar: null,

        alternarVisibilidadInput: function(inputId, iconId) {
            const inp = document.getElementById(inputId);
            const ico = document.getElementById(iconId);
            if (!inp) return;
            const mostrar = inp.type === 'password';
            inp.type = mostrar ? 'text' : 'password';
            if (ico) {
                ico.classList.toggle('fa-eye', !mostrar);
                ico.classList.toggle('fa-eye-slash', mostrar);
            }
        },

        validarFormularioNuevoUsuario: function() {
            const inP1 = document.getElementById('inputNuevoUsuarioPass');
            const inP2 = document.getElementById('inputNuevoUsuarioPassConfirm');
            if (inP1) {
                const soloDig1 = inP1.value.replace(/\D+/g, '').slice(0, 6);
                if (inP1.value !== soloDig1) inP1.value = soloDig1;
            }
            if (inP2) {
                const soloDig2 = inP2.value.replace(/\D+/g, '').slice(0, 6);
                if (inP2.value !== soloDig2) inP2.value = soloDig2;
            }

            const p1 = inP1?.value || '';
            const p2 = inP2?.value || '';
            const formatoOk = /^\d{6}$/.test(p1);

            const hintEl = document.getElementById('usrRuleNumericHint');
            if (hintEl) {
                hintEl.classList.toggle('text-success', formatoOk);
                hintEl.classList.toggle('text-muted', !formatoOk);
            }

            const matchEl = document.getElementById('usrPassMatchMsg');
            if (matchEl) {
                if (!p2) {
                    matchEl.classList.add('d-none');
                } else {
                    const iguales = p1 === p2;
                    matchEl.textContent = iguales ? 'Las contraseñas coinciden.' : 'Las contraseñas aún no coinciden.';
                    matchEl.className = `small mt-1 ${iguales ? 'text-success fw-semibold' : 'text-danger fw-semibold'}`;
                }
            }
            return formatoOk && p1 === p2;
        },

        _actualizarCupoUsuariasUI: function(total, limite) {
            this._limiteUsuarias = Number(limite) > 0 ? Number(limite) : 4;
            this._totalUsuarias = Number(total) >= 0 ? Number(total) : 0;
            const lleno = this._totalUsuarias >= this._limiteUsuarias;

            const badgeCupo = document.getElementById('badgeCupoUsuarias');
            const footerCupo = document.getElementById('cupoFooterUsuariasAdmin');
            const btnGuardar = document.getElementById('btnCrearUsuarioAdmin');
            const btnNueva = document.getElementById('btnNuevaUsuariaScroll');

            const textoCupo = `${this._totalUsuarias} / ${this._limiteUsuarias} usuarias`;
            if (badgeCupo) {
                badgeCupo.textContent = lleno ? `${textoCupo} (límite alcanzado)` : textoCupo;
                badgeCupo.style.color = lleno ? '#c2185b' : '#5b21b6';
            }
            if (footerCupo) {
                footerCupo.textContent = `Cupo: ${textoCupo}`;
                footerCupo.style.color = lleno ? '#c2185b' : '#5b21b6';
            }
            if (btnGuardar) btnGuardar.disabled = lleno;
            if (btnNueva) btnNueva.disabled = lleno;
        },

        enfocarFormularioUsuaria: function() {
            const card = document.getElementById('cardCrearUsuariaForm');
            const inp = document.getElementById('inputNuevoUsuarioNombre');
            if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (inp) setTimeout(() => inp.focus(), 200);
        },

        generarPasswordAleatoriaSegura: function(longitud = 6) {
            const digitos = '0123456789';
            const randIdx = (max) => {
                if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
                    const arr = new Uint32Array(1);
                    window.crypto.getRandomValues(arr);
                    return arr[0] % max;
                }
                return Math.floor(Math.random() * max);
            };
            const len = Math.max(6, Math.min(6, longitud));
            let res = String(1 + randIdx(9));
            while (res.length < len) {
                res += digitos[randIdx(digitos.length)];
            }
            return res;
        },

        generarPasswordTemporalEnFormulario: function() {
            const pass = this.generarPasswordAleatoriaSegura(6);
            const inPass = document.getElementById('inputNuevoUsuarioPass');
            const inConf = document.getElementById('inputNuevoUsuarioPassConfirm');
            if (inPass) { inPass.value = pass; inPass.type = 'text'; }
            if (inConf) { inConf.value = pass; inConf.type = 'text'; }
            ['icoNuevoUsuarioPass', 'icoNuevoUsuarioPassConfirm'].forEach(id => {
                const ico = document.getElementById(id);
                if (ico) {
                    ico.classList.remove('fa-eye');
                    ico.classList.add('fa-eye-slash');
                }
            });
            this.validarFormularioNuevoUsuario();
            return pass;
        },

        cancelarFormularioUsuario: function() {
            ['inputNuevoUsuarioNombre', 'inputNuevoUsuarioUsername', 'inputNuevoUsuarioCorreo'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            const selRol = document.getElementById('selectNuevoUsuarioRol');
            if (selRol) selRol.value = 'Colaboradora';
            const sw = document.getElementById('inputNuevoUsuarioActivo');
            if (sw) sw.checked = true;
            const msgEl = document.getElementById('msgCrearUsuarioAdmin');
            if (msgEl) msgEl.classList.add('d-none');
            this.generarPasswordTemporalEnFormulario();
        },

        cargarVistaUsuarios: async function() {
            await this.verificarSesionServidor();
            if (!this._esAdminPrincipal) {
                if (window.AdminMenuDashboard) window.AdminMenuDashboard.seleccionar('inicio');
                return;
            }
            const inCorreoAdmin = document.getElementById('inputUsuarioCorreoAdmin');
            if (inCorreoAdmin) inCorreoAdmin.value = this._correoServidor || '';
            const msgForm = document.getElementById('msgCrearUsuarioAdmin');
            const msgList = document.getElementById('msgListaUsuariosAdmin');
            if (msgForm) msgForm.classList.add('d-none');
            if (msgList) msgList.classList.add('d-none');
            const buscador = document.getElementById('inputBuscarUsuariaAdmin');
            if (buscador) buscador.value = '';
            const inPass = document.getElementById('inputNuevoUsuarioPass');
            if (inPass && !inPass.value.trim()) {
                this.generarPasswordTemporalEnFormulario();
            } else {
                this.validarFormularioNuevoUsuario();
            }
            await this.cargarUsuariosAdmin();
        },

        filtrarTablaUsuariosAdmin: function(texto) {
            this._renderizarTablaUsuariosAdmin(this._usuariosCache, texto);
        },

        _renderizarTablaUsuariosAdmin: function(usuarios, filtroTexto = '') {
            const cont = document.getElementById('listaUsuariosAdmin');
            const contadorEl = document.getElementById('contadorUsuariasAdmin');
            if (!cont) return;

            const listaCompleta = Array.isArray(usuarios) ? usuarios : [];
            const q = String(filtroTexto || '').trim().toLowerCase();
            const lista = q === '' ? listaCompleta : listaCompleta.filter(u => {
                const blob = `${u.nombre_completo || ''} ${u.usuario || ''} ${u.correo || ''} ${u.rol || ''}`.toLowerCase();
                return blob.includes(q);
            });

            if (contadorEl) {
                contadorEl.textContent = `Mostrando ${lista.length} de ${listaCompleta.length} cuenta(s)`;
            }

            if (lista.length === 0) {
                cont.innerHTML = '<div class="text-muted small py-4 text-center">No se encontraron cuentas.</div>';
                return;
            }

            let html = '<table class="table table-hover usr-table"><thead><tr><th><i class="fa-solid fa-user me-1" style="color:#6d28d9;"></i> Usuaria</th><th><i class="fa-solid fa-envelope me-1" style="color:#6d28d9;"></i> Correo Electrónico</th><th><i class="fa-solid fa-users me-1" style="color:#6d28d9;"></i> Rol / Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>';
            lista.forEach(u => {
                const idU = Number(u.id_admin);
                const esAdmin = String(u.rol || '') === 'admin';
                const activo = Number(u.activo) === 1;
                const nombre = String(u.nombre_completo || u.usuario || 'Usuaria');
                const inicial = nombre.trim().charAt(0).toUpperCase() || 'U';
                const avatarHtml = (typeof u.foto_perfil === 'string' && u.foto_perfil.startsWith('data:image/'))
                    ? `<span class="usr-avatar-circle"><img src="${u.foto_perfil}" alt="Foto"></span>`
                    : `<span class="usr-avatar-circle">${this.escapeHtml(inicial)}</span>`;

                const rolTexto = this._etiquetaRolVisible(u.rol, esAdmin);
                const badgeRol = esAdmin
                    ? '<span class="usr-badge-admin">Administradora Principal</span>'
                    : `<span class="usr-badge-usuaria">${this.escapeHtml(rolTexto)}</span>`;
                const badgeEst = activo
                    ? '<span class="usr-badge-estado-ok"><i class="fa-solid fa-circle" style="font-size:0.48rem;"></i> Activa</span>'
                    : '<span class="usr-badge-estado-off"><i class="fa-solid fa-circle" style="font-size:0.48rem;"></i> Inactiva</span>';

                let accionesHtml = '<span class="text-muted small">Principal</span>';
                if (!esAdmin) {
                    const btnToggle = activo
                        ? `<button type="button" class="usr-action-icon-btn me-1" onclick="AdminDatosUI.cambiarEstadoUsuarioAdmin(${idU}, false)" title="Desactivar cuenta"><i class="fa-solid fa-user-slash"></i></button>`
                        : `<button type="button" class="usr-action-icon-btn me-1" onclick="AdminDatosUI.cambiarEstadoUsuarioAdmin(${idU}, true)" title="Activar cuenta"><i class="fa-solid fa-user-check"></i></button>`;
                    const btnDel = `<button type="button" class="usr-action-icon-btn is-danger" data-correo="${this.escapeHtml(u.correo || '')}" onclick="AdminDatosUI.eliminarUsuarioAdmin(${idU}, this.dataset.correo)" title="Eliminar usuaria"><i class="fa-solid fa-trash-can"></i></button>`;
                    accionesHtml = btnToggle + btnDel;
                }

                html += `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                ${avatarHtml}
                                <div>
                                    <div class="fw-bold small text-dark">${this.escapeHtml(nombre)}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">${this.escapeHtml(u.usuario || '')}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="small text-dark d-flex align-items-center gap-2">
                                <i class="fa-solid fa-envelope" style="color: #7c3aed; font-size: 0.78rem;"></i>
                                <span>${this.escapeHtml(u.correo || '')}</span>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column align-items-start gap-1">
                                ${badgeRol}
                                ${badgeEst}
                            </div>
                        </td>
                        <td class="text-end text-nowrap">${accionesHtml}</td>
                    </tr>
                `;
            });
            html += '</tbody></table>';
            cont.innerHTML = html;
        },

        cargarUsuariosAdmin: async function() {
            const cont = document.getElementById('listaUsuariosAdmin');
            if (!cont) return;
            try {
                const { ok, data } = await this._postAuth('list_users', {});
                if (!ok || !data || data.status !== 'success') {
                    cont.innerHTML = `<div class="text-danger small py-3 text-center">${this.escapeHtml((data && data.mensaje) || 'No se pudieron cargar las usuarias.')}</div>`;
                    return;
                }
                const inCorreoAdmin = document.getElementById('inputUsuarioCorreoAdmin');
                if (inCorreoAdmin && data.correo_admin) inCorreoAdmin.value = data.correo_admin;
                this._usuariosCache = Array.isArray(data.usuarios) ? data.usuarios : [];
                this._actualizarCupoUsuariasUI(data.total_usuarias, data.limite_usuarias);
                const filtro = document.getElementById('inputBuscarUsuariaAdmin')?.value || '';
                this._renderizarTablaUsuariosAdmin(this._usuariosCache, filtro);
            } catch(e) {
                cont.innerHTML = '<div class="text-danger small py-3 text-center">Error al consultar la lista de usuarias.</div>';
            }
        },

        crearNuevoUsuarioAdmin: async function() {
            const inCorreoAdmin = document.getElementById('inputUsuarioCorreoAdmin');
            const inNombre = document.getElementById('inputNuevoUsuarioNombre');
            const inUsername = document.getElementById('inputNuevoUsuarioUsername');
            const inCorreo = document.getElementById('inputNuevoUsuarioCorreo');
            const inPass = document.getElementById('inputNuevoUsuarioPass');
            const inConf = document.getElementById('inputNuevoUsuarioPassConfirm');
            const inRol = document.getElementById('selectNuevoUsuarioRol');
            const inActivo = document.getElementById('inputNuevoUsuarioActivo');
            const msgEl = document.getElementById('msgCrearUsuarioAdmin');
            const btn = document.getElementById('btnCrearUsuarioAdmin');

            const mostrarMsg = (ok, texto) => {
                if (!msgEl) return;
                msgEl.className = ok ? 'alert alert-success py-2 px-3 small mt-3 mb-0' : 'alert alert-danger py-2 px-3 small mt-3 mb-0';
                msgEl.textContent = texto;
                msgEl.classList.remove('d-none');
            };

            const correoAdmin = (inCorreoAdmin?.value || this._correoServidor || '').trim();
            const nombre = (inNombre?.value || '').trim();
            const usuario = (inUsername?.value || '').trim();
            const correo = (inCorreo?.value || '').trim();
            if (inPass && !inPass.value.trim()) {
                this.generarPasswordTemporalEnFormulario();
            }
            const password = inPass?.value || '';
            const confirmar = inConf?.value || '';
            const rol = (inRol?.value || 'Colaboradora').trim();
            const activo = inActivo ? (inActivo.checked ? 1 : 0) : 1;

            if (!this._esAdminPrincipal || !correoAdmin) {
                mostrarMsg(false, 'Solo la administradora principal puede crear usuarias.');
                return;
            }
            if (this._totalUsuarias >= this._limiteUsuarias) {
                mostrarMsg(false, `Se alcanzó el límite máximo de ${this._limiteUsuarias} usuarias. Elimina una existente para continuar.`);
                return;
            }
            if (!nombre || !usuario || !correo || !password || !confirmar) {
                mostrarMsg(false, 'Completa todos los campos obligatorios.');
                return;
            }
            if (!this.validarFormularioNuevoUsuario()) {
                mostrarMsg(false, 'La contraseña temporal debe ser de 6 dígitos numéricos y coincidir.');
                return;
            }

            if (btn) btn.disabled = true;
            try {
                const { ok, data } = await this._postAuth('create_user', {
                    correo_admin: correoAdmin,
                    nombre_completo: nombre,
                    usuario: usuario,
                    correo: correo,
                    password: password,
                    confirmar_password: confirmar,
                    rol: rol,
                    activo: activo
                });
                if (!ok || !data || data.status !== 'success') {
                    mostrarMsg(false, (data && data.mensaje) || 'No se pudo crear la usuaria.');
                    return;
                }
                this.cancelarFormularioUsuario();
                if (msgEl) msgEl.classList.add('d-none');
                this._usuariosCache = Array.isArray(data.usuarios) ? data.usuarios : [];
                this._actualizarCupoUsuariasUI(data.total_usuarias, data.limite_usuarias);
                const filtro = document.getElementById('inputBuscarUsuariaAdmin')?.value || '';
                this._renderizarTablaUsuariosAdmin(this._usuariosCache, filtro);
                this.mostrarToast(data.mensaje || 'Usuaria guardada con éxito.');
            } catch(e) {
                mostrarMsg(false, 'Error de conexión al guardar la usuaria.');
            } finally {
                if (btn) btn.disabled = this._totalUsuarias >= this._limiteUsuarias;
            }
        },

        cambiarEstadoUsuarioAdmin: async function(idAdmin, activar) {
            const msgEl = document.getElementById('msgListaUsuariosAdmin');
            try {
                const { ok, data } = await this._postAuth('toggle_user_status', {
                    id_admin: Number(idAdmin),
                    activo: activar ? 1 : 0
                });
                if (!ok || !data || data.status !== 'success') {
                    if (msgEl) {
                        msgEl.className = 'alert alert-danger py-1 px-2 small mb-2';
                        msgEl.textContent = (data && data.mensaje) || 'No se pudo actualizar el estado.';
                        msgEl.classList.remove('d-none');
                    }
                    return;
                }
                if (msgEl) msgEl.classList.add('d-none');
                if (Array.isArray(data.usuarios)) {
                    this._usuariosCache = data.usuarios;
                    this._actualizarCupoUsuariasUI(data.total_usuarias, data.limite_usuarias);
                    const filtro = document.getElementById('inputBuscarUsuariaAdmin')?.value || '';
                    this._renderizarTablaUsuariosAdmin(this._usuariosCache, filtro);
                }
                this.mostrarToast(data.mensaje || 'Estado actualizado.');
            } catch(e) {
                this.mostrarToast('Error de conexión al actualizar el estado.');
            }
        },

        eliminarUsuarioAdmin: function(idAdmin, correo) {
            this._usuarioPendienteEliminar = { id: Number(idAdmin), correo: correo || '' };
            const banner = document.getElementById('confirmEliminarUsuariaBanner');
            const msgEl = document.getElementById('msgListaUsuariosAdmin');
            if (msgEl) msgEl.classList.add('d-none');
            if (banner) {
                banner.classList.remove('d-none');
                banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        },

        cancelarEliminarUsuarioAdmin: function() {
            this._usuarioPendienteEliminar = null;
            const banner = document.getElementById('confirmEliminarUsuariaBanner');
            if (banner) banner.classList.add('d-none');
        },

        confirmarEliminarUsuarioAdmin: async function() {
            const pend = this._usuarioPendienteEliminar;
            if (!pend || !pend.id) {
                this.cancelarEliminarUsuarioAdmin();
                return;
            }
            const btn = document.getElementById('btnConfirmarEliminarUsuaria');
            const msgEl = document.getElementById('msgListaUsuariosAdmin');
            if (btn) btn.disabled = true;
            try {
                const { ok, data } = await this._postAuth('delete_user', { id_admin: Number(pend.id) });
                this.cancelarEliminarUsuarioAdmin();
                if (!ok || !data || data.status !== 'success') {
                    if (msgEl) {
                        msgEl.className = 'alert alert-danger py-1 px-2 small mb-2';
                        msgEl.textContent = (data && data.mensaje) || 'No se pudo eliminar la usuaria.';
                        msgEl.classList.remove('d-none');
                    }
                    return;
                }
                if (msgEl) msgEl.classList.add('d-none');
                if (Array.isArray(data.usuarios)) {
                    this._usuariosCache = data.usuarios;
                    this._actualizarCupoUsuariasUI(data.total_usuarias, data.limite_usuarias);
                    const filtro = document.getElementById('inputBuscarUsuariaAdmin')?.value || '';
                    this._renderizarTablaUsuariosAdmin(this._usuariosCache, filtro);
                }
                this.mostrarToast(data.mensaje || 'Usuaria eliminada correctamente.');
            } catch(e) {
                this.cancelarEliminarUsuarioAdmin();
                if (msgEl) {
                    msgEl.className = 'alert alert-danger py-1 px-2 small mb-2';
                    msgEl.textContent = 'Error de conexión al eliminar la usuaria.';
                    msgEl.classList.remove('d-none');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        actualizarCorreoAdmin: async function() {
            const inNuevo = document.getElementById('inputSecNuevoCorreo');
            const inPass = document.getElementById('inputSecCorreoPass');
            const msg = document.getElementById('msgSeguridadCorreo');
            const inActual = document.getElementById('inputSecCorreoActual');

            const nuevoCorreo = inNuevo?.value.trim() || '';
            const passwordActual = inPass?.value || '';

            const mostrarMsg = (texto, esError) => {
                if (!msg) return;
                msg.className = esError
                    ? 'alert alert-danger py-2 px-3 small mb-3'
                    : 'alert alert-success py-2 px-3 small mb-3';
                msg.textContent = texto;
                msg.classList.remove('d-none');
            };

            if (!nuevoCorreo || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(nuevoCorreo)) {
                mostrarMsg('Ingresa un correo electrónico válido.', true);
                if (inNuevo) inNuevo.focus();
                return;
            }
            if (!passwordActual) {
                mostrarMsg('Ingresa tu contraseña actual para confirmar.', true);
                if (inPass) inPass.focus();
                return;
            }

            try {
                const { ok, data } = await this._postAuth('update_email', {
                    nuevo_correo: nuevoCorreo,
                    password_actual: passwordActual
                });
                if (!ok || !data || data.status !== 'success') {
                    mostrarMsg((data && data.mensaje) || 'No se pudo actualizar el correo.', true);
                    return;
                }
                this._correoServidor = data.correo || nuevoCorreo;
                if (inActual) inActual.value = this._correoServidor;
                if (inNuevo) inNuevo.value = '';
                if (inPass) inPass.value = '';
                mostrarMsg(data.mensaje || 'Correo actualizado correctamente.', false);
            } catch(e) {
                mostrarMsg('Error de conexión al actualizar el correo.', true);
            }
        },

        procesarRestablecerPassword: async function() {
            const inActual = document.getElementById('inputSecPassActual');
            const inPass = document.getElementById('inputResetNuevaPass');
            const inConf = document.getElementById('inputResetConfirmPass');
            const err = document.getElementById('adminResetError');
            const succ = document.getElementById('adminResetSuccess');

            const passActual = inActual?.value || '';
            const nuevaPass = inPass?.value || '';
            const confPass = inConf?.value || '';

            if (err) err.classList.add('d-none');
            if (succ) succ.classList.add('d-none');

            if (!passActual) {
                if (err) {
                    err.textContent = 'Ingresa tu contraseña actual.';
                    err.classList.remove('d-none');
                }
                if (inActual) inActual.focus();
                return;
            }

            const cumpleReq = this.validarRequisitosInput(nuevaPass);
            if (!cumpleReq) {
                if (err) {
                    err.textContent = 'La nueva contraseña debe cumplir todos los requisitos de seguridad.';
                    err.classList.remove('d-none');
                }
                if (inPass) inPass.focus();
                return;
            }

            if (nuevaPass !== confPass) {
                if (err) {
                    err.textContent = 'Las contraseñas ingresadas no coinciden.';
                    err.classList.remove('d-none');
                }
                if (inConf) inConf.focus();
                return;
            }

            try {
                const { ok, data } = await this._postAuth('change_password', {
                    password_actual: passActual,
                    nueva_password: nuevaPass,
                    confirmar_password: confPass
                });

                if (!ok || !data || data.status !== 'success') {
                    if (err) {
                        err.textContent = (data && data.mensaje) || 'No se pudo actualizar la contraseña.';
                        err.classList.remove('d-none');
                    }
                    return;
                }

                if (this._correoServidor || this._usuarioServidor) {
                    await this._guardarCredencialesNavegador(null, this._correoServidor || this._usuarioServidor, nuevaPass);
                }

                if (inActual) inActual.value = '';
                if (inPass) {
                    inPass.value = '';
                    this._aplicarMascaraPasswordAdmin(inPass, true);
                }
                if (inConf) {
                    inConf.value = '';
                    this._aplicarMascaraPasswordAdmin(inConf, true);
                }
                ['toggleResetNewIcon', 'toggleResetConfirmIcon'].forEach(icoId => {
                    const ico = document.getElementById(icoId);
                    if (ico) {
                        ico.classList.remove('fa-eye-slash');
                        ico.classList.add('fa-eye');
                    }
                });
                this.validarRequisitosInput('');
                this.validarCoincidenciaPassword();

                if (succ) {
                    succ.textContent = data.mensaje || 'Contraseña actualizada correctamente.';
                    succ.classList.remove('d-none');
                }
            } catch(e) {
                if (err) {
                    err.textContent = 'Error de conexión con el servidor.';
                    err.classList.remove('d-none');
                }
            }
        },

        abrirModalAdmin: function() {
            if (!this._sesionServidorActiva) {
                this.solicitarAccesoAdmin(true);
                return;
            }
            sessionStorage.setItem('plataforma_admin_modal_abierto', 'true');
            try { history.replaceState(null, document.title, '#admin'); } catch(e) {}
            this.cerrarModalPin();

            const adminModalEl = document.getElementById('modalAdmin');
            if (!adminModalEl) return;

            ['modalAdminPin', 'modalNacional', 'modalEstatal', 'modalTematico'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    if (window.bootstrap && bootstrap.Modal) {
                        const inst = bootstrap.Modal.getInstance(el);
                        if (inst) {
                            try { inst.hide(); } catch(err) {}
                        }
                    }
                    el.classList.remove('show');
                    el.style.display = 'none';
                    el.setAttribute('aria-hidden', 'true');
                }
            });

            document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
            document.body.classList.remove('modal-open');

            if (window.bootstrap && bootstrap.Modal) {
                this.modalAdminBootstrap = bootstrap.Modal.getOrCreateInstance(adminModalEl, {
                    backdrop: false,
                    keyboard: false
                });
                this.modalAdminBootstrap.show();
            }

            this.cargarFotoPerfil();
            
            const det = document.getElementById('adminPantallaDetalle');
            if (det) det.classList.remove('d-none');
            const dash = document.getElementById('adminPantallaDashboard');
            if (dash) dash.classList.add('d-none');

            // Visualización directa garantizada
            adminModalEl.classList.add('show');
            adminModalEl.style.display = 'block';
            adminModalEl.removeAttribute('aria-hidden');
            document.body.classList.add('modal-open');

            if (window.AdminMenuDashboard && typeof window.AdminMenuDashboard.seleccionar === 'function') {
                const catGuardada = sessionStorage.getItem('plataforma_admin_categoria');
                window.AdminMenuDashboard.seleccionar(catGuardada || 'inicio');
            }
        },

        cerrarModalAdmin: function() {
            sessionStorage.setItem('plataforma_admin_modal_abierto', 'false');
            const adminModalEl = document.getElementById('modalAdmin');
            if (adminModalEl) {
                if (window.bootstrap && bootstrap.Modal) {
                    const inst = bootstrap.Modal.getInstance(adminModalEl);
                    if (inst) {
                        try { inst.hide(); } catch(err) {}
                    }
                }
                adminModalEl.classList.remove('show');
                adminModalEl.style.display = 'none';
                adminModalEl.setAttribute('aria-hidden', 'true');
            }
            document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');

            if (window.location.hash === '#admin') {
                try {
                    history.replaceState(null, document.title, window.location.pathname + window.location.search);
                } catch(e) {}
            }
        },

        cerrarSesion: async function() {
            try {
                await this._postAuth('logout', {});
            } catch(e) {}
            this._sesionServidorActiva = false;
            this._usuarioServidor = '';
            this._correoServidor = '';
            this._nombreServidor = '';
            this._rolServidor = '';
            this._esAdminPrincipal = false;
            this.sincronizarPerfilYPermisosRol();
            this._limpiarClavesInsegurasLegacy();
            sessionStorage.removeItem('plataforma_admin_categoria');
            sessionStorage.removeItem('plataforma_admin_modal_abierto');
            const pinInput = document.getElementById('inputAdminPin');
            if (pinInput) pinInput.value = '';
            this.cerrarModalAdmin();
            this.mostrarToast('Sesión cerrada de forma segura.');
        },

        // RECALCULOS AUTOMATICOS Y GESTION DE VISTAS DEL ADMIN
       
        recalcularNacional: function(origen) {
            const elTotal = document.getElementById('inputAdminPobTotal');
            const elMujeres = document.getElementById('inputAdminMujeres');
            const elHombres = document.getElementById('inputAdminHombres');
            if (!elTotal || !elMujeres || !elHombres) return;

            let total = parseFloat(elTotal.value);
            if (isNaN(total)) total = 0;
            let mujeres = parseFloat(elMujeres.value);
            if (isNaN(mujeres)) mujeres = 0;
            let hombres = parseFloat(elHombres.value);
            if (isNaN(hombres)) hombres = 0;

            if (origen === 'mujeres' && total > 0) {
                hombres = Math.max(0, total - mujeres);
                elHombres.value = Math.round(hombres);
            } else if (origen === 'hombres' && total > 0) {
                mujeres = Math.max(0, total - hombres);
                elMujeres.value = Math.round(mujeres);
            }


            const pM = total > 0 ? ((mujeres / total) * 100).toFixed(1) + '%' : '0.0%';
            const pH = total > 0 ? ((hombres / total) * 100).toFixed(1) + '%' : '0.0%';
            const rel = mujeres > 0 ? ((hombres / mujeres) * 100).toFixed(1) : '100.0';

            const spanM = document.getElementById('calcNacPctMujeres');
            const spanH = document.getElementById('calcNacPctHombres');
            const spanR = document.getElementById('calcNacRelacion');
            if (spanM) spanM.textContent = pM;
            if (spanH) spanH.textContent = pH;
            if (spanR) spanR.textContent = rel;

            if (window.AdminMenuDashboard) {
                const k1 = document.getElementById('kpiCard1Val');
                const k2 = document.getElementById('kpiCard2Val');
                const k3 = document.getElementById('kpiCard3Val');
                if (k1) k1.textContent = total.toLocaleString('es-MX');
                if (k2) k2.textContent = mujeres.toLocaleString('es-MX');
                if (k3) k3.textContent = hombres.toLocaleString('es-MX');
            }
        },

        recalcularEstatal: function(origen) {
            const elTotal = document.getElementById('inputAdminOaxTotal');
            const elMujeres = document.getElementById('inputAdminOaxMujeres');
            const elHombres = document.getElementById('inputAdminOaxHombres');
            if (!elTotal || !elMujeres || !elHombres) return;

            let total = parseFloat(elTotal.value);
            if (isNaN(total)) total = 0;
            let mujeres = parseFloat(elMujeres.value);
            if (isNaN(mujeres)) mujeres = 0;
            let hombres = parseFloat(elHombres.value);
            if (isNaN(hombres)) hombres = 0;

            if (origen === 'mujeres' && total > 0) {
                hombres = Math.max(0, total - mujeres);
                elHombres.value = Math.round(hombres);
            } else if (origen === 'hombres' && total > 0) {
                mujeres = Math.max(0, total - hombres);
                elMujeres.value = Math.round(mujeres);
            }

            const pM = total > 0 ? ((mujeres / total) * 100).toFixed(1) + '%' : '0.0%';
            const pH = total > 0 ? ((hombres / total) * 100).toFixed(1) + '%' : '0.0%';
            const rel = mujeres > 0 ? ((hombres / mujeres) * 100).toFixed(1) : '100.0';

            const spanM = document.getElementById('calcEstPctMujeres');
            const spanH = document.getElementById('calcEstPctHombres');
            const spanR = document.getElementById('calcEstRelacion');
            if (spanM) spanM.textContent = pM;
            if (spanH) spanH.textContent = pH;
            if (spanR) spanR.textContent = rel;

            if (window.AdminMenuDashboard) {
                const k1 = document.getElementById('kpiCard1Val');
                const k2 = document.getElementById('kpiCard2Val');
                const k3 = document.getElementById('kpiCard3Val');
                if (k1) k1.textContent = total.toLocaleString('es-MX');
                if (k2) k2.textContent = mujeres.toLocaleString('es-MX');
                if (k3) k3.textContent = hombres.toLocaleString('es-MX');
            }
        },

        poblarSelectorEstados: function() {
            const sel = document.getElementById('selectAdminEstado');
            if (!sel) return;

            sel.innerHTML = '';
            const optTotal = document.createElement('option');
            optTotal.value = 'nacional';
            optTotal.textContent = 'Estados Unidos Mexicanos (Total Nacional)';
            sel.appendChild(optTotal);

            const estados = AdminDatos.getEstados() || [];
            const sorted = [...estados].sort((a, b) => {
                const nA = a.nombre || a.id;
                const nB = b.nombre || b.id;
                return nA.localeCompare(nB, 'es');
            });

            sorted.forEach(est => {
                const opt = document.createElement('option');
                opt.value = est.id;
                opt.textContent = est.nombre || est.id;
                sel.appendChild(opt);
            });
        },

        cambiarEstadoNacional: function(clave) {
            let est;
            if (clave === 'nacional' || clave === 'MX-NAC') {
                est = AdminDatos.getNacional();
            } else {
                est = AdminDatos.getEstado(clave);
            }
            if (!est) return;

            const elTotal = document.getElementById('inputAdminPobTotal');
            const elMujeres = document.getElementById('inputAdminMujeres');
            const elHombres = document.getElementById('inputAdminHombres');
            if (elTotal) elTotal.value = est.pob || 0;
            if (elMujeres) elMujeres.value = est.mujeres || 0;
            if (elHombres) elHombres.value = est.hombres || 0;

            this.recalcularNacional('total');
        },

        cargarNacionalEnFormulario: function() {
            this.poblarSelectorEstados();
            const sel = document.getElementById('selectAdminEstado');
            const clave = sel ? sel.value : 'nacional';
            this.cambiarEstadoNacional(clave);
        },

        cargarEstatalEnFormulario: function() {
            const oax = AdminDatos.getEstatal() || {};
            const elTotal = document.getElementById('inputAdminOaxTotal');
            const elMujeres = document.getElementById('inputAdminOaxMujeres');
            const elHombres = document.getElementById('inputAdminOaxHombres');
            if (elTotal) elTotal.value = oax.pob || 4132148;
            if (elMujeres) elMujeres.value = oax.mujeres || 2157305;
            if (elHombres) elHombres.value = oax.hombres || 1974843;
            this.recalcularEstatal('total');
        },

        guardarNacional: function() {
            const sel = document.getElementById('selectAdminEstado');
            const clave = sel ? sel.value : 'nacional';
            const total = parseFloat(document.getElementById('inputAdminPobTotal')?.value) || 0;
            const mujeres = parseFloat(document.getElementById('inputAdminMujeres')?.value) || 0;
            const hombres = parseFloat(document.getElementById('inputAdminHombres')?.value) || 0;

            if (clave === 'nacional' || clave === 'MX-NAC') {
                AdminDatos.guardarNacional(total, mujeres, hombres);
                this.mostrarToast('Guardado con exito');
            } else {
                AdminDatos.guardarEstado(clave, { pob: total, mujeres: mujeres, hombres: hombres });
                const est = AdminDatos.getEstado(clave);
                const nombreEst = est ? est.nombre : clave;
                this.mostrarToast('Datos de ' + nombreEst + ' guardados con éxito.');
            }
        },

        guardarEstatal: function() {
            const total = parseFloat(document.getElementById('inputAdminOaxTotal')?.value) || 0;
            const mujeres = parseFloat(document.getElementById('inputAdminOaxMujeres')?.value) || 0;
            const hombres = parseFloat(document.getElementById('inputAdminOaxHombres')?.value) || 0;

            AdminDatos.guardarEstatal({ pob: total, mujeres: mujeres, hombres: hombres });
            this.mostrarToast('Guardado con éxito.');
        },

        cargarAtendidasEnFormulario: function() {
            const datos = {
                mujeres_adultas: 4,
                adolescentes: 2,
                madres_tutoras: 2,
                ninas_ninos: 27
            };
            try {
                const raw = dbGet('gesmujer_atendidas_datos');
                if (raw) {
                    Object.assign(datos, JSON.parse(raw));
                }
            } catch (error) {
                console.error('No se pudieron cargar los datos de Atendidas:', error);
            }

            Object.keys(datos).forEach(campo => {
                const input = document.getElementById('atendidas_' + campo);
                if (input) input.value = datos[campo];
            });
            this.actualizarAtendidasEnPortal(datos);
        },

        actualizarAtendidasEnPortal: function(datos) {
            const tema = window.datosTematicos?.atendidas;
            if (!tema) return;

            const valores = [
                Number(datos.mujeres_adultas),
                Number(datos.adolescentes),
                Number(datos.madres_tutoras),
                Number(datos.ninas_ninos)
            ];
            tema.kpiTotal.valor = String(valores.reduce((total, valor) => total + valor, 0));
            tema.graficaPrincipal.data = valores;
        },

        guardarAtendidas: function() {
            const campos = ['mujeres_adultas', 'adolescentes', 'madres_tutoras', 'ninas_ninos'];
            const datos = {};
            for (const campo of campos) {
                const input = document.getElementById('atendidas_' + campo);
                const valor = input ? Number(input.value) : NaN;
                if (!input || input.value.trim() === '' || !Number.isSafeInteger(valor) || valor < 0) {
                    this.mostrarToast('Ingresa cantidades enteras iguales o mayores que cero para Atendidas.');
                    return;
                }
                datos[campo] = valor;
            }

            this._capturarBaselineSiFalta('atendidas');
            this._guardarCategoriaConHistorial('atendidas', datos);
            this.actualizarAtendidasEnPortal(datos);
            this.mostrarToast('Datos de Atendidas guardados correctamente.');
        },

        cargarDatosCisges: function(categoria) {
            const campos = this._camposCisges[categoria];
            if (!campos) return;

            let guardados = {};
            try {
                const raw = dbGet('gesmujer_' + categoria + '_datos');
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                        throw new Error('El formato guardado no es válido.');
                    }
                    guardados = parsed;
                }
            } catch (error) {
                console.error('No se pudieron cargar los datos de ' + categoria + ':', error);
            }

            const datos = {};
            campos.forEach(campo => {
                const input = document.getElementById(campo);
                const valor = Number(guardados[campo] !== undefined ? guardados[campo] : (input ? input.value : 0));
                if (!Number.isSafeInteger(valor) || valor < 0) {
                    console.error('El valor guardado para ' + campo + ' no es un entero no negativo.');
                    datos[campo] = 0;
                } else {
                    datos[campo] = valor;
                }
                if (input) input.value = datos[campo];
            });
            this.actualizarCisgesEnPortal(categoria, datos);
        },

        actualizarCisgesEnPortal: function(categoria, datos) {
            const tema = window.datosTematicos?.[categoria];
            const campos = this._camposCisges[categoria];
            if (!tema || !campos) return;

            const valores = campos.map(campo => Number(datos[campo]));
            tema.kpiTotal.valor = String(valores.reduce((total, valor) => total + valor, 0));
            tema.graficaPrincipal.data = valores;
        },

        guardarDatosCisges: function(categoria) {
            const campos = this._camposCisges[categoria];
            if (!campos) return;

            const datos = {};
            for (const campo of campos) {
                const input = document.getElementById(campo);
                const valor = input ? Number(input.value) : NaN;
                if (!input || input.value.trim() === '' || !Number.isSafeInteger(valor) || valor < 0) {
                    this.mostrarToast('Ingresa cantidades enteras iguales o mayores que cero.');
                    return;
                }
                datos[campo] = valor;
            }

            this._capturarBaselineSiFalta(categoria);
            this._guardarCategoriaConHistorial(categoria, datos);
            this.actualizarCisgesEnPortal(categoria, datos);
            this.mostrarToast('Datos de ' + categoria + ' guardados correctamente.');
        },

        // Carga y guardado de Salud (6 categorías)
        cargarSaludEnFormulario: function() {
            try {
                const raw = dbGet('gesmujer_salud_datos');
                if (raw) {
                    const d = JSON.parse(raw);
                    Object.keys(d).forEach(k => {
                        const el = document.getElementById(k);
                        if (el) el.value = d[k];
                    });
                }
            } catch(e) {}
        },

        guardarSalud: function() {
            const data = {};
            document.querySelectorAll('#adminView_salud input[type="number"]').forEach(el => {
                data[el.id] = parseFloat(el.value) || 0;
            });
            this._guardarCategoriaConHistorial('salud', data);
            if (typeof window.renderizarSaludINEGI === 'function') {
                window.renderizarSaludINEGI();
            }
            this.mostrarToast('Guardado con éxito.');
        },

        // Carga y guardado de Educación 
        cargarEducacionEnFormulario: function() {
            try {
                const raw = dbGet('gesmujer_educacion_datos');
                if (raw) {
                    const d = JSON.parse(raw);
                    Object.keys(d).forEach(k => {
                        const el = document.getElementById(k);
                        if (el) el.value = d[k];
                    });
                }
            } catch(e) {}
        },

        guardarEducacion: function() {
            const ids = [
                'edu_aptitud_sabe', 'edu_aptitud_nosabe', 'edu_aptitud_noesp',
                'edu_alfa_si', 'edu_alfa_no', 'edu_alfa_noesp',
                'edu_mat_inicial', 'edu_mat_preescolar', 'edu_mat_primaria', 'edu_mat_secundaria', 'edu_mat_mediasup', 'edu_mat_superior',
                'edu_esc_sinesc', 'edu_esc_basica', 'edu_esc_mediasup', 'edu_esc_superior', 'edu_esc_noesp',
                'edu_asist_si', 'edu_asist_no', 'edu_asist_noesp'
            ];
            const data = {};
            ids.forEach(id => {
                const el = document.getElementById(id);
                if (el) data[id] = parseFloat(el.value) || 0;
            });
            this._guardarCategoriaConHistorial('educacion', data);
            if (typeof window.renderizarEducacionINEGI === 'function') {
                window.renderizarEducacionINEGI();
            }
            this.mostrarToast('Guardado con éxito.');
        },

        // Carga y guardado de Vivienda 
        cargarViviendaEnFormulario: function() {
            try {
                const raw = dbGet('gesmujer_vivienda_datos');
                if (raw) {
                    const d = JSON.parse(raw);
                    Object.keys(d).forEach(k => {
                        const el = document.getElementById(k);
                        if (el) el.value = d[k];
                    });
                }
            } catch(e) {}
        },

        guardarVivienda: function() {
            const ids = [
                'viv_serv_electricidad', 'viv_serv_sanitario', 'viv_serv_drenaje', 'viv_serv_agua',
                'viv_pisos_firme', 'viv_pisos_tierra', 'viv_pisos_noesp'
            ];
            const data = {};
            ids.forEach(id => {
                const el = document.getElementById(id);
                if (el) data[id] = parseFloat(el.value) || 0;
            });
            this._guardarCategoriaConHistorial('vivienda', data);
            if (typeof window.renderizarViviendaINEGI === 'function') {
                window.renderizarViviendaINEGI();
            }
            this.mostrarToast('Guardado con éxito.');
        },

        // Carga y guardado de Ingreso 
        renderizarDesocupacionAnios: function(anios, d) {
            const cont = document.getElementById('contenedorDesocupacionAnios');
            if (!cont) return;

            const colores = ['#2b7a78', '#0077b6', '#7b1fa2', '#e65100'];
            let html = '';

            anios.forEach((yr, idx) => {
                const color = colores[idx % colores.length];
                const esUltimo = (idx === anios.length - 1);
                const etiqueta = esUltimo ? `Año ${yr} (Trimestres vigentes):` : `Año ${yr} (Trimestres I a IV):`;

                html += `<div class="row g-2 mb-2">
                    <div class="col-12 fw-bold small text-muted" style="color: ${color};">${etiqueta}</div>`;

                for (let q = 1; q <= 4; q++) {
                    const id = `desoc_${yr}_${q}`;
                    let val = '';
                    if (d && d[id] !== undefined && d[id] !== null) {
                        val = d[id];
                    } else {
                        const elExistente = document.getElementById(id);
                        if (elExistente) val = elExistente.value;
                    }
                    html += `<div class="col-3"><input type="number" step="0.01" id="${id}" class="form-control form-control-sm" placeholder="${yr}-${q===1?'I':q===2?'II':q===3?'III':'IV'}" value="${val !== undefined ? val : ''}"></div>`;
                }
                html += `</div>`;
            });

            cont.innerHTML = html;

            // Actualizar el formulario dinámico para el siguiente año
            const siguienteAnio = anios[anios.length - 1] + 1;
            const inputNuevoAnio = document.getElementById('desoc_nuevo_anio');
            if (inputNuevoAnio) {
                inputNuevoAnio.value = siguienteAnio;
                inputNuevoAnio.placeholder = `Año (ej. ${siguienteAnio})`;
            }
            const lblNuevoAnio = inputNuevoAnio?.closest('.p-2')?.querySelector('.fw-bold');
            if (lblNuevoAnio) {
                lblNuevoAnio.innerHTML = `<i class="fa-solid fa-plus-circle me-1"></i> Registrar Próximo Año (Ej. ${siguienteAnio}):`;
            }
            const smallDepuracion = inputNuevoAnio?.closest('.p-2')?.querySelector('small');
            if (smallDepuracion) {
                smallDepuracion.remove();
            }
        },

        cargarIngresoEnFormulario: function() {
            try {
                let d = {};
                const raw = dbGet('gesmujer_ingreso_datos');
                if (raw) {
                    d = JSON.parse(raw);
                    Object.keys(d).forEach(k => {
                        const el = document.getElementById(k);
                        if (el && d[k] !== undefined && d[k] !== null) el.value = d[k];
                    });
                }

                // Ventana de los 4 años activos en Desocupación
                const anios = (d && Array.isArray(d.desoc_anios) && d.desoc_anios.length >= 4)
                    ? d.desoc_anios.slice(-4)
                    : [2023, 2024, 2025, 2026];

                this.renderizarDesocupacionAnios(anios, d);

                // Ventana de 4 años en Ocupación 
                const aniosOcup = (d && Array.isArray(d.ocup_anios) && d.ocup_anios.length > 0)
                    ? d.ocup_anios.slice(-4)
                    : [2006, 2011, 2016, 2021];
                this.renderizarIngresoOcupacionAnios(aniosOcup, d);
            } catch(e) {
                console.error('Error al cargar ingreso:', e);
            }
        },

        renderizarIngresoOcupacionAnios: function(anios, d) {
            const cont = document.getElementById('contenedorIngresoOcupacionAnios');
            if (!cont) return;

            const defaultsAsal = { 2006: 39.9, 2011: 50.5, 2016: 60.9, 2021: 50.8 };
            const defaultsInf = { 2006: 60.1, 2011: 49.3, 2016: 39.1, 2021: 49.2 };

            let html = '';
            anios.forEach((yr) => {
                let vAsal = (d && d[`ing_ocu_asalariada_${yr}`] !== undefined)
                    ? d[`ing_ocu_asalariada_${yr}`]
                    : ((d && d[`violencia_asalariada_${yr}`] !== undefined) ? d[`violencia_asalariada_${yr}`] : (defaultsAsal[yr] ?? ''));
                let vInf = (d && d[`ing_ocu_informal_${yr}`] !== undefined)
                    ? d[`ing_ocu_informal_${yr}`]
                    : ((d && d[`violencia_informal_${yr}`] !== undefined) ? d[`violencia_informal_${yr}`] : (defaultsInf[yr] ?? ''));

                html += `<div class="p-2 border rounded-2 mb-2 bg-white">
                    <div class="fw-bold small text-muted mb-1" style="color: #2e7d32;">Año ${yr}:</div>
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <label class="small text-muted d-block">Empleada / Asalariada (%):</label>
                            <input type="number" step="0.1" id="ing_ocu_asalariada_${yr}" class="form-control form-control-sm" value="${vAsal}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="small text-muted d-block">Cuenta propia / Informal (%):</label>
                            <input type="number" step="0.1" id="ing_ocu_informal_${yr}" class="form-control form-control-sm" value="${vInf}">
                        </div>
                    </div>
                </div>`;
            });
            cont.innerHTML = html;

            const inputNuevoAnio = document.getElementById('ing_ocu_nuevo_anio');
            if (inputNuevoAnio && anios.length > 0) {
                const prox = anios[anios.length - 1] + 1;
                inputNuevoAnio.placeholder = `Año (ej. ${prox})`;
            }
        },

        agregarAnioIngresoOcupacion: function() {
            const anioInp = document.getElementById('ing_ocu_nuevo_anio');
            const asalInp = document.getElementById('ing_ocu_nuevo_asalariada');
            const infInp = document.getElementById('ing_ocu_nuevo_informal');
            const anio = parseInt(anioInp?.value, 10);
            if (!anio || isNaN(anio)) {
                this.mostrarToast('Ingresa un año válido.');
                return;
            }

            let d = {};
            try {
                const raw = dbGet('gesmujer_ingreso_datos');
                if (raw) d = JSON.parse(raw);
            } catch(e) {}

            let anios = (Array.isArray(d.ocup_anios) && d.ocup_anios.length > 0) ? [...d.ocup_anios] : [2006, 2011, 2016, 2021];
            if (!anios.includes(anio)) {
                anios.push(anio);
                anios.sort((a, b) => a - b);
            }
            if (anios.length > 4) {
                anios = anios.slice(-4);
            }

            d.ocup_anios = anios;
            if (asalInp && asalInp.value !== '') d[`ing_ocu_asalariada_${anio}`] = parseFloat(asalInp.value) || 0;
            if (infInp && infInp.value !== '') d[`ing_ocu_informal_${anio}`] = parseFloat(infInp.value) || 0;

            this._guardarCategoriaConHistorial('ingreso', d);

            if (anioInp) anioInp.value = '';
            if (asalInp) asalInp.value = '';
            if (infInp) infInp.value = '';

            this.renderizarIngresoOcupacionAnios(anios, d);
            if (typeof window.renderizarIngresoINEGI === 'function') {
                window.renderizarIngresoINEGI();
            }
            this.mostrarToast(`Año ${anio} agregado correctamente a Ocupación.`);
        },

        guardarIngreso: function() {
            const idsRubros = ['ing_rubro_trabajo', 'ing_rubro_renta', 'ing_rubro_transf', 'ing_rubro_alquiler', 'ing_rubro_otros'];
            let prevData = {};
            try {
                const rawPrev = dbGet('gesmujer_ingreso_datos');
                if (rawPrev) prevData = JSON.parse(rawPrev);
            } catch(e) {}

            const data = Object.assign({}, prevData);
            idsRubros.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    const val = parseFloat(el.value);
                    data[id] = !isNaN(val) ? val : 0;
                }
            });

            // Desocupación
            let aniosActivos = (Array.isArray(prevData.desoc_anios) && prevData.desoc_anios.length >= 4)
                ? [...prevData.desoc_anios.slice(-4)]
                : [2023, 2024, 2025, 2026];

            aniosActivos.forEach(yr => {
                for (let q = 1; q <= 4; q++) {
                    const id = 'desoc_' + yr + '_' + q;
                    const el = document.getElementById(id);
                    if (el && el.value !== '') {
                        const v = parseFloat(el.value);
                        data[id] = !isNaN(v) ? v : 0;
                    }
                }
            });

            const nuevoAnio = parseInt(document.getElementById('desoc_nuevo_anio')?.value, 10);
            const q1Val = document.getElementById('desoc_nuevo_q1')?.value;
            const q2Val = document.getElementById('desoc_nuevo_q2')?.value;
            const q3Val = document.getElementById('desoc_nuevo_q3')?.value;
            const q4Val = document.getElementById('desoc_nuevo_q4')?.value;

            if (nuevoAnio && nuevoAnio > aniosActivos[aniosActivos.length - 1] && (q1Val !== '' || q2Val !== '' || q3Val !== '' || q4Val !== '')) {
                if (q1Val !== '') data['desoc_' + nuevoAnio + '_1'] = parseFloat(q1Val) || 0;
                if (q2Val !== '') data['desoc_' + nuevoAnio + '_2'] = parseFloat(q2Val) || 0;
                if (q3Val !== '') data['desoc_' + nuevoAnio + '_3'] = parseFloat(q3Val) || 0;
                if (q4Val !== '') data['desoc_' + nuevoAnio + '_4'] = parseFloat(q4Val) || 0;

                aniosActivos = [...aniosActivos, nuevoAnio].slice(-4);
                data.desoc_anios = aniosActivos;

                ['desoc_nuevo_q1', 'desoc_nuevo_q2', 'desoc_nuevo_q3', 'desoc_nuevo_q4'].forEach(qid => {
                    const elQ = document.getElementById(qid);
                    if (elQ) elQ.value = '';
                });
            } else {
                data.desoc_anios = aniosActivos;
            }

            // Ocupación 
            let aniosOcup = (Array.isArray(prevData.ocup_anios) && prevData.ocup_anios.length > 0)
                ? [...prevData.ocup_anios.slice(-4)]
                : [2006, 2011, 2016, 2021];

            aniosOcup.forEach(yr => {
                const elAsal = document.getElementById('ing_ocu_asalariada_' + yr);
                if (elAsal && elAsal.value !== '') data['ing_ocu_asalariada_' + yr] = parseFloat(elAsal.value) || 0;
                const elInf = document.getElementById('ing_ocu_informal_' + yr);
                if (elInf && elInf.value !== '') data['ing_ocu_informal_' + yr] = parseFloat(elInf.value) || 0;
            });

            const nuevoAnioOcup = parseInt(document.getElementById('ing_ocu_nuevo_anio')?.value, 10);
            const valAsalOcup = document.getElementById('ing_ocu_nuevo_asalariada')?.value;
            const valInfOcup = document.getElementById('ing_ocu_nuevo_informal')?.value;
            if (nuevoAnioOcup && (valAsalOcup !== '' || valInfOcup !== '')) {
                if (valAsalOcup !== '') data['ing_ocu_asalariada_' + nuevoAnioOcup] = parseFloat(valAsalOcup) || 0;
                if (valInfOcup !== '') data['ing_ocu_informal_' + nuevoAnioOcup] = parseFloat(valInfOcup) || 0;
                if (!aniosOcup.includes(nuevoAnioOcup)) aniosOcup.push(nuevoAnioOcup);
                aniosOcup.sort((a, b) => a - b);
                aniosOcup = aniosOcup.slice(-4);
            }
            data.ocup_anios = aniosOcup;

            this._guardarCategoriaConHistorial('ingreso', data);

            this.renderizarDesocupacionAnios(aniosActivos, data);
            this.renderizarIngresoOcupacionAnios(aniosOcup, data);

            if (typeof window.renderizarIngresoINEGI === 'function') {
                window.renderizarIngresoINEGI();
            }

            this.mostrarToast('Guardado con éxito.');
        },

        // Valores por defecto de Lenguas Indígenas oficiales 
        obtenerLenguasDefault: function() {
            return {
                lenguas_mono_2010: 128050,
                lenguas_mono_2020: 87809,
                lenguas_monolingues_2010: 128050,
                lenguas_monolingues_2020: 87809,
                lenguas_cond_si: 29.39,
                lenguas_cond_no: 70.29,
                lenguas_cond_noesp: 0.32,
                lenguas_auto_habla_si: 97.76,
                lenguas_auto_habla_no: 2.13,
                lenguas_auto_habla_noesp: 0.11,
                lenguas_auto_nohabla_si: 56.52,
                lenguas_auto_nohabla_no: 43.17,
                lenguas_auto_nohabla_noesp: 0.32,
                lenguas_auto_noesp_si: 4.72,
                lenguas_auto_noesp_no: 8.04,
                lenguas_auto_noesp_noesp: 87.24,
                lenguas_comp_entiende: 9.76,
                lenguas_comp_noentiende: 89.79,
                lenguas_comp_noesp: 0.45
            };
        },

        // Carga y guardado de Lenguas Indígenas
        cargarLenguasEnFormulario: function() {
            try {
                const defaults = this.obtenerLenguasDefault();
                let d = defaults;
                const raw = dbGet('gesmujer_lenguas_datos');
                if (raw) {
                    const parsed = JSON.parse(raw);
                    d = Object.assign({}, defaults, parsed);
                }
                Object.keys(d).forEach(k => {
                    const el = document.getElementById(k);
                    if (el) el.value = d[k];
                });

                const monoAnios = (Array.isArray(d.mono_anios) && d.mono_anios.length > 0)
                    ? d.mono_anios.slice(-4)
                    : [2010, 2020];
                this.renderizarLenguasMonoAnios(monoAnios, d);
            } catch(e) {}
        },

        renderizarLenguasMonoAnios: function(anios, d) {
            const cont = document.getElementById('contenedorLenguasMonoAnios');
            if (!cont) return;

            const defaultsMono = { 2010: 128050, 2020: 87809 };
            let html = '';
            anios.forEach(yr => {
                let v = (d && d[`lenguas_mono_${yr}`] !== undefined)
                    ? d[`lenguas_mono_${yr}`]
                    : ((d && d[`lenguas_monolingues_${yr}`] !== undefined) ? d[`lenguas_monolingues_${yr}`] : (defaultsMono[yr] ?? ''));
                html += `<div class="p-2 border rounded-2 mb-2 bg-white">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-4 fw-bold small text-muted" style="color: #7b1fa2;">Año ${yr}:</div>
                        <div class="col-12 col-md-8">
                            <label class="small text-muted d-block">Población (personas):</label>
                            <input type="number" step="1" id="lenguas_mono_${yr}" class="form-control form-control-sm" value="${v}">
                        </div>
                    </div>
                </div>`;
            });
            cont.innerHTML = html;

            const inputNuevoAnio = document.getElementById('lenguas_mono_nuevo_anio');
            if (inputNuevoAnio && anios.length > 0) {
                const prox = anios[anios.length - 1] + 1;
                inputNuevoAnio.placeholder = `Año (ej. ${prox})`;
            }
        },

        agregarAnioLenguasMono: function() {
            const anioInp = document.getElementById('lenguas_mono_nuevo_anio');
            const valInp = document.getElementById('lenguas_mono_nuevo_val');
            const anio = parseInt(anioInp?.value, 10);
            if (!anio || isNaN(anio)) {
                this.mostrarToast('Ingresa un año válido.');
                return;
            }

            let d = {};
            try {
                const raw = dbGet('gesmujer_lenguas_datos');
                if (raw) d = JSON.parse(raw);
            } catch(e) {}

            let anios = (Array.isArray(d.mono_anios) && d.mono_anios.length > 0) ? [...d.mono_anios] : [2010, 2020];
            if (!anios.includes(anio)) {
                anios.push(anio);
                anios.sort((a, b) => a - b);
            }
            if (anios.length > 4) {
                anios = anios.slice(-4);
            }
            d.mono_anios = anios;
            if (valInp && valInp.value !== '') d[`lenguas_mono_${anio}`] = parseFloat(valInp.value) || 0;

            this._guardarCategoriaConHistorial('lenguas', d);

            if (anioInp) anioInp.value = '';
            if (valInp) valInp.value = '';

            this.renderizarLenguasMonoAnios(anios, d);
            if (typeof window.renderizarLenguasINEGI === 'function') {
                window.renderizarLenguasINEGI();
            }
            this.mostrarToast(`Año ${anio} agregado correctamente a Lenguas Indígenas.`);
        },

        guardarLenguas: function() {
            const ids = [
                'lenguas_cond_si', 'lenguas_cond_no', 'lenguas_cond_noesp',
                'lenguas_auto_habla_si', 'lenguas_auto_habla_no', 'lenguas_auto_habla_noesp',
                'lenguas_auto_nohabla_si', 'lenguas_auto_nohabla_no', 'lenguas_auto_nohabla_noesp',
                'lenguas_auto_noesp_si', 'lenguas_auto_noesp_no', 'lenguas_auto_noesp_noesp',
                'lenguas_comp_entiende', 'lenguas_comp_noentiende', 'lenguas_comp_noesp'
            ];
            let prevData = {};
            try {
                const rawPrev = dbGet('gesmujer_lenguas_datos');
                if (rawPrev) prevData = JSON.parse(rawPrev);
            } catch(e) {}
            const data = Object.assign({}, prevData);
            ids.forEach(id => {
                const el = document.getElementById(id);
                if (el) data[id] = parseFloat(el.value) || 0;
            });

            let monoAnios = (Array.isArray(prevData.mono_anios) && prevData.mono_anios.length > 0)
                ? [...prevData.mono_anios.slice(-4)]
                : [2010, 2020];

            monoAnios.forEach(yr => {
                const el = document.getElementById('lenguas_mono_' + yr);
                if (el && el.value !== '') data['lenguas_mono_' + yr] = parseFloat(el.value) || 0;
            });

            const nuevoMonoAnio = parseInt(document.getElementById('lenguas_mono_nuevo_anio')?.value, 10);
            const nuevoMonoVal = document.getElementById('lenguas_mono_nuevo_val')?.value;
            if (nuevoMonoAnio && nuevoMonoVal !== '') {
                data['lenguas_mono_' + nuevoMonoAnio] = parseFloat(nuevoMonoVal) || 0;
                if (!monoAnios.includes(nuevoMonoAnio)) monoAnios.push(nuevoMonoAnio);
                monoAnios.sort((a, b) => a - b);
                monoAnios = monoAnios.slice(-4);
            }
            data.mono_anios = monoAnios;

            this._guardarCategoriaConHistorial('lenguas', data);
            this.renderizarLenguasMonoAnios(monoAnios, data);
            if (typeof window.renderizarLenguasINEGI === 'function') {
                window.renderizarLenguasINEGI();
            }
            this.mostrarToast('Guardado con éxito.');
        },

        // Valores por defecto de Violencia 
        obtenerViolenciaDefault: function() {
            return {
                violencia_psico_2006: 15.8,
                violencia_psico_2016: 8.7,
                violencia_psico_2021: 9.8,
                violencia_econ_2006: 0.8,
                violencia_econ_2016: 4.1,
                violencia_econ_2021: 2.8,
                violencia_fisica_2006: 2.7,
                violencia_fisica_2016: 2.9,
                violencia_fisica_2021: 2.7,
                violencia_total_2006: 16.3,
                violencia_total_2016: 11.3,
                violencia_total_2021: 12.0,
                violencia_suicidio_2022: 32,
                violencia_suicidio_2023: 42,
                violencia_suicidio_2024: 33,
                violencia_homicidio_2022: 123,
                violencia_homicidio_2023: 95,
                violencia_homicidio_2024: 93,
                violencia_accidentes_2022: 414,
                violencia_accidentes_2023: 461,
                violencia_accidentes_2024: 443,
                violencia_infancia_total_2016: 44.9,
                violencia_infancia_total_2021: 46.1,
                violencia_infancia_psico_2016: 24.2,
                violencia_infancia_psico_2021: 24.4,
                violencia_infancia_fisica_2016: 38.5,
                violencia_infancia_fisica_2021: 38.9,
                violencia_infancia_sexual_2016: 7.3,
                violencia_infancia_sexual_2021: 9.8,
                violencia_vida_2006: 61.2,
                violencia_vida_2011: 55.7,
                violencia_vida_2016: 63.7,
                violencia_vida_2021: 67.1
            };
        },

        cargarViolenciaEnFormulario: function() {
            try {
                const defaults = this.obtenerViolenciaDefault();
                let d = defaults;
                const raw = dbGet('gesmujer_violencia_datos');
                if (raw) {
                    const parsed = JSON.parse(raw);
                    d = Object.assign({}, defaults, parsed);
                }
                const famAnios = (Array.isArray(d.fam_anios) && d.fam_anios.length > 0) ? d.fam_anios.slice(-4) : [2006, 2016, 2021];
                const defAnios = (Array.isArray(d.def_anios) && d.def_anios.length > 0) ? d.def_anios.slice(-4) : [2022, 2023, 2024];
                const infAnios = (Array.isArray(d.inf_anios) && d.inf_anios.length > 0) ? d.inf_anios.slice(-4) : [2016, 2021];
                const vidaAnios = (Array.isArray(d.vida_anios) && d.vida_anios.length > 0) ? d.vida_anios.slice(-4) : [2006, 2011, 2016, 2021];

                this.renderizarViolenciaFamAnios(famAnios, d);
                this.renderizarViolenciaDefAnios(defAnios, d);
                this.renderizarViolenciaInfAnios(infAnios, d);
                this.renderizarViolenciaVidaAnios(vidaAnios, d);
            } catch(e) {
                console.error('Error al cargar violencia:', e);
            }
        },

        renderizarViolenciaFamAnios: function(anios, d) {
            const cont = document.getElementById('contenedorViolenciaFamAnios');
            if (!cont) return;

            const defaults = {
                2006: { psico: 15.8, econ: 0.8, fisica: 2.7, total: 16.3 },
                2016: { psico: 8.7, econ: 4.1, fisica: 2.9, total: 11.3 },
                2021: { psico: 9.8, econ: 2.8, fisica: 2.7, total: 12.0 }
            };

            let html = '';
            anios.forEach(yr => {
                const p = (d && d[`violencia_psico_${yr}`] !== undefined) ? d[`violencia_psico_${yr}`] : (defaults[yr]?.psico ?? '');
                const e = (d && d[`violencia_econ_${yr}`] !== undefined) ? d[`violencia_econ_${yr}`] : (defaults[yr]?.econ ?? '');
                const f = (d && d[`violencia_fisica_${yr}`] !== undefined) ? d[`violencia_fisica_${yr}`] : (defaults[yr]?.fisica ?? '');
                const t = (d && d[`violencia_total_${yr}`] !== undefined) ? d[`violencia_total_${yr}`] : (defaults[yr]?.total ?? '');

                html += `<div class="p-2 border rounded-2 mb-2 bg-white">
                    <div class="fw-bold small text-muted mb-1" style="color: #c2185b;">Año ${yr}:</div>
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Psicológica:</label>
                            <input type="number" step="0.1" id="violencia_psico_${yr}" class="form-control form-control-sm" value="${p}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Econ./Patrim.:</label>
                            <input type="number" step="0.1" id="violencia_econ_${yr}" class="form-control form-control-sm" value="${e}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Física:</label>
                            <input type="number" step="0.1" id="violencia_fisica_${yr}" class="form-control form-control-sm" value="${f}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Total en Familia:</label>
                            <input type="number" step="0.1" id="violencia_total_${yr}" class="form-control form-control-sm" value="${t}">
                        </div>
                    </div>
                </div>`;
            });
            cont.innerHTML = html;

            const inputNuevoAnio = document.getElementById('viol_fam_nuevo_anio');
            if (inputNuevoAnio && anios.length > 0) {
                const prox = anios[anios.length - 1] + 1;
                inputNuevoAnio.placeholder = `Año (ej. ${prox})`;
            }
        },

        agregarAnioViolenciaFam: function() {
            const anioInp = document.getElementById('viol_fam_nuevo_anio');
            const pInp = document.getElementById('viol_fam_nuevo_psico');
            const eInp = document.getElementById('viol_fam_nuevo_econ');
            const fInp = document.getElementById('viol_fam_nuevo_fisica');
            const tInp = document.getElementById('viol_fam_nuevo_total');
            const anio = parseInt(anioInp?.value, 10);
            if (!anio || isNaN(anio)) {
                this.mostrarToast('Ingresa un año válido.');
                return;
            }

            let d = {};
            try {
                const raw = dbGet('gesmujer_violencia_datos');
                if (raw) d = JSON.parse(raw);
            } catch(e) {}

            let anios = (Array.isArray(d.fam_anios) && d.fam_anios.length > 0) ? [...d.fam_anios] : [2006, 2016, 2021];
            if (!anios.includes(anio)) {
                anios.push(anio);
                anios.sort((a, b) => a - b);
            }
            if (anios.length > 4) {
                anios = anios.slice(-4);
            }
            d.fam_anios = anios;
            if (pInp && pInp.value !== '') d[`violencia_psico_${anio}`] = parseFloat(pInp.value) || 0;
            if (eInp && eInp.value !== '') d[`violencia_econ_${anio}`] = parseFloat(eInp.value) || 0;
            if (fInp && fInp.value !== '') d[`violencia_fisica_${anio}`] = parseFloat(fInp.value) || 0;
            if (tInp && tInp.value !== '') d[`violencia_total_${anio}`] = parseFloat(tInp.value) || 0;

            this._guardarCategoriaConHistorial('violencia', d);

            [anioInp, pInp, eInp, fInp, tInp].forEach(el => { if (el) el.value = ''; });

            this.renderizarViolenciaFamAnios(anios, d);
            if (typeof window.renderizarViolenciaINEGI === 'function') {
                window.renderizarViolenciaINEGI();
            }
            this.mostrarToast(`Año ${anio} agregado correctamente a Violencia Familiar.`);
        },

        renderizarViolenciaDefAnios: function(anios, d) {
            const cont = document.getElementById('contenedorViolenciaDefAnios');
            if (!cont) return;

            const defaults = {
                2022: { suicidio: 32, homicidio: 123, accidentes: 414 },
                2023: { suicidio: 42, homicidio: 95, accidentes: 461 },
                2024: { suicidio: 33, homicidio: 93, accidentes: 443 }
            };

            let html = '';
            anios.forEach(yr => {
                const s = (d && d[`violencia_suicidio_${yr}`] !== undefined) ? d[`violencia_suicidio_${yr}`] : (defaults[yr]?.suicidio ?? '');
                const h = (d && d[`violencia_homicidio_${yr}`] !== undefined) ? d[`violencia_homicidio_${yr}`] : (defaults[yr]?.homicidio ?? '');
                const a = (d && d[`violencia_accidentes_${yr}`] !== undefined) ? d[`violencia_accidentes_${yr}`] : (defaults[yr]?.accidentes ?? '');

                html += `<div class="p-2 border rounded-2 mb-2 bg-white">
                    <div class="fw-bold small text-muted mb-1" style="color: #00897b;">Año ${yr}:</div>
                    <div class="row g-2">
                        <div class="col-12 col-md-4">
                            <label class="small text-muted d-block">Suicidio:</label>
                            <input type="number" step="1" id="violencia_suicidio_${yr}" class="form-control form-control-sm" value="${s}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="small text-muted d-block">Homicidio:</label>
                            <input type="number" step="1" id="violencia_homicidio_${yr}" class="form-control form-control-sm" value="${h}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="small text-muted d-block">Accidentes:</label>
                            <input type="number" step="1" id="violencia_accidentes_${yr}" class="form-control form-control-sm" value="${a}">
                        </div>
                    </div>
                </div>`;
            });
            cont.innerHTML = html;

            const inputNuevoAnio = document.getElementById('viol_def_nuevo_anio');
            if (inputNuevoAnio && anios.length > 0) {
                const prox = anios[anios.length - 1] + 1;
                inputNuevoAnio.placeholder = `Año (ej. ${prox})`;
            }
        },

        agregarAnioViolenciaDef: function() {
            const anioInp = document.getElementById('viol_def_nuevo_anio');
            const sInp = document.getElementById('viol_def_nuevo_suicidio');
            const hInp = document.getElementById('viol_def_nuevo_homicidio');
            const aInp = document.getElementById('viol_def_nuevo_accidentes');
            const anio = parseInt(anioInp?.value, 10);
            if (!anio || isNaN(anio)) {
                this.mostrarToast('Ingresa un año válido.');
                return;
            }

            let d = {};
            try {
                const raw = dbGet('gesmujer_violencia_datos');
                if (raw) d = JSON.parse(raw);
            } catch(e) {}

            let anios = (Array.isArray(d.def_anios) && d.def_anios.length > 0) ? [...d.def_anios] : [2022, 2023, 2024];
            if (!anios.includes(anio)) {
                anios.push(anio);
                anios.sort((a, b) => a - b);
            }
            if (anios.length > 4) {
                anios = anios.slice(-4);
            }
            d.def_anios = anios;
            if (sInp && sInp.value !== '') d[`violencia_suicidio_${anio}`] = parseFloat(sInp.value) || 0;
            if (hInp && hInp.value !== '') d[`violencia_homicidio_${anio}`] = parseFloat(hInp.value) || 0;
            if (aInp && aInp.value !== '') d[`violencia_accidentes_${anio}`] = parseFloat(aInp.value) || 0;

            this._guardarCategoriaConHistorial('violencia', d);

            [anioInp, sInp, hInp, aInp].forEach(el => { if (el) el.value = ''; });

            this.renderizarViolenciaDefAnios(anios, d);
            if (typeof window.renderizarViolenciaINEGI === 'function') {
                window.renderizarViolenciaINEGI();
            }
            this.mostrarToast(`Año ${anio} agregado correctamente a Defunciones.`);
        },

        renderizarViolenciaInfAnios: function(anios, d) {
            const cont = document.getElementById('contenedorViolenciaInfAnios');
            if (!cont) return;

            const defaults = {
                2016: { total: 44.9, psico: 24.2, fisica: 38.5, sexual: 7.3 },
                2021: { total: 46.1, psico: 24.4, fisica: 38.9, sexual: 9.8 }
            };

            let html = '';
            anios.forEach(yr => {
                const tot = (d && d[`violencia_infancia_total_${yr}`] !== undefined) ? d[`violencia_infancia_total_${yr}`] : (defaults[yr]?.total ?? '');
                const psi = (d && d[`violencia_infancia_psico_${yr}`] !== undefined) ? d[`violencia_infancia_psico_${yr}`] : (defaults[yr]?.psico ?? '');
                const fis = (d && d[`violencia_infancia_fisica_${yr}`] !== undefined) ? d[`violencia_infancia_fisica_${yr}`] : (defaults[yr]?.fisica ?? '');
                const sex = (d && d[`violencia_infancia_sexual_${yr}`] !== undefined) ? d[`violencia_infancia_sexual_${yr}`] : (defaults[yr]?.sexual ?? '');

                html += `<div class="p-2 border rounded-2 mb-2 bg-white">
                    <div class="fw-bold small text-muted mb-1" style="color: #7b1fa2;">Año ${yr}:</div>
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Total Infancia (%):</label>
                            <input type="number" step="0.1" id="violencia_infancia_total_${yr}" class="form-control form-control-sm" value="${tot}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Psicológica (%):</label>
                            <input type="number" step="0.1" id="violencia_infancia_psico_${yr}" class="form-control form-control-sm" value="${psi}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Física (%):</label>
                            <input type="number" step="0.1" id="violencia_infancia_fisica_${yr}" class="form-control form-control-sm" value="${fis}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="small text-muted d-block">Sexual (%):</label>
                            <input type="number" step="0.1" id="violencia_infancia_sexual_${yr}" class="form-control form-control-sm" value="${sex}">
                        </div>
                    </div>
                </div>`;
            });
            cont.innerHTML = html;

            const inputNuevoAnio = document.getElementById('viol_inf_nuevo_anio');
            if (inputNuevoAnio && anios.length > 0) {
                const prox = anios[anios.length - 1] + 1;
                inputNuevoAnio.placeholder = `Año (ej. ${prox})`;
            }
        },

        agregarAnioViolenciaInf: function() {
            const anioInp = document.getElementById('viol_inf_nuevo_anio');
            const totInp = document.getElementById('viol_inf_nuevo_total');
            const psiInp = document.getElementById('viol_inf_nuevo_psico');
            const fisInp = document.getElementById('viol_inf_nuevo_fisica');
            const sexInp = document.getElementById('viol_inf_nuevo_sexual');
            const anio = parseInt(anioInp?.value, 10);
            if (!anio || isNaN(anio)) {
                this.mostrarToast('Ingresa un año válido.');
                return;
            }

            let d = {};
            try {
                const raw = dbGet('gesmujer_violencia_datos');
                if (raw) d = JSON.parse(raw);
            } catch(e) {}

            let anios = (Array.isArray(d.inf_anios) && d.inf_anios.length > 0) ? [...d.inf_anios] : [2016, 2021];
            if (!anios.includes(anio)) {
                anios.push(anio);
                anios.sort((a, b) => a - b);
            }
            if (anios.length > 4) {
                anios = anios.slice(-4);
            }
            d.inf_anios = anios;
            if (totInp && totInp.value !== '') d[`violencia_infancia_total_${anio}`] = parseFloat(totInp.value) || 0;
            if (psiInp && psiInp.value !== '') d[`violencia_infancia_psico_${anio}`] = parseFloat(psiInp.value) || 0;
            if (fisInp && fisInp.value !== '') d[`violencia_infancia_fisica_${anio}`] = parseFloat(fisInp.value) || 0;
            if (sexInp && sexInp.value !== '') d[`violencia_infancia_sexual_${anio}`] = parseFloat(sexInp.value) || 0;

            this._guardarCategoriaConHistorial('violencia', d);

            [anioInp, totInp, psiInp, fisInp, sexInp].forEach(el => { if (el) el.value = ''; });

            this.renderizarViolenciaInfAnios(anios, d);
            if (typeof window.renderizarViolenciaINEGI === 'function') {
                window.renderizarViolenciaINEGI();
            }
            this.mostrarToast(`Año ${anio} agregado correctamente a Violencia en la Infancia.`);
        },

        renderizarViolenciaVidaAnios: function(anios, d) {
            const cont = document.getElementById('contenedorViolenciaVidaAnios');
            if (!cont) return;

            const defaults = { 2006: 61.2, 2011: 55.7, 2016: 63.7, 2021: 67.1 };
            const colores = ['#7b1fa2', '#00897b', '#c2185b', '#e65100'];

            let html = '';
            anios.forEach((yr, idx) => {
                const color = colores[idx % colores.length];
                const v = (d && d[`violencia_vida_${yr}`] !== undefined) ? d[`violencia_vida_${yr}`] : (defaults[yr] ?? '');

                html += `<div class="p-2 border rounded-2 mb-2 bg-white">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-4 fw-bold small text-muted" style="color: ${color};">Año ${yr}:</div>
                        <div class="col-12 col-md-8">
                            <label class="small text-muted d-block">Prevalencia Total (%):</label>
                            <input type="number" step="0.1" id="violencia_vida_${yr}" class="form-control form-control-sm" value="${v}">
                        </div>
                    </div>
                </div>`;
            });
            cont.innerHTML = html;

            const inputNuevoAnio = document.getElementById('viol_vida_nuevo_anio');
            if (inputNuevoAnio && anios.length > 0) {
                const prox = anios[anios.length - 1] + 1;
                inputNuevoAnio.placeholder = `Año (ej. ${prox})`;
            }
        },

        agregarAnioViolenciaVida: function() {
            const anioInp = document.getElementById('viol_vida_nuevo_anio');
            const valInp = document.getElementById('viol_vida_nuevo_val');
            const anio = parseInt(anioInp?.value, 10);
            if (!anio || isNaN(anio)) {
                this.mostrarToast('Ingresa un año válido.');
                return;
            }

            let d = {};
            try {
                const raw = dbGet('gesmujer_violencia_datos');
                if (raw) d = JSON.parse(raw);
            } catch(e) {}

            let anios = (Array.isArray(d.vida_anios) && d.vida_anios.length > 0) ? [...d.vida_anios] : [2006, 2011, 2016, 2021];
            if (!anios.includes(anio)) {
                anios.push(anio);
                anios.sort((a, b) => a - b);
            }
            if (anios.length > 4) {
                anios = anios.slice(-4);
            }
            d.vida_anios = anios;
            if (valInp && valInp.value !== '') d[`violencia_vida_${anio}`] = parseFloat(valInp.value) || 0;

            this._guardarCategoriaConHistorial('violencia', d);

            if (anioInp) anioInp.value = '';
            if (valInp) valInp.value = '';

            this.renderizarViolenciaVidaAnios(anios, d);
            if (typeof window.renderizarViolenciaINEGI === 'function') {
                window.renderizarViolenciaINEGI();
            }
            this.mostrarToast(`Año ${anio} agregado correctamente a Prevalencia de Vida.`);
        },

        guardarViolencia: function() {
            let prevData = {};
            try {
                const rawPrev = dbGet('gesmujer_violencia_datos');
                if (rawPrev) prevData = JSON.parse(rawPrev);
            } catch(e) {}
            const data = Object.assign({}, prevData);

            // Fam
            let famAnios = (Array.isArray(prevData.fam_anios) && prevData.fam_anios.length > 0) ? [...prevData.fam_anios.slice(-4)] : [2006, 2016, 2021];
            famAnios.forEach(yr => {
                ['violencia_psico_', 'violencia_econ_', 'violencia_fisica_', 'violencia_total_'].forEach(pref => {
                    const el = document.getElementById(pref + yr);
                    if (el && el.value !== '') data[pref + yr] = parseFloat(el.value) || 0;
                });
            });
            const nuevoFamAnio = parseInt(document.getElementById('viol_fam_nuevo_anio')?.value, 10);
            if (nuevoFamAnio) {
                ['viol_fam_nuevo_psico', 'viol_fam_nuevo_econ', 'viol_fam_nuevo_fisica', 'viol_fam_nuevo_total'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el && el.value !== '') {
                        const targetKey = id.replace('viol_fam_nuevo_', 'violencia_') + '_' + nuevoFamAnio;
                        data[targetKey] = parseFloat(el.value) || 0;
                    }
                });
                if (!famAnios.includes(nuevoFamAnio)) famAnios.push(nuevoFamAnio);
                famAnios.sort((a, b) => a - b);
                famAnios = famAnios.slice(-4);
            }
            data.fam_anios = famAnios;

            // Def
            let defAnios = (Array.isArray(prevData.def_anios) && prevData.def_anios.length > 0) ? [...prevData.def_anios.slice(-4)] : [2022, 2023, 2024];
            defAnios.forEach(yr => {
                ['violencia_suicidio_', 'violencia_homicidio_', 'violencia_accidentes_'].forEach(pref => {
                    const el = document.getElementById(pref + yr);
                    if (el && el.value !== '') data[pref + yr] = parseFloat(el.value) || 0;
                });
            });
            const nuevoDefAnio = parseInt(document.getElementById('viol_def_nuevo_anio')?.value, 10);
            if (nuevoDefAnio) {
                ['viol_def_nuevo_suicidio', 'viol_def_nuevo_homicidio', 'viol_def_nuevo_accidentes'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el && el.value !== '') {
                        const targetKey = id.replace('viol_def_nuevo_', 'violencia_') + '_' + nuevoDefAnio;
                        data[targetKey] = parseFloat(el.value) || 0;
                    }
                });
                if (!defAnios.includes(nuevoDefAnio)) defAnios.push(nuevoDefAnio);
                defAnios.sort((a, b) => a - b);
                defAnios = defAnios.slice(-4);
            }
            data.def_anios = defAnios;

            // Inf
            let infAnios = (Array.isArray(prevData.inf_anios) && prevData.inf_anios.length > 0) ? [...prevData.inf_anios.slice(-4)] : [2016, 2021];
            infAnios.forEach(yr => {
                ['violencia_infancia_total_', 'violencia_infancia_psico_', 'violencia_infancia_fisica_', 'violencia_infancia_sexual_'].forEach(pref => {
                    const el = document.getElementById(pref + yr);
                    if (el && el.value !== '') data[pref + yr] = parseFloat(el.value) || 0;
                });
            });
            const nuevoInfAnio = parseInt(document.getElementById('viol_inf_nuevo_anio')?.value, 10);
            if (nuevoInfAnio) {
                ['viol_inf_nuevo_total', 'viol_inf_nuevo_psico', 'viol_inf_nuevo_fisica', 'viol_inf_nuevo_sexual'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el && el.value !== '') {
                        const targetKey = id.replace('viol_inf_nuevo_', 'violencia_infancia_') + '_' + nuevoInfAnio;
                        data[targetKey] = parseFloat(el.value) || 0;
                    }
                });
                if (!infAnios.includes(nuevoInfAnio)) infAnios.push(nuevoInfAnio);
                infAnios.sort((a, b) => a - b);
                infAnios = infAnios.slice(-4);
            }
            data.inf_anios = infAnios;

            // Vida
            let vidaAnios = (Array.isArray(prevData.vida_anios) && prevData.vida_anios.length > 0) ? [...prevData.vida_anios.slice(-4)] : [2006, 2011, 2016, 2021];
            vidaAnios.forEach(yr => {
                const el = document.getElementById('violencia_vida_' + yr);
                if (el && el.value !== '') data['violencia_vida_' + yr] = parseFloat(el.value) || 0;
            });
            const nuevoVidaAnio = parseInt(document.getElementById('viol_vida_nuevo_anio')?.value, 10);
            const nuevoVidaVal = document.getElementById('viol_vida_nuevo_val')?.value;
            if (nuevoVidaAnio && nuevoVidaVal !== '') {
                data['violencia_vida_' + nuevoVidaAnio] = parseFloat(nuevoVidaVal) || 0;
                if (!vidaAnios.includes(nuevoVidaAnio)) vidaAnios.push(nuevoVidaAnio);
                vidaAnios.sort((a, b) => a - b);
                vidaAnios = vidaAnios.slice(-4);
            }
            data.vida_anios = vidaAnios;

            this._guardarCategoriaConHistorial('violencia', data);

            this.renderizarViolenciaFamAnios(famAnios, data);
            this.renderizarViolenciaDefAnios(defAnios, data);
            this.renderizarViolenciaInfAnios(infAnios, data);
            this.renderizarViolenciaVidaAnios(vidaAnios, data);

            if (typeof window.renderizarViolenciaINEGI === 'function') {
                window.renderizarViolenciaINEGI();
            }
            this.mostrarToast('Guardado con éxito.');
        },
        // Valores por defecto de Ciberacoso 
        obtenerCiberacosoDefault: function() {
            return {
                ciber_estimacion: 22.4,
                ciber_lim_inf: 19.4,
                ciber_lim_sup: 25.4,
                ciber_coef_var: 8.1,
                ciber_error_std: 1.8,
                // Cuadro 1.27 
                ciber_tipo_total: 322177,
                ciber_tipo_desconocidas_pct: 62.3,
                ciber_tipo_desconocidas_abs: 200855,
                ciber_tipo_conocidas_pct: 30.1,
                ciber_tipo_conocidas_abs: 97010,
                ciber_tipo_ambas_pct: 7.5,
                ciber_tipo_ambas_abs: 24312,
                // Cuadro 1.45 MOCIBA 
                ciber_sit_mensajes_ofensivos: 45.3,
                ciber_sit_llamadas_ofensivas: 77.0,
                ciber_sit_criticas_apariencia: 45.2,
                ciber_sit_suplantacion: 40.2,
                ciber_sit_identidades_falsas: 50.2,
                ciber_sit_rastreo_cuentas: 29.3,
                ciber_sit_provocaciones: 33.8,
                ciber_sit_insinuaciones_sex: 39.3,
                ciber_sit_contenido_sexual: 40.9,
                ciber_sit_vender_sexual: 84.2,
                ciber_sit_publicar_personal: 83.0,
                ciber_sit_amenazar_extorsion: 49.1,
                ciber_sit_otra_situacion: 71.4,
                // Cuadro 1.46 MOCIBA 
                ciber_esc_mensajes_bas: 49.0, ciber_esc_mensajes_med: 27.2, ciber_esc_mensajes_sup: 22.3,
                ciber_esc_llamadas_bas: 44.3, ciber_esc_llamadas_med: 24.4, ciber_esc_llamadas_sup: 27.8,
                ciber_esc_criticas_bas: 39.3, ciber_esc_criticas_med: 16.8, ciber_esc_criticas_sup: 41.4,
                ciber_esc_suplantacion_bas: 39.5, ciber_esc_suplantacion_med: 24.1, ciber_esc_suplantacion_sup: 36.4,
                ciber_esc_identidades_bas: 37.9, ciber_esc_identidades_med: 25.7, ciber_esc_identidades_sup: 33.4,
                ciber_esc_rastreo_bas: 37.8, ciber_esc_rastreo_med: 23.5, ciber_esc_rastreo_sup: 36.5,
                ciber_esc_provocaciones_bas: 33.8, ciber_esc_provocaciones_med: 27.5, ciber_esc_provocaciones_sup: 37.5,
                ciber_esc_insinuaciones_bas: 25.8, ciber_esc_insinuaciones_med: 19.5, ciber_esc_insinuaciones_sup: 54.7,
                ciber_esc_contenido_bas: 40.6, ciber_esc_contenido_med: 23.9, ciber_esc_contenido_sup: 35.6,
                ciber_esc_vender_bas: 30.0, ciber_esc_vender_med: 70.0, ciber_esc_vender_sup: 0.0,
                ciber_esc_publicar_bas: 52.9, ciber_esc_publicar_med: 9.9, ciber_esc_publicar_sup: 37.1,
                ciber_esc_amenazar_bas: 45.7, ciber_esc_amenazar_med: 29.5, ciber_esc_amenazar_sup: 21.2,
                ciber_esc_otra_bas: 64.0, ciber_esc_otra_med: 28.6, ciber_esc_otra_sup: 7.4
            };
        },

        cargarCiberacosoEnFormulario: function() {
            try {
                const defaults = this.obtenerCiberacosoDefault();
                let d = defaults;
                const raw = dbGet('gesmujer_ciberacoso_datos');
                if (raw) {
                    const parsed = JSON.parse(raw);
                    d = Object.assign({}, defaults, parsed);
                }
                Object.keys(d).forEach(k => {
                    const el = document.getElementById(k);
                    if (el && d[k] !== undefined && d[k] !== null) el.value = d[k];
                });
            } catch(e) {
                console.error('Error al cargar ciberacoso:', e);
            }
        },

        guardarCiberacoso: function() {
            const ids = [
                'ciber_estimacion', 'ciber_lim_inf', 'ciber_lim_sup', 'ciber_coef_var', 'ciber_error_std',
                'ciber_tipo_total', 'ciber_tipo_desconocidas_pct', 'ciber_tipo_desconocidas_abs',
                'ciber_tipo_conocidas_pct', 'ciber_tipo_conocidas_abs', 'ciber_tipo_ambas_pct', 'ciber_tipo_ambas_abs',
                'ciber_sit_mensajes_ofensivos', 'ciber_sit_llamadas_ofensivas', 'ciber_sit_criticas_apariencia',
                'ciber_sit_suplantacion', 'ciber_sit_identidades_falsas', 'ciber_sit_rastreo_cuentas',
                'ciber_sit_provocaciones', 'ciber_sit_insinuaciones_sex', 'ciber_sit_contenido_sexual',
                'ciber_sit_vender_sexual', 'ciber_sit_publicar_personal', 'ciber_sit_amenazar_extorsion',
                'ciber_sit_otra_situacion',
                'ciber_esc_mensajes_bas', 'ciber_esc_mensajes_med', 'ciber_esc_mensajes_sup',
                'ciber_esc_llamadas_bas', 'ciber_esc_llamadas_med', 'ciber_esc_llamadas_sup',
                'ciber_esc_criticas_bas', 'ciber_esc_criticas_med', 'ciber_esc_criticas_sup',
                'ciber_esc_suplantacion_bas', 'ciber_esc_suplantacion_med', 'ciber_esc_suplantacion_sup',
                'ciber_esc_identidades_bas', 'ciber_esc_identidades_med', 'ciber_esc_identidades_sup',
                'ciber_esc_rastreo_bas', 'ciber_esc_rastreo_med', 'ciber_esc_rastreo_sup',
                'ciber_esc_provocaciones_bas', 'ciber_esc_provocaciones_med', 'ciber_esc_provocaciones_sup',
                'ciber_esc_insinuaciones_bas', 'ciber_esc_insinuaciones_med', 'ciber_esc_insinuaciones_sup',
                'ciber_esc_contenido_bas', 'ciber_esc_contenido_med', 'ciber_esc_contenido_sup',
                'ciber_esc_vender_bas', 'ciber_esc_vender_med', 'ciber_esc_vender_sup',
                'ciber_esc_publicar_bas', 'ciber_esc_publicar_med', 'ciber_esc_publicar_sup',
                'ciber_esc_amenazar_bas', 'ciber_esc_amenazar_med', 'ciber_esc_amenazar_sup',
                'ciber_esc_otra_bas', 'ciber_esc_otra_med', 'ciber_esc_otra_sup'
            ];
            let prevData = {};
            try {
                const rawPrev = dbGet('gesmujer_ciberacoso_datos');
                if (rawPrev) prevData = JSON.parse(rawPrev);
            } catch(e) {}
            const data = Object.assign({}, prevData);
            ids.forEach(id => {
                const el = document.getElementById(id);
                if (el) data[id] = parseFloat(el.value) || 0;
            });

            this._guardarCategoriaConHistorial('ciberacoso', data);

            if (typeof window.renderizarCiberacosoINEGI === 'function') {
                window.renderizarCiberacosoINEGI();
            }

            this.mostrarToast(' Guardado con éxito.');
        },


        _optimizarImagenFile: function(file, maxDim, conservarTransparencia) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onerror = () => reject(new Error('No se pudo leer el archivo de imagen.'));
                reader.onload = (ev) => {
                    const originalUrl = String(ev.target?.result || '');
                    const img = new Image();
                    img.onerror = () => reject(new Error('El archivo seleccionado no es una imagen válida.'));
                    img.onload = () => {
                        let w = img.naturalWidth || img.width || maxDim;
                        let h = img.naturalHeight || img.height || maxDim;
                        if (w <= maxDim && h <= maxDim && file.size <= 450 * 1024 && /^data:image\/(png|jpeg|jpg|webp|gif);base64,/i.test(originalUrl)) {
                            resolve(originalUrl);
                            return;
                        }
                        const escala = Math.min(1, maxDim / Math.max(w, h));
                        w = Math.max(1, Math.round(w * escala));
                        h = Math.max(1, Math.round(h * escala));
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);
                        const tipoSalida = conservarTransparencia ? 'image/png' : 'image/jpeg';
                        const calidad = conservarTransparencia ? undefined : 0.88;
                        resolve(canvas.toDataURL(tipoSalida, calidad));
                    };
                    img.src = originalUrl;
                };
                reader.readAsDataURL(file);
            });
        },

        cargarFotoPerfil: function() {
            try {
                let foto = '';
                if (this._sesionServidorActiva) {
                    foto = this._fotoPerfilServidor || '';
                    if (foto) {
                        try { localStorage.setItem(STORAGE_FOTO_KEY, foto); } catch(e) {}
                    } else {
                        try { localStorage.removeItem(STORAGE_FOTO_KEY); } catch(e) {}
                    }
                } else {
                    foto = localStorage.getItem(STORAGE_FOTO_KEY) || '';
                }

                const fotoVista = this._fotoPerfilPendiente !== null ? this._fotoPerfilPendiente : foto;
                const srcSidebar = foto || this._fotoPerfilDefault;
                const srcPreview = fotoVista || this._fotoPerfilDefault;
                const img = document.getElementById('adminAvatarImg');
                const preview = document.getElementById('previewFotoPerfilAdmin');
                const btnSidebar = document.getElementById('btnEliminarFotoPerfil');
                const estadoEl = document.getElementById('estadoFotoPerfilAdmin');

                if (img) img.src = srcSidebar;
                if (preview) preview.src = srcPreview;
                if (btnSidebar) btnSidebar.classList.toggle('d-none', !foto);
                if (estadoEl) {
                    if (this._fotoPerfilPendiente !== null) {
                        estadoEl.textContent = this._fotoPerfilPendiente
                            ? 'Vista previa lista — presiona Guardar para aplicar'
                            : 'Se eliminará la foto — presiona Guardar para confirmar';
                    } else {
                        estadoEl.textContent = foto ? 'Foto personalizada guardada' : 'Sin foto personalizada';
                    }
                }
            } catch(e) {}
        },

        subirFotoPerfil: async function(e) {
            const inputEl = e.target;
            const file = inputEl?.files?.[0];
            if (!file) return;
            if (!file.type || !/^image\/(png|jpeg|jpg|webp|gif)$/i.test(file.type)) {
                this.mostrarToast('Selecciona una imagen PNG, JPG, WEBP o GIF válida.');
                inputEl.value = '';
                return;
            }
            try {
                const dataUrl = await this._optimizarImagenFile(file, 400, false);
                const { ok, data } = await this._postAuth('update_profile_photo', { foto: dataUrl });
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo guardar la foto de perfil en la base de datos.');
                    return;
                }
                this._fotoPerfilServidor = data.foto_perfil || dataUrl;
                this._fotoPerfilPendiente = null;
                this.cargarFotoPerfil();
                this.mostrarToast(data.mensaje || 'Foto de perfil guardada correctamente.');
            } catch(err) {
                this.mostrarToast(err?.message || 'Error al procesar o guardar la foto de perfil.');
            } finally {
                if (inputEl) inputEl.value = '';
            }
        },

        seleccionarFotoPerfilCard: async function(e) {
            const inputEl = e.target;
            const file = inputEl?.files?.[0];
            if (!file) return;
            if (!file.type || !/^image\/(png|jpeg|jpg|webp|gif)$/i.test(file.type)) {
                this.mostrarToast('Selecciona una imagen PNG, JPG, WEBP o GIF válida.');
                inputEl.value = '';
                return;
            }
            try {
                const dataUrl = await this._optimizarImagenFile(file, 400, false);
                this._fotoPerfilPendiente = dataUrl;
                this.cargarFotoPerfil();
                this.mostrarToast('Foto cargada en vista previa. Presiona Guardar para aplicarla.');
            } catch(err) {
                this.mostrarToast(err?.message || 'Error al cargar la imagen.');
            } finally {
                if (inputEl) inputEl.value = '';
            }
        },

        guardarFotoPerfilCard: async function() {
            const btn = document.getElementById('btnGuardarFotoPerfilCard');
            if (btn) btn.disabled = true;
            try {
                const valorAGuardar = this._fotoPerfilPendiente !== null
                    ? this._fotoPerfilPendiente
                    : this._fotoPerfilServidor;

                if (!valorAGuardar) {
                    const { ok, data } = await this._postAuth('delete_profile_photo', {});
                    if (!ok || !data || data.status !== 'success') {
                        this.mostrarToast((data && data.mensaje) || 'No se pudo actualizar la foto de perfil.');
                        return;
                    }
                    this._fotoPerfilServidor = '';
                    this._fotoPerfilPendiente = null;
                    try { localStorage.removeItem(STORAGE_FOTO_KEY); } catch(e) {}
                    this.cargarFotoPerfil();
                    this.mostrarToast('Foto de perfil guardada correctamente.');
                    return;
                }

                const { ok, data } = await this._postAuth('update_profile_photo', { foto: valorAGuardar });
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo guardar la foto de perfil.');
                    return;
                }
                this._fotoPerfilServidor = data.foto_perfil || valorAGuardar;
                this._fotoPerfilPendiente = null;
                this.cargarFotoPerfil();
                this.mostrarToast('Foto de perfil guardada correctamente.');
            } catch(err) {
                this.mostrarToast('Error de conexión al guardar la foto de perfil.');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        eliminarFotoPerfil: async function() {
            try {
                if (this._fotoPerfilPendiente !== null && !this._fotoPerfilServidor) {
                    this._fotoPerfilPendiente = null;
                    this.cargarFotoPerfil();
                    this.mostrarToast('Foto eliminada.');
                    return;
                }
                const { ok, data } = await this._postAuth('delete_profile_photo', {});
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo eliminar la foto de perfil.');
                    return;
                }
                this._fotoPerfilServidor = '';
                this._fotoPerfilPendiente = null;
                try { localStorage.removeItem(STORAGE_FOTO_KEY); } catch(e) {}
                this.cargarFotoPerfil();
                this.mostrarToast('Foto de perfil eliminada correctamente.');
            } catch(err) {
                this.mostrarToast('Error de conexión al eliminar la foto de perfil.');
            }
        },

        restablecerFotoPerfil: async function() {
            try {
                const { ok, data } = await this._postAuth('delete_profile_photo', {});
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo restablecer la foto de perfil.');
                    return;
                }
                this._fotoPerfilServidor = '';
                this._fotoPerfilPendiente = null;
                try { localStorage.removeItem(STORAGE_FOTO_KEY); } catch(e) {}
                this.cargarFotoPerfil();
                this.mostrarToast('Foto de perfil restablecida correctamente.');
            } catch(err) {
                this.mostrarToast('Error de conexión al restablecer la foto de perfil.');
            }
        },

        cargarLogoLoginEnVista: function() {
            const logoGuardado = this._loginLogoServidor || '';
            const logoVista = this._loginLogoPendiente !== null ? this._loginLogoPendiente : logoGuardado;
            const esPersonalizado = Boolean(logoVista);
            const circle = document.getElementById('previewLogoLoginCircle');
            const preview = document.getElementById('previewLogoLoginAdmin');
            const estadoEl = document.getElementById('estadoLogoLoginAdmin');

            if (circle) {
                circle.style.padding = esPersonalizado ? '0' : '12px';
            }
            if (preview) {
                preview.src = logoVista || this._logoLoginDefault;
                preview.style.objectFit = esPersonalizado ? 'cover' : 'contain';
                preview.style.objectPosition = 'center';
            }
            if (estadoEl) {
                if (this._loginLogoPendiente !== null) {
                    estadoEl.textContent = this._loginLogoPendiente
                        ? 'Vista previa lista — presiona Guardar para aplicar'
                        : 'Se restablecerá el logo — presiona Guardar para confirmar';
                } else {
                    estadoEl.textContent = logoGuardado
                        ? 'Logo personalizado activo en el inicio de sesión'
                        : 'Logo institucional actual';
                }
            }
        },

        seleccionarLogoLogin: async function(e) {
            const inputEl = e.target;
            const file = inputEl?.files?.[0];
            if (!file) return;
            if (!file.type || !/^image\/(png|jpeg|jpg|webp|gif)$/i.test(file.type)) {
                this.mostrarToast('Selecciona una imagen PNG, JPG, WEBP o GIF válida.');
                inputEl.value = '';
                return;
            }
            try {
                const dataUrl = await this._optimizarImagenFile(file, 512, true);
                this._loginLogoPendiente = dataUrl;
                this.cargarLogoLoginEnVista();
                this.mostrarToast('Logo cargado en vista previa. Presiona Guardar para aplicarlo.');
            } catch(err) {
                this.mostrarToast(err?.message || 'Error al cargar la imagen.');
            } finally {
                if (inputEl) inputEl.value = '';
            }
        },

        guardarLogoLogin: async function() {
            const btn = document.getElementById('btnGuardarLogoLoginAdmin');
            if (btn) btn.disabled = true;
            try {
                const valorAGuardar = this._loginLogoPendiente !== null
                    ? this._loginLogoPendiente
                    : this._loginLogoServidor;

                if (!valorAGuardar) {
                    const { ok, data } = await this._postAuth('delete_login_logo', {});
                    if (!ok || !data || data.status !== 'success') {
                        this.mostrarToast((data && data.mensaje) || 'No se pudo actualizar el logo del login.');
                        return;
                    }
                    this._loginLogoServidor = '';
                    this._loginLogoPendiente = null;
                    this.cargarLogoLoginEnVista();
                    this.mostrarToast('Logo del login guardado correctamente.');
                    return;
                }

                const { ok, data } = await this._postAuth('update_login_logo', { logo: valorAGuardar });
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo guardar el logo del login.');
                    return;
                }
                this._loginLogoServidor = data.login_logo || valorAGuardar;
                this._loginLogoPendiente = null;
                this.cargarLogoLoginEnVista();
                this.mostrarToast(data.mensaje || 'Logo del login guardado correctamente.');
            } catch(err) {
                this.mostrarToast('Error de conexión al guardar el logo del login.');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        eliminarLogoLogin: async function() {
            try {
                if (this._loginLogoPendiente !== null && !this._loginLogoServidor) {
                    this._loginLogoPendiente = null;
                    this.cargarLogoLoginEnVista();
                    this.mostrarToast('Logo eliminado.');
                    return;
                }
                const { ok, data } = await this._postAuth('delete_login_logo', {});
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo eliminar el logo del login.');
                    return;
                }
                this._loginLogoServidor = '';
                this._loginLogoPendiente = null;
                this.cargarLogoLoginEnVista();
                this.mostrarToast('Logo personalizado eliminado correctamente.');
            } catch(err) {
                this.mostrarToast('Error de conexión al eliminar el logo del login.');
            }
        },

        restablecerLogoLogin: async function() {
            try {
                const { ok, data } = await this._postAuth('delete_login_logo', {});
                if (!ok || !data || data.status !== 'success') {
                    this.mostrarToast((data && data.mensaje) || 'No se pudo restablecer el logo del login.');
                    return;
                }
                this._loginLogoServidor = '';
                this._loginLogoPendiente = null;
                this.cargarLogoLoginEnVista();
                this.mostrarToast('Logo restablecido correctamente.');
            } catch(err) {
                this.mostrarToast('Error de conexión al restablecer el logo del login.');
            }
        },

        abrirCategoria: function(cat) {
            this.categoriaActiva = cat;
            if (cat === 'nacional') {
                const sel = document.getElementById('selectAdminEstado');
                const claveActual = sel && sel.value ? sel.value : 'nacional';
                this.cargarNacionalEnFormulario();
                const selPost = document.getElementById('selectAdminEstado');
                if (selPost && claveActual && Array.from(selPost.options).some(o => o.value === claveActual)) {
                    selPost.value = claveActual;
                    this.cambiarEstadoNacional(claveActual);
                }
            } else if (cat === 'estatal') {
                this.cargarEstatalEnFormulario();
            } else if (window.GESMujerInstitucional && window.GESMujerInstitucional.esDimensionInstitucional(cat)) {
                window.GESMujerInstitucional.renderizarAdmin(cat);
                window.GESMujerInstitucional.sincronizarDesdeServidor(true).then((huboCambios) => {
                    if (huboCambios && this.categoriaActiva === cat) {
                        window.GESMujerInstitucional.renderizarAdmin(cat);
                    }
                }).catch(() => {});
            } else if (cat === 'salud') {
                this.cargarSaludEnFormulario();
            } else if (cat === 'educacion') {
                this.cargarEducacionEnFormulario();
            } else if (cat === 'vivienda') {
                this.cargarViviendaEnFormulario();
            } else if (cat === 'ingreso') {
                this.cargarIngresoEnFormulario();
            } else if (cat === 'lenguas') {
                this.cargarLenguasEnFormulario();
            } else if (cat === 'violencia') {
                this.cargarViolenciaEnFormulario();
            } else if (cat === 'ciberacoso') {
                this.cargarCiberacosoEnFormulario();
            } else if (cat === 'fuentes') {
                this.cargarFuentesEnFormulario();
            } else if (cat === 'apariencia') {
                this.cargarFotoPerfil();
                this.cargarLogoLoginEnVista();
            } else if (cat === 'usuarios') {
                this.cargarVistaUsuarios();
            } else if (cat === 'seguridad') {
                this.cargarVistaSeguridad();
            }
            if (cat && cat !== 'inicio' && cat !== 'nacional' && cat !== 'estatal' && cat !== 'seguridad' && cat !== 'apariencia' && cat !== 'usuarios') {
                this._capturarBaselineSiFalta(cat);
            }
        },

        // FUENTES Y METADATOS OFICIALES 
       
        obtenerFuentesDefault: function() {
            return {
                salud: {
                    badge_2025: 'INEGI · EDR 2025',
                    desc_2025: 'Fuente: INEGI. Estadísticas de Defunciones Registradas EDR 2025.',
                    badge_2024: 'INEGI · EDR 2024',
                    desc_2024: 'Fuente: INEGI. Estadísticas de Defunciones Registradas EDR 2024.',
                    cuadro1: '1. INEGI. Estadísticas de Defunciones Registradas (EDR) 2025 preliminar (Causas generales, suicidios, mama y diabetes en mujeres).',
                    cuadro2: '2. INEGI. Estadísticas de Defunciones Registradas (EDR) 2024 (Defunciones maternas totales y defunciones infantiles en niñas).',
                    derechos: 'Derechos Reservados © INEGI'
                },
                educacion: {
                    badge_2025: 'INEGI · Intercensal 2025',
                    desc_2025: 'Fuente: INEGI. Encuesta Intercensal 2025.',
                    badge_2024: 'SEP / INEGI · 2024/2025',
                    desc_2024: 'Fuente: SEP. Sistema Interactivo de Consulta de Estadística Educativa / INEGI.',
                    cuadro1: 'INEGI. Encuesta Intercensal 2025 · Actualización: 22 de septiembre de 2026.',
                    cuadro2: 'SEP. Sistema Interactivo de Consulta de Estadística Educativa · Matrícula escolarizada ciclo 2024/2025.',
                    derechos: 'Derechos Reservados © INEGI / SEP'
                },
                vivienda: {
                    badge: 'INEGI · Censo 2020',
                    desc: 'Fuente: INEGI. Censo de Población y Vivienda 2020.',
                    cuadro1: 'INEGI. Censo de Población y Vivienda 2020 · Información referida al 15 de marzo de 2020.',
                    cuadro2: 'Consulta de: Viviendas particulares habitadas según disponibilidad de servicios y material durable en pisos.',
                    derechos: 'Derechos Reservados © INEGI'
                },
                ingreso: {
                    badge: 'INEGI · ENIGH & ENOE',
                    desc: 'Fuente: INEGI. Encuesta Nacional de Ingresos y Gastos de los Hogares (ENIGH) / ENOE.',
                    cuadro1: '1. INEGI. Encuesta Nacional de Ingresos y Gastos de los Hogares (ENIGH) · Ingreso corriente promedio trimestral según rubros.',
                    cuadro2: '2. INEGI. Encuesta Nacional de Ocupación y Empleo (ENOE) · Desocupación: Tasa de desocupación total trimestral según entidad federativa (2023 - 2026).',
                    derechos: 'Derechos Reservados © INEGI'
                },
                lenguas: {
                    badge: 'INEGI · Censos 2010 – 2020',
                    desc: 'Fuentes: INEGI. Censo de Población y Vivienda 2010. INEGI. Censo de Población y Vivienda 2020.',
                    cuadro1: '1. INEGI. Censo de Población y Vivienda 2010 y Censo de Población y Vivienda 2020.',
                    cuadro2: '2. INEGI. Encuesta Intercensal 2025.',
                    derechos: 'Derechos Reservados © INEGI'
                },
                violencia: {
                    badge: 'INEGI · ENDIREH',
                    desc: 'Fuente: INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH).',
                    cuadro1: '1. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2016 y 2021 (Violencia contra las mujeres en el ámbito familiar).',
                    cuadro2: '2. SSA/INEGI. Estadísticas de Defunciones Registradas (EDR), 1990-2024 (Defunciones por Suicidio, Homicidio y Causas Accidentales según sexo).',
                    cuadro3: '3. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2016 y 2021 (Prevalencia de violencia durante la infancia en mujeres de 15 años y más).',
                    cuadro4: '4. INEGI. Encuesta Nacional sobre la Dinámica de las Relaciones en los Hogares (ENDIREH) 2006, 2011, 2016 y 2021 (Prevalencia total de violencia contra las mujeres a lo largo de la vida en Oaxaca).',
                    derechos: 'Derechos Reservados © INEGI'
                },
                ciberacoso: {
                    badge: 'INEGI · MOCIBA 2025',
                    desc: 'Fuente: INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025.',
                    cuadro1: '1. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Prevalencia de ciberacoso en las personas de 12 años y más durante los últimos 12 meses por entidad federativa y sexo de la víctima (Oaxaca · Mujeres).',
                    cuadro2: '2. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.27: Población de mujeres de 12 años y más según tipo de persona identificada (Oaxaca · Estimaciones puntuales).',
                    cuadro3: '3. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.45: Situaciones de ciberacoso según el medio digital más frecuente (Oaxaca · Estimaciones puntuales).',
                    cuadro4: '4. INEGI. Módulo sobre Ciberacoso (MOCIBA) 2025. Tabulados básicos. Cuadro 1.46: Situaciones de ciberacoso experimentadas según nivel de escolaridad (Oaxaca · Estimaciones puntuales).',
                    derechos: 'Derechos Reservados © INEGI'
                },
                links: {
                    link_salud_g1: 'https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?#Regreso&c=11144',
                    link_salud_g2: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Salud_Mental_07_2cc5c0fc-a84a-4905-90fa-5aa74491c824',
                    link_salud_g3: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=mortalidad_Mortalidad_05_31099426-f9d4-491e-bf34-214a85a7bc0f',
                    link_salud_g4: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=mortalidad_Mortalidad_04_1e3bddc9-7bd7-482b-aef6-77e9f55315e1',
                    link_salud_g5: 'https://www.inegi.org.mx/sistemas/olap/consulta/general_ver4/MDXQueryDatos.asp?proy=mortgral_mg',
                    link_edu_g1: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_01_72199959-16b9-47e6-8cfa-2a4d5fb27958',
                    link_edu_g2: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_02_75e5d2bc-f8f5-43bb-b105-c40515ff8023',
                    link_edu_g3: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Educacion_Educacion_06_b2f874c8-0871-4ccf-8dd2-ca367cc21f7f',
                    link_edu_g4: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_04_484be2f6-9811-4ab4-8310-0aa56305b50e',
                    link_edu_g5: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_03_f7d23e0c-311b-4799-82d3-a3af566a1fbf',
                    link_viv_g1: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_04_1fb94584-4816-4435-a1b7-4689b8d2ee81&idrt=56&opc=t',
                    link_viv_g2: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_03_216bf423-3a75-4264-a709-f02295e98275&idrt=56&opc=t',
                    link_ing_g1: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Hogares_Hogares_11_861f5732-c3db-4614-be03-741f649d605c&idrt=54&opc=t',
                    link_ing_g2: 'https://www.inegi.org.mx/app/tabulados/default.html?nc=624&idrt=18&opc=t',
                    link_ing_g3: 'https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=52&c=52&i=738',
                    link_len_g1: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=LenguaIndigena_Lengua_02_2fc3e39a-e279-413e-897d-6240bc5bf881&idrt=132&opc=t',
                    link_len_g2: 'https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=lenguaindigena_Lengua_09_613a9c34-5499-4906-ac3d-1dbc5fa75c50',
                    link_len_g3: 'https://www.inegi.org.mx/programas/ccpv/2020/#tabulados',
                    link_vio_g1: 'https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=50&c=50',
                    link_vio_g2: 'https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=231&c=231&i=725',
                    link_vio_g3: 'https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=424&c=424',
                    link_vio_g4: 'https://sc.inegi.org.mx/SIESVIM1/paginas/contenido.jsf?t=24&s=425&c=425&i=922',
                    link_cib_g1: 'https://www.inegi.org.mx/app/tabulados/interactivos/?px=MOCIBA2025_pre-cib_es&bd=mociba',
                    link_cib_g2: 'https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK',
                    link_cib_g3: 'https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK',
                    link_cib_g4: 'https://view.officeapps.live.com/op/view.aspx?src=https%3A%2F%2Fwww.inegi.org.mx%2Fcontenidos%2Fprogramas%2Fmociba%2F2025%2Ftabulados%2Fmociba2025_tabulados.xlsx&wdOrigin=BROWSELINK'
                }
            };
        },

        sincronizarFuenteBadge: function(grupo, valor) {
            if (grupo === 'salud_2025') {
                const layout = document.getElementById('layoutTematicoSalud');
                if (!layout) return;
                const badges = layout.querySelectorAll('[data-salud-grupo="2025"] .badge.bg-light');
                badges.forEach(b => b.textContent = valor);
            } else if (grupo === 'salud_2024') {
                const layout = document.getElementById('layoutTematicoSalud');
                if (!layout) return;
                const badges = layout.querySelectorAll('[data-salud-grupo="2024"] .badge.bg-light');
                badges.forEach(b => b.textContent = valor);
            } else if (grupo === 'educacion_2025') {
                const layout = document.getElementById('layoutTematicoEducacion');
                if (!layout) return;
                const badges = layout.querySelectorAll('[data-edu-grupo="2025"] .badge.bg-light');
                badges.forEach(b => b.textContent = valor);
            } else if (grupo === 'educacion_2024') {
                const layout = document.getElementById('layoutTematicoEducacion');
                if (!layout) return;
                const badges = layout.querySelectorAll('[data-edu-grupo="2024_2025"] .badge.bg-light');
                badges.forEach(b => b.textContent = valor);
            } else {
                const layoutId = 'layoutTematico' + grupo.charAt(0).toUpperCase() + grupo.slice(1);
                const layout = document.getElementById(layoutId);
                if (layout) {
                    const badges = layout.querySelectorAll('.badge.bg-light');
                    badges.forEach(b => b.textContent = valor);
                }
            }
        },

        sincronizarFuenteDesc: function(grupo, valor) {
            // Sincroniza en vivo al escribir con el texto debajo de las descripciones en la plataforma pública
            if (grupo === 'salud_2025' || grupo === 'salud') {
                const layout = document.getElementById('layoutTematicoSalud');
                if (!layout) return;
                const smalls = layout.querySelectorAll('[data-salud-grupo="2025"] small');
                smalls.forEach(s => {
                    const txt = s.textContent.trim();
                    if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                        s.setAttribute('data-fuente-sinc', 'true');
                        s.textContent = valor;
                    }
                });
            } else if (grupo === 'salud_2024') {
                const layout = document.getElementById('layoutTematicoSalud');
                if (!layout) return;
                const smalls = layout.querySelectorAll('[data-salud-grupo="2024"] small');
                smalls.forEach(s => {
                    const txt = s.textContent.trim();
                    if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                        s.setAttribute('data-fuente-sinc', 'true');
                        s.textContent = valor;
                    }
                });
            } else if (grupo === 'educacion_2025' || grupo === 'educacion') {
                const layout = document.getElementById('layoutTematicoEducacion');
                if (!layout) return;
                const smalls = layout.querySelectorAll('[data-edu-grupo="2025"] small');
                smalls.forEach(s => {
                    const txt = s.textContent.trim();
                    if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                        s.setAttribute('data-fuente-sinc', 'true');
                        s.textContent = valor;
                    }
                });
            } else if (grupo === 'educacion_2024') {
                const layout = document.getElementById('layoutTematicoEducacion');
                if (!layout) return;
                const smalls = layout.querySelectorAll('[data-edu-grupo="2024_2025"] small');
                smalls.forEach(s => {
                    const txt = s.textContent.trim();
                    if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                        s.setAttribute('data-fuente-sinc', 'true');
                        s.textContent = valor;
                    }
                });
            } else {
                const layoutId = 'layoutTematico' + grupo.charAt(0).toUpperCase() + grupo.slice(1);
                const layout = document.getElementById(layoutId);
                if (layout) {
                    const smalls = layout.querySelectorAll('small');
                    smalls.forEach(s => {
                        const txt = s.textContent.trim();
                        if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                            s.setAttribute('data-fuente-sinc', 'true');
                            s.textContent = valor;
                        }
                    });
                }
            }
        },

        _validarUrlOficial: function(valor) {
            const limpia = String(valor || '').trim();
            if (!limpia) return null;
            try {
                const parsed = new URL(limpia);
                if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
                    return null;
                }
                return parsed.href;
            } catch (e) {
                return null;
            }
        },

        sincronizarLinkOficial: function(linkId, valor) {
            if (!linkId) return;
            const urlValida = this._validarUrlOficial(valor);
            if (!urlValida) return;
            document.querySelectorAll(`a[data-fuente-link="${linkId}"]`).forEach(enlace => {
                enlace.href = urlValida;
            });
        },

        aplicarLinksOficiales: function(linksData) {
            const defaults = this.obtenerFuentesDefault().links || {};
            const combinados = Object.assign({}, defaults, linksData || {});
            Object.keys(defaults).forEach(linkId => {
                const urlValida = this._validarUrlOficial(combinados[linkId]) || defaults[linkId];
                if (!urlValida) return;
                document.querySelectorAll(`a[data-fuente-link="${linkId}"]`).forEach(enlace => {
                    enlace.href = urlValida;
                });
            });
        },

        cargarFuentesEnFormulario: function() {
            try {
                const defaults = this.obtenerFuentesDefault();
                let guardadas = {};
                const raw = dbGet('gesmujer_fuentes_datos');
                if (raw) {
                    guardadas = JSON.parse(raw);
                }

                // Cargar datos de Salud 
                const saludItem = Object.assign({}, defaults.salud, guardadas.salud || {});
                const b2025 = document.getElementById('fuente_badge_salud_2025');
                const d2025 = document.getElementById('fuente_desc_salud_2025');
                const b2024 = document.getElementById('fuente_badge_salud_2024');
                const d2024 = document.getElementById('fuente_desc_salud_2024');
                const c1Salud = document.getElementById('fuente_cuadro1_salud');
                const c2Salud = document.getElementById('fuente_cuadro2_salud');
                const derSalud = document.getElementById('fuente_cuadro_derechos_salud');

                if (b2025) b2025.value = saludItem.badge_2025 || saludItem.badge || 'INEGI · EDR 2025';
                if (d2025) d2025.value = saludItem.desc_2025 || saludItem.desc || 'Fuente: INEGI. Estadísticas de Defunciones Registradas EDR 2025.';
                if (b2024) b2024.value = saludItem.badge_2024 || 'INEGI · EDR 2024';
                if (d2024) d2024.value = saludItem.desc_2024 || 'Fuente: INEGI. Estadísticas de Defunciones Registradas EDR 2024.';
                if (c1Salud && saludItem.cuadro1 !== undefined) c1Salud.value = saludItem.cuadro1;
                if (c2Salud && saludItem.cuadro2 !== undefined) c2Salud.value = saludItem.cuadro2;
                if (derSalud && saludItem.derechos !== undefined) derSalud.value = saludItem.derechos;

                // Cargar datos de Educación
                const eduItem = Object.assign({}, defaults.educacion, guardadas.educacion || {});
                const bEdu2025 = document.getElementById('fuente_badge_educacion_2025');
                const dEdu2025 = document.getElementById('fuente_desc_educacion_2025');
                const bEdu2024 = document.getElementById('fuente_badge_educacion_2024');
                const dEdu2024 = document.getElementById('fuente_desc_educacion_2024');
                const c1Edu = document.getElementById('fuente_cuadro1_educacion');
                const c2Edu = document.getElementById('fuente_cuadro2_educacion');
                const derEdu = document.getElementById('fuente_cuadro_derechos_educacion');

                if (bEdu2025) bEdu2025.value = eduItem.badge_2025 || eduItem.badge || 'INEGI · Intercensal 2025';
                if (dEdu2025) dEdu2025.value = eduItem.desc_2025 || eduItem.desc || 'Fuente: INEGI. Encuesta Intercensal 2025.';
                if (bEdu2024) bEdu2024.value = eduItem.badge_2024 || 'SEP / INEGI · 2024/2025';
                if (dEdu2024) dEdu2024.value = eduItem.desc_2024 || 'Fuente: SEP. Sistema Interactivo de Consulta de Estadística Educativa / INEGI.';
                if (c1Edu && eduItem.cuadro1 !== undefined) c1Edu.value = eduItem.cuadro1;
                if (c2Edu && eduItem.cuadro2 !== undefined) c2Edu.value = eduItem.cuadro2;
                if (derEdu && eduItem.derechos !== undefined) derEdu.value = eduItem.derechos;

                // Cargar datos de las (vivienda, ingreso, lenguas, violencia, ciberacoso)
                ['vivienda', 'ingreso', 'lenguas', 'violencia', 'ciberacoso'].forEach(dim => {
                    const item = Object.assign({}, defaults[dim], guardadas[dim] || {});
                    if (!item) return;

                    const elBadge = document.getElementById('fuente_badge_' + dim);
                    const elDesc = document.getElementById('fuente_desc_' + dim);
                    const elC1 = document.getElementById('fuente_cuadro1_' + dim);
                    const elC2 = document.getElementById('fuente_cuadro2_' + dim);
                    const elC3 = document.getElementById('fuente_cuadro3_' + dim);
                    const elC4 = document.getElementById('fuente_cuadro4_' + dim);
                    const elDer = document.getElementById('fuente_cuadro_derechos_' + dim);

                    if (elBadge && item.badge !== undefined) elBadge.value = item.badge;
                    if (elDesc && item.desc !== undefined) elDesc.value = item.desc;
                    if (elC1 && item.cuadro1 !== undefined) elC1.value = item.cuadro1;
                    if (elC2) {
                        elC2.value = (item.cuadro2 !== undefined && item.cuadro2 !== '') ? item.cuadro2 : (defaults[dim]?.cuadro2 || '');
                    }
                    if (elC3) {
                        elC3.value = (item.cuadro3 !== undefined && item.cuadro3 !== '') ? item.cuadro3 : (defaults[dim]?.cuadro3 || '');
                    }
                    if (elC4) {
                        elC4.value = (item.cuadro4 !== undefined && item.cuadro4 !== '') ? item.cuadro4 : (defaults[dim]?.cuadro4 || '');
                    }
                    if (elDer && item.derechos !== undefined) elDer.value = item.derechos;
                });

                // Cargar URLs de Links Oficiales
                const linksItem = Object.assign({}, defaults.links || {}, guardadas.links || {});
                Object.keys(defaults.links || {}).forEach(linkId => {
                    const elLink = document.getElementById(linkId);
                    if (elLink) {
                        elLink.value = linksItem[linkId] || defaults.links[linkId] || '';
                    }
                });
            } catch(e) {
                console.error('Error al cargar fuentes en formulario:', e);
            }
        },

        guardarFuentes: function(dim) {
            try {
                const defaults = this.obtenerFuentesDefault();
                let todas = {};
                const raw = dbGet('gesmujer_fuentes_datos');
                if (raw) {
                    todas = JSON.parse(raw);
                }
                todas = Object.assign({}, defaults, todas);

                if (dim === 'salud') {
                    const badge2025 = document.getElementById('fuente_badge_salud_2025')?.value || 'INEGI · EDR 2025';
                    const desc2025 = document.getElementById('fuente_desc_salud_2025')?.value || '';
                    const badge2024 = document.getElementById('fuente_badge_salud_2024')?.value || 'INEGI · EDR 2024';
                    const desc2024 = document.getElementById('fuente_desc_salud_2024')?.value || '';
                    const cuadro1 = document.getElementById('fuente_cuadro1_salud')?.value || '';
                    const cuadro2 = document.getElementById('fuente_cuadro2_salud')?.value || '';
                    const derechos = document.getElementById('fuente_cuadro_derechos_salud')?.value || '';

                    todas.salud = {
                        badge_2025: badge2025,
                        desc_2025: desc2025,
                        badge_2024: badge2024,
                        desc_2024: desc2024,
                        cuadro1: cuadro1,
                        cuadro2: cuadro2,
                        derechos: derechos
                    };
                } else if (dim === 'educacion') {
                    const badge2025 = document.getElementById('fuente_badge_educacion_2025')?.value || 'INEGI · Intercensal 2025';
                    const desc2025 = document.getElementById('fuente_desc_educacion_2025')?.value || '';
                    const badge2024 = document.getElementById('fuente_badge_educacion_2024')?.value || 'SEP / INEGI · 2024/2025';
                    const desc2024 = document.getElementById('fuente_desc_educacion_2024')?.value || '';
                    const cuadro1 = document.getElementById('fuente_cuadro1_educacion')?.value || '';
                    const cuadro2 = document.getElementById('fuente_cuadro2_educacion')?.value || '';
                    const derechos = document.getElementById('fuente_cuadro_derechos_educacion')?.value || '';

                    todas.educacion = {
                        badge_2025: badge2025,
                        desc_2025: desc2025,
                        badge_2024: badge2024,
                        desc_2024: desc2024,
                        cuadro1: cuadro1,
                        cuadro2: cuadro2,
                        derechos: derechos
                    };
                } else if (dim === 'links') {
                    const linksDefaults = defaults.links || {};
                    const nuevosLinks = {};
                    for (const linkId of Object.keys(linksDefaults)) {
                        const input = document.getElementById(linkId);
                        const rawVal = input ? input.value : linksDefaults[linkId];
                        const urlValida = this._validarUrlOficial(rawVal);
                        if (!urlValida) {
                            this.mostrarToast('Ingresa una URL válida (http:// o https://) en todos los enlaces antes de guardar.');
                            if (input && typeof input.focus === 'function') input.focus();
                            return;
                        }
                        nuevosLinks[linkId] = urlValida;
                        if (input) input.value = urlValida;
                    }
                    todas.links = nuevosLinks;
                    this._guardarCategoriaConHistorial('fuentes', todas);
                    this.aplicarLinksOficiales(todas.links);
                    this.mostrarToast('¡Links oficiales guardados y actualizados!');
                    return;
                } else {
                    const badge = document.getElementById('fuente_badge_' + dim)?.value || '';
                    const desc = document.getElementById('fuente_desc_' + dim)?.value || '';
                    const cuadro1 = document.getElementById('fuente_cuadro1_' + dim)?.value || '';
                    const cuadro2 = document.getElementById('fuente_cuadro2_' + dim)?.value || '';
                    const elC3 = document.getElementById('fuente_cuadro3_' + dim);
                    const elC4 = document.getElementById('fuente_cuadro4_' + dim);
                    const derechos = document.getElementById('fuente_cuadro_derechos_' + dim)?.value || '';

                    const registro = {
                        badge: badge,
                        desc: desc,
                        cuadro1: cuadro1,
                        cuadro2: cuadro2,
                        derechos: derechos
                    };
                    if (elC3) registro.cuadro3 = elC3.value || '';
                    if (elC4) registro.cuadro4 = elC4.value || '';
                    todas[dim] = registro;
                }

                this._guardarCategoriaConHistorial('fuentes', todas);

                // Sincronizar en la plataforma en tiempo real
                this.aplicarFuentesDimension(dim, todas[dim]);

                const nombres = { salud: 'Salud', educacion: 'Educación', vivienda: 'Vivienda', ingreso: 'Ingreso', lenguas: 'Lenguas Indígenas', violencia: 'Violencia', ciberacoso: 'Ciberacoso' };
                this.mostrarToast('¡Fuentes de ' + (nombres[dim] || dim) + ' guardadas y actualizadas!');
            } catch(e) {
                console.error('Error al guardar fuentes:', e);
            }
        },

        _aplicarCuadroOficial: function(layout, data) {
            if (!layout || !data) return;
            const cuadro = layout.querySelector('[data-fuente-cuadro]') || layout.querySelector('.card.shadow-sm[style*="background-color: #6c757d"]');
            if (!cuadro) return;

            const actualizarLinea = (numero, txt, ocultarSiVacio) => {
                if (txt === undefined) return;
                const el = cuadro.querySelector(`[data-cuadro-linea="${numero}"]`) || cuadro.querySelectorAll('div[style*="font-size: 0.8rem"], div[style*="font-size: 0.78rem"]')[numero - 1];
                if (!el) return;
                const aTag = el.querySelector('a');
                if (aTag) aTag.textContent = txt;
                else el.textContent = txt;
                if (ocultarSiVacio) {
                    el.style.display = txt ? 'block' : 'none';
                }
            };

            actualizarLinea(1, data.cuadro1, true);
            actualizarLinea(2, data.cuadro2, true);
            actualizarLinea(3, data.cuadro3, true);
            actualizarLinea(4, data.cuadro4, true);

            const der = cuadro.querySelector('[data-cuadro-derechos]') || cuadro.querySelector('.text-end');
            if (der && data.derechos !== undefined) {
                der.textContent = data.derechos;
            }
        },

        sincronizarFuenteCuadro: function(dim, campo, valor) {
            if (!dim || !campo) return;
            const layoutId = 'layoutTematico' + dim.charAt(0).toUpperCase() + dim.slice(1);
            const layout = document.getElementById(layoutId);
            if (!layout) return;
            this._aplicarCuadroOficial(layout, { [campo]: valor });
        },

        aplicarFuentesDimension: function(dim, data) {
            if (!data) return;
            const layoutId = 'layoutTematico' + dim.charAt(0).toUpperCase() + dim.slice(1);
            const layout = document.getElementById(layoutId);
            if (!layout) return;

            if (dim === 'salud') {
                const badge2025 = data.badge_2025 || data.badge;
                const desc2025 = data.desc_2025 || data.desc;
                const badge2024 = data.badge_2024;
                const desc2024 = data.desc_2024;

                // 1. Gráficas 1, 2, 3 y 4 
                if (badge2025) {
                    const b2025s = layout.querySelectorAll('[data-salud-grupo="2025"] .badge.bg-light');
                    b2025s.forEach(b => b.textContent = badge2025);
                }
                if (desc2025) {
                    const s2025s = layout.querySelectorAll('[data-salud-grupo="2025"] small');
                    s2025s.forEach(s => {
                        const txt = s.textContent.trim();
                        if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                            s.setAttribute('data-fuente-sinc', 'true');
                            s.textContent = desc2025;
                        }
                    });
                }

                // 2. Gráficas 5 y 6 
                if (badge2024) {
                    const b2024s = layout.querySelectorAll('[data-salud-grupo="2024"] .badge.bg-light');
                    b2024s.forEach(b => b.textContent = badge2024);
                }
                if (desc2024) {
                    const s2024s = layout.querySelectorAll('[data-salud-grupo="2024"] small');
                    s2024s.forEach(s => {
                        const txt = s.textContent.trim();
                        if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                            s.setAttribute('data-fuente-sinc', 'true');
                            s.textContent = desc2024;
                        }
                    });
                }

                // 3. Cuadro inferior oficial de fuentes
                this._aplicarCuadroOficial(layout, data);
                return;
            } else if (dim === 'educacion') {
                const badge2025 = data.badge_2025 || data.badge;
                const desc2025 = data.desc_2025 || data.desc;
                const badge2024 = data.badge_2024;
                const desc2024 = data.desc_2024;

                // 1. Gráficas 1, 2, 4 y 5 
                if (badge2025) {
                    const b2025s = layout.querySelectorAll('[data-edu-grupo="2025"] .badge.bg-light');
                    b2025s.forEach(b => b.textContent = badge2025);
                }
                if (desc2025) {
                    const s2025s = layout.querySelectorAll('[data-edu-grupo="2025"] small');
                    s2025s.forEach(s => {
                        const txt = s.textContent.trim();
                        if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                            s.setAttribute('data-fuente-sinc', 'true');
                            s.textContent = desc2025;
                        }
                    });
                }

                // 2. Gráfica 3 
                if (badge2024) {
                    const b2024s = layout.querySelectorAll('[data-edu-grupo="2024_2025"] .badge.bg-light');
                    b2024s.forEach(b => b.textContent = badge2024);
                }
                if (desc2024) {
                    const s2024s = layout.querySelectorAll('[data-edu-grupo="2024_2025"] small');
                    s2024s.forEach(s => {
                        const txt = s.textContent.trim();
                        if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                            s.setAttribute('data-fuente-sinc', 'true');
                            s.textContent = desc2024;
                        }
                    });
                }

                // 3. Cuadro inferior oficial de fuentes
                this._aplicarCuadroOficial(layout, data);
                return;
            }

            
            // 1. Actualizar Badges
            if (data.badge) {
                const badges = layout.querySelectorAll('.badge.bg-light');
                badges.forEach(b => {
                    b.textContent = data.badge;
                });
            }

            // 2. Actualizar Textos debajo de la descripción 
            if (data.desc) {
                const smalls = layout.querySelectorAll('small');
                smalls.forEach(s => {
                    const txt = s.textContent.trim();
                    if (txt.startsWith('Fuente') || txt.startsWith('Fuentes:') || s.hasAttribute('data-fuente-sinc')) {
                        s.setAttribute('data-fuente-sinc', 'true');
                        s.textContent = data.desc;
                    }
                });
            }

            // 3. Actualizar Cuadro inferior oficial de fuentes 
            this._aplicarCuadroOficial(layout, data);
        },

        aplicarFuentesEnPlataforma: function(forzarDefaults = false) {
            try {
                const raw = dbGet('gesmujer_fuentes_datos');
                if (!raw && !forzarDefaults) return;
                const defaults = this.obtenerFuentesDefault();
                const guardadas = raw ? JSON.parse(raw) : {};
                const todas = Object.assign({}, defaults, guardadas);
                ['salud', 'educacion', 'vivienda', 'ingreso', 'lenguas', 'violencia', 'ciberacoso'].forEach(dim => {
                    if (todas[dim]) {
                        this.aplicarFuentesDimension(dim, Object.assign({}, defaults[dim], todas[dim]));
                    }
                });
                this.aplicarLinksOficiales(Object.assign({}, defaults.links, todas.links || {}));
            } catch(e) {
                console.error('Error al aplicar fuentes en plataforma:', e);
            }
        },

        cargarDatosNacional: function() {
            this.cargarNacionalEnFormulario();
        },

        guardarCambiosNacional: function() {
            this.guardarNacional();
        },

        cargarDatosEstatal: function() {
            this.cargarEstatalEnFormulario();
        },

        guardarCambiosEstatal: function() {
            this.guardarEstatal();
        },

        deshacerCambioPrevio: async function() {
            const cat = this.categoriaActiva || window.AdminMenuDashboard?.categoriaActiva || '';
            if (cat && window.GESMujerInstitucional && window.GESMujerInstitucional.esDimensionInstitucional(cat)) {
                const restaurado = await window.GESMujerInstitucional.deshacerDimensionAdmin(cat);
                if (restaurado) {
                    this.mostrarToast('Deshacer exitoso.');
                } else {
                    this.mostrarToast('Sin cambios para deshacer.');
                }
                return;
            }
            const key = this._storageKeyPorCategoria(cat);
            if (cat && cat !== 'inicio' && cat !== 'nacional' && cat !== 'estatal' && key) {
                const prev = dbGetPrev(key);
                if (prev) {
                    const actual = dbGet(key) || this._baselinePorCategoria[cat] || '';
                    dbSet(key, prev);
                    try {
                        this._sincronizarDatosServidor(key, 'save', JSON.parse(prev));
                    } catch (e) {}
                    if (actual) {
                        dbSetPrev(key, actual);
                    } else {
                        dbRemovePrev(key);
                    }
                    this.abrirCategoria(cat);
                    this._reRenderizarCategoria(cat);
                    this.mostrarToast('Deshacer exitoso.');
                    return;
                } else {
                    this.mostrarToast('Sin cambios para deshacer.');
                    return;
                }
            }

            const selEstado = document.getElementById('selectAdminEstado');
            const claveSeleccionada = (cat === 'nacional' && selEstado) ? selEstado.value : null;

            const exito = typeof AdminDatos.deshacer === 'function' ? AdminDatos.deshacer() : AdminDatos.deshacerCambio();
            if (exito) {
                if (cat) {
                    this.abrirCategoria(cat);
                    if (cat === 'nacional' && claveSeleccionada && selEstado) {
                        selEstado.value = claveSeleccionada;
                        this.cambiarEstadoNacional(claveSeleccionada);
                    }
                }
                this.mostrarToast('Deshacer exitoso.');
            } else {
                this.mostrarToast('Sin cambios para deshacer.');
            }
        },

        solicitarRestablecer: function() {
            const banner = document.getElementById('adminConfirmBanner');
            if (banner) banner.classList.remove('d-none');
        },

        cancelarRestablecer: function() {
            const banner = document.getElementById('adminConfirmBanner');
            if (banner) banner.classList.add('d-none');
        },

        confirmarRestablecer: async function() {
            const banner = document.getElementById('adminConfirmBanner');
            if (banner) banner.classList.add('d-none');

            const cat = this.categoriaActiva || window.AdminMenuDashboard?.categoriaActiva || '';
            if (cat && window.GESMujerInstitucional && window.GESMujerInstitucional.esDimensionInstitucional(cat)) {
                await window.GESMujerInstitucional.restablecerDimensionAdmin(cat);
                this.mostrarToast('Restablecido con éxito.');
                return;
            }

            const key = this._storageKeyPorCategoria(cat);
            if (cat && cat !== 'inicio' && cat !== 'nacional' && cat !== 'estatal' && key) {
                const prev = dbGet(key);
                if (prev) {
                    dbSetPrev(key, prev);
                }
                dbRemove(key);
                this._sincronizarDatosServidor(key, 'reset', null);

                if (cat === 'educacion') {
                    const vistaEdu = document.getElementById('adminView_educacion');
                    if (vistaEdu) {
                        vistaEdu.querySelectorAll('input[type="number"][id]').forEach(el => {
                            if (el.defaultValue !== '') el.value = el.defaultValue;
                        });
                    }
                    const defs = {
                        edu_aptitud_sabe: 89.19, edu_aptitud_nosabe: 10.23, edu_aptitud_noesp: 0,
                        edu_alfa_si: 88.35, edu_alfa_no: 11.32, edu_alfa_noesp: 0,
                        edu_mat_inicial: 3938, edu_mat_preescolar: 84019, edu_mat_primaria: 239800, edu_mat_secundaria: 110641, edu_mat_mediasup: 78735, edu_mat_superior: 48973,
                        edu_esc_sinesc: 9.78, edu_esc_basica: 52.72, edu_esc_mediasup: 20.19, edu_esc_superior: 16.98, edu_esc_noesp: 0,
                        edu_asist_si: 25.55, edu_asist_no: 74.13, edu_asist_noesp: 0
                    };
                    Object.keys(defs).forEach(k => {
                        const el = document.getElementById(k);
                        if (el) el.value = defs[k];
                    });
                    if (typeof window.renderizarEducacionINEGI === 'function') {
                        window.renderizarEducacionINEGI();
                    }
                } else if (cat === 'salud') {
                    const vistaSalud = document.getElementById('adminView_salud');
                    if (vistaSalud) {
                        vistaSalud.querySelectorAll('input[type="number"][id]').forEach(el => {
                            if (el.defaultValue !== '') el.value = el.defaultValue;
                        });
                    }
                    const defs = {
                        salud_enf_endocrinas: 2622, salud_enf_corazon: 2367, salud_enf_digestivo: 894, salud_enf_respiratorio: 862,
                        salud_enf_cerebrovascular: 799, salud_enf_hipertensiva: 707, salud_enf_tumores_dig: 606,
                        salud_enf_tumores_gen: 367, salud_enf_urinario: 337, salud_enf_tumores_mama: 287,
                        salud_suicidio_ahorcamiento: 33, salud_suicidio_envenenamiento: 7, salud_suicidio_arma: 1, salud_Otra_causa: 0,
                        salud_mama_15_19: 0, salud_mama_20_24: 0, salud_mama_25_29: 2, salud_mama_30_34: 4,
                        salud_mama_35_39: 11, salud_mama_40_44: 19, salud_mama_45_49: 18, salud_mama_50_54: 23,
                        salud_mama_55_59: 19, salud_mama_60_64: 24, salud_mama_65_69: 30, salud_mama_70_74: 22,
                        salud_mama_75_79: 10, salud_mama_80_84: 16, salud_mama_85_mas: 12, salud_mama_noesp: 0,
                        salud_diabetes_0_4: 0, salud_diabetes_5_9: 0, salud_diabetes_10_14: 0,
                        salud_diabetes_15_19: 3, salud_diabetes_20_24: 3, salud_diabetes_25_29: 8,
                        salud_diabetes_30_34: 10, salud_diabetes_35_39: 17, salud_diabetes_40_44: 59,
                        salud_diabetes_45_49: 80, salud_diabetes_50_54: 170, salud_diabetes_55_59: 230,
                        salud_diabetes_60_64: 291, salud_diabetes_65_69: 336, salud_diabetes_70_74: 359,
                        salud_diabetes_75_79: 313, salud_diabetes_80_84: 294, salud_diabetes_85_mas: 347,
                        salud_diabetes_noesp: 0,
                        salud_materna_genitourinarios: 2, salud_materna_placenta: 2, salud_materna_directas: 24,
                        salud_materna_aborto: 1, salud_materna_hipertensivos: 3, salud_materna_feto: 1,
                        salud_materna_infeccion: 1, salud_materna_diabetes: 1, salud_materna_hemorragia: 6,
                        salud_materna_complicaciones: 3, salud_materna_directas_no_aborto: 7,
                        salud_materna_no_especificada: 1, salud_materna_indirectas: 6,
                        salud_infantil_perinatal: 105, salud_infantil_malformaciones: 53, salud_infantil_respiratorio: 31,
                        salud_infantil_intestinales: 10, salud_infantil_accidentes: 7, salud_infantil_viricas: 5,
                        salud_infantil_sintomas: 5, salud_infantil_bacterianas: 4, salud_infantil_endocrinas: 4,
                        salud_infantil_nervioso: 3
                    };
                    Object.keys(defs).forEach(k => {
                        const el = document.getElementById(k);
                        if (el) el.value = defs[k];
                    });
                    if (typeof window.renderizarSaludINEGI === 'function') {
                        window.renderizarSaludINEGI();
                    }
                } else if (cat === 'vivienda') {
                    const defs = {
                        viv_serv_electricidad: 1093796, viv_serv_sanitario: 1090470, viv_serv_drenaje: 901346, viv_serv_agua: 455703,
                        viv_pisos_firme: 969778, viv_pisos_tierra: 149170, viv_pisos_noesp: 2898
                    };
                    Object.keys(defs).forEach(k => {
                        const el = document.getElementById(k);
                        if (el) el.value = defs[k];
                    });
                    if (typeof window.renderizarViviendaINEGI === 'function') {
                        window.renderizarViviendaINEGI();
                    }
                } else if (cat === 'ingreso') {
                    const defs = {
                        ing_rubro_trabajo: 32613, ing_rubro_renta: 1992, ing_rubro_transf: 11587, ing_rubro_alquiler: 5811, ing_rubro_otros: 22,
                        desoc_2023_1: 1.35, desoc_2023_2: 1.22, desoc_2023_3: 1.94, desoc_2023_4: 1.54,
                        desoc_2024_1: 1.42, desoc_2024_2: 1.20, desoc_2024_3: 1.05, desoc_2024_4: 1.87,
                        desoc_2025_1: 1.63, desoc_2025_2: 1.08, desoc_2025_3: 1.66, desoc_2025_4: 1.32,
                        desoc_2026_1: 1.16, desoc_2026_2: 0.80, desoc_2026_3: 0, desoc_2026_4: 0
                    };
                    this.abrirCategoria(cat);
                    Object.keys(defs).forEach(k => {
                        const el = document.getElementById(k);
                        if (el) el.value = defs[k];
                    });
                    this._reRenderizarCategoria(cat);
                } else {
                    this.abrirCategoria(cat);
                    this._reRenderizarCategoria(cat);
                }
                this.mostrarToast('Restablecido con éxito.');
            } else {
                const selEstado = document.getElementById('selectAdminEstado');
                const claveSeleccionada = (cat === 'nacional' && selEstado) ? selEstado.value : null;
                if (typeof AdminDatos.restablecerTodo === 'function') {
                    AdminDatos.restablecerTodo();
                }
                if (this.categoriaActiva) {
                    this.abrirCategoria(this.categoriaActiva);
                    if (cat === 'nacional' && claveSeleccionada && selEstado) {
                        selEstado.value = claveSeleccionada;
                        this.cambiarEstadoNacional(claveSeleccionada);
                    }
                }
                this.mostrarToast('Restablecido con éxito.');
            }
        },

        mostrarToast: function(msg) {
            const toast = document.getElementById('adminToastAuto');
            const toastTexto = document.getElementById('adminToastAutoTexto');
            if (!toast) return;

            if (toastTexto) toastTexto.textContent = msg;
            toast.classList.remove('d-none');

            if (this._toastTimer) clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => {
                toast.classList.add('d-none');
            }, 3500);
        }
    };


    window.AdminDatos = AdminDatos;
    window.AdminDatosUI = AdminDatosUI;

    function iniciarAdminGlobal() {
        if (window.AdminDatos && typeof window.AdminDatos.init === 'function') {
            window.AdminDatos.init();
        }
        if (window.AdminDatosUI && typeof window.AdminDatosUI.init === 'function') {
            window.AdminDatosUI.init();
        }

        // Inicializar campos de contraseña sin sugerencia automática y bloquear copiar/pegar en restablecimiento
        document.querySelectorAll('#modalAdmin input[data-masked-pass="true"]').forEach(inp => {
            if (window.AdminDatosUI && typeof window.AdminDatosUI._aplicarMascaraPasswordAdmin === 'function') {
                window.AdminDatosUI._aplicarMascaraPasswordAdmin(inp, true);
            }
        });
        document.querySelectorAll('#modalAdmin input[data-no-copy-paste="true"]').forEach(inp => {
            ['paste', 'copy', 'cut', 'drop', 'dragover'].forEach(evt => {
                inp.addEventListener(evt, e => e.preventDefault());
            });
            inp.addEventListener('beforeinput', e => {
                if (e.inputType === 'insertFromPaste' || e.inputType === 'insertFromDrop') {
                    e.preventDefault();
                }
            });
            inp.addEventListener('keydown', e => {
                const k = String(e.key || '').toLowerCase();
                if ((e.ctrlKey || e.metaKey) && (k === 'c' || k === 'v' || k === 'x')) {
                    e.preventDefault();
                    return;
                }
                if ((e.shiftKey || e.ctrlKey) && e.key === 'Insert') {
                    e.preventDefault();
                }
            });
        });

        // Validación estricta de solo números (sin letras ni símbolos e/E/+/-) y ejemplos sin obligar a borrar 0
        function esCampoNumericoAdmin(el) {
            if (!el || el.tagName !== 'INPUT' || el.readOnly) return false;
            if (!el.closest('#modalAdmin')) return false;
            return el.type === 'number' || el.dataset.soloEnteros === 'true' || el.dataset.soloDecimales === 'true';
        }

        function permiteDecimalesAdmin(el) {
            if (el.dataset.soloEnteros === 'true') return false;
            if (el.dataset.soloDecimales === 'true') return true;
            const step = (el.getAttribute('step') || '').trim().toLowerCase();
            return step === 'any' || step.indexOf('.') !== -1;
        }

        function limpiarValorNumerico(raw, permiteDec) {
            let txt = String(raw || '').replace(/,/g, '.');
            if (!permiteDec) {
                return txt.replace(/\D+/g, '');
            }
            txt = txt.replace(/[^0-9.]/g, '');
            const idx = txt.indexOf('.');
            if (idx !== -1) {
                txt = txt.slice(0, idx + 1) + txt.slice(idx + 1).replace(/\./g, '');
            }
            return txt;
        }

        document.querySelectorAll('#modalAdmin input[type="number"]').forEach(inp => {
            if (inp.readOnly) return;
            if (!inp.getAttribute('placeholder')) {
                inp.setAttribute('placeholder', permiteDecimalesAdmin(inp) ? 'Ej. 12.5' : 'Ej. 10');
            }
            if (!inp.getAttribute('inputmode')) {
                inp.setAttribute('inputmode', permiteDecimalesAdmin(inp) ? 'decimal' : 'numeric');
            }
        });

        document.addEventListener('focusin', function(event) {
            const inp = event.target;
            if (!esCampoNumericoAdmin(inp)) return;
            if (inp.value === '0') {
                inp.select();
            }
        });

        document.addEventListener('keydown', function(event) {
            const inp = event.target;
            if (!esCampoNumericoAdmin(inp)) return;
            if (event.ctrlKey || event.metaKey || event.altKey) return;
            const permitidas = ['Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
            if (permitidas.includes(event.key)) return;
            if (/^[0-9]$/.test(event.key)) return;
            if (permiteDecimalesAdmin(inp) && event.key === '.' && String(inp.value || '').indexOf('.') === -1) {
                return;
            }
            event.preventDefault();
        });

        document.addEventListener('paste', function(event) {
            const inp = event.target;
            if (!esCampoNumericoAdmin(inp)) return;
            const textoPegado = (event.clipboardData || window.clipboardData)?.getData('text') || '';
            const permiteDec = permiteDecimalesAdmin(inp);
            const limpio = limpiarValorNumerico(textoPegado, permiteDec);
            if (limpio !== textoPegado) {
                event.preventDefault();
                if (limpio !== '') {
                    const maxLen = inp.maxLength > 0 ? inp.maxLength : 0;
                    inp.value = maxLen > 0 ? limpio.slice(0, maxLen) : limpio;
                    inp.dispatchEvent(new Event('input', { bubbles: true }));
                } else {
                    window.AdminDatosUI?.mostrarToast?.('Solo se permiten números en este campo.');
                }
            }
        });

        document.addEventListener('input', function(event) {
            const inp = event.target;
            if (!esCampoNumericoAdmin(inp)) return;
            const permiteDec = permiteDecimalesAdmin(inp);
            let limpio = limpiarValorNumerico(inp.value, permiteDec);
            if (inp.maxLength > 0) limpio = limpio.slice(0, inp.maxLength);
            if (inp.value !== limpio) {
                inp.value = limpio;
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarAdminGlobal);
    } else {
        iniciarAdminGlobal();
    }
})(window);
