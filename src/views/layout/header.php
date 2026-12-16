<?php require_once __DIR__ . '/../logo.php'; ?><!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> • Visual Pro</title>
    <link rel="icon" href="<?= e(logo_src()) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        <?php
        $__css = __DIR__ . '/../theme.css';
        if (is_file($__css)) {
            readfile($__css);
        }
        ?>
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php
    $userNome = (string) ($_SESSION['user']['nome'] ?? '');
    $partes = preg_split('/\s+/', trim($userNome)) ?: [];
    $__sub = function ($t) {
        return function_exists('mb_substr') ? mb_substr($t, 0, 1) : substr($t, 0, 1);
    };
    $iniciais = ($partes[0] ?? '?') !== '' ? ($__sub($partes[0] ?? '?') . (count($partes) > 1 ? $__sub(end($partes)) : '')) : '?';
    $iniciais = function_exists('mb_strtoupper') ? mb_strtoupper($iniciais) : strtoupper($iniciais);

    $navGroups = [
        'Geral' => [
            ['dashboard', 'bi-grid-1x2-fill', 'Dashboard', ['admin', 'vendedor', 'producao']],
        ],
        'Comercial' => [
            ['clientes', 'bi-people-fill', 'Clientes', ['admin', 'vendedor']],
            ['orcamentos', 'bi-file-earmark-text-fill', 'Orçamentos', ['admin', 'vendedor']],
            ['vendas', 'bi-graph-up-arrow', 'Vendas', ['admin', 'vendedor']],
        ],
        'Catálogo' => [
            ['produtos', 'bi-box-seam-fill', 'Produtos', ['admin']],
            ['materias', 'bi-layers-fill', 'Matérias', ['admin']],
            ['servicos', 'bi-tools', 'Serviços', ['admin']],
        ],
        'Operação' => [
            ['producao', 'bi-printer-fill', 'Produção / OS', ['admin', 'producao']],
        ],
        'Financeiro' => [
            ['contas_receber', 'bi-arrow-down-circle-fill', 'A receber', ['admin', 'vendedor']],
            ['contas_pagar', 'bi-arrow-up-circle-fill', 'A pagar', ['admin']],
            ['cartoes', 'bi-credit-card-2-front-fill', 'Cartões de crédito', ['admin']],
            ['caixa', 'bi-wallet2', 'Caixa', ['admin']],
        ],
        'Administração' => [
            ['usuarios', 'bi-person-gear', 'Usuários', ['admin']],
        ],
    ];
    ?>

    <div class="d-flex min-vh-100">
        <aside class="offcanvas-lg offcanvas-start text-bg-dark flex-shrink-0" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel" style="width:220px;">
            <div class="offcanvas-body d-flex flex-column h-100 p-2 px-3">
                <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-secondary flex-shrink-0">
                    <a href="?page=dashboard" id="sidebarMenuLabel" class="d-flex align-items-center justify-content-center w-100 text-decoration-none">
                        <img src="<?= e(logo_src()) ?>" alt="Visual Digital" class="img-fluid" style="max-height:42px;object-fit:contain;">
                    </a>
                    <button type="button" class="btn-close btn-close-white d-lg-none ms-2" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Fechar menu"></button>
                </div>

                <div class="overflow-y-auto flex-grow-1" style="min-height:0;">
                    <ul class="nav nav-pills flex-column gap-0">
                        <?php foreach ($navGroups as $groupName => $navItems):
                            $visible = array_values(array_filter($navItems, fn($n) => can($n[3])));
                            if (!$visible) continue;
                            ?>
                            <li class="nav-item text-uppercase text-secondary fw-semibold mt-2 mb-1 px-2" style="font-size:.66rem;letter-spacing:.06em;"><?= e($groupName) ?></li>
                            <?php foreach ($visible as $n):
                                $active = ($page === $n[0]);
                                ?>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-2 small d-flex align-items-center gap-2 <?= $active ? 'active' : 'text-white-50' ?>" href="?page=<?= $n[0] ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                                        <i class="bi <?= $n[1] ?>" aria-hidden="true"></i>
                                        <span class="text-truncate"><?= e($n[2]) ?></span>
                                    </a>
                                </li>
                            <?php endforeach ?>
                        <?php endforeach ?>
                    </ul>
                </div>

                <div class="mt-auto pt-2 border-top border-secondary flex-shrink-0">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width:30px;height:30px;font-size:.74rem;"><?= e($iniciais) ?></span>
                        <div style="min-width:0;">
                            <div class="small fw-semibold text-white text-truncate" style="font-size:.8rem;"><?= e($userNome) ?></div>
                            <div class="text-secondary text-capitalize" style="font-size:.7rem;"><?= e($_SESSION['user']['perfil']) ?></div>
                        </div>
                    </div>
                    <form method="post">
                        <input type="hidden" name="action" value="logout">
                        <button class="btn btn-outline-light btn-sm py-1 w-100" title="Sair"><i class="bi bi-box-arrow-right me-1"></i> Sair</button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-grow-1 d-flex flex-column" style="min-width:0;">
            <nav class="navbar navbar-dark bg-dark border-bottom border-secondary sticky-top px-3 px-lg-4 py-2 gap-2">
                <button class="btn btn-outline-light btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-label="Abrir menu">
                    <i class="bi bi-list"></i>
                </button>
                <img class="d-lg-none" src="<?= e(logo_src()) ?>" alt="Visual Digital" style="height:32px;object-fit:contain;">

                <div class="input-group input-group-sm d-none d-md-flex" style="max-width:340px;">
                    <span class="input-group-text bg-white border-0 rounded-start-pill ps-3 text-secondary"><i class="bi bi-search"></i></span>
                    <input type="search" id="globalSearch" class="form-control border-0 rounded-end-pill shadow-none" placeholder="Pesquisar em <?= e($title) ?>..." aria-label="Pesquisar na página atual">
                </div>

                <div class="ms-auto d-flex align-items-center gap-2">
                    <?php if (can(['admin', 'vendedor']) && $page !== 'orcamentos'): ?>
                        <a class="btn btn-primary btn-sm rounded-pill d-none d-sm-inline-flex align-items-center gap-1" href="?page=orcamentos">
                            <i class="bi bi-plus-lg"></i><span>Novo orçamento</span>
                        </a>
                    <?php endif; ?>
                    <span class="badge rounded-pill text-bg-light py-2 px-3 d-none d-md-inline-flex align-items-center gap-1">
                        <i class="bi bi-calendar3 text-primary"></i> <?= date('d/m/Y') ?>
                    </span>
                </div>
            </nav>

            <main class="container-fluid p-3 p-lg-4 flex-grow-1">
                <div class="mb-3">
                    <div class="small text-secondary"><strong class="text-primary">Visual Pro</strong> / <?= e($title) ?></div>
                    <h2 class="h4 fw-bold mb-0"><?= e($title) ?></h2>
                </div>
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                        <?= e($flash['msg']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                    </div>
                <?php endif ?>
