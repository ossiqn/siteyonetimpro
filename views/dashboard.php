<?php use function App\e; use function App\money; use function App\monthName; use App\Icon; ?>
<?php
$cards = [
    ['Toplam Daire', (string) count($units), 'blue', 'building'],
    ['Bu Ay Tahsilat', money($dueSummary['collected']), 'green', 'wallet'],
    ['Bekleyen Aidat', money($dueSummary['outstanding']), 'amber', 'clock'],
    ['Bu Ay Bakiye', money($report['balance']), $report['balance'] >= 0 ? 'blue' : 'red', 'chart'],
];
?>
<div class="stat-row">
  <?php foreach ($cards as [$label, $value, $color, $icon]): ?>
  <div class="stat">
    <div class="stat-top">
      <div class="stat-ico <?= $color ?>"><?= Icon::svg($icon, 'ico') ?></div>
    </div>
    <div class="stat-value"><?= e($value) ?></div>
    <div class="stat-label"><?= e($label) ?></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="cols">
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title"><?= monthName($now['m']) ?> <?= $now['y'] ?> Özeti</div></div>
      <div class="card-body">
        <?php
        $rows = [
            ['Tahakkuk Eden Aidat', $dueSummary['total'], 'var(--text-soft)'],
            ['Tahsil Edilen', $dueSummary['collected'], 'var(--green)'],
            ['Tahsil Edilemeyen', $dueSummary['outstanding'], 'var(--amber)'],
            ['Toplam Gider', $report['expense'], 'var(--red)'],
        ];
        $max = max(1, $dueSummary['total'], $report['expense']);
        foreach ($rows as [$label, $val, $color]):
        ?>
        <div class="bar-row">
          <div class="bar-top">
            <span class="muted"><?= e($label) ?></span>
            <span class="t-strong" style="color: <?= $color ?>"><?= money($val) ?></span>
          </div>
          <div class="bar-track"><div class="bar-fill" style="width: <?= min(100, $val / $max * 100) ?>%; background: <?= $color ?>"></div></div>
        </div>
        <?php endforeach; ?>
        <div class="summary-foot">
          <span class="muted t-strong">Net Bakiye</span>
          <span class="stat-value" style="font-size:20px; color: <?= $report['balance'] >= 0 ? 'var(--green)' : 'var(--red)' ?>"><?= money($report['balance']) ?></span>
        </div>
      </div>
    </div>
  </div>

  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Tahsilat Durumu</div></div>
      <div class="card-body">
        <?php $pct = $dueSummary['count'] ? round($dueSummary['paid_count'] / $dueSummary['count'] * 100) : 0; $r = 52; $circ = 2 * M_PI * $r; ?>
        <div class="donut-wrap">
          <svg width="150" height="150" viewBox="0 0 120 120" style="transform: rotate(-90deg)">
            <circle cx="60" cy="60" r="<?= $r ?>" fill="none" stroke="#eef0f3" stroke-width="12"/>
            <circle cx="60" cy="60" r="<?= $r ?>" fill="none" stroke="var(--green)" stroke-width="12" stroke-linecap="round"
              stroke-dasharray="<?= $circ ?>" stroke-dashoffset="<?= $circ * (1 - $pct / 100) ?>"/>
          </svg>
          <div class="donut-center">
            <div class="donut-pct"><?= $pct ?>%</div>
            <div class="donut-sub">ödendi</div>
          </div>
        </div>
        <div style="text-align:center" class="muted"><?= $dueSummary['paid_count'] ?> / <?= $dueSummary['count'] ?> daire ödedi</div>
        <a href="/dues" class="btn btn-light btn-block" style="margin-top:16px">Aidatları Yönet</a>
      </div>
    </div>
  </div>
</div>

<div class="cols" style="margin-top:22px">
  <div class="col-main">
    <div class="card" style="margin:0">
      <div class="card-head">
        <div class="card-title">Bu Ay Borçlular <span class="faint" style="font-weight:400">· <?= count($debtors) ?></span></div>
        <a href="/dues" class="faint" style="font-size:13px">Tümü</a>
      </div>
      <?php if (!$debtors): ?>
      <div class="empty" style="padding:36px 20px"><?= Icon::svg('check') ?>Bu ay borçlu yok, tebrikler.</div>
      <?php else: ?>
      <div>
        <?php foreach (array_slice($debtors, 0, 6) as $d): ?>
        <div class="list-row">
          <div class="list-main">
            <div class="stat-ico red" style="width:34px; height:34px"><?= Icon::svg('clock', 'ico-sm') ?></div>
            <div>
              <div class="list-title"><?= e($d['unit']) ?></div>
              <div class="list-sub"><?= e($d['name']) ?></div>
            </div>
          </div>
          <span class="t-strong" style="color:var(--red)"><?= money($d['amount']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-side">
    <div class="card" style="margin:0">
      <div class="card-head"><div class="card-title">Talepler</div></div>
      <div class="card-body">
        <div class="grid" style="grid-template-columns:1fr 1fr; gap:12px">
          <div style="text-align:center; padding:14px; background:var(--amber-soft); border-radius:10px">
            <div class="stat-value" style="color:var(--amber)"><?= $tickets['open'] ?></div>
            <div class="list-sub">Açık</div>
          </div>
          <div style="text-align:center; padding:14px; background:var(--primary-soft); border-radius:10px">
            <div class="stat-value" style="color:var(--primary)"><?= $tickets['progress'] ?></div>
            <div class="list-sub">İşlemde</div>
          </div>
        </div>
        <a href="/tickets" class="btn btn-light btn-block" style="margin-top:14px">Talepleri Görüntüle</a>
      </div>
    </div>
  </div>
</div>
