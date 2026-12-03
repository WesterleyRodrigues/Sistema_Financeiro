<?php
// app/controllers/DashboardController.php
// Controlador do Painel Principal (protegido por autenticação).

require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../models/Dashboard.php';

class DashboardController
{
    private string $baseUrl;

    public function __construct(string $baseUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    private function url(string $path): string
    {
        $cleanPath = ltrim($path, '/');
        return ($this->baseUrl === '' ? '' : $this->baseUrl) . '/' . $cleanPath;
    }

    /**
     * Formata um valor numérico para moeda brasileira (R$).
     */
    public static function formatCurrency(float $value): string
    {
        $prefix = $value < 0 ? '-R$ ' : 'R$ ';
        return $prefix . number_format(abs($value), 2, ',', '.');
    }

    /**
     * Valida e resolve o período YYYY-MM informado via query string.
     *
     * @return array{year: int, month: int, period: string, label: string, prevPeriod: string, nextPeriod: string, currentPeriod: string, isCurrentMonth: bool}
     */
    private function resolvePeriod(?string $rawPeriod): array
    {
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');
        $year = $currentYear;
        $month = $currentMonth;

        if (is_string($rawPeriod) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', trim($rawPeriod), $matches)) {
            $parsedYear = (int) $matches[1];
            $parsedMonth = (int) $matches[2];
            if ($parsedYear >= 2000 && $parsedYear <= 2100) {
                $year = $parsedYear;
                $month = $parsedMonth;
            }
        }

        $monthNames = [
            1 => 'Janeiro',
            2 => 'Fevereiro',
            3 => 'Março',
            4 => 'Abril',
            5 => 'Maio',
            6 => 'Junho',
            7 => 'Julho',
            8 => 'Agosto',
            9 => 'Setembro',
            10 => 'Outubro',
            11 => 'Novembro',
            12 => 'Dezembro',
        ];

        $timestamp = mktime(0, 0, 0, $month, 1, $year);
        $prevPeriod = date('Y-m', strtotime('-1 month', $timestamp));
        $nextPeriod = date('Y-m', strtotime('+1 month', $timestamp));
        $period = sprintf('%04d-%02d', $year, $month);
        $currentPeriod = sprintf('%04d-%02d', $currentYear, $currentMonth);

        return [
            'year' => $year,
            'month' => $month,
            'period' => $period,
            'label' => ($monthNames[$month] ?? '') . ' / ' . $year,
            'prevPeriod' => $prevPeriod,
            'nextPeriod' => $nextPeriod,
            'currentPeriod' => $currentPeriod,
            'isCurrentMonth' => $period === $currentPeriod,
        ];
    }

    public function index(): void
    {
        Security::requireAuth($this->url('login'));

        $user = Security::currentUser();
        $userId = (int) ($user['id'] ?? 0);
        $baseUrl = $this->baseUrl;

        $periodInfo = $this->resolvePeriod($_GET['period'] ?? null);

        $summary = [
            'total_income' => 0.0,
            'total_expense' => 0.0,
            'monthly_balance' => 0.0,
            'paid_income' => 0.0,
            'paid_expense' => 0.0,
            'realized_balance' => 0.0,
            'pending_income' => 0.0,
            'pending_expense' => 0.0,
            'total_count' => 0,
        ];
        $recentTransactions = [];
        $dueAlerts = [];
        $loadError = null;

        try {
            $dashboardModel = new Dashboard();
            $summary = $dashboardModel->getMonthlySummary($userId, $periodInfo['year'], $periodInfo['month']);
            $recentTransactions = $dashboardModel->getRecentMonthlyTransactions($userId, $periodInfo['year'], $periodInfo['month'], 10);
            $dueAlerts = $dashboardModel->getDueAlerts($userId, 7, 8);
        } catch (Throwable $e) {
            Security::logError('Falha ao carregar dados do Painel Principal', $e);
            $loadError = 'Não foi possível carregar os dados financeiros no momento. Tente novamente em instantes.';
        }

        $overdueCount = 0;
        $upcomingCount = 0;
        $alertsTotalAmount = 0.0;
        foreach ($dueAlerts as $alert) {
            $alertsTotalAmount += (float) ($alert['amount'] ?? 0);
            if (!empty($alert['is_overdue'])) {
                $overdueCount++;
            } else {
                $upcomingCount++;
            }
        }

        $flashSuccess = Security::getFlash('success');
        $flashError = Security::getFlash('error');

        require __DIR__ . '/../views/dashboard.php';
    }
}
