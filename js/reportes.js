// js/reportes.js - Sistema de Reportes Mejorado

// Variables globales
let registros = [];
let registrosFiltrados = [];
let paginaActual = 1;
let registrosPorPagina = 10;

// Inicialización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('📊 Reportes cargados, inicializando...');
    
    // Obtener datos pasados desde PHP
    if (window.registrosData) {
        registros = window.registrosData;
        registrosFiltrados = [...registros]; // Copia inicial
        console.log(`📋 ${registros.length} registros cargados`);
    }
    
    inicializarEventListeners();
    inicializarPaginacion();
    inicializarMenuMovil();
});

/**
 * Configura todos los event listeners
 */
function inicializarEventListeners() {
    // Event listeners para cerrar modales con click fuera
    window.addEventListener('click', function(event) {
        const imageModal = document.getElementById('imageModal');
        const detailModal = document.getElementById('detailModal');
        const mobileMenu = document.querySelector('.mobile-nav-menu');
        const menuToggle = document.querySelector('.mobile-menu-toggle');
        const overlay = document.querySelector('.mobile-menu-overlay');
        
        // Cerrar modales
        if (event.target == imageModal) {
            cerrarModal();
        }
        if (event.target == detailModal) {
            cerrarDetalle();
        }
        
        // Cerrar menú móvil
        if (mobileMenu && !mobileMenu.contains(event.target) && 
            menuToggle && !menuToggle.contains(event.target) && 
            mobileMenu.classList.contains('active')) {
            cerrarMenuMovil();
        }
        
        // Cerrar menú con overlay
        if (event.target == overlay) {
            cerrarMenuMovil();
        }
    });

    // Event listener para cerrar modales con ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            cerrarModal();
            cerrarDetalle();
            cerrarMenuMovil();
        }
    });
    
    console.log('✅ Event listeners configurados');
}

// ==========================================
// FUNCIONES DEL MENÚ MÓVIL - NUEVO
// ==========================================

/**
 * Inicializar menú móvil
 */
function inicializarMenuMovil() {
    const menuToggle = document.querySelector('.mobile-menu-toggle');
    const overlay = document.querySelector('.mobile-menu-overlay');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            toggleMobileMenu();
        });
    }
    
    if (overlay) {
        overlay.addEventListener('click', cerrarMenuMovil);
    }
    
    console.log('📱 Menú móvil inicializado');
}

/**
 * Toggle del menú móvil
 */
function toggleMobileMenu() {
    const menu = document.querySelector('.mobile-nav-menu');
    const overlay = document.querySelector('.mobile-menu-overlay');
    const toggle = document.querySelector('.mobile-menu-toggle');
    
    if (menu) {
        const isActive = menu.classList.contains('active');
        
        if (isActive) {
            cerrarMenuMovil();
        } else {
            abrirMenuMovil();
        }
    }
}

/**
 * Abrir menú móvil
 */
function abrirMenuMovil() {
    const menu = document.querySelector('.mobile-nav-menu');
    const overlay = document.querySelector('.mobile-menu-overlay');
    const toggle = document.querySelector('.mobile-menu-toggle');
    
    if (menu) {
        menu.classList.add('active');
        if (overlay) overlay.classList.add('active');
        if (toggle) toggle.classList.add('active');
        
        // Prevenir scroll del body
        document.body.style.overflow = 'hidden';
        
        console.log('📂 Menú móvil abierto');
    }
}

/**
 * Cerrar menú móvil
 */
function cerrarMenuMovil() {
    const menu = document.querySelector('.mobile-nav-menu');
    const overlay = document.querySelector('.mobile-menu-overlay');
    const toggle = document.querySelector('.mobile-menu-toggle');
    
    if (menu) {
        menu.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
        if (toggle) toggle.classList.remove('active');
        
        // Restaurar scroll del body
        document.body.style.overflow = '';
        
        console.log('📁 Menú móvil cerrado');
    }
}

// ==========================================
// SISTEMA DE PAGINACIÓN - NUEVO
// ==========================================

/**
 * Inicializar paginación
 */
function inicializarPaginacion() {
    if (registrosFiltrados.length > registrosPorPagina) {
        crearPaginacion();
        mostrarPagina(1);
    }
    
    console.log(`📄 Paginación inicializada: ${registrosFiltrados.length} registros, ${registrosPorPagina} por página`);
}

/**
 * Crear controles de paginación
 */
function crearPaginacion() {
    const tableWrapper = document.querySelector('.table-wrapper');
    if (!tableWrapper) return;
    
    // Crear contenedor de paginación
    let paginationContainer = document.querySelector('.pagination-container');
    if (!paginationContainer) {
        paginationContainer = document.createElement('div');
        paginationContainer.className = 'pagination-container';
        tableWrapper.parentNode.insertBefore(paginationContainer, tableWrapper.nextSibling);
    }
    
    const totalPaginas = Math.ceil(registrosFiltrados.length / registrosPorPagina);
    
    let html = '<div class="pagination">';
    
    // Información de registros
    const inicio = (paginaActual - 1) * registrosPorPagina + 1;
    const fin = Math.min(paginaActual * registrosPorPagina, registrosFiltrados.length);
    
    html += `<span class="info">Mostrando ${inicio}-${fin} de ${registrosFiltrados.length} registros</span>`;
    
    // Botón anterior
    html += `<button onclick="cambiarPagina(${paginaActual - 1})" ${paginaActual === 1 ? 'disabled' : ''}>‹ Anterior</button>`;
    
    // Números de página (mostrar máximo 5)
    const inicio_pagina = Math.max(1, paginaActual - 2);
    const fin_pagina = Math.min(totalPaginas, paginaActual + 2);
    
    if (inicio_pagina > 1) {
        html += `<button onclick="cambiarPagina(1)">1</button>`;
        if (inicio_pagina > 2) html += '<span>...</span>';
    }
    
    for (let i = inicio_pagina; i <= fin_pagina; i++) {
        html += `<button onclick="cambiarPagina(${i})" class="${i === paginaActual ? 'current' : ''}">${i}</button>`;
    }
    
    if (fin_pagina < totalPaginas) {
        if (fin_pagina < totalPaginas - 1) html += '<span>...</span>';
        html += `<button onclick="cambiarPagina(${totalPaginas})">${totalPaginas}</button>`;
    }
    
    // Botón siguiente
    html += `<button onclick="cambiarPagina(${paginaActual + 1})" ${paginaActual === totalPaginas ? 'disabled' : ''}>Siguiente ›</button>`;
    
    // Selector de registros por página
    html += `
        <select onchange="cambiarRegistrosPorPagina(this.value)" style="margin-left: 1rem; padding: 0.25rem;">
            <option value="10" ${registrosPorPagina === 10 ? 'selected' : ''}>10 por página</option>
            <option value="25" ${registrosPorPagina === 25 ? 'selected' : ''}>25 por página</option>
            <option value="50" ${registrosPorPagina === 50 ? 'selected' : ''}>50 por página</option>
            <option value="100" ${registrosPorPagina === 100 ? 'selected' : ''}>100 por página</option>
        </select>
    `;
    
    html += '</div>';
    
    paginationContainer.innerHTML = html;
}

/**
 * Cambiar página
 */
function cambiarPagina(nuevaPagina) {
    const totalPaginas = Math.ceil(registrosFiltrados.length / registrosPorPagina);
    
    if (nuevaPagina < 1 || nuevaPagina > totalPaginas) return;
    
    paginaActual = nuevaPagina;
    mostrarPagina(paginaActual);
    crearPaginacion();
    
    // Scroll suave hacia la tabla
    document.querySelector('.data-table').scrollIntoView({ 
        behavior: 'smooth', 
        block: 'start' 
    });
    
    console.log(`📄 Cambiado a página ${paginaActual}`);
}

/**
 * Cambiar registros por página
 */
function cambiarRegistrosPorPagina(nuevaCantidad) {
    registrosPorPagina = parseInt(nuevaCantidad);
    paginaActual = 1;
    mostrarPagina(paginaActual);
    crearPaginacion();
    
    console.log(`📄 Cambiado a ${registrosPorPagina} registros por página`);
}

/**
 * Mostrar página específica
 */
function mostrarPagina(pagina) {
    const tbody = document.querySelector('tbody');
    if (!tbody) return;
    
    const inicio = (pagina - 1) * registrosPorPagina;
    const fin = inicio + registrosPorPagina;
    const registrosPagina = registrosFiltrados.slice(inicio, fin);
    
    let html = '';
    
    registrosPagina.forEach((registro, index) => {
        const indiceReal = inicio + index;
        html += `
            <tr>
                <td>${escapeHtml(registro.Fecha)}</td>
                <td>${escapeHtml(registro.Actividad.substring(0, 40))}...</td>
                <td>${escapeHtml(registro.Area || '-')}</td>
                <td>${escapeHtml(registro.Hora_Inicio)} - ${escapeHtml(registro.Hora_Fin)}</td>
                <td>${escapeHtml(registro.Num_Tecnicos)}</td>
                <td><strong>${parseFloat(registro.Horas_Hombre).toFixed(2)}</strong></td>
                <td>${escapeHtml(registro.Supervisor || '-')}</td>
                <td>
                    ${registro.Imagen && registro.Imagen.trim() ? 
                        `<img src="imagenes/${escapeHtml(registro.Imagen)}" 
                             style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; cursor: pointer;"
                             onclick="mostrarImagenGrande('imagenes/${escapeHtml(registro.Imagen)}')"
                             alt="Imagen del trabajo">` : 
                        '<span style="color: #999;">Sin imagen</span>'
                    }
                </td>
                <td>
                    <button onclick="verDetalle(${indiceReal})" class="btn" style="padding: 5px 10px; font-size: 0.8rem; background: #667eea; color: white;">
                        👁️ Ver
                    </button>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
    
    // Actualizar contador en el header
    const tableHeader = document.querySelector('.table-header span');
    if (tableHeader) {
        tableHeader.textContent = `${registrosFiltrados.length} registros encontrados`;
    }
}

// ==========================================
// FUNCIONES ORIGINALES - MANTENIDAS
// ==========================================

/**
 * Mostrar imagen en modal grande
 */
function mostrarImagenGrande(src) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    
    if (modal && modalImg) {
        modal.style.display = 'block';
        modalImg.src = src;
        
        // Añadir clase para animación
        modal.classList.add('modal-open');
        
        console.log('🖼️ Mostrando imagen:', src);
    }
}

/**
 * Cerrar modal de imagen
 */
function cerrarModal() {
    const modal = document.getElementById('imageModal');
    
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('modal-open');
        console.log('❌ Modal de imagen cerrado');
    }
}

/**
 * Mostrar detalle completo de un registro
 */
function verDetalle(index) {
    if (!registrosFiltrados[index]) {
        console.error('❌ Registro no encontrado:', index);
        return;
    }
    
    const registro = registrosFiltrados[index];
    const modal = document.getElementById('detailModal');
    const content = document.getElementById('detailContent');
    
    if (!modal || !content) {
        console.error('❌ Elementos del modal no encontrados');
        return;
    }
    
    console.log('👁️ Mostrando detalle del registro:', index);
    
    // Construir HTML del detalle
    let html = `
        <div class="detail-item">
            <div class="detail-label">📅 Fecha y Semana</div>
            <div class="detail-value">${registro.Fecha} (Semana ${registro.Semana})</div>
        </div>
        
        <div class="detail-item">
            <div class="detail-label">🔧 Actividad</div>
            <div class="detail-value">${registro.Actividad}</div>
        </div>
        
        <div class="detail-item">
            <div class="detail-label">📍 Ubicación</div>
            <div class="detail-value">
                ${buildLocationString(registro)}
            </div>
        </div>
        
        <div class="detail-item">
            <div class="detail-label">⏰ Horario</div>
            <div class="detail-value">${registro.Hora_Inicio} - ${registro.Hora_Fin} (${registro.Tiempo_Total} horas)</div>
        </div>
        
        <div class="detail-item">
            <div class="detail-label">👥 Personal</div>
            <div class="detail-value">
                Técnicos: ${registro.Num_Tecnicos} | Horas Hombre: <strong>${registro.Horas_Hombre}</strong>
                ${registro.Supervisor ? '<br>Supervisor: ' + escapeHtml(registro.Supervisor) : ''}
                ${registro.Personal ? '<br>Personal Involucrado: ' + escapeHtml(registro.Personal) : ''}
            </div>
        </div>
    `;

    // Añadir observaciones si existen
    if (registro.Observaciones && registro.Observaciones.trim()) {
        html += `
            <div class="detail-item">
                <div class="detail-label">📝 Observaciones</div>
                <div class="detail-value">${escapeHtml(registro.Observaciones)}</div>
            </div>
        `;
    }

    // Añadir imagen si existe
    if (registro.Imagen && registro.Imagen.trim()) {
        html += `
            <div class="detail-item">
                <div class="detail-label">📷 Imagen</div>
                <div class="detail-value">
                    <img src="imagenes/${escapeHtml(registro.Imagen)}" 
                         style="max-width: 100%; max-height: 300px; border-radius: 8px; cursor: pointer; box-shadow: 0 4px 8px rgba(0,0,0,0.1);"
                         onclick="mostrarImagenGrande('imagenes/${escapeHtml(registro.Imagen)}')"
                         alt="Imagen del trabajo"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <div style="display: none; color: #999; font-style: italic;">
                        ⚠️ Imagen no disponible
                    </div>
                </div>
            </div>
        `;
    }

    // Insertar contenido y mostrar modal
    content.innerHTML = html;
    modal.style.display = 'block';
    modal.classList.add('modal-open');
}

/**
 * Construir string de ubicación
 */
function buildLocationString(registro) {
    const ubicaciones = [];
    
    if (registro.Concentradora && registro.Concentradora.trim()) {
        ubicaciones.push(`Concentradora: ${escapeHtml(registro.Concentradora)}`);
    }
    
    if (registro.Area && registro.Area.trim()) {
        ubicaciones.push(`Área: ${escapeHtml(registro.Area)}`);
    }
    
    if (registro.Equipo && registro.Equipo.trim()) {
        ubicaciones.push(`Equipo: ${escapeHtml(registro.Equipo)}`);
    }
    
    if (registro.Turno && registro.Turno.trim()) {
        ubicaciones.push(`Turno: ${escapeHtml(registro.Turno)}`);
    }
    
    return ubicaciones.length > 0 ? ubicaciones.join(' | ') : 'No especificado';
}

/**
 * Cerrar modal de detalle
 */
function cerrarDetalle() {
    const modal = document.getElementById('detailModal');
    
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('modal-open');
        console.log('❌ Modal de detalle cerrado');
    }
}

/**
 * Escapar HTML para prevenir XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ==========================================
// FUNCIONES DE UTILIDAD - MANTENIDAS
// ==========================================

/**
 * Función para exportar datos (si se necesita en el futuro)
 */
function exportarDatos(formato) {
    console.log(`📤 Exportando datos en formato: ${formato}`);
    
    if (formato === 'json') {
        const dataStr = JSON.stringify(registrosFiltrados, null, 2);
        const dataBlob = new Blob([dataStr], {type: 'application/json'});
        
        const url = URL.createObjectURL(dataBlob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `reportes_${new Date().toISOString().split('T')[0]}.json`;
        link.click();
        
        URL.revokeObjectURL(url);
        console.log('✅ Datos exportados como JSON');
    }
}

/**
 * Función de utilidad para mostrar notificaciones
 */
function mostrarNotificacion(mensaje, tipo = 'info') {
    console.log(`📢 ${tipo.toUpperCase()}: ${mensaje}`);
    
    // Crear elemento de notificación
    const notificacion = document.createElement('div');
    notificacion.className = `notification ${tipo}`;
    notificacion.innerHTML = `
        <span>${mensaje}</span>
        <button onclick="this.parentElement.remove()">×</button>
    `;
    
    // Añadir estilos si no existen
    if (!document.querySelector('.notification-styles')) {
        const styles = document.createElement('style');
        styles.className = 'notification-styles';
        styles.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transform: translateX(100%);
                transition: transform 0.3s ease;
                max-width: 400px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            .notification.info { background: #3b82f6; }
            .notification.success { background: #10b981; }
            .notification.warning { background: #f59e0b; }
            .notification.error { background: #ef4444; }
            .notification.show { transform: translateX(0); }
            .notification button {
                background: none;
                border: none;
                color: white;
                font-size: 1.2rem;
                cursor: pointer;
                margin-left: 1rem;
                padding: 0;
            }
        `;
        document.head.appendChild(styles);
    }
    
    // Añadir al DOM y mostrar
    document.body.appendChild(notificacion);
    setTimeout(() => notificacion.classList.add('show'), 100);
    
    // Auto-remover después de 5 segundos
    setTimeout(() => {
        notificacion.style.transform = 'translateX(100%)';
        setTimeout(() => notificacion.remove(), 300);
    }, 5000);
}

/**
 * Funciones expuestas globalmente para uso desde HTML
 */
window.mostrarImagenGrande = mostrarImagenGrande;
window.cerrarModal = cerrarModal;
window.verDetalle = verDetalle;
window.cerrarDetalle = cerrarDetalle;
window.toggleMobileMenu = toggleMobileMenu;
window.cambiarPagina = cambiarPagina;
window.cambiarRegistrosPorPagina = cambiarRegistrosPorPagina;
window.exportarDatos = exportarDatos;
window.mostrarNotificacion = mostrarNotificacion;

// Mensaje de carga completada
console.log('✅ Sistema de reportes JavaScript cargado correctamente');
console.log('🎯 Funciones disponibles: menú móvil, paginación, modales');
console.log('📱 Menú móvil: toggleMobileMenu() | 📄 Paginación: cambiarPagina()');

// Auto-ejecutar si hay registros
if (registros && registros.length > 0) {
    console.log(`📊 ${registros.length} registros listos para paginación`);
}