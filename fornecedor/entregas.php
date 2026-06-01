<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('PRESTADOR');
$user  = get_user();
$token = get_token();

// avança o status de rastreio quando o fornecedor clica no botão de progresso
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['avancar_id'])) {
    $id  = (int)$_POST['avancar_id'];
    $res = api("/api/solicitacoes/$id/rastreio/avancar", 'PUT', null, $token);
    if ($res['ok']) {
        $novo_status = $res['data']['status'] ?? '';
        $info = status_info($novo_status);
        set_flash('success', "Status atualizado para: {$info['label']}");
    } else {
        set_flash('danger', $res['message'] ?? 'Erro ao avançar status.');
    }
    header('Location: entregas.php');
    exit;
}

$res = api('/api/solicitacoes/prestador/minhas', 'GET', null, $token);
$minhas = $res['ok'] ? ($res['data'] ?? []) : [];
$minhas = array_reverse($minhas);

// separa as entregas em andamento, concluídas e as que foram recusadas/canceladas
$ativas    = array_filter($minhas, fn($s) => in_array($s['status'] ?? '', ['ACEITA','INSUMOS_PREPARADOS','EM_ROTA_ENTREGA']));
$concluidas = array_filter($minhas, fn($s) => ($s['status'] ?? '') === 'ENTREGUE_ESCOLA');
$outras    = array_filter($minhas, fn($s) => in_array($s['status'] ?? '', ['RECUSADA','CANCELADA']));

render_head('Minhas Entregas');
$nav = [
    ['section' => 'Fornecedor'],
    ['href' => 'dashboard.php',    'icon' => 'ph-house',       'label' => 'Dashboard'],
    ['href' => 'servicos.php',     'icon' => 'ph-storefront',  'label' => 'Meus Serviços'],
    ['href' => 'publicar.php',     'icon' => 'ph-plus-circle', 'label' => 'Publicar Serviço'],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-bell',        'label' => 'Oportunidades'],
    ['href' => 'entregas.php',     'icon' => 'ph-truck',       'label' => 'Minhas Entregas', 'active' => true],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise','label' => 'Atividades'],
];
render_sidebar($nav, $user);
render_page_header(
    'Minhas Entregas',
    count($minhas) . ' entregas no total'
);
?>

<?php render_flash(); ?>
<div class="page-body">

    <?php if (empty($minhas)): ?>
    <div class="empty-state">
        <i class="ph ph-truck"></i>
        <h3>Nenhuma entrega ainda</h3>
        <p>Aceite oportunidades para começar a entregar merenda escolar.</p>
        <a href="solicitacoes.php" class="btn btn-primary"><i class="ph ph-bell"></i> Ver Oportunidades</a>
    </div>
    <?php else: ?>

    <!-- Seção de entregas em andamento -->
    <?php if (!empty($ativas)): ?>
    <div style="margin-bottom:32px">
        <h3 style="margin-bottom:16px;display:flex;align-items:center;gap:8px">
            <i class="ph ph-truck" style="color:var(--primary)"></i>
            Em Andamento (<?= count($ativas) ?>)
        </h3>
        <div style="display:flex;flex-direction:column;gap:16px">
            <?php foreach ($ativas as $d):
                $info      = status_info($d['status'] ?? '');
                $next_label = status_next_label($d['status'] ?? '');
                $can_advance = in_array($d['status'] ?? '', ['ACEITA','INSUMOS_PREPARADOS','EM_ROTA_ENTREGA']);
            ?>
            <div class="card" style="border-left:4px solid var(--primary)">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px">
                    <div style="flex:1;min-width:240px">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;flex-wrap:wrap">
                            <span class="text-muted text-sm">#<?= (int)$d['id'] ?></span>
                            <span class="badge <?= h($info['class']) ?>">
                                <i class="ph <?= h($info['icon']) ?>"></i>
                                <?= h($info['label']) ?>
                            </span>
                            <span class="badge badge-secondary">
                                <i class="ph ph-tag"></i>
                                <?= h(categoria_label($d['categoria'])) ?>
                            </span>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px">
                            <div class="fw-bold" style="font-size:1.05rem"><?= h($d['nomeCliente']) ?></div>
                            <?php
                            $endereco = $d['enderecoCliente'] ?? '';
                            if ($endereco):
                                $mapsUrl = 'https://maps.google.com/?q=' . rawurlencode($endereco);
                            ?>
                            <a href="<?= h($mapsUrl) ?>" target="_blank" rel="noopener"
                               class="btn btn-outline" style="font-size:.78rem;padding:4px 10px;gap:4px">
                                <i class="ph ph-map-pin"></i> Abrir no Maps
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php if ($endereco): ?>
                        <div class="text-sm text-muted" style="margin-bottom:8px">
                            <i class="ph ph-map-pin" style="font-size:.8rem"></i>
                            <?= h($endereco) ?>
                        </div>
                        <?php endif; ?>

                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-bottom:10px">
                            <div>
                                <div class="text-xs text-muted">QUANTIDADE</div>
                                <div class="fw-bold"><?= h($d['quantidade']) ?> <?= h($d['unidadeMedida']) ?></div>
                            </div>
                            <div>
                                <div class="text-xs text-muted">ENTREGA DESEJADA</div>
                                <div><?= format_date($d['dataEntregaDesejada'] ?? null) ?></div>
                            </div>
                            <div>
                                <div class="text-xs text-muted">ACEITO EM</div>
                                <div><?= format_date($d['dataAceite'] ?? null) ?></div>
                            </div>
                        </div>

                        <!-- Mini linha do tempo mostrando o progresso da entrega -->
                        <div style="display:flex;gap:4px;align-items:center;flex-wrap:wrap">
                            <?php
                            $tl = [
                                'ACEITA'             => 'Aceita',
                                'INSUMOS_PREPARADOS' => 'Preparado',
                                'EM_ROTA_ENTREGA'    => 'Em Rota',
                                'ENTREGUE_ESCOLA'    => 'Entregue',
                            ];
                            $cur = $d['status'] ?? '';
                            $reached = false;
                            foreach ($tl as $k => $lbl):
                                $active_step = ($k === $cur);
                                if ($active_step) $reached = true;
                                $done = !$reached && !$active_step;
                                // verifica se o status atual já passou dessa etapa
                                $keys = array_keys($tl);
                                $cur_idx = array_search($cur, $keys);
                                $k_idx   = array_search($k, $keys);
                                $is_done = $k_idx < $cur_idx;
                                $is_act  = $k_idx === $cur_idx;
                                $col = $is_done ? 'var(--success)' : ($is_act ? 'var(--primary)' : 'var(--border)');
                            ?>
                            <div style="display:flex;align-items:center;gap:4px">
                                <div style="width:8px;height:8px;border-radius:50%;background:<?= $col ?>"></div>
                                <span class="text-xs" style="color:<?= $col ?>"><?= h($lbl) ?></span>
                            </div>
                            <?php if ($k !== 'ENTREGUE_ESCOLA'): ?>
                            <div style="width:20px;height:1px;background:var(--border)"></div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Botão para avançar o rastreio -->
                    <?php if ($can_advance && $next_label): ?>
                    <div style="min-width:180px">
                        <form method="POST">
                            <input type="hidden" name="avancar_id" value="<?= (int)$d['id'] ?>">
                            <button type="submit" class="btn btn-primary btn-full"
                                onclick="this.innerHTML='<span class=\'spinner\'></span> Atualizando...'">
                                <i class="ph ph-arrow-circle-right"></i>
                                <?= h($next_label) ?>
                            </button>
                        </form>
                        <p class="text-xs text-muted" style="margin-top:8px;text-align:center">
                            Clique para avançar o status de rastreio
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Seção de entregas já concluídas -->
    <?php if (!empty($concluidas)): ?>
    <div style="margin-bottom:28px">
        <h3 style="margin-bottom:16px;display:flex;align-items:center;gap:8px">
            <i class="ph ph-check-fat" style="color:var(--success)"></i>
            Concluídas (<?= count($concluidas) ?>)
        </h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Escola</th>
                        <th>Categoria</th>
                        <th>Qtd</th>
                        <th>Entregue em</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($concluidas as $d): ?>
                    <tr>
                        <td class="text-muted text-sm">#<?= (int)$d['id'] ?></td>
                        <td><strong><?= h($d['nomeCliente']) ?></strong></td>
                        <td><?= h(categoria_label($d['categoria'])) ?></td>
                        <td><?= h($d['quantidade']) ?> <?= h($d['unidadeMedida']) ?></td>
                        <td class="text-sm"><?= format_date($d['dataEntregue'] ?? null) ?></td>
                        <td><span class="badge badge-success"><i class="ph ph-check-fat"></i> Entregue</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Seção de entregas recusadas ou canceladas -->
    <?php if (!empty($outras)): ?>
    <details>
        <summary style="cursor:pointer;font-size:.875rem;color:var(--text-muted);margin-bottom:12px">
            Recusadas/Canceladas (<?= count($outras) ?>)
        </summary>
        <div class="table-wrap" style="margin-top:8px">
            <table>
                <thead>
                    <tr><th>#</th><th>Escola</th><th>Categoria</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($outras as $d):
                        $info = status_info($d['status'] ?? '');
                    ?>
                    <tr>
                        <td class="text-muted text-sm">#<?= (int)$d['id'] ?></td>
                        <td><?= h($d['nomeCliente']) ?></td>
                        <td><?= h(categoria_label($d['categoria'])) ?></td>
                        <td><span class="badge <?= h($info['class']) ?>"><?= h($info['label']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
    <?php endif; ?>

    <?php endif; // end if !empty($minhas) ?>
</div>

<?php render_footer(); ?>
