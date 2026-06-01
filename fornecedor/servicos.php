<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('PRESTADOR');
$user  = get_user();
$token = get_token();

// ativa ou desativa a disponibilidade de um produto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $id   = (int)$_POST['toggle_id'];
    $novo = $_POST['toggle_disp'] === '1' ? 'true' : 'false';
    $res  = api("/api/servicos/$id/disponibilidade?disponivel=$novo", 'PATCH', null, $token);
    set_flash($res['ok'] ? 'success' : 'danger',
              $res['ok'] ? 'Disponibilidade atualizada.' : ($res['message'] ?? 'Erro.'));
    header('Location: servicos.php'); exit;
}

// remove um produto do catálogo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id  = (int)$_POST['delete_id'];
    $res = api("/api/servicos/$id", 'DELETE', null, $token);
    set_flash($res['ok'] ? 'success' : 'danger',
              $res['ok'] ? 'Produto removido.' : ($res['message'] ?? 'Erro.'));
    header('Location: servicos.php'); exit;
}

// atualiza os dados de um produto existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $id  = (int)$_POST['edit_id'];
    $payload = [
        'descricao'            => trim($_POST['descricao'] ?? ''),
        'categoria'            => $_POST['categoria'] ?? '',
        'preco'                => (float)($_POST['preco'] ?? 0),
        'quantidadeDisponivel' => (int)($_POST['quantidadeDisponivel'] ?? 0),
        'unidadeMedida'        => $_POST['unidadeMedida'] ?? '',
    ];
    $res = api("/api/servicos/$id", 'PUT', $payload, $token);
    set_flash($res['ok'] ? 'success' : 'danger',
              $res['ok'] ? 'Produto atualizado.' : ($res['message'] ?? 'Erro ao atualizar.'));
    header('Location: servicos.php'); exit;
}

$res      = api('/api/servicos/meus', 'GET', null, $token);
$servicos = $res['ok'] ? ($res['data'] ?? []) : [];

render_head('Meus Produtos');
$nav = [
    ['section' => 'Fornecedor'],
    ['href' => 'dashboard.php',    'icon' => 'ph-house',       'label' => 'Dashboard'],
    ['href' => 'servicos.php',     'icon' => 'ph-storefront',  'label' => 'Meus Produtos', 'active' => true],
    ['href' => 'publicar.php',     'icon' => 'ph-plus-circle', 'label' => 'Novo Produto'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-bell',        'label' => 'Oportunidades'],
    ['href' => 'entregas.php',     'icon' => 'ph-truck',       'label' => 'Minhas Entregas'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise','label' => 'Atividades'],
];
render_sidebar($nav, $user);
render_page_header(
    'Meus Produtos',
    count($servicos) . ' produto(s) cadastrado(s)',
    '<a href="publicar.php" class="btn btn-primary"><i class="ph ph-plus"></i> Novo Produto</a>'
);
?>

<?php render_flash(); ?>
<div class="page-body">

<?php if (empty($servicos)): ?>
<div class="empty-state">
    <i class="ph ph-storefront"></i>
    <h3>Nenhum produto cadastrado</h3>
    <p>Publique seus produtos para aparecer no catálogo das escolas.</p>
    <a href="publicar.php" class="btn btn-primary"><i class="ph ph-plus"></i> Novo Produto</a>
</div>
<?php else: ?>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px">
<?php foreach ($servicos as $sv):
    $ativo = $sv['disponivel'] ?? false;
?>
<div class="card" style="display:flex;flex-direction:column;gap:0;padding:0;overflow:hidden;<?= $ativo ? '' : 'opacity:.65' ?>">

    <!-- Barra colorida no topo do card indicando categoria e status -->
    <div style="background:<?= $ativo ? 'var(--primary)' : 'var(--border)' ?>;padding:12px 16px;display:flex;justify-content:space-between;align-items:center">
        <span style="font-size:.75rem;font-weight:600;color:<?= $ativo ? '#fff' : 'var(--text-muted)' ?>;text-transform:uppercase;letter-spacing:.05em">
            <?= h(categoria_label(strtoupper($sv['categoria']))) ?>
        </span>
        <span style="font-size:.75rem;font-weight:600;color:<?= $ativo ? 'rgba(255,255,255,.85)' : 'var(--text-muted)' ?>">
            <?= $ativo ? '● Ativo' : '○ Inativo' ?>
        </span>
    </div>

    <!-- Corpo do card com descrição, estoque e preço -->
    <div style="padding:16px;flex:1;display:flex;flex-direction:column;gap:10px">
        <div>
            <div style="font-weight:700;font-size:1rem;line-height:1.3;margin-bottom:4px"><?= h($sv['descricao']) ?></div>
            <div style="font-size:.8rem;color:var(--text-muted)">#<?= (int)$sv['id'] ?> · publicado <?= format_date($sv['dataCriacao'] ?? null) ?></div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:flex-end">
            <div>
                <div class="text-xs text-muted">Estoque</div>
                <div style="font-weight:600"><?= h($sv['quantidadeDisponivel']) ?> <?= h($sv['unidadeMedida']) ?></div>
            </div>
            <div style="text-align:right">
                <div class="text-xs text-muted">Preço</div>
                <div style="font-weight:700;color:var(--success);font-size:1.1rem">
                    R$ <?= number_format($sv['preco'] ?? 0, 2, ',', '.') ?>
                    <span style="font-size:.7rem;font-weight:400;color:var(--text-muted)">/ <?= h($sv['unidadeMedida']) ?></span>
                </div>
            </div>
        </div>

        <!-- Botões de ação do produto -->
        <div style="display:flex;gap:8px;margin-top:4px">
            <!-- Botão de editar -->
            <button class="btn btn-outline btn-sm" style="flex:1"
                onclick="abrirEdit(<?= (int)$sv['id'] ?>,
                    '<?= addslashes(h($sv['descricao'])) ?>',
                    '<?= strtoupper($sv['categoria']) ?>',
                    <?= (float)$sv['preco'] ?>,
                    <?= (int)$sv['quantidadeDisponivel'] ?>,
                    '<?= h($sv['unidadeMedida']) ?>')">
                <i class="ph ph-pencil"></i> Editar
            </button>

            <!-- Botão para ativar ou desativar o produto -->
            <form method="POST" style="flex:1">
                <input type="hidden" name="toggle_id"   value="<?= (int)$sv['id'] ?>">
                <input type="hidden" name="toggle_disp" value="<?= $ativo ? '0' : '1' ?>">
                <button type="submit" class="btn btn-sm btn-full <?= $ativo ? 'btn-outline' : 'btn-success' ?>">
                    <i class="ph <?= $ativo ? 'ph-eye-slash' : 'ph-eye' ?>"></i>
                    <?= $ativo ? 'Desativar' : 'Ativar' ?>
                </button>
            </form>

            <!-- Botão de remover o produto -->
            <form method="POST" onsubmit="return confirm('Remover permanentemente?')">
                <input type="hidden" name="delete_id" value="<?= (int)$sv['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" title="Remover">
                    <i class="ph ph-trash"></i>
                </button>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<?php endif; ?>
</div>

<!-- Modal que abre quando o fornecedor clica em editar -->
<div id="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:1000;align-items:center;justify-content:center">
    <div style="background:var(--card-bg);border-radius:12px;padding:28px;width:100%;max-width:520px;margin:16px;box-shadow:0 8px 40px rgba(0,0,0,.3)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
            <div style="font-weight:700;font-size:1.05rem"><i class="ph ph-pencil"></i> Editar Produto</div>
            <button onclick="fecharEdit()" style="background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:1.2rem"><i class="ph ph-x"></i></button>
        </div>

        <form method="POST" id="form-edit">
            <input type="hidden" name="edit_id" id="edit_id">

            <div class="form-group">
                <label class="form-label">Descrição</label>
                <input type="text" name="descricao" id="edit_descricao" class="form-control" required>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Categoria</label>
                    <select name="categoria" id="edit_categoria" class="form-control" required>
                        <?php global $CATEGORIAS_LABEL; foreach ($CATEGORIAS_LABEL as $k => $v): ?>
                        <option value="<?= h($k) ?>"><?= h($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Unidade</label>
                    <select name="unidadeMedida" id="edit_unidade" class="form-control" required>
                        <?php global $UNIDADES; foreach ($UNIDADES as $u): ?>
                        <option value="<?= h($u) ?>"><?= h($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Quantidade</label>
                    <input type="number" name="quantidadeDisponivel" id="edit_qtd" class="form-control" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Preço (R$)</label>
                    <input type="number" name="preco" id="edit_preco" class="form-control" min="0.01" step="0.01" required>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:8px">
                <button type="submit" class="btn btn-primary btn-lg" style="flex:1">
                    <i class="ph ph-floppy-disk"></i> Salvar
                </button>
                <button type="button" class="btn btn-outline btn-lg" onclick="fecharEdit()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirEdit(id, descricao, categoria, preco, qtd, unidade) {
    document.getElementById('edit_id').value        = id;
    document.getElementById('edit_descricao').value = descricao;
    document.getElementById('edit_qtd').value       = qtd;
    document.getElementById('edit_preco').value     = preco;

    const sel = document.getElementById('edit_categoria');
    for (let o of sel.options) o.selected = (o.value === categoria);

    const unu = document.getElementById('edit_unidade');
    for (let o of unu.options) o.selected = (o.value === unidade);

    const overlay = document.getElementById('modal-overlay');
    overlay.style.display = 'flex';
}

function fecharEdit() {
    document.getElementById('modal-overlay').style.display = 'none';
}

document.getElementById('modal-overlay').addEventListener('click', function(e) {
    if (e.target === this) fecharEdit();
});
</script>

<?php render_footer(); ?>
