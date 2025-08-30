<?php
session_start();

// Verifica se é superadmin
if (!isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo']!== 'superadmin') {
    $_SESSION['flash_message'] = "Acesso negado. consulte o seu administrador da plataforma.";
    $_SESSION['flash_type'] = "danger";
    header("Location:../login.php");
    exit;
}
if ($_SESSION['usuario_tipo']!== 'superadmin') {
    die("Acesso não autorizado.");
}

// Conexão autônoma com a base de dados
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bsd');

$msg = '';
$alert_type = 'info'; // Tipo padrão de alerta

try {
    // Conexão PDO
    $conn = new PDO("mysql:host=". DB_HOST. ";dbname=". DB_NAME. ";charset=utf8mb4", DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Processa o formulário
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $senha_raw = $_POST['senha'];

        // Validações básicas
        if (empty($nome) || empty($email) || empty($senha_raw)) {
            $msg = 'Todos os campos são obrigatórios.';
            $alert_type = 'danger';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'E-mail inválido.';
            $alert_type = 'danger';
        } else {
            // Verifica se já existe
            $stmtCheck = $conn->prepare("SELECT id FROM super_admins WHERE email = ?");
            $stmtCheck->execute([$email]);

            if ($stmtCheck->fetch()) {
                $msg = 'Este e-mail já está registrado.';
                $alert_type = 'danger';
            } else {
                $senha = password_hash($senha_raw, PASSWORD_DEFAULT);
                $criado_por = $_SESSION['superadmin_id'] ?? null;

                $stmt = $conn->prepare("INSERT INTO super_admins (nome, email, senha, criado_por) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nome, $email, $senha, $criado_por]);

                $msg = 'Superadmin registrado com sucesso!';
                $alert_type = 'success';
                
                // Limpa os campos do formulário após sucesso
                $_POST['nome'] = '';
                $_POST['email'] = '';
                $_POST['senha'] = '';
            }
        }
    }
} catch (PDOException $e) {
    $msg = 'Erro ao registrar: '. $e->getMessage();
    $alert_type = 'danger';
}
$pageTitle='Cadastro VIP';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Administrador VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #6f42c1;
            --accent-color: #36b9cc;
            --light-bg: #f8f9fc;
            --dark-text: #5a5c69;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
            --warning-color: #f6c23e;
            --border-radius: 10px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark-text);
            padding-bottom: 2rem;
        }
        
        .admin-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-top: 2rem;
            transition: transform 0.3s ease;
        }
        
        .admin-card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 1.5rem;
            text-align: center;
            border-bottom: none;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-text);
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            border-radius: 6px;
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.15);
        }
        
        .input-icon {
            position: relative;
        }
        
        .input-icon i {
            position: absolute;
            left: 12px;
            top: 12px;
            color: #b7b9cc;
        }
        
        .input-icon input {
            padding-left: 40px;
        }
        
        .btn-primary {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background: linear-gradient(to right, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }
        
        .btn-back {
            background: linear-gradient(to right, #a0cbf1ff, #5a6268);
            color: white;
            border: none;
            padding: 0.6rem 1.2rem;
            font-weight: 600;
            border-radius: 6px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            margin-bottom: 1.5rem;
            text-decoration: none;
        }
        
        .btn-back:hover {
            background: linear-gradient(to right, #5a6268, #6c757d);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            color: white;
        }
        
        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--box-shadow);
        }
        
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid var(--accent-color);
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success-color);
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger-color);
        }
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border-left: 4px solid var(--warning-color);
        }
        
        .page-title {
            color: var(--dark-text);
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-align: center;
        }
        
        .page-subtitle {
            color: #858796;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .brand-logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .brand-logo i {
            font-size: 3rem;
            color: var(--primary-color);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 1.5rem;
        }
        
        .button-group .btn {
            flex: 1;
        }
        
        @media (max-width: 768px) {
            .admin-card {
                margin: 1rem;
            }
            
            .card-body {
                padding: 1.5rem;
            }
            
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <a href="javascript:history.back()" class="btn-back">
                    <i class="fas fa-arrow-left me-2"></i>Voltar
                </a>
                
                <div class="brand-logo">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h1 class="page-title">Sistema Administrativo</h1>
                <p class="page-subtitle">Registrar novo administrador VIP</p>
                
                <div class="admin-card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-user-cog me-2"></i>Criar Superadmin</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($msg)): ?>
                            <div class="alert alert-<?php echo $alert_type; ?>">
                                <i class="fas <?php 
                                    echo $alert_type == 'success' ? 'fa-check-circle' : 
                                         ($alert_type == 'danger' ? 'fa-exclamation-circle' : 
                                         ($alert_type == 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle')); 
                                ?> me-2"></i>
                                <?= htmlspecialchars($msg) ?>
                            </div>
                        <?php endif; ?>

                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label">Nome Completo</label>
                                <div class="input-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" name="nome" class="form-control" placeholder="Digite o nome completo" 
                                           value="<?php echo isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">E-mail</label>
                                <div class="input-icon">
                                    <i class="fas fa-envelope"></i>
                                    <input type="email" name="email" class="form-control" placeholder="Digite o e-mail" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Senha</label>
                                <div class="input-icon">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" name="senha" class="form-control" placeholder="Crie uma senha segura" required>
                                </div>
                                <div class="form-text">Use pelo menos 8 caracteres, incluindo letras e números.</div>
                            </div>

                            <div class="button-group">
                                <a href="javascript:history.back()" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-user-plus me-2"></i>Registrar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <p class="text-muted">© <?php echo date('Y'); ?> Sistema Administrativo. Todos os direitos reservados.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>