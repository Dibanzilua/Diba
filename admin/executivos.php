<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Apenas superadmins podem acessar
if (!isSuperAdmin()) {
    $_SESSION['flash_message'] = "Acesso restrito aos superadmins.";
    $_SESSION['flash_type'] = "danger";
    header('Location:../login.php');
    exit;
}

$mensagem = '';
$erro = '';

// Exclusão de executivo
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $idExcluir = intval($_GET['delete']);

    $stmt = $pdo->prepare("DELETE FROM executivos WHERE id =?");
    $stmt->execute([$idExcluir]);

    $_SESSION['flash_message'] = "Executivo excluído com sucesso.";
    $_SESSION['flash_type'] = "success";
    header("Location: executivo.php");
    exit;
}

// Obter lista de executivos com criador
$sql = "
    SELECT e.id, e.nome, e.email, e.data_criacao, criador.nome AS criado_por
    FROM executivos e
    LEFT JOIN executivos criador ON e.criado_por = criador.id
    ORDER BY e.nome
";
$executivos = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Executivos";
require_once 'header.php';
?>

<div class="container">
    <h1 class="my-4"><i class="fas fa-user-tie me-2"></i>Gestão de Executivos</h1>

    <?php if ($mensagem):?>
        <div class="alert alert-success"><?= htmlspecialchars($mensagem)?></div>
    <?php endif;?>

    <?php if ($erro):?>
        <div class="alert alert-danger"><?= htmlspecialchars($erro)?></div>
    <?php endif;?>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (empty($executivos)):?>
                <div class="alert alert-info">Nenhum executivo cadastrado.</div>
            <?php else:?>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Cadastrado por</th>
                                <th>Data de Cadastro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($executivos as $exec):?>
                                <tr>
                                    <td><i class="fas fa-user me-1 text-primary"></i><?= htmlspecialchars($exec['nome'])?></td>
                                    <td><?= htmlspecialchars($exec['email'])?></td>
                                    <td><?= htmlspecialchars($exec['criado_por']?? '—')?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($exec['data_criacao']))?></td>
                                    <td>
                                        <a href="cadastrar-executivo.php?editar=<?= $exec['id']?>"
                                           class="btn btn-sm btn-outline-primary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?= $exec['id']?>"
                                           class="btn btn-sm btn-outline-danger ms-1"
                                           onclick="return confirm('Excluir este executivo?');" title="Excluir">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach;?>
                        </tbody>
                     </table>
                </div>
            <?php endif;?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php';?>