<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) login_redirect();

$errors = [];
$vals = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vals = [
        'nome'       => trim($_POST['nome'] ?? ''),
        'email'      => trim($_POST['email'] ?? ''),
        'senha'      => $_POST['senha'] ?? '',
        'telefone'   => trim($_POST['telefone'] ?? ''),
        'cep'        => trim($_POST['cep'] ?? ''),
        'logradouro' => trim($_POST['logradouro'] ?? ''),
        'numero'     => trim($_POST['numero'] ?? ''),
        'bairro'     => trim($_POST['bairro'] ?? ''),
        'cidade'     => trim($_POST['cidade'] ?? ''),
        'estado'     => trim($_POST['estado'] ?? ''),
        'perfil'     => $_POST['perfil'] ?? 'CLIENTE',
    ];

    if (!$vals['nome'])     $errors[] = 'Nome é obrigatório.';
    if (!$vals['email'])    $errors[] = 'E-mail é obrigatório.';
    if (!filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail inválido.';
    if (strlen($vals['senha']) < 6) $errors[] = 'Senha deve ter pelo menos 6 caracteres.';
    if (!$vals['telefone']) $errors[] = 'Telefone é obrigatório.';
    if (!$vals['cidade'])   $errors[] = 'Cidade é obrigatória.';
    if (!$vals['estado'])   $errors[] = 'Estado é obrigatório.';
    if (!in_array($vals['perfil'], ['CLIENTE','PRESTADOR'])) $errors[] = 'Perfil inválido.';

    if (empty($errors)) {
        $payload = [
            'nome'       => $vals['nome'],
            'email'      => $vals['email'],
            'senha'      => $vals['senha'],
            'telefone'   => $vals['telefone'],
            'cep'        => $vals['cep'],
            'logradouro' => $vals['logradouro'],
            'numero'     => $vals['numero'],
            'bairro'     => $vals['bairro'],
            'cidade'     => $vals['cidade'],
            'estado'     => $vals['estado'],
            'perfil'     => $vals['perfil'],
        ];

        $res = api('/api/auth/cadastro', 'POST', $payload);
        if ($res['ok']) {
            set_flash('success', 'Cadastro realizado! Faça login para continuar.');
            header('Location: index.php');
            exit;
        } else {
            $errors[] = $res['message'] ?? 'Erro ao realizar cadastro.';
        }
    }
}

$estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro — School Lunch Express</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        .auth-card { max-width: 560px; }
        .form-grid-addr { display: grid; grid-template-columns: 1fr 120px; gap: 12px; }
        #map { height: 200px; border-radius: var(--radius-sm); margin-top: 10px; border: 1px solid var(--border); }
        .cep-row { display: flex; gap: 8px; align-items: flex-end; }
        .cep-row input { flex: 1; }
        #cep-status { font-size: .75rem; margin-top: 4px; min-height: 16px; }
        .role-selector { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 6px; }
        .role-option { display: none; }
        .role-label {
            display: flex; flex-direction: column; align-items: center; gap: 4px;
            padding: 14px 10px; border: 2px solid var(--border); border-radius: var(--radius-sm);
            cursor: pointer; transition: border-color .15s, background .15s; text-align: center;
        }
        .role-label i { font-size: 1.5rem; color: var(--text-muted); }
        .role-label span { font-weight: 600; font-size: .9rem; }
        .role-label small { font-size: .75rem; color: var(--text-muted); }
        .role-option:checked + .role-label { border-color: var(--primary); background: color-mix(in srgb, var(--primary) 8%, transparent); }
        .role-option:checked + .role-label i { color: var(--primary); }
    </style>
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <img src="assets/img/logolunch.png" alt="School Lunch Express" style="height:48px;display:block;margin-bottom:12px">
            <p>Crie sua conta para começar</p>
        </div>

        <?php if ($errors): ?>
        <div class="alert alert-danger">
            <i class="ph ph-warning-circle"></i>
            <div><?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?></div>
        </div>
        <?php endif; ?>

        <form method="POST" id="cadastro-form">
            <!-- Escolha do tipo de conta: escola ou fornecedor -->
            <div style="margin-bottom:20px">
                <label class="form-label">Tipo de conta</label>
                <div class="role-selector">
                    <input type="radio" name="perfil" id="role-cliente" value="CLIENTE" class="role-option"
                        <?= ($vals['perfil'] ?? 'CLIENTE') === 'CLIENTE' ? 'checked' : '' ?>>
                    <label for="role-cliente" class="role-label">
                        <i class="ph ph-student"></i>
                        <span>Escola</span>
                        <small>Solicita merenda</small>
                    </label>

                    <input type="radio" name="perfil" id="role-prestador" value="PRESTADOR" class="role-option"
                        <?= ($vals['perfil'] ?? '') === 'PRESTADOR' ? 'checked' : '' ?>>
                    <label for="role-prestador" class="role-label">
                        <i class="ph ph-truck"></i>
                        <span>Fornecedor</span>
                        <small>Entrega insumos</small>
                    </label>
                </div>
            </div>

            <!-- Campos com os dados pessoais do usuário -->
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nome">Nome completo</label>
                    <input type="text" id="nome" name="nome" class="form-control"
                        placeholder="Escola Municipal..." value="<?= h($vals['nome'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">E-mail</label>
                    <input type="email" id="email" name="email" class="form-control"
                        placeholder="contato@escola.edu.br" value="<?= h($vals['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" class="form-control"
                        placeholder="Mínimo 6 caracteres" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="telefone">Telefone</label>
                    <input type="text" id="telefone" name="telefone" class="form-control"
                        placeholder="(11) 99999-9999" value="<?= h($vals['telefone'] ?? '') ?>" required>
                </div>
            </div>

            <hr class="divider">

            <!-- Endereço preenchido automaticamente pelo CEP -->
            <p style="font-size:.82rem;color:var(--text-muted);margin-bottom:14px">
                <i class="ph ph-map-pin"></i>
                Endereço — usado para exibir localização nas entregas
            </p>

            <div class="form-group">
                <label class="form-label" for="cep">CEP</label>
                <div class="cep-row">
                    <input type="text" id="cep" name="cep" class="form-control"
                        placeholder="00000-000" maxlength="9"
                        value="<?= h($vals['cep'] ?? '') ?>">
                    <button type="button" id="buscar-cep" class="btn btn-outline" style="white-space:nowrap">
                        <i class="ph ph-magnifying-glass"></i> Buscar
                    </button>
                </div>
                <div id="cep-status" class="text-muted"></div>
            </div>

            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label" for="logradouro">Logradouro</label>
                    <input type="text" id="logradouro" name="logradouro" class="form-control"
                        placeholder="Rua, Avenida..." value="<?= h($vals['logradouro'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="numero">Número</label>
                    <input type="text" id="numero" name="numero" class="form-control"
                        placeholder="123" value="<?= h($vals['numero'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="bairro">Bairro</label>
                    <input type="text" id="bairro" name="bairro" class="form-control"
                        placeholder="Centro" value="<?= h($vals['bairro'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cidade">Cidade</label>
                    <input type="text" id="cidade" name="cidade" class="form-control"
                        placeholder="São Paulo" value="<?= h($vals['cidade'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="estado">Estado</label>
                    <select id="estado" name="estado" class="form-control" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($estados as $uf): ?>
                        <option value="<?= $uf ?>" <?= ($vals['estado'] ?? '') === $uf ? 'selected' : '' ?>><?= $uf ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Mapa que aparece após buscar o CEP para confirmar a localização -->
            <div id="mapa-wrap" style="display:none;margin-bottom:16px">
                <div id="map"></div>
                <p class="text-xs text-muted" style="margin-top:6px">
                    <i class="ph ph-info"></i>
                    Localização aproximada com base no CEP. Corrija o número se necessário.
                </p>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg" id="submit-btn" style="margin-top:8px">
                <i class="ph ph-user-plus"></i>
                Criar conta
            </button>
        </form>

        <hr class="divider">
        <div style="text-align:center;font-size:.875rem;color:var(--text-muted)">
            Já tem conta? <a href="index.php" style="font-weight:600">Entrar</a>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
let map = null;
let marker = null;

// formata o CEP enquanto o usuário digita (ex: 12345-678)
document.getElementById('cep').addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').slice(0, 8);
    if (v.length > 5) v = v.slice(0, 5) + '-' + v.slice(5);
    this.value = v;
});

async function buscarCep() {
    const cep = document.getElementById('cep').value.replace(/\D/g, '');
    const status = document.getElementById('cep-status');

    if (cep.length !== 8) {
        status.textContent = 'Digite um CEP com 8 dígitos.';
        status.style.color = 'var(--danger)';
        return;
    }

    status.textContent = 'Buscando...';
    status.style.color = 'var(--text-muted)';

    try {
        const res = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        const data = await res.json();

        if (data.erro) {
            status.textContent = 'CEP não encontrado.';
            status.style.color = 'var(--danger)';
            return;
        }

        document.getElementById('logradouro').value = data.logradouro || '';
        document.getElementById('bairro').value     = data.bairro    || '';
        document.getElementById('cidade').value     = data.localidade || '';

        const sel = document.getElementById('estado');
        for (let opt of sel.options) {
            if (opt.value === data.uf) { opt.selected = true; break; }
        }

        status.textContent = 'Endereço encontrado!';
        status.style.color = 'var(--success)';

        // busca as coordenadas pelo endereço e mostra no mapa
        const query = encodeURIComponent(`${data.logradouro || ''}, ${data.localidade}, ${data.uf}, Brasil`);
        const geoRes = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${query}&limit=1`, {
            headers: { 'Accept-Language': 'pt-BR' }
        });
        const geoData = await geoRes.json();

        if (geoData.length > 0) {
            const lat = parseFloat(geoData[0].lat);
            const lng = parseFloat(geoData[0].lon);
            showMap(lat, lng);
        }

    } catch (e) {
        status.textContent = 'Erro ao buscar CEP. Verifique sua conexão.';
        status.style.color = 'var(--danger)';
    }
}

function showMap(lat, lng) {
    document.getElementById('mapa-wrap').style.display = 'block';

    if (!map) {
        map = L.map('map').setView([lat, lng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);
        marker = L.marker([lat, lng]).addTo(map);
    } else {
        map.setView([lat, lng], 15);
        marker.setLatLng([lat, lng]);
    }

    // o Leaflet precisa recalcular o tamanho depois que o div fica visível
    setTimeout(() => map.invalidateSize(), 50);
}

document.getElementById('buscar-cep').addEventListener('click', buscarCep);
document.getElementById('cep').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); buscarCep(); }
});

// se a página recarregou por erro de validação e o endereço já está preenchido, mostra o mapa de novo
window.addEventListener('load', function () {
    const cidade  = document.getElementById('cidade').value;
    const estado  = document.getElementById('estado').value;
    const logr    = document.getElementById('logradouro').value;
    if (cidade && estado) {
        const query = encodeURIComponent(`${logr}, ${cidade}, ${estado}, Brasil`);
        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${query}&limit=1`, {
            headers: { 'Accept-Language': 'pt-BR' }
        })
        .then(r => r.json())
        .then(d => { if (d.length) showMap(parseFloat(d[0].lat), parseFloat(d[0].lon)); })
        .catch(() => {});
    }
});

document.getElementById('cadastro-form').addEventListener('submit', function () {
    const btn = document.getElementById('submit-btn');
    btn.innerHTML = '<span class="spinner"></span> Criando conta...';
    btn.disabled = true;
});
</script>
</body>
</html>
