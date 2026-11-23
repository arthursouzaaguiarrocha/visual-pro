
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand: #3e4095;
            --brand-600: #34367f;
            --brand-700: #2a2c68;
            --accent: #00afef;
            --red: #e11d2e;
            --night: #15173f;
            --night-2: #1e2155;
            --ink: #14173a;
            --text: #2b304d;
            --muted: #646b8a;
            --line: #d1d5e4;
            --font-display: 'Bricolage Grotesque', 'Hanken Grotesk', system-ui, sans-serif;
            --font-body: 'Hanken Grotesk', system-ui, -apple-system, 'Segoe UI', sans-serif;
            --cmyk: linear-gradient(90deg, #00afef 0 25%, #ec008c 25% 50%, #ffd400 50% 75%, #b9bfd6 75% 100%);
        }

        * { box-sizing: border-box; }

        html, body { height: 100%; }

        body {
            margin: 0;
            font-family: var(--font-body);
            color: var(--text);
            background: #fff;
            -webkit-font-smoothing: antialiased;
        }

        .split {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            min-height: 100%;
        }

        /* ---- painel da marca ---- */
        .showcase {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 56px 64px 48px;
            color: #fff;
            overflow: hidden;
            background: linear-gradient(165deg, var(--night-2) 0%, var(--night) 55%, #0f1131 100%);
        }

        /* barra de cores das provas de impressão: a assinatura do sistema */
        .showcase::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 8px;
            background: var(--cmyk);
        }

        /* marca de registro (alvo de alinhamento das gráficas) */
        .showcase > .regmark {
            position: absolute;
            right: -120px;
            bottom: -120px;
            width: 460px;
            height: 460px;
            color: rgba(255, 255, 255, .11);
            pointer-events: none;
        }

        .showcase > * { position: relative; }

        /* a logo tem fundo branco: vira uma etiqueta */
        .showcase .logo {
            display: block;
            width: 210px;
            height: auto;
            padding: 10px 18px;
            background: #fff;
            border-radius: 14px;
        }

        .showcase h1 {
            margin: 0 0 16px;
            max-width: 500px;
            font-family: var(--font-display);
            font-size: clamp(2.2rem, 3.6vw, 3.2rem);
            font-weight: 800;
            line-height: 1.04;
            letter-spacing: -.04em;
        }

        .showcase p.lead { margin: 0 0 36px; max-width: 440px; color: rgba(255, 255, 255, .78); font-size: 1.05rem; line-height: 1.6; }

        .features { max-width: 460px; margin: 0; padding: 0; list-style: none; }
        .features li {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 0;
            border-top: 1px solid rgba(255, 255, 255, .13);
            font-size: .95rem;
            color: rgba(255, 255, 255, .92);
        }
        .features .ico { flex: none; display: grid; place-items: center; width: 22px; height: 22px; color: var(--accent); }
        .features svg { width: 21px; height: 21px; }

        .showcase .copy { font-size: .8rem; color: rgba(255, 255, 255, .55); }

        /* ---- formulário ---- */
        .pane {
            display: grid;
            place-items: center;
            padding: 32px 24px;
            background: #fff;
        }

        .login { width: min(400px, 100%); }

        .login .mobile-logo { display: none; width: 150px; margin: 0 auto 28px; }

        .login h2 { margin: 0 0 8px; font-family: var(--font-display); font-size: 2rem; font-weight: 800; letter-spacing: -.04em; color: var(--ink); }
        .login .sub { margin: 0 0 30px; color: var(--muted); font-size: 1rem; }

        .field { margin-bottom: 18px; }
        .field label { display: block; margin-bottom: 7px; font-size: .86rem; font-weight: 650; color: #3a4062; }

        .control { position: relative; }
        .control .lead-ico {
            position: absolute;
            left: 15px;
            top: 50%;
            width: 18px;
            height: 18px;
            transform: translateY(-50%);
            color: #8e95b2;
            pointer-events: none;
        }
        .control input {
            width: 100%;
            height: 52px;
            padding: 0 46px 0 45px;
            border: 1px solid var(--line);
            border-radius: 11px;
            background: #f7f8fc;
            color: var(--ink);
            font: inherit;
            outline: none;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }
        .control input::placeholder { color: #a0a6bf; }
        .control input:hover { border-color: #b4bad2; }
        .control input:focus { border-color: var(--brand); background: #fff; box-shadow: 0 0 0 4px rgba(62, 64, 149, .15); }

        .toggle-pass {
            position: absolute;
            right: 7px;
            top: 50%;
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            transform: translateY(-50%);
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: #8e95b2;
            cursor: pointer;
        }
        .toggle-pass:hover { background: #eceef8; color: var(--brand); }
        .toggle-pass svg { width: 18px; height: 18px; }

        .btn-login {
            width: 100%;
            height: 54px;
            margin-top: 8px;
            border: 0;
            border-radius: 11px;
            background: var(--brand);
            color: #fff;
            font: inherit;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(42, 44, 104, .3), inset 0 1px 0 rgba(255, 255, 255, .14);
            transition: background .15s, transform .1s;
        }
        .btn-login:hover { background: var(--brand-600); }
        .btn-login:active { background: var(--brand-700); transform: translateY(1px); }
        .btn-login:focus-visible, .toggle-pass:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

        .login-footer { margin-top: 30px; text-align: center; font-size: .8rem; color: var(--muted); }

        /* alertas */
        .alert {
            position: relative;
            margin: 0 0 20px;
            padding: 12px 40px 12px 14px;
            border: 1px solid transparent;
            border-radius: 11px;
            font-size: .9rem;
        }
        .alert-danger { background: #fdecee; color: #b3202f; border-color: #f4c2c8; }
        .alert-success { background: #e8f8ef; color: #0b7a3b; border-color: #bfe9cf; }
        .alert-warning { background: #fff6e0; color: #8f5b03; border-color: #f5dba4; }
        .alert-info { background: #e6f7fe; color: #036a93; border-color: #b4e3f8; }
        .btn-close {
            position: absolute;
            right: 10px;
            top: 8px;
            border: 0;
            background: transparent;
            color: inherit;
            font-size: 20px;
            line-height: 1;
            opacity: .7;
            cursor: pointer;
        }
        .btn-close::after { content: '×'; }
        .btn-close:hover { opacity: 1; }

        @media (max-width: 900px) {
            .split { grid-template-columns: 1fr; }
            .showcase { display: none; }
            .login .mobile-logo { display: block; }
            .pane { align-items: start; padding-top: 56px; }
            .pane::before {
                content: '';
                position: fixed;
                top: 0; left: 0; right: 0;
                height: 6px;
                background: var(--cmyk);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
</head>

<body>
    <div class="split">
        <aside class="showcase" aria-hidden="true">
            <svg class="regmark" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="100" cy="100" r="46"/>
                <circle cx="100" cy="100" r="74"/>
                <path d="M100 6v188M6 100h188"/>
            </svg>
            <img class="logo" src="<?= e(logo_src()) ?>" alt="">

            <div>
                <h1>Do orçamento à entrega, tudo num só lugar.</h1>
                <p class="lead">Gestão completa para comunicação visual: orçamentos com arte, produção, financeiro e caixa.</p>
                <ul class="features">
                    <li>
                        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg></span>
                        Orçamentos com cálculo por m², metro linear e unidade
                    </li>
                    <li>
                        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg></span>
                        Fila de produção e ordens de serviço automáticas
                    </li>
                    <li>
                        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v12H3z"/><path d="M3 7l2-3h14l2 3M16 13h2"/></svg></span>
                        Contas a pagar, a receber e fluxo de caixa
                    </li>
                </ul>
            </div>

            <div class="copy">© <?= date('Y') ?> Visual Digital</div>
        </aside>

        <main class="pane">
            <div class="login">
                <img class="mobile-logo" src="<?= e(logo_src()) ?>" alt="Visual Digital">
                <h2>Bem-vindo de volta</h2>
                <p class="sub">Entre com seu e-mail e senha para acessar o painel.</p>

                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                        <?= e($flash['msg']) ?>
                        <button type="button" class="btn-close" data-dismiss-alert aria-label="Fechar"></button>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <input type="hidden" name="action" value="login">

                    <div class="field">
                        <label for="email">E-mail</label>
                        <div class="control">
                            <svg class="lead-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <input id="email" type="email" name="email" placeholder="seu@email.com" autocomplete="username" autofocus required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="senha">Senha</label>
                        <div class="control">
                            <svg class="lead-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            <input id="senha" type="password" name="senha" placeholder="Digite sua senha" autocomplete="current-password" required>
                            <button type="button" class="toggle-pass" id="togglePass" aria-label="Mostrar senha" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-login">Entrar no sistema</button>
                </form>

                <div class="login-footer">Visual Pro · Gestão de comunicação visual</div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-dismiss-alert]');
            if (b) { var a = b.closest('.alert'); if (a) a.remove(); }
        });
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
