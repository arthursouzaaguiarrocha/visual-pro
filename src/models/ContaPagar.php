<?php
declare(strict_types=1);

final class ContaPagar
{
    public function __construct(private PDO $pdo) {}

    /** @return array{0:string,1:array} */
    private function periodoClause(string $campo, ?string $ano, ?string $mes, ?string $de, ?string $ate): array
    {
        if ($de && $ate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $de) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ate)) {
            if ($de > $ate) {
                [$de, $ate] = [$ate, $de];
            }
            return ["DATE($campo) BETWEEN ? AND ?", [$de, $ate]];
        }
        if ($ano && $mes && $mes !== 'todos') {
            return ["YEAR($campo)=? AND MONTH($campo)=?", [(int)$ano, (int)$mes]];
        }
        if ($ano) {
            return ["YEAR($campo)=?", [(int)$ano]];
        }
        return ['', []];
    }

    public function listar(string $filtro = 'abertas', ?string $ano = null, ?string $mes = null, ?string $de = null, ?string $ate = null, ?int $cartaoId = null): array
    {
        $sql = 'SELECT cp.*, cc.nome AS cartao_nome, cc.ultimos_digitos AS cartao_digitos
                FROM contas_pagar cp
                LEFT JOIN cartoes_credito cc ON cc.id = cp.cartao_id';
        $conds = [];
        $params = [];
        $statusWhere = [
            'abertas' => "cp.status IN ('pendente','parcial')",
            'vencidas' => "cp.status IN ('pendente','parcial') AND cp.data_vencimento < CURRENT_DATE()",
            'pagas' => "cp.status='pago'",
            'canceladas' => "cp.status='cancelado'",
        ];
        if (isset($statusWhere[$filtro])) {
            $conds[] = $statusWhere[$filtro];
        }

        if ($cartaoId === -1) {
            $conds[] = "cp.modo_pagamento = 'cartao_credito'";
        } elseif ($cartaoId !== null && $cartaoId > 0) {
            $conds[] = 'cp.cartao_id = ?';
            $params[] = $cartaoId;
        }

        $campo = ($filtro === 'pagas') ? 'COALESCE(cp.data_pagamento, cp.data_vencimento)' : 'cp.data_vencimento';
        [$pSql, $pParams] = $this->periodoClause($campo, $ano, $mes, $de, $ate);
        if ($pSql !== '') {
            $conds[] = $pSql;
            $params = array_merge($params, $pParams);
        }

        if ($conds) {
            $sql .= ' WHERE ' . implode(' AND ', $conds);
        }
        $sql .= " ORDER BY FIELD(cp.status,'pendente','parcial','pago','cancelado'), cp.data_vencimento ASC, cp.id DESC LIMIT 500";
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function resumo(?string $ano = null, ?string $mes = null, ?string $de = null, ?string $ate = null): array
    {
        [$pVenc, $pVencParams] = $this->periodoClause('data_vencimento', $ano, $mes, $de, $ate);
        [$pPag, $pPagParams] = $this->periodoClause('data_pagamento', $ano, $mes, $de, $ate);

        $sql = "SELECT
            COALESCE(SUM(CASE WHEN status IN ('pendente','parcial') THEN valor-valor_pago ELSE 0 END),0) aberto,
            COALESCE(SUM(CASE WHEN status IN ('pendente','parcial') AND data_vencimento < CURRENT_DATE() THEN valor-valor_pago ELSE 0 END),0) vencido,
            COALESCE(SUM(CASE WHEN status IN ('pendente','parcial') THEN 1 ELSE 0 END),0) qtd_aberto,
            COALESCE(SUM(CASE WHEN status='pago' THEN valor ELSE 0 END),0) pago_total,
            COALESCE(SUM(CASE WHEN status IN ('pago','parcial') AND data_pagamento IS NOT NULL" . ($pPag !== '' ? " AND $pPag" : '') . " THEN valor_pago ELSE 0 END),0) pago_periodo,
            COALESCE(SUM(CASE WHEN status IN ('pendente','parcial','pago')" . ($pVenc !== '' ? " AND $pVenc" : '') . " THEN valor ELSE 0 END),0) previsto_periodo,
            COALESCE(SUM(CASE WHEN status IN ('pendente','parcial')" . ($pVenc !== '' ? " AND $pVenc" : '') . " THEN valor-valor_pago ELSE 0 END),0) aberto_periodo
        FROM contas_pagar";

        $params = [];
        if ($pPag !== '') {
            $params = array_merge($params, $pPagParams);
        }
        if ($pVenc !== '') {
            $params = array_merge($params, $pVencParams);
            $params = array_merge($params, $pVencParams);
        }

        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetch();
    }
}
