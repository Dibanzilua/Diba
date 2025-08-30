<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$porPagina = 10;
$offset = ($pagina - 1) * $porPagina;

// Filtros
$filtroVisibilidade = $_GET['visibilidade'] ?? '';
$filtroResolvida = isset($_GET['resolvida']) ? ($_GET['resolvida'] === '1' ? 'resolvido' : 'pendente') : null;
$filtroDepartamento = $_GET['departamento'] ?? '';

// Construir consulta com contagem de apoios
$sql = "
    SELECT dn.*, d.nome AS departamento_nome,
    (SELECT COUNT(*) FROM apoios a WHERE a.denuncia_id = dn.id) AS apoios
    FROM denuncias dn
    LEFT JOIN departamentos d ON dn.departamento_id = d.id
    WHERE 1=1
";
$params = [];

if ($filtroVisibilidade) {
    $sql .= " AND dn.visibilidade = ?";
    $params[] = $filtroVisibilidade;
}

if ($filtroResolvida !== null) {
    $sql .= " AND dn.status = ?";
    $params[] = $filtroResolvida;
}

if ($filtroDepartamento) {
    $sql .= " AND dn.departamento_id = ?";
    $params[] = $filtroDepartamento;
}

$sql .= " ORDER BY dn.data_hora DESC LIMIT ?, ?";
$params[] = $offset;
$params[] = $porPagina;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$denuncias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contar total
$sqlCount = "SELECT COUNT(*) FROM denuncias WHERE 1=1";
$paramsCount = [];

if ($filtroVisibilidade) {
    $sqlCount .= " AND visibilidade = ?";
    $paramsCount[] = $filtroVisibilidade;
}

if ($filtroResolvida !== null) {
    $sqlCount .= " AND status = ?";
    $paramsCount[] = $filtroResolvida;
}

if ($filtroDepartamento) {
    $sqlCount .= " AND departamento_id = ?";
    $paramsCount[] = $filtroDepartamento;
}

$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($paramsCount);
$total = $stmtCount->fetchColumn();

$totalPaginas = ceil($total / $porPagina);

// Obter departamentos para filtro
$departamentos = $pdo->query("SELECT id, nome FROM departamentos ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<h1 class="mb-4">Gerenciar Denúncias</h1>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-3">
                <label for="visibilidade" class="form-label">Visibilidade</label>
                <select id="visibilidade" name="visibilidade" class="form-select">
                    <option value="">Todos</option>
                    <option value="publico" <?= $filtroVisibilidade === 'publico' ? 'selected' : '' ?>>Público</option>
                    <option value="executivo" <?= $filtroVisibilidade === 'executivo' ? 'selected' : '' ?>>Privado</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="resolvida" class="form-label">Status</label>
                <select id="resolvida" name="resolvida" class="form-select">
                    <option value="">Todos</option>
                    <option value="1" <?= $filtroResolvida === 'resolvido' ? 'selected' : '' ?>>Resolvidas</option>
                    <option value="0" <?= $filtroResolvida === 'pendente' ? 'selected' : '' ?>>Não Resolvidas</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="departamento" class="form-label">Departamento</label>
                <select id="departamento" name="departamento" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($departamentos as $depto): ?>
                        <option value="<?= $depto['id'] ?>" <?= $filtroDepartamento == $depto['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($depto['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Filtrar</button>
                <a href="denuncias.php" class="btn btn-outline-secondary">Limpar</a>
            </div>
        </form>
    </div>
</div>

<?php if (empty($denuncias)): ?>
    <div class="alert alert-info">Nenhuma denúncia encontrada com os filtros selecionados.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Departamento</th>
                    <th>Data</th>
                    <th>Visibilidade</th>
                    <th>Apoios</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($denuncias as $denuncia): ?>
                    <tr>
                        <td><?= $denuncia['id'] ?></td>
                        <td><?= htmlspecialchars($denuncia['departamento_nome'] ?? '—') ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($denuncia['data_hora'])) ?></td>
                        <td>
                            <span class="badge bg-<?= $denuncia['visibilidade'] === 'publico' ? 'primary' : 'warning' ?>">
                                <?= $denuncia['visibilidade'] === 'publico' ? 'Público' : 'Privado' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-secondary" id="apoios-<?= $denuncia['id'] ?>">
                                <i class="fas fa-thumbs-up"></i> <?= $denuncia['apoios'] ?? 0 ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-<?= $denuncia['status'] === 'resolvido' ? 'success' : 'secondary' ?>">
                                <?= ucfirst($denuncia['status']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="../ver-denuncia.php?id=<?= $denuncia['id'] ?>" class="btn btn-sm btn-primary">Ver</a>
                            <?php if ($denuncia['visibilidade'] === 'publico'): ?>
                                <button class="btn btn-sm btn-outline-success apoio-btn" data-denuncia-id="<?= $denuncia['id'] ?>">
                                    <i class="fas fa-thumbs-up"></i> Apoiar
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                <li class="page-item <?= $i == $pagina ? 'active' : '' ?>">
                    <a class="page-link" href="?pagina=<?= $i ?>&visibilidade=<?= $filtroVisibilidade ?>&resolvida=<?= $filtroResolvida === 'resolvido' ? '1' : ($filtroResolvida === 'pendente' ? '0' : '') ?>&departamento=<?= urlencode($filtroDepartamento) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<script>
$(document).ready(function() {
    // Sistema de apoio via AJAX
    $('.apoio-btn').click(function() {
        const btn = $(this);
        const denunciaId = btn.data('denuncia-id');
        
        $.ajax({
            type: 'POST',
            url: '../acoes/apoiar-denuncia.php',
            data: { 
                denuncia_id: denunciaId,
                acao: 'apoio'
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Atualizar contador
                    const apoiosBadge = $('#apoios-' + denunciaId);
                    const currentApoios = parseInt(apoiosBadge.text().match(/\d+/)[0]);
                    apoiosBadge.html('<i class="fas fa-thumbs-up"></i> ' + (currentApoios + 1));
                    
                    // Desativar botão
                    btn.prop('disabled', true)
                       .removeClass('btn-outline-success')
                       .addClass('btn-success')
                       .html('<i class="fas fa-check"></i> Apoiado');
                } else {
                    alert(response.message || 'Erro ao registrar apoio');
                }
            },
            error: function() {
                alert('Erro na comunicação com o servidor');
            }
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>