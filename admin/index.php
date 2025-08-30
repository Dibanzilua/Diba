<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}
// Total de executivos
$totalExecutivos = $pdo->query("SELECT COUNT(*) FROM executivos")->fetchColumn();

// Total de superadmins
$totalSuperadmins = $pdo->query("SELECT COUNT(*) FROM super_admins")->fetchColumn();

// Lista de executivos com criador
$sqlExecutivos = "
    SELECT e.id, e.nome, e.email, e.data_criacao, criador.nome AS criado_por
    FROM executivos e
    LEFT JOIN executivos criador ON e.criado_por = criador.id
    ORDER BY e.data_criacao DESC
";
$listaExecutivos = $pdo->query($sqlExecutivos)->fetchAll(PDO::FETCH_ASSOC);

// Lista de superadmins com criador
$sqlSuperadmins = "
    SELECT sa.id, sa.nome, sa.email, sa.data_criacao, criador.nome AS criado_por
    FROM super_admins sa
    LEFT JOIN super_admins criador ON sa.criado_por = criador.id
    ORDER BY sa.data_criacao DESC
";
$listaSuperadmins = $pdo->query($sqlSuperadmins)->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div class="container">
    <h1 class="my-4">Área do Executivo</h1>
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Denúncias Totais</h5>
                    <p class="card-text display-6">
                        <?= $pdo->query("SELECT COUNT(*) FROM denuncias")->fetchColumn() ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Denúncias Privadas</h5>
                    <p class="card-text display-6">
                        <?= $pdo->query("SELECT COUNT(*) FROM denuncias WHERE visibilidade = 'executivo'")->fetchColumn() ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title" style="text-align: center;">Denúncias Resolvidas</h5>
                    <p class="card-text display-6">
                        <?=
                $totalResolvidas = $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status = 'resolvido'")->fetchColumn();
                        ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Denúncias Pendentes</h5>
                    <p class="card-text display-6">
                        <?=
                $totalPendentes = $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status = 'pendente'")->fetchColumn();
                        ?>
                    </p>
                </div>
            </div>
        </div>
         <div class="col-md-4 mb-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Denúncias em andamento</h5>
                    <p class="card-text display-6">
                        <?=
                $totalAndamento= $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status = 'em_andamento'")->fetchColumn();
                         ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
    <div class="card text-white bg-dark">
        <div class="card-body">
            <h5 class="card-title">Executivos</h5>
            <p class="card-text display-6"><?= $totalExecutivos?></p>
        </div>
    </div>
</div>

<div class="col-md-4 mb-4">
    <div class="card text-white bg-secondary">
        <div class="card-body">
            <h5 class="card-title">Administradores +</h5>
            <p class="card-text display-6"><?= $totalSuperadmins?></p>
        </div>
    </div>
</div>
    </div>
    <hr style="border: 3px solid black">
    <h4 class="card-title" style="padding: 5px; text-align: center; margin-bottom: 5px;">Funcões extras</h4>
    <div class="d-grid gap-2 d-md-flex justify-content-md-start mb-4">
        <a href="denuncias.php" class="btn btn-primary me-md-2">Denúncias</a>
        <a href="departamentos.php" class="btn btn-secondary">Departamentos</a>
    </div>
    


</div>

<?php require_once '../includes/footer.php'; ?>