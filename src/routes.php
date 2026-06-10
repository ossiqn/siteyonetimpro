<?php

use App\App;
use App\Auth;
use App\View;
use App\SiteService;
use App\SiteManager;
use App\DuesService;
use App\ReportService;
use App\AnnouncementService;
use App\TicketService;
use App\Activity;
use App\Accrual;
use App\Sms;
use App\LeaseService;
use App\DecisionService;
use App\AssetService;
use App\BudgetService;
use App\Upload;
use App\Payment;
use App\Mailer;
use function App\redirect;
use function App\flash;
use function App\checkCsrf;
use function App\sendCsv;
use function App\monthName;
use function App\money;

$router->get('/login', function () {
    if (Auth::check()) {
        redirect('/');
    }
    View::render('auth/login', [], null);
});

$router->post('/login', function () {
    if (!checkCsrf()) {
        flash('Oturum doğrulaması başarısız, tekrar deneyin.', 'error');
        redirect('/login');
    }
    if (Auth::attempt($_POST['email'] ?? '', $_POST['password'] ?? '')) {
        Activity::log('login', 'Giriş yapıldı');
        redirect('/');
    }
    flash('E-posta veya şifre hatalı.', 'error');
    redirect('/login');
});

$router->get('/logout', function () {
    Auth::logout();
    redirect('/login');
});

$router->get('/', function () {
    Auth::require();
    if (!Auth::is('admin')) {
        redirect('/my');
    }
    if (!App::config('configured')) {
        redirect('/setup');
    }

    $store = App::store();
    $now = ['y' => (int) date('Y'), 'm' => (int) date('n')];
    $dueSummary = DuesService::periodSummary($now['y'], $now['m']);
    $report = ReportService::monthly($now['y'], $now['m']);

    $debtors = [];
    foreach ($store->where('dues', fn ($d) => $d['year'] == $now['y'] && $d['month'] == $now['m'] && !$d['paid']) as $d) {
        $unit = $store->find('units', $d['unit_id']);
        $rid = $unit['tenant_id'] ?? $unit['owner_id'] ?? null;
        $debtors[] = [
            'unit' => $unit['label'] ?? '-',
            'name' => SiteService::residentName($rid),
            'amount' => $d['amount'],
        ];
    }

    $tickets = TicketService::counts();

    View::render('dashboard', [
        'title' => 'Genel Bakış',
        'units' => $store->all('units'),
        'dueSummary' => $dueSummary,
        'report' => $report,
        'now' => $now,
        'users' => $store->all('users'),
        'debtors' => $debtors,
        'tickets' => $tickets,
    ]);
});

$router->get('/setup', function () {
    Auth::require('admin');
    View::render('site/setup', [
        'title' => 'Site Kurulumu',
        'config' => App::config('configured') ? [
            'site_name' => App::config('site_name'),
            'blocks' => App::config('blocks'),
            'floors' => App::config('floors'),
            'per_floor' => App::config('per_floor'),
            'default_due' => App::config('default_due'),
        ] : null,
    ]);
});

$router->post('/setup', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        flash('Doğrulama hatası.', 'error');
        redirect('/setup');
    }
    $name = trim($_POST['site_name'] ?? '');
    $blocks = max(1, (int) ($_POST['blocks'] ?? 1));
    $floors = max(1, (int) ($_POST['floors'] ?? 1));
    $perFloor = max(1, (int) ($_POST['per_floor'] ?? 1));
    $due = (float) str_replace(',', '.', $_POST['default_due'] ?? '0');

    if ($name === '') {
        flash('Site adı gerekli.', 'error');
        redirect('/setup');
    }
    if ($blocks * $floors * $perFloor > 5000) {
        flash('Toplam daire sayısı çok yüksek (max 5000).', 'error');
        redirect('/setup');
    }

    SiteService::setup($name, $blocks, $floors, $perFloor, $due);
    flash('Site kuruldu, ' . ($blocks * $floors * $perFloor) . ' daire oluşturuldu.');
    redirect('/units');
});

$router->get('/units', function () {
    Auth::require('admin');
    View::render('site/units', [
        'title' => 'Daireler',
        'units' => SiteService::units(),
        'users' => App::store()->all('users'),
    ]);
});

$router->post('/units/{id}/assign', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/units');
    }
    $ownerId = ($_POST['owner_id'] ?? '') !== '' ? (int) $_POST['owner_id'] : null;
    $tenantId = ($_POST['tenant_id'] ?? '') !== '' ? (int) $_POST['tenant_id'] : null;
    $due = (float) str_replace(',', '.', $_POST['due_amount'] ?? '0');
    App::store()->update('units', (int) $id, [
        'owner_id' => $ownerId,
        'tenant_id' => $tenantId,
        'due_amount' => $due,
    ]);
    flash('Daire güncellendi.');
    redirect('/units');
});

$router->get('/residents', function () {
    Auth::require('admin');
    View::render('site/residents', [
        'title' => 'Sakinler',
        'users' => App::store()->where('users', fn ($u) => $u['role'] !== 'admin'),
    ]);
});

$router->post('/residents', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/residents');
    }
    $name = trim($_POST['name'] ?? '');
    $email = trim(strtolower($_POST['email'] ?? ''));
    $role = in_array($_POST['role'] ?? '', ['owner', 'tenant'], true) ? $_POST['role'] : 'owner';
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 4) {
        flash('Ad, geçerli e-posta ve en az 4 karakter şifre gerekli.', 'error');
        redirect('/residents');
    }
    if (App::store()->first('users', fn ($u) => strtolower($u['email']) === $email)) {
        flash('Bu e-posta zaten kayıtlı.', 'error');
        redirect('/residents');
    }
    App::store()->insert('users', [
        'name' => $name,
        'email' => $email,
        'password' => Auth::hash($password),
        'role' => $role,
        'phone' => $phone,
        'active' => true,
    ]);
    flash('Sakin eklendi.');
    redirect('/residents');
});

$router->post('/residents/{id}/delete', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/residents');
    }
    $u = App::store()->find('users', (int) $id);
    if ($u && $u['role'] !== 'admin') {
        App::store()->delete('users', (int) $id);
        foreach (App::store()->all('units') as $unit) {
            $patch = [];
            if (($unit['owner_id'] ?? null) == $id) {
                $patch['owner_id'] = null;
            }
            if (($unit['tenant_id'] ?? null) == $id) {
                $patch['tenant_id'] = null;
            }
            if ($patch) {
                App::store()->update('units', $unit['id'], $patch);
            }
        }
        flash('Sakin silindi.');
    }
    redirect('/residents');
});

$router->get('/expenses', function () {
    Auth::require('admin');
    $expenses = App::store()->all('expenses');
    usort($expenses, fn ($a, $b) => strcmp($b['date'], $a['date']));
    View::render('expenses/index', [
        'title' => 'Giderler',
        'expenses' => $expenses,
        'total' => array_sum(array_column($expenses, 'amount')),
        'invoiceOn' => App::feature('invoice'),
    ]);
});

$router->post('/expenses', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/expenses');
    }
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '') ?: 'Diğer';
    $amount = (float) str_replace(',', '.', $_POST['amount'] ?? '0');
    $date = $_POST['date'] ?? date('Y-m-d');

    if ($title === '' || $amount <= 0) {
        flash('Açıklama ve geçerli tutar gerekli.', 'error');
        redirect('/expenses');
    }
    $invoiceFile = null;
    if (App::feature('invoice') && !empty($_FILES['invoice']['name'])) {
        $res = Upload::store($_FILES['invoice']);
        if (!$res['ok']) {
            flash($res['error'], 'error');
            redirect('/expenses');
        }
        $invoiceFile = $res['file'];
    }
    App::store()->insert('expenses', [
        'title' => $title,
        'category' => $category,
        'amount' => $amount,
        'date' => $date,
        'invoice_file' => $invoiceFile,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    Activity::log('expense', $title . ' · ' . money($amount));
    flash('Gider eklendi.');
    redirect('/expenses');
});

$router->post('/expenses/{id}/delete', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/expenses');
    }
    App::store()->delete('expenses', (int) $id);
    flash('Gider silindi.');
    redirect('/expenses');
});

$router->get('/dues', function () {
    Auth::require('admin');
    $year = (int) ($_GET['year'] ?? date('Y'));
    $month = (int) ($_GET['month'] ?? date('n'));

    $store = App::store();
    $dues = $store->where('dues', fn ($d) => $d['year'] == $year && $d['month'] == $month);
    $byUnit = [];
    foreach ($dues as $d) {
        $byUnit[$d['unit_id']] = $d;
    }

    View::render('dues/index', [
        'title' => 'Aidatlar',
        'year' => $year,
        'month' => $month,
        'units' => SiteService::units(),
        'byUnit' => $byUnit,
        'summary' => DuesService::periodSummary($year, $month),
    ]);
});

$router->post('/dues/generate', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/dues');
    }
    $year = (int) ($_POST['year'] ?? date('Y'));
    $month = (int) ($_POST['month'] ?? date('n'));
    $n = DuesService::generate($year, $month);
    flash($n > 0 ? "$n daire için aidat tahakkuk ettirildi." : 'Bu dönem için aidatlar zaten oluşturulmuş.');
    redirect("/dues?year=$year&month=$month");
});

$router->post('/dues/{id}/pay', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/dues');
    }
    DuesService::markPaid((int) $id);
    $d = App::store()->find('dues', (int) $id);
    Activity::log('payment', 'Ödeme işaretlendi: ' . money($d['amount']));
    flash('Ödeme işaretlendi ve teşekkür e-postası gönderildi.');
    redirect("/dues?year={$d['year']}&month={$d['month']}");
});

$router->post('/dues/{id}/unpay', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/dues');
    }
    $d = App::store()->find('dues', (int) $id);
    DuesService::markUnpaid((int) $id);
    flash('Ödeme geri alındı.');
    redirect("/dues?year={$d['year']}&month={$d['month']}");
});

$router->post('/dues/{id}/notify', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/dues');
    }
    $d = App::store()->find('dues', (int) $id);
    $ok = DuesService::notifyOverdue($d);
    flash($ok ? 'İhtar e-postası gönderildi.' : 'E-posta gönderilemedi (sakin veya e-posta tanımlı değil).', $ok ? 'success' : 'error');
    redirect("/dues?year={$d['year']}&month={$d['month']}");
});

$router->post('/dues/notify-all', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/dues');
    }
    $year = (int) ($_POST['year'] ?? date('Y'));
    $month = (int) ($_POST['month'] ?? date('n'));
    $n = DuesService::sendOverdueNotices($year, $month);
    flash("$n borçluya ihtar e-postası gönderildi.");
    redirect("/dues?year=$year&month=$month");
});

$router->get('/reports', function () {
    Auth::require('admin');
    $year = (int) ($_GET['year'] ?? date('Y'));
    $month = (int) ($_GET['month'] ?? date('n'));
    View::render('reports/monthly', [
        'title' => 'Aylık Rapor',
        'year' => $year,
        'month' => $month,
        'report' => ReportService::monthly($year, $month),
        'trend' => ReportService::yearTrend($year),
    ]);
});

$router->get('/my', function () {
    Auth::require('owner', 'tenant');
    $store = App::store();
    $uid = Auth::user()['id'];
    $myUnits = $store->where('units', fn ($u) => ($u['owner_id'] ?? null) == $uid || ($u['tenant_id'] ?? null) == $uid);
    $unitIds = array_column($myUnits, 'id');
    $myDues = $store->where('dues', fn ($d) => in_array($d['unit_id'], $unitIds, true));
    usort($myDues, fn ($a, $b) => [$b['year'], $b['month']] <=> [$a['year'], $a['month']]);
    $debt = array_sum(array_map(fn ($d) => $d['paid'] ? 0 : (float) $d['amount'], $myDues));
    $rent = LeaseService::enabled() ? LeaseService::forTenant($uid) : ['leases' => [], 'payments' => []];
    View::render('dues/mine', [
        'title' => 'Aidatlarım',
        'units' => $myUnits,
        'dues' => $myDues,
        'debt' => $debt,
        'paidCount' => count(array_filter($myDues, fn ($d) => $d['paid'])),
        'totalCount' => count($myDues),
        'payEnabled' => Payment::enabled(),
        'simulation' => Payment::simulation(),
        'bank' => [
            'name' => App::config('bank_name'),
            'iban' => App::config('bank_iban'),
            'holder' => App::config('bank_holder'),
        ],
        'rent' => $rent,
    ]);
});

$router->get('/mail-log', function () {
    Auth::require('admin');
    $log = App::store()->all('mail_log');
    usort($log, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));
    View::render('reports/maillog', [
        'title' => 'E-posta Kayıtları',
        'log' => $log,
    ]);
});

$router->get('/settings', function () {
    Auth::require('admin');
    View::render('site/settings', [
        'title' => 'Ayarlar',
        's' => [
            'smtp_enabled' => App::config('smtp_enabled'),
            'smtp_host' => App::config('smtp_host'),
            'smtp_port' => App::config('smtp_port', 587),
            'smtp_secure' => App::config('smtp_secure', 'tls'),
            'smtp_user' => App::config('smtp_user'),
            'smtp_pass' => App::config('smtp_pass'),
            'mail_from' => App::config('mail_from'),
            'mail_from_name' => App::config('mail_from_name'),
            'paytr_enabled' => App::config('paytr_enabled'),
            'paytr_merchant_id' => App::config('paytr_merchant_id'),
            'paytr_key' => App::config('paytr_key'),
            'paytr_salt' => App::config('paytr_salt'),
            'paytr_test_mode' => App::config('paytr_test_mode'),
            'bank_name' => App::config('bank_name'),
            'bank_iban' => App::config('bank_iban'),
            'bank_holder' => App::config('bank_holder'),
            'contact_phone' => App::config('contact_phone'),
            'contact_email' => App::config('contact_email'),
            'feature_auto_accrual' => App::feature('auto_accrual'),
            'feature_sms' => App::feature('sms'),
            'feature_invoice' => App::feature('invoice'),
            'feature_multisite' => App::feature('multisite'),
            'feature_rent' => App::feature('rent'),
            'feature_decisions' => App::feature('decisions'),
            'feature_assets' => App::feature('assets'),
            'feature_budget' => App::feature('budget'),
            'accrual_day' => App::config('accrual_day', 1),
            'sms_provider' => App::config('sms_provider', 'netgsm'),
            'sms_user' => App::config('sms_user'),
            'sms_pass' => App::config('sms_pass'),
            'sms_header' => App::config('sms_header'),
        ],
        'simulation' => Payment::simulation(),
        'smsEnabled' => App::feature('sms'),
    ]);
});

$router->post('/settings/payment', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/settings');
    }
    App::setConfig([
        'paytr_enabled' => isset($_POST['paytr_enabled']),
        'paytr_merchant_id' => trim($_POST['paytr_merchant_id'] ?? ''),
        'paytr_key' => trim($_POST['paytr_key'] ?? ''),
        'paytr_salt' => trim($_POST['paytr_salt'] ?? ''),
        'paytr_test_mode' => isset($_POST['paytr_test_mode']),
    ]);
    flash('Ödeme ayarları kaydedildi.');
    redirect('/settings');
});

$router->post('/settings/bank', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/settings');
    }
    App::setConfig([
        'bank_name' => trim($_POST['bank_name'] ?? ''),
        'bank_iban' => trim($_POST['bank_iban'] ?? ''),
        'bank_holder' => trim($_POST['bank_holder'] ?? ''),
        'contact_phone' => trim($_POST['contact_phone'] ?? ''),
        'contact_email' => trim($_POST['contact_email'] ?? ''),
    ]);
    flash('Banka ve iletişim bilgileri kaydedildi.');
    redirect('/settings');
});

$router->post('/settings', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/settings');
    }
    App::setConfig([
        'smtp_enabled' => isset($_POST['smtp_enabled']),
        'smtp_host' => trim($_POST['smtp_host'] ?? ''),
        'smtp_port' => (int) ($_POST['smtp_port'] ?? 587),
        'smtp_secure' => in_array($_POST['smtp_secure'] ?? '', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_secure'] : 'tls',
        'smtp_user' => trim($_POST['smtp_user'] ?? ''),
        'smtp_pass' => $_POST['smtp_pass'] ?? '',
        'mail_from' => trim($_POST['mail_from'] ?? ''),
        'mail_from_name' => trim($_POST['mail_from_name'] ?? ''),
    ]);
    flash('E-posta ayarları kaydedildi.');
    redirect('/settings');
});

$router->post('/settings/test', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/settings');
    }
    $to = trim($_POST['test_email'] ?? '');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        flash('Geçerli bir test e-posta adresi girin.', 'error');
        redirect('/settings');
    }
    $res = Mailer::test($to);
    if ($res['sent']) {
        flash('Test e-postası başarıyla gönderildi: ' . $to);
    } else {
        flash('Gönderilemedi: ' . ($res['error'] ?? 'bilinmeyen hata'), 'error');
    }
    redirect('/settings');
});

$router->get('/announcements', function () {
    Auth::require();
    View::render('announcements/index', [
        'title' => 'Duyurular',
        'items' => AnnouncementService::all(),
        'isAdmin' => Auth::is('admin'),
    ]);
});

$router->post('/announcements', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/announcements');
    }
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    if ($title === '' || $body === '') {
        flash('Başlık ve içerik gerekli.', 'error');
        redirect('/announcements');
    }
    $a = AnnouncementService::create($title, $body, Auth::user()['name']);
    if (isset($_POST['notify'])) {
        $n = AnnouncementService::broadcast($a);
        flash("Duyuru yayınlandı ve $n sakine e-posta gönderildi.");
    } else {
        flash('Duyuru yayınlandı.');
    }
    redirect('/announcements');
});

$router->post('/announcements/{id}/delete', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/announcements');
    }
    AnnouncementService::remove((int) $id);
    flash('Duyuru silindi.');
    redirect('/announcements');
});

$router->get('/tickets', function () {
    Auth::require();
    if (Auth::is('admin')) {
        View::render('tickets/admin', [
            'title' => 'Talepler',
            'tickets' => TicketService::allSorted(),
            'counts' => TicketService::counts(),
            'statuses' => TicketService::STATUSES,
        ]);
    } else {
        View::render('tickets/index', [
            'title' => 'Taleplerim',
            'tickets' => TicketService::forUser(Auth::user()['id']),
            'categories' => TicketService::CATEGORIES,
            'statuses' => TicketService::STATUSES,
        ]);
    }
});

$router->post('/tickets', function () {
    Auth::require('owner', 'tenant');
    if (!checkCsrf()) {
        redirect('/tickets');
    }
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $category = $_POST['category'] ?? 'Diğer';
    if ($subject === '' || $message === '') {
        flash('Konu ve açıklama gerekli.', 'error');
        redirect('/tickets');
    }
    TicketService::create(Auth::user()['id'], Auth::user()['name'], $category, $subject, $message);
    flash('Talebiniz alındı. En kısa sürede dönüş yapılacaktır.');
    redirect('/tickets');
});

$router->post('/tickets/{id}/update', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/tickets');
    }
    TicketService::update((int) $id, $_POST['status'] ?? 'open', trim($_POST['reply'] ?? ''));
    flash('Talep güncellendi ve sakine bildirildi.');
    redirect('/tickets');
});

$router->get('/profile', function () {
    Auth::require();
    View::render('profile', ['title' => 'Profilim', 'me' => Auth::user()]);
});

$router->post('/profile', function () {
    Auth::require();
    if (!checkCsrf()) {
        redirect('/profile');
    }
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($name === '') {
        flash('Ad boş olamaz.', 'error');
        redirect('/profile');
    }
    Auth::updateProfile(Auth::user()['id'], ['name' => $name, 'phone' => $phone]);
    flash('Profil güncellendi.');
    redirect('/profile');
});

$router->post('/profile/password', function () {
    Auth::require();
    if (!checkCsrf()) {
        redirect('/profile');
    }
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    if (!Auth::verifyCurrent(Auth::user()['id'], $current)) {
        flash('Mevcut şifre hatalı.', 'error');
        redirect('/profile');
    }
    if (strlen($new) < 4) {
        flash('Yeni şifre en az 4 karakter olmalı.', 'error');
        redirect('/profile');
    }
    Auth::updateProfile(Auth::user()['id'], ['password' => Auth::hash($new)]);
    flash('Şifreniz güncellendi.');
    redirect('/profile');
});

$router->get('/export/dues', function () {
    Auth::require('admin');
    $year = (int) ($_GET['year'] ?? date('Y'));
    $month = (int) ($_GET['month'] ?? date('n'));
    $store = App::store();
    $dues = $store->where('dues', fn ($d) => $d['year'] == $year && $d['month'] == $month);
    $rows = [];
    foreach ($dues as $d) {
        $unit = $store->find('units', $d['unit_id']);
        $rows[] = [
            $unit['label'] ?? '-',
            monthName($d['month']) . ' ' . $d['year'],
            number_format((float) $d['amount'], 2, ',', '.'),
            $d['paid'] ? 'Ödendi' : 'Ödenmedi',
            $d['paid_at'] ?? '',
        ];
    }
    sendCsv("aidatlar-$year-$month.csv", ['Daire', 'Dönem', 'Tutar', 'Durum', 'Ödeme Tarihi'], $rows);
});

$router->get('/export/expenses', function () {
    Auth::require('admin');
    $expenses = App::store()->all('expenses');
    usort($expenses, fn ($a, $b) => strcmp($b['date'], $a['date']));
    $rows = array_map(fn ($e) => [
        $e['date'],
        $e['title'],
        $e['category'],
        number_format((float) $e['amount'], 2, ',', '.'),
    ], $expenses);
    sendCsv('giderler.csv', ['Tarih', 'Açıklama', 'Kategori', 'Tutar'], $rows);
});

$router->get('/receipt/{id}', function ($id) {
    Auth::require();
    $store = App::store();
    $due = $store->find('dues', (int) $id);
    if (!$due || !$due['paid']) {
        http_response_code(404);
        echo 'Makbuz bulunamadı.';
        return;
    }
    $unit = $store->find('units', $due['unit_id']);
    if (!Auth::is('admin')) {
        $uid = Auth::user()['id'];
        if (($unit['owner_id'] ?? null) != $uid && ($unit['tenant_id'] ?? null) != $uid) {
            http_response_code(403);
            echo 'Yetkiniz yok.';
            return;
        }
    }
    $rid = $unit['tenant_id'] ?? $unit['owner_id'] ?? null;
    View::render('receipt', [
        'due' => $due,
        'unit' => $unit,
        'payer' => SiteService::residentName($rid),
    ], null);
});

$router->post('/dues/{id}/upload', function ($id) {
    Auth::require('owner', 'tenant');
    if (!checkCsrf()) {
        redirect('/my');
    }
    $store = App::store();
    $due = $store->find('dues', (int) $id);
    if (!$due) {
        redirect('/my');
    }
    $unit = $store->find('units', $due['unit_id']);
    $uid = Auth::user()['id'];
    if (($unit['owner_id'] ?? null) != $uid && ($unit['tenant_id'] ?? null) != $uid) {
        http_response_code(403);
        echo 'Yetkiniz yok.';
        return;
    }
    $res = Upload::store($_FILES['receipt'] ?? []);
    if (!$res['ok']) {
        flash($res['error'], 'error');
        redirect('/my');
    }
    $store->update('dues', (int) $id, [
        'receipt_file' => $res['file'],
        'receipt_status' => 'pending',
    ]);
    Activity::log('receipt_upload', $unit['label'] . ' için dekont yüklendi');
    $admin = App::config('mail_from');
    if ($admin) {
        Mailer::send($admin, 'Yeni Dekont Yüklendi', '<p><strong>' . \App\e(Auth::user()['name']) . '</strong> ' . \App\e($unit['label']) . ' için dekont yükledi. Onay bekliyor.</p>');
    }
    flash('Dekont yüklendi, yönetici onayı bekleniyor.');
    redirect('/my');
});

$router->get('/file/{name}', function ($name) {
    Auth::require();
    $path = Upload::path($name);
    if (!$path) {
        http_response_code(404);
        echo 'Dosya bulunamadı.';
        return;
    }
    if (!Auth::is('admin')) {
        $store = App::store();
        $uid = Auth::user()['id'];
        $owns = $store->first('dues', function ($d) use ($name, $uid, $store) {
            if (($d['receipt_file'] ?? '') !== $name) {
                return false;
            }
            $unit = $store->find('units', $d['unit_id']);
            return $unit && (($unit['owner_id'] ?? null) == $uid || ($unit['tenant_id'] ?? null) == $uid);
        });
        if (!$owns) {
            http_response_code(403);
            echo 'Yetkiniz yok.';
            return;
        }
    }
    header('Content-Type: ' . Upload::mimeOf($name));
    header('Content-Disposition: inline; filename="' . basename($name) . '"');
    header('Cache-Control: private, max-age=0');
    readfile($path);
});

$router->get('/receipts', function () {
    Auth::require('admin');
    $store = App::store();
    $pending = $store->where('dues', fn ($d) => !empty($d['receipt_file']) && ($d['receipt_status'] ?? '') === 'pending');
    usort($pending, fn ($a, $b) => [$b['year'], $b['month']] <=> [$a['year'], $a['month']]);
    View::render('dues/receipts', [
        'title' => 'Dekont Onayları',
        'items' => $pending,
    ]);
});

$router->post('/receipts/{id}/approve', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/receipts');
    }
    $store = App::store();
    $due = $store->find('dues', (int) $id);
    if ($due) {
        $store->update('dues', (int) $id, ['receipt_status' => 'approved']);
        DuesService::markPaid((int) $id, 'Banka havalesi (dekont)');
        $unit = $store->find('units', $due['unit_id']);
        Activity::log('receipt_approve', ($unit['label'] ?? '') . ' dekontu onaylandı');
        flash('Dekont onaylandı, aidat ödendi olarak işaretlendi.');
    }
    redirect('/receipts');
});

$router->post('/receipts/{id}/reject', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/receipts');
    }
    App::store()->update('dues', (int) $id, ['receipt_status' => 'rejected']);
    flash('Dekont reddedildi.');
    redirect('/receipts');
});

$router->post('/pay/{id}', function ($id) {
    Auth::require('owner', 'tenant');
    if (!checkCsrf()) {
        redirect('/my');
    }
    $store = App::store();
    $due = $store->find('dues', (int) $id);
    if (!$due || $due['paid']) {
        redirect('/my');
    }
    $unit = $store->find('units', $due['unit_id']);
    $uid = Auth::user()['id'];
    if (($unit['owner_id'] ?? null) != $uid && ($unit['tenant_id'] ?? null) != $uid) {
        http_response_code(403);
        echo 'Yetkiniz yok.';
        return;
    }

    if (Payment::simulation()) {
        Payment::simulatePay((int) $id, $uid);
        flash('Ödemeniz alındı (simülasyon modu). Makbuzunuzu görüntüleyebilirsiniz.');
        redirect('/my');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $res = Payment::startToken($due, Auth::user(), $baseUrl);
    if (!$res['ok']) {
        flash('Ödeme başlatılamadı: ' . $res['error'], 'error');
        redirect('/my');
    }
    View::render('payment/checkout', [
        'title' => 'Ödeme',
        'token' => $res['token'],
    ]);
});

$router->post('/payment/callback', function () {
    if (Payment::verifyCallback($_POST)) {
        echo 'OK';
    } else {
        http_response_code(400);
        echo 'PAYTR notification failed';
    }
});

$router->get('/payment/result', function () {
    Auth::require();
    $ok = ($_GET['status'] ?? '') === 'ok';
    flash($ok ? 'Ödemeniz başarıyla alındı.' : 'Ödeme tamamlanamadı veya iptal edildi.', $ok ? 'success' : 'error');
    redirect('/my');
});

$router->get('/activity', function () {
    Auth::require('admin');
    View::render('activity', [
        'title' => 'İşlem Geçmişi',
        'items' => Activity::recent(100),
    ]);
});

$router->post('/demo', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/');
    }
    require __DIR__ . '/demo.php';
    seedDemo();
    flash('Demo verileri yüklendi. Örnek site, sakinler, aidat ve giderler hazır.');
    redirect('/');
});

$router->post('/settings/features', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/settings');
    }
    App::setConfig([
        'feature_auto_accrual' => isset($_POST['feature_auto_accrual']),
        'feature_sms' => isset($_POST['feature_sms']),
        'feature_invoice' => isset($_POST['feature_invoice']),
        'feature_multisite' => isset($_POST['feature_multisite']),
        'feature_rent' => isset($_POST['feature_rent']),
        'feature_decisions' => isset($_POST['feature_decisions']),
        'feature_assets' => isset($_POST['feature_assets']),
        'feature_budget' => isset($_POST['feature_budget']),
        'accrual_day' => max(1, min(28, (int) ($_POST['accrual_day'] ?? 1))),
    ]);
    if (!App::config('cron_token')) {
        App::setConfig(['cron_token' => bin2hex(random_bytes(16))]);
    }
    if (App::multiSite()) {
        SiteManager::ensureDefault();
    }
    flash('Modül ayarları güncellendi.');
    redirect('/settings');
});

$router->post('/settings/sms', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/settings');
    }
    App::setConfig([
        'sms_provider' => in_array($_POST['sms_provider'] ?? '', ['netgsm', 'iletimerkezi'], true) ? $_POST['sms_provider'] : 'netgsm',
        'sms_user' => trim($_POST['sms_user'] ?? ''),
        'sms_pass' => $_POST['sms_pass'] ?? '',
        'sms_header' => trim($_POST['sms_header'] ?? ''),
    ]);
    flash('SMS ayarları kaydedildi.');
    redirect('/settings');
});

$router->post('/settings/sms-test', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/settings');
    }
    $phone = trim($_POST['test_phone'] ?? '');
    $res = Sms::send($phone, 'Test mesaji: SMS ayarlariniz calisiyor.');
    flash($res['ok'] ? 'Test SMS gönderildi: ' . $phone : 'SMS gönderilemedi: ' . ($res['error'] ?? ''), $res['ok'] ? 'success' : 'error');
    redirect('/settings');
});

$router->get('/accruals', function () {
    Auth::require('admin');
    if (!Accrual::enabled()) {
        redirect('/settings');
    }
    View::render('accruals', [
        'title' => 'Otomatik Tahakkuk',
        'history' => Accrual::history(),
        'lastRun' => App::config('accrual_last_run'),
        'day' => App::config('accrual_day', 1),
        'cronToken' => App::config('cron_token'),
    ]);
});

$router->post('/accruals/run', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/accruals');
    }
    $res = Accrual::runForCurrentSite('manuel');
    flash($res['ran'] ? $res['created'] . ' daire için tahakkuk yapıldı.' : ($res['reason'] ?? 'İşlem yapılmadı.'), $res['ran'] ? 'success' : 'error');
    redirect('/accruals');
});

$router->get('/cron/accrual', function () {
    $token = App::config('cron_token');
    if (!$token || ($_GET['token'] ?? '') !== $token) {
        http_response_code(403);
        echo 'Gecersiz token';
        return;
    }
    if (!Accrual::enabled()) {
        echo 'Otomatik tahakkuk kapali';
        return;
    }
    $total = 0;
    if (App::multiSite()) {
        foreach (App::store()->raw('sites') as $site) {
            App::setCurrentSite((int) $site['id']);
            $r = Accrual::runForCurrentSite('cron');
            $total += $r['created'] ?? 0;
        }
    } else {
        $r = Accrual::runForCurrentSite('cron');
        $total += $r['created'] ?? 0;
    }
    echo 'OK: ' . $total . ' tahakkuk';
});

$router->post('/sites/switch', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/');
    }
    App::setCurrentSite((int) ($_POST['site_id'] ?? 0));
    redirect('/');
});

$router->post('/sites', function () {
    Auth::require('admin');
    if (!checkCsrf() || !App::multiSite()) {
        redirect('/');
    }
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $site = SiteManager::create($name);
        App::setCurrentSite((int) $site['id']);
        Activity::log('setup', 'Yeni site eklendi: ' . $name);
        flash('Yeni site eklendi ve aktif edildi. Daireleri kurabilirsiniz.');
        redirect('/setup');
    }
    redirect('/');
});

$router->get('/leases', function () {
    Auth::require('admin');
    if (!LeaseService::enabled()) {
        redirect('/settings');
    }
    $year = (int) ($_GET['year'] ?? date('Y'));
    $month = (int) ($_GET['month'] ?? date('n'));
    View::render('leases/index', [
        'title' => 'Kira Takibi',
        'leases' => LeaseService::all(),
        'units' => SiteService::units(),
        'residents' => App::store()->where('users', fn ($u) => $u['role'] !== 'admin'),
        'payments' => LeaseService::payments($year, $month),
        'summary' => LeaseService::summary($year, $month),
        'year' => $year,
        'month' => $month,
    ]);
});

$router->post('/leases', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/leases');
    }
    if (trim($_POST['unit_id'] ?? '') === '' || (float) str_replace(',', '.', $_POST['amount'] ?? '0') <= 0) {
        flash('Daire ve geçerli kira tutarı gerekli.', 'error');
        redirect('/leases');
    }
    LeaseService::create($_POST);
    Activity::log('dues', 'Kira sözleşmesi eklendi');
    flash('Kira sözleşmesi oluşturuldu.');
    redirect('/leases');
});

$router->post('/leases/{id}/end', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/leases');
    }
    LeaseService::end((int) $id);
    flash('Sözleşme sonlandırıldı.');
    redirect('/leases');
});

$router->post('/leases/{id}/delete', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/leases');
    }
    LeaseService::remove((int) $id);
    flash('Sözleşme ve kayıtları silindi.');
    redirect('/leases');
});

$router->post('/leases/generate', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/leases');
    }
    $year = (int) ($_POST['year'] ?? date('Y'));
    $month = (int) ($_POST['month'] ?? date('n'));
    $n = LeaseService::generate($year, $month);
    flash($n > 0 ? "$n kira tahakkuku oluşturuldu." : 'Bu dönem zaten oluşturulmuş.');
    redirect("/leases?year=$year&month=$month");
});

$router->post('/lease-payments/{id}/pay', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/leases');
    }
    LeaseService::markPaid((int) $id, true);
    $p = App::store()->find('lease_payments', (int) $id);
    Activity::log('payment', 'Kira ödemesi alındı: ' . money($p['amount']));
    flash('Kira ödemesi işaretlendi.');
    redirect("/leases?year={$p['year']}&month={$p['month']}");
});

$router->post('/lease-payments/{id}/unpay', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/leases');
    }
    $p = App::store()->find('lease_payments', (int) $id);
    LeaseService::markPaid((int) $id, false);
    flash('Kira ödemesi geri alındı.');
    redirect("/leases?year={$p['year']}&month={$p['month']}");
});

$router->get('/decisions', function () {
    Auth::require();
    if (!DecisionService::enabled()) {
        redirect(Auth::is('admin') ? '/settings' : '/my');
    }
    View::render('decisions/index', [
        'title' => 'Karar Defteri',
        'items' => DecisionService::all(),
        'isAdmin' => Auth::is('admin'),
    ]);
});

$router->post('/decisions', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/decisions');
    }
    if (trim($_POST['title'] ?? '') === '') {
        flash('Başlık gerekli.', 'error');
        redirect('/decisions');
    }
    DecisionService::create($_POST, Auth::user()['name']);
    Activity::log('announcement', 'Karar/tutanak eklendi');
    flash('Karar kaydedildi.');
    redirect('/decisions');
});

$router->post('/decisions/{id}/delete', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/decisions');
    }
    DecisionService::remove((int) $id);
    flash('Karar silindi.');
    redirect('/decisions');
});

$router->get('/decisions/{id}/print', function ($id) {
    Auth::require();
    $d = App::store()->find('decisions', (int) $id);
    if (!$d || !DecisionService::enabled()) {
        http_response_code(404);
        echo 'Bulunamadı.';
        return;
    }
    View::render('decisions/print', ['d' => $d], null);
});

$router->get('/assets', function () {
    Auth::require('admin');
    if (!AssetService::enabled()) {
        redirect('/settings');
    }
    View::render('assets/index', [
        'title' => 'Demirbaş / Depo',
        'items' => AssetService::all(),
        'totals' => AssetService::totals(),
        'categories' => AssetService::CATEGORIES,
        'statuses' => AssetService::STATUSES,
    ]);
});

$router->post('/assets', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/assets');
    }
    if (trim($_POST['name'] ?? '') === '') {
        flash('Demirbaş adı gerekli.', 'error');
        redirect('/assets');
    }
    AssetService::create($_POST);
    flash('Demirbaş eklendi.');
    redirect('/assets');
});

$router->post('/assets/{id}/update', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/assets');
    }
    AssetService::update((int) $id, $_POST);
    flash('Demirbaş güncellendi.');
    redirect('/assets');
});

$router->post('/assets/{id}/delete', function ($id) {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/assets');
    }
    AssetService::remove((int) $id);
    flash('Demirbaş silindi.');
    redirect('/assets');
});

$router->get('/budget', function () {
    Auth::require('admin');
    if (!BudgetService::enabled()) {
        redirect('/settings');
    }
    $year = (int) ($_GET['year'] ?? date('Y'));
    View::render('budget/index', [
        'title' => 'Bütçe Planlama',
        'year' => $year,
        'planned' => BudgetService::forYear($year),
        'comparison' => BudgetService::comparison($year),
        'categories' => BudgetService::categories(),
    ]);
});

$router->post('/budget', function () {
    Auth::require('admin');
    if (!checkCsrf()) {
        redirect('/budget');
    }
    $year = (int) ($_POST['year'] ?? date('Y'));
    BudgetService::save($year, $_POST['items'] ?? []);
    flash('Bütçe kaydedildi.');
    redirect("/budget?year=$year");
});
