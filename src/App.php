<?php

namespace App;

class App
{
    public static Store $store;
    private static array $config = [];
    private static ?int $siteId = null;

    public static function boot(array $dbConfig): void
    {
        $pdo = Database::connect($dbConfig);
        self::$store = new Store($pdo);
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function store(): Store
    {
        return self::$store;
    }

    public static function config(string $key, $default = null)
    {
        if (empty(self::$config)) {
            $row = self::$store->find('settings', 1);
            self::$config = $row ?? [];
        }
        return self::$config[$key] ?? $default;
    }

    public static function setConfig(array $patch): void
    {
        $row = self::$store->find('settings', 1);
        if ($row === null) {
            $row = self::$store->insert('settings', array_merge(['id' => 1], $patch));
        } else {
            $row = self::$store->update('settings', 1, $patch);
        }
        self::$config = $row;
    }

    public static function feature(string $name): bool
    {
        return (bool) self::config('feature_' . $name, false);
    }

    public static function multiSite(): bool
    {
        return self::feature('multisite');
    }

    public static function currentSiteId(): int
    {
        if (!self::multiSite()) {
            return 0;
        }
        if (self::$siteId !== null) {
            return self::$siteId;
        }
        $sites = self::$store->all('sites');
        if (!empty($_SESSION['site_id'])) {
            foreach ($sites as $s) {
                if ($s['id'] == $_SESSION['site_id']) {
                    return self::$siteId = (int) $s['id'];
                }
            }
        }
        return self::$siteId = (int) ($sites[0]['id'] ?? 0);
    }

    public static function setCurrentSite(int $id): void
    {
        $_SESSION['site_id'] = $id;
        self::$siteId = $id;
    }
}

function e(?string $v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function old(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function money($v): string
{
    return number_format((float) $v, 2, ',', '.') . ' TL';
}

function months(): array
{
    return [
        1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
        5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
        9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
    ];
}

function monthName(int $m): string
{
    return months()[$m] ?? (string) $m;
}

function flash(string $msg = null, string $type = 'success')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function checkCsrf(): bool
{
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
}

function sendCsv(string $filename, array $headers, array $rows): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers, ';', '"', '\\');
    foreach ($rows as $row) {
        fputcsv($out, $row, ';', '"', '\\');
    }
    fclose($out);
    exit;
}

function timeAgo(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'az önce';
    if ($diff < 3600) return floor($diff / 60) . ' dk önce';
    if ($diff < 86400) return floor($diff / 3600) . ' saat önce';
    if ($diff < 604800) return floor($diff / 86400) . ' gün önce';
    return date('d.m.Y', strtotime($datetime));
}
