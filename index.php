<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) login_redirect();

$error = '';
$email_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $email_val = h($email);

    if (!$email || !$senha) {
        $error = 'Preencha e-mail e senha.';
    } else {
        $res = api('/api/auth/login', 'POST', ['email' => $email, 'senha' => $senha]);
        if ($res['ok']) {
            $d = $res['data'];
            $_SESSION['token'] = $d['token'];
            $_SESSION['user']  = [
                'id'     => $d['usuarioId'],
                'nome'   => $d['nome'],
                'email'  => $d['email'],
                'perfil' => $d['perfil'],
            ];
            login_redirect();
        } else {
            $error = $res['message'] ?? 'Credenciais inválidas.';
        }
    }
}

$url_error = $_GET['erro'] ?? '';
if ($url_error === 'sessao_expirada') $error = 'Sessão expirada. Faça login novamente.';
if ($url_error === 'acesso_negado')  $error = 'Acesso negado para seu perfil.';

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — School Lunch Express</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary:   #e8601a;
            --primary-d: #c44e12;
            --radius:    14px;
        }

        html, body {
            height: 100%;
            overflow: hidden;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f0f2f5;
        }

        /* ── Wrapper geral da tela ── */
        .page {
            height: 100vh;
            display: flex;
            align-items: stretch;
            overflow: hidden;
        }

        /* ── Painel esquerdo (fundo laranja) ── */
        .left {
            flex: 1;
            background: linear-gradient(150deg, #c56e0aff 0%, #cc590cff 35%, #9e380f 68%, #c84d14 100%);
            position: relative;
            overflow: visible;
            display: flex;
            align-items: flex-end;
            clip-path: inset(0 -9999px 0 0); /* deixa vazar pra direita, mas corta cima e baixo */
        }

        /* ── Texto do painel esquerdo ── */
        .left-text {
            position: absolute;
            top: 40px;
            left: 40px;
            z-index: 30;
            text-align: left;
        }
        .lt-thin {
            display: block;
            font-size: 3.8rem;
            font-weight: 200;
            color: rgba(255,255,255,.55);
            line-height: 1;
            letter-spacing: -1px;
        }
        .lt-bold {
            display: block;
            font-size: 5.2rem;
            font-weight: 900;
            color: #fff;
            line-height: 1;
            letter-spacing: -3px;
            text-shadow: 0 6px 32px rgba(0,0,0,.2);
        }
        .lt-outline {
            display: block;
            font-size: 3rem;
            font-weight: 900;
            line-height: 1;
            letter-spacing: -1px;
            color: transparent;
            -webkit-text-stroke: 1.5px rgba(255,255,255,.5);
            margin-top: 4px;
        }
        .lt-sub {
            display: block;
            font-size: .78rem;
            font-weight: 500;
            color: rgba(255,255,255,.55);
            letter-spacing: .18em;
            text-transform: uppercase;
            margin-top: 22px;
        }

        /* ── Imagem do caminhão — preenche o painel e invade o lado direito ── */
        .truck-wrap {
            position: absolute;
            bottom: -20px;
            left: 0;
            right: -220px;
            z-index: 5;
            pointer-events: none;
        }
        .truck-wrap img {
            width: 100%;
            display: block;
        }

        /* ── Painel direito (formulário de login) ── */
        .right {
            width: 460px;
            flex-shrink: 0;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 48px 60px 60px; /* padding extra à esquerda por causa da sobreposição do caminhão */
            box-shadow: -8px 0 40px rgba(0,0,0,.08);
            position: relative;
            z-index: 10;
        }

        .form-wrap { width: 100%; }

        .form-logo {
            height: 40px;
            display: block;
            margin-bottom: 28px;
        }

        .form-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: #1a1a2e;
            margin-bottom: 4px;
        }
        .form-sub {
            font-size: .875rem;
            color: #6b7280;
            margin-bottom: 30px;
        }

        /* ── Campos do formulário ── */
        .f-group { margin-bottom: 16px; }
        .f-label {
            display: block;
            font-size: .78rem;
            font-weight: 700;
            color: #374151;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: 6px;
        }
        .f-input {
            width: 100%;
            background: #f9fafb;
            border: 1.5px solid #e5e7eb;
            border-radius: 9px;
            color: #111827;
            font-size: .95rem;
            font-family: inherit;
            padding: 12px 14px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .f-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(232,96,26,.15);
            background: #fff;
        }
        .f-input::placeholder { color: #9ca3af; }

        /* ── Botão de envio ── */
        .btn-submit {
            width: 100%;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 9px;
            font-size: 1rem;
            font-weight: 700;
            font-family: inherit;
            padding: 13px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
            transition: background .15s;
        }
        .btn-submit:hover    { background: var(--primary-d); }
        .btn-submit:disabled { opacity: .6; cursor: not-allowed; }

        /* ── Mensagem de erro ou sucesso ── */
        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 9px;
            font-size: .875rem;
            margin-bottom: 20px;
        }
        .alert-danger  { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; }
        .alert i { font-size: 1.1rem; }

        /* ── Linha divisória ── */
        .divider {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 22px 0 18px;
            color: #9ca3af;
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .05em;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }

        /* ── Botões de acesso rápido (testes) ── */
        .quick-btns { display: flex; flex-direction: column; gap: 8px; }
        .btn-quick {
            width: 100%;
            background: #f9fafb;
            border: 1.5px solid #e5e7eb;
            border-radius: 9px;
            color: #374151;
            font-size: .83rem;
            font-family: inherit;
            padding: 10px 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: border-color .15s, background .15s;
        }
        .btn-quick:hover { border-color: var(--primary); background: #fff7f3; color: var(--primary); }
        .btn-quick i { font-size: 1rem; }

        /* ── Link para criar conta ── */
        .register-line {
            text-align: center;
            font-size: .83rem;
            color: #6b7280;
            margin-top: 22px;
        }
        .register-line a { color: var(--primary); font-weight: 700; text-decoration: none; }

        /* ── Animação de carregamento ── */
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner {
            width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,.4);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .7s linear infinite;
            display: inline-block;
        }

        .ruiz {
            position: absolute;
            right: 422px;
            top: 0;
            height: 81vh;
            z-index: 11;
            pointer-events: none;
            object-fit: contain;
            object-position: top;
        }

        /* ── Responsividade: esconde o painel esquerdo em telas pequenas ── */
        @media (max-width: 900px) {
            .left { display: none; }
            .right { width: 100%; padding: 48px 32px; box-shadow: none; }
            .ruiz { display: none; }
        }
    </style>
</head>
<body>
<div class="page">

    <img src="assets/img/ruizcarlos.png" class="ruiz" alt="">

    <!-- ── Marina Caminhão kkkk ── -->
    <div class="left">
        <div class="left-text">
            <span class="lt-thin">Merenda</span>
            <span class="lt-bold">Escolar.</span>
            <span class="lt-outline">Rastreável.</span>
            <span class="lt-sub">simples &middot; rápido &middot; em tempo real</span>
        </div>
        <div class="truck-wrap">
            <img src="assets/img/fufu4.png" alt="Caminhão">
        </div>
    </div>

    <!-- ── Lado direito com o formulário de login ── -->
    <div class="right">
        <div class="form-wrap">

            <img src="assets/img/logolunch.png" class="form-logo" alt="Logo">
            <div class="form-title">Bem-vindo de volta</div>
            <div class="form-sub">Acesse o sistema de merenda escolar</div>

            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="ph ph-warning-circle"></i>
                <span><?= h($error) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?>">
                <i class="ph ph-check-circle"></i>
                <span><?= h($flash['msg']) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" id="login-form">
                <div class="f-group">
                    <label class="f-label" for="email">E-mail</label>
                    <input type="email" id="email" name="email" class="f-input"
                        placeholder="seu@email.com" value="<?= $email_val ?>"
                        required autocomplete="email">
                </div>
                <div class="f-group" style="margin-bottom:22px">
                    <label class="f-label" for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" class="f-input"
                        placeholder="••••••••" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn-submit" id="submit-btn">
                    <i class="ph ph-sign-in"></i>
                    Entrar
                </button>
            </form>

            <div class="divider">acesso rápido (testes)</div>

            <div class="quick-btns">
                <button class="btn-quick" onclick="quickLogin('escola@teste.com','123456')">
                    <i class="ph ph-student"></i> Escola Municipal de Teste
                </button>
                <button class="btn-quick" onclick="quickLogin('fornecedor@teste.com','123456')">
                    <i class="ph ph-truck"></i> Fornecedor de Teste
                </button>
            </div>

            <div class="register-line">
                Não tem conta? <a href="cadastro.php">Cadastre-se</a>
            </div>
        </div>
    </div>

</div>
<script>
function quickLogin(email, senha) {
    document.getElementById('email').value = email;
    document.getElementById('senha').value = senha;
    document.getElementById('login-form').submit();
}
document.getElementById('login-form').addEventListener('submit', function () {
    const btn = document.getElementById('submit-btn');
    btn.innerHTML = '<span class="spinner"></span> Entrando...';
    btn.disabled = true;
});
</script>
</body>
</html>
