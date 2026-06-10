<?php use function App\e; use function App\csrf; use App\Icon; ?>
<div class="cols">
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Tahakkuk Geçmişi</div></div>
      <?php if (!$history): ?>
      <div class="empty"><?= Icon::svg('repeat') ?>Henüz tahakkuk kaydı yok.</div>
      <?php else: ?>
      <table class="responsive-table">
        <thead><tr><th>Dönem</th><th>Oluşturulan</th><th>Tetik</th><th>Tarih</th></tr></thead>
        <tbody>
          <?php foreach ($history as $h): ?>
          <tr>
            <td class="t-strong"><span class="cell-label">Dönem</span><?= e($h['period']) ?></td>
            <td><span class="cell-label">Oluşturulan</span><?= (int) $h['created'] ?> daire</td>
            <td><span class="cell-label">Tetik</span><span class="badge <?= $h['trigger'] === 'cron' ? 'blue' : ($h['trigger'] === 'manuel' ? 'amber' : 'gray') ?>"><?= e($h['trigger']) ?></span></td>
            <td class="muted"><span class="cell-label">Tarih</span><?= date('d.m.Y H:i', strtotime($h['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Durum</div></div>
      <div class="card-body">
        <div class="bar-row"><div class="bar-top"><span class="muted">Tahakkuk günü</span><span class="t-strong">Her ayın <?= (int) $day ?>'i</span></div></div>
        <div class="bar-row"><div class="bar-top"><span class="muted">Son çalışma</span><span class="t-strong"><?= $lastRun ? date('d.m.Y H:i', strtotime($lastRun)) : '—' ?></span></div></div>
        <form method="post" action="/accruals/run" style="margin-top:16px">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <button class="btn btn-primary btn-block"><?= Icon::svg('repeat', 'ico-sm') ?>Şimdi Tahakkuk Yap</button>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><div class="card-title">Otomatik Çalıştırma (Cron)</div></div>
      <div class="card-body">
        <p class="muted" style="margin-bottom:12px">Sunucu zamanlayıcısının (cron) her gün çağırması için adres:</p>
        <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:8px; padding:12px; font-family:ui-monospace,monospace; font-size:12px; word-break:break-all">
          <?= e(($_SERVER['HTTP_HOST'] ?? 'siteniz.com')) ?>/cron/accrual?token=<?= e($cronToken ?: '—') ?>
        </div>
        <div class="hint" style="margin-top:10px">Örnek cron satırı (her gün 09:00):<br><code>0 9 * * * curl -s "https://siteniz.com/cron/accrual?token=<?= e($cronToken ?: 'TOKEN') ?>"</code></div>
        <div class="hint" style="margin-top:10px">Cron kuramıyorsanız sorun değil; yönetici her giriş yaptığında ayın belirlenen gününde tahakkuk otomatik yapılır.</div>
      </div>
    </div>
  </div>
</div>
