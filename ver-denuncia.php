<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Inicializar variáveis
$jaApoiou = false;
$apoios = 0;
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$erro_comentario = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = intval($_GET['id']);

// Consulta a denúncia
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT d.*, dep.nome as departamento_nome 
                          FROM denuncias d
                          JOIN departamentos dep ON d.departamento_id = dep.id
                          WHERE d.id = ?");
} else {
    $stmt = $pdo->prepare("SELECT d.*, dep.nome as departamento_nome 
                          FROM denuncias d
                          JOIN departamentos dep ON d.departamento_id = dep.id
                          WHERE d.id = ? AND d.visibilidade = 'publico'");
}

$stmt->execute([$id]);
$denuncia = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$denuncia) {
    header('Location: index.php');
    exit;
}

// Obter mídias da denúncia
$stmt = $pdo->prepare("SELECT * FROM midias WHERE denuncia_id = ? ORDER BY tipo");
$stmt->execute([$denuncia['id']]);
$midias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obter contagem de apoios
$stmt = $pdo->prepare("SELECT COUNT(*) as total_apoios FROM apoios WHERE denuncia_id = ?");
$stmt->execute([$denuncia['id']]);
$resultado = $stmt->fetch(PDO::FETCH_ASSOC);
$apoios = $resultado['total_apoios'] ?? 0;

// Verificar se usuário já apoiou (usando IP como identificador)
$stmt = $pdo->prepare("SELECT COUNT(*) as ja_apoiou FROM apoios WHERE denuncia_id = ? AND ip_usuario = ?");
$stmt->execute([$denuncia['id'], $ip]);
$resultado = $stmt->fetch(PDO::FETCH_ASSOC);
$jaApoiou = ($resultado['ja_apoiou'] ?? 0) > 0;

// Processar apoio via AJAX - DEVE VIR ANTES DE QUALQUER SAÍDA HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar se é uma ação de apoio
    if (isset($_POST['acao']) && $_POST['acao'] == 'apoio') {
        header('Content-Type: application/json');
        
        if ($jaApoiou) {
            echo json_encode(['success' => false, 'message' => 'Você já apoiou esta denúncia']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO apoios (denuncia_id, ip_usuario) VALUES (?, ?)");
            if ($stmt->execute([$denuncia['id'], $ip])) {
                // Obter nova contagem
                $stmt = $pdo->prepare("SELECT COUNT(*) as total_apoios FROM apoios WHERE denuncia_id = ?");
                $stmt->execute([$denuncia['id']]);
                $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
                $novosApoios = $resultado['total_apoios'] ?? $apoios + 1;
                
                echo json_encode(['success' => true, 'apoios' => $novosApoios]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao registrar apoio']);
            }
        } catch (PDOException $e) {
            // Verificar se é erro de duplicata (código 23000 para constraint violation)
            if ($e->getCode() == '23000') {
                echo json_encode(['success' => false, 'message' => 'Você já apoiou esta denúncia']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
            }
        }
        exit;
    }
    
    // Processar status (executivos e superadmins)
    if (isLoggedIn() && isset($_POST['status'])) {
        $stmt = $pdo->prepare("UPDATE denuncias SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $denuncia['id']]);
        header("Location: ver-denuncia.php?id=$id");
        exit;
    }
    
    // Processar comentário (executivos e superadmins)
    if (isLoggedIn() && isset($_POST['comentario']) && !empty(trim($_POST['comentario']))) {
        // Verificar se é executivo OU superadmin
        if (isset($_SESSION['executivo_id']) || isset($_SESSION['superadmin_id'])) {
            // Determinar o ID do usuário
            if (isset($_SESSION['executivo_id'])) {
                $usuario_id = $_SESSION['executivo_id'];
            } else {
                $usuario_id = $_SESSION['superadmin_id'];
            }
            
            $stmt = $pdo->prepare("INSERT INTO comentarios (denuncia_id, executivo_id, conteudo) VALUES (?, ?, ?)");
            if ($stmt->execute([$denuncia['id'], $usuario_id, trim($_POST['comentario'])])) {
                header("Location: ver-denuncia.php?id=$id");
                exit;
            } else {
                $erro_comentario = "Erro ao adicionar comentário.";
            }
        } else {
            $erro_comentario = "Apenas administradores podem comentar.";
        }
    }
}

// Obter comentários (para executivos e superadmins)
$comentarios = [];
if (isLoggedIn()) {
    // Consulta modificada para incluir superadmins também
    $stmt = $pdo->prepare("
        SELECT c.*, 
        COALESCE(e.nome, s.nome) as nome,
        COALESCE(e.id, s.id) as usuario_id,
        CASE WHEN e.id IS NOT NULL THEN 'executivo' ELSE 'superadmin' END as tipo_usuario
        FROM comentarios c
        LEFT JOIN executivos e ON c.executivo_id = e.id
        LEFT JOIN super_admins s ON c.executivo_id = s.id
        WHERE c.denuncia_id = ?
        ORDER BY c.data_hora DESC
    ");
    $stmt->execute([$denuncia['id']]);
    $comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Função para obter o tipo MIME do vídeo
function getVideoMimeType($filename) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $mimeTypes = [
        'mp4' => 'video/mp4',
        'm4v' => 'video/mp4',
        'mov' => 'video/quicktime',
        'webm' => 'video/webm',
        'ogv' => 'video/ogg',
        'ogg' => 'video/ogg',
        'avi' => 'video/x-msvideo',
        'wmv' => 'video/x-ms-wmv',
        'flv' => 'video/x-flv',
        '3gp' => 'video/3gpp',
        'mkv' => 'video/x-matroska'
    ];
    
    return $mimeTypes[$extension] ?? 'video/mp4';
}

require_once 'includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <!-- Cabeçalho da Denúncia -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i> Voltar
                </a>
                <span class="text-muted">
                    Denúncia #<?= $denuncia['id'] ?>
                </span>
            </div>
            
            <!-- Mostrar erro de comentário se existir -->
            <?php if (!empty($erro_comentario)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?= htmlspecialchars($erro_comentario) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Card Principal da Denúncia -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0">
                            <i class="fas fa-building me-2"></i>
                            <?= htmlspecialchars($denuncia['departamento_nome']) ?>
                        </h2>
                        <div>
                            <?php if ($denuncia['visibilidade'] === 'executivo'): ?>
                                <span class="badge bg-warning text-dark">
                                    <i class="fas fa-lock me-1"></i> Privado
                                </span>
                            <?php endif; ?>
                            
                            <span class="badge bg-<?= 
                                $denuncia['status'] === 'resolvido' ? 'success' : 
                                ($denuncia['status'] === 'em_andamento' ? 'info' : 'secondary') 
                            ?>">
                                <?php 
                                    echo $denuncia['status'] === 'resolvido' ? '<i class="fas fa-check-circle me-1"></i> Resolvido' : 
                                        ($denuncia['status'] === 'em_andamento' ? '<i class="fas fa-spinner me-1"></i> Em Andamento' : 
                                        '<i class="fas fa-clock me-1"></i> Pendente');
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Metadados -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <small class="text-muted">
                            <i class="far fa-clock me-1"></i>
                            <?= date('d/m/Y H:i', strtotime($denuncia['data_hora'])) ?>
                        </small>
                        
                        <div class="d-flex align-items-center">
                            <form method="post" class="d-inline me-3 apoio-form">
                                <input type="hidden" name="acao" value="apoio">
                                <button type="button" class="btn btn-sm <?= $jaApoiou ? 'btn-success disabled' : 'btn-outline-success' ?>" 
                                        id="btn-apoio" <?= $jaApoiou ? 'disabled' : '' ?>>
                                    <i class="fas fa-thumbs-up me-1"></i>
                                    <span id="apoio-count"><?= $apoios ?></span>
                                </button>
                            </form>
                            
                            <?php if (isLoggedIn()): ?>
                                <form method="post" class="d-inline">
                                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="pendente" <?= $denuncia['status'] === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                                        <option value="em_andamento" <?= $denuncia['status'] === 'em_andamento' ? 'selected' : '' ?>>Em Andamento</option>
                                        <option value='resolvido' <?= $denuncia['status'] === 'resolvido' ? 'selected' : '' ?>>Resolvido</option>
                                    </select>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Conteúdo da Denúncia -->
                    <div class="denuncia-content mb-4">
                        <p><?= nl2br(htmlspecialchars($denuncia['conteudo'])) ?></p>
                    </div>
                    
                    <!-- Galeria de Mídias -->
                    <?php if (!empty($midias)): ?>
                        <div class="gallery mb-4">
                            <h5 class="mb-3"><i class="fas fa-paperclip me-2"></i>Anexos</h5>
                            <div class="row g-3">
                                <?php foreach ($midias as $midia): ?>
                                    <div class="col-md-6">
                                        <?php if ($midia['tipo'] === 'imagem'): ?>
                                            <?php
                                            $imagePath = 'assets/uploads/imagens/' . htmlspecialchars($midia['caminho']);
                                            $fileExists = file_exists($imagePath);
                                            ?>
                                            <?php if ($fileExists): ?>
                                                <a href="<?= $imagePath ?>" data-fancybox="gallery">
                                                    <img src="<?= $imagePath ?>" 
                                                         class="img-fluid rounded shadow-sm" alt="Anexo da denúncia">
                                                </a>
                                            <?php else: ?>
                                                <div class="alert alert-warning">
                                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                                    Imagem não encontrada: <?= htmlspecialchars($midia['caminho']) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php
                                            $videoPath = 'assets/uploads/videos/' . htmlspecialchars($midia['caminho']);
                                            $fileExists = file_exists($videoPath);
                                            ?>
                                            <div class="ratio ratio-16x9">
                                                <?php if ($fileExists): ?>
                                                    <video controls class="rounded shadow-sm" style="background-color: #000;">
                                                        <source src="<?= $videoPath ?>" 
                                                                type="<?= getVideoMimeType($midia['caminho']) ?>">
                                                        Seu navegador não suporta o elemento de vídeo.
                                                        <br>
                                                        <a href="<?= $videoPath ?>" download class="btn btn-sm btn-primary mt-2">
                                                            <i class="fas fa-download me-1"></i> Baixar vídeo
                                                        </a>
                                                    </video>
                                                <?php else: ?>
                                                    <div class="alert alert-warning">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        Vídeo não encontrado: <?= htmlspecialchars($midia['caminho']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Informações Adicionais -->
                    <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-3">
                        <small class="text-muted">
                            <?php if ($denuncia['anonimo']): ?>
                                <i class="fas fa-user-secret me-1"></i> Denúncia anônima
                            <?php else: ?>
                                <i class="fas fa-user me-1"></i> Denúncia identificada
                            <?php endif; ?>
                        </small>
                        
                        <?php if (isLoggedIn()): ?>
                            <small class="text-muted">
                                <i class="fas fa-id-card me-1"></i> ID Interno: <?= $denuncia['id'] ?>
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Seção de Comentários (apenas para administradores) -->
            <?php if (isLoggedIn() && (isset($_SESSION['executivo_id']) || isset($_SESSION['superadmin_id']))): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h3 class="h5 mb-0">
                            <i class="fas fa-comments me-2"></i>
                            Comentários da Equipe
                        </h3>
                    </div>
                    
                    <div class="card-body">
                        <?php if (!empty($comentarios)): ?>
                            <div class="timeline">
                                <?php foreach ($comentarios as $comentario): ?>
                                    <div class="timeline-item mb-4">
                                        <div class="timeline-header d-flex justify-content-between">
                                            <strong>
                                                <?= htmlspecialchars($comentario['nome']) ?>
                                                <?php if ((isset($_SESSION['executivo_id']) && $comentario['usuario_id'] == $_SESSION['executivo_id']) || 
                                                         (isset($_SESSION['superadmin_id']) && $comentario['usuario_id'] == $_SESSION['superadmin_id'])): ?>
                                                    <span class="badge bg-primary ms-2">Você</span>
                                                <?php endif; ?>
                                                <?php if ($comentario['tipo_usuario'] === 'superadmin'): ?>
                                                    <span class="badge bg-warning ms-2">Super Admin</span>
                                                <?php endif; ?>
                                            </strong>
                                            <small class="text-muted">
                                                <?= date('d/m/Y H:i', strtotime($comentario['data_hora'])) ?>
                                            </small>
                                        </div>
                                        <div class="timeline-content bg-light p-3 rounded mt-2">
                                            <?= nl2br(htmlspecialchars($comentario['conteudo'])) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="far fa-comment-dots fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Nenhum comentário ainda. Seja o primeiro a comentar!</p>
                            </div>
                        <?php endif; ?>
                        
                        <form method="post" class="mt-4">
                            <div class="mb-3">
                                <label for="comentario" class="form-label">Adicionar Comentário</label>
                                <textarea class="form-control" id="comentario" name="comentario" rows="3" 
                                          placeholder="Digite seu comentário..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-1"></i> Enviar Comentário
                            </button>
                        </form>
                    </div>
                </div>
            <?php elseif (isLoggedIn()): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Apenas administradores podem visualizar e adicionar comentários.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css"/>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar lightbox para imagens
    Fancybox.bind("[data-fancybox]", {
        // Opções do Fancybox
    });
    
    // Sistema de apoio via AJAX
    const btnApoio = document.getElementById('btn-apoio');
    
    if (btnApoio) {
        btnApoio.addEventListener('click', function() {
            if (this.classList.contains('disabled')) {
                return;
            }
            
            console.log('Enviando solicitação de apoio...');
            
            // Usando Fetch API
            const formData = new FormData();
            formData.append('acao', 'apoio');
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erro na resposta do servidor');
                }
                return response.json();
            })
            .then(data => {
                console.log('Resposta recebida:', data);
                
                if (data.success) {
                    this.classList.remove('btn-outline-success');
                    this.classList.add('btn-success', 'disabled');
                    this.disabled = true;
                    
                    document.getElementById('apoio-count').textContent = data.apoios;
                    
                    // Feedback visual
                    const originalHtml = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-check me-1"></i> Apoiado';
                    
                    setTimeout(() => {
                        this.innerHTML = '<i class="fas fa-thumbs-up me-1"></i> ' + data.apoios;
                    }, 2000);
                    
                } else {
                    alert(data.message || 'Erro ao registrar apoio');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro na comunicação com o servidor. Tente novamente.');
            });
        });
    }

    // Verificar erros em vídeos
    const videos = document.querySelectorAll('video');
    videos.forEach(video => {
        video.addEventListener('error', function(e) {
            console.error('Erro no vídeo:', video.src);
            const source = video.querySelector('source');
            if (source) {
                const downloadBtn = document.createElement('a');
                downloadBtn.href = source.src;
                downloadBtn.download = true;
                downloadBtn.className = 'btn btn-sm btn-outline-primary mt-2';
                downloadBtn.innerHTML = '<i class="fas fa-download me-1"></i> Baixar vídeo';
                
                const errorMsg = document.createElement('div');
                errorMsg.className = 'alert alert-warning mt-2';
                errorMsg.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i> Erro ao carregar vídeo. Tente baixar o arquivo.';
                
                video.parentNode.appendChild(errorMsg);
                video.parentNode.appendChild(downloadBtn);
            }
        });
    });

    // Debug
    console.log('Script de apoio carregado para denúncia #<?= $denuncia['id'] ?>');
});
</script>

<style>
.gallery img {
    transition: transform 0.3s ease;
    cursor: pointer;
}

.gallery img:hover {
    transform: scale(1.02);
}

.timeline {
    position: relative;
    padding-left: 1.5rem;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 7px;
    top: 0;
    bottom: 0;
    width: 2px;
    background-color: #dee2e6;
}

.timeline-item {
    position: relative;
    padding-bottom: 1rem;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -1.5rem;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: #0d6efd;
    border: 2px solid white;
}

.timeline-content {
    position: relative;
    border-left: 3px solid #0d6efd;
}

.card {
    border-radius: 10px;
    border: none;
}

.card-header {
    border-radius: 10px 10px 0 0 !important;
}

.denuncia-content {
    font-size: 1.1rem;
    line-height: 1.6;
}

/* Estilos para vídeos */
video {
    width: 100%;
    height: auto;
    background-color: #000;
    border-radius: 8px;
}

.video-container {
    position: relative;
    width: 100%;
}

@media (max-width: 768px) {
    .gallery .col-md-6 {
        margin-bottom: 1rem;
    }
    
    .ratio-16x9 {
        --bs-aspect-ratio: 56.25%;
    }
    
    video {
        max-height: 250px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>