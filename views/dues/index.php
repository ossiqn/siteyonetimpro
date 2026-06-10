<?php use function App\e; use function App\money; use function App\months; use function App\monthName; use function App\csrf; use App\SiteService; use App\Icon; ?>
<div class="toolbar">
  <form method="get" action="/dues" class="toolbar-group">
    <select name="month" class="input" onchange="this.form.submit()" style="width:auto">
      <?php foreach (months() as $mi => $mn): ?>
      <option value="<?= $mi ?>" <?= $mi == $month ? 'selected' : '' ?>><?= e($mn) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="year" class="input" onchange="this.form.submit()" style="width:auto">
      <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 3; $y--): ?>
      <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
  </form>
  <div class="toolbar-group">
    <form method="post" action="/dues/generate">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="month" value="<?= $month ?>">
      <button class="btn btn-primary"><?= Icon::svg('plus', 'ico-sm') ?>Aidat Tahakkuku</button>
    </form>
    <form method="post" action="/dues/notify-all" onsubmit="return confirm('Tüm borçlulara ihtar e-postası gönderilsin mi?')">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="month" value="<?= $month ?>">
      <button class="btn btn-amber"><?= Icon::svg('send', 'ico-sm') ?>Borçlulara İhtar</button>
    </form>
    <a href="/export/dues?year=<?= $year ?>&month=<?= $month ?>" class="btn btn-light"><?= Icon::svg('download', 'ico-sm') ?>CSV</a>
  </div>
</div>

<div class="stat-row">
  <?php
  $stats = [
      ['Tahakkuk', money($summary['total']), 'var(--text)'],
      ['Tahsil Edilen', money($summary['collected']), 'var(--green)'],
      ['Kalan', money($summary['outstanding']), 'var(--amber)'],
      ['Ödeyen', $summary['paid_count'] . ' / ' . $summary['count'], 'var(--primary)'],
  ];
  foreach ($stats as [$l, $v, $c]): ?>
  <div class="stat">
    <div class="stat-label" style="margin:0 0 6px"><?= e($l) ?></div>
    <div class="stat-value" style="font-size:20px; color: <?= $c ?>"><?= e($v) ?></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head"><div class="card-title"><?= monthName($month) ?> <?= $year ?> Aidatları</div></div>
  <?php if (!$byUnit): ?>
  <div class="empty">
    <?= Icon::svg('wallet') ?>
    Bu dönem için aidat tahakkuku yapılmamış.<br>
    <span style="font-size:13px">Yukarıdaki "Aidat Tahakkuku" butonuna basın.</span>
  </div>
  <?php else: ?>
  <table class="responsive-table">
    <thead><tr><th>Daire</th><th>Sorumlu</th><th>Tutar</th><th>Durum</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($units as $u): $d = $byUnit[$u['id']] ?? null; if (!$d) continue; $resp = $u['tenant_id'] ?? $u['owner_id']; ?>
      <tr>
        <td class="t-strong"><span class="cell-label">Daire</span><?= e($u['label']) ?></td>
        <td class="muted"><span class="cell-label">Sorumlu</span><?= e(SiteService::residentName($resp)) ?></td>
        <td class="t-strong"><span class="cell-label">Tutar</span><?= money($d['amount']) ?></td>
        <td>
          <span class="cell-label">Durum</span>
          <?php if ($d['paid']): ?>
          <span class="badge green"><?= Icon::svg('check', 'ico-sm') ?>Ödendi</span>
          <?php else: ?>
          <span class="badge red">Ödenmedi</span>
          <?php endif; ?>
        </td>
        <td class="num">
          <div style="display:flex; justify-content:flex-end; gap:8px">
            <?php if ($d['paid']): ?>
            <a href="/receipt/<?= $d['id'] ?>" target="_blank" class="btn btn-light btn-sm"><?= Icon::svg('receipt', 'ico-sm') ?>Makbuz</a>
            <form method="post" action="/dues/<?= $d['id'] ?>/unpay">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <button class="btn btn-light btn-sm">Geri Al</button>
            </form>
            <?php else: ?>
            <form method="post" action="/dues/<?= $d['id'] ?>/notify">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <button class="btn btn-amber btn-sm">İhtar</button>
            </form>
            <form method="post" action="/dues/<?= $d['id'] ?>/pay">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <button class="btn btn-green btn-sm"><?= Icon::svg('check', 'ico-sm') ?>Ödendi</button>
            </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
