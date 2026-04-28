<?php
session_start();
ob_start();
session_destroy();
header("Refresh:2; url=kullanici_giris.php");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Çıkış — Büyülü Kütüphane</title>
	<?php include("css_uret.php"); ?>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Cinzel:wght@400;500;600&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --koyu: #0d0a1a; --altin: #c9a84c; --altin-acik: #e8d08a;
            --krem: #f5edd6; --krem-koyu: #d4c4a0;
        }
        body {
            font-family: 'IM Fell English', serif;
            background: var(--koyu);
            color: var(--krem);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        body::before {
            content: ''; position: fixed; inset: 0; pointer-events: none;
            background: radial-gradient(ellipse at 30% 40%, rgba(45,27,78,0.7) 0%, transparent 60%),
                        radial-gradient(ellipse at 70% 60%, rgba(107,26,42,0.4) 0%, transparent 50%);
        }

        .yildizlar { position: fixed; inset: 0; pointer-events: none; overflow: hidden; }
        .yildiz {
            position: absolute; width: 2px; height: 2px;
            background: var(--altin-acik); border-radius: 50%;
            animation: parlama 3s infinite;
        }
        @keyframes parlama {
            0%, 100% { opacity: 0.2; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.5); }
        }

        .kart-wrapper {
            position: relative; z-index: 10;
            width: 400px; max-width: 95vw;
            text-align: center;
        }

        .kart {
            background: linear-gradient(160deg, rgba(26,21,53,0.95), rgba(13,10,26,0.98));
            border: 1px solid rgba(201,168,76,0.25);
            border-radius: 4px;
            padding: 52px 44px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.8), inset 0 1px 0 rgba(201,168,76,0.1);
            position: relative;
            overflow: hidden;
        }

        .kart::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, var(--altin), var(--altin-acik), var(--altin), transparent);
        }

        .kose { position: absolute; width: 18px; height: 18px; border-color: var(--altin); border-style: solid; opacity: 0.4; }
        .kose-sol-ust  { top: 8px; left: 8px;   border-width: 1px 0 0 1px; }
        .kose-sag-ust  { top: 8px; right: 8px;  border-width: 1px 1px 0 0; }
        .kose-sol-alt  { bottom: 8px; left: 8px;  border-width: 0 0 1px 1px; }
        .kose-sag-alt  { bottom: 8px; right: 8px; border-width: 0 1px 1px 0; }

        .ikon {
            font-size: 52px;
            display: block;
            margin-bottom: 20px;
            animation: kapani 0.8s ease forwards;
        }
        @keyframes kapani {
            0%   { transform: translateX(0) rotate(0deg); opacity: 1; }
            50%  { transform: translateX(8px) rotate(-5deg); }
            100% { transform: translateX(40px) rotate(-10deg); opacity: 0.3; }
        }

        .baslik {
            font-family: 'Cinzel Decorative', cursive;
            color: var(--altin);
            font-size: 20px;
            margin-bottom: 12px;
            text-shadow: 0 0 20px rgba(201,168,76,0.3);
        }

        .alt-yazi {
            font-family: 'IM Fell English', serif;
            font-style: italic;
            color: var(--krem-koyu);
            font-size: 14px;
            opacity: 0.7;
            margin-bottom: 28px;
            line-height: 1.6;
        }

        .ayrac { display: flex; align-items: center; gap: 12px; margin: 0 auto 24px; }
        .ayrac::before, .ayrac::after { content: ''; flex: 1; height: 1px; background: linear-gradient(90deg, transparent, var(--altin), transparent); }
        .ayrac span { color: var(--altin); font-size: 16px; }

        .yonlendirme {
            font-family: 'Cinzel', serif;
            font-size: 12px;
            color: var(--krem-koyu);
            opacity: 0.5;
            letter-spacing: 0.1em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .nokta { display: inline-block; animation: yanip 1.2s infinite; }
        .nokta:nth-child(2) { animation-delay: 0.2s; }
        .nokta:nth-child(3) { animation-delay: 0.4s; }
        @keyframes yanip { 0%,80%,100%{opacity:0.2} 40%{opacity:1} }

        .giris-link {
            display: inline-block;
            margin-top: 20px;
            padding: 8px 20px;
            background: transparent;
            border: 1px solid rgba(201,168,76,0.25);
            border-radius: 3px;
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.1em;
            text-decoration: none;
            transition: all 0.3s;
            opacity: 0.6;
        }
        .giris-link:hover { border-color: var(--altin); color: var(--altin); opacity: 1; }
    </style>
</head>
<body>

<div class="yildizlar" id="yildizlar"></div>

<div class="kart-wrapper">
    <div class="kart">
        <div class="kose kose-sol-ust"></div>
        <div class="kose kose-sag-ust"></div>
        <div class="kose kose-sol-alt"></div>
        <div class="kose kose-sag-alt"></div>

        <span class="ikon">🚪</span>
        <h1 class="baslik">Güvenli Çıkış</h1>

        <div class="ayrac"><span>✦</span></div>

        <p class="alt-yazi">
            "Kitaplar kapanır, ama büyü devam eder..."<br>
            Tekrar görüşmek üzere, büyücü.
        </p>

        <div class="yonlendirme">
            Giriş sayfasına yönlendiriliyorsunuz
            <span class="nokta">.</span><span class="nokta">.</span><span class="nokta">.</span>
        </div>

        <a href="kullanici_giris.php" class="giris-link">Hemen Giriş Yap →</a>
    </div>
</div>

<script>
const kap = document.getElementById('yildizlar');
for(let i = 0; i < 60; i++) {
    const y = document.createElement('div');
    y.className = 'yildiz';
    y.style.cssText = `
        left: ${Math.random()*100}%;
        top: ${Math.random()*100}%;
        animation-delay: ${Math.random()*4}s;
        animation-duration: ${2+Math.random()*3}s;
        opacity: ${0.1 + Math.random()*0.4};
    `;
    kap.appendChild(y);
}
</script>

</body>
</html>
