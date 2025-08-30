<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isSuperAdmin()) {
    $_SESSION['flash_message'] = "Acesso restrito aos superadmins.";
    $_SESSION['flash_type'] = "danger";
    header('Location:../login.php');
    exit;
}

$mensagem = '';
$erro = '';

// Criar novo departamento
// Departamento pode ser também outras unidades da mesma instituição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar'])) {
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);
    
    if (empty($nome)) {
        $erro = 'O nome do departamento é obrigatório';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO departamentos (nome, descricao) VALUES (?, ?)");
            $stmt->execute([$nome, $descricao]);
            $mensagem = 'Departamento criado com sucesso!';
        } catch (PDOException $e) {
            $erro = 'Erro ao criar departamento: ' . ($e->getCode() == 23000 ? 'Já existe um departamento com este nome' : $e->getMessage());
        }
    }
}

// Editar departamento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);
    
    if (empty($nome)) {
        $erro = 'O nome do departamento é obrigatório';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE departamentos SET nome = ?, descricao = ? WHERE id = ?");
            $stmt->execute([$nome, $descricao, $id]);
            $mensagem = 'Departamento atualizado com sucesso!';
        } catch (PDOException $e) {
            $erro = 'Erro ao atualizar departamento: ' . ($e->getCode() == 23000 ? 'Já existe um departamento com este nome' : $e->getMessage());
        }
    }
}

// Excluir departamento
if (isset($_GET['excluir'])) {
    $id = intval($_GET['excluir']);
    
    try {
        // Verificar se existem denúncias vinculadas
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM denuncias WHERE departamento_id = ?");
        $stmt->execute([$id]);
        $temDenuncias = $stmt->fetchColumn() > 0;
        
        if ($temDenuncias) {
            $erro = 'Não é possível excluir este departamento pois existem denúncias vinculadas a ele.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM departamentos WHERE id = ?");
            $stmt->execute([$id]);
            $mensagem = 'Departamento excluído com sucesso!';
        }
    } catch (PDOException $e) {
        $erro = 'Erro ao excluir departamento: ' . $e->getMessage();
    }
}

// Obter lista de departamentos
$departamentos = $pdo->query("SELECT * FROM departamentos ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div class="container">
    <h1 class="my-4">Gestão de Departamentos</h1>
    
    <?php if ($mensagem): ?>
        <div class="alert alert-success"><?= $mensagem ?></div>
    <?php endif; ?>
    
    <?php if ($erro): ?>
        <div class="alert alert-danger"><?= $erro ?></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= isset($_GET['editar']) ? 'Editar' : 'Criar' ?> Departamento</h5>
                </div>
                <div class="card-body">
                    <?php
                    $departamento = ['id' => '', 'nome' => '', 'descricao' => ''];
                    if (isset($_GET['editar'])) {
                        $id = intval($_GET['editar']);
                        $stmt = $pdo->prepare("SELECT * FROM departamentos WHERE id = ?");
                        $stmt->execute([$id]);
                        $departamento = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    ?>
                    
                    <form method="post">
                        <input type="hidden" name="id" value="<?= $departamento['id'] ?>">
                        
                        <div class="mb-3">
                            <label for="nome" class="form-label">Nome do Departamento*</label>
                            <input type="text" class="form-control" id="nome" name="nome" 
                                   value="<?= htmlspecialchars($departamento['nome']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descricao" class="form-label">Descrição</label>
                            <textarea class="form-control" id="descricao" name="descricao" 
                                      rows="3"><?= htmlspecialchars($departamento['descricao']) ?></textarea>
                        </div>
                        
                        <button type="submit" name="<?= isset($_GET['editar']) ? 'editar' : 'criar' ?>" 
                                class="btn btn-primary">
                            <?= isset($_GET['editar']) ? 'Atualizar' : 'Criar' ?> Departamento
                        </button>
                        
                        <?php if (isset($_GET['editar'])): ?>
                            <a href="departamentos.php" class="btn btn-secondary">Cancelar</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Departamentos Existentes</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($departamentos)): ?>
                        <div class="alert alert-info">Nenhum departamento cadastrado.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Criado em</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($departamentos as $depto): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($depto['nome']) ?></td>
                                            <td><?= date('d/m/Y H:i', strtotime($depto['criado_em'])) ?></td>
                                            <td>
                                                <a href="departamentos.php?editar=<?= $depto['id'] ?>" 
                                                   class="btn btn-sm btn-primary" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="departamentos.php?excluir=<?= $depto['id'] ?>" 
                                                   class="btn btn-sm btn-danger" title="Excluir"
                                                   onclick="return confirm('Tem certeza que deseja excluir este departamento?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>