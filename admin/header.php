<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location:../login.php');
    exit;
}

// Define nome do usuário logado
$nomeUsuario = isSuperAdmin()? $_SESSION['superadmin_nome']: $_SESSION['executivo_nome'];
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Painel administrativo da Plataforma de Denúncias">

    <title><?= isset($pageTitle)? htmlspecialchars($pageTitle). ' | ': ''?>Painel Admin | BSD</title>

    <!-- Favicon -->
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">

    <!-- CSS Principal -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css?v=<?= filemtime('../assets/css/style.css')?>" rel="stylesheet">

    <!-- CSS Específico da Página (opcional) -->
    <?php if (isset($pageSpecificCSS)):?>
        <link rel="stylesheet" href="../assets/css/<?= htmlspecialchars($pageSpecificCSS)?>">
    <?php endif;?>
</head>
<body class="<?= isset($bodyClass)? htmlspecialchars($bodyClass): ''?>">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="fas fa-shield-alt me-2"></i>
                <span>Painel Administrativo</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php'? 'active': ''?>" href="index.php">
                            <i class="fas fa-home me-1"></i> Início
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'denuncias.php'? 'active': ''?>" href="denuncias.php">
                            <i class="fas fa-exclamation-circle me-1"></i> Denúncias
                        </a>
                    </li>
                    <?php if (isSuperAdmin()):?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'executivos.php'? 'active': ''?>" href="executivos.php">
                                <i class="fas fa-users-cog me-1"></i> Executivos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'superadmins.php'? 'active': ''?>" href="superadmins.php">
                                <i class="fas fa-user-shield me-1"></i> Administradores +
                            </a>
                        </li>
                    <?php endif;?>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                           <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($nomeUsuario)?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="index.php"><i class="fas fa-tachometer-alt me-2"></i>Painel</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Sair</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container my-4">
        <?php if (isset($_SESSION['flash_message'])):?>
            <div class="alert alert-<?= $_SESSION['flash_type']?? 'info'?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['flash_message'])?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']);?>
        <?php endif;?>