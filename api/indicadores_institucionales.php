<?php
// api/indicadores_institucionales.php - Gestión mensual y anual de las 6 dimensiones institucionales de GESMujer

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/conexion.php';

aplicarCabecerasSeguridadJson();

function responderInstJson(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function catalogoDimensionesInstitucionales(): array
{
    return [
        'atendidas' => [
            'id'     => 1,
            'nombre' => 'Usuarias Atendidas',
            'icono'  => 'fa-people-group',
            'subcategorias' => [
                'mujeres_adultas' => 'Mujeres adultas',
                'adolescentes'    => 'Adolescentes',
                'madres_tutoras'  => 'Madres tutoras',
                'ninas_ninos'     => 'Niñas y niños',
            ],
            'defaults_2026_mes' => [
                'mujeres_adultas' => 4,
                'adolescentes'    => 2,
                'madres_tutoras'  => 2,
                'ninas_ninos'     => 27,
            ],
            'desc_mensual' => 'Seguimiento mensual de mujeres adultas, adolescentes, madres tutoras y niñas y niños acompañados por GESMujer. Permite observar el comportamiento mes a mes de la atención integral brindada.',
            'desc_anual'   => 'Cada cifra en esta gráfica representa a una mujer, una adolescente o una niña que encontró en GESMujer un espacio seguro para ser escuchada. El consolidado anual permite evaluar el alcance acumulado y comparar la evolución entre años.',
        ],
        'psicologia' => [
            'id'     => 2,
            'nombre' => 'Atención Psicológica',
            'icono'  => 'fa-hand-holding-heart',
            'subcategorias' => [
                'psicologia_asesoria_inicial'     => 'Asesoría inicial',
                'psicologia_terapia_continua'     => 'Terapia continua',
                'psicologia_contencion_crisis'    => 'Contención en crisis',
                'psicologia_canalizacion_clinica' => 'Canalización clínica',
            ],
            'defaults_2026_mes' => [
                'psicologia_asesoria_inicial'     => 0,
                'psicologia_terapia_continua'     => 0,
                'psicologia_contencion_crisis'    => 0,
                'psicologia_canalizacion_clinica' => 0,
            ],
            'desc_mensual' => 'Registro mensual de sesiones de asesoría inicial, terapia continua, contención en crisis y canalización clínica brindadas con perspectiva de género.',
            'desc_anual'   => 'A través del acompañamiento psicológico sostenemos a niñas, adolescentes y mujeres en su proceso de sanación emocional. El acumulado anual muestra la cobertura total de servicios terapéuticos por año.',
        ],
        'juicios' => [
            'id'     => 3,
            'nombre' => 'Juicios y Asesoría Legal',
            'icono'  => 'fa-scale-balanced',
            'subcategorias' => [
                'juicios_asesoria_legal'      => 'Asesoría legal',
                'juicios_pension_alimenticia' => 'Pensión alimenticia',
                'juicios_guarda_custodia'     => 'Guarda y custodia',
                'juicios_divorcio_incausado'  => 'Divorcio incausado',
                'juicios_ordenes_proteccion'  => 'Órdenes de protección',
            ],
            'defaults_2026_mes' => [
                'juicios_asesoria_legal'      => 0,
                'juicios_pension_alimenticia' => 0,
                'juicios_guarda_custodia'     => 0,
                'juicios_divorcio_incausado'  => 0,
                'juicios_ordenes_proteccion'  => 0,
            ],
            'desc_mensual' => 'Seguimiento mensual de asesorías legales, demandas familiares y solicitudes de órdenes de protección acompañadas por el área jurídica de GESMujer.',
            'desc_anual'   => 'En GESMujer acompañamos jurídicamente a mujeres que enfrentan litigios familiares y procesos de restitución de derechos. El resumen anual consolida los servicios jurídicos acumulados por año.',
        ],
        'feminicidios' => [
            'id'     => 4,
            'nombre' => 'Registro de Feminicidios',
            'icono'  => 'fa-ribbon',
            'subcategorias' => [
                'valles_centrales' => 'Valles Centrales',
                'istmo'            => 'Istmo',
                'Papaloapan'       => 'Papaloapan',
                'costa'            => 'Costa',
                'mixteca'          => 'Mixteca',
                'sierra_sur'       => 'Sierra Sur',
                'sierra_norte'     => 'Sierra Norte',
                'canada'           => 'Cañada',
            ],
            'defaults_2026_mes' => [
                'valles_centrales' => 28,
                'istmo'            => 43,
                'Papaloapan'       => 4,
                'costa'            => 38,
                'mixteca'          => 13,
                'sierra_sur'       => 16,
                'sierra_norte'     => 6,
                'canada'           => 6,
            ],
            'desc_mensual' => 'Monitoreo hemerográfico mensual de feminicidios en las 8 regiones de Oaxaca para visibilizar la incidencia mes a mes y fortalecer la exigencia de prevención y justicia.',
            'desc_anual'   => 'Documentamos hemerográficamente los feminicidios ocurridos en las 8 regiones de Oaxaca. La vista anual concentra la distribución territorial y la evolución comparativa entre años.',
        ],
        'talleres' => [
            'id'     => 5,
            'nombre' => 'Talleres y Capacitación',
            'icono'  => 'fa-chalkboard-user',
            'subcategorias' => [
                'talleres_comunitarios' => 'Talleres comunitarios',
                'talleres_diplomados'   => 'Diplomados',
                'talleres_seminarios'   => 'Seminarios',
                'talleres_modulos'      => 'Módulos',
            ],
            'defaults_2026_mes' => [
                'talleres_comunitarios' => 0,
                'talleres_diplomados'   => 0,
                'talleres_seminarios'   => 0,
                'talleres_modulos'      => 0,
            ],
            'desc_mensual' => 'Seguimiento mensual de talleres comunitarios, diplomados, seminarios y módulos formativos impartidos en comunidades de Oaxaca.',
            'desc_anual'   => 'La formación es una herramienta de liberación. El consolidado anual reúne todos los procesos formativos realizados durante el año en derechos humanos, prevención de violencias y autonomía.',
        ],
        'proyectos' => [
            'id'     => 6,
            'nombre' => 'Proyectos Institucionales',
            'icono'  => 'fa-diagram-project',
            'subcategorias' => [
                'proyectos_activos'     => 'Activos',
                'proyectos_concluidos'  => 'Concluidos',
                'proyectos_en_gestion'  => 'En gestión',
            ],
            'defaults_2026_mes' => [
                'proyectos_activos'     => 0,
                'proyectos_concluidos'  => 0,
                'proyectos_en_gestion'  => 0,
            ],
            'desc_mensual' => 'Estado mensual de la cartera de proyectos institucionales activos, concluidos y en gestión ejecutados por GESMujer.',
            'desc_anual'   => 'Gestionamos proyectos que transforman realidades con respaldo de fondos públicos y donativos. La vista anual resume el alcance y avance anual de la cartera institucional.',
        ],
    ];
}

function obtenerMapaDimensiones(PDO $pdo): array
{
    $catalogo = catalogoDimensionesInstitucionales();
    $claves = array_keys($catalogo);
    $placeholders = implode(',', array_fill(0, count($claves), '?'));
    $stmt = $pdo->prepare("SELECT id, clave FROM dimensiones WHERE clave IN ({$placeholders})");
    $stmt->execute($claves);
    $mapa = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $mapa[$row['clave']] = (int)$row['id'];
    }
    return $mapa;
}

function consultarTodosLosDatosInstitucionales(PDO $pdo): array
{
    $catalogo = catalogoDimensionesInstitucionales();
    $mapaIds = obtenerMapaDimensiones($pdo);
    $idToClave = array_flip($mapaIds);

    $resultado = [];
    foreach ($catalogo as $clave => $meta) {
        $resultado[$clave] = [
            'anio_actual'   => (int)date('Y'),
            'subcategorias' => $meta['subcategorias'],
            'registros'     => [],
        ];
    }

    if (empty($mapaIds)) {
        return $resultado;
    }

    $idsSql = implode(',', array_map('intval', array_values($mapaIds)));

    $stmtReg = $pdo->query("
        SELECT dimension_id, anio, mes, subcategoria, valor
        FROM indicadores_mensuales
        WHERE dimension_id IN ({$idsSql})
        ORDER BY anio ASC, mes ASC
    ");
    while ($r = $stmtReg->fetch(PDO::FETCH_ASSOC)) {
        $clave = $idToClave[(int)$r['dimension_id']] ?? null;
        if ($clave === null) continue;
        $anioStr = (string)(int)$r['anio'];
        $mesStr  = (string)(int)$r['mes'];
        if (!isset($resultado[$clave]['registros'][$anioStr])) {
            $resultado[$clave]['registros'][$anioStr] = [];
        }
        if (!isset($resultado[$clave]['registros'][$anioStr][$mesStr])) {
            $resultado[$clave]['registros'][$anioStr][$mesStr] = [];
        }
        $resultado[$clave]['registros'][$anioStr][$mesStr][$r['subcategoria']] = (int)$r['valor'];
    }

    return $resultado;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $datos = consultarTodosLosDatosInstitucionales($pdo);
        responderInstJson(200, [
            'status'      => 'success',
            'dimensiones' => $datos,
        ]);
    } catch (Exception $e) {
        error_log('Error consultando indicadores institucionales: ' . $e->getMessage());
        responderInstJson(500, ['status' => 'error', 'mensaje' => 'No se pudieron consultar los indicadores.']);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderInstJson(405, ['status' => 'error', 'mensaje' => 'Método no permitido.']);
}

// Operaciones de escritura: requieren sesión administrativa válida + CSRF
iniciarSesionSegura();
$raw = file_get_contents('php://input');
$payload = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrfRecibido = $payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verificarCsrfToken($csrfRecibido)) {
    responderInstJson(403, [
        'status'     => 'error',
        'mensaje'    => 'Token de seguridad expirado. Recarga e inténtalo nuevamente.',
        'csrf_token' => obtenerCsrfToken(),
    ]);
}

if (!validarSesionYDispositivoActivo($pdo)) {
    responderInstJson(401, ['status' => 'error', 'mensaje' => 'Sesión administrativa no autorizada.']);
}

$adminId = (int)$_SESSION['admin_id'];
$action = (string)($payload['action'] ?? '');
$dimension = trim((string)($payload['dimension'] ?? ''));
$catalogo = catalogoDimensionesInstitucionales();
$mapaIds = obtenerMapaDimensiones($pdo);

if (!isset($catalogo[$dimension]) || !isset($mapaIds[$dimension])) {
    responderInstJson(400, ['status' => 'error', 'mensaje' => 'Dimensión institucional no válida.']);
}

$dimensionId = $mapaIds[$dimension];

if ($action === 'save_month') {
    $anio = (int)($payload['anio'] ?? 0);
    $mes  = (int)($payload['mes'] ?? -1);
    $valores = $payload['valores'] ?? null;

    if ($anio < 2000 || $anio > 2100) {
        responderInstJson(400, ['status' => 'error', 'mensaje' => 'Ingresa un año válido (entre 2000 y 2100).']);
    }
    if ($mes < 1 || $mes > 12) {
        responderInstJson(400, ['status' => 'error', 'mensaje' => 'Selecciona un mes válido (1 a 12). El acumulado anual se calcula automáticamente desde los meses.']);
    }
    if (!is_array($valores)) {
        responderInstJson(400, ['status' => 'error', 'mensaje' => 'Formato de valores inválido.']);
    }

    $subcatsValidas = array_keys($catalogo[$dimension]['subcategorias']);
    try {
        $pdo->beginTransaction();
        $stmtUp = $pdo->prepare("
            INSERT INTO indicadores_mensuales (dimension_id, anio, mes, subcategoria, valor, actualizado_por, actualizado_en)
            VALUES (:dim, :anio, :mes, :sub, :val, :admin, NOW())
            ON DUPLICATE KEY UPDATE
                valor = VALUES(valor),
                actualizado_por = VALUES(actualizado_por),
                actualizado_en = NOW()
        ");

        foreach ($subcatsValidas as $sub) {
            $rawVal = $valores[$sub] ?? 0;
            if (!is_numeric($rawVal) || (int)$rawVal < 0) {
                throw new InvalidArgumentException("El valor de {$sub} debe ser un entero mayor o igual a cero.");
            }
            $stmtUp->execute([
                ':dim'   => $dimensionId,
                ':anio'  => $anio,
                ':mes'   => $mes,
                ':sub'   => $sub,
                ':val'   => (int)$rawVal,
                ':admin' => $adminId,
            ]);
        }

        // Eliminar cualquier registro manual anual heredado (mes = 0) de ese año para evitar doble conteo
        $stmtCleanAnual = $pdo->prepare("
            DELETE FROM indicadores_mensuales
            WHERE dimension_id = :dim AND anio = :anio AND mes = 0
        ");
        $stmtCleanAnual->execute([
            ':dim'  => $dimensionId,
            ':anio' => $anio,
        ]);

        $pdo->commit();
        registrarLogSeguridad($pdo, $adminId, 'INDICADOR_ACTUALIZADO', "Se actualizó {$dimension} ({$anio}-M{$mes}).");

        responderInstJson(200, [
            'status'      => 'success',
            'mensaje'     => 'Datos guardados correctamente en la base de datos.',
            'dimensiones' => consultarTodosLosDatosInstitucionales($pdo),
            'csrf_token'  => obtenerCsrfToken(),
        ]);
    } catch (InvalidArgumentException $ie) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        responderInstJson(400, ['status' => 'error', 'mensaje' => $ie->getMessage()]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Error guardando indicador mensual: ' . $e->getMessage());
        responderInstJson(500, ['status' => 'error', 'mensaje' => 'Error interno al guardar los datos.']);
    }
}

if ($action === 'reset_dimension') {
    $subcatsValidas = array_keys($catalogo[$dimension]['subcategorias']);
    $defaultsMes = $catalogo[$dimension]['defaults_2026_mes'] ?? [];
    $anioBase = max(2026, (int)date('Y'));
    $mesBase = (int)date('n');

    try {
        $pdo->beginTransaction();
        $stmtDel = $pdo->prepare("DELETE FROM indicadores_mensuales WHERE dimension_id = :dim");
        $stmtDel->execute([':dim' => $dimensionId]);

        $sumaDefaults = array_sum(array_map('intval', $defaultsMes));
        if ($sumaDefaults > 0) {
            $stmtIns = $pdo->prepare("
                INSERT INTO indicadores_mensuales (dimension_id, anio, mes, subcategoria, valor, actualizado_por, actualizado_en)
                VALUES (:dim, :anio, :mes, :sub, :val, :admin, NOW())
            ");
            foreach ($subcatsValidas as $sub) {
                $stmtIns->execute([
                    ':dim'   => $dimensionId,
                    ':anio'  => $anioBase,
                    ':mes'   => $mesBase,
                    ':sub'   => $sub,
                    ':val'   => max(0, (int)($defaultsMes[$sub] ?? 0)),
                    ':admin' => $adminId,
                ]);
            }
        }

        $pdo->commit();
        registrarLogSeguridad($pdo, $adminId, 'INDICADOR_RESTABLECIDO', "Se restableció la dimensión {$dimension} a sus valores originales.");

        responderInstJson(200, [
            'status'      => 'success',
            'mensaje'     => 'Datos restablecidos correctamente.',
            'dimensiones' => consultarTodosLosDatosInstitucionales($pdo),
            'csrf_token'  => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Error restableciendo indicador institucional: ' . $e->getMessage());
        responderInstJson(500, ['status' => 'error', 'mensaje' => 'Error interno al restablecer los datos.']);
    }
}

if ($action === 'restore_dimension') {
    $registros = $payload['registros'] ?? null;
    if (!is_array($registros)) {
        responderInstJson(400, ['status' => 'error', 'mensaje' => 'Formato de respaldo inválido.']);
    }

    $subcatsValidas = array_keys($catalogo[$dimension]['subcategorias']);
    try {
        $pdo->beginTransaction();
        $stmtDel = $pdo->prepare("DELETE FROM indicadores_mensuales WHERE dimension_id = :dim");
        $stmtDel->execute([':dim' => $dimensionId]);

        $stmtIns = $pdo->prepare("
            INSERT INTO indicadores_mensuales (dimension_id, anio, mes, subcategoria, valor, actualizado_por, actualizado_en)
            VALUES (:dim, :anio, :mes, :sub, :val, :admin, NOW())
            ON DUPLICATE KEY UPDATE
                valor = VALUES(valor),
                actualizado_por = VALUES(actualizado_por),
                actualizado_en = NOW()
        ");

        foreach ($registros as $anioKey => $mesesData) {
            $anioNum = (int)$anioKey;
            if ($anioNum < 2000 || $anioNum > 2100 || !is_array($mesesData)) continue;
            foreach ($mesesData as $mesKey => $valsData) {
                $mesNum = (int)$mesKey;
                if ($mesNum < 0 || $mesNum > 12 || !is_array($valsData)) continue;
                foreach ($subcatsValidas as $sub) {
                    if (!array_key_exists($sub, $valsData)) continue;
                    $valNum = (int)$valsData[$sub];
                    if ($valNum < 0) continue;
                    $stmtIns->execute([
                        ':dim'   => $dimensionId,
                        ':anio'  => $anioNum,
                        ':mes'   => $mesNum,
                        ':sub'   => $sub,
                        ':val'   => $valNum,
                        ':admin' => $adminId,
                    ]);
                }
            }
        }

        $pdo->commit();
        registrarLogSeguridad($pdo, $adminId, 'INDICADOR_RESTAURADO', "Se restauró la versión previa de {$dimension}.");

        responderInstJson(200, [
            'status'      => 'success',
            'mensaje'     => 'Versión previa restaurada correctamente.',
            'dimensiones' => consultarTodosLosDatosInstitucionales($pdo),
            'csrf_token'  => obtenerCsrfToken(),
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Error restaurando indicador institucional: ' . $e->getMessage());
        responderInstJson(500, ['status' => 'error', 'mensaje' => 'Error interno al restaurar la versión previa.']);
    }
}

responderInstJson(400, ['status' => 'error', 'mensaje' => 'Acción no reconocida.']);
