<?php use function App\e; use function App\csrf; use App\Icon; ?>
<div class="card">
  <div class="card-head"><div class="card-title">Modüller</div></div>
  <div class="card-body">
    <p class="muted" style="margin-bottom:18px">İhtiyacınız olan özellikleri açın. Kapalı modüller menüde ve sakin ekranlarında görünmez.</p>
    <form method="post" action="/settings/features">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:14px">
        <?php
        $modules = [
            ['feature_auto_accrual', 'repeat', 'Otomatik Tahakkuk', 'Her ay aidatları otomatik oluştur'],
            ['feature_sms', 'message', 'SMS Bildirimi', 'İhtar ve duyuruları SMS ile gönder'],
            ['feature_invoice', 'receipt', 'Gider Faturası', 'Giderlere fatura/fiş ekle'],
            ['feature_multisite', 'layers', 'Çoklu Site', 'Tek panelden birden çok site yönet'],
            ['feature_rent', 'key', 'Kira Takibi', 'Kiracı sözleşmesi ve aylık kira takibi'],
            ['feature_decisions', 'book', 'Karar Defteri', 'Toplantı tutanakları ve kararlar'],
            ['feature_assets', 'box', 'Demirbaş / Depo', 'Envanter ve demirbaş yönetimi'],
            ['feature_budget', 'target', 'Bütçe Planlama', 'Yıllık bütçe hedefi ve gerçekleşen karşılaştırması'],
        ];
        foreach ($modules as [$key, $icon, $name, $desc]): ?>
        <label style="display:flex; gap:12px; align-items:flex-start; border:1px solid var(--border); border-radius:10px; padding:14px; cursor:pointer">
          <input type="checkbox" name="<?= $key ?>" <?= $s[$key] ? 'checked' : '' ?> style="width:18px; height:18px; accent-color:var(--primary); margin-top:2px">
          <div>
            <div class="t-strong" style="display:flex; align-items:center; gap:7px"><?= Icon::svg($icon, 'ico-sm') ?><?= e($name) ?></div>
            <div class="list-sub" style="margin-top:3px"><?= e($desc) ?></div>
          </div>
        </label>
        <?php endforeach; ?>
      </div>
      <div class="field-row" style="margin-top:16px; align-items:flex-end">
        <div class="field" style="margin:0; max-width:220px">
          <label>Tahakkuk Günü (ayın kaçı)</label>
          <input class="input" type="number" name="accrual_day" min="1" max="28" value="<?= e((string)($s['accrual_day'] ?? 1)) ?>">
        </div>
        <button type="submit" class="btn btn-primary"><?= Icon::svg('toggle', 'ico-sm') ?>Modülleri Kaydet</button>
      </div>
    </form>
  </div>
</div>

<div class="cols">
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">SMTP E-posta Ayarları</div></div>
      <div class="card-body">
        <p class="muted" style="margin-bottom:20px">Bildirim ve ihtar e-postalarının gönderileceği SMTP sunucusunu yapılandırın. Boş bırakılırsa sunucunun yerel mail fonksiyonu kullanılır.</p>
        <form method="post" action="/settings">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field">
            <label class="switch">
              <input type="checkbox" name="smtp_enabled" <?= $s['smtp_enabled'] ? 'checked' : '' ?>>
              <span>SMTP ile gönderimi etkinleştir</span>
            </label>
          </div>
          <div class="field">
            <label>SMTP Sunucu</label>
            <input class="input" type="text" name="smtp_host" value="<?= e($s['smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com">
          </div>
          <div class="field-row">
            <div class="field">
              <label>Port</label>
              <input class="input" type="number" name="smtp_port" value="<?= e((string)($s['smtp_port'] ?? 587)) ?>" placeholder="587">
            </div>
            <div class="field">
              <label>Şifreleme</label>
              <select name="smtp_secure" class="input">
                <option value="tls" <?= ($s['smtp_secure'] ?? '') === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option>
                <option value="ssl" <?= ($s['smtp_secure'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
                <option value="none" <?= ($s['smtp_secure'] ?? '') === 'none' ? 'selected' : '' ?>>Yok</option>
              </select>
            </div>
          </div>
          <div class="field">
            <label>Kullanıcı Adı</label>
            <input class="input" type="text" name="smtp_user" value="<?= e($s['smtp_user'] ?? '') ?>" placeholder="ornek@gmail.com" autocomplete="off">
          </div>
          <div class="field">
            <label>Şifre / Uygulama Şifresi</label>
            <input class="input" type="password" name="smtp_pass" value="<?= e($s['smtp_pass'] ?? '') ?>" placeholder="••••••••" autocomplete="new-password">
            <div class="hint">Gmail için normal şifre değil, "Uygulama Şifresi" kullanın.</div>
          </div>
          <div class="field-row">
            <div class="field">
              <label>Gönderen E-posta</label>
              <input class="input" type="email" name="mail_from" value="<?= e($s['mail_from'] ?? '') ?>" placeholder="yonetim@site.com">
            </div>
            <div class="field">
              <label>Gönderen Adı</label>
              <input class="input" type="text" name="mail_from_name" value="<?= e($s['mail_from_name'] ?? '') ?>" placeholder="Site Yönetimi">
            </div>
          </div>
          <button type="submit" class="btn btn-primary"><?= Icon::svg('check', 'ico-sm') ?>Ayarları Kaydet</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Test E-postası</div></div>
      <div class="card-body">
        <p class="muted" style="margin-bottom:16px">Ayarları kaydettikten sonra bir test e-postası göndererek yapılandırmayı doğrulayın.</p>
        <form method="post" action="/settings/test">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field">
            <label>Alıcı Adresi</label>
            <input class="input" type="email" name="test_email" required placeholder="test@ornek.com">
          </div>
          <button type="submit" class="btn btn-dark btn-block"><?= Icon::svg('send', 'ico-sm') ?>Test Gönder</button>
        </form>
      </div>
    </div>
    <div class="card" style="margin-top:18px">
      <div class="card-body">
        <div class="list-sub" style="line-height:1.7">
          <strong style="color:var(--text)">Gmail için hızlı kurulum</strong><br>
          Sunucu: <code>smtp.gmail.com</code><br>
          Port: <code>587</code> · STARTTLS<br>
          Kullanıcı: Gmail adresiniz<br>
          Şifre: Google Hesap &gt; Güvenlik &gt; Uygulama Şifreleri
        </div>
      </div>
    </div>
  </div>
</div>

<div class="cols" style="margin-top:22px">
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Online Ödeme (PayTR)</div></div>
      <div class="card-body">
        <?php if ($simulation): ?>
        <div class="flash error" style="margin-bottom:18px; background:var(--amber-soft); color:var(--amber); border-color:color-mix(in srgb, var(--amber) 35%, transparent)">
          <?= Icon::svg('alert', 'ico-sm') ?>
          <span>Merchant bilgileri girilmedi. Sistem şu an <strong>simülasyon modunda</strong>; ödemeler gerçek tahsilat yapmadan test edilir.</span>
        </div>
        <?php endif; ?>
        <p class="muted" style="margin-bottom:18px">PayTR mağaza bilgilerinizi girince sakinler aidatlarını kredi kartıyla online ödeyebilir.</p>
        <form method="post" action="/settings/payment">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field">
            <label class="switch"><input type="checkbox" name="paytr_enabled" <?= $s['paytr_enabled'] ? 'checked' : '' ?>><span>Online ödemeyi etkinleştir</span></label>
          </div>
          <div class="field"><label>Merchant ID</label><input class="input" type="text" name="paytr_merchant_id" value="<?= e($s['paytr_merchant_id'] ?? '') ?>" autocomplete="off"></div>
          <div class="field-row">
            <div class="field"><label>Merchant Key</label><input class="input" type="text" name="paytr_key" value="<?= e($s['paytr_key'] ?? '') ?>" autocomplete="off"></div>
            <div class="field"><label>Merchant Salt</label><input class="input" type="text" name="paytr_salt" value="<?= e($s['paytr_salt'] ?? '') ?>" autocomplete="off"></div>
          </div>
          <div class="field">
            <label class="switch"><input type="checkbox" name="paytr_test_mode" <?= $s['paytr_test_mode'] ? 'checked' : '' ?>><span>Test modu (PayTR test kartları)</span></label>
          </div>
          <button type="submit" class="btn btn-primary"><?= Icon::svg('card', 'ico-sm') ?>Ödeme Ayarlarını Kaydet</button>
        </form>
        <div class="hint" style="margin-top:14px">Bildirim (callback) adresi: <code><?= e(($_SERVER['HTTP_HOST'] ?? 'siteniz.com')) ?>/payment/callback</code> — bu adresi PayTR mağaza panelinize tanımlayın.</div>
      </div>
    </div>
  </div>
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Banka / IBAN</div></div>
      <div class="card-body">
        <p class="muted" style="margin-bottom:16px">Havale ile ödeme için sakinlere gösterilecek hesap bilgileri.</p>
        <form method="post" action="/settings/bank">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Banka Adı</label><input class="input" type="text" name="bank_name" value="<?= e($s['bank_name'] ?? '') ?>" placeholder="Örn: Ziraat Bankası"></div>
          <div class="field"><label>IBAN</label><input class="input" type="text" name="bank_iban" value="<?= e($s['bank_iban'] ?? '') ?>" placeholder="TR.. .. .."></div>
          <div class="field"><label>Hesap Sahibi</label><input class="input" type="text" name="bank_holder" value="<?= e($s['bank_holder'] ?? '') ?>"></div>
          <div class="field-row">
            <div class="field"><label>İletişim Tel</label><input class="input" type="text" name="contact_phone" value="<?= e($s['contact_phone'] ?? '') ?>"></div>
            <div class="field"><label>İletişim E-posta</label><input class="input" type="email" name="contact_email" value="<?= e($s['contact_email'] ?? '') ?>"></div>
          </div>
          <button type="submit" class="btn btn-dark btn-block"><?= Icon::svg('bank', 'ico-sm') ?>Banka Bilgilerini Kaydet</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php if ($smsEnabled): ?>
<div class="cols" style="margin-top:22px">
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">SMS Ayarları</div></div>
      <div class="card-body">
        <p class="muted" style="margin-bottom:18px">SMS sağlayıcınızın bilgilerini girin. İhtar ve duyurularda SMS gönderebilirsiniz.</p>
        <form method="post" action="/settings/sms">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field">
            <label>Sağlayıcı</label>
            <select name="sms_provider" class="input">
              <option value="netgsm" <?= ($s['sms_provider'] ?? '') === 'netgsm' ? 'selected' : '' ?>>Netgsm</option>
              <option value="iletimerkezi" <?= ($s['sms_provider'] ?? '') === 'iletimerkezi' ? 'selected' : '' ?>>İletimerkezi</option>
            </select>
          </div>
          <div class="field-row">
            <div class="field"><label>Kullanıcı / API No</label><input class="input" type="text" name="sms_user" value="<?= e($s['sms_user'] ?? '') ?>" autocomplete="off"></div>
            <div class="field"><label>Şifre / API Key</label><input class="input" type="password" name="sms_pass" value="<?= e($s['sms_pass'] ?? '') ?>" autocomplete="new-password"></div>
          </div>
          <div class="field"><label>Mesaj Başlığı (onaylı)</label><input class="input" type="text" name="sms_header" value="<?= e($s['sms_header'] ?? '') ?>" placeholder="Örn: SITE ADI"></div>
          <button type="submit" class="btn btn-primary"><?= Icon::svg('message', 'ico-sm') ?>SMS Ayarlarını Kaydet</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Test SMS</div></div>
      <div class="card-body">
        <form method="post" action="/settings/sms-test">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Telefon (5xx...)</label><input class="input" type="text" name="test_phone" required placeholder="05321112233"></div>
          <button type="submit" class="btn btn-dark btn-block"><?= Icon::svg('send', 'ico-sm') ?>Test SMS Gönder</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
