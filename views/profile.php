<?php use function App\e; use function App\csrf; use App\Icon; ?>
<?php $roleLabel = ['admin' => 'Yönetici', 'owner' => 'Mal Sahibi', 'tenant' => 'Kiracı'][$me['role']] ?? ''; ?>
<div class="cols">
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Profil Bilgileri</div></div>
      <div class="card-body">
        <div style="display:flex; align-items:center; gap:14px; margin-bottom:22px">
          <div class="user-avatar" style="width:52px; height:52px; font-size:20px"><?= e(mb_strtoupper(mb_substr($me['name'], 0, 1))) ?></div>
          <div>
            <div class="t-strong" style="font-size:16px"><?= e($me['name']) ?></div>
            <div class="list-sub"><span class="badge blue"><?= e($roleLabel) ?></span></div>
          </div>
        </div>
        <form method="post" action="/profile">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Ad Soyad</label><input class="input" type="text" name="name" required value="<?= e($me['name']) ?>"></div>
          <div class="field"><label>E-posta</label><input class="input" type="email" value="<?= e($me['email']) ?>" disabled></div>
          <div class="field"><label>Telefon</label><input class="input" type="text" name="phone" value="<?= e($me['phone'] ?? '') ?>"></div>
          <button type="submit" class="btn btn-primary"><?= Icon::svg('check', 'ico-sm') ?>Kaydet</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Şifre Değiştir</div></div>
      <div class="card-body">
        <form method="post" action="/profile/password">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Mevcut Şifre</label><input class="input" type="password" name="current" required autocomplete="current-password"></div>
          <div class="field"><label>Yeni Şifre</label><input class="input" type="password" name="new" required autocomplete="new-password" placeholder="En az 4 karakter"></div>
          <button type="submit" class="btn btn-dark btn-block"><?= Icon::svg('key', 'ico-sm') ?>Şifreyi Güncelle</button>
        </form>
      </div>
    </div>
  </div>
</div>
