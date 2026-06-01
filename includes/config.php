<?php
define('API_URL', 'http://localhost:8080');
define('APP_NAME', 'School Lunch Express');

$CATEGORIAS = ['GRAOS', 'PROTEINAS', 'HORTIFRUTI', 'LATICINIOS', 'BEBIDAS', 'PANIFICACAO', 'OUTROS'];
$CATEGORIAS_LABEL = [
    'GRAOS'      => 'Grãos e Cereais',
    'PROTEINAS'  => 'Proteínas',
    'HORTIFRUTI' => 'Hortifruti',
    'LATICINIOS' => 'Laticínios',
    'BEBIDAS'    => 'Bebidas',
    'PANIFICACAO'=> 'Panificação',
    'OUTROS'     => 'Outros',
];
$UNIDADES = ['kg', 'g', 'L', 'mL', 'unidade', 'caixa', 'saco', 'fardo', 'duzia'];

function format_date(string|null $dateStr): string {
    if (!$dateStr) return '—';
    try {
        $d = new DateTime($dateStr);
        return $d->format('d/m/Y H:i');
    } catch (Exception) {
        return $dateStr;
    }
}

function format_date_input(string|null $dateStr): string {
    if (!$dateStr) return '';
    try {
        $d = new DateTime($dateStr);
        return $d->format('Y-m-d\TH:i');
    } catch (Exception) {
        return '';
    }
}

function status_info(string $status): array {
    return match ($status) {
        'PENDENTE'            => ['label' => 'Pendente',          'class' => 'badge-warning',  'icon' => 'ph-clock'],
        'EM_ORCAMENTO'        => ['label' => 'Em Orçamento',      'class' => 'badge-warning',  'icon' => 'ph-currency-circle-dollar'],
        'ACEITA'              => ['label' => 'Aceita',            'class' => 'badge-info',     'icon' => 'ph-check-circle'],
        'INSUMOS_PREPARADOS'  => ['label' => 'Insumos Preparados','class' => 'badge-info',     'icon' => 'ph-package'],
        'EM_ROTA_ENTREGA'     => ['label' => 'Em Rota',           'class' => 'badge-primary',  'icon' => 'ph-truck'],
        'ENTREGUE_ESCOLA'     => ['label' => 'Entregue',          'class' => 'badge-success',  'icon' => 'ph-check-fat'],
        'RECUSADA'            => ['label' => 'Recusada',          'class' => 'badge-danger',   'icon' => 'ph-x-circle'],
        'CANCELADA'           => ['label' => 'Cancelada',         'class' => 'badge-danger',   'icon' => 'ph-prohibit'],
        default               => ['label' => $status,             'class' => 'badge-secondary','icon' => 'ph-question'],
    };
}

function status_next_label(string $status): string {
    return match ($status) {
        'ACEITA'             => 'Marcar: Insumos Preparados',
        'INSUMOS_PREPARADOS' => 'Marcar: Em Rota de Entrega',
        'EM_ROTA_ENTREGA'    => 'Marcar: Entregue na Escola',
        default              => '',
    };
}

function categoria_label(string $cat): string {
    global $CATEGORIAS_LABEL;
    return $CATEGORIAS_LABEL[$cat] ?? $cat;
}

function h(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function set_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): array|null {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
