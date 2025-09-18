<?php

ini_set('upload_max_filesize', '12M');
ini_set('post_max_size', '16M');
ini_set('memory_limit', '64M');
// Incluir sistema de autenticación
require_once 'auth.php';

// Verificar que el usuario esté logueado
verificarLogin();

// Configuración de zona horaria
date_default_timezone_set('America/Lima');

// Función para registrar logs de errores
function registrarLog($mensaje, $nivel = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $usuario = $_SESSION['usuario'] ?? 'ANONIMO';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $logEntry = "[$timestamp] [$nivel] [$usuario@$ip] $mensaje" . PHP_EOL;
    
    // Crear carpeta de logs si no existe
    if (!file_exists('logs')) {
        mkdir('logs', 0777, true);
    }
    
    // Escribir al log con bloqueo
    $logFile = 'logs/sistema_' . date('Y-m-d') . '.log';
    $fp = fopen($logFile, 'a');
    if ($fp && flock($fp, LOCK_EX)) {
        fwrite($fp, $logEntry);
        flock($fp, LOCK_UN);
    }
    if ($fp) fclose($fp);
}

// Función para subir imagen con validaciones mejoradas
function subirImagen($archivo) {
    registrarLog("Iniciando subida de imagen");
    
    // Crear carpeta de imágenes si no existe
    $carpetaImagenes = 'imagenes/';
    if (!file_exists($carpetaImagenes)) {
        if (!mkdir($carpetaImagenes, 0755, true)) {
            registrarLog("Error: No se pudo crear carpeta de imágenes", 'ERROR');
            return false;
        }
    }
    
    // Verificar si se subió archivo correctamente
    if (!isset($archivo) || !is_array($archivo)) {
        registrarLog("Error: Archivo no válido", 'ERROR');
        return false;
    }
    
    // Verificar errores de subida
    switch ($archivo['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            registrarLog("Error: No se seleccionó archivo", 'ERROR');
            return false;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            registrarLog("Error: Archivo muy grande", 'ERROR');
            return false;
        default:
            registrarLog("Error desconocido al subir archivo: " . $archivo['error'], 'ERROR');
            return false;
    }
    
    // Validar tipo de archivo con múltiples métodos
    $tiposPermitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    // Verificar MIME type
    if (!in_array($archivo['type'], $tiposPermitidos)) {
        registrarLog("Error: Tipo de archivo no permitido: " . $archivo['type'], 'ERROR');
        return false;
    }
    
    // Verificar extensión
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $extensionesPermitidas)) {
        registrarLog("Error: Extensión no permitida: " . $extension, 'ERROR');
        return false;
    }
    
    // Validar tamaño (12MB máximo)
    if ($archivo['size'] > 12 * 1024 * 1024) {
        registrarLog("Error: Archivo muy grande: " . $archivo['size'] . " bytes", 'ERROR');
        return false;
    }
    
    // Validar que realmente es una imagen
    $imageInfo = getimagesize($archivo['tmp_name']);
    if ($imageInfo === false) {
        registrarLog("Error: El archivo no es una imagen válida", 'ERROR');
        return false;
    }
    
    // Generar nombre único y seguro
    $nombreSeguro = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($archivo['name'], PATHINFO_FILENAME));
    $nombreArchivo = date('Y-m-d_H-i-s') . '_' . substr($nombreSeguro, 0, 20) . '_' . uniqid() . '.' . $extension;
    $rutaDestino = $carpetaImagenes . $nombreArchivo;
    
    // Verificar que el archivo de destino no existe (paranoia)
    if (file_exists($rutaDestino)) {
        $nombreArchivo = date('Y-m-d_H-i-s') . '_' . uniqid() . '_retry.' . $extension;
        $rutaDestino = $carpetaImagenes . $nombreArchivo;
    }
    
    // Mover archivo con validación adicional
    if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
        // Verificar que se movió correctamente
        if (file_exists($rutaDestino) && filesize($rutaDestino) > 0) {
            registrarLog("Imagen subida exitosamente: " . $nombreArchivo);
            return $nombreArchivo;
        } else {
            registrarLog("Error: Archivo movido pero no existe o está vacío", 'ERROR');
            return false;
        }
    } else {
        registrarLog("Error: No se pudo mover el archivo a destino", 'ERROR');
        return false;
    }
}

// Función para calcular semana del año
function calcularSemana($fecha) {
    try {
        $date = new DateTime($fecha);
        return $date->format('W');
    } catch (Exception $e) {
        registrarLog("Error calculando semana: " . $e->getMessage(), 'ERROR');
        return date('W');
    }
}

// NUEVA FUNCIÓN: Guardar datos con bloqueo de archivo (CRÍTICA)
function guardarDatosCSV($archivoCSV, $encabezados, $linea) {
    $maxIntentos = 5;
    $intento = 0;
    
    while ($intento < $maxIntentos) {
        $intento++;
        
        // Verificar si el archivo existe y tiene encabezados correctos
        $necesitaEncabezados = false;
        
        if (!file_exists($archivoCSV)) {
            $necesitaEncabezados = true;
        } else {
            // Verificar encabezados con bloqueo de lectura
            $archivo = fopen($archivoCSV, 'r');
            if ($archivo && flock($archivo, LOCK_SH)) {  // Bloqueo compartido para lectura
                $primeraLinea = fgetcsv($archivo);
                flock($archivo, LOCK_UN);
                fclose($archivo);
                
                if ($primeraLinea !== $encabezados) {
                    $necesitaEncabezados = true;
                    registrarLog("Encabezados incorrectos detectados, regenerando archivo");
                    
                    // Leer todos los datos existentes
                    $datosExistentes = [];
                    $archivo = fopen($archivoCSV, 'r');
                    if ($archivo && flock($archivo, LOCK_SH)) {
                        while (($lineaExistente = fgetcsv($archivo)) !== FALSE) {
                            $datosExistentes[] = $lineaExistente;
                        }
                        flock($archivo, LOCK_UN);
                        fclose($archivo);
                    }
                    
                    // Reescribir el archivo con encabezados correctos
                    $archivo = fopen($archivoCSV, 'w');
                    if ($archivo && flock($archivo, LOCK_EX)) {  // Bloqueo exclusivo
                        fputcsv($archivo, $encabezados);
                        
                        // Escribir datos existentes (saltando primera línea si no eran encabezados válidos)
                        foreach ($datosExistentes as $index => $lineaExistente) {
                            if ($index === 0 && $primeraLinea !== $encabezados) {
                                fputcsv($archivo, $lineaExistente);
                            } elseif ($index > 0) {
                                fputcsv($archivo, $lineaExistente);
                            }
                        }
                        flock($archivo, LOCK_UN);
                        fclose($archivo);
                    } else {
                        if ($archivo) fclose($archivo);
                        registrarLog("Error: No se pudo obtener bloqueo exclusivo para reescribir archivo (intento $intento)", 'WARNING');
                        usleep(100000); // Esperar 0.1 segundos
                        continue;
                    }
                }
            } else {
                if ($archivo) fclose($archivo);
                registrarLog("Error: No se pudo obtener bloqueo de lectura (intento $intento)", 'WARNING');
                usleep(100000);
                continue;
            }
        }
        
        // Crear archivo con encabezados si es necesario
        if ($necesitaEncabezados && !file_exists($archivoCSV)) {
            $archivo = fopen($archivoCSV, 'w');
            if ($archivo && flock($archivo, LOCK_EX)) {
                fputcsv($archivo, $encabezados);
                flock($archivo, LOCK_UN);
                fclose($archivo);
                registrarLog("Archivo CSV creado con encabezados");
            } else {
                if ($archivo) fclose($archivo);
                registrarLog("Error: No se pudo crear archivo CSV (intento $intento)", 'WARNING');
                usleep(100000);
                continue;
            }
        }
        
        // GUARDAR DATOS CON BLOQUEO EXCLUSIVO (PARTE CRÍTICA)
        $archivo = fopen($archivoCSV, 'a');
        if ($archivo) {
            // Intentar obtener bloqueo exclusivo con timeout
            if (flock($archivo, LOCK_EX | LOCK_NB)) {  // Non-blocking
                fputcsv($archivo, $linea);
                flock($archivo, LOCK_UN);
                fclose($archivo);
                
                registrarLog("Datos guardados exitosamente en intento $intento");
                return true;
                
            } else {
                // No se pudo obtener el bloqueo, intentar de nuevo
                fclose($archivo);
                registrarLog("No se pudo obtener bloqueo exclusivo (intento $intento/$maxIntentos)", 'WARNING');
                
                // Esperar un tiempo aleatorio para evitar colisiones
                usleep(rand(50000, 200000)); // 0.05 a 0.2 segundos
                continue;
            }
        } else {
            registrarLog("Error: No se pudo abrir archivo CSV para escritura (intento $intento)", 'ERROR');
            usleep(100000);
            continue;
        }
    }
    
    // Si llegamos aquí, todos los intentos fallaron
    registrarLog("CRÍTICO: No se pudieron guardar los datos después de $maxIntentos intentos", 'CRITICAL');
    return false;
}

// Procesar formulario si se envió
if ($_POST) {
    registrarLog("Iniciando procesamiento de formulario");
    
    // ========== SANITIZAR Y VALIDAR DATOS DEL FORMULARIO - ACTUALIZADOS ==========
    $fecha = filter_var($_POST['fecha'] ?? '', FILTER_SANITIZE_STRING);
    $actividad = filter_var($_POST['actividad'] ?? '', FILTER_SANITIZE_STRING);
    
    // ========== NUEVOS CAMPOS AÑADIDOS ==========
    $tipoTrabajo = filter_var($_POST['tipoTrabajo'] ?? '', FILTER_SANITIZE_STRING);
    $cuerpos = filter_var($_POST['cuerpos'] ?? '', FILTER_SANITIZE_STRING);
    $tonelaje = filter_var($_POST['tonelaje'] ?? '', FILTER_SANITIZE_STRING);
    $actividadEspecifica = filter_var($_POST['actividadEspecifica'] ?? '', FILTER_SANITIZE_STRING);
    $horaActual = filter_var($_POST['horaActual'] ?? '', FILTER_SANITIZE_STRING);
    // ========== FIN NUEVOS CAMPOS ==========
    
    $concentradora = filter_var($_POST['concentradora'] ?? '', FILTER_SANITIZE_STRING);
    $area = filter_var($_POST['area'] ?? '', FILTER_SANITIZE_STRING);
    $equipo = filter_var($_POST['equipo'] ?? '', FILTER_SANITIZE_STRING);
    $turno = filter_var($_POST['turno'] ?? '', FILTER_SANITIZE_STRING);
    $numTecnicos = filter_var($_POST['numTecnicos'] ?? 0, FILTER_VALIDATE_INT);
    $supervisor = filter_var($_POST['supervisor'] ?? '', FILTER_SANITIZE_STRING);
    // ========== CAMPOS ELIMINADOS: personal y observaciones ya no se procesan ==========
    
    // ========== VALIDACIONES ACTUALIZADAS - SIN HORAS INICIO/FIN ==========
    if (empty($fecha) || empty($actividad) || empty($tipoTrabajo) || empty($horaActual) || !$numTecnicos) {
        registrarLog("Error: Campos obligatorios faltantes", 'ERROR');
        $mensaje = "error";
        $error_imagen = "Faltan campos obligatorios en el formulario.";
    } else {
        $semana = calcularSemana($fecha);
        
        // Procesar imagen
        $nombreImagen = '';
        $error_imagen = '';
        
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $nombreImagen = subirImagen($_FILES['imagen']);
            if (empty($nombreImagen)) {
                $error_imagen = "Error al subir la imagen. Verifica el formato y tamaño (máximo 12MB).";
                registrarLog("Error en subida de imagen", 'ERROR');
            }
        } else {
            $error_imagen = "Imagen requerida. Por favor selecciona una imagen.";
            registrarLog("Error: Imagen no proporcionada", 'ERROR');
        }
        
        // Timestamp para registro único
        $timestamp = date('Y-m-d H:i:s.') . sprintf('%06d', microtime(true) * 1000000);
        
        // Solo continuar si no hay errores
        if (empty($error_imagen)) {
            // ========== PREPARAR LÍNEA PARA CSV SIN PERSONAL Y OBSERVACIONES ==========
            $linea = [
                $timestamp,
                $fecha,
                $semana,
                substr($actividad, 0, 500),  // Limitar longitud
                substr($tipoTrabajo, 0, 100),  // NUEVO CAMPO
                $concentradora,
                $area,
                substr($equipo, 0, 100),
                $turno,
                substr($cuerpos, 0, 50),       // NUEVO CAMPO
                substr($tonelaje, 0, 50),      // NUEVO CAMPO
                $horaActual,                   // NUEVO CAMPO (reemplaza hora inicio/fin)
                $numTecnicos,
                substr($supervisor, 0, 100),
                substr($actividadEspecifica, 0, 1000), // NUEVO CAMPO
                $nombreImagen
            ];
            
            // Nombre del archivo CSV
            $archivoCSV = 'datos.csv';
            
            // ========== ENCABEZADOS DEL CSV SIN PERSONAL Y OBSERVACIONES ==========
            $encabezados = [
                'Timestamp',
                'Fecha',
                'Semana',
                'Actividad',
                'Tipo_Trabajo',           // NUEVO
                'Concentradora',
                'Area',
                'Equipo',
                'Turno',
                'Cuerpos',                // NUEVO
                'Tonelaje',               // NUEVO
                'Hora_Actual',            // NUEVO (reemplaza Hora_Inicio y Hora_Fin)
                'Num_Tecnicos',
                'Supervisor',
                'Actividad_Especifica',   // NUEVO
                'Imagen'
            ];
            
            // GUARDAR DATOS CON PROTECCIÓN DE CONCURRENCIA
            if (guardarDatosCSV($archivoCSV, $encabezados, $linea)) {
                $mensaje = "success";
                registrarLog("Registro guardado exitosamente para usuario: " . ($_SESSION['usuario'] ?? 'ANONIMO'));
            } else {
                $mensaje = "error";
                $error_imagen = "Error crítico al guardar datos. Por favor inténtelo nuevamente.";
                registrarLog("CRÍTICO: Fallo al guardar datos después de múltiples intentos", 'CRITICAL');
            }
        } else {
            $mensaje = "error";
            registrarLog("Error en validación: " . $error_imagen, 'ERROR');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Guardado</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            text-align: center;
        }

        .success {
            color: #28a745;
            font-size: 4rem;
            margin-bottom: 20px;
            animation: bounce 0.6s ease-in-out;
        }

        .error {
            color: #dc3545;
            font-size: 4rem;
            margin-bottom: 20px;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .message {
            font-size: 1.5rem;
            margin-bottom: 30px;
            color: #333;
        }

        .details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: left;
        }

        .details h3 {
            color: #667eea;
            margin-bottom: 15px;
        }

        .details p {
            margin-bottom: 8px;
            color: #666;
        }

        .details strong {
            color: #333;
        }

        .btn-container {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #ffa500 0%, #ff6b6b 100%);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .error-details {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($mensaje) && $mensaje == "success"): ?>
            <div class="success">✅</div>
            <div class="message">¡Registro guardado exitosamente!</div>
            
            <div class="details">
                <h3>📋 Resumen del Registro:</h3>
                <p><strong>Fecha:</strong> <?= htmlspecialchars($fecha) ?> (Semana <?= $semana ?>)</p>
                <p><strong>Actividad:</strong> <?= htmlspecialchars($actividad) ?></p>
                <p><strong>Tipo de Trabajo:</strong> <?= htmlspecialchars($tipoTrabajo) ?></p>
                <?php if ($cuerpos): ?>
                <p><strong>Cuerpos:</strong> <?= htmlspecialchars($cuerpos) ?></p>
                <?php endif; ?>
                <?php if ($tonelaje): ?>
                <p><strong>Tonelaje:</strong> <?= htmlspecialchars($tonelaje) ?></p>
                <?php endif; ?>
                <p><strong>Hora:</strong> <?= htmlspecialchars($horaActual) ?></p>
                <p><strong>Técnicos:</strong> <?= $numTecnicos ?></p>
                <?php if ($supervisor): ?>
                <p><strong>Supervisor:</strong> <?= htmlspecialchars($supervisor) ?></p>
                <?php endif; ?>
                <?php if ($actividadEspecifica): ?>
                <p><strong>Actividad Específica:</strong> <?= htmlspecialchars($actividadEspecifica) ?></p>
                <?php endif; ?>
                <?php if ($nombreImagen): ?>
                <p><strong>Imagen:</strong> <a href="imagenes/<?= htmlspecialchars($nombreImagen) ?>" target="_blank">Ver imagen 📷</a></p>
                <img src="imagenes/<?= htmlspecialchars($nombreImagen) ?>" style="max-width: 200px; margin-top: 10px; border-radius: 5px;" alt="Imagen del trabajo">
                <?php endif; ?>
            </div>
            
        <?php elseif (isset($mensaje) && $mensaje == "error"): ?>
            <div class="error">❌</div>
            <div class="message">Error al guardar el registro</div>
            
            <?php if (isset($error_imagen)): ?>
                <div class="error-details">
                    <strong>Detalle del error:</strong><br>
                    <?= htmlspecialchars($error_imagen) ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="error">⚠️</div>
            <div class="message">No se recibieron datos</div>
            <p>Por favor, llena el formulario correctamente.</p>
        <?php endif; ?>
        
        <div class="btn-container">
            <a href="index.php" class="btn btn-primary">📝 Nuevo Registro</a>
            <a href="reportes.php" class="btn btn-secondary">📊 Ver Reportes</a>
            <?php if (isset($mensaje) && $mensaje == "error"): ?>
                <a href="javascript:history.back()" class="btn btn-success">🔄 Volver e Intentar</a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-redirect a nuevo registro después de éxito (opcional)
        <?php if (isset($mensaje) && $mensaje == "success"): ?>
        setTimeout(function() {
            // Opcional: redirigir automáticamente después de 5 segundos
            // window.location.href = 'index.php';
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>