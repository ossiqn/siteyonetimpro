<?php use function App\e; use function App\csrf; use App\Icon; ?>
<div style="max-width: 600px">
  <div class="card">
    <div class="card-head">
      <div class="card-title"><?= $config ? 'Site Ayarları' : 'Siteyi Kur' ?></div>
    </div>
    <div class="card-body">
      <p class="muted" style="margin-bottom: 20px">Blok, kat ve daire bilgilerini girin. Daireler otomatik olarak oluşturulacaktır.</p>
      <?php if ($config): ?>
      <div class="flash error" style="margin-bottom: 20px">
        <?= Icon::svg('alert', 'ico-sm') ?><span>Tekrar kaydetmek mevcut daireleri ve atamaları sıfırlar.</span>
      </div>
      <?php endif; ?>
      <form method="post" action="/setup">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <div class="field">
          <label>Site Adı</label>
          <input class="input" type="text" name="site_name" required value="<?= e($config['site_name'] ?? '') ?>" placeholder="Örn: Yeşil Vadi Sitesi">
        </div>
        <div class="field-row">
          <div class="field">
            <label>Blok Sayısı</label>
            <input class="input" type="number" name="blocks" min="1" max="26" required value="<?= e((string)($config['blocks'] ?? 1)) ?>">
          </div>
          <div class="field">
            <label>Kat Sayısı</label>
            <input class="input" type="number" name="floors" min="1" max="100" required value="<?= e((string)($config['floors'] ?? 1)) ?>">
          </div>
          <div class="field">
            <label>Kat Başı Daire</label>
            <input class="input" type="number" name="per_floor" min="1" max="50" required value="<?= e((string)($config['per_floor'] ?? 1)) ?>">
          </div>
        </div>
        <div class="field">
          <label>Varsayılan Aylık Aidat (TL)</label>
          <input class="input" type="text" name="default_due" required value="<?= e((string)($config['default_due'] ?? '')) ?>" placeholder="500">
          <div class="hint">Her daire için ayrıca özelleştirilebilir.</div>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?= $config ? 'Güncelle ve Daireleri Yeniden Oluştur' : 'Siteyi Kur' ?></button>
      </form>
    </div>
  </div>
  <?php if (!$config): ?>
  <div class="card">
    <div class="card-body" style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap">
      <div>
        <div class="t-strong">Hızlıca denemek ister misiniz?</div>
        <div class="list-sub" style="margin-top:3px">Örnek site, sakinler, aidat ve giderlerle dolu bir demo yükleyin.</div>
      </div>
      <form method="post" action="/demo">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <button class="btn btn-light"><?= Icon::svg('download', 'ico-sm') ?>Demo Verisi Yükle</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>
