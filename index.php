<?php
// Incluir sistema de autenticación
require_once 'auth.php';

// Verificar que el usuario esté logueado
verificarLogin();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Registro de Trabajo</title>
    <!-- META TAGS PARA PWA (ICONO EN CELULAR) -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="FormMinero">
    <link rel="apple-touch-icon" href="imagenes/icono.png">
    <meta name="theme-color" content="#667eea">
    
    <!-- CSS EXTERNO -->
    <link rel="stylesheet" href="css/ultimo.css">
    <link rel="stylesheet" href="css/mobile-enhancements.css">
  
</head>
<body>
    <div class="container">
        <?php mostrarHeaderNavegacion(); ?>

        <div class="header">
            <h1>📋 Registro de Trabajo de Campo</h1>
            <p>Sistema de captura de actividades y personal</p>
        </div>

        <div class="form-container">
            <form action="guardar.php" method="POST" enctype="multipart/form-data" id="formularioTrabajo">
                <!-- ========== INFORMACIÓN GENERAL CON HORA AUTOMÁTICA Y UX MEJORADA ========== -->
                <div class="section-title">📅 Información General</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha">Fecha <span class="required">*</span></label>
                        <input type="date" id="fecha" name="fecha" required 
                               inputmode="none" 
                               autocomplete="off"
                               tabindex="1">
                    </div>
                    <div class="form-group">
                        <label for="semana">Semana del Año</label>
                        <input type="number" id="semana" name="semana" min="1" max="53" readonly
                               tabindex="-1">
                    </div>
                </div>
                
                <!-- ========== HORA AUTOMÁTICA (OCULTA) ========== -->
                <input type="hidden" id="horaActual" name="horaActual">
                <!-- ========== FIN INFORMACIÓN GENERAL ========== -->

                <!-- Información de Actividad -->
                <div class="section-title">🔧 Información de Actividad</div>
                
                <div class="form-group">
                    <label for="actividad">Actividad/Descripción <span class="required">*</span></label>
                    <textarea id="actividad" name="actividad" rows="3" 
                              placeholder="Ej: LIMPIEZA DE POZA PERFORADA, GRIFO 2 PAD, etc." 
                              required
                              inputmode="text"
                              autocomplete="off"
                              tabindex="2"></textarea>
                </div>

                <!-- ========== NUEVO CAMPO AÑADIDO: Tipo de Trabajo CON UX ========== -->
                <div class="form-group">
                    <label for="tipoTrabajo">Tipo de Trabajo <span class="required">*</span></label>
                    <select id="tipoTrabajo" name="tipoTrabajo" required
                            autocomplete="off"
                            tabindex="3">
                        <option value="">Seleccionar...</option>
                        <option value="ARMADO DE ANDAMIO">ARMADO DE ANDAMIO</option>
                        <option value="DESARMADO DE ANDAMIO">DESARMADO DE ANDAMIO</option>
                    </select>
                </div>
                <!-- ========== FIN NUEVO CAMPO ========== -->

                <div class="form-row">
                    <div class="form-group">
                        <label for="concentradora">Concentradora</label>
                        <select id="concentradora" name="concentradora"
                                autocomplete="organization"
                                tabindex="4">
                            <option value="">Seleccionar...</option>
                            <option value="C1">C1</option>
                            <option value="C2">C2</option>
                            <option value="C3">C3</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="area">Área</label>
                        <select id="area" name="area"
                                autocomplete="off"
                                tabindex="5">
                            <option value="">Seleccionar...</option>
                            <option value="MOLIENDA">MOLIENDA</option>
                            <option value="CHANCADO">CHANCADO</option>
                            <option value="P. CAL">P. CAL</option>
                            <option value="REMOLIENDA">REMOLIENDA</option>
                            <option value="FLOTACION">FLOTACION</option>
                            <option value="MANTENIMIENTO">MANTENIMIENTO</option>
                            <option value="SEGURIDAD">SEGURIDAD</option>
                            <option value="OTRO">OTRO</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="equipo">Equipo</label>
                        <input type="text" id="equipo" name="equipo" 
                               placeholder="Ej: SC501/SC502, TK091, etc."
                               inputmode="text"
                               autocomplete="off"
                               tabindex="6">
                    </div>
                    <div class="form-group">
                        <label for="turno">Turno</label>
                        <select id="turno" name="turno"
                                autocomplete="off"
                                tabindex="7">
                            <option value="">Seleccionar...</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                        </select>
                    </div>
                </div>

                <!-- ========== NUEVOS CAMPOS MEJORADOS: Cuerpos y Tonelaje CON UX ========== -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="cuerpos">Cuerpos</label>
                        <select id="cuerpos" name="cuerpos"
                                autocomplete="off"
                                tabindex="8">
                            <option value="">Seleccionar...</option>
                            <option value="1C">1C</option>
                            <option value="2C">2C</option>
                            <option value="3C">3C</option>
                            <option value="4C">4C</option>
                            <option value="5C">5C</option>
                            <option value="Más de 5C">Más de 5C</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tonelaje">Tonelaje</label>
                        <select id="tonelaje" name="tonelaje"
                                autocomplete="off"
                                tabindex="9">
                            <option value="">Seleccionar...</option>
                            <option value="0.1TN">0.1TN</option>
                            <option value="0.2TN">0.2TN</option>
                            <option value="0.5TN">0.5TN</option>
                            <option value="1TN">1TN</option>
                            <option value="2TN">2TN</option>
                            <option value="5TN">5TN</option>
                            <option value="10TN">10TN</option>
                            <option value="Más de 10TN">Más de 10TN</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                </div>
                <!-- ========== FIN NUEVOS CAMPOS MEJORADOS ========== -->

                <!-- ========== NUEVO CAMPO AÑADIDO: Actividad Específica CON UX ========== -->
                <div class="form-group">
                    <label for="actividadEspecifica">Actividad Específica</label>
                    <textarea id="actividadEspecifica" name="actividadEspecifica" rows="4" 
                              placeholder="Ej: ANDAMIO PARA RETIRO DE GRATING PARA MANIOBRAS, TÉRMINO DE TRABAJO, etc."
                              inputmode="text"
                              autocomplete="off"
                              tabindex="10"></textarea>
                </div>
                <!-- ========== FIN NUEVO CAMPO ========== -->

                <!-- Personal -->
                <div class="section-title">👥 Personal Asignado</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="numTecnicos">Número de Técnicos <span class="required">*</span></label>
                        <input type="number" id="numTecnicos" name="numTecnicos" min="1" max="20" required
                               inputmode="numeric"
                               autocomplete="off"
                               tabindex="11">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="supervisor">Supervisor</label>
                    <input type="text" id="supervisor" name="supervisor" 
                           placeholder="Nombre del supervisor" 
                           value="<?php echo htmlspecialchars(getNombreUsuario()); ?>"
                           inputmode="text"
                           autocomplete="name"
                           tabindex="12">
                </div>

                <!-- Observaciones e Imagen -->
                <div class="section-title">📝 Imagen del Trabajo</div>

                <div class="form-group">
                    <label for="imagen">Imagen del Trabajo <span class="required">*</span></label>
                    <input type="file" id="imagen" name="imagen" accept="image/*" required
                           tabindex="13">
                    <small style="color: #666; font-size: 0.9rem; margin-top: 5px; display: block;">
                        📷 Formatos aceptados: JPG, PNG, GIF (máximo 10MB)
                    </small>
                </div>

                <div id="preview-container" style="margin-top: 15px; display: none;">
                    <img id="image-preview" style="max-width: 300px; max-height: 200px; border-radius: 8px; border: 2px solid #e1e8ed;">
                </div>

                <!-- Botones -->
                <div class="btn-container">
                    <button type="submit" class="btn btn-primary" id="btnEnviar" tabindex="14">💾 Registrar Actividad</button>
                    <button type="button" class="btn btn-secondary" onclick="limpiarFormulario()" tabindex="15">🔄 Limpiar Formulario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Indicador de envío -->
    <div class="sending-indicator" id="indicadorEnvio">
        <div class="spinner"></div>
        <span>Guardando datos, por favor espere...</span>
    </div>

    <!-- JAVASCRIPT EXTERNO -->
    <script src="js/indexas.js"></script>
    <!-- NUEVO: JavaScript para UX móvil mejorada -->
    <script src="js/mobile-ux.js"></script>
</body>
</html>