<?php

namespace App;

class DecisionService
{
    public static function enabled(): bool
    {
        return App::feature('decisions');
    }

    public static function all(): array
    {
        $rows = App::store()->all('decisions');
        usort($rows, fn ($a, $b) => strcmp($b['meeting_date'] ?? '', $a['meeting_date'] ?? ''));
        return $rows;
    }

    public static function create(array $data, string $author): array
    {
        return App::store()->insert('decisions', [
            'no' => self::nextNo(),
            'title' => $data['title'] ?? '',
            'meeting_date' => $data['meeting_date'] ?? date('Y-m-d'),
            'agenda' => $data['agenda'] ?? '',
            'decisions' => $data['decisions'] ?? '',
            'attendees' => $data['attendees'] ?? '',
            'author' => $author,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function remove(int $id): void
    {
        App::store()->delete('decisions', $id);
    }

    private static function nextNo(): string
    {
        $rows = App::store()->all('decisions');
        $max = 0;
        foreach ($rows as $r) {
            $n = (int) substr((string) ($r['no'] ?? ''), -3);
            $max = max($max, $n);
        }
        return date('Y') . '/' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
