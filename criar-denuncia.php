<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$erro = '';
$sucesso = '';
$departamentos = $pdo->query("SELECT id, nome FROM departamentos ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conteudo = trim($_POST['conteudo']);
    $departamento_id = intval($_POST['departamento_id']);
    $visibilidade = $_POST['visibilidade'];
    $anonimo = isset($_POST['anonimo']) ? 1 : 0;
    
    // Validações
    if (empty($conteudo) || strlen($conteudo) < 20) {
        $erro = 'A descrição da denúncia deve ter pelo menos 20 caracteres.';
    } elseif (!in_array($visibilidade, ['publico', 'executivo'])) {
        $erro = 'Visibilidade inválida.';
    } elseif (!array_filter($departamentos, fn($d) => $d['id'] == $departamento_id)) {
        $erro = 'Departamento inválido.';
    } else {
        $imagens = [];
        $videos = [];
        
        // Processar imagens (múltiplas)
        if (!empty($_FILES['imagens']['name'][0])) {
            foreach ($_FILES['imagens']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['imagens']['error'][$key] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['imagens']['name'][$key],
                        'type' => $_FILES['imagens']['type'][$key],
                        'tmp_name' => $tmp_name,
                        'error' => $_FILES['imagens']['error'][$key],
                        'size' => $_FILES['imagens']['size'][$key]
                    ];
                    
                    $upload = uploadFile($file, 'image');
                    if ($upload['success']) {
                        $imagens[] = $upload['path'];
                    } else {
                        $erro = $upload['message'];
                        break;
                    }
                }
            }
        }
        
        // Processar vídeos (apenas 1)
        if (empty($erro)) {
            if (!empty($_FILES['video']['name'])) {
                $upload = uploadFile($_FILES['video'], 'video');
                if ($upload['success']) {
                    $videos[] = $upload['path'];
                } else {
                    $erro = $upload['message'];
                }
            }
        }
        
        if (empty($erro)) {
            try {
                $pdo->beginTransaction();
                
                // Inserir denúncia
                $stmt = $pdo->prepare("INSERT INTO denuncias 
                    (conteudo, departamento_id, visibilidade, anonimo) 
                    VALUES (?, ?, ?, ?)");
                $stmt->execute([$conteudo, $departamento_id, $visibilidade, $anonimo]);
                $denuncia_id = $pdo->lastInsertId();
                
                // Inserir mídias
                foreach ($imagens as $imagem) {
                    $stmt = $pdo->prepare("INSERT INTO midias 
                        (denuncia_id, tipo, caminho) 
                        VALUES (?, 'imagem', ?)");
                    $stmt->execute([$denuncia_id, $imagem]);
                }
                
                foreach ($videos as $video) {
                    $stmt = $pdo->prepare("INSERT INTO midias 
                        (denuncia_id, tipo, caminho) 
                        VALUES (?, 'video', ?)");
                    $stmt->execute([$denuncia_id, $video]);
                }
                
                $pdo->commit();
                
                $sucesso = 'Denúncia registrada com sucesso!';
                $_POST = []; // Limpar formulário
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $erro = 'Erro ao registrar denúncia. Por favor, tente novamente.';
                error_log('Erro ao registrar denúncia: ' . $e->getMessage());
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="h4 mb-0"><i class="fas fa-bullhorn me-2"></i> Nova Denúncia</h2>
                        <a href="index.php" class="btn btn-sm btn-light">
                            <i class="fas fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>
                </div>
                
                <div class="card-body">
                    <?php if ($erro): ?>
                        <div class="alert alert-danger d-flex align-items-center">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?= $erro ?>
                        </div>
                    <?php elseif ($sucesso): ?>
                        <div class="alert alert-success d-flex align-items-center">
                            <i class="fas fa-check-circle me-2"></i>
                            <div>
                                <h4 class="alert-heading"><?= $sucesso ?></h4>
                                <p class="mb-0">Sua denúncia foi registrada com o ID #<?= $denuncia_id ?? '' ?>.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post" enctype="multipart/form-data" id="form-denuncia">
                        <div class="mb-4">
                            <label for="departamento_id" class="form-label fw-bold">
                                <i class="fas fa-building me-1"></i> Departamento
                            </label>
                            <select class="form-select form-select-lg" id="departamento_id" name="departamento_id" required>
                                <option value="">Selecione o departamento</option>
                                <?php foreach ($departamentos as $depto): ?>
                                    <option value="<?= $depto['id'] ?>" 
                                        <?= ($_POST['departamento_id'] ?? '') == $depto['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($depto['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="visibilidade" class="form-label fw-bold">
                                <i class="fas fa-eye me-1"></i> Visibilidade
                            </label>
                            <select class="form-select form-select-lg" id="visibilidade" name="visibilidade" required>
                                <option value="publico" <?= ($_POST['visibilidade'] ?? '') == 'publico' ? 'selected' : '' ?>>
                                    <i class="fas fa-users me-1"></i> Público - Visível para todos
                                </option>
                                <option value="executivo" <?= ($_POST['visibilidade'] ?? '') == 'executivo' ? 'selected' : '' ?>>
                                    <i class="fas fa-lock me-1"></i> Privado - Apenas para executivos
                                </option>
                            </select>
                            <div class="form-text">Denúncias públicas podem receber apoios da comunidade.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="conteudo" class="form-label fw-bold">
                                <i class="fas fa-align-left me-1"></i> Descrição da Denúncia
                            </label>
                            <textarea class="form-control" id="conteudo" name="conteudo" rows="6" 
                                      placeholder="Descreva detalhadamente o problema..." required
                                      oninput="contarCaracteres(this)"><?= htmlspecialchars($_POST['conteudo'] ?? '') ?></textarea>
                            <div class="form-text d-flex justify-content-between">
                                <span id="contador-caracteres">0/1000 caracteres</span>
                                <span>Mínimo de 20 caracteres</span>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-images me-1"></i> Imagens (Opcional)
                            </label>
                            <div class="file-upload-wrapper">
                                <input type="file" class="form-control" id="imagens" name="imagens[]" 
                                       accept="image/*" multiple>
                                <div class="form-text">Formatos: JPG, PNG, GIF. Máx. 5MB cada. Até 3 imagens.</div>
                            </div>
                            <div id="preview-imagens" class="mt-3 d-flex flex-wrap gap-2"></div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="video" class="form-label fw-bold">
                                <i class="fas fa-video me-1"></i> Vídeo (Opcional)
                            </label>
                            <input type="file" class="form-control" id="video" name="video" accept="video/*">
                            <div class="form-text">Formatos: MP4, WebM. Máx. 10MB. Apenas 1 vídeo.</div>
                            <div id="preview-video" class="mt-3"></div>
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="anonimo" name="anonimo" checked>
                            <label class="form-check-label" for="anonimo">
                                <i class="fas fa-user-secret me-1"></i> Manter denúncia anônima
                            </label>
                        </div>
                        
                        <div class="alert alert-info d-flex align-items-center">
                            <i class="fas fa-info-circle me-2 fs-4"></i>
                            <div>
                                <h5 class="alert-heading">Sua privacidade é importante</h5>
                                <p class="mb-0">Nenhuma informação pessoal será coletada ou armazenada. Todas as denúncias são tratadas com confidencialidade.</p>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-1"></i> Enviar Denúncia
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Contador de caracteres
function contarCaracteres(textarea) {
    const contador = document.getElementById('contador-caracteres');
    const caracteres = textarea.value.length;
    contador.textContent = `${caracteres}/1000 caracteres`;
    
    // Alerta visual quando atingir o limite
    if (caracteres > 1000) {
        contador.classList.add('text-danger');
        textarea.classList.add('is-invalid');
    } else {
        contador.classList.remove('text-danger');
        textarea.classList.remove('is-invalid');
    }
}

// Preview de imagens
document.getElementById('imagens').addEventListener('change', function(e) {
    const preview = document.getElementById('preview-imagens');
    preview.innerHTML = '';
    
    if (this.files.length > 3) {
        alert('Por favor, selecione no máximo 3 imagens.');
        this.value = '';
        return;
    }
    
    for (let i = 0; i < Math.min(this.files.length, 3); i++) {
        const file = this.files[i];
        if (file.size > 5 * 1024 * 1024) {
            alert(`A imagem "${file.name}" excede o tamanho máximo de 5MB.`);
            this.value = '';
            preview.innerHTML = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(event) {
            const div = document.createElement('div');
            div.className = 'preview-item';
            div.innerHTML = `
                <img src="${event.target.result}" class="img-thumbnail" style="height: 100px;">
                <button type="button" class="btn-close btn-remove-img" aria-label="Remover"></button>
            `;
            preview.appendChild(div);
            
            // Adicionar evento para remover imagem
            div.querySelector('.btn-remove-img').addEventListener('click', function() {
                div.remove();
                // Criar novo DataTransfer sem o arquivo removido
                const dt = new DataTransfer();
                for (let j = 0; j < e.target.files.length; j++) {
                    if (j !== i) dt.items.add(e.target.files[j]);
                }
                e.target.files = dt.files;
            });
        }
        reader.readAsDataURL(file);
    }
});

// Preview de vídeo
document.getElementById('video').addEventListener('change', function(e) {
    const preview = document.getElementById('preview-video');
    preview.innerHTML = '';
    
    if (this.files.length > 0) {
        const file = this.files[0];
        if (file.size > 10 * 1024 * 1024) {
            alert('O vídeo excede o tamanho máximo de 10MB.');
            this.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(event) {
            preview.innerHTML = `
                <video controls class="img-thumbnail w-100" style="max-height: 200px;">
                    <source src="${event.target.result}" type="${file.type}">
                    Seu navegador não suporta a visualização de vídeos.
                </video>
                <button type="button" class="btn btn-sm btn-danger mt-2" id="btn-remove-video">
                    <i class="fas fa-trash me-1"></i> Remover Vídeo
                </button>
            `;
            
            document.getElementById('btn-remove-video').addEventListener('click', function() {
                preview.innerHTML = '';
                e.target.value = '';
            });
        }
        reader.readAsDataURL(file);
    }
});

// Validação do formulário
document.getElementById('form-denuncia').addEventListener('submit', function(e) {
    const textarea = document.getElementById('conteudo');
    if (textarea.value.length < 20) {
        e.preventDefault();
        textarea.classList.add('is-invalid');
        alert('A descrição da denúncia deve ter pelo menos 20 caracteres.');
        textarea.focus();
    }
});
</script>

<style>
.preview-item {
    position: relative;
    display: inline-block;
}

.btn-remove-img {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(0,0,0,0.5);
    border-radius: 50%;
    padding: 5px;
}

.file-upload-wrapper {
    position: relative;
    margin-bottom: 1rem;
}

.file-upload-wrapper input[type=file] {
    opacity: 0;
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

.file-upload-wrapper .form-control {
    padding: 0.5rem 1rem;
    border: 2px dashed #dee2e6;
    background-color: #f8f9fa;
    text-align: center;
    cursor: pointer;
}

.file-upload-wrapper .form-control::before {
    content: "Arraste arquivos ou clique para selecionar";
    display: inline-block;
    color: #6c757d;
}

.file-upload-wrapper:hover .form-control {
    border-color: #0d6efd;
    background-color: #e7f1ff;
}

.card {
    border-radius: 15px;
    overflow: hidden;
}

.card-header {
    border-bottom: none;
}

.alert {
    border-radius: 10px;
}
</style>

<?php require_once 'includes/footer.php'; ?>