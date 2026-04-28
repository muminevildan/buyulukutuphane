<?php
session_start();
ob_start();
session_destroy();
header("Refresh:2; url=index.php");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="style.css">
    <title>Çıkış Sayfası</title>
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .merkez-kart {
            background: rgba(255,255,255,0.55);
            border-radius: 24px;
            padding: 48px 44px;
            border: 1.5px solid rgba(210,185,235,0.35);
            box-shadow: 0 8px 32px rgba(180,160,220,0.14);
            text-align: center;
            width: 340px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
        }
    body,td,th {
    font-family: Nunito, sans-serif;
}
    </style>
</head>
<body>
    <div class="merkez-kart">
        <div style="font-size:42px">🚪</div>
        <h2>Güvenli Çıkış Yapıldı</h2>
        <p style="font-size:14px; color:#8a7aaa;">
            Giriş Sayfasına Yönlendiriliyorsunuz
            <span class="nokta">.</span><span class="nokta">.</span><span class="nokta">.</span>
        </p>
    </div>
</body>
</html>