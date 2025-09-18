<?php
// Incluir sistema de autenticación
require_once 'auth.php';

// Solo administradores pueden exportar reportes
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

// ========== FUNCIÓN EXCEL ACTUALIZADA CON NUEVOS CAMPOS ==========
function crearExcelConImagenes($datos, $nombreArchivo) {
    
    // Limpiar cualquier output previo
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Headers para Excel
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="' . $nombreArchivo . '.xls"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');
    header('Expires: 0');

    echo '<?xml version="1.0" encoding="UTF-8"?>
    <Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
     xmlns:o="urn:schemas-microsoft-com:office:office"
     xmlns:x="urn:schemas-microsoft-com:office:excel"
     xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    
    <Styles>
        <Style ss:ID="HeaderStyle">
            <Font ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#667eea" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            </Borders>
            <Alignment ss:Horizontal="Center"/>
        </Style>
        <Style ss:ID="DataStyle">
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            </Borders>
        </Style>
        <Style ss:ID="TitleStyle">
            <Font ss:Bold="1" ss:Size="16" ss:Color="#333333"/>
            <Alignment ss:Horizontal="Center"/>
        </Style>
    </Styles>
    
    <Worksheet ss:Name="Reporte de Trabajo">
        <Table>';
    
    // Título del reporte
    echo '<Row>
        <Cell ss:MergeAcross="13" ss:StyleID="TitleStyle">
            <Data ss:Type="String">📊 REPORTE DE TRABAJO DE CAMPO - ' . date('d/m/Y H:i:s') . '</Data>
        </Cell>
    </Row>';
    
    // Fila vacía
    echo '<Row><Cell></Cell></Row>';
    
    // ========== ENCABEZADOS SIN PERSONAL Y OBSERVACIONES ==========
    echo '<Row>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Fecha</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Actividad</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Tipo Trabajo</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Concentradora</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Área</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Equipo</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Turno</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Cuerpos</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Tonelaje</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Hora</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Técnicos</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Supervisor</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Actividad Específica</Data></Cell>
        <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Enlace Imagen</Data></Cell>
    </Row>';
    
    // ========== DATOS SIN PERSONAL Y OBSERVACIONES ==========
    foreach ($datos as $registro) {
        echo '<Row>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Fecha']) . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars(substr($registro['Actividad'], 0, 50)) . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Tipo_Trabajo'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Concentradora'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Area'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Equipo'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Turno'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Cuerpos'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Tonelaje'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Hora_Actual'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="Number">' . htmlspecialchars($registro['Num_Tecnicos']) . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Supervisor'] ?: '-') . '</Data></Cell>';
        echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">' . htmlspecialchars($registro['Actividad_Especifica'] ?: '-') . '</Data></Cell>';
        
        // Para imágenes, creamos enlace clickeable
        if (isset($registro['Imagen']) && $registro['Imagen']) {
            $rutaImagen = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/imagenes/' . $registro['Imagen'];
            echo '<Cell ss:StyleID="DataStyle" ss:HRef="' . $rutaImagen . '"><Data ss:Type="String">Ver Imagen 📷</Data></Cell>';
        } else {
            echo '<Cell ss:StyleID="DataStyle"><Data ss:Type="String">Sin imagen</Data></Cell>';
        }
        echo '</Row>';
    }
    
    echo '</Table>
    </Worksheet>
    </Workbook>';
}

// Procesar exportación
if (isset($_GET['export_real_excel'])) {
    $fechaInicio = $_GET['fecha_inicio'] ?? '';
    $fechaFin = $_GET['fecha_fin'] ?? '';
    
    // Leer y filtrar datos
    $todosLosDatos = leerDatos();
    $datosFiltrados = filtrarPorFecha($todosLosDatos, $fechaInicio, $fechaFin);
    
    $nombreArchivo = 'reporte_trabajo_' . date('Y-m-d_H-i-s');
    crearExcelConImagenes($datosFiltrados, $nombreArchivo);
    exit;
} else {
    // Si acceden directamente sin parámetros
    echo "Acceso directo no permitido. Use el botón de exportación desde los reportes.";
}
?>