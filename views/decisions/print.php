<?php use function App\e; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tutanak <?= e($d['no']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Inter', Arial, sans-serif; background: #eef0f3; color: #1c1e21; padding: 32px 16px; line-height: 1.6; }
.sheet { max-width: 700px; margin: 0 auto; background: #fff; border: 1px solid #e2e5ea; border-radius: 12px; padding: 40px; }
.head { text-align: center; border-bottom: 2px solid #161a22; padding-bottom: 18px; margin-bottom: 24px; }
.head h1 { font-size: 20px; }
.head .site { color: #5b6470; font-size: 14px; margin-top: 4px; }
.meta { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; font-size: 14px; color: #5b6470; margin-bottom: 24px; }
.meta b { color: #1c1e21; }
.sec { margin-bottom: 22px; }
.sec h2 { font-size: 14px; text-transform: uppercase; letter-spacing: .06em; color: #8b929c; margin-bottom: 8px; }
.sec .body { white-space: pre-wrap; }
.sign { margin-top: 40px; display: flex; justify-content: space-around; gap: 20px; flex-wrap: wrap; }
.sign div { text-align: center; border-top: 1px solid #1c1e21; padding-top: 8px; min-width: 160px; font-size: 13px; color: #5b6470; }
.actions { max-width: 700px; margin: 18px auto 0; text-align: center; }
.btn { padding: 10px 20px; border-radius: 8px; border: none; background: #2f54eb; color: #fff; font-weight: 600; cursor: pointer; font-family: inherit; text-decoration: none; }
@media print { body { background: #fff; padding: 0; } .actions { display: none; } .sheet { border: none; } }
</style>
</head>
<body>
<div class="sheet">
  <div class="head">
    <h1><?= e(\App\App::config('site_name', 'Site Yönetimi')) ?></h1>
    <div class="site">Karar / Toplantı Tutanağı</div>
  </div>
  <div class="meta">
    <span>Karar No: <b><?= e($d['no']) ?></b></span>
    <span>Tarih: <b><?= date('d.m.Y', strtotime($d['meeting_date'])) ?></b></span>
  </div>
  <div class="sec"><h2>Konu</h2><div class="body"><?= e($d['title']) ?></div></div>
  <?php if ($d['agenda']): ?><div class="sec"><h2>Gündem</h2><div class="body"><?= e($d['agenda']) ?></div></div><?php endif; ?>
  <?php if ($d['decisions']): ?><div class="sec"><h2>Alınan Kararlar</h2><div class="body"><?= e($d['decisions']) ?></div></div><?php endif; ?>
  <?php if ($d['attendees']): ?><div class="sec"><h2>Katılımcılar</h2><div class="body"><?= e($d['attendees']) ?></div></div><?php endif; ?>
  <div class="sign">
    <div>Yönetici</div>
    <div>Denetçi</div>
    <div>Üye</div>
  </div>
</div>
<div class="actions"><a href="javascript:window.print()" class="btn">Yazdır / PDF Kaydet</a></div>
</body>
</html>
