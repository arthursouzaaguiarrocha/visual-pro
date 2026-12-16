<?php
require_once __DIR__ . '/logo.php';
if ($page === 'login') { ?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar • Visual Pro</title>
    <link rel="icon" href="<?= e(logo_src()) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>

<body class="bg-body-tertiary d-flex align-items-center justify-content-center min-vh-100 p-3">
    <main class="card border-0 shadow rounded-4 overflow-hidden w-100" style="max-width:420px;">
        <div class="bg-dark text-center py-4 px-3">
            <img src="<?= e(logo_src()) ?>" alt="Visual Digital" class="img-fluid" style="max-height:64px;object-fit:contain;">
        </div>

        <div class="card-body p-4 p-sm-5">
            <h1 class="h4 fw-bold mb-1">Entrar</h1>
            <p class="text-secondary small mb-4">Acesse o painel com seu e-mail e senha.</p>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['msg']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="action" value="login">

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">E-mail</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input id="email" type="email" name="email" class="form-control" placeholder="seu@email.com" autocomplete="username" autofocus required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="senha" class="form-label fw-semibold">Senha</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input id="senha" type="password" name="senha" class="form-control" placeholder="Digite sua senha" autocomplete="current-password" required>
                        <button type="button" class="btn btn-outline-secondary" id="togglePass" aria-label="Mostrar senha" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Entrar no sistema</button>
            </form>

            <div class="text-center small text-secondary mt-4">Visual Pro · Gestão de comunicação visual</div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var btn = document.getElementById('togglePass'), input = document.getElementById('senha');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
            });
        })();
    </script>
</body>

</html>
<?php
    exit;
}
?>
