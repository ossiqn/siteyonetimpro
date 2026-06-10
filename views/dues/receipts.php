<?php use function App\e; use function App\money; use function App\monthName; use function App\csrf; use App\SiteService; use App\Icon; ?>
<div class="card">
  <div class="card-head"><div class="card-title">Onay Bekleyen Dekontlar <span class="faint" style="font-weight:400">· <?= count($items) ?></span></div></div>
  <?php if (!$items): ?>
  <div class="empty"><?= Icon::svg('upload') ?>Onay bekleyen dekont yok.</div>
  <?php else: ?>
  <div class="card-body" style="display:flex; flex-direction:column; gap:14px">
    <?php foreach ($items as $d):
      $unit = \App\App::store()->find('units', $d['unit_id']);
      $rid = $unit['tenant_id'] ?? $unit['owner_id'] ?? null; ?>
    <div style="border:1px solid var(--border); border-radius:10px; padding:16px 18px">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap">
        <div>
          <div class="t-strong"><?= e($unit['label'] ?? '-') ?> · <?= monthName($d['month']) ?> <?= $d['year'] ?></div>
          <div class="list-sub" style="margin-top:3px"><?= e(SiteService::residentName($rid)) ?> · <?= money($d['amount']) ?></div>
        </div>
        <a href="/file/<?= e($d['receipt_file']) ?>" target="_blank" class="btn btn-light btn-sm"><?= Icon::svg('upload', 'ico-sm') ?>Dekontu Gör</a>
      </div>
      <div style="display:flex; gap:10px; margin-top:14px">
        <form method="post" action="/receipts/<?= $d['id'] ?>/approve">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <button class="btn btn-green btn-sm"><?= Icon::svg('check', 'ico-sm') ?>Onayla ve Ödendi İşaretle</button>
        </form>
        <form method="post" action="/receipts/<?= $d['id'] ?>/reject" onsubmit="return confirm('Dekont reddedilsin mi?')">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <button class="btn btn-light btn-sm">Reddet</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
