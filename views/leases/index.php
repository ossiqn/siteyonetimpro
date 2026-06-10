<?php use function App\e; use function App\money; use function App\months; use function App\monthName; use function App\csrf; use App\Icon; ?>
<div class="cols">
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Yeni Sözleşme</div></div>
      <div class="card-body">
        <form method="post" action="/leases">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field">
            <label>Daire</label>
            <select name="unit_id" class="input" required>
              <option value="">Seçin</option>
              <?php foreach ($units as $u): ?>
              <option value="<?= $u['id'] ?>"><?= e($u['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Kiracı (kayıtlı)</label>
            <select name="tenant_id" class="input">
              <option value="">— Hesap yok —</option>
              <?php foreach ($residents as $r): ?>
              <option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Kiracı Adı</label><input class="input" type="text" name="tenant_name" placeholder="Sözleşmedeki ad"></div>
          <div class="field-row">
            <div class="field"><label>Aylık Kira</label><input class="input" type="text" name="amount" required placeholder="0,00"></div>
            <div class="field"><label>Depozito</label><input class="input" type="text" name="deposit" placeholder="0,00"></div>
          </div>
          <div class="field-row">
            <div class="field"><label>Başlangıç</label><input class="input" type="date" name="start_date" value="<?= date('Y-m-d') ?>"></div>
            <div class="field"><label>Ödeme Günü</label><input class="input" type="number" name="due_day" min="1" max="28" value="1"></div>
          </div>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('plus', 'ico-sm') ?>Sözleşme Ekle</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-main">
    <div class="toolbar">
      <form method="get" action="/leases" class="toolbar-group">
        <select name="month" class="input" onchange="this.form.submit()" style="width:auto">
          <?php foreach (months() as $mi => $mn): ?><option value="<?= $mi ?>" <?= $mi == $month ? 'selected' : '' ?>><?= e($mn) ?></option><?php endforeach; ?>
        </select>
        <select name="year" class="input" onchange="this.form.submit()" style="width:auto">
          <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 3; $y--): ?><option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
        </select>
      </form>
      <form method="post" action="/leases/generate" class="toolbar-group">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="month" value="<?= $month ?>">
        <button class="btn btn-primary"><?= Icon::svg('repeat', 'ico-sm') ?>Kira Tahakkuku</button>
      </form>
    </div>

    <div class="stat-row">
      <?php
      $cards = [['Tahakkuk', money($summary['total']), 'var(--text)'], ['Tahsil', money($summary['collected']), 'var(--green)'], ['Kalan', money($summary['outstanding']), 'var(--amber)'], ['Ödeyen', $summary['paid'].' / '.$summary['count'], 'var(--primary)']];
      foreach ($cards as [$l, $v, $c]): ?>
      <div class="stat"><div class="stat-label" style="margin:0 0 6px"><?= e($l) ?></div><div class="stat-value" style="font-size:19px; color:<?= $c ?>"><?= e($v) ?></div></div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><?= monthName($month) ?> <?= $year ?> Kira Ödemeleri</div></div>
      <?php if (!$payments): ?>
      <div class="empty"><?= Icon::svg('key') ?>Bu dönem için kira tahakkuku yok.<br><span style="font-size:13px">"Kira Tahakkuku" butonuna basın.</span></div>
      <?php else: ?>
      <table class="responsive-table">
        <thead><tr><th>Daire</th><th>Kiracı</th><th>Tutar</th><th>Durum</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
          <tr>
            <td class="t-strong"><span class="cell-label">Daire</span><?= e($p['unit_label']) ?></td>
            <td class="muted"><span class="cell-label">Kiracı</span><?= e($p['tenant_name'] ?: '—') ?></td>
            <td class="t-strong"><span class="cell-label">Tutar</span><?= money($p['amount']) ?></td>
            <td><span class="cell-label">Durum</span><?php if ($p['paid']): ?><span class="badge green"><?= Icon::svg('check','ico-sm') ?>Ödendi</span><?php else: ?><span class="badge red">Ödenmedi</span><?php endif; ?></td>
            <td class="num">
              <?php if ($p['paid']): ?>
              <form method="post" action="/lease-payments/<?= $p['id'] ?>/unpay"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="btn btn-light btn-sm">Geri Al</button></form>
              <?php else: ?>
              <form method="post" action="/lease-payments/<?= $p['id'] ?>/pay"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="btn btn-green btn-sm"><?= Icon::svg('check','ico-sm') ?>Ödendi</button></form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">Sözleşmeler <span class="faint" style="font-weight:400">· <?= count($leases) ?></span></div></div>
      <?php if (!$leases): ?>
      <div class="empty"><?= Icon::svg('key') ?>Henüz sözleşme yok.</div>
      <?php else: ?>
      <div>
        <?php foreach ($leases as $l): ?>
        <div class="list-row">
          <div>
            <div class="list-title"><?= e($l['unit_label']) ?> · <?= e($l['tenant_name'] ?: '—') ?>
              <?php if (($l['status'] ?? '') !== 'active'): ?><span class="badge gray">Sonlandı</span><?php endif; ?>
            </div>
            <div class="list-sub"><?= money($l['amount']) ?>/ay · Başlangıç <?= e($l['start_date']) ?> · Ödeme günü <?= (int) $l['due_day'] ?><?= $l['deposit'] > 0 ? ' · Depozito '.money($l['deposit']) : '' ?></div>
          </div>
          <div style="display:flex; gap:8px">
            <?php if (($l['status'] ?? '') === 'active'): ?>
            <form method="post" action="/leases/<?= $l['id'] ?>/end" onsubmit="return confirm('Sözleşme sonlandırılsın mı?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="btn btn-light btn-sm">Sonlandır</button></form>
            <?php endif; ?>
            <form method="post" action="/leases/<?= $l['id'] ?>/delete" onsubmit="return confirm('Sözleşme ve tüm kira kayıtları silinsin mi?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="btn-icon" title="Sil"><?= Icon::svg('trash','ico-sm') ?></button></form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
