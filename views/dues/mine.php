<?php use function App\e; use function App\money; use function App\monthName; use function App\csrf; use App\Icon; ?>
<?php $unitMap = []; foreach ($units as $u) { $unitMap[$u['id']] = $u['label']; } ?>
<div class="stat-row">
  <div class="stat">
    <div class="stat-top"><div class="stat-ico <?= $debt > 0 ? 'red' : 'green' ?>"><?= Icon::svg($debt > 0 ? 'alert' : 'check', 'ico') ?></div></div>
    <div class="stat-value" style="color: <?= $debt > 0 ? 'var(--red)' : 'var(--green)' ?>"><?= money($debt) ?></div>
    <div class="stat-label"><?= $debt > 0 ? 'Toplam borcunuz' : 'Borcunuz yok' ?></div>
  </div>
  <div class="stat">
    <div class="stat-top"><div class="stat-ico green"><?= Icon::svg('check', 'ico') ?></div></div>
    <div class="stat-value"><?= $paidCount ?> / <?= $totalCount ?></div>
    <div class="stat-label">Ödenen / Toplam dönem</div>
  </div>
  <?php foreach ($units as $u): ?>
  <div class="stat">
    <div class="stat-top"><div class="stat-ico blue"><?= Icon::svg('home', 'ico') ?></div></div>
    <div class="stat-value" style="font-size:18px"><?= e($u['label']) ?></div>
    <div class="stat-label">Aylık aidat: <?= money($u['due_amount'] ?? 0) ?></div>
  </div>
  <?php endforeach; ?>
</div>

<?php if (!empty($bank['iban'])): ?>
<div class="card">
  <div class="card-head"><div class="card-title">Havale / EFT ile Ödeme</div></div>
  <div class="card-body">
    <div class="cols" style="gap:14px">
      <div class="col-main">
        <table class="rows" style="width:100%; border-collapse:collapse">
          <tr><td class="muted" style="padding:6px 0">Banka</td><td class="t-strong" style="text-align:right"><?= e($bank['name']) ?></td></tr>
          <tr><td class="muted" style="padding:6px 0">Hesap Sahibi</td><td class="t-strong" style="text-align:right"><?= e($bank['holder']) ?></td></tr>
          <tr><td class="muted" style="padding:6px 0">IBAN</td><td class="t-strong" style="text-align:right; font-family:ui-monospace,monospace" id="iban"><?= e($bank['iban']) ?></td></tr>
        </table>
      </div>
    </div>
    <button class="btn btn-light btn-sm" style="margin-top:12px" onclick="navigator.clipboard.writeText(document.getElementById('iban').innerText.replace(/\s/g,'')).then(()=>{this.innerText='Kopyalandı';})"><?= Icon::svg('copy', 'ico-sm') ?>IBAN Kopyala</button>
    <div class="hint" style="margin-top:10px">Havale sonrası dekontunuzu ilgili ayın satırından yükleyebilirsiniz.</div>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head"><div class="card-title">Aidat Geçmişim</div></div>
  <?php if (!$dues): ?>
  <div class="empty"><?= Icon::svg('wallet') ?>Henüz aidat kaydınız yok.</div>
  <?php else: ?>
  <div>
    <?php foreach ($dues as $d): ?>
    <div class="list-row" style="flex-wrap:wrap; gap:10px">
      <div style="min-width:160px">
        <div class="list-title"><?= monthName($d['month']) ?> <?= $d['year'] ?></div>
        <div class="list-sub"><?= e($unitMap[$d['unit_id']] ?? '') ?> · <?= money($d['amount']) ?></div>
      </div>
      <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap">
        <?php if ($d['paid']): ?>
          <span class="badge green"><?= Icon::svg('check', 'ico-sm') ?>Ödendi</span>
          <a href="/receipt/<?= $d['id'] ?>" target="_blank" class="btn btn-light btn-sm"><?= Icon::svg('receipt', 'ico-sm') ?>Makbuz</a>
        <?php elseif (($d['receipt_status'] ?? '') === 'pending'): ?>
          <span class="badge amber"><?= Icon::svg('clock', 'ico-sm') ?>Dekont onayda</span>
        <?php else: ?>
          <span class="badge red">Ödenmedi</span>
          <form method="post" action="/pay/<?= $d['id'] ?>">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <button class="btn btn-primary btn-sm"><?= Icon::svg('card', 'ico-sm') ?>Online Öde<?= $simulation ? ' (sim)' : '' ?></button>
          </form>
          <form method="post" action="/dues/<?= $d['id'] ?>/upload" enctype="multipart/form-data" style="display:flex; gap:6px; align-items:center">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <input type="file" name="receipt" accept="image/*,application/pdf" required style="font-size:12px; max-width:170px">
            <button class="btn btn-light btn-sm"><?= Icon::svg('upload', 'ico-sm') ?>Dekont</button>
          </form>
          <?php if (($d['receipt_status'] ?? '') === 'rejected'): ?>
          <span class="badge gray">Dekont reddedildi</span>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php if (!empty($rent['leases'])): ?>
<div class="card">
  <div class="card-head"><div class="card-title">Kira Bilgilerim</div></div>
  <div class="card-body">
    <?php foreach ($rent['leases'] as $l): ?>
    <div class="bar-row"><div class="bar-top"><span class="muted"><?= \App\e($l['unit_label']) ?> · Aylık Kira</span><span class="t-strong"><?= \App\money($l['amount']) ?></span></div></div>
    <?php endforeach; ?>
  </div>
  <?php if (!empty($rent['payments'])): ?>
  <div>
    <?php foreach ($rent['payments'] as $p): ?>
    <div class="list-row">
      <div>
        <div class="list-title"><?= \App\monthName($p['month']) ?> <?= $p['year'] ?></div>
        <div class="list-sub"><?= \App\e($p['unit_label']) ?> · <?= \App\money($p['amount']) ?></div>
      </div>
      <?php if ($p['paid']): ?>
      <span class="badge green"><?= \App\Icon::svg('check', 'ico-sm') ?>Ödendi</span>
      <?php else: ?>
      <span class="badge red">Ödenmedi</span>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
