<?php

namespace App;

class AssetService
{
    public const CATEGORIES = ['Mobilya', 'Elektronik', 'Temizlik', 'Bahçe', 'Güvenlik', 'Asansör', 'Tesisat', 'Diğer'];
    public const STATUSES = ['active' => 'Aktif', 'broken' => 'Arızalı', 'scrap' => 'Hurda'];

    public static function enabled(): bool
    {
        return App::feature('assets');
    }

    public static function all(): array
    {
        $rows = App::store()->all('assets');
        usort($rows, fn ($a, $b) => strcmp($a['name'] ?? '', $b['name'] ?? ''));
        return $rows;
    }

    public static function create(array $data): array
    {
        $cat = in_array($data['category'] ?? '', self::CATEGORIES, true) ? $data['category'] : 'Diğer';
        $status = isset(self::STATUSES[$data['status'] ?? '']) ? $data['status'] : 'active';
        return App::store()->insert('assets', [
            'name' => $data['name'] ?? '',
            'category' => $cat,
            'quantity' => max(1, (int) ($data['quantity'] ?? 1)),
            'location' => $data['location'] ?? '',
            'purchase_date' => $data['purchase_date'] ?? '',
            'value' => (float) str_replace(',', '.', $data['value'] ?? '0'),
            'status' => $status,
            'note' => $data['note'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $cat = in_array($data['category'] ?? '', self::CATEGORIES, true) ? $data['category'] : 'Diğer';
        $status = isset(self::STATUSES[$data['status'] ?? '']) ? $data['status'] : 'active';
        App::store()->update('assets', $id, [
            'name' => $data['name'] ?? '',
            'category' => $cat,
            'quantity' => max(1, (int) ($data['quantity'] ?? 1)),
            'location' => $data['location'] ?? '',
            'purchase_date' => $data['purchase_date'] ?? '',
            'value' => (float) str_replace(',', '.', $data['value'] ?? '0'),
            'status' => $status,
            'note' => $data['note'] ?? '',
        ]);
    }

    public static function remove(int $id): void
    {
        App::store()->delete('assets', $id);
    }

    public static function totals(): array
    {
        $rows = self::all();
        $value = 0;
        $qty = 0;
        $broken = 0;
        foreach ($rows as $r) {
            $value += (float) $r['value'] * (int) $r['quantity'];
            $qty += (int) $r['quantity'];
            if ($r['status'] !== 'active') {
                $broken++;
            }
        }
        return ['count' => count($rows), 'qty' => $qty, 'value' => $value, 'issues' => $broken];
    }
}
