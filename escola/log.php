<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('CLIENTE');
$user  = get_user();
$token = get_token();

$res  = api('/api/logs', 'GET', null, $token);
$logs = $res['ok'] ? ($res['data'] ?? []) : [];

render_head('Atividades');
$nav = [
    ['section' => 'Escola'],
    ['href' => 'dashboard.php',    'icon' => 'ph-house',            'label' => 'Dashboard'],
    ['href' => 'solicitar.php',    'icon' => 'ph-plus-circle',      'label' => 'Nova Solicitação'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-list-bullets',     'label' => 'Minhas Solicitações'],
    ['href' => 'servicos.php',     'icon' => 'ph-magnifying-glass', 'label' => 'Catálogo de Serviços'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise',  'label' => 'Atividades', 'active' => true],
];
render_sidebar($nav, $user);
render_page_header('Atividades', count($logs) . ' registros encontrados');
?>

<?php render_flash(); ?>
<div class="page-body">
<?php if (!$res['ok']): ?>
    <div class="alert alert-danger"><i class="ph ph-warning-circle"></i> Erro ao carregar log.</div>
<?php elseif (empty($logs)): ?>
    <div class="empty-state">
        <i class="ph ph-clock-clockwise"></i>
        <h3>Nenhuma atividade registrada</h3>
        <p>As ações realizadas no sistema aparecerão aqui.</p>
    </div>
<?php else: ?>
    <div class="card">
        <div class="timeline">
        <?php foreach ($logs as $log):
            [$icon, $cls] = log_meta($log['evento'] ?? '');
        ?>
            <div class="timeline-item active">
                <div class="timeline-dot" style="background:<?= $cls ?>22;color:<?= $cls ?>">
                    <i class="ph <?= $icon ?>"></i>
                </div>
                <div class="timeline-label"><?= h($log['descricao']) ?></div>
                <div class="timeline-date">
                    <?= format_date($log['dataCriacao'] ?? null) ?>
                    <?php if ($log['solicitacaoId'] ?? null): ?>
                    · <a href="solicitacao.php?id=<?= (int)$log['solicitacaoId'] ?>">Ver pedido #<?= (int)$log['solicitacaoId'] ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
</div>

<?php
function log_meta(string $evento): array {
    return match($evento) {
        'SOLICITACAO_CRIADA'   => ['ph-plus-circle',          '#2563eb'],
        'SOLICITACAO_ACEITA'   => ['ph-check-circle',         '#16a34a'],
        'SOLICITACAO_RECUSADA' => ['ph-x-circle',             '#dc2626'],
        'SOLICITACAO_CANCELADA'=> ['ph-prohibit',             '#dc2626'],
        'ORCAMENTO_ENVIADO'    => ['ph-paper-plane-tilt',     '#d97706'],
        'ORCAMENTO_APROVADO'   => ['ph-currency-circle-dollar','#16a34a'],
        'RASTREIO_ATUALIZADO'  => ['ph-truck',                '#7c3aed'],
        default                => ['ph-info',                 '#6b7280'],
    };
}
render_footer();
?>
