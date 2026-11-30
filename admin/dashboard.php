<?php
// admin/dashboard.php - Panel de control y auditoría para la administradora de GESMujer
require_once __DIR__ . '/includes/sesion.php';
verificarAutenticacion();

// Cerrar sesión
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../api/conexion.php';

// Consultar métricas del sistema
$total_registros = 0;
$total_logs = 0;
$logs_recientes = [];

try {
    // Total de registros sincronizados
    $stmt = $pdo->query("SELECT COUNT(*) FROM datos_indicadores");
    $total_registros = $stmt->fetchColumn();
} catch (Exception $e) {
    // Si la tabla aún no tiene datos
    $total_registros = 0;
}

try {
    // Últimos logs de sincronización
    $stmt_logs = $pdo->query("SELECT * FROM logs_sincronizacion ORDER BY id_log DESC LIMIT 15");
    $logs_recientes = $stmt_logs->fetchAll();
    $total_logs = count($logs_recientes);
} catch (Exception $e) {
    $logs_recientes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control | GESMujer</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Fuente formal: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ges-morado-profundo: #4a154b;
            --ges-rosa-mexicano: #c2185b;
        }
        /* ── Tipografía formal ── */
        *, body {
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif !important;
            letter-spacing: -0.01em;
        }
        body {
            background-color: #f4f2f7;
            font-size: 0.925rem;
            color: #1a1a2e;
        }
        /* ── Navbar ── */
        .navbar-admin {
            background: linear-gradient(90deg, #4a154b 0%, #701d57 100%);
            box-shadow: 0 3px 12px rgba(0,0,0,0.18);
        }
        .navbar-admin .navbar-brand {
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.01em;
        }
        /* ── Tarjetas KPI ── */
        .stat-card-admin {
            background: #ffffff;
            border-radius: 14px;
            padding: 22px 24px;
            border: none;
            box-shadow: 0 2px 12px rgba(74,21,75,0.07);
            border-left: 5px solid #701d57;
        }
        .stat-card-admin .small.text-muted.fw-bold {
            font-size: 0.72rem;
            font-weight: 700 !important;
            letter-spacing: 0.08em;
            color: #6b5a6e !important;
        }
        .stat-card-admin .fs-2 {
            font-size: 2rem !important;
            font-weight: 800 !important;
            line-height: 1.1;
        }
        /* ── Tablas ── */
        .table thead th {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.07em;
            color: #4a154b;
            background: #f9f5fb;
        }
        .table tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: middle;
        }
        .table tbody td.fw-bold { font-weight: 600 !important; }
        /* ── Cards ── */
        .card-header h5 {
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: -0.01em;
        }
        /* ── Fuentes oficiales ── */
        .fuente-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #ede5f0;
            padding: 14px 18px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            transition: box-shadow 0.18s;
        }
        .fuente-card:hover { box-shadow: 0 4px 18px rgba(74,21,75,0.10); }
        .fuente-num {
            flex-shrink: 0;
            width: 30px; height: 30px;
            background: #4a154b;
            color: #fff;
            border-radius: 50%;
            font-size: 0.75rem;
            font-weight: 800;
            display: flex; align-items: center; justify-content: center;
        }
        .fuente-titulo {
            font-size: 0.82rem;
            font-weight: 700;
            color: #2b082d;
            margin-bottom: 2px;
        }
        .fuente-link {
            font-size: 0.75rem;
            color: #701d57;
            word-break: break-all;
            text-decoration: none;
            font-weight: 500;
        }
        .fuente-link:hover { text-decoration: underline; color: #c2185b; }
        .fuente-dim {
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            background: #f3eaf5;
            color: #701d57;
            border-radius: 999px;
            padding: 2px 9px;
            margin-bottom: 4px;
            display: inline-block;
        }
        /* ── Badges ── */
        .badge { font-family: 'Inter', sans-serif !important; font-weight: 600; }
    </style>
</head>
<body>

    <!-- Navegación del Panel Administrativo -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-admin">
        <div class="container-fluid px-4">
            <span class="navbar-brand fw-bold">
                <i class="fa-solid fa-lock me-2"></i> Panel de Control | GESMujer
            </span>
            <div class="ms-auto d-flex align-items-center">
                <span class="text-white small me-3 d-none d-md-inline">
                    <i class="fa-solid fa-user-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['admin_nombre'] ?? 'Administradora'); ?>
                </span>
                <a href="../index.html" class="btn btn-outline-light btn-sm rounded-pill px-3 me-2" target="_blank">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Ver Portal Público
                </a>
                <a href="dashboard.php?logout=1" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold">
                    <i class="fa-solid fa-power-off me-1"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">

        <!-- Fila de Resumen / KPIs de Control -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="stat-card-admin">
                    <div class="small text-muted fw-bold text-uppercase">Datos Sincronizados (CISGES)</div>
                    <div class="fs-2 fw-bold text-dark"><?php echo number_format($total_registros); ?></div>
                    <div class="small text-muted">Registros acumulados en base de datos</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="stat-card-admin" style="border-left-color: var(--ges-rosa-mexicano);">
                    <div class="small text-muted fw-bold text-uppercase">Estado de la API REST</div>
                    <div class="fs-2 fw-bold text-success"><i class="fa-solid fa-circle-check me-1"></i> Activa</div>
                    <div class="small text-muted">Endpoint: /api/sincronizar.php</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="stat-card-admin" style="border-left-color: #00897b;">
                    <div class="small text-muted fw-bold text-uppercase">Eventos de Auditoría</div>
                    <div class="fs-2 fw-bold text-dark"><?php echo number_format($total_logs); ?></div>
                    <div class="small text-muted">Últimas transacciones registradas</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Bitácora de Sincronizaciones -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> Bitácora de Auditoría (logs_sincronizacion)
                </h5>
                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                    Monitoreo en Tiempo Real
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Fecha y Hora</th>
                                <th>Estado</th>
                                <th>Mensaje del Sistema</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs_recientes)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="fa-solid fa-inbox fs-3 d-block mb-2 text-secondary"></i>
                                        Aún no hay registros de sincronización en la bitácora.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs_recientes as $log): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-muted"><?php echo $log['id_log']; ?></td>
                                        <td class="small"><?php echo htmlspecialchars($log['fecha']); ?></td>
                                        <td>
                                            <?php if ($log['estado'] === 'ÉXITO'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill fw-bold">
                                                    <i class="fa-solid fa-check me-1"></i> ÉXITO
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill fw-bold">
                                                    <i class="fa-solid fa-xmark me-1"></i> ERROR
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?php echo htmlspecialchars($log['mensaje']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ══ FUENTES OFICIALES ══════════════════════════════════════════ -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-book-open text-warning me-2"></i> Fuentes Oficiales de Datos
                </h5>
                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                    INEGI · 8 dimensiones
                </span>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small mb-4" style="font-size:0.82rem;">
                    <i class="fa-solid fa-circle-info me-1 text-primary"></i>
                    Para actualizar los datos de cualquier gráfica, consulta la fuente oficial correspondiente y actualiza los valores en el sistema.
                </p>
                <div class="row g-3">

                    <!-- 1. Salud -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">1</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Salud</div>
                                <div class="fuente-titulo">Mortalidad general y causas de muerte — INEGI</div>
                                <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=mortalidad_Mortalidad_05_31099426-f9d4-491e-bf34-214a85a7bc0f" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    inegi.org.mx · Mortalidad (Gráfica 3 & 5)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Educación -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">2</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Educación</div>
                                <div class="fuente-titulo">Nivel de instrucción y escolaridad — INEGI</div>
                                <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=educacion_Educacion_01_72199959-16b9-47e6-8cfa-2a4d5fb27958" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    inegi.org.mx · Educación (Gráficas 1–5)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Vivienda -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">3</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Vivienda</div>
                                <div class="fuente-titulo">Viviendas y servicios disponibles — INEGI Censo 2020</div>
                                <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Vivienda_Vivienda_04_1fb94584-4816-4435-a1b7-4689b8d2ee81&idrt=56&opc=t" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    inegi.org.mx · Vivienda (Gráficas 1–2)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Ingresos -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">4</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Ingresos</div>
                                <div class="fuente-titulo">Hogares e ingresos por sexo — INEGI / ENOE</div>
                                <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Hogares_Hogares_11_861f5732-c3db-4614-be03-741f649d605c&idrt=54&opc=t" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    inegi.org.mx · Hogares e Ingresos (Gráficas 1–3)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 5. Lenguas -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">5</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Lenguas Indígenas</div>
                                <div class="fuente-titulo">Población hablante de lengua indígena — INEGI Censo 2020</div>
                                <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=LenguaIndigena_Lengua_02_2fc3e39a-e279-413e-897d-6240bc5bf881&idrt=132&opc=t" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    inegi.org.mx · Lengua Indígena (Gráficas 1–4)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 6. Violencia -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">6</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Violencia</div>
                                <div class="fuente-titulo">Indicadores de violencia contra la mujer — INEGI / ENDIREH</div>
                                <a href="https://sc.inegi.org.mx/SIESVIM1/paginas/indicadores.jsf?t=24&s=50&c=50" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    sc.inegi.org.mx · Violencia (Gráficas 1–4)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 7. Ciberacoso -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">7</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Ciberacoso</div>
                                <div class="fuente-titulo">Módulo sobre Ciberacoso (MOCIBA 2025) — INEGI</div>
                                <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?px=MOCIBA2025_pre-cib_es&bd=mociba" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    inegi.org.mx · MOCIBA 2025 (Gráficas 1–4)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 8. Salud Mental -->
                    <div class="col-12 col-md-6">
                        <div class="fuente-card">
                            <div class="fuente-num">8</div>
                            <div class="flex-grow-1">
                                <div class="fuente-dim">Salud Mental</div>
                                <div class="fuente-titulo">Tabulados de Salud Mental — INEGI</div>
                                <a href="https://www.inegi.org.mx/app/tabulados/interactivos/?pxq=Salud_Mental_07_2cc5c0fc-a84a-4905-90fa-5aa74491c824" target="_blank" class="fuente-link">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" style="font-size:.65rem;"></i>
                                    inegi.org.mx · Salud Mental (Gráfica 2)
                                </a>
                            </div>
                        </div>
                    </div>

                </div><!-- /row -->
            </div>
        </div>
        <!-- ══════════════════════════════════════════════════════════════ -->

    </div>

</body>
</html>
