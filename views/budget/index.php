<?php use function App\e; use function App\money; use function App\csrf; use App\Icon; ?>
<div class="toolbar">
  <form method="get" action="/budget" class="toolbar-group">
    <select name="year" class="input" onchange="this.form.submit()" style="width:auto">
      <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 3; $y--): ?><option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
    </select>
  </form>
</div>

<div class="kpi-grid">
  <div class="kpi accent-blue"><div class="kpi-label"><?= Icon::svg('target', 'ico-sm') ?>Planlanan Bütçe</div><div class="kpi-value"><?= money($comparison['total_planned']) ?></div></div>
  <div class="kpi accent-red"><div class="kpi-label"><?= Icon::svg('receipt', 'ico-sm') ?>Gerçekleşen Gider</div><div class="kpi-value" style="color:var(--red)"><?= money($comparison['total_actual']) ?></div></div>
  <div class="kpi <?= $comparison['total_diff'] >= 0 ? 'accent-green' : 'accent-red' ?>"><div class="kpi-label"><?= Icon::svg('chart', 'ico-sm') ?>Kalan / Sapma</div><div class="kpi-value" style="color:<?= $comparison['total_diff'] >= 0 ? 'var(--green)' : 'var(--red)' ?>"><?= money($comparison['total_diff']) ?></div></div>
</div>

<div class="cols">
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title"><?= $year ?> Bütçe Hedefleri</div></div>
      <div class="card-body">
        <form method="post" action="/budget">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <input type="hidden" name="year" value="<?= $year ?>">
          <?php foreach ($categories as $c): ?>
          <div class="field">
            <label><?= e($c) ?></label>
            <input class="input" type="text" name="items[<?= e($c) ?>]" value="<?= isset($planned[$c]) ? e((string) $planned[$c]) : '' ?>" placeholder="0,00">
          </div>
          <?php endforeach; ?>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('check', 'ico-sm') ?>Bütçeyi Kaydet</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Planlanan / Gerçekleşen</div></div>
      <div class="card-body">
        <?php if (!$comparison['rows']): ?>
        <div class="empty" style="padding:32px 0"><?= Icon::svg('target') ?>Henüz bütçe veya gider verisi yok.</div>
        <?php else: ?>
        <?php foreach ($comparison['rows'] as $r): $pct = min(100, $r['pct']); $over = $r['actual'] > $r['planned'] && $r['planned'] > 0; ?>
        <div class="bar-row">
          <div class="bar-top">
            <span class="muted"><?= e($r['category']) ?></span>
            <span class="t-strong"><?= money($r['actual']) ?> <span class="faint" style="font-weight:400">/ <?= money($r['planned']) ?></span></span>
          </div>
          <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%; background:<?= $over ? 'var(--red)' : 'var(--green)' ?>"></div></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
