// js/index.js - Sistema de Registro de Trabajo - Versión Mejorada

// Variables globales
let enviando = false;
let animacionesHabilitadas = true;

// Variables del menú móvil
let menuToggle, mobileMenu, overlay;

// Inicialización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM cargado, inicializando sistema...');
    
    inicializarFormulario();
    configurarEventListeners();
    aplicarAnimacionesEntrada();
    verificarSoporteModerno();
    
    // Inicializar menú móvil - CORREGIDO
    inicializarMenuMovil();
    
    console.log('✅ Sistema inicializado correctamente');
});

/**
 * Inicializa los valores por defecto del formulario
 */
function inicializarFormulario() {
    // Establecer fecha actual por defecto
    const fechaInput = document.getElementById('fecha');
    if (fechaInput) {
        fechaInput.valueAsDate = new Date();
    }
    
    // Establecer semana inicial
    const semanaInput = document.getElementById('semana');
    if (semanaInput) {
        semanaInput.value = calcularSemana(new Date());
    }

    // Establecer hora actual automáticamente
    const horaActualInput = document.getElementById('horaActual');
    if (horaActualInput) {
        const ahora = new Date();
        const horas = ahora.getHours().toString().padStart(2, '0');
        const minutos = ahora.getMinutes().toString().padStart(2, '0');
        horaActualInput.value = `${horas}:${minutos}`;
    }
    
    // Añadir placeholder dinámico al supervisor
    const supervisorInput = document.getElementById('supervisor');
    if (supervisorInput && !supervisorInput.value) {
        supervisorInput.placeholder = 'Ingrese nombre del supervisor';
    }
    
    // Configurar validación en tiempo real
    configurarValidacionTiempoReal();
    
    // Detectar dispositivo y configurar optimizaciones móviles
    detectarDispositivo();
    configurarTouchOptimizations();
    manejarCambioOrientacion();
    configurarSwipeGestures();
    
    // Optimizaciones adicionales para móviles
    if (window.innerWidth <= 768) {
        // Prevenir zoom en inputs en iOS
        const inputs = document.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                if (input.type !== 'file') {
                    input.style.fontSize = '16px'; // Prevenir zoom en iOS
                }
            });
            
            input.addEventListener('blur', function() {
                input.style.fontSize = '';
            });
        });
        
        // Mejorar scroll en iOS
        document.body.style.webkitOverflowScrolling = 'touch';
    }
}

/**
 * Configura todos los event listeners del formulario
 */
function configurarEventListeners() {
    // Event listeners para cálculos automáticos
    const fechaEl = document.getElementById('fecha');
    const horaInicioEl = document.getElementById('horaInicio'); // Ya no existe, se puede eliminar
    const horaFinEl = document.getElementById('horaFin'); // Ya no existe, se puede eliminar
    const numTecnicosEl = document.getElementById('numTecnicos');
    const imagenEl = document.getElementById('imagen');
    const formularioEl = document.getElementById('formularioTrabajo');

    if (fechaEl) fechaEl.addEventListener('change', manejarCambioFecha);
    //if (horaInicioEl) horaInicioEl.addEventListener('change', calcularTiempo);
    //if (horaFinEl) horaFinEl.addEventListener('change', calcularTiempo);
    //if (numTecnicosEl) numTecnicosEl.addEventListener('input', debounce(calcularTiempo, 300));
    if (imagenEl) imagenEl.addEventListener('change', manejarCambioImagen);
    if (formularioEl) formularioEl.addEventListener('submit', manejarEnvioFormulario);

    // Event listener para resetear estado en caso de error
    window.addEventListener('pageshow', resetearEstadoFormulario);

    // Event listener para prevenir salida accidental
    window.addEventListener('beforeunload', manejarSalidaAccidental);
    
    // Mejorar UX con efectos hover y focus
    configurarEfectosInteractivos();
    
    // Auto-guardado temporal (opcional)
    configurarAutoguardado();
}

/**
 * Aplica animaciones de entrada suaves
 */
function aplicarAnimacionesEntrada() {
    const elementos = document.querySelectorAll('.form-group, .section-title, .info-card');
    elementos.forEach((elemento, index) => {
        elemento.style.opacity = '0';
        elemento.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            elemento.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            elemento.style.opacity = '1';
            elemento.style.transform = 'translateY(0)';
        }, index * 100);
    });
}

/**
 * Verifica soporte para características modernas
 */
function verificarSoporteModerno() {
    // Verificar soporte para backdrop-filter
    if (!CSS.supports('backdrop-filter', 'blur(10px)')) {
        const indicator = document.querySelector('.sending-indicator');
        if (indicator) {
            indicator.style.background = 'rgba(15, 23, 42, 0.98)';
        }
    }
    
    // Verificar preferencias de movimiento reducido
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        animacionesHabilitadas = false;
        document.body.classList.add('reduced-motion');
    }
}

/**
 * Configura validación en tiempo real
 */
function configurarValidacionTiempoReal() {
    const camposRequeridos = document.querySelectorAll('[required]');
    
    camposRequeridos.forEach(campo => {
        campo.addEventListener('blur', function() {
            validarCampo(this);
        });
        
        campo.addEventListener('input', function() {
            if (this.classList.contains('error')) {
                validarCampo(this);
            }
        });
    });
}

/**
 * Valida un campo individual
 */
function validarCampo(campo) {
    const valor = campo.value.trim();
    const esValido = campo.checkValidity();
    
    // Remover clases anteriores
    campo.classList.remove('error', 'success');
    
    if (valor && esValido) {
        campo.classList.add('success');
        mostrarMensajeValidacion(campo, 'válido', 'success');
    } else if (valor && !esValido) {
        campo.classList.add('error');
        mostrarMensajeValidacion(campo, campo.validationMessage, 'error');
    } else {
        ocultarMensajeValidacion(campo);
    }
}

/**
 * Muestra mensaje de validación
 */
function mostrarMensajeValidacion(campo, mensaje, tipo) {
    let mensajeEl = campo.parentNode.querySelector('.validation-message');
    
    if (!mensajeEl) {
        mensajeEl = document.createElement('div');
        mensajeEl.className = 'validation-message';
        campo.parentNode.appendChild(mensajeEl);
    }
    
    mensajeEl.textContent = mensaje;
    mensajeEl.className = `validation-message ${tipo}`;
    
    if (animacionesHabilitadas) {
        mensajeEl.style.opacity = '0';
        mensajeEl.style.transform = 'translateY(-10px)';
        
        requestAnimationFrame(() => {
            mensajeEl.style.transition = 'all 0.3s ease';
            mensajeEl.style.opacity = '1';
            mensajeEl.style.transform = 'translateY(0)';
        });
    }
}

/**
 * Oculta mensaje de validación
 */
function ocultarMensajeValidacion(campo) {
    const mensajeEl = campo.parentNode.querySelector('.validation-message');
    if (mensajeEl) {
        if (animacionesHabilitadas) {
            mensajeEl.style.transition = 'all 0.3s ease';
            mensajeEl.style.opacity = '0';
            mensajeEl.style.transform = 'translateY(-10px)';
            setTimeout(() => mensajeEl.remove(), 300);
        } else {
            mensajeEl.remove();
        }
    }
}

/**
 * Maneja el cambio de fecha con animación
 */
function manejarCambioFecha() {
    const fecha = document.getElementById('fecha').value;
    const semanaEl = document.getElementById('semana');
    
    if (!fecha || !semanaEl) return;
    
    const semana = calcularSemana(fecha);
    
    // Animación suave del cambio de semana
    if (animacionesHabilitadas) {
        semanaEl.style.transition = 'all 0.3s ease';
        semanaEl.style.transform = 'scale(1.05)';
        
        setTimeout(() => {
            semanaEl.value = semana;
            semanaEl.style.transform = 'scale(1)';
        }, 150);
    } else {
        semanaEl.value = semana;
    }
}

/**
 * Calcula la semana del año basada en una fecha
 */
function calcularSemana(fecha) {
    const d = new Date(fecha);
    const inicioAno = new Date(d.getFullYear(), 0, 1);
    const dias = Math.floor((d - inicioAno) / (24*60*60*1000));
    return Math.ceil((dias + inicioAno.getDay() + 1) / 7);
}

/**
 * Calcula automáticamente el tiempo trabajado y las horas hombre
 */
function calcularTiempo() {
    const inicio = document.getElementById('horaInicio')?.value;
    const fin = document.getElementById('horaFin')?.value;
    const numTecnicos = document.getElementById('numTecnicos')?.value;
    const tiempoEl = document.getElementById('tiempoCalculado');
    const horasEl = document.getElementById('horasHombre');

    if (!tiempoEl || !horasEl) return;

    if (inicio && fin) {
        const inicioDate = new Date(`2000-01-01 ${inicio}`);
        const finDate = new Date(`2000-01-01 ${fin}`);
        
        let diferencia = (finDate - inicioDate) / (1000 * 60 * 60);
        
        // Si cruza medianoche
        if (diferencia < 0) {
            diferencia += 24;
        }

        const horas = Math.floor(diferencia);
        const minutos = Math.round((diferencia - horas) * 60);
        
        // Animación de actualización
        if (animacionesHabilitadas) {
            tiempoEl.style.transition = 'all 0.3s ease';
            tiempoEl.style.opacity = '0.5';
        }
        
        setTimeout(() => {
            // Mostrar tiempo total con mejor formato
            tiempoEl.innerHTML = `
                <div class="tiempo-display">
                    <span class="tiempo-icono">⏱️</span>
                    <span class="tiempo-texto">Tiempo Total: <strong>${horas}:${minutos.toString().padStart(2, '0')} horas</strong></span>
                </div>
            `;

            // Calcular horas hombre si hay técnicos
            if (numTecnicos && parseInt(numTecnicos) > 0) {
                let horasProductivas = diferencia;
                
                // Descontar almuerzo si es jornada larga
                if (diferencia >= 12) {
                    horasProductivas -= 0.75;
                    tiempoEl.innerHTML += `
                        <div class="tiempo-productivo">
                            <span class="tiempo-icono">🍽️</span>
                            <span class="tiempo-texto">Tiempo productivo: <strong>${horasProductivas.toFixed(2)} horas</strong> (descontando almuerzo)</span>
                        </div>
                    `;
                }
                
                const horasHombre = horasProductivas * parseInt(numTecnicos);
                horasEl.innerHTML = `
                    <div class="horas-hombre-display">
                        <span class="tiempo-icono">👥</span>
                        <span class="tiempo-texto">Horas Hombre: <strong>${horasHombre.toFixed(2)} HH</strong></span>
                        <small class="calculo-detalle">(${horasProductivas.toFixed(2)}h × ${numTecnicos} técnicos)</small>
                    </div>
                `;
            } else {
                horasEl.innerHTML = `
                    <div class="placeholder-text">
                        <span class="tiempo-icono">👥</span>
                        <span class="tiempo-texto">Agregue número de técnicos para calcular horas hombre</span>
                    </div>
                `;
            }
            
            if (animacionesHabilitadas) {
                tiempoEl.style.opacity = '1';
            }
        }, animacionesHabilitadas ? 150 : 0);
    } else {
        tiempoEl.innerHTML = `
            <div class="placeholder-text">
                <span class="tiempo-icono">⏰</span>
                <span class="tiempo-texto">Ingrese horarios para calcular automáticamente</span>
            </div>
        `;
        horasEl.innerHTML = `
            <div class="placeholder-text">
                <span class="tiempo-icono">👥</span>
                <span class="tiempo-texto">Agregue técnicos para calcular horas hombre</span>
            </div>
        `;
    }
}

/**
 * Maneja el cambio de imagen con preview mejorado
 */
function manejarCambioImagen(e) {
    const file = e.target.files[0];
    const container = document.getElementById('preview-container');
    
    if (!container) return;
    
    if (file) {
        // Validaciones mejoradas
        if (file.size > 12 * 1024 * 1024) {
            mostrarNotificacion('⚠️ La imagen es muy grande. Máximo 12MB permitido.', 'warning');
            e.target.value = '';
            container.style.display = 'none';
            return;
        }
        
        if (!file.type.startsWith('image/')) {
            mostrarNotificacion('⚠️ Por favor selecciona solo archivos de imagen.', 'error');
            e.target.value = '';
            container.style.display = 'none';
            return;
        }
        
        // Mostrar loader mientras se procesa
        container.innerHTML = `
            <div class="image-loader">
                <div class="spinner"></div>
                <p>Procesando imagen...</p>
            </div>
        `;
        container.style.display = 'block';
        
        // Mostrar preview con animación
        const reader = new FileReader();
        reader.onload = function(e) {
            setTimeout(() => {
                container.innerHTML = `
                    <div class="image-preview-wrapper">
                        <img id="image-preview" src="${e.target.result}" alt="Preview de imagen">
                        <div class="image-info">
                            <p><strong>📁 Archivo:</strong> ${file.name}</p>
                            <p><strong>📏 Tamaño:</strong> ${formatearTamano(file.size)}</p>
                        </div>
                    </div>
                `;
                
                if (animacionesHabilitadas) {
                    const img = container.querySelector('img');
                    if (img) {
                        img.style.opacity = '0';
                        img.style.transform = 'scale(0.9)';
                        
                        img.onload = () => {
                            img.style.transition = 'all 0.5s ease';
                            img.style.opacity = '1';
                            img.style.transform = 'scale(1)';
                        };
                    }
                }
            }, 500);
        };
        reader.readAsDataURL(file);
    } else {
        if (animacionesHabilitadas) {
            container.style.transition = 'all 0.3s ease';
            container.style.opacity = '0';
            setTimeout(() => {
                container.style.display = 'none';
                container.style.opacity = '1';
            }, 300);
        } else {
            container.style.display = 'none';
        }
    }
}

/**
 * Muestra notificaciones toast
 */
function mostrarNotificacion(mensaje, tipo = 'info') {
    // Crear elemento de notificación
    const notificacion = document.createElement('div');
    notificacion.className = `toast-notification ${tipo}`;
    notificacion.innerHTML = `
        <div class="toast-content">
            <span class="toast-message">${mensaje}</span>
            <button class="toast-close" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    // Añadir estilos si no existen
    if (!document.querySelector('.toast-styles')) {
        const styles = document.createElement('style');
        styles.className = 'toast-styles';
        styles.textContent = `
            .toast-notification {
                position: fixed;
                top: 20px;
                right: 20px;
                max-width: 400px;
                padding: 1rem 1.5rem;
                border-radius: 12px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
                transform: translateX(100%);
                transition: transform 0.3s ease;
            }
            .toast-notification.info { background: linear-gradient(135deg, #3b82f6, #1e40af); }
            .toast-notification.success { background: linear-gradient(135deg, #10b981, #059669); }
            .toast-notification.warning { background: linear-gradient(135deg, #f59e0b, #d97706); }
            .toast-notification.error { background: linear-gradient(135deg, #ef4444, #dc2626); }
            .toast-content { display: flex; justify-content: space-between; align-items: center; }
            .toast-close { background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; padding: 0; margin-left: 1rem; }
            .toast-notification.show { transform: translateX(0); }
        `;
        document.head.appendChild(styles);
    }
    
    // Añadir al DOM
    document.body.appendChild(notificacion);
    
    // Mostrar con animación
    setTimeout(() => notificacion.classList.add('show'), 100);
    
    // Auto-remover después de 5 segundos
    setTimeout(() => {
        notificacion.style.transform = 'translateX(100%)';
        setTimeout(() => notificacion.remove(), 300);
    }, 5000);
}

/**
 * Formatea el tamaño de archivo
 */
function formatearTamano(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Configura efectos interactivos mejorados
 */
function configurarEfectosInteractivos() {
    // Efecto ripple en botones
    document.querySelectorAll('.btn').forEach(boton => {
        boton.addEventListener('click', function(e) {
            if (!animacionesHabilitadas) return;
            
            const ripple = document.createElement('div');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
                background: rgba(255, 255, 255, 0.3);
                border-radius: 50%;
                transform: scale(0);
                animation: ripple 0.6s linear;
                pointer-events: none;
            `;
            
            if (!document.querySelector('.ripple-styles')) {
                const styles = document.createElement('style');
                styles.className = 'ripple-styles';
                styles.textContent = `
                    @keyframes ripple {
                        to { transform: scale(4); opacity: 0; }
                    }
                    .btn { position: relative; overflow: hidden; }
                `;
                document.head.appendChild(styles);
            }
            
            this.appendChild(ripple);
            setTimeout(() => ripple.remove(), 600);
        });
    });
    
    // Efecto de enfoque mejorado en inputs
    document.querySelectorAll('input, select, textarea').forEach(input => {
        input.addEventListener('focus', function() {
            if (animacionesHabilitadas) {
                this.style.transform = 'scale(1.02)';
            }
        });
        
        input.addEventListener('blur', function() {
            if (animacionesHabilitadas) {
                this.style.transform = 'scale(1)';
            }
        });
    });
}

/**
 * Configura autoguardado temporal en localStorage
 */
function configurarAutoguardado() {
    const form = document.getElementById('formularioTrabajo');
    if (!form) return;
    
    const inputs = form.querySelectorAll('input:not([type="file"]), select, textarea');
    
    // Cargar datos guardados
    inputs.forEach(input => {
        const valorGuardado = localStorage.getItem(`form_${input.name}`);
        if (valorGuardado && !input.value && input.name) {
            input.value = valorGuardado;
        }
    });
    
    // Guardar cambios automáticamente
    inputs.forEach(input => {
        input.addEventListener('input', debounce(() => {
            if (input.value && input.name) {
                localStorage.setItem(`form_${input.name}`, input.value);
            } else if (input.name) {
                localStorage.removeItem(`form_${input.name}`);
            }
        }, 1000));
    });
    
    // Limpiar datos guardados al enviar exitosamente
    form.addEventListener('submit', () => {
        setTimeout(() => {
            inputs.forEach(input => {
                if (input.name) {
                    localStorage.removeItem(`form_${input.name}`);
                }
            });
        }, 2000);
    });
}

/**
 * Maneja el envío del formulario con UX mejorada
 */
function manejarEnvioFormulario(e) {
    const btnEnviar = document.getElementById('btnEnviar');
    const indicador = document.getElementById('indicadorEnvio');
    
    if (!btnEnviar) return;
    
    // Prevenir múltiples envíos
    if (btnEnviar.disabled) {
        e.preventDefault();
        return false;
    }
    
    // Validación final
    if (!validarFormularioCompleto()) {
        e.preventDefault();
        mostrarNotificacion('⚠️ Por favor complete todos los campos requeridos correctamente.', 'warning');
        return false;
    }
    
    // Cambiar estado del botón con animación
    btnEnviar.disabled = true;
    btnEnviar.style.transition = 'all 0.3s ease';
    btnEnviar.innerHTML = '<div class="spinner"></div> Guardando...';
    btnEnviar.style.opacity = '0.8';
    
    // Mostrar indicador de carga con animación
    if (indicador) {
        indicador.style.display = 'block';
        if (animacionesHabilitadas) {
            indicador.style.opacity = '0';
            indicador.style.transform = 'translate(-50%, -50%) scale(0.9)';
            
            setTimeout(() => {
                indicador.style.transition = 'all 0.3s ease';
                indicador.style.opacity = '1';
                indicador.style.transform = 'translate(-50%, -50%) scale(1)';
            }, 100);
        }
    }
    
    // Marcar como enviando
    enviando = true;
    
    // Scroll suave hacia arriba
    if (animacionesHabilitadas) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        window.scrollTo(0, 0);
    }
    
    // Mostrar progreso simulado
    mostrarProgresoEnvio();
}

/**
 * Muestra progreso de envío simulado
 */
function mostrarProgresoEnvio() {
    const indicador = document.getElementById('indicadorEnvio');
    if (!indicador) return;
    
    const spanEl = indicador.querySelector('span');
    if (!spanEl) return;
    
    const mensajes = [
        'Validando datos...',
        'Procesando imagen...',
        'Guardando en base de datos...',
        'Finalizando registro...'
    ];
    
    let paso = 0;
    const interval = setInterval(() => {
        if (paso < mensajes.length) {
            spanEl.textContent = mensajes[paso];
            paso++;
        } else {
            clearInterval(interval);
        }
    }, 1000);
}

/**
 * Valida todo el formulario antes del envío
 */
function validarFormularioCompleto() {
    const camposRequeridos = document.querySelectorAll('[required]');
    let esValido = true;
    
    camposRequeridos.forEach(campo => {
        if (!campo.checkValidity() || !campo.value.trim()) {
            validarCampo(campo);
            esValido = false;
        }
    });
    
    return esValido;
}

/**
 * Resetea el estado del formulario
 */
function resetearEstadoFormulario() {
    const btnEnviar = document.getElementById('btnEnviar');
    const indicador = document.getElementById('indicadorEnvio');
    
    if (btnEnviar) {
        btnEnviar.disabled = false;
        btnEnviar.innerHTML = '💾 Registrar Actividad';
        btnEnviar.style.opacity = '1';
    }
    
    if (indicador) {
        indicador.style.display = 'none';
    }
    
    enviando = false;
}

/**
 * Maneja la salida accidental durante el envío
 */
function manejarSalidaAccidental(e) {
    if (enviando) {
        e.preventDefault();
        e.returnValue = 'Se están guardando los datos. ¿Estás seguro de salir?';
        return e.returnValue;
    }
}

/**
 * Limpia completamente el formulario con confirmación
 */
function limpiarFormulario() {
    // Mostrar confirmación
    if (confirm('¿Está seguro de que desea limpiar todos los campos del formulario?')) {
        // Limpiar el formulario
        const form = document.querySelector('form');
        if (form) {
            form.reset();
        }
        
        // Limpiar datos de autoguardado
        const inputs = document.querySelectorAll('input:not([type="file"]), select, textarea');
        inputs.forEach(input => {
            if (input.name) {
                localStorage.removeItem(`form_${input.name}`);
            }
        });
        
        // Restaurar valores por defecto con animación
        if (animacionesHabilitadas) {
            const container = document.querySelector('.form-container');
            if (container) {
                container.style.transition = 'opacity 0.3s ease';
                container.style.opacity = '0.5';
                
                setTimeout(() => {
                    restaurarValoresPorDefecto();
                    container.style.opacity = '1';
                    mostrarNotificacion('✅ Formulario limpiado correctamente', 'success');
                }, 300);
            } else {
                restaurarValoresPorDefecto();
                mostrarNotificacion('✅ Formulario limpiado correctamente', 'success');
            }
        } else {
            restaurarValoresPorDefecto();
            mostrarNotificacion('✅ Formulario limpiado correctamente', 'success');
        }
    }
}

/**
 * Restaura valores por defecto del formulario
 */
function restaurarValoresPorDefecto() {
    const fechaEl = document.getElementById('fecha');
    const semanaEl = document.getElementById('semana');
    const tiempoCalculadoEl = document.getElementById('tiempoCalculado');
    const horasHombreEl = document.getElementById('horasHombre');
    const previewContainer = document.getElementById('preview-container');
    
    if (fechaEl) fechaEl.valueAsDate = new Date();
    if (semanaEl) semanaEl.value = calcularSemana(new Date());
    
    // Limpiar cálculos
    if (tiempoCalculadoEl) {
        tiempoCalculadoEl.innerHTML = `
            <div class="placeholder-text">
                <span class="tiempo-icono">⏰</span>
                <span class="tiempo-texto">Ingrese horarios para calcular automáticamente</span>
            </div>
        `;
    }
    
    if (horasHombreEl) {
        horasHombreEl.innerHTML = `
            <div class="placeholder-text">
                <span class="tiempo-icono">👥</span>
                <span class="tiempo-texto">Agregue técnicos para calcular horas hombre</span>
            </div>
        `;
    }
    
    // Ocultar preview de imagen
    if (previewContainer) {
        if (animacionesHabilitadas) {
            previewContainer.style.transition = 'all 0.3s ease';
            previewContainer.style.opacity = '0';
            setTimeout(() => {
                previewContainer.style.display = 'none';
                previewContainer.style.opacity = '1';
            }, 300);
        } else {
            previewContainer.style.display = 'none';
        }
    }
    
    // Resetear botón de envío
    resetearEstadoFormulario();
    
    // Limpiar mensajes de validación
    document.querySelectorAll('.validation-message').forEach(msg => msg.remove());
    document.querySelectorAll('.error, .success').forEach(el => {
        el.classList.remove('error', 'success');
    });
}

/**
 * Función debounce para optimizar rendimiento
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ==========================================
// FUNCIONALIDAD DEL MENÚ MÓVIL RESPONSIVE - VERSIÓN CORREGIDA
// ==========================================

/**
 * Inicialización del menú móvil - VERSIÓN CORREGIDA Y OPTIMIZADA
 */
function inicializarMenuMovil() {
    console.log('📱 Inicializando menú móvil...');
    
    // Obtener elementos del DOM
    menuToggle = document.querySelector('.mobile-menu-toggle');
    mobileMenu = document.querySelector('.mobile-nav-menu');
    overlay = document.querySelector('.mobile-menu-overlay');
    
    console.log('🔍 Elementos encontrados:');
    console.log('- Toggle:', !!menuToggle);
    console.log('- Menu:', !!mobileMenu);
    console.log('- Overlay:', !!overlay);
    
    // Verificar que los elementos existen
    if (!menuToggle || !mobileMenu) {
        console.error('❌ ERROR: No se encontraron elementos del menú móvil');
        console.log('Asegúrate de que el HTML tenga:');
        console.log('- .mobile-menu-toggle');
        console.log('- .mobile-nav-menu');
        console.log('- .mobile-menu-overlay');
        return;
    }
    
    // Event listener para el botón toggle - CORREGIDO
    menuToggle.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('🔄 Click en botón hamburguesa');
        toggleMobileMenu();
    });
    
    // Event listener para cerrar con overlay
    if (overlay) {
        overlay.addEventListener('click', function(e) {
            console.log('🔄 Click en overlay');
            cerrarMenuMovil();
        });
    }
    
    // Event listeners para items del menú
    const menuItems = document.querySelectorAll('.mobile-nav-item');
    console.log(`📋 Encontrados ${menuItems.length} items de menú`);
    
    menuItems.forEach((item, index) => {
        item.addEventListener('click', function(e) {
            console.log(`🔄 Click en item ${index}: ${this.textContent.trim()}`);
            // Solo cerrar si no es logout (que recarga la página)
            if (!this.href.includes('logout')) {
                setTimeout(() => {
                    cerrarMenuMovil();
                }, 100);
            }
        });
    });
    
    // Cerrar menú al hacer click fuera - MEJORADO
    document.addEventListener('click', function(e) {
        if (mobileMenu.classList.contains('active') && 
            !mobileMenu.contains(e.target) && 
            !menuToggle.contains(e.target)) {
            console.log('🔄 Click fuera del menú');
            cerrarMenuMovil();
        }
    });
    
    // Cerrar menú con tecla Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && mobileMenu.classList.contains('active')) {
            console.log('🔄 Cerrando menú con Escape');
            cerrarMenuMovil();
        }
    });
    
    // Cerrar menú al redimensionar si se hace grande
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && mobileMenu.classList.contains('active')) {
            console.log('🔄 Cerrando menú por resize a pantalla grande');
            cerrarMenuMovil();
        }
    });
    
    // Gestión de orientación en móviles
    window.addEventListener('orientationchange', function() {
        setTimeout(() => {
            if (mobileMenu.classList.contains('active')) {
                console.log('🔄 Reajustando menú por cambio de orientación');
                // Reajustar posición si es necesario
                cerrarMenuMovil();
            }
        }, 100);
    });
    
    console.log('✅ Menú móvil inicializado correctamente');
}

/**
 * Alterna la visibilidad del menú móvil
 */
function toggleMobileMenu() {
    if (!mobileMenu) {
        console.error('❌ Error: mobileMenu no está definido');
        return;
    }
    
    const isActive = mobileMenu.classList.contains('active');
    console.log(`🔄 Toggle menú - Estado actual: ${isActive ? 'ABIERTO' : 'CERRADO'}`);
    
    if (isActive) {
        cerrarMenuMovil();
    } else {
        abrirMenuMovil();
    }
}

/**
 * Abre el menú móvil con animación
 */
function abrirMenuMovil() {
    if (!mobileMenu || !menuToggle) {
        console.error('❌ Error: Elementos del menú no encontrados');
        return;
    }
    
    console.log('📂 Abriendo menú móvil...');
    
    // Añadir clases activas
    mobileMenu.classList.add('active');
    // FORZAR ESTILOS SIN BLUR
    mobileMenu.style.backdropFilter = 'none';
    mobileMenu.style.webkitBackdropFilter = 'none';
    mobileMenu.style.filter = 'none';
    mobileMenu.style.webkitFilter = 'none';
    mobileMenu.style.background = '#ffffff';
    menuToggle.classList.add('active');
    
    if (overlay) {
        overlay.classList.add('active');
    }
    
    // Prevenir scroll del body en móvil
    document.body.style.overflow = 'hidden';
    
    // Focus en el primer elemento del menú para accesibilidad
    const firstMenuItem = mobileMenu.querySelector('.mobile-nav-item');
    if (firstMenuItem) {
        setTimeout(() => {
            firstMenuItem.focus();
        }, 100);
    }
    
    // Añadir clase al body para indicar menú abierto
    document.body.classList.add('mobile-menu-open');
    
    console.log('✅ Menú móvil abierto');
}

/**
 * Cierra el menú móvil con animación
 */
function cerrarMenuMovil() {
    if (!mobileMenu || !menuToggle) {
        console.error('❌ Error: Elementos del menú no encontrados');
        return;
    }
    
    console.log('📁 Cerrando menú móvil...');
    
    // Remover clases activas
    mobileMenu.classList.remove('active');
    // LIMPIAR ESTILOS FORZADOS
    mobileMenu.style.backdropFilter = '';
    mobileMenu.style.webkitBackdropFilter = '';
    mobileMenu.style.filter = '';
    mobileMenu.style.webkitFilter = '';
    menuToggle.classList.remove('active');
    
    if (overlay) {
        overlay.classList.remove('active');
    }
    
    // Restaurar scroll del body
    document.body.style.overflow = '';
    
    // Remover clase del body
    document.body.classList.remove('mobile-menu-open');
    
    // Devolver el focus al botón toggle
    if (menuToggle) {
        menuToggle.blur();
    }
    
    console.log('✅ Menú móvil cerrado');
}

// ==========================================
// FUNCIONES DE OPTIMIZACIÓN MÓVIL
// ==========================================

/**
 * Detecta el tipo de dispositivo
 */
function detectarDispositivo() {
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    const isTablet = /iPad|Android|Silk|Kindle|Tablet/i.test(navigator.userAgent) && window.innerWidth >= 768;
    
    if (isMobile) {
        document.body.classList.add('mobile-device');
        console.log('📱 Dispositivo móvil detectado');
    }
    
    if (isTablet) {
        document.body.classList.add('tablet-device');
        console.log('📱 Tablet detectado');
    }
    
    // Detectar si es iOS para optimizaciones específicas
    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
    if (isIOS) {
        document.body.classList.add('ios-device');
        console.log('🍎 Dispositivo iOS detectado');
    }
}

/**
 * Configura optimizaciones táctiles
 */
function configurarTouchOptimizations() {
    // Mejorar respuesta táctil en botones
    const botonesTactiles = document.querySelectorAll('.btn, .nav-btn, .mobile-nav-item, .mobile-menu-toggle');
    
    botonesTactiles.forEach(boton => {
        // Añadir clase para mejorar área de toque
        boton.style.minHeight = '44px';
        boton.style.minWidth = '44px';
        
        // Mejorar feedback táctil
        boton.addEventListener('touchstart', function() {
            this.style.opacity = '0.7';
        });
        
        boton.addEventListener('touchend', function() {
            this.style.opacity = '';
        });
        
        boton.addEventListener('touchcancel', function() {
            this.style.opacity = '';
        });
    });
    
    // Prevenir doble tap zoom en botones
    document.addEventListener('touchstart', function(e) {
        if (e.target.matches('.btn, .nav-btn, .mobile-nav-item, .mobile-menu-toggle')) {
            e.preventDefault();
        }
    });
}

/**
 * Maneja cambios de orientación
 */
function manejarCambioOrientacion() {
    let timeout;
    
    window.addEventListener('orientationchange', function() {
        clearTimeout(timeout);
        
        // Pequeño delay para que el navegador procese el cambio
        timeout = setTimeout(() => {
            console.log('📱 Cambio de orientación detectado');
            
            // Reajustar altura de viewport en iOS
            if (document.body.classList.contains('ios-device')) {
                document.documentElement.style.height = window.innerHeight + 'px';
            }
            
            // Cerrar menú si está abierto durante cambio de orientación
            if (mobileMenu && mobileMenu.classList.contains('active')) {
                cerrarMenuMovil();
            }
            
            // Recalcular elementos si es necesario
            window.dispatchEvent(new Event('resize'));
        }, 100);
    });
}

/**
 * Configura gestos de swipe básicos
 */
function configurarSwipeGestures() {
    let startX, startY, startTime;
    
    // Solo en el menú móvil
    if (mobileMenu) {
        mobileMenu.addEventListener('touchstart', function(e) {
            const touch = e.touches[0];
            startX = touch.clientX;
            startY = touch.clientY;
            startTime = Date.now();
        });
        
        mobileMenu.addEventListener('touchmove', function(e) {
            // Prevenir scroll durante swipe
            e.preventDefault();
        });
        
        mobileMenu.addEventListener('touchend', function(e) {
            if (!startX || !startY) return;
            
            const touch = e.changedTouches[0];
            const endX = touch.clientX;
            const endY = touch.clientY;
            const endTime = Date.now();
            
            const deltaX = endX - startX;
            const deltaY = endY - startY;
            const deltaTime = endTime - startTime;
            
            // Detectar swipe hacia la derecha para cerrar menú
            if (deltaTime < 300 && Math.abs(deltaY) < 100 && deltaX > 50) {
                console.log('👆 Swipe derecha detectado - cerrando menú');
                cerrarMenuMovil();
            }
            
            // Reset valores
            startX = startY = null;
        });
    }
}

// Función de prueba para debug
window.testMobileMenu = function() {
    console.log('🧪 PRUEBA MANUAL DEL MENÚ MÓVIL:');
    console.log('- Toggle element:', menuToggle);
    console.log('- Menu element:', mobileMenu); 
    console.log('- Overlay element:', overlay);
    console.log('- Window width:', window.innerWidth);
    console.log('- Menu active:', mobileMenu ? mobileMenu.classList.contains('active') : 'N/A');
    console.log('- Body classes:', document.body.className);
    
    if (menuToggle && mobileMenu) {
        console.log('✅ Elementos encontrados, probando toggle...');
        toggleMobileMenu();
    } else {
        console.error('❌ Faltan elementos del menú');
        console.log('Verifica que el HTML contenga:');
        console.log('- <button class="mobile-menu-toggle">');
        console.log('- <nav class="mobile-nav-menu">');
        console.log('- <div class="mobile-menu-overlay">');
    }
};

// Exponer funciones globales necesarias
window.limpiarFormulario = limpiarFormulario;
window.toggleMobileMenu = toggleMobileMenu;
window.cerrarMenuMovil = cerrarMenuMovil;
window.abrirMenuMovil = abrirMenuMovil;

console.log('🎯 JavaScript cargado. Para debug del menú ejecuta: testMobileMenu()');
console.log('📱 Sistema listo para dispositivos móviles y desktop');