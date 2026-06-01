<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('CLIENTE');
$user  = get_user();
$token = get_token();

// processa o cancelamento se o formulário foi enviado com um ID de solicitação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_id'])) {
    $id  = (int)$_POST['cancelar_id'];
    $res = api("/api/solicitacoes/$id", 'DELETE', null, $token);
    if ($res['ok']) {
        set_flash('success', "Solicitação #$id cancelada.");
    } else {
        set_flash('danger', $res['message'] ?? 'Erro ao cancelar.');
    }
    header('Location: solicitacoes.php');
    exit;
}

$res = api('/api/solicitacoes/minhas', 'GET', null, $token);
$all = $res['ok'] ? ($res['data'] ?? []) : [];

// filtra pelo status passado na URL (ex: ?status=PENDENTE)
$filter = $_GET['status'] ?? '';
$solicitacoes = $filter
    ? array_filter($all, fn($s) => ($s['status'] ?? '') === $filter)
    : $all;
$solicitacoes = array_reverse(array_values($solicitacoes));

render_head('Minhas Solicitações');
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
    'Minhas Solicitações',
    count($all) . ' solicitações no total',
    '<a href="solicitar.php" class="btn btn-primary"><i class="ph ph-plus"></i> Nova</a>'
);
?>

<?php render_flash(); ?>
<div class="page-body">

    <!-- Abas de filtro por status -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px">
        <?php
        $tabs = [
            '' => 'Todas',
            'PENDENTE' => 'Pendentes',
            'EM_ORCAMENTO' => 'Em Orçamento',
            'ACEITA' => 'Aceitas',
            'INSUMOS_PREPARADOS' => 'Preparando',
            'EM_ROTA_ENTREGA' => 'Em Rota',
            'ENTREGUE_ESCOLA' => 'Entregues',
            'CANCELADA' => 'Canceladas',
        ];
        foreach ($tabs as $val => $label):
            $active = ($filter === $val) ? 'btn-primary' : 'btn-outline';
            $count  = $val === '' ? count($all) : count(array_filter($all, fn($s) => ($s['status'] ?? '') === $val));
        ?>
        <a href="?status=<?= urlencode($val) ?>" class="btn btn-sm <?= $active ?>">
            <?= h($label) ?> <span style="opacity:.7">(<?= $count ?>)</span>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($solicitacoes)): ?>
    <div class="empty-state">
        <i class="ph ph-clipboard-text"></i>
        <h3>Nenhuma solicitação<?= $filter ? ' com este status' : '' ?></h3>
        <p><?= $filter ? 'Tente outro filtro acima.' : 'Crie sua primeira solicitação de merenda.' ?></p>
        <a href="solicitar.php" class="btn btn-primary"><i class="ph ph-plus"></i> Nova Solicitação</a>
    </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Categoria</th>
                    <th>Qtd</th>
                    <th>Entrega Desejada</th>
                    <th>Criada em</th>
                    <th>Fornecedor</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($solicitacoes as $s):
                    $info = status_info($s['status'] ?? 'PENDENTE');
                    $can_cancel = in_array($s['status'] ?? '', ['PENDENTE','EM_ORCAMENTO','ACEITA']);
                ?>
                <tr>
                    <td class="text-muted text-sm">#<?= (int)$s['id'] ?></td>
                    <td><strong><?= h(categoria_label($s['categoria'] ?? '')) ?></strong></td>
                    <td><?= h($s['quantidade']) ?> <?= h($s['unidadeMedida']) ?></td>
                    <td class="text-sm"><?= format_date($s['dataEntregaDesejada'] ?? null) ?></td>
                    <td class="text-sm text-muted"><?= format_date($s['dataCriacao'] ?? null) ?></td>
                    <td class="text-sm"><?= h($s['nomePrestador'] ?? '—') ?></td>
                    <td>
                        <span class="badge <?= h($info['class']) ?>">
                            <i class="ph <?= h($info['icon']) ?>"></i>
                            <?= h($info['label']) ?>
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="solicitacao.php?id=<?= (int)$s['id'] ?>" class="btn btn-outline btn-sm">
                                <i class="ph ph-eye"></i> Detalhes
                            </a>
                            <?php if ($can_cancel): ?>
                            <form method="POST" onsubmit="return confirm('Cancelar esta solicitação?')">
                                <input type="hidden" name="cancelar_id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="ph ph-x"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
