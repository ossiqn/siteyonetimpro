<?php

namespace App;

class SiteManager
{
    public static function all(): array
    {
        return App::store()->raw('sites');
    }

    public static function ensureDefault(): void
    {
        if (!App::multiSite()) {
            return;
        }
        if (self::all() === []) {
            $site = App::store()->insert('sites', [
                'name' => App::config('site_name', 'Ana Site'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            self::adoptOrphans((int) $site['id']);
        }
    }

    private static function adoptOrphans(int $siteId): void
    {
        foreach (['units', 'dues', 'expenses', 'announcements', 'tickets', 'payments', 'accruals', 'leases', 'lease_payments', 'decisions', 'assets', 'budgets'] as $name) {
            App::store()->adoptSite($name, $siteId);
        }
    }

    public static function create(string $name): array
    {
        return App::store()->insert('sites', [
            'name' => $name,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function current(): ?array
    {
        if (!App::multiSite()) {
            return null;
        }
        return App::store()->find('sites', App::currentSiteId());
    }

    public static function rename(int $id, string $name): void
    {
        App::store()->update('sites', $id, ['name' => $name]);
    }
}
