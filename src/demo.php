<?php

use App\App;
use App\Auth;
use App\SiteService;
use App\DuesService;

function seedDemo(): void
{
    $store = App::store();

    SiteService::setup('Park Vadi Sitesi', 2, 4, 3, 1250);

    App::setConfig([
        'bank_name' => 'Ziraat Bankası',
        'bank_iban' => 'TR12 0001 0000 0000 0000 0000 01',
        'bank_holder' => 'Park Vadi Site Yönetimi',
        'contact_phone' => '0212 000 00 00',
        'contact_email' => 'yonetim@parkvadi.com',
    ]);

    $residents = [
        ['Ahmet Yılmaz', 'ahmet@parkvadi.com', 'owner', '0532 111 11 11'],
        ['Ayşe Demir', 'ayse@parkvadi.com', 'owner', '0532 222 22 22'],
        ['Mehmet Kaya', 'mehmet@parkvadi.com', 'tenant', '0532 333 33 33'],
        ['Fatma Şahin', 'fatma@parkvadi.com', 'owner', '0532 444 44 44'],
        ['Can Öztürk', 'can@parkvadi.com', 'tenant', '0532 555 55 55'],
        ['Elif Aydın', 'elif@parkvadi.com', 'owner', '0532 666 66 66'],
    ];
    $ids = [];
    foreach ($residents as [$name, $email, $role, $phone]) {
        if (!$store->first('users', fn ($u) => strtolower($u['email']) === $email)) {
            $u = $store->insert('users', [
                'name' => $name, 'email' => $email, 'password' => Auth::hash('1234'),
                'role' => $role, 'phone' => $phone, 'active' => true,
            ]);
            $ids[] = $u['id'];
        }
    }

    $units = SiteService::units();
    foreach ($units as $i => $unit) {
        if (isset($ids[$i % count($ids)])) {
            $patch = ['owner_id' => $ids[$i % count($ids)]];
            if ($i % 3 === 0 && isset($ids[($i + 1) % count($ids)])) {
                $patch['tenant_id'] = $ids[($i + 1) % count($ids)];
            }
            $store->update('units', $unit['id'], $patch);
        }
    }

    $now = new DateTime('first day of this month');
    for ($m = 0; $m < 3; $m++) {
        $y = (int) $now->format('Y');
        $mo = (int) $now->format('n');
        DuesService::generate($y, $mo);
        $now->modify('-1 month');
    }

    $dues = $store->all('dues');
    foreach ($dues as $i => $d) {
        if ($i % 3 !== 0) {
            $store->update('dues', $d['id'], [
                'paid' => true,
                'paid_at' => date('Y-m-d H:i:s'),
                'method' => $i % 2 ? 'Banka havalesi (dekont)' : 'Elden / nakit',
                'receipt_no' => date('Y') . '-' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
            ]);
        }
    }

    $expenses = [
        ['Asansör yıllık bakımı', 'Asansör', 3500, '-5 days'],
        ['Merdiven temizliği', 'Temizlik', 1800, '-8 days'],
        ['Bahçe peyzaj düzenlemesi', 'Bahçe', 2400, '-12 days'],
        ['Elektrik faturası (ortak alan)', 'Elektrik', 1650, '-15 days'],
        ['Güvenlik kamerası onarımı', 'Güvenlik', 950, '-20 days'],
        ['Su deposu temizliği', 'Su', 1200, '-25 days'],
    ];
    foreach ($expenses as [$title, $cat, $amount, $when]) {
        $store->insert('expenses', [
            'title' => $title, 'category' => $cat, 'amount' => $amount,
            'date' => date('Y-m-d', strtotime($when)), 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    $store->insert('announcements', [
        'title' => 'Aidat ödemeleri hakkında',
        'body' => "Değerli site sakinlerimiz,\n\nAylık aidatlarınızı her ayın 10'una kadar online ödeyebilir veya havale yapabilirsiniz. Katkılarınız için teşekkür ederiz.",
        'author' => 'Yönetici', 'created_at' => date('Y-m-d H:i:s'),
    ]);
    $store->insert('announcements', [
        'title' => 'Asansör bakımı yapılacaktır',
        'body' => 'Yarın 09:00-12:00 arası A blok asansörü periyodik bakım nedeniyle hizmet veremeyecektir. Anlayışınız için teşekkürler.',
        'author' => 'Yönetici', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
    ]);

    if (isset($ids[2])) {
        $store->insert('tickets', [
            'user_id' => $ids[2], 'user_name' => 'Mehmet Kaya', 'category' => 'Arıza',
            'subject' => 'Otopark kapısı açılmıyor', 'message' => 'Uzaktan kumanda ile otopark kapısı açılmıyor, kontrol edilebilir mi?',
            'status' => 'open', 'reply' => '', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'updated_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
        ]);
    }
    if (isset($ids[4])) {
        $store->insert('tickets', [
            'user_id' => $ids[4], 'user_name' => 'Can Öztürk', 'category' => 'Öneri',
            'subject' => 'Bahçeye bank konulması', 'message' => 'Çocuk parkının yanına birkaç bank konulması güzel olur.',
            'status' => 'progress', 'reply' => 'Talebiniz değerlendiriliyor, bütçe planlamasına alındı.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-3 days')), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    \App\Activity::log('setup', 'Demo verileri yüklendi');
}
