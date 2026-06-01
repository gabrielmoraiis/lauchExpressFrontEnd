<?php
// funções de layout usadas em todas as páginas do sistema

function render_head(string $title, string $css_depth = '../'): void {
    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title} — School Lunch Express</title>
    <link rel="icon" type="image/png" href="{$css_depth}assets/img/favicon.png">
    <link rel="stylesheet" href="{$css_depth}assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css">
</head>
<body>
<div class="app-shell">
HTML;
}

function render_sidebar(array $items, array $user, string $logout_url = '../logout.php'): void {
    $initial = strtoupper(mb_substr($user['nome'] ?? 'U', 0, 1));
    $nome    = h($user['nome'] ?? 'Usuário');

    echo <<<HTML
<aside class="sidebar">
    <div class="sidebar-brand">
        <img src="../assets/img/logolunch.png" alt="School Lunch Express" style="height:52px;width:100%;object-fit:contain;object-position:left center;display:block">
    </div>
    <nav class="sidebar-nav">
HTML;

    foreach ($items as $item) {
        if (isset($item['section'])) {
            continue;
        }
        $active = ($item['active'] ?? false) ? ' active' : '';
        $href   = h($item['href']);
        $icon   = h($item['icon']);
        $label  = h($item['label']);
        echo <<<HTML
        <a href="{$href}" class="nav-item{$active}">
            <i class="ph {$icon}"></i>
            {$label}
        </a>
HTML;
    }

    echo <<<HTML
    </nav>
    <div class="sidebar-footer">
        <div class="avatar">{$initial}</div>
        <span class="footer-name">{$nome}</span>
        <a href="{$logout_url}" class="logout-btn" title="Sair">
            <i class="ph ph-sign-out"></i>
        </a>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebar-overlay"></div>
<main class="main-content">
HTML;
}

function render_page_header(string $title, string $subtitle = '', string $action_html = ''): void {
    echo '<div class="page-header">';
    echo '<button class="hamburger" id="sidebar-toggle" aria-label="Menu"><i class="ph ph-list"></i></button>';
    echo '<div><div class="page-title">' . h($title) . '</div>';
    if ($subtitle) echo '<div class="page-subtitle">' . h($subtitle) . '</div>';
    echo '</div>';
    if ($action_html) echo '<div>' . $action_html . '</div>';
    echo '</div>';
}

function render_flash(): void {
    $flash = get_flash();
    if (!$flash) return;
    $type = h($flash['type']);
    $msg  = h($flash['msg']);
    $icon = match($flash['type']) {
        'success' => 'ph-check-circle',
        'danger'  => 'ph-warning-circle',
        'warning' => 'ph-warning',
        default   => 'ph-info',
    };
    echo <<<HTML
<div class="flash-wrap">
    <div class="alert alert-{$type}">
        <i class="ph {$icon}"></i>
        <span>{$msg}</span>
    </div>
</div>
HTML;
}

function render_footer(): void {
    echo <<<'HTML'
</main></div>
<script>
(function(){
    var toggle  = document.getElementById('sidebar-toggle');
    var sidebar = document.querySelector('.sidebar');
    var overlay = document.getElementById('sidebar-overlay');
    if (!toggle || !sidebar || !overlay) return;
    function open()  { sidebar.classList.add('open');  overlay.classList.add('open');  document.body.style.overflow='hidden'; }
    function close() { sidebar.classList.remove('open'); overlay.classList.remove('open'); document.body.style.overflow=''; }
    toggle.addEventListener('click', function(){ sidebar.classList.contains('open') ? close() : open(); }); // abre ou fecha ao clicar
    overlay.addEventListener('click', close); // fecha ao clicar fora
    document.addEventListener('keydown', function(e){ if(e.key==='Escape') close(); }); // fecha com ESC
})();
</script>
</body></html>
HTML;
}
