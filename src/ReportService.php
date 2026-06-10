<?php

namespace App;

class ReportService
{
    public static function monthly(int $year, int $month): array
    {
        $store = App::store();

        $dues = $store->where('dues', fn ($d) => $d['year'] == $year && $d['month'] == $month);
        $income = array_sum(array_map(fn ($d) => $d['paid'] ? (float) $d['amount'] : 0, $dues));
        $accrued = array_sum(array_map(fn ($d) => (float) $d['amount'], $dues));

        $expenses = $store->where('expenses', function ($e) use ($year, $month) {
            $ts = strtotime($e['date']);
            return (int) date('Y', $ts) === $year && (int) date('n', $ts) === $month;
        });
        $expenseTotal = array_sum(array_map(fn ($e) => (float) $e['amount'], $expenses));

        $byCategory = [];
        foreach ($expenses as $e) {
            $cat = $e['category'] ?: 'Diğer';
            $byCategory[$cat] = ($byCategory[$cat] ?? 0) + (float) $e['amount'];
        }
        arsort($byCategory);

        return [
            'year' => $year,
            'month' => $month,
            'income' => $income,
            'accrued' => $accrued,
            'outstanding' => $accrued - $income,
            'expense' => $expenseTotal,
            'balance' => $income - $expenseTotal,
            'expenses' => $expenses,
            'by_category' => $byCategory,
            'dues' => $dues,
        ];
    }

    public static function yearTrend(int $year): array
    {
        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $r = self::monthly($year, $m);
            $out[$m] = ['income' => $r['income'], 'expense' => $r['expense'], 'balance' => $r['balance']];
        }
        return $out;
    }
}
