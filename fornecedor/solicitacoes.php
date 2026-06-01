<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('PRESTADOR');
$user  = get_user();
$token = get_token();

// aceita ou recusa uma solicitação de catálogo diretamente (sem proposta de preço)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solicitacao_id'], $_POST['aceitar'])) {
    $id     = (int)$_POST['solicitacao_id'];
    $aceitar = $_POST['aceitar'] === '1';
    $res    = api("/api/solicitacoes/$id/aceitar", 'PUT', ['aceitar' => $aceitar], $token);
    if ($res['ok']) {
        $msg = $aceitar ? "Pedido #$id aceito! Atualize o rastreio em Minhas Entregas." : "Pedido #$id recusado.";
        set_flash($aceitar ? 'success' : 'warning', $msg);
    } else {
        set_flash('danger', $res['message'] ?? 'Erro ao processar. O pedido pode já ter sido aceito por outro fornecedor.');
    }
    header('Location: solicitacoes.php');
    exit;
}

$res = api('/api/solicitacoes/pendentes', 'GET', null, $token);
$pendentes = $res['ok'] ? ($res['data'] ?? []) : [];

render_head('Oportunidades');
$nav = [
    ['section' => 'Fornecedor'],
    ['href' => 'dashboard.php',    'icon' => 'ph-house',       'label' => 'Dashboard'],
    ['href' => 'servicos.php',     'icon' => 'ph-storefront',  'label' => 'Meus Serviços'],
    ['href' => 'publicar.php',     'icon' => 'ph-plus-circle', 'label' => 'Publicar Serviço'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-bell',        'label' => 'Oportunidades', 'active' => true],
    ['href' => 'entregas.php',     'icon' => 'ph-truck',       'label' => 'Minhas Entregas'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise','label' => 'Atividades'],
];
render_sidebar($nav, $user);
render_page_header(
    'Oportunidades de Entrega',
    count($pendentes) . ' solicitações disponíveis'
);
?>

<style>
.modal-backdrop {
    display:none;
    position:fixed;inset:0;
    background:rgba(0,0,0,.45);
    z-index:1000;
    align-items:center;
    justify-content:center;
}
.modal-backdrop.open { display:flex; }
.modal-box {
    background:#fff;
    color:#111827;
    border-radius:14px;
    padding:28px 32px;
    width:100%;
    max-width:440px;
    box-shadow:0 20px 60px rgba(0,0,0,.2);
}
.modal-box .form-label { color:#374151; }
.modal-box .form-control { color:#111827; background:#f9fafb; }
.modal-title { font-size:1.1rem; font-weight:700; margin-bottom:4px; }
.modal-sub   { font-size:.82rem; color:#6b7280; margin-bottom:20px; }
.modal-actions { display:flex;gap:10px;margin-top:20px; }
</style>

<?php render_flash(); ?>
<div class="page-body">

    <?php if (!$res['ok']): ?>
    <div class="alert alert-danger">
        <i class="ph ph-warning-circle"></i>
        Erro ao carregar oportunidades: <?= h($res['message'] ?? '') ?>
    </div>
    <?php endif; ?>

    <?php if (empty($pendentes)): ?>
    <div class="empty-state">
        <i class="ph ph-bell-slash"></i>
        <h3>Nenhuma oportunidade disponível</h3>
        <p>Quando escolas fizerem solicitações, elas aparecerão aqui.</p>
        <a href="publicar.php" class="btn btn-outline-primary">
            <i class="ph ph-plus"></i> Publicar novo serviço
        </a>
    </div>
    <?php else: ?>

    <div style="display:flex;flex-direction:column;gap:16px">
        <?php foreach ($pendentes as $p):
            $pid    = (int)$p['id'];
            $avulso = !empty($p['avulso']);
            $info   = status_info($p['status'] ?? 'PENDENTE');
        ?>
        <div class="card">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px">
                <!-- Informações da solicitação -->
                <div style="flex:1;min-width:240px">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
                        <span class="badge <?= h($info['class']) ?>">
                            <i class="ph <?= h($info['icon']) ?>"></i> <?= h($info['label']) ?>
                        </span>
                        <span class="badge badge-secondary">
                            <i class="ph ph-tag"></i> <?= h(categoria_label($p['categoria'])) ?>
                        </span>
                        <?php if ($avulso): ?>
                        <span class="badge badge-secondary">
                            <i class="ph ph-pencil-line"></i> Avulso
                        </span>
                        <?php endif; ?>
                    </div>

                    <div class="fw-bold" style="font-size:1.05rem;margin-bottom:4px">
                        Escola: <?= h($p['nomeCliente']) ?>
                    </div>
                    <div class="text-sm text-muted" style="margin-bottom:10px">
                        Solicitação #<?= $pid ?> · <?= format_date($p['dataCriacao'] ?? null) ?>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px">
                        <div>
                            <div class="text-xs text-muted">QUANTIDADE</div>
                            <div class="fw-bold"><?= h($p['quantidade']) ?> <?= h($p['unidadeMedida']) ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-muted">ENTREGA DESEJADA</div>
                            <div class="fw-bold"><?= format_date($p['dataEntregaDesejada'] ?? null) ?></div>
                        </div>
                        <?php if ($p['descricao'] ?? ''): ?>
                        <div style="grid-column:1/-1">
                            <div class="text-xs text-muted">DESCRIÇÃO</div>
                            <div class="text-sm"><?= h($p['descricao']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Botões de ação -->
                <div style="display:flex;flex-direction:column;gap:8px;min-width:160px">
                    <?php if ($avulso): ?>
                    <!-- Item avulso: abre modal para enviar proposta com valor -->
                    <button class="btn btn-primary btn-full"
                        onclick="abrirModal(<?= $pid ?>, '<?= h($p['nomeCliente']) ?>')">
                        <i class="ph ph-paper-plane-tilt"></i> Enviar Proposta
                    </button>
                    <?php else: ?>
                    <!-- Catálogo: aceita ou recusa direto, sem proposta -->
                    <form method="POST">
                        <input type="hidden" name="solicitacao_id" value="<?= $pid ?>">
                        <input type="hidden" name="aceitar" value="1">
                        <button type="submit" class="btn btn-success btn-full"
                            onclick="this.innerHTML='<span class=\'spinner\'></span> Aceitando...'">
                            <i class="ph ph-check-circle"></i> Aceitar Pedido
                        </button>
                    </form>
                    <form method="POST" onsubmit="return confirm('Recusar este pedido?')">
                        <input type="hidden" name="solicitacao_id" value="<?= $pid ?>">
                        <input type="hidden" name="aceitar" value="0">
                        <button type="submit" class="btn btn-outline btn-full btn-sm">
                            <i class="ph ph-x-circle"></i> Recusar
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal para o fornecedor enviar uma proposta de preço (só para itens avulsos) -->
<div class="modal-backdrop" id="modal-proposta">
    <div class="modal-box">
        <div class="modal-title">Enviar Proposta de Valor</div>
        <div class="modal-sub" id="modal-sub"></div>

        <div id="modal-error" class="alert alert-danger" style="display:none;margin-bottom:16px">
            <i class="ph ph-warning-circle"></i>
            <span id="modal-error-msg"></span>
        </div>

        <div class="form-group">
            <label class="form-label" style="display:block;margin-bottom:6px">Valor Total da Entrega (R$)</label>
            <input type="number" id="valor-input" class="form-control"
                placeholder="0,00" step="0.01" min="0.01" required>
        </div>
        <div class="form-group" style="margin-top:12px">
            <label class="form-label" style="display:block;margin-bottom:6px">Observações (opcional)</label>
            <textarea id="obs-input" class="form-control" rows="3"
                placeholder="Prazo, condições, etc."></textarea>
        </div>

        <div class="modal-actions">
            <button class="btn btn-primary" id="btn-enviar" onclick="enviarProposta()">
                <i class="ph ph-paper-plane-tilt"></i> Enviar
            </button>
            <button class="btn btn-outline" onclick="fecharModal()">Cancelar</button>
        </div>
    </div>
</div>

<script>
const API_BASE = '';
const TOKEN    = '<?= h($token) ?>';
let solicitacaoAtual = null;

function abrirModal(id, nomeEscola) {
    solicitacaoAtual = id;
    document.getElementById('modal-sub').textContent = 'Solicitação #' + id + ' — ' + nomeEscola;
    document.getElementById('valor-input').value = '';
    document.getElementById('obs-input').value   = '';
    document.getElementById('modal-error').style.display = 'none';
    document.getElementById('modal-proposta').classList.add('open');
    setTimeout(() => document.getElementById('valor-input').focus(), 50);
}

function fecharModal() {
    document.getElementById('modal-proposta').classList.remove('open');
    solicitacaoAtual = null;
}

document.getElementById('modal-proposta').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
});

async function enviarProposta() {
    const valor = parseFloat(document.getElementById('valor-input').value);
    const obs   = document.getElementById('obs-input').value.trim();

    if (!valor || valor <= 0) { mostrarErro('Informe um valor maior que zero.'); return; }

    const btn = document.getElementById('btn-enviar');
    btn.innerHTML = '<span class="spinner"></span> Enviando...';
    btn.disabled  = true;

    try {
        const res = await fetch(API_BASE + '/api/solicitacoes/' + solicitacaoAtual + '/orcamentos', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + TOKEN
            },
            body: JSON.stringify({ valorTotal: valor, observacoes: obs || null })
        });
        const data = await res.json();
        if (res.ok) { fecharModal(); location.reload(); }
        else mostrarErro(data.mensagem || data.message || 'Erro ao enviar proposta.');
    } catch (e) {
        mostrarErro('Erro de conexão. Verifique se o servidor está online.');
    } finally {
        btn.innerHTML = '<i class="ph ph-paper-plane-tilt"></i> Enviar';
        btn.disabled  = false;
    }
}

function mostrarErro(msg) {
    document.getElementById('modal-error-msg').textContent = msg;
    document.getElementById('modal-error').style.display = 'flex';
}
</script>

<?php render_footer(); ?>
