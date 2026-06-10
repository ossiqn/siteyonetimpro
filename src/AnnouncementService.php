<?php

namespace App;

class AnnouncementService
{
    public static function all(): array
    {
        $rows = App::store()->all('announcements');
        usort($rows, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));
        return $rows;
    }

    public static function create(string $title, string $body, string $author): array
    {
        return App::store()->insert('announcements', [
            'title' => $title,
            'body' => $body,
            'author' => $author,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function remove(int $id): void
    {
        App::store()->delete('announcements', $id);
    }

    public static function broadcast(array $announcement): int
    {
        $recipients = App::store()->where('users', fn ($u) => $u['role'] !== 'admin' && !empty($u['email']));
        $body = '<p>' . nl2br(e($announcement['body'])) . '</p>';
        $count = 0;
        foreach ($recipients as $u) {
            $res = Mailer::send($u['email'], 'Duyuru: ' . $announcement['title'], $body);
            if ($res['sent']) {
                $count++;
            }
        }
        return $count;
    }
}
