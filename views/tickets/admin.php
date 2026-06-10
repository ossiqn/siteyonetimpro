<?php use function App\e; use function App\timeAgo; use function App\csrf; use App\Icon; ?>
<div class="stat-row">
  <?php
  $cards = [
      ['Açık', $counts['open'], 'amber', 'ticket'],
      ['İşlemde', $counts['progress'], 'blue', 'wrench'],
      ['Çözüldü', $counts['closed'], 'green', 'check'],
      ['Toplam', $counts['total'], 'blue', 'inbox'],
  ];
  foreach ($cards as [$l, $v, $c, $i]): ?>
  <div class="stat">
    <div class="stat-top"><div class="stat-ico <?= $c ?>"><?= Icon::svg($i, 'ico') ?></div></div>
    <div class="stat-value"><?= $v ?></div>
    <div class="stat-label"><?= $l ?></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head"><div class="card-title">Tüm Talepler</div></div>
  <?php if (!$tickets): ?>
  <div class="empty"><?= Icon::svg('ticket') ?>Henüz talep yok.</div>
  <?php else: ?>
  <div class="card-body" style="display:flex; flex-direction:column; gap:14px">
    <?php foreach ($tickets as $t):
      $badge = ['open' => 'amber', 'progress' => 'blue', 'closed' => 'green'][$t['status']] ?? 'gray'; ?>
    <div style="border:1px solid var(--border); border-radius:10px; padding:16px 18px">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap">
        <div>
          <div class="t-strong"><?= e($t['subject']) ?></div>
          <div class="list-sub" style="margin-top:3px">
            <span class="badge gray"><?= e($t['category']) ?></span> ·
            <?= Icon::svg('user', 'ico-sm') ?> <?= e($t['user_name']) ?> · <?= timeAgo($t['created_at']) ?>
          </div>
        </div>
        <span class="badge <?= $badge ?>"><?= e($statuses[$t['status']] ?? $t['status']) ?></span>
      </div>
      <div class="muted" style="margin-top:10px; white-space:pre-wrap"><?= nl2br(e($t['message'])) ?></div>
      <form method="post" action="/tickets/<?= $t['id'] ?>/update" style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <div class="field" style="margin:0; flex:1; min-width:140px">
          <label>Durum</label>
          <select name="status" class="input">
            <?php foreach ($statuses as $k => $v): ?>
            <option value="<?= $k ?>" <?= $t['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field" style="margin:0; flex:3; min-width:200px">
          <label>Yanıt / Not</label>
          <input class="input" type="text" name="reply" value="<?= e($t['reply'] ?? '') ?>" placeholder="Sakine iletilecek not (opsiyonel)">
        </div>
        <button class="btn btn-primary">Güncelle</button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
