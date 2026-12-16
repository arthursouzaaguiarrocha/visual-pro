<?php if (can(['admin'])):
    $saldoMes = (float)$stats['entradas'] - (float)$stats['saidas'];
    $taxaAprov = $stats['orcamentos'] > 0 ? round(($stats['aprovados'] / $stats['orcamentos']) * 100) : 0;
    $kpis = [
        ['Clientes', $stats['clientes'], 'Cadastros no sistema', 'text-bg-primary', 'bi-people-fill'],
        ['Orçamentos', $stats['orcamentos'], 'Todos os criados', 'text-bg-dark', 'bi-file-earmark-text-fill'],
        ['Aprovados', $stats['aprovados'], money($stats['totalaprov']) . ' aprovados', 'text-bg-success', 'bi-check-circle-fill'],
        ['Pendentes', $stats['pendentes'], 'Aguardando resposta', 'text-bg-warning', 'bi-hourglass-split'],
        ['Entradas do mês', money($stats['entradas']), 'Caixa no mês atual', 'text-bg-info', 'bi-arrow-down-left-circle-fill'],
        ['Saídas do mês', money($stats['saidas']), 'Caixa no mês atual', 'text-bg-danger', 'bi-arrow-up-right-circle-fill'],
        ['A receber', money($stats['receber_aberto'] ?? 0), 'Vencido: ' . money($stats['receber_vencido'] ?? 0), 'text-bg-primary', 'bi-wallet2'],
        ['A pagar', money($stats['pagar_aberto'] ?? 0), 'Vencido: ' . money($stats['pagar_vencido'] ?? 0), 'text-bg-secondary', 'bi-receipt'],
    ];
?>
    <div class="row g-3 mb-4">
        <?php foreach ($kpis as $st): ?>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm bg-gradient <?= e($st[3]) ?> h-100">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="small fw-semibold opacity-75"><?= e($st[0]) ?></div>
                                <div class="fs-4 fw-bold mt-1"><?= e($st[1]) ?></div>
                            </div>
                            <span class="rounded-3 bg-white bg-opacity-25 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;">
                                <i class="bi <?= e($st[4]) ?> fs-5"></i>
                            </span>
                        </div>
                        <div class="small opacity-75 mt-2"><?= e($st[2]) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <h5 class="card-title fw-bold mb-0">Evolução dos orçamentos</h5>
                    <p class="small text-secondary mb-0">Quantidade e valor aprovado (últimos 6 meses)</p>
                </div>
                <div class="card-body">
                    <canvas id="chartOrc" height="150"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <h5 class="card-title fw-bold mb-0">Status dos orçamentos</h5>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <canvas id="chartStatus" height="190"></canvas>
                    <div class="small text-secondary mt-3 d-flex justify-content-between">
                        <span>Taxa de aprovação</span>
                        <strong class="text-dark"><?= $taxaAprov ?>%</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="card-title fw-bold mb-0">Resumo financeiro e operação</h5>
                    <a class="small fw-semibold text-decoration-none" href="?page=caixa">Caixa <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-3 <?= $saldoMes >= 0 ? 'text-bg-success' : 'text-bg-danger' ?> p-2"><i class="bi bi-cash-coin"></i></span>
                                <div>
                                    <div class="small fw-semibold">Saldo do mês</div>
                                    <div class="text-secondary" style="font-size:.75rem;">Entradas − saídas</div>
                                </div>
                            </div>
                            <strong class="<?= $saldoMes >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($saldoMes) ?></strong>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-3 text-bg-primary p-2"><i class="bi bi-calculator"></i></span>
                                <div>
                                    <div class="small fw-semibold">Total em orçamentos</div>
                                    <div class="text-secondary" style="font-size:.75rem;">Volume acumulado</div>
                                </div>
                            </div>
                            <strong><?= money($stats['totalorc']) ?></strong>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-3 text-bg-info p-2"><i class="bi bi-patch-check-fill"></i></span>
                                <div>
                                    <div class="small fw-semibold">Valor aprovado</div>
                                    <div class="text-secondary" style="font-size:.75rem;"><?= $taxaAprov ?>% de conversão</div>
                                </div>
                            </div>
                            <strong><?= money($stats['totalaprov']) ?></strong>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center border-bottom-0 pb-0">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-3 text-bg-warning p-2"><i class="bi bi-printer-fill"></i></span>
                                <div>
                                    <div class="small fw-semibold">Ordens de serviço abertas</div>
                                    <div style="font-size:.75rem;"><a class="text-decoration-none" href="?page=producao">Abrir fila de produção</a></div>
                                </div>
                            </div>
                            <strong><?= (int)$stats['os'] ?></strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var orcCanvas = document.getElementById('chartOrc');
            if (orcCanvas) {
                new Chart(orcCanvas, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(array_column($chart, 'mes')) ?>,
                        datasets: [{
                            label: 'Orçamentos',
                            data: <?= json_encode(array_map('intval', array_column($chart, 'qtd'))) ?>,
                            backgroundColor: '#0dcaf0',
                            borderRadius: 6,
                            maxBarThickness: 28,
                            yAxisID: 'y'
                        }, {
                            label: 'Valor aprovado (R$)',
                            data: <?= json_encode(array_map('floatval', array_column($chart, 'aprovado'))) ?>,
                            type: 'line',
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.12)',
                            fill: true,
                            borderWidth: 2,
                            pointRadius: 4,
                            yAxisID: 'y1',
                            tension: 0.35
                        }]
                    },
                    options: {
                        responsive: true,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            y: { beginAtZero: true },
                            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
                        }
                    }
                });
            }

            var statusCanvas = document.getElementById('chartStatus');
            if (statusCanvas) {
                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Aprovados', 'Pendentes', 'Outros'],
                        datasets: [{
                            data: [<?= (int)$stats['aprovados'] ?>, <?= (int)$stats['pendentes'] ?>, <?= max(0, (int)$stats['orcamentos'] - (int)$stats['aprovados'] - (int)$stats['pendentes']) ?>],
                            backgroundColor: ['#198754', '#ffc107', '#adb5bd'],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        cutout: '66%',
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            }
        })();
    </script>

<?php elseif (can(['vendedor'])): ?>
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Orçamentos', $stats['orcamentos'], 'Cadastrados no sistema', 'text-bg-primary', 'bi-file-earmark-text-fill'],
            ['Pendentes', $stats['pendentes'], 'Aguardando aprovação', 'text-bg-warning', 'bi-hourglass-split'],
            ['Ordens em andamento', $stats['os'], 'Fila de produção ativa', 'text-bg-info', 'bi-printer-fill'],
        ] as $st): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-gradient <?= e($st[3]) ?> h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="small fw-semibold opacity-75"><?= e($st[0]) ?></div>
                                <div class="fs-4 fw-bold mt-1"><?= e($st[1]) ?></div>
                            </div>
                            <span class="rounded-3 bg-white bg-opacity-25 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;">
                                <i class="bi <?= e($st[4]) ?> fs-5"></i>
                            </span>
                        </div>
                        <div class="small opacity-75 mt-2"><?= e($st[2]) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title fw-bold">Área de produção</h5>
            <p class="text-secondary">Acompanhe suas ordens de serviço e atualize o andamento da produção.</p>
            <a class="btn btn-primary" href="?page=producao"><i class="bi bi-printer-fill me-1"></i> Abrir fila de produção</a>
        </div>
    </div>
<?php endif ?>

<?php if (can(['admin', 'vendedor'])): ?>
    <div class="row g-3">
        <div class="<?= can(['admin']) ? 'col-xl-8' : 'col-12' ?>">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="card-title fw-bold mb-0">Orçamentos recentes</h5>
                    <a class="btn btn-sm btn-outline-primary" href="?page=orcamentos">Ver todos</a>
                </div>
                <div class="card-body pt-2">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nº</th>
                                    <th>Cliente</th>
                                    <th>Descrição</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent as $r): ?>
                                    <tr>
                                        <td class="fw-semibold">#<?= $r['id'] ?></td>
                                        <td><?= e($r['cliente']) ?></td>
                                        <td><?= e($r['descricao']) ?></td>
                                        <td class="fw-semibold"><?= money($r['valor']) ?></td>
                                        <td><span class="badge rounded-pill text-bg-<?= ['aprovado' => 'success', 'pendente' => 'warning', 'rejeitado' => 'danger', 'cancelado' => 'secondary'][$r['status']] ?? 'secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                                        <td><?= date('d/m/Y', strtotime($r['criado_em'])) ?></td>
                                    </tr>
                                <?php endforeach ?>
                                <?php if (!$recent): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-secondary py-4">Ainda não há orçamentos cadastrados.</td>
                                    </tr>
                                <?php endif ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <?php if (can(['admin'])): ?>
            <div class="col-xl-4">
                <div class="card border border-danger-subtle bg-danger-subtle bg-opacity-25 shadow-sm h-100">
                    <div class="card-header bg-transparent border-0 pt-3 pb-0">
                        <h5 class="card-title fw-bold text-danger mb-0"><i class="bi bi-exclamation-triangle-fill me-1"></i> Atenção e prazos</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <a href="?page=contas_receber&filtro=vencidas" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small fw-semibold">A receber vencido</div>
                                    <div class="text-secondary" style="font-size:.75rem;">Ver títulos vencidos</div>
                                </div>
                                <strong class="<?= ($stats['receber_vencido'] ?? 0) > 0 ? 'text-danger' : 'text-dark' ?>"><?= money($stats['receber_vencido'] ?? 0) ?></strong>
                            </a>
                            <a href="?page=contas_pagar&filtro=vencidas" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small fw-semibold">A pagar vencido</div>
                                    <div class="text-secondary" style="font-size:.75rem;">Ver contas vencidas</div>
                                </div>
                                <strong class="<?= ($stats['pagar_vencido'] ?? 0) > 0 ? 'text-danger' : 'text-dark' ?>"><?= money($stats['pagar_vencido'] ?? 0) ?></strong>
                            </a>
                            <a href="?page=orcamentos" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small fw-semibold">Orçamentos pendentes</div>
                                    <div class="text-secondary" style="font-size:.75rem;">Acompanhar retorno</div>
                                </div>
                                <span class="badge rounded-pill text-bg-warning"><?= (int)$stats['pendentes'] ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif ?>
    </div>
<?php endif ?>
