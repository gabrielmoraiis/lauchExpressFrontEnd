<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('CLIENTE');
$user  = get_user();
$token = get_token();

$res      = api('/api/servicos', 'GET', null, $token);
$todos    = $res['ok'] ? ($res['data'] ?? []) : [];

// agrupa os produtos por fornecedor, mostrando só os disponíveis
$fornecedores = [];
foreach ($todos as $sv) {
    if (!($sv['disponivel'] ?? false)) continue;
    $pid  = $sv['prestadorId'];
    if (!isset($fornecedores[$pid])) {
        $fornecedores[$pid] = ['nome' => $sv['nomePrestador'] ?? 'Fornecedor', 'itens' => []];
    }
    $fornecedores[$pid]['itens'][] = $sv;
}

$total_itens = array_sum(array_map(fn($f) => count($f['itens']), $fornecedores));

render_head('Catálogo');
$nav = [
    ['section' => 'Escola'],
    ['href' => 'dashboard.php',    'icon' => 'ph-house',            'label' => 'Dashboard'],
    ['href' => 'solicitar.php',    'icon' => 'ph-plus-circle',      'label' => 'Nova Solicitação'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-list-bullets',     'label' => 'Minhas Solicitações'],
    ['href' => 'servicos.php',     'icon' => 'ph-storefront',       'label' => 'Catálogo', 'active' => true],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise',  'label' => 'Atividades'],
];
render_sidebar($nav, $user);
render_page_header(
    'Catálogo de Produtos',
    $total_itens . ' produto(s) de ' . count($fornecedores) . ' fornecedor(es)',
    '<a href="solicitar.php" class="btn btn-primary"><i class="ph ph-plus"></i> Nova Solicitação</a>'
);
?>

<?php render_flash(); ?>
<div class="page-body">

<!-- Campo de busca e filtros por categoria -->
<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:24px">
    <div style="position:relative;flex:1;min-width:200px">
        <i class="ph ph-magnifying-glass" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--text-muted);pointer-events:none"></i>
        <input id="busca" type="text" class="form-control" placeholder="Buscar produto ou fornecedor..." style="padding-left:34px" oninput="filtrar()">
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button class="pill ativo" onclick="setCat(this,'')">Todos</button>
        <?php global $CATEGORIAS_LABEL; foreach ($CATEGORIAS_LABEL as $k => $v): ?>
        <button class="pill" onclick="setCat(this,'<?= h($k) ?>')"><?= h($v) ?></button>
        <?php endforeach; ?>
    </div>
</div>

<?php if (empty($fornecedores)): ?>
<div class="empty-state">
    <i class="ph ph-storefront"></i>
    <h3>Nenhum produto disponível</h3>
    <p>Nenhum fornecedor publicou itens ainda.</p>
</div>
<?php else: ?>

<div id="catalogo">
<?php foreach ($fornecedores as $pid => $f):
    $inicial = mb_strtoupper(mb_substr($f['nome'], 0, 1));
?>
<div class="bloco-fornecedor" data-nome="<?= h(mb_strtolower($f['nome'])) ?>">

    <!-- Nome e avatar do fornecedor -->
    <div style="display:flex;align-items:center;gap:12px;padding:18px 0 12px">
        <div style="width:40px;height:40px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;flex-shrink:0">
            <?= $inicial ?>
        </div>
        <div>
            <div style="font-weight:700;font-size:1.05rem;line-height:1.2"><?= h($f['nome']) ?></div>
            <div class="text-xs text-muted"><?= count($f['itens']) ?> produto(s) disponível(is)</div>
        </div>
    </div>

    <!-- Cards dos produtos do fornecedor -->
    <div class="grid-produtos">
    <?php foreach ($f['itens'] as $sv): ?>
    <div class="card-produto"
         data-nome="<?= h(mb_strtolower($sv['descricao'])) ?>"
         data-cat="<?= h(strtoupper($sv['categoria'])) ?>">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <span class="tag-cat"><?= h(categoria_label(strtoupper($sv['categoria']))) ?></span>
            <span class="preco-destaque">
                R$ <?= number_format($sv['preco'] ?? 0, 2, ',', '.') ?>
                <small>/ <?= h($sv['unidadeMedida']) ?></small>
            </span>
        </div>

        <div class="produto-nome"><?= h($sv['descricao']) ?></div>

        <div class="estoque-info">
            <i class="ph ph-stack"></i>
            <?= h($sv['quantidadeDisponivel']) ?> <?= h($sv['unidadeMedida']) ?> em estoque
        </div>

        <a href="solicitar.php?cat=<?= urlencode(strtoupper($sv['categoria'])) ?>"
           class="btn btn-outline-primary btn-sm btn-full" style="margin-top:auto">
            <i class="ph ph-paper-plane-tilt"></i> Solicitar
        </a>
    </div>
    <?php endforeach; ?>
    </div>

</div>
<?php endforeach; ?>
</div>

<div id="sem-resultado" style="display:none">
    <div class="empty-state">
        <i class="ph ph-magnifying-glass"></i>
        <h3>Nenhum resultado</h3>
        <p>Tente outro termo ou selecione outra categoria.</p>
    </div>
</div>

<?php endif; ?>
</div>

<style>
.pill {
    padding:6px 14px;
    border-radius:20px;
    border:1px solid var(--border);
    background:transparent;
    color:var(--text-muted);
    cursor:pointer;
    font-size:.8rem;
    font-weight:500;
    transition:.15s;
}
.pill:hover { border-color:var(--primary); color:var(--primary); }
.pill.ativo { background:var(--primary); color:#fff; border-color:var(--primary); }

.grid-produtos {
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(240px,1fr));
    gap:12px;
    margin-bottom:8px;
}
.card-produto {
    background:var(--card-bg);
    border:1px solid var(--border);
    border-radius:10px;
    padding:16px;
    display:flex;
    flex-direction:column;
    gap:6px;
    transition:box-shadow .15s, border-color .15s;
}
.card-produto:hover { border-color:var(--primary); box-shadow:0 2px 12px rgba(0,0,0,.08); }

.tag-cat {
    font-size:.7rem;
    font-weight:600;
    padding:3px 8px;
    border-radius:4px;
    background:var(--surface-2,#2a2a3a);
    color:var(--text-muted);
    text-transform:uppercase;
    letter-spacing:.04em;
}
.preco-destaque {
    font-weight:700;
    color:var(--success);
    font-size:1rem;
    white-space:nowrap;
}
.preco-destaque small {
    font-weight:400;
    font-size:.7rem;
    color:var(--text-muted);
}
.produto-nome {
    font-weight:600;
    font-size:.95rem;
    line-height:1.3;
    flex:1;
}
.estoque-info {
    font-size:.78rem;
    color:var(--text-muted);
    display:flex;
    align-items:center;
    gap:4px;
}
.bloco-fornecedor + .bloco-fornecedor {
    border-top:1px solid var(--border);
}
</style>

<script>
let catAtiva = '';

function setCat(btn, cat) {
    catAtiva = cat;
    document.querySelectorAll('.pill').forEach(b => b.classList.remove('ativo'));
    btn.classList.add('ativo');
    filtrar();
}

function filtrar() {
    const termo = document.getElementById('busca').value.toLowerCase().trim();
    let algum = false;

    document.querySelectorAll('.bloco-fornecedor').forEach(bloco => {
        const nomeForn = bloco.dataset.nome;
        let blocoVis = false;

        bloco.querySelectorAll('.card-produto').forEach(card => {
            const ok = (!termo || card.dataset.nome.includes(termo) || nomeForn.includes(termo))
                    && (!catAtiva || card.dataset.cat === catAtiva);
            card.style.display = ok ? '' : 'none';
            if (ok) blocoVis = true;
        });

        bloco.style.display = blocoVis ? '' : 'none';
        if (blocoVis) algum = true;
    });

    document.getElementById('catalogo').style.display    = algum ? '' : 'none';
    document.getElementById('sem-resultado').style.display = algum ? 'none' : '';
}
</script>

<?php render_footer(); ?>
