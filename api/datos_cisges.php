<?php
// api/datos_cisges.php - Provee los valores base de Plataforma más los incrementos sincronizados desde CISGES (datos_indicadores)

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/conexion.php';

function normalizarClaveRegionCisges(string $regRaw): ?string
{
    $reg = function_exists('mb_strtoupper')
        ? mb_strtoupper(trim($regRaw), 'UTF-8')
        : strtoupper(trim($regRaw));
    $reg = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú'], ['A', 'E', 'I', 'O', 'U'], $reg);
    if ($reg === '') {
        return null;
    }
    if (strpos($reg, 'VALLES') !== false) return 'Valles Centrales';
    if (strpos($reg, 'ISTMO') !== false || strpos($reg, 'ITSMO') !== false) return 'Istmo';
    if (strpos($reg, 'TUXTEPEC') !== false || strpos($reg, 'PAPALOAPAN') !== false) return 'Tuxtepec';
    if (strpos($reg, 'COSTA') !== false) return 'Costa';
    if (strpos($reg, 'MIXTECA') !== false) return 'Mixteca';
    if (strpos($reg, 'SIERRA SUR') !== false) return 'Sierra Sur';
    if (strpos($reg, 'SIERRA NORTE') !== false) return 'Sierra Norte';
    if (strpos($reg, 'CAÑADA') !== false || strpos($reg, 'CANADA') !== false) return 'Cañada';
    return null;
}

function sumarIndicadorSincronizado(PDO $pdo, string $indicador): int
{
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(COALESCE(valor, 1)), 0) FROM datos_indicadores WHERE id_indicador = :ind");
        $stmt->execute([':ind' => $indicador]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

try {
    // -------------------------------------------------------------
    // 1. DIMENSIÓN: FEMINICIDIOS (valores base + sincronizados)
    // -------------------------------------------------------------
    $femCounts = [
        'Valles Centrales' => 28,
        'Istmo'            => 43,
        'Tuxtepec'         => 4,
        'Costa'            => 38,
        'Mixteca'          => 13,
        'Sierra Sur'       => 16,
        'Sierra Norte'     => 6,
        'Cañada'           => 6,
    ];

    try {
        $stmtSync = $pdo->query("SELECT id_region, SUM(COALESCE(valor, 1)) AS c FROM datos_indicadores WHERE id_indicador = 'feminicidios' GROUP BY id_region");
        while ($r = $stmtSync->fetch(PDO::FETCH_ASSOC)) {
            $clave = normalizarClaveRegionCisges((string)($r['id_region'] ?? ''));
            if ($clave !== null) {
                $femCounts[$clave] = max(0, $femCounts[$clave] + (int)$r['c']);
            }
        }
    } catch (Exception $e) {}

    $femTotal  = array_sum($femCounts);
    $femLabels = array_keys($femCounts);
    $femData   = array_values($femCounts);

    // -------------------------------------------------------------
    // 2. DIMENSIÓN: ATENDIDAS (valores base [4, 2, 2, 27] + sincronizados)
    // -------------------------------------------------------------
    $atendidasData = [4, 2, 2, 27];
    $atendidasData[0] = max(0, $atendidasData[0] + sumarIndicadorSincronizado($pdo, 'atendidas') + sumarIndicadorSincronizado($pdo, 'atendidas_mujeres_adultas'));
    $atendidasData[1] = max(0, $atendidasData[1] + sumarIndicadorSincronizado($pdo, 'atendidas_adolescentes'));
    $atendidasData[2] = max(0, $atendidasData[2] + sumarIndicadorSincronizado($pdo, 'atendidas_madres_tutoras'));
    $atendidasData[3] = max(0, $atendidasData[3] + sumarIndicadorSincronizado($pdo, 'atendidas_ninas_ninos'));
    $totalAtendidas = array_sum($atendidasData);

    // -------------------------------------------------------------
    // 3. DIMENSIÓN: PSICOLOGÍA (valores base [0, 0, 0, 0] + sincronizados)
    // -------------------------------------------------------------
    $psicLabels = ["Asesoría inicial", "Terapia continua", "Contención en crisis", "Canalización clínica"];
    $psicData   = [0, 0, 0, 0];
    $psicData[0] = max(0, $psicData[0] + sumarIndicadorSincronizado($pdo, 'psicologia'));
    $psicData[1] = max(0, $psicData[1] + sumarIndicadorSincronizado($pdo, 'psicologia_terapia'));
    $psicData[2] = max(0, $psicData[2] + sumarIndicadorSincronizado($pdo, 'psicologia_crisis'));
    $psicData[3] = max(0, $psicData[3] + sumarIndicadorSincronizado($pdo, 'psicologia_canalizacion'));
    $psicTotal  = array_sum($psicData);

    // -------------------------------------------------------------
    // 4. DIMENSIÓN: JUICIOS Y ASESORÍA LEGAL (valores base + sincronizados)
    // -------------------------------------------------------------
    $juiciosLabels = ["Asesoría legal", "Pensión alimenticia", "Guarda y custodia", "Divorcio incausado", "Órdenes de protección"];
    $juiciosData   = [0, 0, 0, 0, 0];
    $juiciosData[0] = max(0, $juiciosData[0] + sumarIndicadorSincronizado($pdo, 'juicios'));
    $juiciosData[1] = max(0, $juiciosData[1] + sumarIndicadorSincronizado($pdo, 'juicios_pension'));
    $juiciosData[2] = max(0, $juiciosData[2] + sumarIndicadorSincronizado($pdo, 'juicios_guarda'));
    $juiciosData[3] = max(0, $juiciosData[3] + sumarIndicadorSincronizado($pdo, 'juicios_divorcio'));
    $juiciosData[4] = max(0, $juiciosData[4] + sumarIndicadorSincronizado($pdo, 'juicios_ordenes'));
    $juiciosTotal  = array_sum($juiciosData);

    // -------------------------------------------------------------
    // 5. DIMENSIÓN: TALLERES Y CAPACITACIÓN COMUNITARIA (valores base + sincronizados)
    // -------------------------------------------------------------
    $talleresData = [0, 0, 0, 0];
    $talleresData[0] = max(0, $talleresData[0] + sumarIndicadorSincronizado($pdo, 'talleres'));
    $talleresData[1] = max(0, $talleresData[1] + sumarIndicadorSincronizado($pdo, 'talleres_diplomados'));
    $talleresData[2] = max(0, $talleresData[2] + sumarIndicadorSincronizado($pdo, 'talleres_seminarios'));
    $talleresData[3] = max(0, $talleresData[3] + sumarIndicadorSincronizado($pdo, 'talleres_modulos'));
    $totalTalleres = array_sum($talleresData);

    // -------------------------------------------------------------
    // 6. DIMENSIÓN: PROYECTOS INSTITUCIONALES Y FONDOS (valores base + sincronizados)
    // -------------------------------------------------------------
    $proyectosData = [0, 0, 0];
    $proyectosData[0] = max(0, $proyectosData[0] + sumarIndicadorSincronizado($pdo, 'proyectos'));
    $proyectosData[1] = max(0, $proyectosData[1] + sumarIndicadorSincronizado($pdo, 'proyectos_concluidos'));
    $proyectosData[2] = max(0, $proyectosData[2] + sumarIndicadorSincronizado($pdo, 'proyectos_gestion'));
    $proyectosTotal = array_sum($proyectosData);

    echo json_encode([
        'status' => 'success',
        'dimensiones' => [
            'feminicidios' => [
                'kpiTotal' => $femTotal,
                'labels'   => $femLabels,
                'data'     => $femData,
            ],
            'atendidas' => [
                'kpiTotal' => $totalAtendidas,
                'labels'   => ["Mujeres adultas", "Adolescentes", "Madres tutoras", "Niñas y niños"],
                'data'     => $atendidasData,
            ],
            'psicologia' => [
                'kpiTotal' => $psicTotal,
                'labels'   => $psicLabels,
                'data'     => $psicData,
            ],
            'juicios' => [
                'kpiTotal' => $juiciosTotal,
                'labels'   => $juiciosLabels,
                'data'     => $juiciosData,
            ],
            'talleres' => [
                'kpiTotal' => $totalTalleres,
                'labels'   => ["Talleres comunitarios", "Diplomados", "Seminarios", "Módulos"],
                'data'     => $talleresData,
            ],
            'proyectos' => [
                'kpiTotal' => $proyectosTotal,
                'labels'   => ["Activos", "Concluidos", "En gestión"],
                'data'     => $proyectosData,
            ],
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('Error en datos_cisges.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'mensaje' => 'Error interno al consultar datos CISGES.']);
}