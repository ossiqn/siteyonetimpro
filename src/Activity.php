<?php

namespace App;

class Activity
{
    public static function log(string $action, string $detail = '', ?int $userId = null, ?string $userName = null): void
    {
        $user = $userId === null ? Auth::user() : App::store()->find('users', $userId);
        App::store()->insert('activity', [
            'action' => $action,
            'detail' => $detail,
            'user_id' => $user['id'] ?? $userId,
            'user_name' => $userName ?? ($user['name'] ?? 'Sistem'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function recent(int $limit = 50): array
    {
        $rows = App::store()->all('activity');
        usort($rows, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));
        return array_slice($rows, 0, $limit);
    }

    public static function icon(string $action): string
    {
        $map = [
            'login' => 'key',
            'payment' => 'wallet',
            'dues' => 'receipt',
            'expense' => 'receipt',
            'receipt_upload' => 'upload',
            'receipt_approve' => 'check',
            'ticket' => 'ticket',
            'announcement' => 'megaphone',
            'resident' => 'users',
            'setup' => 'settings',
        ];
        return $map[$action] ?? 'clock';
    }
}
