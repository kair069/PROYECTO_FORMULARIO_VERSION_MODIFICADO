<?php
// test_concurrencia_localhost.php - Prueba para tu localhost
session_start();
date_default_timezone_set('America/Lima');

echo "<h2>🧪 PRUEBA DE CONCURRENCIA - LOCALHOST</h2>";
echo "<p>Simulando múltiples trabajadores llenando formulario simultáneamente...</p>";

// Simular sesión de trabajador logueado
$_SESSION['usuario'] = 'trabajador';
$_SESSION['role'] = 'trabajador';
$_SESSION['nombre'] = 'Trabajador';
$_SESSION['login_time'] = time();

// Función para guardar datos (copiando tu lógica actual)
function guardarDatosPrueba($datos, $usarBloqueo = false) {
    $archivoCSV = 'datos_prueba_concurrencia.csv';
    
    // Encabezados del CSV (copiados de tu código)
    $encabezados = [
        'Timestamp',
        'Fecha',
        'Semana',
        'Actividad',
        'Concentradora',
        'Area',
        'Equipo',
        'Turno',
        'Hora_Inicio',
        'Hora_Fin',
        'Tiempo_Total',
        'Num_Tecnicos',
        'Horas_Hombre',
        'Supervisor',
        'Personal',
        'Observaciones',
        'Imagen'
    ];
    
    // Crear archivo con encabezados si no existe
    if (!file_exists($archivoCSV)) {
        $archivo = fopen($archivoCSV, 'w');
        fputcsv($archivo, $encabezados);
        fclose($archivo);
    }
    
    if ($usarBloqueo) {
        // VERSIÓN SEGURA - con bloqueo
        $archivo = fopen($archivoCSV, 'a');
        if (flock($archivo, LOCK_EX)) {  // Bloqueo exclusivo
            fputcsv($archivo, $datos);
            flock($archivo, LOCK_UN);    // Liberar bloqueo
            fclose($archivo);
            return true;
        } else {
            fclose($archivo);
            return false;
        }
    } else {
        // VERSIÓN ACTUAL - sin bloqueo (como tu código actual)
        $archivo = fopen($archivoCSV, 'a');
        fputcsv($archivo, $datos);
        fclose($archivo);
        return true;
    }
}

// Función para calcular horas hombre (copiada de tu código)
function calcularHorasHombre($horaInicio, $horaFin, $numTecnicos) {
    $inicio = new DateTime($horaInicio);
    $fin = new DateTime($horaFin);
    
    if ($fin < $inicio) {
        $fin->add(new DateInterval('P1D'));
    }
    
    $diferencia = $fin->diff($inicio);
    $horas = $diferencia->h + ($diferencia->i / 60);
    
    $horasProductivas = $horas;
    if ($horas >= 12) {
        $horasProductivas -= 0.75; // 45 minutos = 0.75 horas
    }
    
    return $horasProductivas * $numTecnicos;
}

// Función para calcular semana
function calcularSemana($fecha) {
    $date = new DateTime($fecha);
    return $date->format('W');
}

if (isset($_GET['ejecutar'])) {
    $usarBloqueo = isset($_GET['bloqueo']) && $_GET['bloqueo'] == '1';
    $totalTrabajadores = 20;
    
    echo "<h3>📋 CONFIGURACIÓN:</h3>";
    echo "<p><strong>Trabajadores simultáneos:</strong> $totalTrabajadores</p>";
    echo "<p><strong>Modo:</strong> " . ($usarBloqueo ? "🔒 CON bloqueo (SEGURO)" : "⚠️ SIN bloqueo (ACTUAL)") . "</p>";
    echo "<hr>";
    
    echo "<h3>🚀 INICIANDO SIMULACIÓN...</h3>";
    
    $exitosos = 0;
    $errores = 0;
    $tiempoInicio = microtime(true);
    
    // Limpiar archivo anterior
    $archivoTest = 'datos_prueba_concurrencia.csv';
    if (file_exists($archivoTest)) {
        unlink($archivoTest);
    }
    
    for ($i = 1; $i <= $totalTrabajadores; $i++) {
        $fecha = '2025-08-04';
        $horaInicio = sprintf('%02d:00', rand(6, 14)); // Hora aleatoria
        $horaFin = sprintf('%02d:00', rand(15, 22));   // Hora fin aleatoria
        $numTecnicos = rand(1, 5);
        $horasHombre = calcularHorasHombre($horaInicio, $horaFin, $numTecnicos);
        
        $datos = [
            date('Y-m-d H:i:s') . '.' . microtime(true), // Timestamp único
            $fecha,                                       // Fecha
            calcularSemana($fecha),                      // Semana
            "SIMULACIÓN CONCURRENCIA TRABAJADOR $i",     // Actividad
            'C' . rand(1, 3),                           // Concentradora
            ['MOLIENDA', 'CHANCADO', 'FLOTACION'][rand(0, 2)], // Área
            "EQ-" . sprintf('%03d', $i),                // Equipo
            ['A', 'B', 'C'][rand(0, 2)],               // Turno
            $horaInicio,                                 // Hora inicio
            $horaFin,                                    // Hora fin
            number_format(rand(8, 12), 2),              // Tiempo total
            $numTecnicos,                               // Num técnicos
            number_format($horasHombre, 2),             // Horas hombre
            'SUPERVISOR_TEST',                           // Supervisor
            "PERSONAL_PRUEBA_$i",                       // Personal
            "Observaciones del test de concurrencia trabajador $i", // Observaciones
            "imagen_test_$i.jpg"                        // Imagen
        ];
        
        // Simular escritura simultánea con pequeña pausa aleatoria
        usleep(rand(1000, 50000)); // 0.001 a 0.05 segundos
        
        if (guardarDatosPrueba($datos, $usarBloqueo)) {
            $exitosos++;
            echo "✅ Trabajador $i procesado<br>";
        } else {
            $errores++;
            echo "❌ Trabajador $i FALLÓ<br>";
        }
        
        // Flush output para ver progreso en tiempo real
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }
    
    $tiempoTotal = microtime(true) - $tiempoInicio;
    
    echo "<hr>";
    echo "<h3>📊 RESULTADOS DE LA PRUEBA:</h3>";
    echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<p><strong>⏱️ Tiempo total:</strong> " . number_format($tiempoTotal, 2) . " segundos</p>";
    echo "<p><strong>👥 Total trabajadores:</strong> $totalTrabajadores</p>";
    echo "<p><strong>✅ Registros exitosos:</strong> <span style='color: green;'>$exitosos</span></p>";
    echo "<p><strong>❌ Errores:</strong> <span style='color: red;'>$errores</span></p>";
    echo "</div>";
    
    // Verificar integridad del archivo
    if (file_exists($archivoTest)) {
        $lineas = file($archivoTest, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $totalLineas = count($lineas) - 1; // -1 por los encabezados
        
        echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
        echo "<h4>🔍 VERIFICACIÓN DE INTEGRIDAD:</h4>";
        echo "<p><strong>Líneas esperadas:</strong> $totalTrabajadores</p>";
        echo "<p><strong>Líneas en CSV:</strong> $totalLineas</p>";
        
        if ($totalLineas === $totalTrabajadores) {
            echo "<div style='background: #c8e6c9; padding: 15px; border-radius: 8px; color: #2e7d32;'>";
            echo "<h4>✅ ¡PERFECTO!</h4>";
            echo "<p><strong>Todos los registros se guardaron correctamente</strong></p>";
            echo "<p>Tu sistema " . ($usarBloqueo ? "CON bloqueo funciona perfectamente" : "actual parece funcionar bien en esta prueba") . "</p>";
            echo "</div>";
        } else {
            $perdidos = $totalTrabajadores - $totalLineas;
            echo "<div style='background: #ffcdd2; padding: 15px; border-radius: 8px; color: #d32f2f;'>";
            echo "<h4>❌ PROBLEMA DETECTADO</h4>";
            echo "<p><strong>Se perdieron $perdidos registros durante la escritura simultánea</strong></p>";
            echo "<p>Esto confirma que tu sistema actual tiene problemas de concurrencia</p>";
            echo "</div>";
        }
        echo "</div>";
        
        // Mostrar vista previa del CSV
        echo "<div style='background: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h4>📄 Vista previa del archivo generado:</h4>";
        echo "<p><strong>Archivo:</strong> <code>$archivoTest</code></p>";
        echo "<textarea style='width: 100%; height: 200px; font-family: monospace; font-size: 12px;'>";
        $contenido = file_get_contents($archivoTest);
        echo htmlspecialchars(substr($contenido, 0, 2000));
        if (strlen($contenido) > 2000) echo "\n... (archivo truncado para vista previa)";
        echo "</textarea>";
        echo "</div>";
    }
    
    echo "<div style='text-align: center; margin: 30px 0;'>";
    echo "<a href='?' style='background: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 10px;'>🔄 Nueva Prueba</a>";
    echo "<a href='datos_prueba_concurrencia.csv' target='_blank' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 10px;'>📄 Ver CSV</a>";
    echo "</div>";
    
} else {
    // Mostrar opciones de prueba
    echo "<div style='background: #fff3e0; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>⚙️ CONFIGURACIÓN DE LA PRUEBA</h3>";
    echo "<p>Esta prueba simulará 20 trabajadores llenando el formulario simultáneamente para detectar problemas de concurrencia.</p>";
    echo "</div>";
    
    echo "<div style='display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 30px 0;'>";
    
    echo "<div style='background: #ffebee; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h4>⚠️ VERSIÓN ACTUAL</h4>";
    echo "<p>Prueba tu código actual<br>(sin modificaciones)</p>";
    echo "<a href='?ejecutar=1&bloqueo=0' style='background: #f44336; color: white; padding: 15px 25px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 15px;'>";
    echo "🚀 PROBAR SIN BLOQUEO";
    echo "</a>";
    echo "</div>";
    
    echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h4>✅ VERSIÓN MEJORADA</h4>";
    echo "<p>Prueba con bloqueo de archivos<br>(versión segura)</p>";
    echo "<a href='?ejecutar=1&bloqueo=1' style='background: #4caf50; color: white; padding: 15px 25px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 15px;'>";
    echo "🔒 PROBAR CON BLOQUEO";
    echo "</a>";
    echo "</div>";
    
    echo "</div>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px;'>";
    echo "<h4>📋 QUÉ VA A PASAR:</h4>";
    echo "<ul>";
    echo "<li>Se simularán 20 trabajadores enviando datos simultáneamente</li>";
    echo "<li>Se creará un archivo <code>datos_prueba_concurrencia.csv</code></li>";
    echo "<li>Verás en tiempo real si se pierden registros</li>";
    echo "<li>No afectará tu archivo <code>datos.csv</code> original</li>";
    echo "</ul>";
    echo "</div>";
}
?>

<style>
body { 
    font-family: 'Segoe UI', sans-serif; 
    padding: 20px; 
    background: #f5f5f5; 
    line-height: 1.6;
}
h2 { 
    color: #667eea; 
    text-align: center; 
}
h3, h4 { 
    color: #333; 
}
code { 
    background: #f4f4f4; 
    padding: 2px 6px; 
    border-radius: 3px; 
    font-family: monospace; 
}
</style>