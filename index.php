<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$porPagina = 10;
$offset = ($pagina - 1) * $porPagina;

// Obter parâmetros de filtro
$departamento_id = isset($_GET['departamento']) ? intval($_GET['departamento']) : null;
$status = isset($_GET['status']) ? $_GET['status'] : null;
$busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

// Consulta base
$sqlBase = "SELECT d.*, dep.nome as departamento_nome, 
           (SELECT COUNT(*) FROM apoios a WHERE a.denuncia_id = d.id) as total_apoios,
           (SELECT COUNT(*) FROM midias m WHERE m.denuncia_id = d.id AND m.tipo = 'imagem') as tem_imagem
           FROM denuncias d
           JOIN departamentos dep ON d.departamento_id = dep.id
           WHERE d.visibilidade = 'publico'";

// Condições adicionais
$where = [];
$params = [];

if ($departamento_id) {
    $where[] = "d.departamento_id = :departamento_id";
    $params[':departamento_id'] = $departamento_id;
}

if ($status && in_array($status, ['pendente', 'em_andamento', 'resolvido'])) {
    $where[] = "d.status = :status";
    $params[':status'] = $status;
}

if ($busca !== '') {
    $where[] = "(d.conteudo LIKE :busca OR dep.nome LIKE :busca)";
    $params[':busca'] = "%$busca%";
}

// Montar consulta final
$sql = $sqlBase;
if (!empty($where)) {
    $sql .= " AND " . implode(" AND ", $where);
}
$sql .= " ORDER BY d.data_hora DESC LIMIT :offset, :porPagina";

$stmt = $pdo->prepare($sql);

// Bind dos parâmetros
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->bindParam(':porPagina', $porPagina, PDO::PARAM_INT);
$stmt->execute();
$denuncias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Consulta para total
$sqlTotal = "SELECT COUNT(*) FROM denuncias d WHERE d.visibilidade = 'publico'";
if (!empty($where)) {
    $sqlTotal .= " AND " . implode(" AND ", $where);
}
$stmtTotal = $pdo->prepare($sqlTotal);
foreach ($params as $key => $value) {
    if ($key !== ':offset' && $key !== ':porPagina') {
        $stmtTotal->bindValue($key, $value);
    }
}
$stmtTotal->execute();
$total = $stmtTotal->fetchColumn();
$totalPaginas = ceil($total / $porPagina);

// Buscar departamentos para filtro
$departamentos = $pdo->query("SELECT id, nome FROM departamentos ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Denúncias Recentes</h1>
    <a href="criar-denuncia.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Fazer Denúncia
    </a>
</div>

<!-- Filtros e Busca -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="departamento" class="form-label">Departamento</label>
                    <select id="departamento" name="departamento" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach ($departamentos as $depto): ?>
                            <option value="<?= $depto['id'] ?>" <?= ($departamento_id == $depto['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($depto['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Todos</option>
                        <option value="pendente" <?= ($status == 'pendente') ? 'selected' : '' ?>>Pendentes</option>
                        <option value="em_andamento" <?= ($status == 'em_andamento') ? 'selected' : '' ?>>Em Andamento</option>
                        <option value="resolvido" <?= ($status == 'resolvido') ? 'selected' : '' ?>>Resolvidos</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="busca" class="form-label">Buscar</label>
                    <input type="text" id="busca" name="busca" class="form-control" placeholder="Digite para buscar..." value="<?= htmlspecialchars($busca) ?>">
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Estatísticas -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Total de Denúncias</h5>
                <p class="card-text display-6"><?= number_format($total, 0, ',', '.') ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Em Andamento</h5>
                <p class="card-text display-6">
                    <?php 
                    $emAndamento = $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status = 'em_andamento' AND visibilidade = 'publico'")->fetchColumn();
                    echo number_format($emAndamento, 0, ',', '.');
                    ?>
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">Resolvidas</h5>
                <p class="card-text display-6">
                    <?php 
                    $resolvidas = $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status = 'resolvido' AND visibilidade = 'publico'")->fetchColumn();
                    echo number_format($resolvidas, 0, ',', '.');
                    ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?php if (empty($denuncias)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-exclamation-circle fa-3x text-muted mb-3"></i>
            <h3>Nenhuma denúncia encontrada</h3>
            <p class="text-muted">Tente ajustar seus filtros de busca.</p>
            <a href="nova-denuncia.php" class="btn btn-primary mt-3">
                <i class="fas fa-plus"></i> Fazer Primeira Denúncia
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($denuncias as $denuncia): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="badge bg-secondary">
                            <i class="fas fa-building"></i> <?= htmlspecialchars($denuncia['departamento_nome']) ?>
                        </span>
                        <small class="text-muted">
                            <?= date('d/m/Y H:i', strtotime($denuncia['data_hora'])) ?>
                        </small>
                    </div>
                    
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="card-title mb-0">
                                <?php if ($denuncia['anonimo']): ?>
                                    <i class="fas fa-user-secret"></i> Denúncia Anônima
                                <?php else: ?>
                                    <i class="fas fa-user"></i> Denúncia Identificada
                                <?php endif; ?>
                            </h5>
                            
                            <div>
                                <?php if ($denuncia['status'] === 'resolvido'): ?>
                                    <span class="badge bg-success"><i class="fas fa-check-circle"></i> Resolvido</span>
                                <?php elseif ($denuncia['status'] === 'em_andamento'): ?>
                                    <span class="badge bg-info"><i class="fas fa-spinner"></i> Em Andamento</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="fas fa-clock"></i> Pendente</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <p class="card-text"><?= nl2br(htmlspecialchars(substr($denuncia['conteudo'], 0, 250))) ?>...</p>
                        
                        <?php if ($denuncia['tem_imagem'] > 0): ?>
                            <?php 
                            $stmtImg = $pdo->prepare("SELECT caminho FROM midias WHERE denuncia_id = ? AND tipo = 'imagem' LIMIT 1");
                            $stmtImg->execute([$denuncia['id']]);
                            $imagem = $stmtImg->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <div class="text-center mb-3">
                                <img src="assets/uploads/imagens/<?= htmlspecialchars($imagem['caminho']) ?>" class="img-thumbnail" style="max-height: 180px; cursor: pointer;" 
                                     onclick="window.location='ver-denuncia.php?id=<?= $denuncia['id'] ?>'">
                            </div>
                            
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-footer bg-transparent">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="ver-denuncia.php?id=<?= $denuncia['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i> Ver Detalhes
                            </a>
                            
                            <div>
                                <button class="btn btn-sm btn-outline-success apoio-btn" data-denuncia-id="<?= $denuncia['id'] ?>">
                                    <i class="fas fa-thumbs-up"></i> Apoiar (<span class="apoio-count"><?= $denuncia['total_apoios'] ?></span>)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Paginação -->
    <?php if ($totalPaginas > 1): ?>
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $pagina == 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => 1])) ?>">
                        <i class="fas fa-angle-double-left"></i>
                    </a>
                </li>
                <li class="page-item <?= $pagina == 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>">
                        <i class="fas fa-angle-left"></i>
                    </a>
                </li>
                
                <?php 
                $start = max(1, $pagina - 2);
                $end = min($totalPaginas, $pagina + 2);
                
                for ($i = $start; $i <= $end; $i++): ?>
                    <li class="page-item <?= $i == $pagina ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                
                <li class="page-item <?= $pagina == $totalPaginas ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>">
                        <i class="fas fa-angle-right"></i>
                    </a>
                </li>
                <li class="page-item <?= $pagina == $totalPaginas ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $totalPaginas])) ?>">
                        <i class="fas fa-angle-double-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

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
            
            // Usando Fetch API em vez de jQuery.ajax
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'acao=apoio'
            })
            .then(response => response.json())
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

    // Debug
    console.log('Script de apoio carregado para denúncia #<?= $denuncia['id'] ?>');
    console.log('IP do usuário:', '<?= $ip ?>');
    console.log('Já apoiou:', <?= $jaApoiou ? 'true' : 'false' ?>);
});
</script>
<?php require_once 'includes/footer.php'; ?>