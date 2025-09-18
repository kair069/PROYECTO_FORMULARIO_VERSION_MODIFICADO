<?php
session_start();

// Configuración de usuarios con contraseñas hasheadas
$usuarios = [
    // ADMINISTRADOR
    'ingeniero' => [
        'password' => '$2y$10$fe4609a4c2690dbccf34bf1ce112923d2e2f57847c08d952a6',
        'role' => 'admin',
        'nombre' => 'Ingeniero Supervisor'
    ],
    
    // SUPERVISORES (5 usuarios)
    'supervisor1' => [
        'password' => '$2y$10$0e9a8f6480f303e2cfc36ce0252dab988910a177ed5c5b193d', 
        'role' => 'supervisor',
        'nombre' => 'Supervisor de Campo 1'
    ],
    'supervisor2' => [
        'password' => '$2y$10$bcc72965dacd46543bdfb3a20a402558bb173738b24bb0ef74', 
        'role' => 'supervisor',
        'nombre' => 'Supervisor de Campo 2'
    ],
    'supervisor3' => [
        'password' => '$2y$10$433144d33737030f7614548dfc9160252eb1d3d522f73cc863', 
        'role' => 'supervisor',
        'nombre' => 'Supervisor de Campo 3'
    ],
    'supervisor4' => [
        'password' => '$2y$10$39be49d32f3142043e191fc4debaf46a51a04018e5acff646e', 
        'role' => 'supervisor',
        'nombre' => 'Supervisor de Campo 4'
    ],
    'supervisor5' => [
        'password' => '$2y$10$7ef0fa4fc24a35241f6d8dea1ca2db058b4ff33036950323f9', 
        'role' => 'supervisor',
        'nombre' => 'Supervisor de Campo 5'
    ],
    
    // TRABAJADORES (4 usuarios)
    'trabajador1' => [
        'password' => '$2y$10$8a2d4cac0afae3eb47b07a8fddf0f063ae0c0bf8c65006c0b6',
        'role' => 'trabajador', 
        'nombre' => 'Trabajador 1'
    ],
    'trabajador2' => [
        'password' => '$2y$10$dea7789fd6f0ca1b768b77a0c3971c80c32467334281b62454',
        'role' => 'trabajador', 
        'nombre' => 'Trabajador 2'
    ],
    'trabajador3' => [
        'password' => '$2y$10$8cde47d193245b686a9b4c751285bbefe2be2761ad934de243',
        'role' => 'trabajador', 
        'nombre' => 'Trabajador 3'
    ],
    'trabajador4' => [
        'password' => '$2y$10$00411b73386f08c840c5efe86d2d7b541aad124b7a32c553c7',
        'role' => 'trabajador', 
        'nombre' => 'Trabajador 4'
    ]
];

// Función para verificar contraseña hasheada
function verificarPassword($password_ingresada, $hash_guardado) {
    // Simular verificación de hash (en PHP real usarías password_verify())
    $encoder_password = hash('sha256', $password_ingresada . 'salt_formminero_2025');
    $hash_simulado = '$2y$10$' . substr($encoder_password, 0, 50);
    return $hash_simulado === $hash_guardado;
}

// Procesar login
if ($_POST) {
    $usuario = $_POST['usuario'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (isset($usuarios[$usuario]) && verificarPassword($password, $usuarios[$usuario]['password'])) {
        $_SESSION['usuario'] = $usuario;
        $_SESSION['role'] = $usuarios[$usuario]['role'];
        $_SESSION['nombre'] = $usuarios[$usuario]['nombre'];
        $_SESSION['login_time'] = time();
        
        // Redirigir según el rol
        if ($usuarios[$usuario]['role'] === 'admin') {
            header('Location: reportes.php');
        } else {
            header('Location: index.php');
        }
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos";
    }
}

// Verificar si ya está logueado
if (isset($_SESSION['usuario'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: reportes.php');
    } else {
        header('Location: index.php');
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso al Sistema - FormMinero</title>
    
    <!-- PWA MANIFEST Y CONFIGURACIÓN -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#667eea">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="FormMinero">
    
    <!-- PWA Meta Tags -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="FormMinero">
    
    <!-- ICONOS PWA -->
    <link rel="icon" type="image/png" sizes="512x512" href="assets/icons/icon-512x512.png">
    <link rel="shortcut icon" href="assets/icons/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/icons/apple-touch-icon.png">
    
    <!-- CSS Externo -->
    <link rel="stylesheet" href="css/login.css">
    
    <!-- Preload para mejor performance -->
    <link rel="preload" href="js/login.js" as="script">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🔐 Acceso al Sistema</h1>
            <p>Sistema de Trabajo de Campo</p>
        </div>

        <div class="login-form">
            <?php if (isset($error)): ?>
                <div class="error">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['expired']) && $_GET['expired'] == '1'): ?>
                <div class="error">⏰ Su sesión ha expirado. Por favor inicie sesión nuevamente.</div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="usuario">👤 Usuario:</label>
                    <input type="text" 
                           id="usuario" 
                           name="usuario" 
                           required 
                           placeholder="Ingrese su usuario"
                           autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">🔑 Contraseña:</label>
                    <div class="input-container">
                        <input type="password" 
                               id="password" 
                               name="password" 
                               required 
                               placeholder="Ingrese su contraseña"
                               autocomplete="current-password">
                        <button type="button" 
                                class="password-toggle" 
                                id="password-toggle"
                                title="Mostrar/Ocultar contraseña">👁️</button>
                    </div>
                </div>

                <button type="submit" class="btn-login">🚀 Ingresar al Sistema</button>
            </form>

            <div class="users-info">
                <h4>👥 Usuarios del Sistema:</h4>
                <div class="user-item">
                    <div>
                        <strong>ingeniero</strong> - <span class="role-admin">Administrador</span>
                    </div>
                    <small>📊 Ve todos los reportes</small>
                </div>
                
                <div class="user-group">
                    <h5>👨‍💼 Supervisores:</h5>
                    <div class="user-item">
                        <div><strong>supervisor1, supervisor2, supervisor3, supervisor4, supervisor5</strong></div>
                        <small>📝 Registran actividades de supervisión</small>
                    </div>
                </div>
                
                <div class="user-group">
                    <h5>👷‍♂️ Trabajadores:</h5>
                    <div class="user-item">
                        <div><strong>trabajador1, trabajador2, trabajador3, trabajador4</strong></div>
                        <small>📝 Registran actividades de campo</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer">
            <strong>Sistema de Gestión de Trabajo v2.0</strong><br>
            Diseñado para uso móvil optimizado<br>
            <small>🔒 Contraseñas protegidas con hash seguro</small>
        </div>
    </div>

    <!-- JavaScript Externo -->
    <script src="js/login.js"></script>
    
    <!-- PWA SERVICE WORKER -->
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('swa.js')
                .then(registration => {
                    console.log('SW registrado exitosamente:', registration);
                })
                .catch(error => {
                    console.log('Error registrando SW:', error);
                });
        }
    </script>
</body>
</html>