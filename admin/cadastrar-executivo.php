 <?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Estabelecendo que apenas superadmins podem acessar
if (!isSuperAdmin()) {
    $_SESSION['flash_message'] = "Apenas superadmins podem cadastrar executivos.";
    $_SESSION['flash_type'] = "danger";
    header('Location:../login.php');
    exit;
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);
    $confirmarSenha = trim($_POST['confirmar_senha']);

    if (empty($nome) || empty($email) || empty($senha) || empty($confirmarSenha)) {
        $erro = 'Por favor, preencha todos os campos.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'E-mail inválido.';
} elseif ($senha!== $confirmarSenha) {
        $erro = 'As senhas não coincidem.';
} elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
} else {
        // Verificar se o e-mail já existe, para evitar dubplicidade
        $stmt = $pdo->prepare("SELECT id FROM executivos WHERE email =?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $erro = 'Este e-mail já está em uso.';
} else {
            // Inserir novo executivo
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO executivos (nome, email, senha, criado_por) VALUES (?,?,?,?)");

            if ($stmt->execute([$nome, $email, $senhaHash, $_SESSION['superadmin_id']])) {
                $sucesso = 'Executivo cadastrado com sucesso!';
                $_POST = []; // Limpar o formulário
} else {
                $erro = 'Erro ao cadastrar executivo. Por favor, tente novamente.';
}
}
}
}

$pageTitle = "Cadastrar Executivo";
require_once 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="card-title text-center mb-4"><i class="fas fa-user-plus me-2"></i>Cadastrar Novo Executivo</h2>

                <?php if ($erro):?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erro)?></div>
                <?php elseif ($sucesso):?>
                    <div class="alert alert-success"><?= htmlspecialchars($sucesso)?></div>
                <?php endif;?>

                <form method="post">
                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome Completo</label>
                        <input type="text" class="form-control" id="nome" name="nome"
                               value="<?= htmlspecialchars($_POST['nome']?? '')?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= htmlspecialchars($_POST['email']?? '')?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha</label>
                        <input type="password" class="form-control" id="senha" name="senha" required>
                    </div>

                    <div class="mb-3">
                        <label for="confirmar_senha" class="form-label">Confirmar Senha</label>
                        <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" required>
                    </div>

                    <div class="d-grid">
                     <button type="submit" class="btn btn-primary">Cadastrar Executivo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php';?>
```