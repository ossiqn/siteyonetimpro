<?php

namespace App;

class DuesService
{
    public static function generate(int $year, int $month): int
    {
        $store = App::store();
        $units = $store->all('units');
        $created = 0;

        foreach ($units as $unit) {
            $exists = $store->first('dues', fn ($d) => $d['unit_id'] == $unit['id'] && $d['year'] == $year && $d['month'] == $month);
            if ($exists) {
                continue;
            }
            $store->insert('dues', [
                'unit_id' => $unit['id'],
                'year' => $year,
                'month' => $month,
                'amount' => $unit['due_amount'] ?? App::config('default_due', 0),
                'paid' => false,
                'paid_at' => null,
                'notified' => false,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $created++;
        }
        return $created;
    }

    public static function markPaid(int $dueId, string $method = 'Elden / nakit'): void
    {
        $store = App::store();
        $due = $store->find('dues', $dueId);
        if (!$due || $due['paid']) {
            return;
        }
        $store->update('dues', $dueId, [
            'paid' => true,
            'paid_at' => date('Y-m-d H:i:s'),
            'method' => $method,
            'receipt_no' => self::nextReceiptNo(),
        ]);
        $due = $store->find('dues', $dueId);
        self::notifyPaid($due);
    }

    private static function nextReceiptNo(): string
    {
        $all = App::store()->all('dues');
        $max = 0;
        foreach ($all as $d) {
            if (!empty($d['receipt_no'])) {
                $n = (int) substr((string) $d['receipt_no'], -5);
                $max = max($max, $n);
            }
        }
        return date('Y') . '-' . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    public static function markUnpaid(int $dueId): void
    {
        App::store()->update('dues', $dueId, ['paid' => false, 'paid_at' => null]);
    }

    private static function recipient(array $due): ?array
    {
        $store = App::store();
        $unit = $store->find('units', $due['unit_id']);
        if (!$unit) {
            return null;
        }
        $id = $unit['tenant_id'] ?? $unit['owner_id'];
        if (!$id) {
            return null;
        }
        $user = $store->find('users', $id);
        return $user ? ['user' => $user, 'unit' => $unit] : null;
    }

    public static function notifyPaid(array $due): bool
    {
        $r = self::recipient($due);
        if (!$r || empty($r['user']['email'])) {
            return false;
        }
        $period = monthName($due['month']) . ' ' . $due['year'];
        $body = '<p>Sayın <strong>' . e($r['user']['name']) . '</strong>,</p>'
            . '<p><strong>' . e($r['unit']['label']) . '</strong> için <strong>' . $period . '</strong> dönemine ait '
            . '<strong>' . money($due['amount']) . '</strong> tutarındaki aidat ödemeniz tarafımıza ulaşmıştır.</p>'
            . '<p>Katkılarınız için teşekkür ederiz.</p>';
        $res = Mailer::send($r['user']['email'], $period . ' Aidat Ödemeniz Alındı', $body);
        return $res['sent'];
    }

    public static function notifyOverdue(array $due): bool
    {
        $r = self::recipient($due);
        if (!$r) {
            return false;
        }
        $period = monthName($due['month']) . ' ' . $due['year'];
        $sent = false;

        if (!empty($r['user']['email'])) {
            $body = '<p>Sayın <strong>' . e($r['user']['name']) . '</strong>,</p>'
                . '<p><strong>' . e($r['unit']['label']) . '</strong> için <strong>' . $period . '</strong> dönemine ait '
                . '<strong>' . money($due['amount']) . '</strong> tutarındaki aidat borcunuz ödenmemiştir.</p>'
                . '<p>Ortak giderlerin aksamaması için ödemenizi en kısa sürede yapmanızı önemle rica ederiz. '
                . 'Aksi halde yasal süreç başlatılacaktır.</p>'
                . '<p>Bu bir ihtar bildirimidir.</p>';
            $res = Mailer::send($r['user']['email'], $period . ' Aidat Borcu İhtarı', $body);
            $sent = $res['sent'] || $sent;
        }

        if (Sms::enabled() && !empty($r['user']['phone'])) {
            $sms = $r['unit']['label'] . ' ' . $period . ' aidat borcunuz ' . money($due['amount'])
                . ' odenmemistir. Lutfen en kisa surede odeyiniz.';
            $smsRes = Sms::send($r['user']['phone'], $sms);
            $sent = $smsRes['ok'] || $sent;
        }

        if ($sent) {
            App::store()->update('dues', $due['id'], ['notified' => true]);
        }
        return $sent;
    }

    public static function sendOverdueNotices(int $year, int $month): int
    {
        $store = App::store();
        $unpaid = $store->where('dues', fn ($d) => $d['year'] == $year && $d['month'] == $month && !$d['paid']);
        $count = 0;
        foreach ($unpaid as $due) {
            if (self::notifyOverdue($due)) {
                $count++;
            }
        }
        return $count;
    }

    public static function periodSummary(int $year, int $month): array
    {
        $store = App::store();
        $dues = $store->where('dues', fn ($d) => $d['year'] == $year && $d['month'] == $month);
        $total = array_sum(array_column($dues, 'amount'));
        $paid = array_sum(array_map(fn ($d) => $d['paid'] ? $d['amount'] : 0, $dues));
        return [
            'count' => count($dues),
            'paid_count' => count(array_filter($dues, fn ($d) => $d['paid'])),
            'total' => $total,
            'collected' => $paid,
            'outstanding' => $total - $paid,
        ];
    }
}
