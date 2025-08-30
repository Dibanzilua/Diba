<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isExecutivo()) {
    $_SESSION['flash_message'] = "Acesso restrito aos executivos.";
    $_SESSION['flash_type'] = "danger";
    header('Location:../login.php');
    exit;
}

// Estatísticas globais
$totalDenuncias = $pdo->query("SELECT COUNT(*) FROM denuncias")->fetchColumn();
$totalResolvidas = $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status = 'resolvido'")->fetchColumn();
$totalPendentes = $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status!= 'resolvido'")->fetchColumn();
$totalExecutivos = $pdo->query("SELECT COUNT(*) FROM executivos")->fetchColumn();

$pageTitle = "Painel Executivo";
require_once 'header.php';
?>

<h1 class="mb-4"><i class="fas fa-chart-bar me-2"></i>Painel Executivo</h1>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-primary shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-file-alt me-2"></i>Total de Denúncias</h5>
                <p class="display-6"><?= $totalDenuncias?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-check-circle me-2"></i>Resolvidas</h5>
                <p class="display-6"><?= $totalResolvidas?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-hourglass-half me-2"></i>Pendentes</h5>
                <p class="display-6"><?= $totalPendentes?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-secondary shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-user-tie me-2"></i>Executivos</h5>
                <p class="display-6"><?= $totalExecutivos?></p>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title"><i class="fas fa-eye me-2"></i>Visualizar Denúncias</h5>
        <p class="card-text">Você pode acessar todas as denúncias públicas e privadas disponíveis.</p>
        <a href="denuncias.php" class="btn btn-outline-primary">Ver Denúncias</a>
    </div>
</div>

<?php require_once '../includes/footer.php';?>

