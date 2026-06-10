<?php

namespace App;

class Accrual
{
    public static function enabled(): bool
    {
        return App::feature('auto_accrual');
    }

    public static function periodKey(?int $year = null, ?int $month = null): string
    {
        $year ??= (int) date('Y');
        $month ??= (int) date('n');
        return $year . '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT);
    }

    public static function alreadyRun(int $year, int $month, int $siteId): bool
    {
        $key = self::periodKey($year, $month);
        return App::store()->first('accruals', fn ($a) => $a['period'] === $key && (int) ($a['site_id'] ?? 0) === $siteId) !== null;
    }

    public static function runForCurrentSite(string $trigger = 'oto'): array
    {
        $year = (int) date('Y');
        $month = (int) date('n');
        $siteId = App::currentSiteId();

        if (self::alreadyRun($year, $month, $siteId)) {
            return ['ran' => false, 'created' => 0, 'reason' => 'Bu dönem zaten işlendi.'];
        }
        $created = DuesService::generate($year, $month);
        App::store()->insert('accruals', [
            'period' => self::periodKey($year, $month),
            'created' => $created,
            'trigger' => $trigger,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        App::setConfig(['accrual_last_run' => date('Y-m-d H:i:s'), 'accrual_last_period' => self::periodKey($year, $month)]);
        Activity::log('dues', "Otomatik tahakkuk ($trigger): $created daire");
        return ['ran' => true, 'created' => $created];
    }

    public static function maybeRun(): void
    {
        if (!self::enabled()) {
            return;
        }
        $today = (int) date('j');
        $runDay = (int) App::config('accrual_day', 1);
        if ($today < $runDay) {
            return;
        }
        if (App::multiSite()) {
            $original = App::currentSiteId();
            foreach (App::store()->raw('sites') as $site) {
                App::setCurrentSite((int) $site['id']);
                if (!self::alreadyRun((int) date('Y'), (int) date('n'), (int) $site['id'])) {
                    self::runForCurrentSite('oto');
                }
            }
            App::setCurrentSite($original);
        } else {
            if (!self::alreadyRun((int) date('Y'), (int) date('n'), 0)) {
                self::runForCurrentSite('oto');
            }
        }
    }

    public static function history(int $limit = 12): array
    {
        $rows = App::store()->all('accruals');
        usort($rows, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));
        return array_slice($rows, 0, $limit);
    }
}
