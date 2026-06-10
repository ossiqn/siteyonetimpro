<?php

namespace App;

class BudgetService
{
    public static function enabled(): bool
    {
        return App::feature('budget');
    }

    public static function categories(): array
    {
        return ['Temizlik', 'Bakım & Onarım', 'Elektrik', 'Su', 'Asansör', 'Güvenlik', 'Bahçe', 'Personel', 'Diğer'];
    }

    public static function forYear(int $year): array
    {
        $row = App::store()->first('budgets', fn ($b) => (int) $b['year'] === $year);
        return $row['items'] ?? [];
    }

    public static function save(int $year, array $items): void
    {
        $clean = [];
        foreach ($items as $cat => $amount) {
            $val = (float) str_replace(',', '.', (string) $amount);
            if ($val > 0) {
                $clean[$cat] = $val;
            }
        }
        $existing = App::store()->first('budgets', fn ($b) => (int) $b['year'] === $year);
        if ($existing) {
            App::store()->update('budgets', $existing['id'], ['items' => $clean]);
        } else {
            App::store()->insert('budgets', ['year' => $year, 'items' => $clean, 'created_at' => date('Y-m-d H:i:s')]);
        }
    }

    public static function comparison(int $year): array
    {
        $planned = self::forYear($year);
        $expenses = App::store()->where('expenses', function ($e) use ($year) {
            return (int) date('Y', strtotime($e['date'])) === $year;
        });
        $actual = [];
        foreach ($expenses as $e) {
            $cat = $e['category'] ?: 'Diğer';
            $actual[$cat] = ($actual[$cat] ?? 0) + (float) $e['amount'];
        }

        $cats = array_unique(array_merge(array_keys($planned), array_keys($actual)));
        sort($cats);
        $rows = [];
        $totalPlanned = 0;
        $totalActual = 0;
        foreach ($cats as $cat) {
            $p = $planned[$cat] ?? 0;
            $a = $actual[$cat] ?? 0;
            $rows[] = [
                'category' => $cat,
                'planned' => $p,
                'actual' => $a,
                'diff' => $p - $a,
                'pct' => $p > 0 ? round($a / $p * 100) : ($a > 0 ? 999 : 0),
            ];
            $totalPlanned += $p;
            $totalActual += $a;
        }
        return [
            'rows' => $rows,
            'total_planned' => $totalPlanned,
            'total_actual' => $totalActual,
            'total_diff' => $totalPlanned - $totalActual,
        ];
    }
}
