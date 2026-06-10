<?php

namespace App;

class TicketService
{
    public const STATUSES = [
        'open' => 'Açık',
        'progress' => 'İşlemde',
        'closed' => 'Çözüldü',
    ];

    public const CATEGORIES = ['Arıza', 'Temizlik', 'Gürültü', 'Aidat', 'Güvenlik', 'Öneri', 'Diğer'];

    public static function forUser(int $userId): array
    {
        $rows = App::store()->where('tickets', fn ($t) => $t['user_id'] == $userId);
        return self::sortByDate($rows);
    }

    public static function allSorted(): array
    {
        return self::sortByDate(App::store()->all('tickets'));
    }

    private static function sortByDate(array $rows): array
    {
        usort($rows, function ($a, $b) {
            $rank = ['open' => 0, 'progress' => 1, 'closed' => 2];
            $ra = $rank[$a['status']] ?? 0;
            $rb = $rank[$b['status']] ?? 0;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            return strcmp($b['created_at'], $a['created_at']);
        });
        return $rows;
    }

    public static function create(int $userId, string $userName, string $category, string $subject, string $message): array
    {
        $cat = in_array($category, self::CATEGORIES, true) ? $category : 'Diğer';
        $ticket = App::store()->insert('tickets', [
            'user_id' => $userId,
            'user_name' => $userName,
            'category' => $cat,
            'subject' => $subject,
            'message' => $message,
            'status' => 'open',
            'reply' => '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $admin = App::config('mail_from');
        if ($admin) {
            Mailer::send($admin, 'Yeni Talep: ' . $subject, '<p><strong>' . e($userName) . '</strong> yeni bir talep oluşturdu.</p><p>' . nl2br(e($message)) . '</p>');
        }
        return $ticket;
    }

    public static function update(int $id, string $status, string $reply): void
    {
        if (!isset(self::STATUSES[$status])) {
            return;
        }
        $ticket = App::store()->find('tickets', $id);
        if (!$ticket) {
            return;
        }
        App::store()->update('tickets', $id, [
            'status' => $status,
            'reply' => $reply,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $owner = App::store()->find('users', $ticket['user_id']);
        if ($owner && !empty($owner['email'])) {
            $body = '<p>Talebinizin durumu güncellendi: <strong>' . self::STATUSES[$status] . '</strong></p>'
                . '<p><strong>Talep:</strong> ' . e($ticket['subject']) . '</p>'
                . ($reply !== '' ? '<p><strong>Yönetici notu:</strong><br>' . nl2br(e($reply)) . '</p>' : '');
            Mailer::send($owner['email'], 'Talebiniz Güncellendi: ' . $ticket['subject'], $body);
        }
    }

    public static function counts(): array
    {
        $all = App::store()->all('tickets');
        return [
            'open' => count(array_filter($all, fn ($t) => $t['status'] === 'open')),
            'progress' => count(array_filter($all, fn ($t) => $t['status'] === 'progress')),
            'closed' => count(array_filter($all, fn ($t) => $t['status'] === 'closed')),
            'total' => count($all),
        ];
    }
}
