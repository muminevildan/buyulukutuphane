<?php
session_start();
if(isset($_SESSION["kullanici_id"])) {
    header("location:anasayfa.php");
    exit();
}
include("vt_baglan.php");

$hata = "";
$basari = "";

// GİRİŞ
if(isset($_POST["giris"])) {
    $kadi  = mysqli_real_escape_string($baglanti, $_POST["kullanici_adi"]);
    $sifre = $_POST["sifre"];
    $sorgu = mysqli_query($baglanti, "SELECT * FROM kullanicilar WHERE kullanici_adi='$kadi'");
    $kullanici = mysqli_fetch_array($sorgu);
    if($kullanici && password_verify($sifre, $kullanici["sifre"])) {
        $_SESSION["kullanici_id"] = $kullanici["id"];
        $_SESSION["kullanici_adi"] = $kullanici["kullanici_adi"];
        $_SESSION["ad_soyad"] = $kullanici["ad_soyad"];
        header("location:anasayfa.php");
        exit();
    } else {
        $hata = "Kullanıcı adı veya şifre hatalı!";
    }
}

// KAYIT
if(isset($_POST["kayit"])) {
    $ad    = mysqli_real_escape_string($baglanti, $_POST["ad_soyad"]);
    $kadi  = mysqli_real_escape_string($baglanti, $_POST["yeni_kullanici_adi"]);
    $email = mysqli_real_escape_string($baglanti, $_POST["email"]);
    $sifre = password_hash($_POST["yeni_sifre"], PASSWORD_DEFAULT);
    $kontrol = mysqli_query($baglanti, "SELECT id FROM kullanicilar WHERE kullanici_adi='$kadi'");
    if(mysqli_num_rows($kontrol) > 0) {
        $hata = "Bu kullanıcı adı zaten alınmış!";
    } else {
        $ekle = mysqli_query($baglanti, "INSERT INTO kullanicilar (ad_soyad, kullanici_adi, email, sifre) VALUES ('$ad','$kadi','$email','$sifre')");
        if($ekle) {
            $basari = "Kayıt başarılı! Giriş yapabilirsiniz.";
        } else {
            $hata = "Bir hata oluştu, tekrar deneyin.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Büyülü Kütüphane — Giriş</title>
	<?php include("css_uret.php"); ?>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Cinzel:wght@400;500;600&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --koyu: #0d0a1a;
            --lacivert: #1a1535;
            --bordo: #6b1a2a;
            --altin: #c9a84c;
            --altin-acik: #e8d08a;
            --krem: #f5edd6;
            --krem-koyu: #d4c4a0;
            --mor: #2d1b4e;
        }

        body {
            font-family: 'IM Fell English', serif;
            background-color: var(--koyu);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Arka plan yıldızlar */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: 
                radial-gradient(ellipse at 20% 50%, rgba(45,27,78,0.8) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 20%, rgba(107,26,42,0.4) 0%, transparent 50%),
                radial-gradient(ellipse at 60% 80%, rgba(26,21,53,0.9) 0%, transparent 60%);
            pointer-events: none;
        }

        /* Yıldız parçacıkları */
        .yildizlar {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
        }

        .yildiz {
            position: absolute;
            width: 2px;
            height: 2px;
            background: var(--altin-acik);
            border-radius: 50%;
            animation: parlama 3s infinite;
        }

        @keyframes parlama {
            0%, 100% { opacity: 0.2; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.5); }
        }

        /* Ana kart */
        .kart-wrapper {
            position: relative;
            z-index: 10;
            width: 480px;
            max-width: 95vw;
        }

        .baslik-alan {
            text-align: center;
            margin-bottom: 8px;
        }

        .baslik-ikon {
            font-size: 48px;
            display: block;
            margin-bottom: 8px;
            animation: yuzer 3s ease-in-out infinite;
        }

        @keyframes yuzer {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        .baslik {
            font-family: 'Cinzel Decorative', cursive;
            color: var(--altin);
            font-size: 22px;
            letter-spacing: 0.05em;
            text-shadow: 0 0 20px rgba(201,168,76,0.5), 0 0 40px rgba(201,168,76,0.2);
            margin-bottom: 4px;
        }

        .alt-baslik {
            font-family: 'Cinzel', serif;
            color: var(--krem-koyu);
            font-size: 12px;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }

        /* Ayraç */
        .ayrac {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 16px 0;
        }
        .ayrac::before, .ayrac::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--altin), transparent);
        }
        .ayrac span {
            color: var(--altin);
            font-size: 18px;
        }

        /* Kart */
        .kart {
            background: linear-gradient(160deg, rgba(26,21,53,0.95) 0%, rgba(13,10,26,0.98) 100%);
            border: 1px solid rgba(201,168,76,0.3);
            border-radius: 4px;
            padding: 36px 40px;
            box-shadow: 
                0 0 0 1px rgba(201,168,76,0.1),
                0 20px 60px rgba(0,0,0,0.8),
                inset 0 1px 0 rgba(201,168,76,0.15);
            position: relative;
            overflow: hidden;
        }

        .kart::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--altin), var(--altin-acik), var(--altin), transparent);
        }

        /* Köşe süsler */
        .kose {
            position: absolute;
            width: 20px;
            height: 20px;
            border-color: var(--altin);
            border-style: solid;
            opacity: 0.5;
        }
        .kose-sol-ust  { top: 8px; left: 8px;  border-width: 1px 0 0 1px; }
        .kose-sag-ust  { top: 8px; right: 8px; border-width: 1px 1px 0 0; }
        .kose-sol-alt  { bottom: 8px; left: 8px;  border-width: 0 0 1px 1px; }
        .kose-sag-alt  { bottom: 8px; right: 8px; border-width: 0 1px 1px 0; }

        /* Tab butonlar */
        .tab-butonlar {
            display: flex;
            gap: 0;
            margin-bottom: 28px;
            border: 1px solid rgba(201,168,76,0.25);
            border-radius: 3px;
            overflow: hidden;
        }

        .tab-btn {
            flex: 1;
            padding: 10px;
            background: transparent;
            border: none;
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 13px;
            letter-spacing: 0.1em;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .tab-btn.aktif {
            background: linear-gradient(135deg, rgba(201,168,76,0.2), rgba(201,168,76,0.05));
            color: var(--altin);
        }

        .tab-btn.aktif::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 2px;
            background: var(--altin);
        }

        /* Form */
        .form-grup {
            margin-bottom: 16px;
        }

        .form-grup label {
            display: block;
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.15em;
            color: var(--altin-acik);
            margin-bottom: 6px;
            text-transform: uppercase;
        }

        .form-grup input {
            width: 100%;
            padding: 10px 14px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(201,168,76,0.25);
            border-radius: 3px;
            color: var(--krem);
            font-family: 'IM Fell English', serif;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-grup input:focus {
            border-color: rgba(201,168,76,0.6);
            box-shadow: 0 0 0 3px rgba(201,168,76,0.08), 0 0 15px rgba(201,168,76,0.1);
        }

        .form-grup input::placeholder {
            color: rgba(245,237,214,0.25);
            font-style: italic;
        }

        /* Buton */
        .buton {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #8b6914, #c9a84c, #8b6914);
            background-size: 200% 100%;
            border: 1px solid var(--altin);
            border-radius: 3px;
            color: var(--koyu);
            font-family: 'Cinzel', serif;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 8px;
            position: relative;
            overflow: hidden;
        }

        .buton:hover {
            background-position: right center;
            box-shadow: 0 0 20px rgba(201,168,76,0.3);
            transform: translateY(-1px);
        }

        .buton:active { transform: translateY(0); }

        /* Mesajlar */
        .hata-mesaj {
            background: rgba(107,26,42,0.4);
            border: 1px solid rgba(180,50,70,0.4);
            border-radius: 3px;
            padding: 10px 14px;
            color: #f4a0b0;
            font-size: 13px;
            margin-bottom: 16px;
            text-align: center;
        }

        .basari-mesaj {
            background: rgba(26,107,42,0.3);
            border: 1px solid rgba(50,150,70,0.4);
            border-radius: 3px;
            padding: 10px 14px;
            color: #90d4a0;
            font-size: 13px;
            margin-bottom: 16px;
            text-align: center;
        }

        /* Misafir linki */
        .misafir-link {
            text-align: center;
            margin-top: 20px;
        }

        .misafir-link a {
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.1em;
            text-decoration: none;
            opacity: 0.6;
            transition: opacity 0.2s;
        }

        .misafir-link a:hover { opacity: 1; color: var(--altin-acik); }

        /* Form gizle/göster */
        .form-panel { display: none; }
        .form-panel.aktif { display: block; }
    body,td,th {
    font-family: "IM Fell English", serif;
}
    </style>
</head>
<body>

<!-- Yıldızlar -->
<div class="yildizlar" id="yildizlar"></div>

<div class="kart-wrapper">
    <div class="baslik-alan">
        <span class="baslik-ikon">🦉</span>
        <h1 class="baslik">Büyülü Kütüphane</h1>
        <p class="alt-baslik">Kitapların Sihirli Dünyası</p>
    </div>

    <div class="ayrac"><span>✦</span></div>

    <div class="kart">
        <div class="kose kose-sol-ust"></div>
        <div class="kose kose-sag-ust"></div>
        <div class="kose kose-sol-alt"></div>
        <div class="kose kose-sag-alt"></div>

        <div class="tab-butonlar">
            <button class="tab-btn aktif" onclick="tabDegistir('giris', this)">⚡ Giriş Yap</button>
            <button class="tab-btn" onclick="tabDegistir('kayit', this)">📜 Kayıt Ol</button>
        </div>

        <?php if($hata): ?>
            <div class="hata-mesaj">⚠️ <?php echo $hata; ?></div>
        <?php endif; ?>
        <?php if($basari): ?>
            <div class="basari-mesaj">✓ <?php echo $basari; ?></div>
        <?php endif; ?>

        <!-- GİRİŞ FORMU -->
        <div class="form-panel aktif" id="panel-giris">
            <form method="POST">
                <div class="form-grup">
                    <label>Kullanıcı Adı</label>
                    <input type="text" name="kullanici_adi" placeholder="Kullanıcı adınız...">
                </div>
                <div class="form-grup">
                    <label>Şifre</label>
                    <input type="password" name="sifre" placeholder="Şifreniz...">
                </div>
                <button type="submit" name="giris" class="buton">✦ Kapıyı Aç</button>
            </form>
        </div>

        <!-- KAYIT FORMU -->
        <div class="form-panel" id="panel-kayit">
            <form method="POST">
                <div class="form-grup">
                    <label>Ad Soyad</label>
                    <input type="text" name="ad_soyad" placeholder="Adınız ve soyadınız...">
                </div>
                <div class="form-grup">
                    <label>Kullanıcı Adı</label>
                    <input type="text" name="yeni_kullanici_adi" placeholder="Bir kullanıcı adı seçin...">
                </div>
                <div class="form-grup">
                    <label>E-posta</label>
                    <input type="email" name="email" placeholder="E-posta adresiniz...">
                </div>
                <div class="form-grup">
                    <label>Şifre</label>
                    <input type="password" name="yeni_sifre" placeholder="Güçlü bir şifre seçin...">
                </div>
                <button type="submit" name="kayit" class="buton">📜 Büyülü Kitaba Kaydol</button>
            </form>
        </div>

        <div class="misafir-link">
            <a href="anasayfa.php">Giriş yapmadan devam et →</a>
        </div>
    </div>
</div>

<script>
// Yıldız oluştur
const kap = document.getElementById('yildizlar');
for(let i = 0; i < 80; i++) {
    const y = document.createElement('div');
    y.className = 'yildiz';
    y.style.cssText = `
        left: ${Math.random()*100}%;
        top: ${Math.random()*100}%;
        animation-delay: ${Math.random()*4}s;
        animation-duration: ${2+Math.random()*3}s;
        width: ${Math.random() > 0.8 ? 3 : 2}px;
        height: ${Math.random() > 0.8 ? 3 : 2}px;
        opacity: ${0.2 + Math.random()*0.5};
    `;
    kap.appendChild(y);
}

// Tab değiştir
function tabDegistir(panel, btn) {
    document.querySelectorAll('.form-panel').forEach(p => p.classList.remove('aktif'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('aktif'));
    document.getElementById('panel-' + panel).classList.add('aktif');
    btn.classList.add('aktif');
}
</script>
</body>
</html>
