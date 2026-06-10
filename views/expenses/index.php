<?php use function App\e; use function App\money; use function App\csrf; use App\Icon; ?>
<div class="cols">
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Yeni Gider</div></div>
      <div class="card-body">
        <form method="post" action="/expenses"<?= $invoiceOn ? ' enctype="multipart/form-data"' : '' ?>>
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Açıklama</label><input class="input" type="text" name="title" required placeholder="Örn: Asansör bakımı"></div>
          <div class="field">
            <label>Kategori</label>
            <select name="category" class="input">
              <?php foreach (['Temizlik','Bakım & Onarım','Elektrik','Su','Asansör','Güvenlik','Bahçe','Personel','Diğer'] as $c): ?>
              <option value="<?= e($c) ?>"><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Tutar (TL)</label><input class="input" type="text" name="amount" required placeholder="0,00"></div>
          <div class="field"><label>Tarih</label><input class="input" type="date" name="date" required value="<?= date('Y-m-d') ?>"></div>
          <?php if ($invoiceOn): ?>
          <div class="field"><label>Fatura / Fiş (opsiyonel)</label><input class="input" type="file" name="invoice" accept="image/*,application/pdf" style="padding:8px"></div>
          <?php endif; ?>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('plus', 'ico-sm') ?>Gider Ekle</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-main">
    <div class="card">
      <div class="card-head">
        <div class="card-title">Giderler</div>
        <div style="display:flex; align-items:center; gap:14px">
          <div style="text-align:right">
            <div class="faint" style="font-size:12px">Toplam</div>
            <div class="t-strong" style="color:var(--red)"><?= money($total) ?></div>
          </div>
          <?php if ($expenses): ?>
          <a href="/export/expenses" class="btn btn-light btn-sm"><?= Icon::svg('download', 'ico-sm') ?>CSV</a>
          <?php endif; ?>
        </div>
      </div>
      <?php if (!$expenses): ?>
      <div class="empty"><?= Icon::svg('receipt') ?>Henüz gider kaydı yok.</div>
      <?php else: ?>
      <div>
        <?php foreach ($expenses as $ex): ?>
        <div class="list-row">
          <div>
            <div class="list-title"><?= e($ex['title']) ?></div>
            <div class="list-sub"><span class="badge gray"><?= e($ex['category']) ?></span> · <?= date('d.m.Y', strtotime($ex['date'])) ?></div>
          </div>
          <div style="display:flex; align-items:center; gap:14px">
            <?php if (!empty($ex['invoice_file'])): ?>
            <a href="/file/<?= e($ex['invoice_file']) ?>" target="_blank" class="btn btn-light btn-sm" title="Fatura"><?= Icon::svg('receipt', 'ico-sm') ?>Fatura</a>
            <?php endif; ?>
            <span class="t-strong"><?= money($ex['amount']) ?></span>
            <form method="post" action="/expenses/<?= $ex['id'] ?>/delete" onsubmit="return confirm('Silinsin mi?')">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <button class="btn-icon" title="Sil"><?= Icon::svg('trash', 'ico-sm') ?></button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
