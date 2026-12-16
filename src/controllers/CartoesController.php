<?php
declare(strict_types=1);

class CartoesController extends Controller
{
    private function calcularPrimeiraCompetencia(string $dataCompra, int $diaFechamento): string
    {
        $dt = new DateTimeImmutable($dataCompra);
        $diaCompra = (int)$dt->format('d');
        $base = $dt->modify('first day of this month');
        if ($diaCompra >= $diaFechamento) {
            $base = $base->modify('+1 month');
        }
        return $base->format('Y-m');
    }

    /**
     * Recalcula e mantém em contas_pagar UMA fatura consolidada por cartão/mês.
     * Faturas já pagas ou com pagamento parcial não são sobrescritas.
     */
    private function sincronizarFaturasCartao(int $cartaoId): void
    {
        $cStmt = $this->pdo->prepare('SELECT * FROM cartoes_credito WHERE id=?');
        $cStmt->execute([$cartaoId]);
        $cartao = $cStmt->fetch();
        if (!$cartao) {
            return;
        }

        $lStmt = $this->pdo->prepare('SELECT * FROM cartoes_lancamentos WHERE cartao_id=? ORDER BY id ASC');
        $lStmt->execute([$cartaoId]);
        $compras = $lStmt->fetchAll();

        $porComp = [];
        foreach ($compras as $l) {
            $valorTotal = round((float)$l['valor_total'], 2);
            $parcelas = max(1, (int)$l['parcelas']);
            if ($valorTotal <= 0) {
                continue;
            }
            $comp0 = !empty($l['primeira_competencia']) && preg_match('/^\d{4}-\d{2}$/', (string)$l['primeira_competencia'])
                ? (string)$l['primeira_competencia']
                : $this->calcularPrimeiraCompetencia((string)$l['data_compra'], (int)$cartao['dia_fechamento']);

            $cents = (int)round($valorTotal * 100);
            $base = intdiv($cents, $parcelas);
            $resto = $cents % $parcelas;
            $dt0 = new DateTimeImmutable($comp0 . '-01');

            for ($i = 0; $i < $parcelas; $i++) {
                $comp = $dt0->modify('+' . $i . ' months')->format('Y-m');
                $valParc = ($base + ($i < $resto ? 1 : 0)) / 100;
                $porComp[$comp] = round(($porComp[$comp] ?? 0.0) + $valParc, 2);
            }
        }

        $existStmt = $this->pdo->prepare("SELECT id, fatura_competencia, status, valor_pago
            FROM contas_pagar
            WHERE cartao_id=? AND fatura_competencia IS NOT NULL AND status <> 'cancelado'");
        $existStmt->execute([$cartaoId]);
        $existentes = [];
        foreach ($existStmt->fetchAll() as $row) {
            $existentes[(string)$row['fatura_competencia']] = $row;
        }

        $diaVenc = max(1, min(31, (int)$cartao['dia_vencimento']));
        $ins = $this->pdo->prepare("INSERT INTO contas_pagar(fornecedor,descricao,categoria,valor,data_emissao,data_vencimento,observacoes,usuario_id,modo_pagamento,cartao_id,fatura_competencia)
            VALUES(?,?,?,?,?,?,?,?, 'cartao_credito', ?, ?)");
        $upd = $this->pdo->prepare('UPDATE contas_pagar SET fornecedor=?, descricao=?, valor=?, data_vencimento=? WHERE id=?');
        $del = $this->pdo->prepare('DELETE FROM contas_pagar WHERE id=?');

        foreach ($porComp as $comp => $totalComp) {
            if ($totalComp <= 0) {
                continue;
            }
            $dtComp = new DateTimeImmutable($comp . '-01');
            $ultimoDia = (int)$dtComp->format('t');
            $venc = $dtComp->setDate((int)$dtComp->format('Y'), (int)$dtComp->format('m'), min($diaVenc, $ultimoDia))->format('Y-m-d');
            $descFatura = 'Fatura Cartão ' . $cartao['nome'] . ' (' . $dtComp->format('m/Y') . ')';

            if (isset($existentes[$comp])) {
                $ex = $existentes[$comp];
                if ($ex['status'] === 'pendente' && (float)$ex['valor_pago'] == 0.0) {
                    $upd->execute([$cartao['nome'], $descFatura, number_format($totalComp, 2, '.', ''), $venc, (int)$ex['id']]);
                }
            } else {
                $ins->execute([
                    $cartao['nome'],
                    $descFatura,
                    'Cartão de crédito',
                    number_format($totalComp, 2, '.', ''),
                    date('Y-m-d'),
                    $venc,
                    'Fatura gerada automaticamente pelas compras lançadas no cartão.',
                    $this->userId(),
                    $cartaoId,
                    $comp,
                ]);
            }
        }

        foreach ($existentes as $comp => $ex) {
            if (!isset($porComp[$comp]) && $ex['status'] === 'pendente' && (float)$ex['valor_pago'] == 0.0) {
                $del->execute([(int)$ex['id']]);
            }
        }
    }

    public function cartaoSave(): void
    {
        $this->requireRole(['admin']);
        if (!ensure_cartoes_credito($this->pdo)) {
            throw new RuntimeException('Não foi possível preparar as tabelas de cartões.');
        }

        $id = (int)($_POST['id'] ?? 0);
        $nome = trim((string)($_POST['nome'] ?? ''));
        $bandeira = trim((string)($_POST['bandeira'] ?? '')) ?: null;
        $digitos = preg_replace('/\D/', '', (string)($_POST['ultimos_digitos'] ?? '')) ?: null;
        if ($digitos !== null) {
            $digitos = substr($digitos, -4);
        }
        $limite = round(dec_float($_POST['limite'] ?? 0), 2);
        $fech = max(1, min(31, (int)($_POST['dia_fechamento'] ?? 10)));
        $venc = max(1, min(31, (int)($_POST['dia_vencimento'] ?? 17)));

        if ($nome === '') {
            throw new RuntimeException('Informe o nome do cartão de crédito.');
        }

        $this->pdo->beginTransaction();
        if ($id > 0) {
            $s = $this->pdo->prepare('UPDATE cartoes_credito SET nome=?, bandeira=?, ultimos_digitos=?, limite=?, dia_fechamento=?, dia_vencimento=? WHERE id=?');
            $s->execute([$nome, $bandeira, $digitos, $limite, $fech, $venc, $id]);
            $this->sincronizarFaturasCartao($id);
            $this->pdo->commit();
            flash('Cartão de crédito atualizado.');
        } else {
            $s = $this->pdo->prepare('INSERT INTO cartoes_credito(nome, bandeira, ultimos_digitos, limite, dia_fechamento, dia_vencimento) VALUES(?,?,?,?,?,?)');
            $s->execute([$nome, $bandeira, $digitos, $limite, $fech, $venc]);
            $this->pdo->commit();
            flash('Cartão de crédito cadastrado.');
        }
        go('cartoes');
    }

    public function cartaoDelete(): void
    {
        $this->requireRole(['admin']);
        ensure_cartoes_credito($this->pdo);
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new RuntimeException('Cartão inválido.');
        }

        $q1 = $this->pdo->prepare('SELECT COUNT(*) FROM cartoes_lancamentos WHERE cartao_id=?');
        $q1->execute([$id]);
        $q2 = $this->pdo->prepare('SELECT COUNT(*) FROM contas_pagar WHERE cartao_id=?');
        $q2->execute([$id]);

        if ((int)$q1->fetchColumn() > 0 || (int)$q2->fetchColumn() > 0) {
            $this->pdo->prepare('UPDATE cartoes_credito SET ativo = IF(ativo=1, 0, 1) WHERE id=?')->execute([$id]);
            flash('Status do cartão alterado (cartão possui compras/faturas vinculadas).');
        } else {
            $this->pdo->prepare('DELETE FROM cartoes_credito WHERE id=?')->execute([$id]);
            flash('Cartão de crédito excluído.');
        }
        go('cartoes');
    }

    public function lancamentoSave(): void
    {
        $this->requireRole(['admin']);
        if (!ensure_cartoes_credito($this->pdo)) {
            throw new RuntimeException('Não foi possível preparar as tabelas de cartões.');
        }

        $id = (int)($_POST['id'] ?? 0);
        $cartaoId = (int)($_POST['cartao_id'] ?? 0);
        $descricao = trim((string)($_POST['descricao'] ?? ''));
        $valorTotal = round(dec_float($_POST['valor_total'] ?? 0), 2);
        $parcelas = max(1, min(60, (int)($_POST['parcelas'] ?? 1)));
        $dataCompra = trim((string)($_POST['data_compra'] ?? date('Y-m-d')));
        $dt = DateTime::createFromFormat('Y-m-d', $dataCompra);
        if (!$dt || $dt->format('Y-m-d') !== $dataCompra) {
            $dataCompra = date('Y-m-d');
        }
        $primeiraComp = trim((string)($_POST['primeira_competencia'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}$/', $primeiraComp)) {
            $primeiraComp = '';
        }
        $obs = mb_substr(trim((string)($_POST['observacoes'] ?? '')), 0, 255) ?: null;

        if ($cartaoId <= 0 || $descricao === '' || $valorTotal <= 0) {
            throw new RuntimeException('Selecione o cartão, informe o nome da dívida e um valor maior que zero.');
        }

        $chk = $this->pdo->prepare('SELECT * FROM cartoes_credito WHERE id=?');
        $chk->execute([$cartaoId]);
        $cartao = $chk->fetch();
        if (!$cartao) {
            throw new RuntimeException('Cartão de crédito não encontrado.');
        }

        if ($primeiraComp === '') {
            $primeiraComp = $this->calcularPrimeiraCompetencia($dataCompra, (int)$cartao['dia_fechamento']);
        }

        $this->pdo->beginTransaction();
        $cartaoAntigo = 0;
        if ($id > 0) {
            $old = $this->pdo->prepare('SELECT cartao_id FROM cartoes_lancamentos WHERE id=?');
            $old->execute([$id]);
            $cartaoAntigo = (int)$old->fetchColumn();

            $s = $this->pdo->prepare('UPDATE cartoes_lancamentos SET cartao_id=?, descricao=?, valor_total=?, parcelas=?, data_compra=?, primeira_competencia=?, observacoes=? WHERE id=?');
            $s->execute([$cartaoId, $descricao, $valorTotal, $parcelas, $dataCompra, $primeiraComp, $obs, $id]);
        } else {
            $s = $this->pdo->prepare('INSERT INTO cartoes_lancamentos(cartao_id, descricao, valor_total, parcelas, parcelas_pagas, data_compra, primeira_competencia, observacoes, usuario_id) VALUES(?,?,?,?,0,?,?,?,?)');
            $s->execute([$cartaoId, $descricao, $valorTotal, $parcelas, $dataCompra, $primeiraComp, $obs, $this->userId()]);
        }

        $this->sincronizarFaturasCartao($cartaoId);
        if ($cartaoAntigo > 0 && $cartaoAntigo !== $cartaoId) {
            $this->sincronizarFaturasCartao($cartaoAntigo);
        }
        $this->pdo->commit();

        flash(($id > 0 ? 'Compra atualizada' : 'Compra lançada (' . $parcelas . 'x de ' . money($valorTotal / $parcelas) . ')') . ' e fatura atualizada em A pagar.');
        header('Location: ?page=cartoes&cartao_id=' . $cartaoId);
        exit;
    }

    public function lancamentoDelete(): void
    {
        $this->requireRole(['admin']);
        ensure_cartoes_credito($this->pdo);
        $id = (int)($_POST['id'] ?? 0);

        $this->pdo->beginTransaction();
        $q = $this->pdo->prepare('SELECT cartao_id FROM cartoes_lancamentos WHERE id=?');
        $q->execute([$id]);
        $cartaoId = (int)$q->fetchColumn();

        $this->pdo->prepare('DELETE FROM cartoes_lancamentos WHERE id=?')->execute([$id]);
        if ($cartaoId > 0) {
            $this->sincronizarFaturasCartao($cartaoId);
        }
        $this->pdo->commit();

        flash('Compra removida e fatura recalculada em A pagar.');
        if ($cartaoId > 0) {
            header('Location: ?page=cartoes&cartao_id=' . $cartaoId);
            exit;
        }
        go('cartoes');
    }

    public function index(): void
    {
        $page = 'cartoes';
        ensure_cartoes_credito($this->pdo);

        $cartaoFiltro = (int)($_GET['cartao_id'] ?? 0);
        $cartoes = $this->pdo->query('SELECT * FROM cartoes_credito ORDER BY ativo DESC, nome ASC')->fetchAll();
        $cartoesMap = [];
        foreach ($cartoes as $c) {
            $cartoesMap[(int)$c['id']] = $c;
        }

        // Faturas já geradas em contas_pagar por cartão e competência
        $faturasRows = $this->pdo->query("SELECT cp.*, cc.nome AS cartao_nome, cc.ultimos_digitos
            FROM contas_pagar cp
            JOIN cartoes_credito cc ON cc.id = cp.cartao_id
            WHERE cp.cartao_id IS NOT NULL AND cp.fatura_competencia IS NOT NULL AND cp.status <> 'cancelado'
            ORDER BY cp.fatura_competencia ASC, cc.nome ASC")->fetchAll();
        $faturasMap = [];
        $faturasPorCartao = [];
        foreach ($faturasRows as $fr) {
            $cid = (int)$fr['cartao_id'];
            $comp = (string)$fr['fatura_competencia'];
            $faturasMap[$cid][$comp] = $fr;
            $faturasPorCartao[$cid][] = $fr;
        }

        $sql = 'SELECT l.*, c.nome AS cartao_nome, c.ultimos_digitos, c.dia_fechamento
                FROM cartoes_lancamentos l
                JOIN cartoes_credito c ON c.id = l.cartao_id';
        $params = [];
        if ($cartaoFiltro > 0) {
            $sql .= ' WHERE l.cartao_id = ?';
            $params[] = $cartaoFiltro;
        }
        $sql .= ' ORDER BY l.data_compra DESC, l.id DESC LIMIT 500';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $lancamentos = $st->fetchAll();

        // Calcula progresso de parcelas pagas de acordo com as faturas pagas no A pagar
        // e agrupa os itens detalhados por cartão/mês da fatura
        $detalhesFatura = [];
        foreach ($lancamentos as &$l) {
            $cid = (int)$l['cartao_id'];
            $parc = max(1, (int)$l['parcelas']);
            $comp0 = !empty($l['primeira_competencia']) && preg_match('/^\d{4}-\d{2}$/', (string)$l['primeira_competencia'])
                ? (string)$l['primeira_competencia']
                : $this->calcularPrimeiraCompetencia((string)$l['data_compra'], (int)$l['dia_fechamento']);
            $l['comp_inicio'] = $comp0;

            $cents = (int)round((float)$l['valor_total'] * 100);
            $base = intdiv($cents, $parc);
            $resto = $cents % $parc;

            $pagas = 0;
            $dt0 = new DateTimeImmutable($comp0 . '-01');
            $comps = [];
            for ($i = 0; $i < $parc; $i++) {
                $comp = $dt0->modify('+' . $i . ' months')->format('Y-m');
                $valParc = ($base + ($i < $resto ? 1 : 0)) / 100;
                $comps[] = $comp;
                $detalhesFatura[$cid][$comp][] = $l['descricao'] . ' (' . ($i + 1) . '/' . $parc . ': ' . money($valParc) . ')';
                if (isset($faturasMap[$cid][$comp]) && $faturasMap[$cid][$comp]['status'] === 'pago') {
                    $pagas++;
                }
            }
            $l['pagas_calc'] = $pagas;
            $l['comp_fim'] = end($comps) ?: $comp0;
        }
        unset($l);

        // Resumo por cartão (lendo das faturas em contas_pagar + total de compras)
        $resumoPorCartao = [];
        foreach ($cartoes as $c) {
            $cid = (int)$c['id'];
            $resumoPorCartao[$cid] = ['aberto' => 0.0, 'qtd_faturas_abertas' => 0, 'qtd_compras' => 0];
        }
        foreach ($faturasRows as $fr) {
            $cid = (int)$fr['cartao_id'];
            if (isset($resumoPorCartao[$cid]) && in_array($fr['status'], ['pendente', 'parcial'], true)) {
                $resumoPorCartao[$cid]['aberto'] += max(0.0, (float)$fr['valor'] - (float)$fr['valor_pago']);
                $resumoPorCartao[$cid]['qtd_faturas_abertas']++;
            }
        }
        foreach ($this->pdo->query('SELECT cartao_id, COUNT(*) qtd FROM cartoes_lancamentos GROUP BY cartao_id')->fetchAll() as $cnt) {
            $cid = (int)$cnt['cartao_id'];
            if (isset($resumoPorCartao[$cid])) {
                $resumoPorCartao[$cid]['qtd_compras'] = (int)$cnt['qtd'];
            }
        }

        $this->renderApp('cartoes', get_defined_vars());
    }
}
