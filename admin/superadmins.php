<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

$busca = $_GET['busca']?? '';
$dataInicio = $_GET['data_inicio']?? '';
$dataFim = $_GET['data_fim']?? '';

if (!isSuperAdmin()) {
    $_SESSION['flash_message'] = "Acesso restrito aos superadmins.";
    $_SESSION['flash_type'] = "danger";
    header('Location: index.php');
    exit;
}

// Exclusão de superadmin
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $idExcluir = intval($_GET['delete']);

    // Verifica se o ID existe na tabela super_admins
    $stmt = $pdo->prepare("SELECT id FROM super_admins WHERE id =?");
    $stmt->execute([$idExcluir]);
    $alvoSuper = $stmt->fetch();

    if ($alvoSuper) {
        $stmtDel = $pdo->prepare("DELETE FROM super_admins WHERE id =?");
        $stmtDel->execute([$idExcluir]);

        // Se excluiu a si mesmo, encerra a sessão
        if ($idExcluir === $_SESSION['superadmin_id']) {
            session_destroy();
            header("Location:../login.php");
            exit;
}

        $_SESSION['flash_message'] = "Superadmin excluído com sucesso.";
        $_SESSION['flash_type'] = "success";
        header("Location: superadmins.php");
        exit;
}

    // Verifica se o ID existe na tabela executivos
    $stmt = $pdo->prepare("SELECT id FROM executivos WHERE id =?");
    $stmt->execute([$idExcluir]);
    $alvoExec = $stmt->fetch();

    if ($alvoExec) {
        $stmtDel = $pdo->prepare("DELETE FROM executivos WHERE id =?");
        $stmtDel->execute([$idExcluir]);

        $_SESSION['flash_message'] = "Executivo excluído com sucesso.";
        $_SESSION['flash_type'] = "success";
        header("Location: superadmins.php");
        exit;
}

    $_SESSION['flash_message'] = "Usuário não encontrado.";
    $_SESSION['flash_type'] = "danger";
    header("Location: superadmins.php");
    exit;
}


// Consulta de superadmins
$sql = "
    SELECT sa.id, sa.nome, sa.email, sa.data_criacao, criador.nome AS criado_por
    FROM super_admins sa
    LEFT JOIN super_admins criador ON sa.criado_por = criador.id
    ORDER BY sa.data_criacao DESC
";
$lista = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Superadmins";
require_once 'header.php';
?>

<h2 class="mb-4 text-center"><i class="fas fa-user-shield me-2"></i>Administradores +</h2>

<div class="row">
    <details style="text-align: center;">Gestores da plataforma com acesso total, podendo remover e adicionar novos gestores</details>
    <?php foreach ($lista as $sa):?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="card-title text-primary">
                        <i class="fas fa-user-shield me-2"></i><?= htmlspecialchars($sa['nome'])?>
                    </h5>
                    <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($sa['email'])?></p>
                    <p class="mb-1"><strong>Cadastrado por:</strong> <?= htmlspecialchars($sa['criado_por']?? '—')?></p>
                    <p class="mb-3"><strong>Data:</strong> <?= date('d/m/Y H:i', strtotime($sa['data_criacao']))?></p>

                    <?php if ($sa['id']!== $_SESSION['superadmin_id']):?>
                        <a href="?delete=<?= $sa['id']?>" class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Tem certeza que deseja excluir este superadmin?');">
                           <i class="fas fa-trash-alt me-1"></i>Excluir
                        </a>
                    <?php else:?>
                        <span class="badge bg-secondary">Você</span>
                    <?php endif;?>
                </div>
            </div>
        </div>
        <hr style="border: 3px solid black;">
    <?php endforeach;?>
</div>
<h3 class="mt-5 mb-3" style="text-align: center;"><i class="fas fa-user-tie me-2"></i>Executivos</h3>
<div class="row">
        <details style="text-align: center;">Gestores da plataforma com acesso restrito, não podendo remover e adicionar novos gestores.</details>
    <?php
    $execs = $pdo->query("
        SELECT e.id, e.nome, e.email, e.data_criacao, criador.nome AS criado_por
        FROM executivos e
        LEFT JOIN executivos criador ON e.criado_por = criador.id
        ORDER BY e.data_criacao DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($execs as $e):
?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card border border-secondary shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title text-secondary">
                        <i class="fas fa-user-tie me-2"></i><?= htmlspecialchars($e['nome'])?>
                    </h5>
                    <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($e['email'])?></p>
                    <p class="mb-1"><strong>Cadastrado por:</strong> <?= htmlspecialchars($e['criado_por']?? '—')?></p>
                    <p class="mb-3"><strong>Data:</strong> <?= date('d/m/Y H:i', strtotime($e['data_criacao']))?></p>

                    <a href="?delete=<?= $e['id']?>" class="btn btn-sm btn-outline-danger"
                       onclick="return confirm('Excluir este executivo?');">
                       <i class="fas fa-trash-alt me-1"></i>Excluir
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach;?>
</div>
<?php require_once '../includes/footer.php';?>

