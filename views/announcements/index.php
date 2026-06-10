<?php use function App\e; use function App\timeAgo; use function App\csrf; use App\Icon; ?>
<div class="cols">
  <?php if ($isAdmin): ?>
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Yeni Duyuru</div></div>
      <div class="card-body">
        <form method="post" action="/announcements">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Başlık</label><input class="input" type="text" name="title" required placeholder="Örn: Asansör bakımı"></div>
          <div class="field"><label>İçerik</label><textarea class="input" name="body" required placeholder="Duyuru metni..."></textarea></div>
          <div class="field">
            <label class="switch"><input type="checkbox" name="notify" value="1"><span>Tüm sakinlere e-posta gönder</span></label>
          </div>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('megaphone', 'ico-sm') ?>Yayınla</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Duyurular <span class="faint" style="font-weight:400">· <?= count($items) ?></span></div></div>
      <?php if (!$items): ?>
      <div class="empty"><?= Icon::svg('megaphone') ?>Henüz duyuru yok.</div>
      <?php else: ?>
      <div class="card-body" style="display:flex; flex-direction:column; gap:14px">
        <?php foreach ($items as $a): ?>
        <div style="border:1px solid var(--border); border-radius:10px; padding:16px 18px; background:var(--surface-2)">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px">
            <div class="t-strong" style="font-size:15px"><?= e($a['title']) ?></div>
            <?php if ($isAdmin): ?>
            <form method="post" action="/announcements/<?= $a['id'] ?>/delete" onsubmit="return confirm('Silinsin mi?')">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <button class="btn-icon" title="Sil"><?= Icon::svg('trash', 'ico-sm') ?></button>
            </form>
            <?php endif; ?>
          </div>
          <div class="muted" style="margin-top:8px; white-space:pre-wrap; line-height:1.6"><?= nl2br(e($a['body'])) ?></div>
          <div class="list-sub" style="margin-top:12px; display:flex; align-items:center; gap:6px">
            <?= Icon::svg('user', 'ico-sm') ?><?= e($a['author']) ?> · <?= timeAgo($a['created_at']) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
