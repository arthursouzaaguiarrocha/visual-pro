<?php
/**
 * Filtro rápido por Ano, Mês, Dias do Mês e Períodos rápidos para relatórios.
 * Espera: $pageName ('contas_pagar'|'contas_receber'|'vendas'), $anosDisponiveis,
 *         $filtro (opcional), $filtroAno, $filtroMes, $filtroDe, $filtroAte, $periodoLabel.
 */
$isVendas = ($pageName === 'vendas');
$baseUrl = '?page=' . urlencode($pageName) . ($isVendas ? '' : '&filtro=' . urlencode($filtro ?? 'abertas'));
$anoAtual = (int)date('Y');
$mesAtual = date('m');
$anosDisponiveis = !empty($anosDisponiveis) ? array_values(array_unique(array_map('intval', $anosDisponiveis))) : [$anoAtual];
rsort($anosDisponiveis);
$mesesCurtos = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];

$anoParaMes = $filtroAno ?: ($filtroDe ? date('Y', strtotime($filtroDe)) : (string)$anoAtual);
$mesParaDias = ($filtroMes && $filtroMes !== 'todos') ? $filtroMes : ($filtroDe ? date('m', strtotime($filtroDe)) : $mesAtual);
$anoParaDias = $filtroAno ?: ($filtroDe ? date('Y', strtotime($filtroDe)) : (string)$anoAtual);
$qtdDiasMes = (int)date('t', strtotime($anoParaDias . '-' . $mesParaDias . '-01'));

$hoje = date('Y-m-d');
$ontem = date('Y-m-d', strtotime('-1 day'));
$d7 = date('Y-m-d', strtotime('-6 days'));
$d15 = date('Y-m-d', strtotime('-14 days'));
$d30 = date('Y-m-d', strtotime('-29 days'));
$mesIni = date('Y-m-01');
$mesFim = date('Y-m-t');
$mesAntIni = date('Y-m-01', strtotime('first day of last month'));
$mesAntFim = date('Y-m-t', strtotime('last day of last month'));

$semPeriodo = !$filtroAno && !$filtroDe && !$filtroAte;
$tituloRelatorio = [
    'contas_pagar' => 'Contas a pagar',
    'contas_receber' => 'Contas a receber',
    'vendas' => 'Vendas e relatórios',
][$pageName] ?? 'Relatório';
?>

<div class="panel mb-4 no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-funnel text-primary me-1"></i> Filtros e relatório por período</h5>
            <div class="small text-secondary mt-1">
                Período ativo: <span class="badge text-bg-primary"><?= e($periodoLabel) ?></span>
                <?php if ($isVendas): ?>
                    <span class="ms-1">Vendas = orçamentos <strong>aprovados</strong> no período.</span>
                <?php endif ?>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Imprimir relatório
            </button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $baseUrl ?>">
                <i class="bi bi-arrow-counterclockwise me-1"></i> <?= $isVendas ? 'Mês atual' : 'Limpar período' ?>
            </a>
        </div>
    </div>

    <div class="d-flex flex-column gap-2">
        <!-- Anos com registros -->
        <div class="d-flex flex-wrap align-items-center gap-1">
            <span class="small fw-semibold text-secondary me-2" style="min-width:52px;">Ano:</span>
            <?php if (!$isVendas): ?>
                <a class="btn btn-sm <?= $semPeriodo ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= $baseUrl ?>">Todos</a>
            <?php endif ?>
            <?php foreach ($anosDisponiveis as $y):
                $ativoAno = !$filtroDe && (string)$filtroAno === (string)$y;
                $mesLink = ($filtroMes && $filtroMes !== 'todos') ? '&mes=' . urlencode($filtroMes) : '&mes=todos';
            ?>
                <a class="btn btn-sm <?= $ativoAno ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= $baseUrl ?>&ano=<?= $y ?><?= $mesLink ?>"><?= $y ?></a>
            <?php endforeach ?>
        </div>

        <!-- Meses do ano -->
        <div class="d-flex flex-wrap align-items-center gap-1">
            <span class="small fw-semibold text-secondary me-2" style="min-width:52px;">Mês:</span>
            <a class="btn btn-sm <?= (!$filtroDe && $filtroAno && ($filtroMes === 'todos' || !$filtroMes)) ? 'btn-primary' : 'btn-outline-secondary' ?>"
               href="<?= $baseUrl ?>&ano=<?= urlencode($anoParaMes) ?>&mes=todos">Ano todo</a>
            <?php for ($m = 1; $m <= 12; $m++):
                $mv = str_pad((string)$m, 2, '0', STR_PAD_LEFT);
                $ativoMes = !$filtroDe && (string)$filtroAno === (string)$anoParaMes && $filtroMes === $mv;
            ?>
                <a class="btn btn-sm <?= $ativoMes ? 'btn-primary' : 'btn-outline-secondary' ?>"
                   href="<?= $baseUrl ?>&ano=<?= urlencode($anoParaMes) ?>&mes=<?= $mv ?>"><?= $mesesCurtos[$m] ?></a>
            <?php endfor ?>
        </div>

        <!-- Dias do mês selecionado -->
        <div class="d-flex flex-wrap align-items-center gap-1">
            <span class="small fw-semibold text-secondary me-2" style="min-width:52px;">Dia:</span>
            <?php for ($d = 1; $d <= $qtdDiasMes; $d++):
                $dv = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                $dataDia = $anoParaDias . '-' . $mesParaDias . '-' . $dv;
                $ativoDia = ($filtroDe === $dataDia && $filtroAte === $dataDia);
            ?>
                <a class="btn btn-sm px-2 py-1 <?= $ativoDia ? 'btn-primary' : 'btn-outline-secondary' ?>"
                   style="min-width:32px;font-size:.75rem;"
                   href="<?= $baseUrl ?>&ano=<?= urlencode($anoParaDias) ?>&mes=<?= urlencode($mesParaDias) ?>&de=<?= $dataDia ?>&ate=<?= $dataDia ?>"
                   title="<?= date('d/m/Y', strtotime($dataDia)) ?>"><?= $dv ?></a>
            <?php endfor ?>
        </div>

        <!-- Períodos rápidos + intervalo personalizado -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top mt-1">
            <div class="d-flex flex-wrap align-items-center gap-1">
                <span class="small fw-semibold text-secondary me-2" style="min-width:52px;">Rápido:</span>
                <?php
                $atalhos = [
                    ['Hoje', $hoje, $hoje],
                    ['Ontem', $ontem, $ontem],
                    ['7 dias', $d7, $hoje],
                    ['15 dias', $d15, $hoje],
                    ['30 dias', $d30, $hoje],
                    ['Este mês', $mesIni, $mesFim],
                    ['Mês anterior', $mesAntIni, $mesAntFim],
                ];
                foreach ($atalhos as [$labelAtalho, $ini, $fim]):
                    $ativoAtalho = ($filtroDe === $ini && $filtroAte === $fim);
                ?>
                    <a class="btn btn-sm <?= $ativoAtalho ? 'btn-primary' : 'btn-outline-secondary' ?>"
                       href="<?= $baseUrl ?>&de=<?= $ini ?>&ate=<?= $fim ?>"><?= $labelAtalho ?></a>
                <?php endforeach ?>
            </div>

            <form method="get" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="page" value="<?= e($pageName) ?>">
                <?php if (!$isVendas): ?>
                    <input type="hidden" name="filtro" value="<?= e($filtro ?? 'abertas') ?>">
                <?php endif ?>
                <div class="input-group input-group-sm" style="width:auto;">
                    <span class="input-group-text">De</span>
                    <input class="form-control" type="date" name="de" value="<?= e((string)$filtroDe) ?>" required>
                </div>
                <div class="input-group input-group-sm" style="width:auto;">
                    <span class="input-group-text">Até</span>
                    <input class="form-control" type="date" name="ate" value="<?= e((string)$filtroAte) ?>" required>
                </div>
                <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2"></i> Aplicar</button>
            </form>
        </div>
    </div>
</div>

<div class="d-none d-print-block mb-3 pb-2 border-bottom">
    <h4 class="fw-bold mb-1">Visual Pro — Relatório: <?= e($tituloRelatorio) ?></h4>
    <div class="small text-secondary">
        <?php if (!$isVendas): ?>Status: <strong><?= e(ucfirst($filtro ?? 'abertas')) ?></strong> · <?php endif ?>
        Período: <strong><?= e($periodoLabel) ?></strong> · Emitido em <?= date('d/m/Y H:i') ?>
    </div>
</div>
