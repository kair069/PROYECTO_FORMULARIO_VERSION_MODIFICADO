<?php
// auth.php - Sistema de autenticación y control de sesiones

session_start();

function verificarLogin() {
    if (!isset($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
    
    // Verificar si la sesión no ha expirado (24 horas)
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 86400) {
        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }
    
    // Actualizar tiempo de actividad
    $_SESSION['last_activity'] = time();
}

function verificarAdmin() {
    verificarLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: index.php');
        exit;
    }
}

function getNombreUsuario() {
    return $_SESSION['nombre'] ?? 'Usuario';
}

function getRolUsuario() {
    return $_SESSION['role'] ?? 'trabajador';
}

function esAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Manejar logout
if (isset($_GET['logout'])) {
    logout();
}

function mostrarHeaderNavegacion() {
    $nombre = getNombreUsuario();
    $role = getRolUsuario();
    $esAdmin = esAdmin();
    
    echo '
    <header class="header-navigation">
        <div class="user-info">
            <div class="user-avatar">
                👤
            </div>
            <div class="user-details">
                <div class="user-greeting">Bienvenido,</div>
                <div class="user-name">' . htmlspecialchars($nombre) . '</div>
            </div>
        </div>
        
        <!-- Botones desktop -->
        <nav class="nav-buttons">';
    
    // Mostrar botón de reportes solo si es admin
    if ($esAdmin) {
        echo '
            <a href="reportes.php" class="nav-btn admin">
                <span class="nav-btn-icon">📊</span>
                <span>Reportes</span>
            </a>';
    }
    
    echo '
            <a href="index.php" class="nav-btn new-record">
                <span class="nav-btn-icon">📝</span>
                <span>Nuevo Registro</span>
            </a>
            <a href="?logout=1" class="nav-btn" style="background: rgba(239, 68, 68, 0.2); border-color: rgba(239, 68, 68, 0.3);">
                <span class="nav-btn-icon">🚪</span>
                <span>Cerrar Sesión</span>
            </a>
        </nav>
        
        <!-- Botón menú móvil -->
        <button class="mobile-menu-toggle" aria-label="Abrir menú de navegación">
            <span>☰</span>
        </button>
        
        <!-- Menú móvil -->
        <nav class="mobile-nav-menu">
            <a href="index.php" class="mobile-nav-item">
                <span class="nav-btn-icon">📝</span>
                <span>Nuevo Registro</span>
            </a>';
    
    // Mostrar opción de reportes en menú móvil solo si es admin
    if ($esAdmin) {
        echo '
            <a href="reportes.php" class="mobile-nav-item">
                <span class="nav-btn-icon">📊</span>
                <span>Reportes</span>
            </a>';
    }
    
    echo '
            <div class="mobile-nav-divider"></div>
            <a href="?logout=1" class="mobile-nav-item logout-btn" style="color: #ef4444 !important;">
                <span class="nav-btn-icon">🚪</span>
                <span>Cerrar Sesión</span>
            </a>
        </nav>
    </header>
    
    <!-- Overlay para cerrar menú móvil -->
    <div class="mobile-menu-overlay"></div>';
}
?>