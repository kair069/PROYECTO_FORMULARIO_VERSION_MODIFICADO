// login.js - Scripts del sistema de login

document.addEventListener('DOMContentLoaded', function() {
    
    // Auto-focus en el campo usuario
    const usuarioInput = document.getElementById('usuario');
    if (usuarioInput) {
        usuarioInput.focus();
    }

    // Funcionalidad mostrar/ocultar contraseña
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('password-toggle');
    
    if (passwordToggle && passwordInput) {
        passwordToggle.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Cambiar icono
            this.textContent = type === 'password' ? '👁️' : '🙈';
            
            // Pequeña animación
            this.style.transform = 'translateY(-50%) scale(0.8)';
            setTimeout(() => {
                this.style.transform = 'translateY(-50%) scale(1)';
            }, 150);
        });
    }

    // Prevenir múltiples envíos del formulario
    const loginForm = document.querySelector('form');
    const loginBtn = document.querySelector('.btn-login');
    
    if (loginForm && loginBtn) {
        let formSubmitted = false;
        
        loginForm.addEventListener('submit', function(e) {
            if (formSubmitted) {
                e.preventDefault();
                return false;
            }
            
            formSubmitted = true;
            
            // Deshabilitar botón y cambiar texto
            loginBtn.disabled = true;
            const originalText = loginBtn.innerHTML;
            loginBtn.innerHTML = '⏳ Verificando...';
            
            // Agregar clase de carga
            loginBtn.classList.add('loading');
            
            // Timeout de seguridad - reactivar después de 5 segundos
            setTimeout(() => {
                if (window.location.href.includes('login.php')) {
                    formSubmitted = false;
                    loginBtn.disabled = false;
                    loginBtn.innerHTML = originalText;
                    loginBtn.classList.remove('loading');
                }
            }, 5000);
        });
    }

    // Animación suave para inputs con error
    const errorDiv = document.querySelector('.error');
    if (errorDiv) {
        // Hacer focus en el primer input después del error
        setTimeout(() => {
            if (usuarioInput) usuarioInput.focus();
        }, 500);
    }

    // Efecto de escritura para placeholder
    const inputs = document.querySelectorAll('input[type="text"], input[type="password"]');
    inputs.forEach(input => {
        const originalPlaceholder = input.placeholder;
        
        input.addEventListener('focus', function() {
            if (this.placeholder) {
                this.setAttribute('data-placeholder', this.placeholder);
                this.placeholder = '';
            }
        });
        
        input.addEventListener('blur', function() {
            if (this.getAttribute('data-placeholder') && !this.value) {
                this.placeholder = this.getAttribute('data-placeholder');
            }
        });
    });

    // Validación en tiempo real
    if (usuarioInput) {
        usuarioInput.addEventListener('input', function() {
            const value = this.value.toLowerCase();
            
            // Highlight del usuario correspondiente en la lista
            const userItems = document.querySelectorAll('.user-item');
            userItems.forEach(item => {
                const username = item.querySelector('strong').textContent;
                if (username.includes(value) && value.length > 0) {
                    item.style.background = 'rgba(102, 126, 234, 0.1)';
                    item.style.borderRadius = '8px';
                } else {
                    item.style.background = '';
                    item.style.borderRadius = '';
                }
            });
        });
    }

    // Efecto de escritura en el título (opcional)
    const title = document.querySelector('.login-header h1');
    if (title) {
        const originalText = title.textContent;
        title.textContent = '';
        
        let i = 0;
        const typeWriter = () => {
            if (i < originalText.length) {
                title.textContent += originalText.charAt(i);
                i++;
                setTimeout(typeWriter, 100);
            }
        };
        
        // Iniciar después de la animación de entrada
        setTimeout(typeWriter, 600);
    }

    // Detectar tecla Enter para envío rápido
    document.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && loginForm && !loginBtn.disabled) {
            const activeElement = document.activeElement;
            if (activeElement.tagName === 'INPUT') {
                loginForm.requestSubmit();
            }
        }
    });

    // Recordar último usuario (localStorage)
    if (usuarioInput) {
        const lastUser = localStorage.getItem('last_user');
        if (lastUser && !usuarioInput.value) {
            usuarioInput.value = lastUser;
            // Focus en password si hay usuario guardado
            if (passwordInput) passwordInput.focus();
        }
        
        // Guardar usuario al escribir
        usuarioInput.addEventListener('input', function() {
            if (this.value.length > 2) {
                localStorage.setItem('last_user', this.value);
            }
        });
    }

    // Efecto de carga suave para la página
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.3s ease';
    
    setTimeout(() => {
        document.body.style.opacity = '1';
    }, 100);

    // PWA - Detectar si se puede instalar
    let deferredPrompt;
    
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        
        // Mostrar botón de instalación después del login exitoso
        // (implementar cuando sea necesario)
    });

    // Animación para elementos con delay
    const animatedElements = document.querySelectorAll('.user-item');
    animatedElements.forEach((element, index) => {
        element.style.animationDelay = `${index * 0.1}s`;
        element.style.animation = 'fadeInUp 0.5s ease forwards';
    });

    // CSS para la animación fadeInUp (se puede mover al CSS)
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .loading {
            position: relative;
            overflow: hidden;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: loading 1.5s infinite;
        }
        
        @keyframes loading {
            0% { left: -100%; }
            100% { left: 100%; }
        }
    `;
    document.head.appendChild(style);
});