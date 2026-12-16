<?php
$cartoes = $cartoes ?? [];
$lancamentos = $lancamentos ?? [];
$faturasRows = $faturasRows ?? [];
$detalhesFatura = $detalhesFatura ?? [];
$resumoPorCartao = $resumoPorCartao ?? [];
$cartaoFiltro = (int)($cartaoFiltro ?? 0);
$bandeiras = ['Mastercard', 'Visa', 'Elo', 'Amex', 'Hipercard', 'Outro'];
$cartoesAtivos = array_values(array_filter($cartoes, static fn($c) => (int)$c['ativo'] === 1));
$faturasVisiveis = $cartaoFiltro > 0
    ? array_values(array_filter($faturasRows, static fn($f) => (int)$f['cartao_id'] === $cartaoFiltro))
    : $faturasRows;
?>

<!-- Cartões cadastrados -->
<div class="panel mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-credit-card-2-front text-primary me-1"></i> Meus cartões de crédito</h5>
            <div class="small text-secondary">Lance as compras parceladas aqui. O sistema soma automaticamente as parcelas do mês em uma única fatura no menu <a href="?page=contas_pagar&cartao_id=todos_cartoes">A pagar</a>.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNovoCartao">
                <i class="bi bi-plus-lg me-1"></i> Novo cartão
            </button>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNovaCompraCartao" <?= !$cartoesAtivos ? 'disabled title="Cadastre um cartão primeiro"' : '' ?>>
                <i class="bi bi-bag-plus me-1"></i> Lançar compra parcelada
            </button>
        </div>
    </div>

    <?php if (!$cartoes): ?>
        <div class="text-center text-secondary py-4">
            Nenhum cartão cadastrado ainda. Clique em <strong>Novo cartão</strong> para começar.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($cartoes as $c):
                $cid = (int)$c['id'];
                $ativo = (int)$c['ativo'] === 1;
                $info = $resumoPorCartao[$cid] ?? ['aberto' => 0.0, 'qtd_faturas_abertas' => 0, 'qtd_compras' => 0];
                $selecionado = $cartaoFiltro === $cid;
            ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 <?= $selecionado ? 'border-primary border-2 shadow-sm' : 'border' ?> <?= !$ativo ? 'opacity-75 bg-light' : '' ?>">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="fw-bold"><?= e($c['nome']) ?></div>
                                        <div class="small text-secondary">
                                            <?= e($c['bandeira'] ?: 'Cartão') ?>
                                            <?= !empty($c['ultimos_digitos']) ? ' · •••• ' . e($c['ultimos_digitos']) : '' ?>
                                        </div>
                                    </div>
                                    <span class="badge text-bg-<?= $ativo ? 'success' : 'secondary' ?>"><?= $ativo ? 'Ativo' : 'Inativo' ?></span>
                                </div>

                                <div class="d-flex justify-content-between small text-secondary border-top pt-2 mt-2">
                                    <span>Faturas em aberto (<?= (int)$info['qtd_faturas_abertas'] ?>):</span>
                                    <strong class="<?= $info['aberto'] > 0 ? 'text-danger' : 'text-dark' ?>"><?= money($info['aberto']) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between small text-secondary">
                                    <span>Compras lançadas:</span>
                                    <strong><?= (int)$info['qtd_compras'] ?></strong>
                                </div>
                                <div class="d-flex justify-content-between small text-secondary">
                                    <span>Limite:</span>
                                    <span><?= (float)$c['limite'] > 0 ? money($c['limite']) : '—' ?></span>
                                </div>
                                <div class="small text-secondary mt-1">
                                    Fecha dia <strong><?= (int)$c['dia_fechamento'] ?></strong> · Vence dia <strong><?= (int)$c['dia_vencimento'] ?></strong>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-1 mt-3 pt-2 border-top">
                                <?php if ($ativo): ?>
                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1 btn-lancar-cartao" data-cartao-id="<?= $cid ?>">
                                        <i class="bi bi-plus-circle me-1"></i> Lançar compra
                                    </button>
                                <?php endif ?>
                                <a class="btn btn-sm <?= $selecionado ? 'btn-dark' : 'btn-outline-secondary' ?>"
                                   href="?page=cartoes<?= $selecionado ? '' : '&cartao_id=' . $cid ?>"
                                   title="<?= $selecionado ? 'Mostrar todos os cartões' : 'Ver compras deste cartão' ?>">
                                    <i class="bi bi-funnel"></i> <?= $selecionado ? 'Todos' : 'Filtrar' ?>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-icon" data-open="#editarCartao<?= $cid ?>" title="Editar cartão">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form method="post" class="m-0" onsubmit="return confirm('<?= ($info['qtd_compras'] > 0 || $info['qtd_faturas_abertas'] > 0) ? 'Alterar status (ativar/desativar) deste cartão?' : 'Excluir este cartão?' ?>')">
                                    <input type="hidden" name="action" value="cartao_delete">
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <button class="btn btn-sm btn-outline-danger btn-icon" title="Excluir / desativar"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal editar cartão -->
                <div class="modal fade" id="editarCartao<?= $cid ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="post">
                                <input type="hidden" name="action" value="cartao_save">
                                <input type="hidden" name="id" value="<?= $cid ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title">Editar cartão</h5>
                                    <button type="button" class="btn-close" data-close aria-label="Fechar"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-12"><label class="form-label">Nome do cartão</label><input class="form-control" name="nome" value="<?= e($c['nome']) ?>" required></div>
                                        <div class="col-md-6"><label class="form-label">Bandeira</label>
                                            <select class="form-select" name="bandeira">
                                                <?php foreach ($bandeiras as $b): ?>
                                                    <option value="<?= e($b) ?>" <?= ($c['bandeira'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                                                <?php endforeach ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6"><label class="form-label">Últimos 4 dígitos</label><input class="form-control" name="ultimos_digitos" maxlength="4" value="<?= e($c['ultimos_digitos'] ?? '') ?>" placeholder="Ex: 1234"></div>
                                        <div class="col-md-4"><label class="form-label">Limite (R$)</label><input class="form-control" type="number" min="0" step="0.01" name="limite" value="<?= e($c['limite']) ?>"></div>
                                        <div class="col-md-4"><label class="form-label">Dia fechamento</label><input class="form-control" type="number" min="1" max="31" name="dia_fechamento" value="<?= (int)$c['dia_fechamento'] ?>" required></div>
                                        <div class="col-md-4"><label class="form-label">Dia vencimento</label><input class="form-control" type="number" min="1" max="31" name="dia_vencimento" value="<?= (int)$c['dia_vencimento'] ?>" required></div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-close>Fechar</button>
                                    <button class="btn btn-primary" type="submit">Salvar alterações</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>

<!-- Compras parceladas por cartão -->
<div class="panel mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h5 class="fw-bold mb-0"><i class="bi bi-bag-check text-primary me-1"></i> Compras parceladas por cartão</h5>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm">
                <a class="btn btn-outline-primary <?= $cartaoFiltro === 0 ? 'active' : '' ?>" href="?page=cartoes">Todos</a>
                <?php foreach ($cartoes as $c): ?>
                    <a class="btn btn-outline-primary <?= $cartaoFiltro === (int)$c['id'] ? 'active' : '' ?>"
                       href="?page=cartoes&cartao_id=<?= (int)$c['id'] ?>"><?= e($c['nome']) ?></a>
                <?php endforeach ?>
            </div>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNovaCompraCartao" <?= !$cartoesAtivos ? 'disabled' : '' ?>>
                <i class="bi bi-plus-lg me-1"></i> Nova compra
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Cartão</th>
                    <th>Nome da dívida / compra</th>
                    <th>Data compra</th>
                    <th>Valor total</th>
                    <th>Parcelas</th>
                    <th>Faturas (início → fim)</th>
                    <th>Progresso (via A pagar)</th>
                    <th class="col-acoes">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$lancamentos): ?>
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-4">Nenhuma compra parcelada cadastrada<?= $cartaoFiltro > 0 ? ' para este cartão' : '' ?>.</td>
                    </tr>
                <?php endif ?>
                <?php foreach ($lancamentos as $l):
                    $lid = (int)$l['id'];
                    $vt = (float)$l['valor_total'];
                    $parc = max(1, (int)$l['parcelas']);
                    $pagas = (int)($l['pagas_calc'] ?? 0);
                    $valParc = $vt / $parc;
                    $pct = (int)round(($pagas / $parc) * 100);
                    $quitada = $pagas >= $parc;
                    $compIniFmt = date('m/Y', strtotime($l['comp_inicio'] . '-01'));
                    $compFimFmt = date('m/Y', strtotime($l['comp_fim'] . '-01'));
                ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($l['cartao_nome']) ?></div>
                            <?php if (!empty($l['ultimos_digitos'])): ?>
                                <div class="small text-secondary">•••• <?= e($l['ultimos_digitos']) ?></div>
                            <?php endif ?>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($l['descricao']) ?></div>
                            <?php if (!empty($l['observacoes'])): ?>
                                <div class="small text-secondary"><?= e($l['observacoes']) ?></div>
                            <?php endif ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($l['data_compra'])) ?></td>
                        <td class="fw-semibold"><?= money($vt) ?></td>
                        <td><?= $parc ?>x de <strong><?= money($valParc) ?></strong></td>
                        <td class="small"><?= $parc > 1 ? $compIniFmt . ' → ' . $compFimFmt : $compIniFmt ?></td>
                        <td style="min-width:140px;">
                            <div class="progress mb-1" style="height:6px;">
                                <div class="progress-bar <?= $quitada ? 'bg-success' : '' ?>" style="width:<?= $pct ?>%"></div>
                            </div>
                            <div class="small text-secondary"><?= $pagas ?>/<?= $parc ?> paga(s)</div>
                        </td>
                        <td class="col-acoes">
                            <div class="acoes">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-icon" data-open="#editarCompra<?= $lid ?>" title="Editar"><i class="bi bi-pencil-square"></i></button>
                                <form method="post" class="m-0" onsubmit="return confirm('Excluir esta compra? A fatura correspondente em A pagar será recalculada.')">
                                    <input type="hidden" name="action" value="cartao_lanc_delete">
                                    <input type="hidden" name="id" value="<?= $lid ?>">
                                    <button class="btn btn-sm btn-outline-danger btn-icon" title="Excluir"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <!-- Modal editar compra -->
                    <div class="modal fade" id="editarCompra<?= $lid ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form method="post">
                                    <input type="hidden" name="action" value="cartao_lanc_save">
                                    <input type="hidden" name="id" value="<?= $lid ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Editar compra no cartão</h5>
                                        <button type="button" class="btn-close" data-close aria-label="Fechar"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label">Cartão de crédito</label>
                                                <select class="form-select" name="cartao_id" required>
                                                    <?php foreach ($cartoes as $ct): ?>
                                                        <option value="<?= (int)$ct['id'] ?>" <?= (int)$ct['id'] === (int)$l['cartao_id'] ? 'selected' : '' ?>><?= e($ct['nome']) ?></option>
                                                    <?php endforeach ?>
                                                </select>
                                            </div>
                                            <div class="col-12"><label class="form-label">Nome da dívida / compra</label><input class="form-control" name="descricao" value="<?= e($l['descricao']) ?>" required></div>
                                            <div class="col-md-6"><label class="form-label">Valor total (R$)</label><input class="form-control" type="number" min="0.01" step="0.01" name="valor_total" value="<?= e($l['valor_total']) ?>" required></div>
                                            <div class="col-md-6"><label class="form-label">Parcelas</label><input class="form-control" type="number" min="1" max="60" name="parcelas" value="<?= (int)$l['parcelas'] ?>" required></div>
                                            <div class="col-md-6"><label class="form-label">Data da compra</label><input class="form-control" type="date" name="data_compra" value="<?= e($l['data_compra']) ?>" required></div>
                                            <div class="col-md-6"><label class="form-label">1ª fatura (Mês/Ano)</label><input class="form-control" type="month" name="primeira_competencia" value="<?= e($l['comp_inicio']) ?>" required></div>
                                            <div class="col-12"><label class="form-label">Observações</label><input class="form-control" name="observacoes" value="<?= e($l['observacoes'] ?? '') ?>"></div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-close>Fechar</button>
                                        <button class="btn btn-primary" type="submit">Salvar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Resumo das faturas consolidadas geradas em A pagar -->
<div class="panel">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-receipt text-primary me-1"></i> Faturas consolidadas (em A pagar)</h5>
            <div class="small text-secondary">Cada mês agrupa todas as parcelas do cartão em uma única conta no menu A pagar.</div>
        </div>
        <a class="btn btn-outline-primary btn-sm" href="?page=contas_pagar&cartao_id=<?= $cartaoFiltro > 0 ? $cartaoFiltro : 'todos_cartoes' ?>">
            Ir para A pagar <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle">
            <thead>
                <tr>
                    <th>Cartão</th>
                    <th>Fatura</th>
                    <th>Parcelas incluídas nesta fatura</th>
                    <th>Vencimento</th>
                    <th>Valor cheio (em A pagar)</th>
                    <th>Pago</th>
                    <th>Status</th>
                    <th class="col-acoes"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$faturasVisiveis): ?>
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-3">Nenhuma fatura gerada ainda.</td>
                    </tr>
                <?php endif ?>
                <?php foreach ($faturasVisiveis as $fv):
                    $stBadge = match ($fv['status']) {
                        'pago' => 'success',
                        'parcial' => 'warning',
                        default => ($fv['data_vencimento'] < date('Y-m-d') ? 'danger' : 'primary'),
                    };
                    $itensFat = $detalhesFatura[(int)$fv['cartao_id']][(string)$fv['fatura_competencia']] ?? [];
                ?>
                    <tr>
                        <td class="fw-semibold"><?= e($fv['cartao_nome']) ?></td>
                        <td><?= date('m/Y', strtotime($fv['fatura_competencia'] . '-01')) ?></td>
                        <td class="small text-secondary"><?= e($itensFat ? implode(' · ', $itensFat) : '—') ?></td>
                        <td><?= date('d/m/Y', strtotime($fv['data_vencimento'])) ?></td>
                        <td class="fw-semibold"><?= money($fv['valor']) ?></td>
                        <td><?= money($fv['valor_pago']) ?></td>
                        <td><span class="badge text-bg-<?= $stBadge ?>"><?= e(ucfirst($fv['status'])) ?></span></td>
                        <td class="col-acoes">
                            <a class="btn btn-sm btn-outline-primary" href="?page=contas_pagar&cartao_id=<?= (int)$fv['cartao_id'] ?>&ano=<?= substr($fv['fatura_competencia'], 0, 4) ?>&mes=<?= substr($fv['fatura_competencia'], 5, 2) ?>&filtro=<?= $fv['status'] === 'pago' ? 'pagas' : 'abertas' ?>">
                                Abrir em A pagar
                            </a>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Cadastrar novo cartão -->
<div class="modal fade" id="modalNovoCartao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="action" value="cartao_save">
                <div class="modal-header">
                    <h5 class="modal-title">Novo cartão de crédito</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Nome do cartão</label><input class="form-control" name="nome" required placeholder="Ex: Nubank, Itaú, Santander"></div>
                        <div class="col-md-6"><label class="form-label">Bandeira</label>
                            <select class="form-select" name="bandeira">
                                <?php foreach ($bandeiras as $b): ?><option value="<?= e($b) ?>"><?= e($b) ?></option><?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Últimos 4 dígitos <span class="text-secondary small">(opcional)</span></label><input class="form-control" name="ultimos_digitos" maxlength="4" placeholder="Ex: 4589"></div>
                        <div class="col-md-4"><label class="form-label">Limite (R$)</label><input class="form-control" type="number" min="0" step="0.01" name="limite" placeholder="0,00"></div>
                        <div class="col-md-4"><label class="form-label">Dia fechamento</label><input class="form-control" type="number" min="1" max="31" name="dia_fechamento" value="10" required></div>
                        <div class="col-md-4"><label class="form-label">Dia vencimento</label><input class="form-control" type="number" min="1" max="31" name="dia_vencimento" value="17" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-primary" type="submit">Cadastrar cartão</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Lançar compra parcelada no cartão -->
<div class="modal fade" id="modalNovaCompraCartao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="action" value="cartao_lanc_save">
                <div class="modal-header">
                    <h5 class="modal-title">Lançar compra parcelada no cartão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Cartão de crédito</label>
                            <select class="form-select" name="cartao_id" id="lancCartaoSelect" required>
                                <option value="">Selecione o cartão...</option>
                                <?php foreach ($cartoesAtivos as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>"
                                        data-fech="<?= (int)$c['dia_fechamento'] ?>"
                                        <?= $cartaoFiltro === (int)$c['id'] ? 'selected' : '' ?>>
                                        <?= e($c['nome']) ?><?= !empty($c['ultimos_digitos']) ? ' (•••• ' . e($c['ultimos_digitos']) . ')' : '' ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nome da dívida / compra</label>
                            <input class="form-control" name="descricao" required placeholder="Ex: Compra de lona, material, assinatura...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Valor total (R$)</label>
                            <input class="form-control" type="number" min="0.01" step="0.01" name="valor_total" id="lancValorTotal" required placeholder="100.00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Número de parcelas</label>
                            <input class="form-control" type="number" min="1" max="60" name="parcelas" id="lancParcelas" value="1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Data da compra</label>
                            <input class="form-control" type="date" name="data_compra" id="lancDataCompra" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">1ª fatura (Mês/Ano)</label>
                            <input class="form-control" type="month" name="primeira_competencia" id="lancPrimeiraComp" value="<?= date('Y-m') ?>" required>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-info py-2 mb-0 small" id="lancPreviewParcela">
                                Informe o valor e as parcelas para ver como entra na fatura do A pagar.
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observações <span class="text-secondary small">(opcional)</span></label>
                            <input class="form-control" name="observacoes" placeholder="Detalhes opcionais">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-primary" type="submit">Lançar compra</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        const valEl = document.getElementById('lancValorTotal');
        const parcEl = document.getElementById('lancParcelas');
        const dataEl = document.getElementById('lancDataCompra');
        const compEl = document.getElementById('lancPrimeiraComp');
        const prevEl = document.getElementById('lancPreviewParcela');
        const selCartao = document.getElementById('lancCartaoSelect');
        const modalLanc = document.getElementById('modalNovaCompraCartao');

        function calcPrimeiraComp() {
            if (!dataEl || !compEl || !dataEl.value) return;
            const opt = selCartao?.selectedOptions?.[0];
            const fech = parseInt(opt?.dataset?.fech || '10', 10) || 10;
            const parts = dataEl.value.split('-').map(Number);
            if (parts.length !== 3) return;
            let y = parts[0], m = parts[1], d = parts[2];
            if (d >= fech) {
                m += 1;
                if (m > 12) { m = 1; y += 1; }
            }
            compEl.value = String(y) + '-' + String(m).padStart(2, '0');
        }

        function updatePreview() {
            if (!valEl || !parcEl || !prevEl) return;
            const v = parseFloat(valEl.value || '0') || 0;
            const p = Math.max(1, Math.min(60, parseInt(parcEl.value || '1', 10) || 1));
            if (v <= 0) {
                prevEl.textContent = 'Informe o valor e as parcelas para ver como entra na fatura do A pagar.';
                return;
            }
            const cada = (v / p).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
            const compTxt = compEl && compEl.value ? compEl.value.split('-').reverse().join('/') : '';
            prevEl.innerHTML = '<strong>' + p + 'x de ' + cada + '</strong>' + (compTxt ? ' · 1ª parcela na fatura de <strong>' + compTxt + '</strong> (somada automaticamente em A pagar).' : '');
        }

        selCartao?.addEventListener('change', () => { calcPrimeiraComp(); updatePreview(); });
        dataEl?.addEventListener('change', () => { calcPrimeiraComp(); updatePreview(); });
        valEl?.addEventListener('input', updatePreview);
        parcEl?.addEventListener('input', updatePreview);
        compEl?.addEventListener('change', updatePreview);

        document.querySelectorAll('.btn-lancar-cartao').forEach(btn => {
            btn.addEventListener('click', () => {
                if (selCartao) selCartao.value = btn.dataset.cartaoId || '';
                calcPrimeiraComp();
                updatePreview();
                if (modalLanc && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(modalLanc).show();
                }
            });
        });

        calcPrimeiraComp();
    })();
</script>
