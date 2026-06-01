<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('CLIENTE');
$user  = get_user();
$token = get_token();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: solicitacoes.php'); exit; }

// aprova um orçamento quando a escola clica no botão de aprovar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aprovar_orcamento_id'])) {
    $oid = (int)$_POST['aprovar_orcamento_id'];
    $res = api("/api/orcamentos/$oid/aprovar", 'PUT', null, $token);
    if ($res['ok']) {
        set_flash('success', 'Proposta aprovada! O fornecedor foi notificado e o pedido está em andamento.');
    } else {
        set_flash('danger', $res['message'] ?? 'Erro ao aprovar proposta.');
    }
    header("Location: solicitacao.php?id=$id");
    exit;
}

$res = api("/api/solicitacoes/$id", 'GET', null, $token);
if (!$res['ok']) { set_flash('danger', 'Solicitação não encontrada.'); header('Location: solicitacoes.php'); exit; }
$s = $res['data'];

$avulso = !empty($s['avulso']);

// busca os orçamentos só quando a solicitação é avulsa (com proposta de preço)
$orcamentos = [];
if ($avulso && in_array($s['status'] ?? '', ['EM_ORCAMENTO', 'ACEITA', 'INSUMOS_PREPARADOS', 'EM_ROTA_ENTREGA', 'ENTREGUE_ESCOLA'])) {
    $or = api("/api/solicitacoes/$id/orcamentos", 'GET', null, $token);
    $orcamentos = $or['ok'] ? ($or['data'] ?? []) : [];
}

// busca fornecedores compatíveis só para solicitações de catálogo (não avulsas)
$matching = [];
if (!$avulso && ($s['status'] ?? '') === 'PENDENTE') {
    $mr = api("/api/solicitacoes/$id/matching", 'GET', null, $token);
    $matching = $mr['ok'] ? ($mr['data'] ?? []) : [];
}

// etapas do rastreio em ordem, usadas para montar a linha do tempo
$steps = [
    'PENDENTE'           => ['label' => 'Pendente',          'desc' => 'Aguardando propostas de fornecedores'],
    'EM_ORCAMENTO'       => ['label' => 'Em Orçamento',      'desc' => 'Propostas recebidas — aguardando sua aprovação'],
    'ACEITA'             => ['label' => 'Aceita',            'desc' => 'Fornecedor confirmado'],
    'INSUMOS_PREPARADOS' => ['label' => 'Insumos Preparados','desc' => 'Fornecedor preparou os itens'],
    'EM_ROTA_ENTREGA'    => ['label' => 'Em Rota de Entrega','desc' => 'Caminhão a caminho'],
    'ENTREGUE_ESCOLA'    => ['label' => 'Entregue na Escola','desc' => 'Merenda recebida com sucesso'],
];
$step_keys   = array_keys($steps);
$current_idx = array_search($s['status'], $step_keys);
if ($current_idx === false) $current_idx = -1;

render_head("Solicitação #$id");
$nav = [
    ['section' => 'Escola'],
    ['href' => 'dashboard.php',    'icon' => 'ph-house',            'label' => 'Dashboard'],
    ['href' => 'solicitar.php',    'icon' => 'ph-plus-circle',      'label' => 'Nova Solicitação'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-list-bullets',     'label' => 'Minhas Solicitações', 'active' => true],
    ['href' => 'servicos.php',     'icon' => 'ph-magnifying-glass', 'label' => 'Catálogo de Serviços'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise',  'label' => 'Atividades'],
];
render_sidebar($nav, $user);
render_page_header(
    "Solicitação #$id",
    categoria_label($s['categoria'] ?? '') . ' — ' . status_info($s['status'] ?? 'PENDENTE')['label'],
    '<a href="solicitacoes.php" class="btn btn-outline"><i class="ph ph-arrow-left"></i> Voltar</a>'
);
?>

<?php render_flash(); ?>
<div class="page-body">

    <div class="grid-2">
        <!-- Coluna esquerda: informações do pedido e linha do tempo -->
        <div style="display:flex;flex-direction:column;gap:20px">

            <!-- Card com o status atual da solicitação -->
            <?php $info = status_info($s['status'] ?? 'PENDENTE'); ?>
            <div class="card" style="border-color:var(--primary)">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
                    <div>
                        <div class="text-muted text-sm" style="margin-bottom:4px">Status atual</div>
                        <span class="badge <?= h($info['class']) ?>" style="font-size:.9rem;padding:6px 14px">
                            <i class="ph <?= h($info['icon']) ?>"></i>
                            <?= h($info['label']) ?>
                        </span>
                    </div>
                    <?php if ($s['nomePrestador'] ?? null): ?>
                    <div style="text-align:right">
                        <div class="text-muted text-sm">Fornecedor</div>
                        <div style="font-weight:600"><?= h($s['nomePrestador']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Detalhes do pedido: categoria, quantidade, datas -->
            <div class="card">
                <div class="card-title"><i class="ph ph-clipboard-text"></i> Detalhes do Pedido</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:4px">CATEGORIA</div>
                        <div class="fw-bold"><?= h(categoria_label($s['categoria'])) ?></div>
                    </div>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:4px">QUANTIDADE</div>
                        <div class="fw-bold"><?= h($s['quantidade']) ?> <?= h($s['unidadeMedida']) ?></div>
                    </div>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:4px">ENTREGA DESEJADA</div>
                        <div><?= format_date($s['dataEntregaDesejada'] ?? null) ?></div>
                    </div>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:4px">CRIADA EM</div>
                        <div><?= format_date($s['dataCriacao'] ?? null) ?></div>
                    </div>
                    <?php if ($s['dataAceite'] ?? null): ?>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:4px">ACEITA EM</div>
                        <div><?= format_date($s['dataAceite']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($s['dataEntregue'] ?? null): ?>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:4px">ENTREGUE EM</div>
                        <div class="text-success fw-bold"><?= format_date($s['dataEntregue']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Linha do tempo de rastreio do pedido -->
            <div class="card">
                <div class="card-title"><i class="ph ph-path"></i> Rastreio (RN02)</div>
                <div class="timeline">
                    <?php foreach ($steps as $key => $step):
                        $idx      = array_search($key, $step_keys);
                        $is_done  = $idx < $current_idx;
                        $is_act   = $idx === $current_idx;
                        $class    = $is_done ? 'done' : ($is_act ? 'active' : '');
                        $dot_icon = $is_done ? 'ph-check' : ($is_act ? 'ph-circle-notch' : 'ph-circle');
                    ?>
                    <div class="timeline-item <?= $class ?>">
                        <div class="timeline-dot"><i class="ph <?= $dot_icon ?>"></i></div>
                        <div class="timeline-label"><?= h($step['label']) ?></div>
                        <div class="timeline-date"><?= h($step['desc']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Coluna direita: orçamentos ou fornecedores compatíveis -->
        <div>

            <?php if ($avulso && ($s['status'] ?? '') === 'EM_ORCAMENTO'): ?>
            <!-- ── Proposta avulsa aguardando aprovação da escola ── -->
            <div class="card">
                <div class="card-title">
                    <i class="ph ph-currency-circle-dollar"></i>
                    Propostas Recebidas
                    <span class="badge badge-warning" style="margin-left:auto;font-size:.72rem">
                        Aguardando sua aprovação
                    </span>
                </div>

                <?php if (empty($orcamentos)): ?>
                <div class="empty-state" style="padding:30px">
                    <i class="ph ph-hourglass"></i>
                    <h3>Aguardando propostas</h3>
                    <p>Fornecedores ainda estão enviando propostas.</p>
                </div>
                <?php else: ?>
                <p class="text-sm text-muted" style="margin-bottom:14px">
                    Compare as propostas abaixo e aprove a que melhor atender sua escola.
                    As demais serão automaticamente recusadas.
                </p>
                <div style="display:flex;flex-direction:column;gap:12px">
                    <?php foreach ($orcamentos as $o): ?>
                    <div class="card card-sm" style="background:var(--bg-card-2)">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap">
                            <div>
                                <div class="fw-bold" style="margin-bottom:2px"><?= h($o['nomePrestador']) ?></div>
                                <?php if ($o['observacoes'] ?? ''): ?>
                                <div class="text-sm text-muted" style="margin-bottom:6px"><?= h($o['observacoes']) ?></div>
                                <?php endif; ?>
                                <div class="text-xs text-muted">
                                    Enviada em <?= format_date($o['dataCriacao'] ?? null) ?>
                                </div>
                            </div>
                            <div style="text-align:right;flex-shrink:0">
                                <div style="font-size:1.3rem;font-weight:800;color:var(--primary)">
                                    R$ <?= number_format((float)($o['valorTotal'] ?? 0), 2, ',', '.') ?>
                                </div>
                                <div class="text-xs text-muted" style="margin-bottom:8px">valor total</div>
                                <form method="POST"
                                    onsubmit="return confirm('Aprovar a proposta de <?= h($o['nomePrestador']) ?> por R$ <?= number_format((float)($o['valorTotal'] ?? 0), 2, ',', '.') ?>?')">
                                    <input type="hidden" name="aprovar_orcamento_id" value="<?= (int)$o['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="ph ph-check-circle"></i> Aprovar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php elseif ($avulso && !empty($orcamentos)): ?>
            <!-- ── Propostas avulsas já decididas (aprovada ou recusada) ── -->
            <div class="card">
                <div class="card-title">
                    <i class="ph ph-currency-circle-dollar"></i> Propostas
                </div>
                <div style="display:flex;flex-direction:column;gap:12px">
                    <?php foreach ($orcamentos as $o):
                        $oStatus = $o['status'] ?? 'PENDENTE';
                        $oBadge  = match($oStatus) {
                            'APROVADO'  => 'badge-success',
                            'REJEITADO' => 'badge-danger',
                            default     => 'badge-warning',
                        };
                        $oLabel = match($oStatus) {
                            'APROVADO'  => 'Aprovada',
                            'REJEITADO' => 'Recusada',
                            default     => 'Pendente',
                        };
                    ?>
                    <div class="card card-sm" style="background:var(--bg-card-2)">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
                            <div>
                                <div class="fw-bold"><?= h($o['nomePrestador']) ?></div>
                                <?php if ($o['observacoes'] ?? ''): ?>
                                <div class="text-sm text-muted"><?= h($o['observacoes']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div style="text-align:right">
                                <div style="font-size:1.1rem;font-weight:700">
                                    R$ <?= number_format((float)($o['valorTotal'] ?? 0), 2, ',', '.') ?>
                                </div>
                                <span class="badge <?= $oBadge ?>" style="margin-top:4px"><?= $oLabel ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php elseif (!$avulso): ?>
            <!-- ── Fornecedores compatíveis com a solicitação de catálogo ── -->
            <div class="card">
                <div class="card-title">
                    <i class="ph ph-intersect"></i>
                    Fornecedores Compatíveis
                </div>

                <?php if (empty($matching)): ?>
                <div class="empty-state" style="padding:30px">
                    <i class="ph ph-magnifying-glass"></i>
                    <h3>Nenhum fornecedor compatível</h3>
                    <p>Não há fornecedores cadastrados com esta categoria. Aguarde novos cadastros.</p>
                </div>
                <?php else: ?>
                <p class="text-sm text-muted" style="margin-bottom:14px">
                    <i class="ph ph-check-circle" style="color:var(--success)"></i>
                    <?= count($matching) ?> fornecedor(es) compatível(is) — eles podem enviar propostas a qualquer momento.
                </p>
                <div style="display:flex;flex-direction:column;gap:12px">
                    <?php foreach ($matching as $m): ?>
                    <div class="card card-sm" style="background:var(--bg-card-2)">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px">
                            <div>
                                <div class="fw-bold"><?= h($m['nomePrestador']) ?></div>
                                <div class="text-sm text-muted"><?= h($m['descricao']) ?></div>
                                <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap">
                                    <span class="badge badge-secondary">
                                        <i class="ph ph-tag"></i><?= h(categoria_label($m['categoria'])) ?>
                                    </span>
                                    <span class="badge badge-secondary">
                                        <i class="ph ph-package"></i>
                                        <?= h($m['quantidadeDisponivel']) ?> <?= h($m['unidadeMedida']) ?>
                                    </span>
                                </div>
                            </div>
                            <div style="text-align:right;flex-shrink:0">
                                <div class="text-sm fw-bold" style="color:var(--success)">
                                    R$ <?= number_format($m['preco'] ?? 0, 2, ',', '.') ?>
                                </div>
                                <div class="text-xs text-muted">por unidade</div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php render_footer(); ?>
