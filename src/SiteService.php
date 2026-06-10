<?php

namespace App;

class SiteService
{
    public static function setup(string $name, int $blocks, int $floors, int $perFloor, float $defaultDue): void
    {
        App::setConfig([
            'site_name' => $name,
            'blocks' => $blocks,
            'floors' => $floors,
            'per_floor' => $perFloor,
            'default_due' => $defaultDue,
            'configured' => true,
        ]);

        $store = App::store();
        $store->save('units', []);

        $blockLabels = range('A', 'Z');
        for ($b = 0; $b < $blocks; $b++) {
            $blockName = $blocks > 1 ? ($blockLabels[$b] ?? ('B' . ($b + 1))) : '';
            for ($f = 1; $f <= $floors; $f++) {
                for ($d = 1; $d <= $perFloor; $d++) {
                    $no = $f * 100 + $d;
                    $store->insert('units', [
                        'block' => $blockName,
                        'floor' => $f,
                        'no' => $no,
                        'label' => trim(($blockName ? $blockName . ' Blok ' : '') . 'No ' . $no),
                        'owner_id' => null,
                        'tenant_id' => null,
                        'due_amount' => $defaultDue,
                    ]);
                }
            }
        }
    }

    public static function units(): array
    {
        $units = App::store()->all('units');
        usort($units, function ($a, $b) {
            return [$a['block'], $a['floor'], $a['no']] <=> [$b['block'], $b['floor'], $b['no']];
        });
        return $units;
    }

    public static function residentName(?int $id): string
    {
        if (!$id) {
            return '—';
        }
        $u = App::store()->find('users', $id);
        return $u ? $u['name'] : '—';
    }
}
