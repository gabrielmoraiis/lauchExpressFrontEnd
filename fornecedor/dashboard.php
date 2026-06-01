<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('PRESTADOR');
$user  = get_user();
$token = get_token();

$r_servicos   = api('/api/servicos/meus', 'GET', null, $token);
$r_pendentes  = api('/api/solicitacoes/pendentes', 'GET', null, $token);
$r_minhas     = api('/api/solicitacoes/prestador/minhas', 'GET', null, $token);

$meus_servicos = $r_servicos['ok']  ? ($r_servicos['data']  ?? []) : [];
$pendentes     = $r_pendentes['ok'] ? ($r_pendentes['data'] ?? []) : [];
$minhas        = $r_minhas['ok']    ? ($r_minhas['data']    ?? []) : [];

$servicos_ativos = count(array_filter($meus_servicos, fn($s) => $s['disponivel'] ?? false));
$em_entrega      = count(array_filter($minhas, fn($s) => in_array($s['status'] ?? '', ['ACEITA','INSUMOS_PREPARADOS','EM_ROTA_ENTREGA'])));
$concluidas      = count(array_filter($minhas, fn($s) => ($s['status'] ?? '') === 'ENTREGUE_ESCOLA'));

render_head('Dashboard do Fornecedor');
$nav = [
    ['href' => 'dashboard.php',    'icon' => 'ph-house',         'label' => 'Dashboard',     'active' => true],
    ['href' => 'servicos.php',     'icon' => 'ph-storefront',    'label' => 'Meus Serviços'],
    ['href' => 'publicar.php',     'icon' => 'ph-plus-circle',   'label' => 'Publicar Serviço'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-bell',          'label' => 'Oportunidades'],
    ['href' => 'entregas.php',     'icon' => 'ph-truck',         'label' => 'Minhas Entregas'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise','label' => 'Atividades'],
];
render_sidebar($nav, $user);
?>

<?php render_flash(); ?>
<div class="page-header">
    <button class="hamburger" id="sidebar-toggle" aria-label="Menu"><i class="ph ph-list"></i></button>
    <div>
        <div class="page-title">Olá, <?= h(explode(' ', $user['nome'])[0]) ?></div>
        <div class="page-subtitle">Painel do Fornecedor</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <?php if (count($pendentes) > 0): ?>
        <a href="solicitacoes.php" class="btn btn-warning">
            <i class="ph ph-bell-ringing"></i>
            <?= count($pendentes) ?> oportunidade<?= count($pendentes) > 1 ? 's' : '' ?>
        </a>
        <?php endif; ?>
        <a href="publicar.php" class="btn btn-primary">
            <i class="ph ph-plus"></i> Publicar Serviço
        </a>
    </div>
</div>

<div class="page-body">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="ph ph-storefront"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $servicos_ativos ?></div>
                <div class="stat-label">Serviços Ativos</div>
            </div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="ph ph-bell"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= count($pendentes) ?></div>
                <div class="stat-label">Oportunidades</div>
            </div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon"><i class="ph ph-truck"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $em_entrega ?></div>
                <div class="stat-label">Em Andamento</div>
            </div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="ph ph-check-fat"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $concluidas ?></div>
                <div class="stat-label">Concluídas</div>
            </div>
        </div>
    </div>

    <div class="grid-2" style="margin-bottom:20px">
        <div class="card">
            <div class="card-title" style="justify-content:space-between">
                <span style="display:flex;align-items:center;gap:8px"><i class="ph ph-bell"></i> Oportunidades Recentes</span>
                <a href="solicitacoes.php" class="btn btn-ghost btn-sm">Ver todas</a>
            </div>
            <?php if (empty($pendentes)): ?>
            <div class="empty-state" style="padding:24px 20px">
                <i class="ph ph-bell-slash"></i>
                <h3>Nenhuma oportunidade</h3>
                <p>Quando escolas solicitarem insumos compatíveis com seus serviços, aparecerão aqui.</p>
            </div>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:8px">
                <?php foreach (array_slice($pendentes, 0, 4) as $p): ?>
                <div class="card card-sm" style="background:var(--bg-card-2)">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                        <div>
                            <div class="fw-bold text-sm"><?= h($p['nomeCliente']) ?></div>
                            <div class="text-xs text-muted">
                                <?= h(categoria_label($p['categoria'])) ?> · <?= h($p['quantidade']) ?> <?= h($p['unidadeMedida']) ?>
                            </div>
                            <div class="text-xs text-muted" style="margin-top:2px">
                                Entrega: <?= format_date($p['dataEntregaDesejada']) ?>
                            </div>
                        </div>
                        <a href="solicitacoes.php" class="btn btn-warning btn-sm" style="flex-shrink:0">
                            <i class="ph ph-check"></i> Ver
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title" style="justify-content:space-between">
                <span style="display:flex;align-items:center;gap:8px"><i class="ph ph-truck"></i> Entregas em Andamento</span>
                <a href="entregas.php" class="btn btn-ghost btn-sm">Ver todas</a>
            </div>
            <?php
            $em_andamento = array_filter($minhas, fn($s) => in_array($s['status'] ?? '', ['ACEITA','INSUMOS_PREPARADOS','EM_ROTA_ENTREGA']));
            if (empty($em_andamento)):
            ?>
            <div class="empty-state" style="padding:24px 20px">
                <i class="ph ph-truck"></i>
                <h3>Nenhuma entrega ativa</h3>
                <p>Aceite oportunidades para começar a entregar.</p>
            </div>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:8px">
                <?php foreach (array_slice(array_values($em_andamento), 0, 4) as $d):
                    $info = status_info($d['status']);
                ?>
                <div class="card card-sm" style="background:var(--bg-card-2)">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                        <div>
                            <div class="fw-bold text-sm"><?= h($d['nomeCliente']) ?></div>
                            <div class="text-xs text-muted">
                                <?= h(categoria_label($d['categoria'])) ?> · <?= h($d['quantidade']) ?> <?= h($d['unidadeMedida']) ?>
                            </div>
                        </div>
                        <span class="badge <?= h($info['class']) ?>">
                            <i class="ph <?= h($info['icon']) ?>"></i>
                            <?= h($info['label']) ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($meus_servicos)): ?>
    <div class="card">
        <div class="card-title" style="justify-content:space-between">
            <span style="display:flex;align-items:center;gap:8px"><i class="ph ph-storefront"></i> Meus Serviços</span>
            <div style="display:flex;gap:8px">
                <a href="servicos.php" class="btn btn-ghost btn-sm">Gerenciar</a>
                <a href="publicar.php" class="btn btn-outline-primary btn-sm">
                    <i class="ph ph-plus"></i> Novo
                </a>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px">
            <?php foreach (array_slice($meus_servicos, 0, 6) as $sv): ?>
            <div class="card card-sm" style="background:var(--bg-card-2)">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                    <span class="badge <?= ($sv['disponivel'] ?? false) ? 'badge-success' : 'badge-secondary' ?>">
                        <?= ($sv['disponivel'] ?? false) ? 'Ativo' : 'Inativo' ?>
                    </span>
                    <span class="text-xs text-muted"><?= h(categoria_label($sv['categoria'])) ?></span>
                </div>
                <div class="fw-bold text-sm"><?= h($sv['descricao']) ?></div>
                <div class="text-xs text-muted" style="margin-top:4px">
                    <?= h($sv['quantidadeDisponivel']) ?> <?= h($sv['unidadeMedida']) ?>
                    · R$ <?= number_format($sv['preco'] ?? 0, 2, ',', '.') ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
