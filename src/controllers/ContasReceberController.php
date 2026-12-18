<?php
declare(strict_types=1);

class ContasReceberController extends Controller
{
    public function save(): void
    {

            $this->requireRole(['admin', 'vendedor']);
            $clienteId = (int)($_POST['cliente_id'] ?? 0) ?: null;
            $desc = trim($_POST['descricao'] ?? '');
            $valor = (float)($_POST['valor'] ?? 0);
            $emissao = $_POST['data_emissao'] ?? date('Y-m-d');
            $venc = $_POST['data_vencimento'] ?? date('Y-m-d', strtotime('+30 days'));
            $obs = trim($_POST['observacoes'] ?? '') ?: null;
            if ($desc === '' || $valor <= 0 || $venc < $emissao) throw new RuntimeException('Informe descrição, valor maior que zero e vencimento igual ou posterior à emissão.');
            $s = $this->pdo->prepare('INSERT INTO contas_receber(cliente_id,descricao,valor,data_emissao,data_vencimento,observacoes,usuario_id) VALUES(?,?,?,?,?,?,?)');
            $s->execute([$clienteId, $desc, $valor, $emissao, $venc, $obs, $_SESSION['user']['id']]);
            flash('Conta a receber cadastrada.');
            go('contas_receber');

    }

    public function update(): void
    {

            $this->requireRole(['admin','vendedor']); $id=(int)($_POST['id'] ?? 0); $desc=trim($_POST['descricao'] ?? ''); $valor=(float)($_POST['valor'] ?? 0); $emissao=$_POST['data_emissao'] ?? date('Y-m-d'); $venc=$_POST['data_vencimento'] ?? $emissao; $clienteId=(int)($_POST['cliente_id'] ?? 0) ?: null; $obs=trim($_POST['observacoes'] ?? '') ?: null;
            if ($desc==='' || $valor<=0 || $venc<$emissao) throw new RuntimeException('Informe descrição, valor maior que zero e vencimento igual ou posterior à emissão.');
            $s=$this->pdo->prepare("UPDATE contas_receber SET cliente_id=?,descricao=?,valor=?,data_emissao=?,data_vencimento=?,observacoes=? WHERE id=? AND status='pendente' AND valor_pago=0"); $s->execute([$clienteId,$desc,$valor,$emissao,$venc,$obs,$id]); if (!$s->rowCount()) throw new RuntimeException('Só é possível editar contas pendentes sem pagamentos.'); flash('Conta a receber atualizada.'); go('contas_receber');

    }

    public function delete(): void
    {
         $this->requireRole(['admin']); $id=(int)($_POST['id'] ?? 0); $s=$this->pdo->prepare("UPDATE contas_receber SET status='cancelado' WHERE id=? AND status='pendente' AND valor_pago=0"); $s->execute([$id]); if (!$s->rowCount()) throw new RuntimeException('Somente contas pendentes sem pagamentos podem ser canceladas por esta ação.'); flash('Conta a receber cancelada.'); go('contas_receber'); 
    }

    public function pagar(): void
    {
        $this->requireRole(['admin', 'vendedor']);
        $id = (int)($_POST['id'] ?? 0);
        $valorPagoAgora = round(dec_float($_POST['valor_pago'] ?? 0), 2);
        $dataPag = trim((string)($_POST['data_pagamento'] ?? ''));
        $dt = DateTime::createFromFormat('Y-m-d', $dataPag);
        if (!$dt || $dt->format('Y-m-d') !== $dataPag) $dataPag = date('Y-m-d');
        $registrarCaixa = !empty($_POST['registrar_caixa']);

        $tipos = ['recebimento' => 'Recebimento', 'sinal' => 'Sinal', 'adiantamento' => 'Adiantamento'];
        $tipo = (string)($_POST['tipo'] ?? 'recebimento');
        if (!isset($tipos[$tipo])) $tipo = 'recebimento';
        $formas = ['pix', 'dinheiro', 'cartao_credito', 'cartao_debito', 'boleto', 'transferencia', 'cheque', 'outro'];
        $forma = (string)($_POST['forma'] ?? '');
        if (!in_array($forma, $formas, true)) $forma = null;
        $obs = mb_substr(trim((string)($_POST['observacao'] ?? '')), 0, 255) ?: null;

        if ($id <= 0 || $valorPagoAgora <= 0) throw new RuntimeException('Informe um valor de recebimento válido.');

        $temHist = ensure_pagamentos_conta_receber($this->pdo);
        $this->pdo->beginTransaction();
        $s = $this->pdo->prepare('SELECT * FROM contas_receber WHERE id=? FOR UPDATE');
        $s->execute([$id]);
        $c = $s->fetch();
        if (!$c || $c['status'] === 'cancelado' || $c['status'] === 'pago') throw new RuntimeException('Conta inválida ou já finalizada.');
        $novoPago = round((float)$c['valor_pago'] + $valorPagoAgora, 2);
        if ($novoPago > (float)$c['valor'] + 0.009) {
            throw new RuntimeException('O valor excede o que falta receber (' . money(max(0, (float)$c['valor'] - (float)$c['valor_pago'])) . ').');
        }
        $status = $novoPago >= (float)$c['valor'] - 0.009 ? 'pago' : 'parcial';
        $dataPagFinal = $status === 'pago' ? $dataPag : ($c['data_pagamento'] ?: $dataPag);
        $upd = $this->pdo->prepare('UPDATE contas_receber SET valor_pago=?, status=?, data_pagamento=? WHERE id=?');
        $upd->execute([$novoPago, $status, $dataPagFinal, $id]);

        $caixaId = null;
        if ($registrarCaixa) {
            $descCaixa = $tipos[$tipo] . ': ' . $c['descricao'] . ($c['orcamento_id'] ? ' (Orç. #' . $c['orcamento_id'] . ')' : '');
            $cx = $this->pdo->prepare('INSERT INTO movimentacoes_caixa(tipo,descricao,categoria,valor,data_movimento,usuario_id) VALUES(?,?,?,?,?,?)');
            $cx->execute(['entrada', mb_substr($descCaixa, 0, 200), 'Contas a receber', $valorPagoAgora, $dataPag, $_SESSION['user']['id']]);
            $caixaId = (int)$this->pdo->lastInsertId();
        }
        if ($temHist) {
            $h = $this->pdo->prepare('INSERT INTO contas_receber_pagamentos(conta_id,valor,data_pagamento,tipo,forma,observacao,caixa_id,usuario_id) VALUES(?,?,?,?,?,?,?,?)');
            $h->execute([$id, $valorPagoAgora, $dataPag, $tipo, $forma, $obs, $caixaId, $_SESSION['user']['id']]);
        }
        $this->pdo->commit();

        $falta = max(0.0, (float)$c['valor'] - $novoPago);
        flash($status === 'pago'
            ? 'Conta quitada com sucesso.'
            : $tipos[$tipo] . ' de ' . money($valorPagoAgora) . ' registrado. Ainda falta receber ' . money($falta) . '.');
        go('contas_receber');
    }

    public function estornar(): void
    {
        $this->requireRole(['admin', 'vendedor']);
        $pid = (int)($_POST['id'] ?? 0);
        if ($pid <= 0) throw new RuntimeException('Recebimento inválido.');
        if (!ensure_pagamentos_conta_receber($this->pdo)) throw new RuntimeException('Histórico de recebimentos indisponível.');

        $this->pdo->beginTransaction();
        $q = $this->pdo->prepare('SELECT * FROM contas_receber_pagamentos WHERE id=? FOR UPDATE');
        $q->execute([$pid]);
        $h = $q->fetch();
        if (!$h) throw new RuntimeException('Recebimento não encontrado.');
        $q = $this->pdo->prepare('SELECT * FROM contas_receber WHERE id=? FOR UPDATE');
        $q->execute([$h['conta_id']]);
        $c = $q->fetch();
        if (!$c || $c['status'] === 'cancelado') throw new RuntimeException('Conta cancelada: não é possível estornar.');

        $novoPago = max(0.0, round((float)$c['valor_pago'] - (float)$h['valor'], 2));
        $status = $novoPago <= 0.009 ? 'pendente' : 'parcial';
        $dataPag = null;
        if ($status === 'parcial') {
            $u = $this->pdo->prepare('SELECT MAX(data_pagamento) FROM contas_receber_pagamentos WHERE conta_id=? AND id<>?');
            $u->execute([$h['conta_id'], $pid]);
            $dataPag = $u->fetchColumn() ?: $c['data_pagamento'];
        }
        $this->pdo->prepare('UPDATE contas_receber SET valor_pago=?, status=?, data_pagamento=? WHERE id=?')
            ->execute([$novoPago, $status, $dataPag, $h['conta_id']]);
        if (!empty($h['caixa_id'])) {
            $this->pdo->prepare('DELETE FROM movimentacoes_caixa WHERE id=?')->execute([$h['caixa_id']]);
        }
        $this->pdo->prepare('DELETE FROM contas_receber_pagamentos WHERE id=?')->execute([$pid]);
        $this->pdo->commit();
        flash('Recebimento de ' . money($h['valor']) . ' estornado' . (!empty($h['caixa_id']) ? ' (e removido do caixa).' : '.'));
        go('contas_receber');
    }

    public function pagarLote(): void
    {
        $this->requireRole(['admin', 'vendedor']);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
        if (!$ids) {
            throw new RuntimeException('Selecione pelo menos uma conta para dar baixa.');
        }

        $dataPag = trim((string)($_POST['data_pagamento'] ?? ''));
        $dt = DateTime::createFromFormat('Y-m-d', $dataPag);
        if (!$dt || $dt->format('Y-m-d') !== $dataPag) {
            $dataPag = date('Y-m-d');
        }
        $registrarCaixa = !empty($_POST['registrar_caixa']);
        $formas = ['pix', 'dinheiro', 'cartao_credito', 'cartao_debito', 'boleto', 'transferencia', 'cheque', 'outro'];
        $formaInput = (string)($_POST['forma'] ?? '');
        $forma = in_array($formaInput, $formas, true) ? $formaInput : null;
        $obs = mb_substr(trim((string)($_POST['observacao'] ?? '')), 0, 255) ?: 'Baixa em lote';

        $temHist = ensure_pagamentos_conta_receber($this->pdo);
        $this->pdo->beginTransaction();
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->pdo->prepare("SELECT * FROM contas_receber WHERE id IN ($in) AND status IN ('pendente','parcial') FOR UPDATE");
        $st->execute($ids);
        $contas = $st->fetchAll();

        $upd = $this->pdo->prepare("UPDATE contas_receber SET valor_pago=valor, status='pago', data_pagamento=? WHERE id=?");
        $cx = $this->pdo->prepare('INSERT INTO movimentacoes_caixa(tipo,descricao,categoria,valor,data_movimento,usuario_id) VALUES(?,?,?,?,?,?)');
        $hist = $temHist
            ? $this->pdo->prepare('INSERT INTO contas_receber_pagamentos(conta_id,valor,data_pagamento,tipo,forma,observacao,caixa_id,usuario_id) VALUES(?,?,?,?,?,?,?,?)')
            : null;

        $qtd = 0;
        $total = 0.0;
        $uid = $this->userId();

        foreach ($contas as $c) {
            $cid = (int)$c['id'];
            $falta = round((float)$c['valor'] - (float)$c['valor_pago'], 2);
            if ($falta <= 0) {
                continue;
            }
            $upd->execute([$dataPag, $cid]);

            $caixaId = null;
            if ($registrarCaixa) {
                $descCaixa = 'Recebimento: ' . $c['descricao'] . ($c['orcamento_id'] ? ' (Orç. #' . $c['orcamento_id'] . ')' : '');
                $cx->execute(['entrada', mb_substr($descCaixa, 0, 200), 'Contas a receber', $falta, $dataPag, $uid]);
                $caixaId = (int)$this->pdo->lastInsertId();
            }

            if ($hist) {
                $hist->execute([$cid, $falta, $dataPag, 'recebimento', $forma, $obs, $caixaId, $uid]);
            }

            $qtd++;
            $total += $falta;
        }

        $this->pdo->commit();
        if ($qtd === 0) {
            flash('Nenhuma conta em aberto foi encontrada entre as selecionadas.', 'warning');
        } else {
            flash($qtd . ' conta(s) recebida(s) em lote (total: ' . money($total) . ').');
        }
        go('contas_receber');
    }

    public function cancelar(): void
    {
        $this->requireRole(['admin']);
        $id = (int)($_POST['id'] ?? 0);
        $q = $this->pdo->prepare('SELECT valor_pago FROM contas_receber WHERE id=?');
        $q->execute([$id]);
        $pago = (float)$q->fetchColumn();
        $s = $this->pdo->prepare("UPDATE contas_receber SET status='cancelado' WHERE id=? AND status IN ('pendente','parcial')");
        $s->execute([$id]);
        if (!$s->rowCount()) throw new RuntimeException('Conta não encontrada ou já finalizada.');
        if ($pago > 0) {
            flash('Conta a receber cancelada. Atenção: ' . money($pago) . ' já pagos continuam lançados no caixa — ajuste manualmente se necessário.', 'warning');
        } else {
            flash('Conta a receber cancelada.');
        }
        go('contas_receber');
    }


    public function index(): void
    {
        $page = 'contas_receber';

        $filtro = $_GET['filtro'] ?? 'abertas';
        $filtroAno = isset($_GET['ano']) && $_GET['ano'] !== '' ? (string)(int)$_GET['ano'] : null;
        $filtroMes = $_GET['mes'] ?? null;
        if ($filtroMes !== null && $filtroMes !== '' && $filtroMes !== 'todos') {
            $filtroMes = str_pad((string)(int)$filtroMes, 2, '0', STR_PAD_LEFT);
        } elseif ($filtroMes === '') {
            $filtroMes = null;
        }
        $filtroDe = trim($_GET['de'] ?? '') ?: null;
        $filtroAte = trim($_GET['ate'] ?? '') ?: null;
        // Se não veio nenhum período, não filtra por data (mostra tudo do status)
        $temPeriodo = $filtroAno || ($filtroDe && $filtroAte);
        if (!$temPeriodo) {
            $filtroAno = $filtroMes = $filtroDe = $filtroAte = null;
        } elseif ($filtroAno && !$filtroMes) {
            $filtroMes = 'todos';
        }
        $qsPeriodo = static function () use ($filtroAno, $filtroMes, $filtroDe, $filtroAte): string {
            $p = [];
            if ($filtroAno) $p[] = 'ano=' . urlencode($filtroAno);
            if ($filtroMes) $p[] = 'mes=' . urlencode($filtroMes);
            if ($filtroDe) $p[] = 'de=' . urlencode($filtroDe);
            if ($filtroAte) $p[] = 'ate=' . urlencode($filtroAte);
            return $p ? '&' . implode('&', $p) : '';
        };
        $periodoQuery = $qsPeriodo();
        $mesesPt = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
        if ($filtroDe && $filtroAte) {
            $periodoLabel = date('d/m/Y', strtotime($filtroDe)) . ' a ' . date('d/m/Y', strtotime($filtroAte));
        } elseif ($filtroAno && $filtroMes && $filtroMes !== 'todos') {
            $periodoLabel = ($mesesPt[(int)$filtroMes] ?? $filtroMes) . '/' . $filtroAno;
        } elseif ($filtroAno) {
            $periodoLabel = 'Ano ' . $filtroAno;
        } else {
            $periodoLabel = 'Todos os períodos';
        }


        require_once __DIR__ . '/../models/ContaReceber.php';
        $model = new ContaReceber($this->pdo);
        $rows = $model->listar($filtro, $filtroAno, $filtroMes, $filtroDe, $filtroAte);
        $resumo = $model->resumo($filtroAno, $filtroMes, $filtroDe, $filtroAte);
        try {
            $anosDisponiveis = array_map('intval', $this->pdo->query("
                SELECT DISTINCT y FROM (
                    SELECT YEAR(data_vencimento) y FROM contas_receber WHERE data_vencimento IS NOT NULL
                    UNION
                    SELECT YEAR(data_pagamento) y FROM contas_receber WHERE data_pagamento IS NOT NULL
                ) t WHERE y IS NOT NULL AND y > 1900 ORDER BY y DESC
            ")->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e) {
            error_log('[Visual Pro] anosDisponiveis contas_receber: ' . $e->getMessage());
            $anosDisponiveis = [];
        }
        if (!$anosDisponiveis) $anosDisponiveis = [(int)date('Y')];
        if ($filtroAno && !in_array((int)$filtroAno, $anosDisponiveis, true)) {
            $anosDisponiveis[] = (int)$filtroAno;
            rsort($anosDisponiveis);
        }
        $clientes = $this->pdo->query('SELECT id,nome FROM clientes ORDER BY nome')->fetchAll();

        $historico = [];
        if ($rows && function_exists('ensure_pagamentos_conta_receber') && ensure_pagamentos_conta_receber($this->pdo)) {
            $ids = array_map(static fn($r) => (int)$r['id'], $rows);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $q = $this->pdo->prepare("SELECT * FROM contas_receber_pagamentos WHERE conta_id IN ($in) ORDER BY data_pagamento ASC, id ASC");
            $q->execute($ids);
            foreach ($q->fetchAll() as $h) {
                $historico[(int)$h['conta_id']][] = $h;
            }
        }

        $this->renderApp('contas_receber', get_defined_vars());
    }
}
