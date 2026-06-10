<?php use function App\e; use function App\money; use function App\csrf; use App\Icon; ?>
<div class="stat-row">
  <?php
  $cards = [['Kalem', $totals['count'], 'blue', 'box'], ['Toplam Adet', $totals['qty'], 'blue', 'layers'], ['Toplam Değer', money($totals['value']), 'green', 'wallet'], ['Sorunlu', $totals['issues'], 'amber', 'alert']];
  foreach ($cards as [$l, $v, $c, $i]): ?>
  <div class="stat"><div class="stat-top"><div class="stat-ico <?= $c ?>"><?= Icon::svg($i, 'ico') ?></div></div><div class="stat-value" style="font-size:20px"><?= e((string) $v) ?></div><div class="stat-label"><?= $l ?></div></div>
  <?php endforeach; ?>
</div>

<div class="cols">
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Yeni Demirbaş</div></div>
      <div class="card-body">
        <form method="post" action="/assets">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Ad</label><input class="input" type="text" name="name" required placeholder="Örn: Çim biçme makinesi"></div>
          <div class="field"><label>Kategori</label><select name="category" class="input"><?php foreach ($categories as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
          <div class="field-row">
            <div class="field"><label>Adet</label><input class="input" type="number" name="quantity" min="1" value="1"></div>
            <div class="field"><label>Birim Değer</label><input class="input" type="text" name="value" placeholder="0,00"></div>
          </div>
          <div class="field"><label>Konum</label><input class="input" type="text" name="location" placeholder="Örn: Depo / Bahçe"></div>
          <div class="field-row">
            <div class="field"><label>Alış Tarihi</label><input class="input" type="date" name="purchase_date"></div>
            <div class="field"><label>Durum</label><select name="status" class="input"><?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
          </div>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('plus', 'ico-sm') ?>Ekle</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Envanter</div></div>
      <?php if (!$items): ?>
      <div class="empty"><?= Icon::svg('box') ?>Henüz demirbaş kaydı yok.</div>
      <?php else: ?>
      <table class="responsive-table">
        <thead><tr><th>Demirbaş</th><th>Konum</th><th>Adet</th><th>Değer</th><th>Durum</th><th></th></tr></thead>
        <tbody>
          <?php $badge = ['active' => 'green', 'broken' => 'amber', 'scrap' => 'red']; foreach ($items as $a): ?>
          <tr>
            <td class="t-strong"><span class="cell-label">Demirbaş</span><?= e($a['name']) ?><div class="list-sub"><?= e($a['category']) ?></div></td>
            <td class="muted"><span class="cell-label">Konum</span><?= e($a['location'] ?: '—') ?></td>
            <td><span class="cell-label">Adet</span><?= (int) $a['quantity'] ?></td>
            <td class="t-strong"><span class="cell-label">Değer</span><?= money((float) $a['value'] * (int) $a['quantity']) ?></td>
            <td><span class="cell-label">Durum</span><span class="badge <?= $badge[$a['status']] ?? 'gray' ?>"><?= e($statuses[$a['status']] ?? $a['status']) ?></span></td>
            <td class="num">
              <form method="post" action="/assets/<?= $a['id'] ?>/delete" onsubmit="return confirm('Silinsin mi?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="btn-icon"><?= Icon::svg('trash', 'ico-sm') ?></button></form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
