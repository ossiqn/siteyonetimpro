<?php use function App\e; use function App\timeAgo; use function App\csrf; use App\Icon; ?>
<div class="cols">
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Yeni Talep</div></div>
      <div class="card-body">
        <form method="post" action="/tickets">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field">
            <label>Kategori</label>
            <select name="category" class="input">
              <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Konu</label><input class="input" type="text" name="subject" required placeholder="Kısa başlık"></div>
          <div class="field"><label>Açıklama</label><textarea class="input" name="message" required placeholder="Talebinizi detaylı yazın..."></textarea></div>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('send', 'ico-sm') ?>Talep Oluştur</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Taleplerim <span class="faint" style="font-weight:400">· <?= count($tickets) ?></span></div></div>
      <?php if (!$tickets): ?>
      <div class="empty"><?= Icon::svg('ticket') ?>Henüz talebiniz yok.</div>
      <?php else: ?>
      <div class="card-body" style="display:flex; flex-direction:column; gap:12px">
        <?php foreach ($tickets as $t):
          $badge = ['open' => 'amber', 'progress' => 'blue', 'closed' => 'green'][$t['status']] ?? 'gray'; ?>
        <div style="border:1px solid var(--border); border-radius:10px; padding:16px 18px">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap">
            <div>
              <div class="t-strong"><?= e($t['subject']) ?></div>
              <div class="list-sub" style="margin-top:3px"><span class="badge gray"><?= e($t['category']) ?></span> · <?= timeAgo($t['created_at']) ?></div>
            </div>
            <span class="badge <?= $badge ?>"><?= e($statuses[$t['status']] ?? $t['status']) ?></span>
          </div>
          <div class="muted" style="margin-top:10px; white-space:pre-wrap"><?= nl2br(e($t['message'])) ?></div>
          <?php if (!empty($t['reply'])): ?>
          <div style="margin-top:12px; padding:12px 14px; background:var(--surface-2); border-radius:8px; border-left:3px solid var(--primary)">
            <div class="list-sub" style="font-weight:600; color:var(--primary); margin-bottom:4px">Yönetici Yanıtı</div>
            <div class="muted" style="white-space:pre-wrap"><?= nl2br(e($t['reply'])) ?></div>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
