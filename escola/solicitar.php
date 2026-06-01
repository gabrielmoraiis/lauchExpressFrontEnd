<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('CLIENTE');
$user  = get_user();
$token = get_token();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $modo      = $_POST['modo'] ?? 'catalogo';
    $categoria = $_POST['categoria'] ?? '';
    $quantidade= $_POST['quantidade'] ?? '';
    $unidade   = $_POST['unidadeMedida'] ?? '';
    $data      = $_POST['dataEntregaDesejada'] ?? '';
    $descricao = trim($_POST['descricao'] ?? '');

    if (!$categoria)          $errors[] = 'Categoria é obrigatória.';
    if ((int)$quantidade < 1) $errors[] = 'Quantidade deve ser maior que zero.';
    if (!$unidade)            $errors[] = 'Unidade de medida é obrigatória.';
    if (!$data)               $errors[] = 'Data de entrega é obrigatória.';
    if ($modo === 'avulso' && !$descricao) $errors[] = 'Descreva o item que está solicitando.';

    if (empty($errors)) {
        $dt = new DateTime($data);
        $payload = [
            'categoria'           => $categoria,
            'quantidade'          => (int)$quantidade,
            'unidadeMedida'       => $unidade,
            'dataEntregaDesejada' => $dt->format('Y-m-d\TH:i:s'),
            'avulso'              => ($modo === 'avulso'),
        ];
        if ($descricao) $payload['descricao'] = $descricao;

        $res = api('/api/solicitacoes', 'POST', $payload, $token);
        if ($res['ok']) {
            $id = $res['data']['id'] ?? null;
            set_flash('success', 'Solicitação criada com sucesso!');
            header('Location: ' . ($id ? "solicitacao.php?id=$id" : 'solicitacoes.php'));
            exit;
        }
        $errors[] = $res['message'] ?? 'Erro ao criar solicitação.';
    }
}

$res_prod = api('/api/servicos', 'GET', null, $token);
$produtos  = array_values(array_filter(
    $res_prod['ok'] ? ($res_prod['data'] ?? []) : [],
    fn($p) => $p['disponivel'] ?? false
));

render_head('Nova Solicitação');
$nav = [
    ['href' => 'dashboard.php',    'icon' => 'ph-house',         'label' => 'Dashboard'],
    ['href' => 'solicitar.php',    'icon' => 'ph-plus-circle',   'label' => 'Nova Solicitação', 'active' => true],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-list-bullets',  'label' => 'Solicitações'],
    ['href' => 'servicos.php',     'icon' => 'ph-storefront',    'label' => 'Catálogo'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise','label' => 'Atividades'],
];
render_sidebar($nav, $user);
?>
<style>
/* ── Abas de navegação (catálogo / item avulso) ── */
.tabs { display:flex; gap:2px; background:var(--bg-card-2); border-radius:10px; padding:3px; margin-bottom:24px; width:fit-content; }
.tab-btn {
    padding:8px 22px; border-radius:8px; border:none; font-size:.88rem; font-weight:600;
    cursor:pointer; font-family:inherit; color:var(--text-muted); background:transparent;
    transition:background .15s, color .15s; display:flex; align-items:center; gap:7px;
}
.tab-btn.active { background:var(--bg-card); color:var(--text); box-shadow:0 1px 4px rgba(0,0,0,.3); }
.tab-btn i { font-size:1rem; }

/* ── Lista de produtos do catálogo ── */
.prod-search {
    position:relative; margin-bottom:10px;
}
.prod-search i {
    position:absolute; left:11px; top:50%; transform:translateY(-50%);
    color:var(--text-muted); pointer-events:none; font-size:1rem;
}
.prod-search input { padding-left:36px; }

.prod-lista {
    border:1px solid var(--border); border-radius:10px; overflow:hidden;
    max-height:380px; overflow-y:auto;
}
.prod-row {
    display:flex; align-items:center; gap:12px; padding:11px 14px;
    border-bottom:1px solid var(--border-light); cursor:pointer;
    transition:background .12s; position:relative;
}
.prod-row:last-child { border-bottom:none; }
.prod-row:hover { background:rgba(255,255,255,.04); }
.prod-row.selected { background:var(--primary-faint); }
.prod-row.selected::before {
    content:''; position:absolute; left:0; top:0; bottom:0;
    width:3px; background:var(--primary); border-radius:0 2px 2px 0;
}

.prod-info { flex:1; min-width:0; }
.prod-nome { font-size:.88rem; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.prod-sub  { font-size:.74rem; color:var(--text-muted); margin-top:1px; }

.prod-preco { font-size:.88rem; font-weight:700; color:var(--success); white-space:nowrap; }
.prod-preco small { font-weight:400; font-size:.7rem; color:var(--text-muted); }

.prod-filtros {
    display:flex; gap:6px; flex-wrap:wrap; margin-bottom:10px;
}
.pf { padding:4px 11px; border-radius:14px; border:1px solid var(--border);
    background:transparent; color:var(--text-muted); font-size:.76rem; font-weight:500;
    cursor:pointer; transition:.12s; }
.pf:hover { border-color:var(--primary); color:var(--primary); }
.pf.on { background:var(--primary); color:#fff; border-color:var(--primary); }

/* ── Banner que aparece quando um produto é selecionado ── */
.sel-banner {
    display:flex; align-items:center; gap:12px; padding:12px 14px;
    background:var(--primary-faint); border:1px solid rgba(232,96,26,.35);
    border-radius:9px; margin-bottom:18px;
}
.sel-banner-info { flex:1; min-width:0; }
.sel-banner-nome { font-weight:700; font-size:.9rem; }
.sel-banner-sub  { font-size:.76rem; color:var(--text-muted); }
.sel-clear { background:none; border:none; cursor:pointer; color:var(--text-muted);
    padding:4px; border-radius:4px; transition:.12s; }
.sel-clear:hover { color:var(--danger); background:var(--danger-faint); }

/* ── Layout da página: lista à esquerda, formulário à direita ── */
.sol-wrap { display:grid; grid-template-columns:1fr 360px; gap:24px; align-items:start; }
@media(max-width:860px){ .sol-wrap{ grid-template-columns:1fr; } .form-panel{ position:static !important; } }
.form-panel { position:sticky; top:20px; }
</style>

<div class="page-header">
    <button class="hamburger" id="sidebar-toggle" aria-label="Menu"><i class="ph ph-list"></i></button>
    <div>
        <div class="page-title">Nova Solicitação</div>
        <div class="page-subtitle">Escolha um produto do catálogo ou solicite um item avulso</div>
    </div>
</div>

<?php render_flash(); ?>

<div class="page-body">

<?php if ($errors): ?>
<div class="alert alert-danger" style="margin-bottom:20px">
    <i class="ph ph-warning-circle"></i>
    <div><?= implode('<br>', array_map('h', $errors)) ?></div>
</div>
<?php endif; ?>

<!-- Abas -->
<div class="tabs">
    <button class="tab-btn active" id="tab-cat" onclick="setTab('catalogo')">
        <i class="ph ph-storefront"></i> Catálogo
    </button>
    <button class="tab-btn" id="tab-av" onclick="setTab('avulso')">
        <i class="ph ph-pencil-line"></i> Item avulso
    </button>
</div>

<!-- ═══════════════════════════════════════════════════════
     PAINEL: CATÁLOGO DE PRODUTOS
═══════════════════════════════════════════════════════ -->
<div id="painel-catalogo">
<div class="sol-wrap">

    <!-- Coluna esquerda: lista de produtos para escolher -->
    <div>
        <div class="prod-search">
            <i class="ph ph-magnifying-glass"></i>
            <input id="busca" class="form-control" type="text" placeholder="Buscar produto ou fornecedor..." oninput="filtrar()">
        </div>

        <div class="prod-filtros">
            <button class="pf on" onclick="setCat(this,'')">Todos</button>
            <?php global $CATEGORIAS_LABEL; foreach ($CATEGORIAS_LABEL as $k => $v): ?>
            <button class="pf" onclick="setCat(this,'<?= h($k) ?>')"><?= h($v) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="prod-lista" id="prod-lista">
        <?php if (empty($produtos)): ?>
            <div style="padding:32px;text-align:center;color:var(--text-muted)">
                <i class="ph ph-storefront" style="font-size:2rem;display:block;margin-bottom:8px;color:var(--text-subtle)"></i>
                Nenhum produto disponível no momento
            </div>
        <?php else:
            foreach ($produtos as $p):
        ?>
        <div class="prod-row"
             id="row-<?= (int)$p['id'] ?>"
             data-nome="<?= h(mb_strtolower($p['descricao'])) ?>"
             data-forn="<?= h(mb_strtolower($p['nomePrestador'])) ?>"
             data-cat="<?= h(strtoupper($p['categoria'])) ?>"
             onclick="selProd(
                 <?= (int)$p['id'] ?>,
                 '<?= addslashes(h($p['descricao'])) ?>',
                 '<?= h(strtoupper($p['categoria'])) ?>',
                 '<?= h($p['unidadeMedida']) ?>',
                 <?= (float)$p['preco'] ?>,
                 <?= (int)$p['quantidadeDisponivel'] ?>,
                 '<?= addslashes(h($p['nomePrestador'])) ?>'
             )">
            <div class="prod-info">
                <div class="prod-nome"><?= h($p['descricao']) ?></div>
                <div class="prod-sub"><?= h($p['nomePrestador']) ?> · <?= h($p['quantidadeDisponivel']) ?> <?= h($p['unidadeMedida']) ?> em estoque</div>
            </div>
            <div class="prod-preco">
                R$ <?= number_format($p['preco'], 2, ',', '.') ?><br>
                <small>/ <?= h($p['unidadeMedida']) ?></small>
            </div>
        </div>
        <?php endforeach; endif; ?>
        </div>

        <div id="sem-resultado" style="display:none;padding:24px;text-align:center;color:var(--text-muted);border:1px solid var(--border);border-radius:10px;margin-top:8px">
            Nenhum produto encontrado. Use "Item avulso" para solicitar livremente.
        </div>
    </div>

    <!-- Coluna direita: formulário de quantidade e data -->
    <div class="form-panel">
        <form method="POST" id="form-cat">
            <input type="hidden" name="modo" value="catalogo">
            <input type="hidden" name="categoria"    id="cat-cat">
            <input type="hidden" name="unidadeMedida" id="cat-un">

            <div class="card">
                <!-- Banner exibido quando um produto está selecionado -->
                <div id="sel-banner" class="sel-banner" style="display:none">
                    <div style="width:36px;height:36px;border-radius:8px;background:var(--primary);display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0">
                        <i class="ph ph-check-fat"></i>
                    </div>
                    <div class="sel-banner-info">
                        <div class="sel-banner-nome" id="sel-nome">—</div>
                        <div class="sel-banner-sub"  id="sel-sub">—</div>
                    </div>
                    <button type="button" class="sel-clear" onclick="limpar()" title="Remover seleção"><i class="ph ph-x"></i></button>
                </div>

                <div id="aviso-sel" style="padding:20px;text-align:center;color:var(--text-muted);font-size:.88rem">
                    <i class="ph ph-arrow-left" style="margin-right:6px"></i>Selecione um produto ao lado
                </div>

                <div id="form-campos" style="display:none">
                    <div class="form-group">
                        <label class="form-label">Quantidade</label>
                        <input type="number" name="quantidade" id="cat-qtd" class="form-control" min="1" placeholder="Ex: 50" required>
                        <div class="form-hint" id="cat-estoque"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Data de entrega desejada</label>
                        <input type="datetime-local" name="dataEntregaDesejada" class="form-control"
                               min="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full btn-lg" id="btn-cat">
                        <i class="ph ph-paper-plane-tilt"></i> Enviar Solicitação
                    </button>
                </div>
            </div>
        </form>
    </div>

</div>
</div><!-- #painel-catalogo -->


<!-- ═══════════════════════════════════════════════════════
     PAINEL: ITEM AVULSO (solicitação sem produto do catálogo)
═══════════════════════════════════════════════════════ -->
<div id="painel-avulso" style="display:none; max-width:580px">
    <form method="POST" id="form-av">
        <input type="hidden" name="modo" value="avulso">
        <div class="card">
            <div class="card-title"><i class="ph ph-pencil-line"></i> Solicitar item avulso</div>

            <div class="form-group">
                <label class="form-label">Nome / descrição do item <span style="color:var(--danger)">*</span></label>
                <input type="text" name="descricao" class="form-control"
                       placeholder="Ex: Feijão preto orgânico, Arroz integral tipo 2..." required
                       value="<?= h($_POST['descricao'] ?? '') ?>">
                <div class="form-hint">Seja específico: tipo, qualidade, embalagem desejada.</div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Categoria <span style="color:var(--danger)">*</span></label>
                    <select name="categoria" class="form-control" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($CATEGORIAS_LABEL as $k => $v): ?>
                        <option value="<?= h($k) ?>" <?= ($_POST['categoria'] ?? '') === $k ? 'selected' : '' ?>><?= h($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Unidade de medida <span style="color:var(--danger)">*</span></label>
                    <select name="unidadeMedida" class="form-control" required>
                        <option value="">Selecione...</option>
                        <?php global $UNIDADES; foreach ($UNIDADES as $u): ?>
                        <option value="<?= h($u) ?>" <?= ($_POST['unidadeMedida'] ?? '') === $u ? 'selected' : '' ?>><?= h($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Quantidade <span style="color:var(--danger)">*</span></label>
                    <input type="number" name="quantidade" class="form-control" min="1"
                           placeholder="Ex: 100" required value="<?= h($_POST['quantidade'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Data de entrega <span style="color:var(--danger)">*</span></label>
                    <input type="datetime-local" name="dataEntregaDesejada" class="form-control"
                           min="<?= date('Y-m-d\TH:i') ?>" required
                           value="<?= h($_POST['dataEntregaDesejada'] ?? '') ?>">
                </div>
            </div>

            <div style="display:flex;gap:10px">
                <button type="submit" class="btn btn-primary btn-lg" style="flex:1" id="btn-av">
                    <i class="ph ph-paper-plane-tilt"></i> Enviar Solicitação
                </button>
                <a href="solicitacoes.php" class="btn btn-outline btn-lg">Cancelar</a>
            </div>
        </div>
    </form>
</div>

</div><!-- .page-body -->

<script>
let catAtiva = '', prodSel = null, prodEstoque = 0;

/* ── Troca de aba (catálogo ou avulso) ── */
function setTab(t) {
    document.getElementById('painel-catalogo').style.display = t === 'catalogo' ? '' : 'none';
    document.getElementById('painel-avulso').style.display   = t === 'avulso'   ? '' : 'none';
    document.getElementById('tab-cat').classList.toggle('active', t === 'catalogo');
    document.getElementById('tab-av').classList.toggle('active',  t === 'avulso');
}

/* ── Filtra os produtos pela categoria clicada ── */
function setCat(btn, cat) {
    catAtiva = cat;
    document.querySelectorAll('.pf').forEach(b => b.classList.remove('on'));
    btn.classList.add('on');
    filtrar();
}

/* ── Filtra os produtos enquanto o usuário digita na busca ── */
function filtrar() {
    const t = document.getElementById('busca').value.toLowerCase().trim();
    let n = 0;
    document.querySelectorAll('.prod-row').forEach(r => {
        const ok = (!t || r.dataset.nome.includes(t) || r.dataset.forn.includes(t))
                && (!catAtiva || r.dataset.cat === catAtiva);
        r.style.display = ok ? '' : 'none';
        if (ok) n++;
    });
    document.getElementById('prod-lista').style.display    = n ? '' : 'none';
    document.getElementById('sem-resultado').style.display = n ? 'none' : '';
}

/* ── Registra o produto escolhido e preenche o formulário ── */
function selProd(id, nome, cat, un, preco, estoque, forn) {
    document.querySelectorAll('.prod-row').forEach(r => r.classList.remove('selected'));
    document.getElementById('row-' + id).classList.add('selected');
    prodSel    = id;
    prodEstoque = estoque;

    document.getElementById('cat-cat').value = cat;
    document.getElementById('cat-un').value  = un;

    document.getElementById('sel-nome').textContent = nome;
    document.getElementById('sel-sub').textContent  = forn + ' · R$ ' + preco.toFixed(2).replace('.', ',') + ' / ' + un;
    document.getElementById('cat-estoque').textContent = 'Estoque disponível: ' + estoque + ' ' + un;

    const qtdInput = document.getElementById('cat-qtd');
    qtdInput.max = estoque;
    qtdInput.value = '';
    qtdInput.setCustomValidity('');

    document.getElementById('sel-banner').style.display  = 'flex';
    document.getElementById('aviso-sel').style.display   = 'none';
    document.getElementById('form-campos').style.display = '';
    qtdInput.focus();
}

document.getElementById('cat-qtd').addEventListener('input', function () {
    const qtd = parseInt(this.value, 10);
    if (prodEstoque > 0 && qtd > prodEstoque) {
        this.setCustomValidity('Quantidade máxima disponível em estoque: ' + prodEstoque);
    } else {
        this.setCustomValidity('');
    }
    this.reportValidity();
});

/* ── Remove a seleção de produto e volta ao estado inicial ── */
function limpar() {
    prodSel = null;
    document.querySelectorAll('.prod-row').forEach(r => r.classList.remove('selected'));
    document.getElementById('sel-banner').style.display  = 'none';
    document.getElementById('aviso-sel').style.display   = '';
    document.getElementById('form-campos').style.display = 'none';
    document.getElementById('cat-cat').value = '';
    document.getElementById('cat-un').value  = '';
}

/* ── Mostra o spinner nos botões enquanto o formulário está sendo enviado ── */
['form-cat','form-av'].forEach(id => {
    const f = document.getElementById(id);
    if (f) f.addEventListener('submit', function() {
        const btn = this.querySelector('[type=submit]');
        btn.innerHTML = '<span class="spinner"></span> Enviando...';
        btn.disabled = true;
    });
});

/* ── Se houve erro e o modo era avulso, reabre a aba certa ── */
<?php if (!empty($errors) && ($_POST['modo'] ?? '') === 'avulso'): ?>
setTab('avulso');
<?php endif; ?>
</script>

<?php render_footer(); ?>
