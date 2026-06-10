<?php use function App\e; use App\Icon; ?>
<div class="card">
  <div class="card-head">
    <div>
      <div class="card-title">Gönderilen E-postalar</div>
      <div class="list-sub" style="margin-top:3px">Tüm bildirim ve ihtar e-postalarının kaydı.</div>
    </div>
  </div>
  <?php if (!$log): ?>
  <div class="empty"><?= Icon::svg('mail') ?>Henüz e-posta gönderilmedi.</div>
  <?php else: ?>
  <div>
    <?php foreach ($log as $m): ?>
    <details class="detail">
      <summary>
        <div class="list-row">
          <div>
            <div class="list-title"><?= e($m['subject']) ?></div>
            <div class="list-sub"><?= e($m['to']) ?> · <?= e($m['created_at']) ?><?= !empty($m['method']) ? ' · ' . strtoupper($m['method']) : '' ?></div>
          </div>
          <span class="badge <?= $m['sent'] ? 'green' : 'gray' ?>"><?= $m['sent'] ? 'Gönderildi' : 'Başarısız' ?></span>
        </div>
      </summary>
      <div class="mail-body">
        <?php if (!empty($m['error'])): ?>
        <div class="flash error" style="margin:14px 0"><?= Icon::svg('alert', 'ico-sm') ?><span><?= e($m['error']) ?></span></div>
        <?php endif; ?>
        <div style="padding-top:14px; color:var(--text-soft)"><?= $m['body'] ?></div>
      </div>
    </details>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
