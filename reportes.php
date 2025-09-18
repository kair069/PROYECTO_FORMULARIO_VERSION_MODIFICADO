<?php
// Incluir sistema de autenticación
require_once 'auth.php';

// Solo administradores pueden ver reportes
verificarAdmin();

// Configuración de zona horaria
date_default_timezone_set('America/Lima');

// Función para leer datos del CSV
function leerDatos() {
    $archivo = 'datos.csv';
    $datos = [];
    
    if (file_exists($archivo)) {
        $handle = fopen($archivo, 'r');
        $encabezados = fgetcsv($handle); // Leer encabezados
        
        while (($linea = fgetcsv($handle)) !== FALSE) {
            if (count($linea) == count($encabezados)) {
                $datos[] = array_combine($encabezados, $linea);
            }
        }
        fclose($handle);
    }
    
    return array_reverse($datos); // Mostrar más recientes primero
}

// Función para filtrar datos por fecha
function filtrarPorFecha($datos, $fechaInicio, $fechaFin) {
    if (!$fechaInicio && !$fechaFin) return $datos;
    
    return array_filter($datos, function($registro) use ($fechaInicio, $fechaFin) {
        $fecha = $registro['Fecha'];
        
        if ($fechaInicio && $fecha < $fechaInicio) return false;
        if ($fechaFin && $fecha > $fechaFin) return false;
        
        return true;
    });
}

// ========== FUNCIÓN DE ESTADÍSTICAS ACTUALIZADA - SIN HORAS HOMBRE ==========
function calcularEstadisticas($datos) {
    $totalRegistros = count($datos);
    $totalTecnicos = 0;
    
    foreach ($datos as $registro) {
        $totalTecnicos += isset($registro['Num_Tecnicos']) ? (int)$registro['Num_Tecnicos'] : 0;
    }
    
    // Actividades más frecuentes
    $actividades = array_count_values(array_column($datos, 'Actividad'));
    arsort($actividades);
    
    // Tipos de trabajo más frecuentes (NUEVO)
    $tiposTrabajo = [];
    foreach ($datos as $registro) {
        $tipo = isset($registro['Tipo_Trabajo']) ? $registro['Tipo_Trabajo'] : 'Sin especificar';
        if (!$tipo) $tipo = 'Sin especificar';
        $tiposTrabajo[$tipo] = ($tiposTrabajo[$tipo] ?? 0) + 1;
    }
    arsort($tiposTrabajo);
    
    // Técnicos por área
    $tecnicosPorArea = [];
    foreach ($datos as $registro) {
        $area = isset($registro['Area']) ? $registro['Area'] : 'Sin área';
        if (!$area) $area = 'Sin área';
        $tecnicos = isset($registro['Num_Tecnicos']) ? (int)$registro['Num_Tecnicos'] : 0;
        $tecnicosPorArea[$area] = ($tecnicosPorArea[$area] ?? 0) + $tecnicos;
    }
    arsort($tecnicosPorArea);
    
    return [
        'totalRegistros' => $totalRegistros,
        'totalTecnicos' => $totalTecnicos,
        'promedioTecnicos' => $totalRegistros > 0 ? $totalTecnicos / $totalRegistros : 0,
        'actividades' => array_slice($actividades, 0, 5, true),
        'tiposTrabajo' => $tiposTrabajo,
        'tecnicosPorArea' => $tecnicosPorArea
    ];
}

// Procesar filtros
$fechaInicio = $_GET['fecha_inicio'] ?? '';
$fechaFin = $_GET['fecha_fin'] ?? '';
$exportar = $_GET['exportar'] ?? '';

// Leer y filtrar datos
$todosLosDatos = leerDatos();
$datosFiltrados = filtrarPorFecha($todosLosDatos, $fechaInicio, $fechaFin);
$estadisticas = calcularEstadisticas($datosFiltrados);

// Exportar CSV simple si se solicita
if ($exportar === 'csv') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="reporte_trabajo_' . date('Y-m-d') . '.csv"');
    header('Cache-Control: max-age=0');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($datosFiltrados)) {
        // Escribir encabezados
        fputcsv($output, array_keys($datosFiltrados[0]));
        
        // Escribir datos
        foreach ($datosFiltrados as $registro) {
            fputcsv($output, $registro);
        }
    }
    
    fclose($output);
    exit;
}

// ========== EXPORTACIÓN EXCEL ACTUALIZADA ==========
if ($exportar === 'excel') {
    // Crear nombre de archivo único
    $nombreArchivo = 'reporte_trabajo_' . date('Y-m-d_H-i-s') . '.html';
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
    header('Cache-Control: max-age=0');
    
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #333; padding: 8px; text-align: left; }
            th { background-color: #667eea; color: white; font-weight: bold; }
            img { width: 100px; height: 100px; object-fit: cover; }
            .header { text-align: center; margin-bottom: 20px; }
            .stats { margin-bottom: 20px; background: #f0f0f0; padding: 10px; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>📊 REPORTE DE TRABAJO DE CAMPO</h1>
            <p>Generado el: ' . date('d/m/Y H:i:s') . '</p>
            <p>Período: ' . ($fechaInicio ?: 'Inicio') . ' - ' . ($fechaFin ?: 'Fin') . '</p>
        </div>
        
        <div class="stats">
            <h3>📈 RESUMEN EJECUTIVO:</h3>
            <p><strong>Total Registros:</strong> ' . $estadisticas['totalRegistros'] . '</p>
            <p><strong>Total Técnicos:</strong> ' . $estadisticas['totalTecnicos'] . '</p>
            <p><strong>Promedio Técnicos por Registro:</strong> ' . number_format($estadisticas['promedioTecnicos'], 2) . '</p>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Semana</th>
                    <th>Actividad</th>
                    <th>Tipo Trabajo</th>
                    <th>Concentradora</th>
                    <th>Área</th>
                    <th>Equipo</th>
                    <th>Turno</th>
                    <th>Cuerpos</th>
                    <th>Tonelaje</th>
                    <th>Hora</th>
                    <th>N° Técnicos</th>
                    <th>Supervisor</th>
                    <th>Actividad Específica</th>
                    <th>Imagen</th>
                </tr>
            </thead>
            <tbody>';
    
    foreach ($datosFiltrados as $registro) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($registro['Fecha']) . '</td>';
        echo '<td>' . htmlspecialchars($registro['Semana']) . '</td>';
        echo '<td>' . htmlspecialchars($registro['Actividad']) . '</td>';
        echo '<td>' . htmlspecialchars($registro['Tipo_Trabajo'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Concentradora'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Area'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Equipo'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Turno'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Cuerpos'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Tonelaje'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Hora_Actual'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Num_Tecnicos']) . '</td>';
        echo '<td>' . htmlspecialchars($registro['Supervisor'] ?: '-') . '</td>';
        echo '<td>' . htmlspecialchars($registro['Actividad_Especifica'] ?: '-') . '</td>';
        
        // Imagen
        if (isset($registro['Imagen']) && $registro['Imagen'] && file_exists('imagenes/' . $registro['Imagen'])) {
            $rutaCompleta = realpath('imagenes/' . $registro['Imagen']);
            echo '<td><img src="' . $rutaCompleta . '" alt="Imagen del trabajo"></td>';
        } else {
            echo '<td>Sin imagen</td>';
        }
        echo '</tr>';
    }
    
    echo '</tbody>
        </table>
        
        <div style="margin-top: 30px; font-size: 12px; color: #666;">
            <p><strong>Notas:</strong></p>
            <ul>
                <li>Reporte actualizado con nuevos campos de trabajo</li>
                <li>Incluye información de andamios, cuerpos y tonelaje</li>
                <li>Reporte generado automáticamente por el Sistema de Trabajo</li>
            </ul>
        </div>
    </body>
    </html>';
    
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Sistema de Trabajo</title>
    <link rel="stylesheet" href="css/reportesa.css">
</head>
<body>
    <div class="container">
        <?php mostrarHeaderNavegacion(); ?>
        
        <div class="nav-links">
            <a href="index.php">📝 Nuevo Registro</a>
            <a href="reportes.php">📊 Ver Reportes</a>
        </div>

        <div class="header">
            <h1>📊 Dashboard de Reportes</h1>
            <p>Análisis de actividades y personal técnico</p>
        </div>

        <div class="content">
            <!-- Filtros -->
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label for="fecha_inicio">Fecha Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?= htmlspecialchars($fechaInicio) ?>">
                </div>
                
                <div class="filter-group">
                    <label for="fecha_fin">Fecha Fin:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" value="<?= htmlspecialchars($fechaFin) ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
                <a href="excel_export.php?export_real_excel=1<?= $fechaInicio ? '&fecha_inicio=' . $fechaInicio : '' ?><?= $fechaFin ? '&fecha_fin=' . $fechaFin : '' ?>" class="btn btn-success">📊 Excel Real (.xls)</a>
                <a href="?exportar=excel<?= $fechaInicio ? '&fecha_inicio=' . $fechaInicio : '' ?><?= $fechaFin ? '&fecha_fin=' . $fechaFin : '' ?>" class="btn btn-success" style="background: #17a2b8;">🌐 Excel Web</a>
                <a href="?exportar=csv<?= $fechaInicio ? '&fecha_inicio=' . $fechaInicio : '' ?><?= $fechaFin ? '&fecha_fin=' . $fechaFin : '' ?>" class="btn btn-success" style="background: #28a745;">📄 CSV Simple</a>
            </form>

            <!-- ========== ESTADÍSTICAS ACTUALIZADAS ========== -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= $estadisticas['totalRegistros'] ?></h3>
                    <p>Total Registros</p>
                </div>
                <div class="stat-card">
                    <h3><?= $estadisticas['totalTecnicos'] ?></h3>
                    <p>Total Técnicos</p>
                </div>
                <div class="stat-card">
                    <h3><?= number_format($estadisticas['promedioTecnicos'], 1) ?></h3>
                    <p>Promedio Técnicos por Registro</p>
                </div>
                <div class="stat-card">
                    <h3><?= count($estadisticas['tiposTrabajo']) ?></h3>
                    <p>Tipos de Trabajo</p>
                </div>
            </div>

            <!-- ========== GRÁFICOS ACTUALIZADOS ========== -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>🔧 Top 5 Actividades</h3>
                    <?php if (!empty($estadisticas['actividades'])): ?>
                        <?php foreach ($estadisticas['actividades'] as $actividad => $cantidad): ?>
                            <div class="chart-item">
                                <span><?= htmlspecialchars(substr($actividad, 0, 30)) ?>...</span>
                                <strong><?= $cantidad ?></strong>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No hay datos disponibles</p>
                    <?php endif; ?>
                </div>

                <div class="chart-card">
                    <h3>🏗️ Tipos de Trabajo</h3>
                    <?php if (!empty($estadisticas['tiposTrabajo'])): ?>
                        <?php foreach ($estadisticas['tiposTrabajo'] as $tipo => $cantidad): ?>
                            <div class="chart-item">
                                <span><?= htmlspecialchars($tipo) ?></span>
                                <strong><?= $cantidad ?></strong>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No hay datos disponibles</p>
                    <?php endif; ?>
                </div>

                <div class="chart-card">
                    <h3>👥 Técnicos por Área</h3>
                    <?php if (!empty($estadisticas['tecnicosPorArea'])): ?>
                        <?php foreach ($estadisticas['tecnicosPorArea'] as $area => $tecnicos): ?>
                            <div class="chart-item">
                                <span><?= htmlspecialchars($area) ?></span>
                                <strong><?= $tecnicos ?> técnicos</strong>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No hay datos disponibles</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ========== TABLA ACTUALIZADA ========== -->
            <div class="data-table">
                <div class="table-header">
                    <h3>📋 Registros Detallados</h3>
                    <span><?= count($datosFiltrados) ?> registros encontrados</span>
                </div>
                
                <?php if (!empty($datosFiltrados)): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Actividad</th>
                                    <th>Tipo Trabajo</th>
                                    <th>Área</th>
                                    <th>Hora</th>
                                    <th>Técnicos</th>
                                    <th>Supervisor</th>
                                    <th>Imagen</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($datosFiltrados as $index => $registro): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($registro['Fecha']) ?></td>
                                        <td><?= htmlspecialchars(substr($registro['Actividad'], 0, 40)) ?>...</td>
                                        <td><?= htmlspecialchars($registro['Tipo_Trabajo'] ?: '-') ?></td>
                                        <td><?= htmlspecialchars($registro['Area'] ?: '-') ?></td>
                                        <td><?= htmlspecialchars($registro['Hora_Actual'] ?: '-') ?></td>
                                        <td><?= htmlspecialchars($registro['Num_Tecnicos']) ?></td>
                                        <td><?= htmlspecialchars($registro['Supervisor'] ?: '-') ?></td>
                                        <td>
                                            <?php if (isset($registro['Imagen']) && $registro['Imagen'] && file_exists('imagenes/' . $registro['Imagen'])): ?>
                                                <img src="imagenes/<?= htmlspecialchars($registro['Imagen']) ?>" 
                                                     style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; cursor: pointer;"
                                                     onclick="mostrarImagenGrande('imagenes/<?= htmlspecialchars($registro['Imagen']) ?>')"
                                                     alt="Imagen del trabajo">
                                            <?php else: ?>
                                                <span style="color: #999;">Sin imagen</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button onclick="verDetalle(<?= $index ?>)" class="btn" style="padding: 5px 10px; font-size: 0.8rem; background: #667eea; color: white;">
                                                👁️ Ver
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <p>📭 No hay registros para mostrar</p>
                        <p>Cambia los filtros o <a href="index.php">agrega un nuevo registro</a></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal para imagen grande -->
    <div id="imageModal" class="modal">
        <span class="close-modal" onclick="cerrarModal()">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <!-- Modal para detalles -->
    <div id="detailModal" class="detail-modal">
        <div class="detail-modal-content">
            <div class="detail-modal-header">
                <h2>📋 Detalle del Registro</h2>
                <span class="close-modal" onclick="cerrarDetalle()" style="position: absolute; right: 20px; top: 20px;">&times;</span>
            </div>
            <div id="detailContent"></div>
        </div>
    </div>

    <!-- Pasar datos PHP a JavaScript -->
    <script>
        window.registrosData = <?= json_encode($datosFiltrados) ?>;
    </script>
    
    <!-- JavaScript externo -->
    <script src="js/reportes.js"></script>
</body>
</html>