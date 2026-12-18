<?php
$periodoQuery = $periodoQuery ?? '';
$periodoLabel = $periodoLabel ?? 'Todos os períodos';
$filtroAno = $filtroAno ?? '';
$filtroMes = $filtroMes ?? '';
$filtroDe = $filtroDe ?? '';
$filtroAte = $filtroAte ?? '';
$pageName = 'contas_receber';
$__filtroPartial = __DIR__ . '/../partials/filtro_periodo.php';
if (is_file($__filtroPartial)) {
    require $__filtroPartial;
} else {
    echo '<div class="alert alert-warning">Filtro de período indisponível: envie o arquivo <code>src/views/partials/filtro_periodo.php</code> para o servidor.</div>';
}
?>
            <div class="row g-3 mb-4">
                <?php foreach (
                    [
                        ['Em aberto', money($resumo['aberto'] ?? 0), (int)($resumo['qtd_aberto'] ?? 0) . ' contas'],
                        ['Vencido', money($resumo['vencido'] ?? 0), 'Atenção aos prazos'],
                        ['Recebido no período', money($resumo['recebido_periodo'] ?? $resumo['recebido'] ?? 0), e($periodoLabel)],
                        ['Previsto no período', money($resumo['previsto_periodo'] ?? 0), 'Pelos vencimentos'],
                        ['Aberto no período', money($resumo['aberto_periodo'] ?? 0), 'Saldo em aberto'],
                    ] as $st
                ): ?>
                    <div class="col-6 col-xl">
                        <div class="stat h-100">
                            <div class="label"><?= e($st[0]) ?></div>
                            <div class="value" style="font-size:1.35rem"><?= $st[1] ?></div>
                            <div class="hint"><?= $st[2] ?></div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
            <div class="panel">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h5 class="fw-bold mb-0">Lista de contas</h5>
                        <button type="button" class="btn btn-primary btn-sm no-print" data-bs-toggle="modal" data-bs-target="#modalNovaContaReceber">
                            <i class="bi bi-plus-lg me-1"></i> Nova conta a receber
                        </button>
                    </div>
                    <div class="btn-group btn-group-sm no-print">
                        <?php foreach (['abertas' => 'Abertas', 'vencidas' => 'Vencidas', 'pagas' => 'Pagas', 'canceladas' => 'Canceladas', 'todas' => 'Todas'] as $k => $lab): ?>
                            <a class="btn btn-outline-primary <?= ($filtro ?? 'abertas') === $k ? 'active' : '' ?>" href="?page=contas_receber&filtro=<?= $k ?><?= $periodoQuery ?>"><?= $lab ?></a>
                        <?php endforeach ?>
                    </div>
                </div>
                <div class="alert alert-primary d-none d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3 no-print lote-bar" id="loteBar">
                    <div class="small fw-semibold">
                        <span id="loteQtd">0</span> conta(s) selecionada(s) · Total a receber: <strong id="loteTotal">R$ 0,00</strong>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="loteLimpar">Limpar seleção</button>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalBaixaLote">
                            <i class="bi bi-check2-all me-1"></i> Receber selecionadas
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th class="no-print" style="width:36px;"><input type="checkbox" class="form-check-input" id="chkLoteTodos" title="Selecionar todas as contas visíveis"></th>
                                <th>#</th>
                                <th>Cliente</th>
                                <th>Descrição</th>
                                <th>Valor</th>
                                <th>Pago</th>
                                <th>Vencimento</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?><tr>
                                    <td colspan="9" class="text-secondary">Nenhuma conta neste filtro.</td>
                                </tr><?php endif ?>
                            <?php foreach ($rows as $r):
                                $saldo = (float)$r['valor'] - (float)$r['valor_pago'];
                                $abertaLote = in_array($r['status'], ['pendente', 'parcial'], true) && $saldo > 0.009;
                                $vencido = in_array($r['status'], ['pendente', 'parcial'], true) && $r['data_vencimento'] < date('Y-m-d');
                                $badge = match ($r['status']) {
                                    'pago' => 'success',
                                    'parcial' => 'warning',
                                    'cancelado' => 'secondary',
                                    default => ($vencido ? 'danger' : 'primary'),
                                };
                            ?>
                                <tr class="<?= $vencido ? 'table-danger' : '' ?>">
                                    <td class="no-print">
                                        <?php if ($abertaLote): ?>
                                            <input type="checkbox" class="form-check-input chk-lote-item" value="<?= (int)$r['id'] ?>" data-saldo="<?= number_format($saldo, 2, '.', '') ?>" aria-label="Selecionar conta #<?= (int)$r['id'] ?>">
                                        <?php endif ?>
                                    </td>
                                    <td><?= (int)$r['id'] ?><?php if ($r['orcamento_id']): ?><br><small class="text-secondary">Orç. #<?= (int)$r['orcamento_id'] ?></small><?php endif ?></td>
                                    <td><?= e($r['cliente'] ?? '—') ?></td>
                                    <td><?= e($r['descricao']) ?></td>
                                    <td><?= money($r['valor']) ?></td>
                                    <td><?= money($r['valor_pago']) ?><?php if ($r['status'] === 'parcial'): ?><div class="small text-secondary">falta <?= money($saldo) ?></div><?php endif ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['data_vencimento'])) ?><?php if ($vencido): ?><br><span class="badge text-bg-danger">vencida</span><?php endif ?></td>
                                    <td><span class="badge text-bg-<?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
                                    <td>
                                        <?php if ($r['status'] === 'pendente' && (float)$r['valor_pago'] == 0.0): ?><button type="button" class="btn btn-sm btn-outline-primary btn-icon" data-open="#editarReceber<?= (int)$r['id'] ?>" title="Visualizar / editar" aria-label="Visualizar / editar"><i class="bi bi-pencil-square"></i></button>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Cancelar esta conta?')"><input type="hidden" name="action" value="conta_receber_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-icon" title="Excluir / cancelar" aria-label="Excluir / cancelar"><i class="bi bi-trash"></i></button></form>
                                            <div class="modal fade" id="editarReceber<?= (int)$r['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <form method="post">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Editar conta a receber</h5><button type="button" class="btn-close" data-close></button>
                                                            </div>
                                                            <div class="modal-body"><input type="hidden" name="action" value="conta_receber_update"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><label class="form-label">Cliente</label><select class="form-select mb-2" name="cliente_id">
                                                                    <option value="">Sem cliente</option><?php foreach ($clientes as $cl): ?><option value="<?= (int)$cl['id'] ?>" <?= (int)($r['cliente_id'] ?? 0) === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['nome']) ?></option><?php endforeach ?>
                                                                </select><label class="form-label">Descrição</label><input class="form-control mb-2" name="descricao" value="<?= e($r['descricao']) ?>" required><label class="form-label">Valor</label><input class="form-control mb-2" name="valor" type="number" min="0.01" step="0.01" value="<?= e($r['valor']) ?>" required><label class="form-label">Emissão</label><input class="form-control mb-2" name="data_emissao" type="date" value="<?= e($r['data_emissao']) ?>" required><label class="form-label">Vencimento</label><input class="form-control mb-2" name="data_vencimento" type="date" value="<?= e($r['data_vencimento']) ?>" required><label class="form-label">Observações</label><textarea class="form-control" name="observacoes"><?= e($r['observacoes'] ?? '') ?></textarea></div>
                                                            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Fechar</button><button class="btn btn-success">Salvar</button></div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div><?php endif ?>

                                        <?php if (in_array($r['status'], ['pendente', 'parcial'], true)): ?>
                                            <button type="button" class="btn btn-sm btn-success" data-open="#recebimentos<?= (int)$r['id'] ?>"><i class="bi bi-cash-coin"></i> Receber / Parcial</button>
                                            <?php if (can(['admin'])): ?>
                                                <form method="post" class="d-inline" onsubmit="return confirm('Cancelar esta conta?')">
                                                    <input type="hidden" name="action" value="conta_receber_cancelar">
                                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-secondary">Cancelar</button>
                                                </form>
                                            <?php endif ?>
                                        <?php else: ?>
                                            <span class="text-secondary small"><?= $r['data_pagamento'] ? date('d/m/Y', strtotime($r['data_pagamento'])) : '—' ?></span>
                                            <?php if ((float)$r['valor_pago'] > 0): ?><button type="button" class="btn btn-sm btn-outline-secondary btn-icon" data-open="#recebimentos<?= (int)$r['id'] ?>" title="Ver recebimentos" aria-label="Ver recebimentos"><i class="bi bi-receipt"></i></button><?php endif ?>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <?php
                $tiposRec = ['recebimento' => 'Recebimento', 'sinal' => 'Sinal', 'adiantamento' => 'Adiantamento'];
                $formasRec = ['pix' => 'PIX', 'dinheiro' => 'Dinheiro', 'cartao_credito' => 'Cartão de crédito', 'cartao_debito' => 'Cartão de débito', 'boleto' => 'Boleto', 'transferencia' => 'Transferência', 'cheque' => 'Cheque', 'outro' => 'Outro'];
                foreach ($rows as $r):
                    $pagoConta = (float)$r['valor_pago'];
                    if ($r['status'] === 'cancelado' && $pagoConta <= 0) continue;
                    $idc = (int)$r['id'];
                    $faltaConta = max(0.0, (float)$r['valor'] - $pagoConta);
                    $hist = ($historico ?? [])[$idc] ?? [];
                    $somaHist = 0.0;
                    foreach ($hist as $h) $somaHist += (float)$h['valor'];
                    $anterior = round($pagoConta - $somaHist, 2);
                    $perc = (float)$r['valor'] > 0 ? (int)min(100, round($pagoConta / (float)$r['valor'] * 100)) : 0;
                    $aberta = in_array($r['status'], ['pendente', 'parcial'], true);
                ?>
                    <div class="modal fade" id="recebimentos<?= $idc ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <div>
                                        <h5 class="modal-title mb-0">Recebimentos da conta</h5>
                                        <div class="small text-secondary"><?= e($r['descricao']) ?><?= !empty($r['cliente']) ? ' — ' . e($r['cliente']) : '' ?></div>
                                    </div>
                                    <button type="button" class="btn-close" data-close aria-label="Fechar"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-2 text-center mb-2">
                                        <div class="col-4"><div class="small text-secondary">Total</div><div class="fw-bold"><?= money($r['valor']) ?></div></div>
                                        <div class="col-4"><div class="small text-secondary">Já recebido</div><div class="fw-bold text-success"><?= money($pagoConta) ?></div></div>
                                        <div class="col-4"><div class="small text-secondary">Falta receber</div><div class="fw-bold text-danger"><?= money($faltaConta) ?></div></div>
                                    </div>
                                    <div class="progress mb-3" style="height:8px" role="progressbar" aria-valuenow="<?= $perc ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar bg-success" style="width:<?= $perc ?>%"></div>
                                    </div>

                                    <h6 class="fw-bold">Histórico</h6>
                                    <?php if (!$hist && $anterior <= 0.009): ?>
                                        <p class="text-secondary small">Nenhum recebimento lançado ainda.</p>
                                    <?php else: ?>
                                        <div class="table-responsive mb-3">
                                            <table class="table table-sm align-middle mb-0">
                                                <thead><tr><th>Data</th><th>Tipo</th><th>Forma</th><th>Obs.</th><th class="text-end">Valor</th><th></th></tr></thead>
                                                <tbody>
                                                    <?php if ($anterior > 0.009): ?>
                                                        <tr class="text-secondary">
                                                            <td>—</td><td colspan="3">Recebimentos anteriores ao histórico</td>
                                                            <td class="text-end"><?= money($anterior) ?></td><td></td>
                                                        </tr>
                                                    <?php endif ?>
                                                    <?php foreach ($hist as $h): ?>
                                                        <tr>
                                                            <td><?= date('d/m/Y', strtotime($h['data_pagamento'])) ?></td>
                                                            <td><span class="badge text-bg-<?= $h['tipo'] === 'sinal' ? 'info' : ($h['tipo'] === 'adiantamento' ? 'warning' : 'secondary') ?>"><?= e($tiposRec[$h['tipo']] ?? ucfirst((string)$h['tipo'])) ?></span></td>
                                                            <td><?= e($formasRec[$h['forma'] ?? ''] ?? '—') ?></td>
                                                            <td><?= e($h['observacao'] ?? '') ?></td>
                                                            <td class="text-end"><?= money($h['valor']) ?></td>
                                                            <td class="text-end">
                                                                <?php if ($r['status'] !== 'cancelado'): ?>
                                                                    <form method="post" class="d-inline m-0" onsubmit="return confirm('Estornar este recebimento? A entrada correspondente no caixa (se houver) também será removida.')">
                                                                        <input type="hidden" name="action" value="conta_receber_estornar">
                                                                        <input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
                                                                        <button class="btn btn-sm btn-outline-danger btn-icon" title="Estornar" aria-label="Estornar"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                                    </form>
                                                                <?php endif ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif ?>

                                    <?php if ($aberta): ?>
                                        <h6 class="fw-bold">Novo recebimento</h6>
                                        <form method="post" class="row g-2">
                                            <input type="hidden" name="action" value="conta_receber_pagar">
                                            <input type="hidden" name="id" value="<?= $idc ?>">
                                            <div class="col-md-5">
                                                <label class="form-label">Valor</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">R$</span>
                                                    <input class="form-control" id="valorRec<?= $idc ?>" name="valor_pago" type="text" inputmode="decimal" autocomplete="off" pattern="[0-9]*[.,]?[0-9]*" placeholder="ex.: 200,00" required>
                                                    <button type="button" class="btn btn-outline-secondary" data-restante="<?= number_format($faltaConta, 2, ',', '') ?>" data-alvo="valorRec<?= $idc ?>" title="Preencher com o que falta receber">Restante</button>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Data</label>
                                                <input class="form-control" name="data_pagamento" type="date" value="<?= date('Y-m-d') ?>" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Tipo</label>
                                                <select class="form-select" name="tipo">
                                                    <?php foreach ($tiposRec as $k => $lab): ?><option value="<?= $k ?>"><?= $lab ?></option><?php endforeach ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Forma</label>
                                                <select class="form-select" name="forma">
                                                    <?php foreach ($formasRec as $k => $lab): ?><option value="<?= $k ?>"><?= $lab ?></option><?php endforeach ?>
                                                </select>
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label">Observação <span class="text-secondary small">(opcional)</span></label>
                                                <input class="form-control" name="observacao" maxlength="255" placeholder="ex.: cliente adiantou parte no PIX">
                                            </div>
                                            <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                                                <label class="small"><input type="checkbox" name="registrar_caixa" value="1" checked> Lançar a entrada no Caixa</label>
                                                <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Registrar</button>
                                            </div>
                                        </form>
                                    <?php endif ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
                <script>
                    document.querySelectorAll('[data-restante]').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const campo = document.getElementById(btn.dataset.alvo);
                            if (campo) { campo.value = btn.dataset.restante; campo.focus(); }
                        });
                    });
                </script>
            </div>


<div class="modal fade" id="modalBaixaLote" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" id="formBaixaLote">
                <input type="hidden" name="action" value="conta_receber_pagar_lote">
                <div id="loteHiddenIds"></div>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Dar baixa nas contas selecionadas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small mb-3" id="loteModalResumo"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="loteDataRec">Data do recebimento</label>
                            <input class="form-control" type="date" name="data_pagamento" id="loteDataRec" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="loteFormaRec">Forma de recebimento</label>
                            <select class="form-select" name="forma" id="loteFormaRec">
                                <option value="pix">PIX</option>
                                <option value="dinheiro">Dinheiro</option>
                                <option value="cartao_credito">Cartão de crédito</option>
                                <option value="cartao_debito">Cartão de débito</option>
                                <option value="boleto">Boleto</option>
                                <option value="transferencia">Transferência</option>
                                <option value="cheque">Cheque</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="loteObsRec">Observação <span class="text-secondary small">(opcional)</span></label>
                            <input class="form-control" name="observacao" id="loteObsRec" maxlength="255" placeholder="Ex: Recebimento em lote">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="registrar_caixa" value="1" id="loteRegistrarCaixaRec" checked>
                                <label class="form-check-label small fw-semibold" for="loteRegistrarCaixaRec">Lançar as entradas no Caixa automaticamente</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check2-all me-1"></i> Confirmar recebimento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalNovaContaReceber" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="action" value="conta_receber_save">
                <div class="modal-header">
                    <h5 class="modal-title">Nova conta a receber</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Cliente</label>
                            <select class="form-select" name="cliente_id">
                                <option value="">— opcional —</option>
                                <?php foreach ($clientes as $cl): ?><option value="<?= (int)$cl['id'] ?>"><?= e($cl['nome']) ?></option><?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Descrição</label><input class="form-control" name="descricao" required placeholder="Ex: Sinal do orçamento #12"></div>
                        <div class="col-md-4"><label class="form-label">Valor (R$)</label><input class="form-control" name="valor" type="number" min="0.01" step="0.01" required></div>
                        <div class="col-md-4"><label class="form-label">Emissão</label><input class="form-control" name="data_emissao" type="date" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-md-4"><label class="form-label">Vencimento</label><input class="form-control" name="data_vencimento" type="date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required></div>
                        <div class="col-12"><label class="form-label">Observações</label><input class="form-control" name="observacoes" placeholder="Opcional"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-primary" type="submit">Cadastrar conta</button>
                </div>
            </form>
        </div>
    </div>
</div>
