<?php use function App\e; use function App\money; use function App\monthName; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Makbuz <?= e($due['receipt_no'] ?? '') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Inter', Arial, sans-serif; background: #eef0f3; color: #1c1e21; padding: 32px 16px; }
.sheet { max-width: 640px; margin: 0 auto; background: #fff; border: 1px solid #e2e5ea; border-radius: 12px; overflow: hidden; }
.head { background: #161a22; color: #fff; padding: 28px 32px; display: flex; justify-content: space-between; align-items: flex-start; }
.head h1 { font-size: 20px; font-weight: 700; }
.head .sub { color: #9aa3b1; font-size: 13px; margin-top: 4px; }
.rno { text-align: right; }
.rno .label { color: #9aa3b1; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; }
.rno .val { font-size: 16px; font-weight: 700; font-family: ui-monospace, monospace; margin-top: 2px; }
.tag { display: inline-block; margin-top: 8px; background: #237804; color: #fff; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 20px; }
.body { padding: 32px; }
.title { font-size: 13px; text-transform: uppercase; letter-spacing: .08em; color: #8b929c; font-weight: 600; margin-bottom: 16px; }
.rows { width: 100%; border-collapse: collapse; }
.rows td { padding: 13px 0; border-bottom: 1px solid #eef0f3; font-size: 14px; }
.rows td:first-child { color: #5b6470; }
.rows td:last-child { text-align: right; font-weight: 600; }
.total { display: flex; justify-content: space-between; align-items: center; margin-top: 24px; padding: 18px 22px; background: #f0f7ea; border: 1px solid #cde3ba; border-radius: 10px; }
.total .lbl { font-weight: 600; color: #237804; }
.total .amt { font-size: 26px; font-weight: 800; color: #237804; }
.foot { padding: 20px 32px; border-top: 1px dashed #d4d7dd; color: #8b929c; font-size: 12px; line-height: 1.6; }
.actions { max-width: 640px; margin: 18px auto 0; display: flex; gap: 10px; justify-content: center; }
.btn { padding: 10px 20px; border-radius: 8px; border: none; font-size: 14px; font-weight: 600; cursor: pointer; font-family: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 7px; }
.btn-print { background: #2f54eb; color: #fff; }
.btn-back { background: #fff; color: #1c1e21; border: 1px solid #d4d7dd; }
@media print { body { background: #fff; padding: 0; } .actions { display: none; } .sheet { border: none; max-width: 100%; } }
</style>
</head>
<body>
<div class="sheet">
  <div class="head">
    <div>
      <h1><?= e(\App\App::config('site_name', 'Site Yönetimi')) ?></h1>
      <div class="sub">Aidat Tahsilat Makbuzu</div>
      <div class="tag">ÖDENDİ</div>
    </div>
    <div class="rno">
      <div class="label">Makbuz No</div>
      <div class="val"><?= e($due['receipt_no'] ?? '—') ?></div>
    </div>
  </div>
  <div class="body">
    <div class="title">Ödeme Bilgileri</div>
    <table class="rows">
      <tr><td>Daire</td><td><?= e($unit['label'] ?? '-') ?></td></tr>
      <tr><td>Ödeyen</td><td><?= e($payer) ?></td></tr>
      <tr><td>Dönem</td><td><?= monthName($due['month']) ?> <?= $due['year'] ?></td></tr>
      <tr><td>Ödeme Tarihi</td><td><?= $due['paid_at'] ? date('d.m.Y H:i', strtotime($due['paid_at'])) : '-' ?></td></tr>
      <tr><td>Ödeme Yöntemi</td><td><?= e($due['method'] ?? 'Belirtilmemiş') ?></td></tr>
    </table>
    <div class="total">
      <span class="lbl">Tahsil Edilen Tutar</span>
      <span class="amt"><?= money($due['amount']) ?></span>
    </div>
  </div>
  <div class="foot">
    Bu makbuz <?= e(\App\App::config('site_name', 'site yönetimi')) ?> tarafından elektronik olarak düzenlenmiştir.
    Düzenlenme: <?= date('d.m.Y H:i') ?>
    <?php if (\App\App::config('contact_phone')): ?> · Tel: <?= e(\App\App::config('contact_phone')) ?><?php endif; ?>
  </div>
</div>
<div class="actions">
  <a href="javascript:window.print()" class="btn btn-print">Yazdır / PDF Kaydet</a>
  <a href="<?= \App\Auth::is('admin') ? '/dues' : '/my' ?>" class="btn btn-back">Geri Dön</a>
</div>
</body>
</html>
