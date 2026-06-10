<?php use function App\e; use function App\csrf; use App\Icon; $f = \App\flash(); ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Giriş · <?= e(\App\App::config('site_name', 'Site Yönetimi')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/app.css">
<style>
.login-wrap { min-height: 100vh; display: grid; place-items: center; background: #161a22; padding: 20px; }
.login-box { width: 100%; max-width: 380px; }
.login-head { text-align: center; margin-bottom: 26px; }
.login-mark { width: 52px; height: 52px; background: var(--primary); border-radius: 13px; display: grid; place-items: center; color: #fff; margin: 0 auto 16px; }
.login-mark .ico { width: 26px; height: 26px; }
.login-title { color: #fff; font-size: 20px; font-weight: 600; }
.login-sub { color: #6b7382; font-size: 13px; margin-top: 4px; }
.login-card { background: #fff; border-radius: 14px; padding: 30px; }
.login-foot { text-align: center; font-size: 12px; color: var(--text-faint); margin-top: 20px; padding-top: 18px; border-top: 1px solid var(--border); }
.login-foot code { font-family: ui-monospace, Menlo, monospace; color: var(--text-soft); }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <div class="login-head">
      <div class="login-mark"><?= Icon::svg('building', 'ico') ?></div>
      <div class="login-title"><?= e(\App\App::config('site_name', 'Site Yönetimi')) ?></div>
      <div class="login-sub">Yönetim paneline giriş yapın</div>
    </div>
    <div class="login-card">
      <?php if ($f): ?>
      <div class="flash <?= $f['type'] === 'error' ? 'error' : 'success' ?>">
        <?= Icon::svg($f['type'] === 'error' ? 'alert' : 'check', 'ico-sm') ?><span><?= e($f['msg']) ?></span>
      </div>
      <?php endif; ?>
      <form method="post" action="/login">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <div class="field">
          <label>E-posta</label>
          <input class="input" type="email" name="email" required autofocus placeholder="ornek@site.com">
        </div>
        <div class="field">
          <label>Şifre</label>
          <input class="input" type="password" name="password" required placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Giriş Yap</button>
      </form>
      <div class="login-foot">
        İlk kurulum · <code>admin@apartman.local</code> / <code>admin123</code>
      </div>
    </div>
  </div>
</div>
</body>
</html>
