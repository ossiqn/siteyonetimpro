<?php use function App\e; use App\Auth; use App\Icon; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#161a22">
<title><?= e($title ?? 'Yönetim') ?> · <?= e(\App\App::config('site_name', 'Site Yönetimi')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/app.css">
<script>(function(){var t=localStorage.getItem('theme');if(t==='dark')document.documentElement.setAttribute('data-theme','dark');})();</script>
</head>
<body>
<div class="scrim" onclick="document.body.classList.remove('nav-open')"></div>
<div class="app">
<?php
$openTickets = 0;
$pendingReceipts = 0;
if (Auth::is('admin')) {
    $openTickets = count(\App\App::store()->where('tickets', fn ($t) => ($t['status'] ?? '') !== 'closed'));
    $pendingReceipts = count(\App\App::store()->where('dues', fn ($d) => !empty($d['receipt_file']) && ($d['receipt_status'] ?? '') === 'pending'));
}
$nav = Auth::is('admin') ? [
    ['/', 'Genel Bakış', 'dashboard', 0],
    ['/units', 'Daireler', 'building', 0],
    ['/residents', 'Sakinler', 'users', 0],
    ['/dues', 'Aidatlar', 'wallet', 0],
    ['/receipts', 'Dekontlar', 'upload', $pendingReceipts],
    ['/expenses', 'Giderler', 'receipt', 0],
    ['/announcements', 'Duyurular', 'megaphone', 0],
    ['/tickets', 'Talepler', 'ticket', $openTickets],
    ['/reports', 'Raporlar', 'chart', 0],
    ['/activity', 'İşlem Geçmişi', 'history', 0],
    ['/mail-log', 'E-posta Kayıtları', 'mail', 0],
    ['/settings', 'Ayarlar', 'settings', 0],
    ['/profile', 'Profilim', 'user', 0],
] : [
    ['/my', 'Aidatlarım', 'wallet', 0],
    ['/announcements', 'Duyurular', 'megaphone', 0],
    ['/tickets', 'Taleplerim', 'ticket', 0],
    ['/profile', 'Profilim', 'user', 0],
];
if (Auth::is('admin') && \App\App::feature('auto_accrual')) {
    array_splice($nav, 4, 0, [['/accruals', 'Oto. Tahakkuk', 'repeat', 0]]);
}
if (Auth::is('admin')) {
    $extra = [];
    if (\App\App::feature('rent')) {
        $extra[] = ['/leases', 'Kira Takibi', 'key', 0];
    }
    if (\App\App::feature('budget')) {
        $extra[] = ['/budget', 'Bütçe', 'target', 0];
    }
    if (\App\App::feature('assets')) {
        $extra[] = ['/assets', 'Demirbaş', 'box', 0];
    }
    if (\App\App::feature('decisions')) {
        $extra[] = ['/decisions', 'Karar Defteri', 'book', 0];
    }
    if ($extra) {
        $pos = array_search('/reports', array_column($nav, 0), true);
        $pos = $pos === false ? count($nav) : $pos;
        array_splice($nav, $pos, 0, $extra);
    }
} elseif (\App\App::feature('decisions')) {
    array_splice($nav, 2, 0, [['/decisions', 'Karar Defteri', 'book', 0]]);
}
$current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$current = rtrim($current, '/') ?: '/';
$roleLabel = ['admin' => 'Yönetici', 'owner' => 'Mal Sahibi', 'tenant' => 'Kiracı'][$user['role'] ?? ''] ?? '';
$sites = (Auth::is('admin') && \App\App::multiSite()) ? \App\SiteManager::all() : [];
$activeSite = \App\SiteManager::current();
?>
<aside class="sidebar">
  <div class="brand">
    <div class="brand-mark"><?= Icon::svg('building', 'ico') ?></div>
    <div>
      <div class="brand-name"><?= e(\App\App::config('site_name', 'Site Yönetimi')) ?></div>
      <div class="brand-sub">Yönetim Paneli</div>
    </div>
  </div>
  <nav class="nav">
    <?php foreach ($nav as [$href, $label, $icon, $badge]): ?>
    <a href="<?= $href ?>" class="nav-item <?= $current === $href ? 'active' : '' ?>">
      <?= Icon::svg($icon, 'ico') ?><span><?= e($label) ?></span>
      <?php if ($badge > 0): ?><span class="nav-badge"><?= $badge ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">
    <div class="user-chip">
      <div class="user-avatar"><?= e(mb_strtoupper(mb_substr($user['name'] ?? '?', 0, 1))) ?></div>
      <div>
        <div class="user-name"><?= e($user['name'] ?? '') ?></div>
        <div class="user-role"><?= e($roleLabel) ?></div>
      </div>
    </div>
    <a href="/logout" class="nav-item"><?= Icon::svg('logout', 'ico') ?><span>Çıkış Yap</span></a>
  </div>
</aside>
<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="document.body.classList.toggle('nav-open')" aria-label="Menü"><?= Icon::svg('menu', 'ico-lg') ?></button>
    <h1><?= e($title ?? '') ?></h1>
    <?= $topbarRight ?? '' ?>
    <?php if ($sites): ?>
    <form method="post" action="/sites/switch" class="site-switch">
      <input type="hidden" name="csrf" value="<?= \App\csrf() ?>">
      <?= Icon::svg('layers', 'ico-sm') ?>
      <select name="site_id" class="input" onchange="this.form.submit()" style="width:auto; padding:7px 10px">
        <?php foreach ($sites as $st): ?>
        <option value="<?= $st['id'] ?>" <?= ($activeSite['id'] ?? 0) == $st['id'] ? 'selected' : '' ?>><?= e($st['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <?php endif; ?>
    <button class="icon-btn" onclick="toggleTheme()" aria-label="Tema" title="Tema değiştir">
      <?= Icon::svg('sun', 'ico') ?>
    </button>
  </header>
  <div class="content">
    <?php if ($flash): ?>
    <div class="flash <?= $flash['type'] === 'error' ? 'error' : 'success' ?>">
      <?= Icon::svg($flash['type'] === 'error' ? 'alert' : 'check', 'ico-sm') ?>
      <span><?= e($flash['msg']) ?></span>
    </div>
    <?php endif; ?>
    <?= $content ?>
  </div>
</main>
</div>
<script>
function toggleTheme(){
  var d=document.documentElement;
  if(d.getAttribute('data-theme')==='dark'){d.removeAttribute('data-theme');localStorage.setItem('theme','light');}
  else{d.setAttribute('data-theme','dark');localStorage.setItem('theme','dark');}
}
</script>
</body>
</html>
