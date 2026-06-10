<?php use function App\e; use App\Icon; use function App\csrf; ?>
<div class="cols">
  <?php if ($isAdmin): ?>
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Yeni Karar / Tutanak</div></div>
      <div class="card-body">
        <form method="post" action="/decisions">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Başlık</label><input class="input" type="text" name="title" required placeholder="Örn: Olağan toplantı"></div>
          <div class="field"><label>Toplantı Tarihi</label><input class="input" type="date" name="meeting_date" value="<?= date('Y-m-d') ?>"></div>
          <div class="field"><label>Gündem</label><textarea class="input" name="agenda" placeholder="Görüşülen konular..."></textarea></div>
          <div class="field"><label>Alınan Kararlar</label><textarea class="input" name="decisions" placeholder="Kararlar..."></textarea></div>
          <div class="field"><label>Katılımcılar</label><input class="input" type="text" name="attendees" placeholder="Ad, Ad, ..."></div>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('book', 'ico-sm') ?>Kaydet</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Kararlar <span class="faint" style="font-weight:400">· <?= count($items) ?></span></div></div>
      <?php if (!$items): ?>
      <div class="empty"><?= Icon::svg('book') ?>Henüz karar kaydı yok.</div>
      <?php else: ?>
      <div class="card-body" style="display:flex; flex-direction:column; gap:14px">
        <?php foreach ($items as $d): ?>
        <div style="border:1px solid var(--border); border-radius:10px; padding:16px 18px">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap">
            <div>
              <div class="t-strong" style="font-size:15px"><span class="badge blue"><?= e($d['no']) ?></span> <?= e($d['title']) ?></div>
              <div class="list-sub" style="margin-top:4px"><?= Icon::svg('calendar', 'ico-sm') ?> <?= date('d.m.Y', strtotime($d['meeting_date'])) ?><?= $d['attendees'] ? ' · Katılım: ' . e($d['attendees']) : '' ?></div>
            </div>
            <div style="display:flex; gap:8px">
              <a href="/decisions/<?= $d['id'] ?>/print" target="_blank" class="btn btn-light btn-sm"><?= Icon::svg('print', 'ico-sm') ?></a>
              <?php if ($isAdmin): ?>
              <form method="post" action="/decisions/<?= $d['id'] ?>/delete" onsubmit="return confirm('Silinsin mi?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="btn-icon"><?= Icon::svg('trash', 'ico-sm') ?></button></form>
              <?php endif; ?>
            </div>
          </div>
          <?php if ($d['agenda']): ?><div style="margin-top:12px"><div class="list-sub" style="font-weight:600; margin-bottom:3px">Gündem</div><div class="muted" style="white-space:pre-wrap"><?= nl2br(e($d['agenda'])) ?></div></div><?php endif; ?>
          <?php if ($d['decisions']): ?><div style="margin-top:10px"><div class="list-sub" style="font-weight:600; margin-bottom:3px">Kararlar</div><div class="muted" style="white-space:pre-wrap"><?= nl2br(e($d['decisions'])) ?></div></div><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
