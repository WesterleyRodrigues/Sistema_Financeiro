<?php
// app/models/Dashboard.php
// Modelo responsável pelas consultas resumidas e alertas do Painel Principal (Dashboard).

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../helpers/Security.php';

class Dashboard
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Retorna o resumo financeiro (entradas, saídas, saldo) de um usuário em um mês/ano específico.
     */
    public function getMonthlySummary(int $userId, int $year, int $month): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN c.type = 'income' THEN t.amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN c.type = 'expense' THEN t.amount ELSE 0 END), 0) AS total_expense,
                COALESCE(SUM(CASE WHEN c.type = 'income' AND t.status = 'paid' THEN t.amount ELSE 0 END), 0) AS paid_income,
                COALESCE(SUM(CASE WHEN c.type = 'expense' AND t.status = 'paid' THEN t.amount ELSE 0 END), 0) AS paid_expense,
                COALESCE(SUM(CASE WHEN c.type = 'income' AND t.status = 'pending' THEN t.amount ELSE 0 END), 0) AS pending_income,
                COALESCE(SUM(CASE WHEN c.type = 'expense' AND t.status = 'pending' THEN t.amount ELSE 0 END), 0) AS pending_expense,
                COUNT(t.id) AS total_count
            FROM transactions t
            INNER JOIN categories c
                ON c.id = t.category_id
                AND c.user_id = t.user_id
            WHERE t.user_id = :user_id
              AND t.date BETWEEN :start_date AND :end_date
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
        ]);

        $row = $stmt->fetch() ?: [];

        $totalIncome = (float) ($row['total_income'] ?? 0);
        $totalExpense = (float) ($row['total_expense'] ?? 0);
        $paidIncome = (float) ($row['paid_income'] ?? 0);
        $paidExpense = (float) ($row['paid_expense'] ?? 0);
        $pendingIncome = (float) ($row['pending_income'] ?? 0);
        $pendingExpense = (float) ($row['pending_expense'] ?? 0);

        return [
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'monthly_balance' => $totalIncome - $totalExpense,
            'paid_income' => $paidIncome,
            'paid_expense' => $paidExpense,
            'realized_balance' => $paidIncome - $paidExpense,
            'pending_income' => $pendingIncome,
            'pending_expense' => $pendingExpense,
            'total_count' => (int) ($row['total_count'] ?? 0),
        ];
    }

    /**
     * Retorna as transações mais recentes do usuário no mês/ano especificado (listagem resumida).
     */
    public function getRecentMonthlyTransactions(int $userId, int $year, int $month, int $limit = 10): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        $safeLimit = max(1, min(50, $limit));

        $sql = "
            SELECT
                t.id,
                t.description,
                t.amount,
                t.date,
                t.status,
                t.is_recurring,
                c.name AS category_name,
                c.type AS category_type,
                cc.name AS credit_card_name
            FROM transactions t
            INNER JOIN categories c
                ON c.id = t.category_id
                AND c.user_id = t.user_id
            LEFT JOIN credit_cards cc
                ON cc.id = t.credit_card_id
                AND cc.user_id = t.user_id
            WHERE t.user_id = :user_id
              AND t.date BETWEEN :start_date AND :end_date
            ORDER BY t.date DESC, t.id DESC
            LIMIT {$safeLimit}
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
        ]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Retorna alertas de vencimento: despesas pendentes e faturas em aberto/fechadas
     * vencidas ou com vencimento nos próximos 7 dias.
     */
    public function getDueAlerts(int $userId, int $daysAhead = 7, int $limit = 8): array
    {
        $today = date('Y-m-d');
        $limitDate = date('Y-m-d', strtotime('+' . max(1, $daysAhead) . ' days'));
        $safeLimit = max(1, min(20, $limit));

        // Despesas pendentes vencidas ou a vencer
        $sqlTransactions = "
            SELECT
                'transaction' AS alert_type,
                t.id,
                t.description AS title,
                c.name AS subtitle,
                t.amount,
                t.date AS due_date
            FROM transactions t
            INNER JOIN categories c
                ON c.id = t.category_id
                AND c.user_id = t.user_id
            WHERE t.user_id = :user_id
              AND c.type = 'expense'
              AND t.status = 'pending'
              AND t.date <= :limit_date
            ORDER BY t.date ASC, t.id ASC
            LIMIT {$safeLimit}
        ";

        $stmtTx = $this->pdo->prepare($sqlTransactions);
        $stmtTx->execute([
            ':user_id' => $userId,
            ':limit_date' => $limitDate,
        ]);
        $txAlerts = $stmtTx->fetchAll() ?: [];

        // Faturas de cartão abertas ou fechadas vencidas ou a vencer
        $sqlInvoices = "
            SELECT
                'invoice' AS alert_type,
                i.id,
                CONCAT('Fatura ', cc.name) AS title,
                CONCAT('Ref. ', i.month_reference) AS subtitle,
                COALESCE((
                    SELECT SUM(t2.amount)
                    FROM transactions t2
                    WHERE t2.credit_card_id = i.credit_card_id
                      AND t2.user_id = i.user_id
                      AND DATE_FORMAT(t2.date, '%Y-%m') = i.month_reference
                ), 0) AS amount,
                i.due_date
            FROM credit_card_invoices i
            INNER JOIN credit_cards cc
                ON cc.id = i.credit_card_id
                AND cc.user_id = i.user_id
            WHERE i.user_id = :user_id
              AND i.status IN ('open', 'closed')
              AND i.due_date <= :limit_date
            ORDER BY i.due_date ASC, i.id ASC
            LIMIT {$safeLimit}
        ";

        $stmtInv = $this->pdo->prepare($sqlInvoices);
        $stmtInv->execute([
            ':user_id' => $userId,
            ':limit_date' => $limitDate,
        ]);
        $invAlerts = $stmtInv->fetchAll() ?: [];

        $alerts = array_merge($txAlerts, $invAlerts);

        foreach ($alerts as &$alert) {
            $dueDate = (string) ($alert['due_date'] ?? $today);
            $alert['is_overdue'] = $dueDate < $today;
            $alert['is_due_today'] = $dueDate === $today;
            $alert['amount'] = (float) ($alert['amount'] ?? 0);
        }
        unset($alert);

        usort($alerts, static function (array $a, array $b): int {
            return strcmp((string) $a['due_date'], (string) $b['due_date']);
        });

        return array_slice($alerts, 0, $safeLimit);
    }
}
