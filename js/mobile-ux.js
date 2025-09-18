// js/mobile-ux.js - Mejoras de Experiencia de Usuario Móvil

console.log('🎯 Mobile UX optimizations loading...');

// Variables globales UX
let feedbackHaptico = false;
let validacionTiempoReal = true;

// Inicializar mejoras UX cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('📱 Inicializando mejoras UX móvil...');
    
    detectarCapacidadesMobiles();
    configurarTecladosInteligentes();
    configurarValidacionVisual();
    configurarFeedbackHaptico();
    configurarNavegacionTeclado();
    configurarMejorCompletado();
    
    console.log('✅ Mejoras UX móvil activadas');
});

/**
 * Detectar capacidades del dispositivo móvil
 */
function detectarCapacidadesMobiles() {
    // Detectar si el dispositivo soporta vibración
    if ('vibrate' in navigator) {
        feedbackHaptico = true;
        console.log('📳 Feedback háptico disponible');
    }
    
    // Detectar si es dispositivo touch
    const esDispositivoTouch = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
    if (esDispositivoTouch) {
        document.body.classList.add('touch-device');
        console.log('👆 Dispositivo táctil detectado');
    }
    
    // Detectar orientación
    if (screen.orientation) {
        console.log(`📱 Orientación: ${screen.orientation.type}`);
    }
}

/**
 * Configurar teclados inteligentes para campos específicos
 */
function configurarTecladosInteligentes() {
    console.log('⌨️ Configurando teclados inteligentes...');
    
    // Optimizar inputs numéricos
    const numTecnicos = document.getElementById('numTecnicos');
    if (numTecnicos) {
        numTecnicos.addEventListener('focus', function() {
            // Asegurar teclado numérico en móvil
            this.setAttribute('pattern', '[0-9]*');
        });
    }
    
    // Optimizar campos de texto para autocompletado
    const actividad = document.getElementById('actividad');
    if (actividad) {
        actividad.addEventListener('focus', function() {
            vibrarSuave();
        });
    }
    
    // Prevenir zoom en inputs en iOS
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            if (esIOS() && this.type !== 'file') {
                this.style.fontSize = '16px'; // Prevenir zoom automático
            }
        });
        
        input.addEventListener('blur', function() {
            this.style.fontSize = '';
        });
    });
}

/**
 * Configurar validación visual en tiempo real
 */
function configurarValidacionVisual() {
    console.log('✅ Configurando validación visual...');
    
    const camposRequeridos = document.querySelectorAll('[required]');
    
    camposRequeridos.forEach(campo => {
        // Validación al perder el foco
        campo.addEventListener('blur', function() {
            validarCampoVisual(this);
        });
        
        // Validación en tiempo real mientras se escribe
        campo.addEventListener('input', function() {
            if (validacionTiempoReal) {
                clearTimeout(this.validationTimer);
                this.validationTimer = setTimeout(() => {
                    validarCampoVisual(this);
                }, 500); // Validar 500ms después de dejar de escribir
            }
        });
        
        // Feedback al hacer focus
        campo.addEventListener('focus', function() {
            this.classList.remove('campo-error', 'campo-valido');
            this.classList.add('campo-focus');
            vibrarSuave();
        });
    });
}

/**
 * Validar campo con feedback visual
 */
function validarCampoVisual(campo) {
    const valor = campo.value.trim();
    const esValido = campo.checkValidity();
    
    // Limpiar clases anteriores
    campo.classList.remove('campo-error', 'campo-valido', 'campo-focus');
    
    if (valor && esValido) {
        campo.classList.add('campo-valido');
        mostrarFeedbackPositivo(campo);
        vibrarExito();
    } else if (valor && !esValido) {
        campo.classList.add('campo-error');
        mostrarFeedbackNegativo(campo);
        vibrarError();
    }
}

/**
 * Mostrar feedback positivo
 */
function mostrarFeedbackPositivo(campo) {
    // Crear o actualizar indicador de éxito
    let indicador = campo.parentNode.querySelector('.campo-indicador');
    if (!indicador) {
        indicador = document.createElement('span');
        indicador.className = 'campo-indicador';
        campo.parentNode.appendChild(indicador);
    }
    
    indicador.innerHTML = '✅';
    indicador.className = 'campo-indicador exito';
    indicador.style.cssText = `
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #28a745;
        font-size: 1.2rem;
        z-index: 10;
    `;
}

/**
 * Mostrar feedback negativo
 */
function mostrarFeedbackNegativo(campo) {
    let indicador = campo.parentNode.querySelector('.campo-indicador');
    if (!indicador) {
        indicador = document.createElement('span');
        indicador.className = 'campo-indicador';
        campo.parentNode.appendChild(indicador);
    }
    
    indicador.innerHTML = '❌';
    indicador.className = 'campo-indicador error';
    indicador.style.cssText = `
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #dc3545;
        font-size: 1.2rem;
        z-index: 10;
    `;
}

/**
 * Configurar feedback háptico (vibración)
 */
function configurarFeedbackHaptico() {
    if (!feedbackHaptico) return;
    
    console.log('📳 Configurando feedback háptico...');
    
    // Vibración al enviar formulario
    const formulario = document.getElementById('formularioTrabajo');
    if (formulario) {
        formulario.addEventListener('submit', function() {
            vibrarEnvio();
        });
    }
}

/**
 * Tipos de vibraciones
 */
function vibrarSuave() {
    if (feedbackHaptico) {
        navigator.vibrate(25); // Vibración muy suave
    }
}

function vibrarExito() {
    if (feedbackHaptico) {
        navigator.vibrate([50, 50, 50]); // Tres vibraciones cortas
    }
}

function vibrarError() {
    if (feedbackHaptico) {
        navigator.vibrate([100, 100, 100]); // Vibración más larga para error
    }
}

function vibrarEnvio() {
    if (feedbackHaptico) {
        navigator.vibrate([200, 100, 200]); // Patrón de confirmación
    }
}

/**
 * Configurar navegación por teclado mejorada
 */
function configurarNavegacionTeclado() {
    console.log('⌨️ Configurando navegación por teclado...');
    
    // Ir al siguiente campo con Enter en selects
    const selects = document.querySelectorAll('select');
    selects.forEach(select => {
        select.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                irSiguienteCampo(this);
            }
        });
    });
    
    // Navegación con Enter en inputs (excepto textarea)
    const inputs = document.querySelectorAll('input:not([type="file"])');
    inputs.forEach(input => {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && this.type !== 'textarea') {
                e.preventDefault();
                irSiguienteCampo(this);
            }
        });
    });
}

/**
 * Ir al siguiente campo en el orden de tabindex
 */
function irSiguienteCampo(campoActual) {
    const tabIndexActual = parseInt(campoActual.getAttribute('tabindex')) || 0;
    const siguienteTabIndex = tabIndexActual + 1;
    
    const siguienteCampo = document.querySelector(`[tabindex="${siguienteTabIndex}"]`);
    if (siguienteCampo) {
        siguienteCampo.focus();
        vibrarSuave();
    }
}

/**
 * Configurar autocompletado mejorado
 */
function configurarMejorCompletado() {
    console.log('🔄 Configurando autocompletado mejorado...');
    
    // Recordar valores frecuentes en localStorage (opcional)
    const camposRecordar = ['equipo', 'concentradora', 'area'];
    
    camposRecordar.forEach(nombreCampo => {
        const campo = document.getElementById(nombreCampo);
        if (!campo) return;
        
        // Cargar valor previo si existe
        const valorPrevio = localStorage.getItem(`ux_${nombreCampo}_frecuente`);
        if (valorPrevio && !campo.value) {
            // No autocompletar automáticamente, pero mostrar sugerencia
            campo.placeholder = `Ej: ${valorPrevio}`;
        }
        
        // Guardar valor cuando se cambia
        campo.addEventListener('change', function() {
            if (this.value.trim()) {
                localStorage.setItem(`ux_${nombreCampo}_frecuente`, this.value);
            }
        });
    });
}

/**
 * Utilidades
 */
function esIOS() {
    return /iPad|iPhone|iPod/.test(navigator.userAgent);
}

function esAndroid() {
    return /Android/.test(navigator.userAgent);
}

/**
 * Añadir estilos CSS dinámicos para UX
 */
function añadirEstilosUX() {
    const estilos = document.createElement('style');
    estilos.textContent = `
        /* Estilos para feedback visual */
        .campo-focus {
            border-color: #667eea !important;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.25) !important;
            transform: scale(1.02);
            transition: all 0.2s ease;
        }
        
        .campo-valido {
            border-color: #28a745 !important;
            background-color: rgba(40, 167, 69, 0.05) !important;
        }
        
        .campo-error {
            border-color: #dc3545 !important;
            background-color: rgba(220, 53, 69, 0.05) !important;
            animation: shake-error 0.3s ease-in-out;
        }
        
        @keyframes shake-error {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-3px); }
            75% { transform: translateX(3px); }
        }
        
        /* Mejoras para dispositivos táctiles */
        .touch-device input,
        .touch-device select,
        .touch-device textarea {
            min-height: 44px !important;
            padding: 12px !important;
        }
        
        .touch-device .btn {
            min-height: 48px !important;
            padding: 12px 20px !important;
        }
        
        /* Indicadores de campo */
        .form-group {
            position: relative;
        }
        
        .campo-indicador {
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-50%) scale(0.8); }
            to { opacity: 1; transform: translateY(-50%) scale(1); }
        }
        
        /* Mejor contraste en focus para accesibilidad */
        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid #667eea;
            outline-offset: 2px;
        }
        
        /* Optimizaciones para pantallas pequeñas */
        @media (max-width: 480px) {
            .form-row {
                flex-direction: column;
            }
            
            .form-group {
                margin-bottom: 1rem;
            }
            
            .touch-device input,
            .touch-device select,
            .touch-device textarea {
                font-size: 16px !important; /* Prevenir zoom en iOS */
            }
        }
    `;
    
    document.head.appendChild(estilos);
    console.log('🎨 Estilos UX aplicados');
}

/**
 * Configurar gestos táctiles adicionales
 */
function configurarGestosTactiles() {
    // Doble tap para limpiar campo
    const inputs = document.querySelectorAll('input[type="text"], textarea');
    
    inputs.forEach(input => {
        let ultimoTap = 0;
        
        input.addEventListener('touchstart', function(e) {
            const ahoraTime = new Date().getTime();
            const tiempoEntreTaps = ahoraTime - ultimoTap;
            
            if (tiempoEntreTaps < 300 && tiempoEntreTaps > 0) {
                // Doble tap detectado
                if (confirm('¿Limpiar este campo?')) {
                    this.value = '';
                    this.focus();
                    vibrarSuave();
                }
                e.preventDefault();
            }
            
            ultimoTap = ahoraTime;
        });
    });
    
    console.log('👆 Gestos táctiles configurados');
}

/**
 * Mostrar progreso de completado del formulario
 */
function mostrarProgresoFormulario() {
    const camposRequeridos = document.querySelectorAll('[required]');
    let camposCompletos = 0;
    
    camposRequeridos.forEach(campo => {
        if (campo.value.trim() && campo.checkValidity()) {
            camposCompletos++;
        }
    });
    
    const progreso = Math.round((camposCompletos / camposRequeridos.length) * 100);
    
    // Crear o actualizar barra de progreso
    let barraProgreso = document.querySelector('.barra-progreso-formulario');
    if (!barraProgreso) {
        barraProgreso = document.createElement('div');
        barraProgreso.className = 'barra-progreso-formulario';
        barraProgreso.innerHTML = `
            <div class="progreso-contenido">
                <span class="progreso-texto">Completado: <strong>0%</strong></span>
                <div class="progreso-barra">
                    <div class="progreso-relleno"></div>
                </div>
            </div>
        `;
        
        // Insertar después del título
        const header = document.querySelector('.header');
        if (header) {
            header.insertAdjacentElement('afterend', barraProgreso);
        }
        
        // Añadir estilos para la barra
        const estilosProgreso = document.createElement('style');
        estilosProgreso.textContent = `
            .barra-progreso-formulario {
                background: rgba(255, 255, 255, 0.95);
                padding: 1rem;
                border-radius: 10px;
                margin: 1rem 0;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            }
            
            .progreso-contenido {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .progreso-texto {
                font-size: 0.9rem;
                color: #666;
            }
            
            .progreso-barra {
                height: 8px;
                background: #e9ecef;
                border-radius: 4px;
                overflow: hidden;
            }
            
            .progreso-relleno {
                height: 100%;
                background: linear-gradient(90deg, #667eea, #764ba2);
                border-radius: 4px;
                transition: width 0.3s ease;
                width: 0%;
            }
        `;
        document.head.appendChild(estilosProgreso);
    }
    
    // Actualizar progreso
    const textoProgreso = barraProgreso.querySelector('.progreso-texto strong');
    const barraRelleno = barraProgreso.querySelector('.progreso-relleno');
    
    if (textoProgreso) textoProgreso.textContent = `${progreso}%`;
    if (barraRelleno) barraRelleno.style.width = `${progreso}%`;
    
    // Vibrar cuando se complete un campo nuevo
    if (progreso > parseInt(barraProgreso.dataset.progresoAnterior || 0)) {
        vibrarSuave();
    }
    
    barraProgreso.dataset.progresoAnterior = progreso;
}

/**
 * Configurar actualización automática de progreso
 */
function configurarProgresoAutomatico() {
    const camposRequeridos = document.querySelectorAll('[required]');
    
    camposRequeridos.forEach(campo => {
        campo.addEventListener('input', mostrarProgresoFormulario);
        campo.addEventListener('change', mostrarProgresoFormulario);
    });
    
    // Mostrar progreso inicial
    setTimeout(mostrarProgresoFormulario, 500);
}

/**
 * Configurar sugerencias contextuales
 */
function configurarSugerenciasContextuales() {
    // Sugerencia para tipo de trabajo basado en actividad
    const actividad = document.getElementById('actividad');
    const tipoTrabajo = document.getElementById('tipoTrabajo');
    
    if (actividad && tipoTrabajo) {
        actividad.addEventListener('input', function() {
            const texto = this.value.toLowerCase();
            
            // Sugerir tipo de trabajo basado en palabras clave
            if (texto.includes('armar') || texto.includes('instalar') || texto.includes('montar')) {
                if (!tipoTrabajo.value) {
                    tipoTrabajo.value = 'ARMADO DE ANDAMIO';
                    mostrarNotificacionSugerencia('Se sugirió "ARMADO DE ANDAMIO" basado en la actividad');
                }
            } else if (texto.includes('desarmar') || texto.includes('retirar') || texto.includes('quitar')) {
                if (!tipoTrabajo.value) {
                    tipoTrabajo.value = 'DESARMADO DE ANDAMIO';
                    mostrarNotificacionSugerencia('Se sugirió "DESARMADO DE ANDAMIO" basado en la actividad');
                }
            }
        });
    }
}

/**
 * Mostrar notificación de sugerencia
 */
function mostrarNotificacionSugerencia(mensaje) {
    const notificacion = document.createElement('div');
    notificacion.className = 'notificacion-sugerencia';
    notificacion.textContent = mensaje;
    notificacion.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #17a2b8;
        color: white;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        font-size: 0.9rem;
        z-index: 1000;
        animation: slideIn 0.3s ease;
    `;
    
    // Añadir animación
    const estilosNotificacion = document.createElement('style');
    estilosNotificacion.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(estilosNotificacion);
    
    document.body.appendChild(notificacion);
    
    // Remover después de 3 segundos
    setTimeout(() => {
        notificacion.style.animation = 'slideIn 0.3s ease reverse';
        setTimeout(() => notificacion.remove(), 300);
    }, 3000);
    
    vibrarSuave();
}

// Inicializar todas las funciones cuando se carga el script
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        añadirEstilosUX();
        configurarGestosTactiles();
        configurarProgresoAutomatico();
        configurarSugerenciasContextuales();
    }, 100); // Pequeño delay para asegurar que todo esté cargado
});

console.log('🎯 Mobile UX optimizations loaded successfully!');