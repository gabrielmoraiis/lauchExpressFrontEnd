<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('CLIENTE');
$user  = get_user();
$token = get_token();

// busca as solicitações da escola logada
$res = api('/api/solicitacoes/minhas', 'GET', null, $token);
$solicitacoes = $res['ok'] ? ($res['data'] ?? []) : [];

// conta quantas solicitações existem em cada situação para os cards de resumo
$stats = ['total' => count($solicitacoes), 'pendente' => 0, 'em_transito' => 0, 'entregue' => 0];
foreach ($solicitacoes as $s) {
    $st = $s['status'] ?? '';
    if ($st === 'PENDENTE') $stats['pendente']++;
    if (in_array($st, ['ACEITA','INSUMOS_PREPARADOS','EM_ROTA_ENTREGA'])) $stats['em_transito']++;
    if ($st === 'ENTREGUE_ESCOLA') $stats['entregue']++;
}

// pega as 5 mais recentes para mostrar na tabela do dashboard
$recent = array_slice(array_reverse($solicitacoes), 0, 5);

render_head('Dashboard');
$nav = [
    ['href' => 'dashboard.php',    'icon' => 'ph-house',              'label' => 'Dashboard',          'active' => true],
    ['href' => 'solicitar.php',    'icon' => 'ph-plus-circle',        'label' => 'Nova Solicitação'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-list-bullets',       'label' => 'Minhas Solicitações'],
    ['href' => 'servicos.php',     'icon' => 'ph-magnifying-glass',   'label' => 'Catálogo de Serviços'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise',    'label' => 'Atividades'],
];
render_sidebar($nav, $user);
?>

<?php render_flash(); ?>
<div class="page-header">
    <button class="hamburger" id="sidebar-toggle" aria-label="Menu"><i class="ph ph-list"></i></button>
    <div>
        <div class="page-title">Olá, <?= h(explode(' ', $user['nome'])[0]) ?></div>
        <div class="page-subtitle">Bem-vindo ao painel da escola</div>
    </div>
    <a href="solicitar.php" class="btn btn-primary">
        <i class="ph ph-plus"></i> Nova Solicitação
    </a>
</div>

<div class="page-body">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="ph ph-clipboard-text"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total de Pedidos</div>
            </div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="ph ph-clock"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $stats['pendente'] ?></div>
                <div class="stat-label">Aguardando Fornecedor</div>
            </div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon"><i class="ph ph-truck"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $stats['em_transito'] ?></div>
                <div class="stat-label">Em Trânsito</div>
            </div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="ph ph-check-fat"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $stats['entregue'] ?></div>
                <div class="stat-label">Entregues</div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom:20px">
        <div class="card-title">
            <i class="ph ph-clock-counter-clockwise"></i>
            Pedidos Recentes
        </div>

        <?php if (empty($recent)): ?>
        <div class="empty-state">
            <i class="ph ph-clipboard-text"></i>
            <h3>Nenhuma solicitação ainda</h3>
            <p>Faça sua primeira solicitação de merenda para começar.</p>
            <a href="solicitar.php" class="btn btn-primary"><i class="ph ph-plus"></i> Nova Solicitação</a>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Categoria</th>
                        <th>Quantidade</th>
                        <th>Entrega Desejada</th>
                        <th>Status</th>
                        <th>Fornecedor</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $s):
                        $info = status_info($s['status']);
                    ?>
                    <tr>
                        <td><strong><?= h(categoria_label($s['categoria'])) ?></strong></td>
                        <td><?= h($s['quantidade']) ?> <?= h($s['unidadeMedida']) ?></td>
                        <td class="text-sm text-muted"><?= format_date($s['dataEntregaDesejada']) ?></td>
                        <td>
                            <span class="badge <?= h($info['class']) ?>">
                                <i class="ph <?= h($info['icon']) ?>"></i>
                                <?= h($info['label']) ?>
                            </span>
                        </td>
                        <td class="text-sm text-muted"><?= h($s['nomePrestador'] ?? '—') ?></td>
                        <td>
                            <a href="solicitacao.php?id=<?= (int)$s['id'] ?>" class="btn btn-ghost btn-sm">
                                <i class="ph ph-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($solicitacoes) > 5): ?>
        <div style="margin-top:14px;text-align:right">
            <a href="solicitacoes.php" class="btn btn-outline btn-sm">Ver todas <i class="ph ph-arrow-right"></i></a>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-title"><i class="ph ph-lightning"></i> Ações Rápidas</div>
            <div style="display:flex;flex-direction:column;gap:8px">
                <a href="solicitar.php" class="btn btn-outline-primary">
                    <i class="ph ph-plus-circle"></i> Solicitar Merenda
                </a>
                <a href="solicitacoes.php?status=PENDENTE" class="btn btn-outline">
                    <i class="ph ph-clock"></i> Ver Pendentes
                </a>
                <a href="servicos.php" class="btn btn-outline">
                    <i class="ph ph-magnifying-glass"></i> Explorar Fornecedores
                </a>
            </div>
        </div>
        <div class="card">
            <div class="card-title"><i class="ph ph-path"></i> Fluxo de Rastreio</div>
            <div class="timeline">
                <div class="timeline-item done">
                    <div class="timeline-dot"><i class="ph ph-check"></i></div>
                    <div class="timeline-label">Pendente</div>
                    <div class="timeline-date">Escola criou a solicitação</div>
                </div>
                <div class="timeline-item done">
                    <div class="timeline-dot"><i class="ph ph-check"></i></div>
                    <div class="timeline-label">Aceita</div>
                    <div class="timeline-date">Fornecedor aceitou o pedido</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"><i class="ph ph-package"></i></div>
                    <div class="timeline-label">Insumos Preparados</div>
                    <div class="timeline-date">Fornecedor preparou os itens</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"><i class="ph ph-truck"></i></div>
                    <div class="timeline-label">Em Rota de Entrega</div>
                    <div class="timeline-date">Caminhão a caminho</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"><i class="ph ph-check-fat"></i></div>
                    <div class="timeline-label">Entregue na Escola</div>
                    <div class="timeline-date">Merenda recebida</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php render_footer(); ?>
