<?php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role('PRESTADOR');
$user  = get_user();
$token = get_token();

$errors = [];
$vals   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vals = [
        'categoria'            => $_POST['categoria'] ?? '',
        'descricao'            => trim($_POST['descricao'] ?? ''),
        'preco'                => $_POST['preco'] ?? '',
        'quantidadeDisponivel' => $_POST['quantidadeDisponivel'] ?? '',
        'unidadeMedida'        => $_POST['unidadeMedida'] ?? '',
    ];

    if (!$vals['categoria'])                     $errors[] = 'Categoria é obrigatória.';
    if (!$vals['descricao'])                     $errors[] = 'Descrição é obrigatória.';
    if (!$vals['preco'] || (float)$vals['preco'] <= 0) $errors[] = 'Preço deve ser maior que zero.';
    if (!$vals['quantidadeDisponivel'] || (int)$vals['quantidadeDisponivel'] < 1) $errors[] = 'Quantidade deve ser maior que zero.';
    if (!$vals['unidadeMedida'])                 $errors[] = 'Unidade de medida é obrigatória.';

    if (empty($errors)) {
        $payload = [
            'categoria'            => $vals['categoria'],
            'descricao'            => $vals['descricao'],
            'preco'                => (float)$vals['preco'],
            'quantidadeDisponivel' => (int)$vals['quantidadeDisponivel'],
            'unidadeMedida'        => $vals['unidadeMedida'],
        ];

        $res = api('/api/servicos', 'POST', $payload, $token);
        if ($res['ok']) {
            set_flash('success', 'Serviço publicado com sucesso!');
            header('Location: servicos.php');
            exit;
        } else {
            $errors[] = $res['message'] ?? 'Erro ao publicar serviço.';
        }
    }
}

render_head('Publicar Serviço');
$nav = [
    ['section' => 'Fornecedor'],
    ['href' => 'dashboard.php',    'icon' => 'ph-house',       'label' => 'Dashboard'],
    ['href' => 'servicos.php',     'icon' => 'ph-storefront',  'label' => 'Meus Serviços'],
    ['href' => 'publicar.php',     'icon' => 'ph-plus-circle', 'label' => 'Publicar Serviço', 'active' => true],
    ['href' => 'solicitacoes.php', 'icon' => 'ph-bell',        'label' => 'Oportunidades'],
    ['href' => 'entregas.php',     'icon' => 'ph-truck',       'label' => 'Minhas Entregas'],
    ['href' => 'log.php',          'icon' => 'ph-clock-clockwise','label' => 'Atividades'],
];
render_sidebar($nav, $user);
render_page_header('Publicar Novo Serviço', 'Cadastre um insumo que você pode fornecer');
?>

<?php render_flash(); ?>
<div class="page-body">
    <?php if ($errors): ?>
    <div class="alert alert-danger" style="max-width:640px">
        <i class="ph ph-warning-circle"></i>
        <div><?= implode('<br>', array_map('h', $errors)) ?></div>
    </div>
    <?php endif; ?>

    <div style="max-width:640px">
        <form method="POST" id="publicar-form">
            <div class="card">
                <div class="card-title"><i class="ph ph-storefront"></i> Informações do Serviço</div>

                <div class="form-group">
                    <label class="form-label" for="categoria">Categoria do Insumo</label>
                    <select id="categoria" name="categoria" class="form-control" required>
                        <option value="">Selecione a categoria...</option>
                        <?php
                        global $CATEGORIAS_LABEL;
                        foreach ($CATEGORIAS_LABEL as $k => $v):
                        ?>
                        <option value="<?= h($k) ?>" <?= ($vals['categoria'] ?? '') === $k ? 'selected' : '' ?>><?= h($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-hint">A categoria precisa ser exata para aparecer no matching automático das escolas.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao" class="form-control" required
                        placeholder="Ex: Feijão carioca tipo 1, grão inteiro, saco de 1kg..."><?= h($vals['descricao'] ?? '') ?></textarea>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="quantidadeDisponivel">Quantidade Disponível</label>
                        <input type="number" id="quantidadeDisponivel" name="quantidadeDisponivel"
                            class="form-control" placeholder="Ex: 500" min="1" required
                            value="<?= h($vals['quantidadeDisponivel'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="unidadeMedida">Unidade de Medida</label>
                        <select id="unidadeMedida" name="unidadeMedida" class="form-control" required>
                            <option value="">Selecione...</option>
                            <?php
                            global $UNIDADES;
                            foreach ($UNIDADES as $u):
                            ?>
                            <option value="<?= h($u) ?>" <?= ($vals['unidadeMedida'] ?? '') === $u ? 'selected' : '' ?>><?= h($u) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="preco">Preço por Unidade (R$)</label>
                        <input type="number" id="preco" name="preco" class="form-control"
                            placeholder="0,00" min="0.01" step="0.01" required
                            value="<?= h($vals['preco'] ?? '') ?>">
                    </div>
                </div>

                <div style="display:flex;gap:12px;margin-top:8px">
                    <button type="submit" class="btn btn-primary btn-lg" id="submit-btn">
                        <i class="ph ph-cloud-arrow-up"></i> Publicar Serviço
                    </button>
                    <a href="servicos.php" class="btn btn-outline btn-lg">Cancelar</a>
                </div>
            </div>
        </form>

        <div class="card" style="margin-top:20px; border-color:var(--info); background:var(--info-faint)">
            <div class="card-title" style="color:var(--info)">
                <i class="ph ph-info"></i> Dica: Matching Automático
            </div>
            <p class="text-sm" style="line-height:1.7">
                Seus produtos aparecerão no catálogo das escolas e serão sugeridos automaticamente
                quando uma escola solicitar a mesma <strong>categoria de insumo</strong>.
                Mantenha estoque e preços sempre atualizados!
            </p>
        </div>
    </div>
</div>

<script>
document.getElementById('publicar-form').addEventListener('submit', function() {
    const btn = document.getElementById('submit-btn');
    btn.innerHTML = '<span class="spinner"></span> Publicando...';
    btn.disabled = true;
});
</script>

<?php render_footer(); ?>
