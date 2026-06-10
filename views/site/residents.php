<?php use function App\e; use function App\csrf; use App\Icon; ?>
<div class="cols">
  <div class="col-side">
    <div class="card">
      <div class="card-head"><div class="card-title">Yeni Sakin</div></div>
      <div class="card-body">
        <form method="post" action="/residents">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <div class="field"><label>Ad Soyad</label><input class="input" type="text" name="name" required></div>
          <div class="field"><label>E-posta</label><input class="input" type="email" name="email" required></div>
          <div class="field"><label>Telefon</label><input class="input" type="text" name="phone"></div>
          <div class="field">
            <label>Tip</label>
            <select name="role" class="input">
              <option value="owner">Mal Sahibi</option>
              <option value="tenant">Kiracı</option>
            </select>
          </div>
          <div class="field"><label>Giriş Şifresi</label><input class="input" type="text" name="password" required placeholder="En az 4 karakter"></div>
          <button type="submit" class="btn btn-primary btn-block"><?= Icon::svg('plus', 'ico-sm') ?>Sakin Ekle</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-main">
    <div class="card">
      <div class="card-head"><div class="card-title">Sakinler <span class="faint" style="font-weight:400">· <?= count($users) ?></span></div></div>
      <?php if (!$users): ?>
      <div class="empty"><?= Icon::svg('users') ?>Henüz sakin eklenmemiş.</div>
      <?php else: ?>
      <div>
        <?php foreach ($users as $u): ?>
        <div class="list-row">
          <div class="list-main">
            <div class="user-avatar" style="background:var(--primary)"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></div>
            <div>
              <div class="list-title"><?= e($u['name']) ?></div>
              <div class="list-sub"><?= e($u['email']) ?><?= $u['phone'] ? ' · ' . e($u['phone']) : '' ?></div>
            </div>
          </div>
          <div style="display:flex; align-items:center; gap:12px">
            <span class="badge <?= $u['role'] === 'owner' ? 'blue' : 'amber' ?>"><?= $u['role'] === 'owner' ? 'Mal Sahibi' : 'Kiracı' ?></span>
            <form method="post" action="/residents/<?= $u['id'] ?>/delete" onsubmit="return confirm('Bu sakini silmek istediğinize emin misiniz?')">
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
