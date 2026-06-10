<?php use function App\e; use function App\money; use function App\months; use function App\monthName; use App\Icon; ?>
<div class="toolbar">
  <form method="get" action="/reports" class="toolbar-group">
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
  <button onclick="window.print()" class="btn btn-dark"><?= Icon::svg('print', 'ico-sm') ?>Yazdır / PDF</button>
</div>

<div class="kpi-grid">
  <div class="kpi accent-green">
    <div class="kpi-label"><?= Icon::svg('arrow-up', 'ico-sm') ?>Toplam Gelir (Tahsilat)</div>
    <div class="kpi-value" style="color:var(--green)"><?= money($report['income']) ?></div>
  </div>
  <div class="kpi accent-red">
    <div class="kpi-label"><?= Icon::svg('arrow-down', 'ico-sm') ?>Toplam Gider</div>
    <div class="kpi-value" style="color:var(--red)"><?= money($report['expense']) ?></div>
  </div>
  <div class="kpi accent-blue">
    <div class="kpi-label"><?= Icon::svg('chart', 'ico-sm') ?>Net Bakiye</div>
    <div class="kpi-value" style="color:<?= $report['balance'] >= 0 ? 'var(--green)' : 'var(--red)' ?>"><?= money($report['balance']) ?></div>
  </div>
</div>

<div class="cols" style="margin-bottom:22px">
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Gider Dağılımı</div></div>
      <div class="card-body">
        <?php if (!$report['by_category']): ?>
        <div class="empty" style="padding:32px 0"><?= Icon::svg('receipt') ?>Bu ay gider kaydı yok.</div>
        <?php else: $maxCat = max($report['by_category']); ?>
        <?php foreach ($report['by_category'] as $cat => $amt): ?>
        <div class="bar-row">
          <div class="bar-top"><span class="muted"><?= e($cat) ?></span><span class="t-strong"><?= money($amt) ?></span></div>
          <div class="bar-track"><div class="bar-fill" style="width: <?= $amt / $maxCat * 100 ?>%; background: var(--red)"></div></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title"><?= $year ?> Yıllık Trend</div></div>
      <div class="card-body">
        <?php $maxT = 1; foreach ($trend as $t) { $maxT = max($maxT, $t['income'], $t['expense']); } ?>
        <div class="barchart">
          <?php foreach ($trend as $mi => $t): ?>
          <div class="barchart-col">
            <div class="barchart-bars">
              <div class="barchart-bar" style="height: <?= max(2, $t['income'] / $maxT * 100) ?>%; background: var(--green)" title="Gelir: <?= money($t['income']) ?>"></div>
              <div class="barchart-bar" style="height: <?= max(2, $t['expense'] / $maxT * 100) ?>%; background: var(--red)" title="Gider: <?= money($t['expense']) ?>"></div>
            </div>
            <div class="barchart-label"><?= mb_substr(monthName($mi), 0, 3) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="legend">
          <span><span class="dot" style="background:var(--green)"></span>Gelir</span>
          <span><span class="dot" style="background:var(--red)"></span>Gider</span>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head"><div class="card-title"><?= monthName($month) ?> <?= $year ?> Gider Detayı</div></div>
  <?php if (!$report['expenses']): ?>
  <div class="empty"><?= Icon::svg('receipt') ?>Bu ay gider kaydı yok.</div>
  <?php else: ?>
  <table class="responsive-table">
    <thead><tr><th>Tarih</th><th>Açıklama</th><th>Kategori</th><th class="num">Tutar</th></tr></thead>
    <tbody>
      <?php foreach ($report['expenses'] as $ex): ?>
      <tr>
        <td class="muted"><span class="cell-label">Tarih</span><?= date('d.m.Y', strtotime($ex['date'])) ?></td>
        <td class="t-strong"><span class="cell-label">Açıklama</span><?= e($ex['title']) ?></td>
        <td><span class="cell-label">Kategori</span><span class="badge gray"><?= e($ex['category']) ?></span></td>
        <td class="num t-strong"><span class="cell-label">Tutar</span><?= money($ex['amount']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
