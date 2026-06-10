<?php use function App\e; use function App\timeAgo; use App\Activity; use App\Icon; ?>
<div class="card">
  <div class="card-head"><div class="card-title">İşlem Geçmişi <span class="faint" style="font-weight:400">· son <?= count($items) ?> kayıt</span></div></div>
  <?php if (!$items): ?>
  <div class="empty"><?= Icon::svg('history') ?>Henüz işlem kaydı yok.</div>
  <?php else: ?>
  <div class="card-body">
    <?php foreach ($items as $a): ?>
    <div class="feed-item">
      <div class="feed-dot stat-ico blue"><?= Icon::svg(Activity::icon($a['action']), 'ico-sm') ?></div>
      <div style="flex:1; min-width:0">
        <div class="t-strong" style="font-size:13.5px"><?= e($a['detail'] ?: $a['action']) ?></div>
        <div class="list-sub"><?= e($a['user_name']) ?> · <?= timeAgo($a['created_at']) ?><?= $a['ip'] ? ' · ' . e($a['ip']) : '' ?></div>
      </div>
      <div class="faint" style="font-size:12px; white-space:nowrap"><?= date('d.m H:i', strtotime($a['created_at'])) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
