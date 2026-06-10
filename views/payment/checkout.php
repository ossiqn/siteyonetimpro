<?php use function App\e; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Güvenli Ödeme</title>
<link rel="stylesheet" href="/app.css">
<script src="https://www.paytr.com/js/iframeResizer.min.js"></script>
</head>
<body style="background:var(--bg)">
<div style="max-width:760px; margin:0 auto; padding:24px 16px">
  <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px">
    <div class="t-strong" style="font-size:16px">Güvenli Ödeme</div>
    <a href="/my" class="btn btn-light btn-sm">Vazgeç</a>
  </div>
  <div class="card" style="overflow:hidden">
    <iframe src="https://www.paytr.com/odeme/guvenli/<?= e($token) ?>" id="paytriframe" frameborder="0" scrolling="no" style="width:100%"></iframe>
  </div>
</div>
<script>iFrameResize({}, '#paytriframe');</script>
</body>
</html>
