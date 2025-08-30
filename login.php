<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    // Redireciona com base no tipo de usuário
    if (isSuperAdmin()) {
        header('Location: admin/index.php');
    } else {
        header('Location: admin/executivo.php');
    }
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);

    if (empty($email) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } else {
        // Tenta login como superadmin
        $stmt = $pdo->prepare("SELECT id, nome, email, senha FROM super_admins WHERE email = ?");
        $stmt->execute([$email]);
        $superadmin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($superadmin && password_verify($senha, $superadmin['senha'])) {
            $_SESSION['superadmin_id'] = $superadmin['id'];
            $_SESSION['superadmin_nome'] = $superadmin['nome'];
            $_SESSION['superadmin_email'] = $superadmin['email'];
            $_SESSION['usuario_tipo'] = 'superadmin';

            header('Location: admin/index.php');
            exit;
        }

        // Tenta login como executivo
        $stmt = $pdo->prepare("SELECT id, nome, email, senha FROM executivos WHERE email = ?");
        $stmt->execute([$email]);
        $executivo = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($executivo && password_verify($senha, $executivo['senha'])) {
            $_SESSION['executivo_id'] = $executivo['id'];
            $_SESSION['executivo_nome'] = $executivo['nome'];
            $_SESSION['executivo_email'] = $executivo['email'];
            $_SESSION['usuario_tipo'] = 'executivo';

            header('Location: admin/executivo.php');
            exit;
        }

        $erro = 'E-mail ou senha incorretos.';
    }
}

require_once 'includes/header.php';
?>

<style>
/* Variáveis CSS para cores e estilos */
:root {
    --primary-color: #4e73df;
    --secondary-color: #6f42c1;
    --success-color: #1cc88a;
    --danger-color: #e74a3b;
    --warning-color: #f6c23e;
    --light-color: #f8f9fc;
    --dark-color: #5a5c69;
    --gradient-start: #4e73df;
    --gradient-end: #224abe;
    --shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
    --border-radius: 0.35rem;
    --transition: all 0.3s ease;
}

/* Estilos gerais para a página de login */
.login-page {
    min-height: 100vh;
    background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
}

.login-container {
    width: 100%;
    max-width: 400px;
}

.login-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: var(--transition);
    border: none;
}

.login-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
}

.login-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    padding: 2rem;
    text-align: center;
}

.login-logo {
    width: 80px;
    height: 80px;
    margin-bottom: 1rem;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.1);
}

.login-logo i {
    font-size: 2.5rem;
    color: var(--primary-color);
}

.login-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.login-subtitle {
    font-size: 0.9rem;
    opacity: 0.9;
}

.login-body {
    padding: 2rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    font-weight: 600;
    color: var(--dark-color);
    margin-bottom: 0.5rem;
    display: block;
}

.form-control {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e3e6f0;
    border-radius: var(--border-radius);
    transition: var(--transition);
    font-size: 1rem;
}

.form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    outline: none;
}

.form-control::placeholder {
    color: #b7b9cc;
}

.btn-login {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    border: none;
    padding: 0.75rem 2rem;
    border-radius: var(--border-radius);
    font-weight: 600;
    font-size: 1rem;
    transition: var(--transition);
    width: 100%;
    cursor: pointer;
}

.btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(78, 115, 223, 0.3);
}

.btn-login:active {
    transform: translateY(0);
}

.alert {
    padding: 1rem;
    border-radius: var(--border-radius);
    margin-bottom: 1.5rem;
    border: 1px solid transparent;
}

.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}

.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}

/* Responsividade */
@media (max-width: 576px) {
    .login-page {
        padding: 1rem;
    }
    
    .login-card {
        margin: 1rem;
    }
    
    .login-header {
        padding: 1.5rem;
    }
    
    .login-body {
        padding: 1.5rem;
    }
}

/* Animações */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.login-card {
    animation: fadeIn 0.6s ease-out;
}

/* Efeitos de foco melhorados */
.form-control:focus {
    transform: scale(1.02);
}

/* Loading state */
.btn-loading {
    position: relative;
    color: transparent;
}

.btn-loading::after {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    top: 50%;
    left: 50%;
    margin: -10px 0 0 -10px;
    border: 2px solid transparent;
    border-top-color: white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Links adicionais (caso queira adicionar no futuro) */
.login-links {
    text-align: center;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e3e6f0;
}

.login-links a {
    color: var(--primary-color);
    text-decoration: none;
    transition: var(--transition);
}

.login-links a:hover {
    color: var(--secondary-color);
    text-decoration: underline;
}

/* Dark mode support */
@media (prefers-color-scheme: dark) {
    .login-card {
        background: #2d3748;
        color: white;
    }
    
    .form-control {
        background-color: #4a5568;
        border-color: #718096;
        color: white;
    }
    
    .form-control::placeholder {
        color: #a0aec0;
    }
    
    .form-label {
        color: #e2e8f0;
    }
}
</style>

<div class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h1 class="login-title">Sistema BSD</h1>
                <p class="login-subtitle">Painel Administrativo</p>
            </div>
            
            <div class="login-body">
                <?php if ($erro): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($erro) ?>
                    </div>
                <?php endif; ?>

                <form method="post" id="loginForm">
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope me-2"></i>E-mail
                        </label>
                        <input type="email" class="form-control" id="email" name="email" 
                               placeholder="seu@email.com" required autocomplete="email">
                    </div>

                    <div class="form-group">
                        <label for="senha" class="form-label">
                            <i class="fas fa-lock me-2"></i>Senha
                        </label>
                        <input type="password" class="form-control" id="senha" name="senha" 
                               placeholder="Sua senha" required autocomplete="current-password">
                    </div>

                    <button type="submit" class="btn-login" id="loginButton">
                        <i class="fas fa-sign-in-alt me-2"></i>Entrar
                    </button>
                </form>
                
                <div class="login-links">
                    <small class="text-muted">Sistema de Denúncias © 2024</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const loginButton = document.getElementById('loginButton');
    
    loginForm.addEventListener('submit', function() {
        // Adiciona efeito de loading
        loginButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Entrando...';
        loginButton.classList.add('btn-loading');
        loginButton.disabled = true;
    });
    
    // Foca no campo de email ao carregar a página
    document.getElementById('email').focus();
    
    // Adiciona toggle de visibilidade da senha (opcional)
    const senhaInput = document.getElementById('senha');
    const toggleSenha = document.createElement('span');
    toggleSenha.innerHTML = '<i class="fas fa-eye"></i>';
    toggleSenha.style.position = 'absolute';
    toggleSenha.style.right = '10px';
    toggleSenha.style.top = '50%';
    toggleSenha.style.transform = 'translateY(-50%)';
    toggleSenha.style.cursor = 'pointer';
    toggleSenha.style.color = '#6c757d';
    
    senhaInput.parentElement.style.position = 'relative';
    senhaInput.parentElement.appendChild(toggleSenha);
    
    toggleSenha.addEventListener('click', function() {
        const type = senhaInput.type === 'password' ? 'text' : 'password';
        senhaInput.type = type;
        this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>