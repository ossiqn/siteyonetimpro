<?php

namespace App;

class LeaseService
{
    public static function enabled(): bool
    {
        return App::feature('rent');
    }

    public static function active(): array
    {
        $rows = App::store()->where('leases', fn ($l) => ($l['status'] ?? 'active') === 'active');
        usort($rows, fn ($a, $b) => strcmp($a['unit_label'] ?? '', $b['unit_label'] ?? ''));
        return $rows;
    }

    public static function all(): array
    {
        $rows = App::store()->all('leases');
        usort($rows, fn ($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
        return $rows;
    }

    public static function create(array $data): array
    {
        $unit = App::store()->find('units', (int) $data['unit_id']);
        return App::store()->insert('leases', [
            'unit_id' => (int) $data['unit_id'],
            'unit_label' => $unit['label'] ?? '',
            'tenant_id' => $data['tenant_id'] !== '' ? (int) $data['tenant_id'] : null,
            'tenant_name' => $data['tenant_name'] ?? '',
            'amount' => (float) str_replace(',', '.', $data['amount'] ?? '0'),
            'deposit' => (float) str_replace(',', '.', $data['deposit'] ?? '0'),
            'start_date' => $data['start_date'] ?? date('Y-m-d'),
            'due_day' => max(1, min(28, (int) ($data['due_day'] ?? 1))),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function end(int $id): void
    {
        App::store()->update('leases', $id, ['status' => 'ended', 'ended_at' => date('Y-m-d H:i:s')]);
    }

    public static function remove(int $id): void
    {
        App::store()->delete('leases', $id);
        foreach (App::store()->where('lease_payments', fn ($p) => (int) $p['lease_id'] === $id) as $p) {
            App::store()->delete('lease_payments', $p['id']);
        }
    }

    public static function generate(int $year, int $month): int
    {
        $created = 0;
        foreach (self::active() as $lease) {
            $exists = App::store()->first('lease_payments', fn ($p) => (int) $p['lease_id'] === (int) $lease['id'] && (int) $p['year'] === $year && (int) $p['month'] === $month);
            if ($exists) {
                continue;
            }
            App::store()->insert('lease_payments', [
                'lease_id' => (int) $lease['id'],
                'unit_label' => $lease['unit_label'],
                'tenant_name' => $lease['tenant_name'],
                'year' => $year,
                'month' => $month,
                'amount' => $lease['amount'],
                'paid' => false,
                'paid_at' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $created++;
        }
        return $created;
    }

    public static function markPaid(int $paymentId, bool $paid): void
    {
        App::store()->update('lease_payments', $paymentId, [
            'paid' => $paid,
            'paid_at' => $paid ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public static function payments(int $year, int $month): array
    {
        $rows = App::store()->where('lease_payments', fn ($p) => (int) $p['year'] === $year && (int) $p['month'] === $month);
        usort($rows, fn ($a, $b) => strcmp($a['unit_label'] ?? '', $b['unit_label'] ?? ''));
        return $rows;
    }

    public static function summary(int $year, int $month): array
    {
        $rows = self::payments($year, $month);
        $total = array_sum(array_column($rows, 'amount'));
        $collected = array_sum(array_map(fn ($p) => $p['paid'] ? (float) $p['amount'] : 0, $rows));
        return [
            'count' => count($rows),
            'paid' => count(array_filter($rows, fn ($p) => $p['paid'])),
            'total' => $total,
            'collected' => $collected,
            'outstanding' => $total - $collected,
        ];
    }

    public static function forTenant(int $userId): array
    {
        $leases = App::store()->where('leases', fn ($l) => (int) ($l['tenant_id'] ?? 0) === $userId);
        $ids = array_column($leases, 'id');
        $payments = App::store()->where('lease_payments', fn ($p) => in_array((int) $p['lease_id'], $ids, true));
        usort($payments, fn ($a, $b) => [$b['year'], $b['month']] <=> [$a['year'], $a['month']]);
        return ['leases' => $leases, 'payments' => $payments];
    }
}
