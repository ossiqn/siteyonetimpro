<?php use function App\e; use function App\money; use function App\csrf; use App\Icon; ?>
<?php $owners = array_filter($users, fn($u) => $u['role'] !== 'admin'); ?>
<div class="card">
  <div class="card-head">
    <div class="card-title">Daireler <span class="faint" style="font-weight:400">· <?= count($units) ?></span></div>
    <a href="/setup" class="btn btn-light btn-sm"><?= Icon::svg('settings', 'ico-sm') ?>Site Ayarları</a>
  </div>
  <?php if (!$units): ?>
  <div class="empty"><?= Icon::svg('building') ?>Henüz daire yok. <a href="/setup" style="color:var(--primary)">Siteyi kurun.</a></div>
  <?php else: ?>
  <div class="table-wrap">
  <table style="min-width:560px">
    <thead>
      <tr><th>Daire</th><th>Mal Sahibi</th><th>Kiracı</th><th>Aidat</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($units as $u): ?>
      <tr>
        <form method="post" action="/units/<?= $u['id'] ?>/assign">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <td class="t-strong" style="white-space:nowrap"><?= e($u['label']) ?></td>
        <td>
          <select name="owner_id" class="input" style="padding:7px 10px">
            <option value="">— Yok —</option>
            <?php foreach ($owners as $o): ?>
            <option value="<?= $o['id'] ?>" <?= ($u['owner_id'] ?? null) == $o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td>
          <select name="tenant_id" class="input" style="padding:7px 10px">
            <option value="">— Yok —</option>
            <?php foreach ($owners as $o): ?>
            <option value="<?= $o['id'] ?>" <?= ($u['tenant_id'] ?? null) == $o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input class="input" type="text" name="due_amount" value="<?= e((string)($u['due_amount'] ?? 0)) ?>" style="width:96px; padding:7px 10px"></td>
        <td class="num"><button type="submit" class="btn btn-dark btn-sm">Kaydet</button></td>
        </form>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</div>
