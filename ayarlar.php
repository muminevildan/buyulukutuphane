<?php
session_start();
ob_start();
if(!isset($_SESSION["kullanici"])) {
    header("location:index.php");
    exit();
}
include("vt_baglan.php");

$sorgu = mysqli_query($baglanti, "SELECT * FROM site_ayarlari WHERE id=1");
$ayar  = mysqli_fetch_assoc($sorgu);

$mesaj = '';
$mesaj_tur = '';

if($_POST) {
    $site_baslik        = mysqli_real_escape_string($baglanti, $_POST['site_baslik']);
    $arka_plan          = mysqli_real_escape_string($baglanti, $_POST['arka_plan_rengi']);
    $navbar_rengi       = mysqli_real_escape_string($baglanti, $_POST['navbar_rengi']);
    $kart_rengi         = mysqli_real_escape_string($baglanti, $_POST['kart_rengi']);
    $baslik_rengi       = mysqli_real_escape_string($baglanti, $_POST['baslik_rengi']);
    $metin_rengi        = mysqli_real_escape_string($baglanti, $_POST['metin_rengi']);
    $yazi_fontu         = mysqli_real_escape_string($baglanti, $_POST['yazi_fontu']);
    $baslik_fontu       = mysqli_real_escape_string($baglanti, $_POST['baslik_fontu']);
    $hero_baslik_boyutu = mysqli_real_escape_string($baglanti, $_POST['hero_baslik_boyutu']);
    $genel_yazi_boyutu  = mysqli_real_escape_string($baglanti, $_POST['genel_yazi_boyutu']);
    $telefon            = mysqli_real_escape_string($baglanti, $_POST['telefon']);

    $guncelle = mysqli_query($baglanti, "UPDATE site_ayarlari SET
        site_baslik        = '$site_baslik',
        arka_plan_rengi    = '$arka_plan',
        navbar_rengi       = '$navbar_rengi',
        kart_rengi         = '$kart_rengi',
        baslik_rengi       = '$baslik_rengi',
        metin_rengi        = '$metin_rengi',
        yazi_fontu         = '$yazi_fontu',
        baslik_fontu       = '$baslik_fontu',
        hero_baslik_boyutu = '$hero_baslik_boyutu',
        genel_yazi_boyutu  = '$genel_yazi_boyutu',
        iletisim_numarasi  = '$telefon'
        WHERE id=1");

    if($guncelle) {
        $mesaj     = '✓ Ayarlar başarıyla kaydedildi! Tüm sayfalara yansıdı.';
        $mesaj_tur = 'basari';
        // Güncel değerleri yenile
        $sorgu = mysqli_query($baglanti, "SELECT * FROM site_ayarlari WHERE id=1");
        $ayar  = mysqli_fetch_assoc($sorgu);
    } else {
        $mesaj     = '✕ Bir hata oluştu. Lütfen tekrar deneyin.';
        $mesaj_tur = 'hata';
    }
}

function a($ayar, $key, $varsayilan = '') {
    return isset($ayar[$key]) ? htmlspecialchars($ayar[$key]) : $varsayilan;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Ayarları — Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Cinzel:wght@400;500;600&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --koyu: #0d0a1a; --lacivert: #1a1535; --bordo: #6b1a2a;
            --altin: #c9a84c; --altin-acik: #e8d08a;
            --krem: #f5edd6; --krem-koyu: #d4c4a0; --mor: #2d1b4e;
        }

        body {
            font-family: 'IM Fell English', serif;
            background: var(--koyu);
            color: var(--krem);
            min-height: 100vh;
        }
        body::before {
            content: ''; position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background:
                radial-gradient(ellipse at 10% 0%, rgba(45,27,78,0.6) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 100%, rgba(107,26,42,0.3) 0%, transparent 50%);
        }

        /* NAVBAR */
        .navbar { position: sticky; top: 0; z-index: 100; background: linear-gradient(180deg,rgba(13,10,26,0.98),rgba(26,21,53,0.95)); border-bottom: 1px solid rgba(201,168,76,0.25); padding: 0 40px; }
        .navbar::after { content: ''; display: block; height: 2px; background: linear-gradient(90deg,transparent,var(--altin),var(--altin-acik),var(--altin),transparent); }
        .navbar-ic { max-width: 1100px; margin: 0 auto; display: flex; align-items: center; height: 65px; gap: 20px; }
        .logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .logo-ikon { font-size: 24px; }
        .logo-yazi { font-family: 'Cinzel Decorative', cursive; color: var(--altin); font-size: 14px; }
        .logo-yazi small { display: block; font-family: 'Cinzel', serif; font-size: 9px; letter-spacing: 0.2em; color: var(--krem-koyu); opacity: 0.7; }
        .navbar-sag { margin-left: auto; display: flex; gap: 10px; }
        .nav-btn { padding: 7px 16px; border-radius: 3px; font-family: 'Cinzel', serif; font-size: 11px; letter-spacing: 0.1em; text-decoration: none; transition: all 0.3s; border: 1px solid rgba(201,168,76,0.3); color: var(--krem-koyu); }
        .nav-btn:hover { border-color: var(--altin); color: var(--altin); }

        /* SAYFA BAŞLIĞI */
        .sayfa-baslik {
            position: relative; z-index: 1;
            max-width: 1100px; margin: 40px auto 0; padding: 0 40px;
        }
        .sayfa-baslik h1 {
            font-family: 'Cinzel Decorative', cursive;
            font-size: 28px; color: var(--altin);
            text-shadow: 0 0 30px rgba(201,168,76,0.3);
            margin-bottom: 6px;
        }
        .sayfa-baslik p {
            font-style: italic; color: var(--krem-koyu); opacity: 0.7; font-size: 13px;
        }
        .altin-cizgi { height: 1px; background: linear-gradient(90deg,var(--altin),transparent); margin-top: 16px; opacity: 0.35; }

        /* MESAJ */
        .mesaj-kutu { position: relative; z-index: 1; max-width: 1100px; margin: 20px auto 0; padding: 0 40px; }
        .mesaj { padding: 14px 20px; border-radius: 4px; font-family: 'Cinzel', serif; font-size: 13px; letter-spacing: 0.05em; animation: kaydirGel 0.4s ease; }
        @keyframes kaydirGel { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
        .mesaj-basari { background: rgba(30,70,30,0.8); border: 1px solid rgba(100,200,100,0.3); color: #7ecf7e; }
        .mesaj-hata   { background: rgba(80,20,20,0.8); border: 1px solid rgba(200,80,80,0.3); color: #e07070; }

        /* ANA FORM ALANI */
        .form-alan {
            position: relative; z-index: 1;
            max-width: 1100px; margin: 30px auto 60px; padding: 0 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: start;
        }

        /* KART */
        .ayar-kart {
            background: rgba(26,21,53,0.5);
            border: 1px solid rgba(201,168,76,0.18);
            border-radius: 8px;
            padding: 24px;
            backdrop-filter: blur(4px);
        }

        .kart-baslik {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.25em;
            color: var(--altin);
            text-transform: uppercase;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(201,168,76,0.2);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* FORM ELEMANLARI */
        .form-satir { margin-bottom: 16px; }
        .form-satir:last-child { margin-bottom: 0; }

        .form-label {
            display: block;
            font-family: 'Cinzel', serif;
            font-size: 10px;
            letter-spacing: 0.15em;
            color: var(--krem-koyu);
            opacity: 0.75;
            margin-bottom: 7px;
            text-transform: uppercase;
        }

        .form-input {
            width: 100%;
            padding: 10px 14px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 4px;
            color: var(--krem);
            font-family: 'IM Fell English', serif;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-input:focus {
            border-color: var(--altin);
            box-shadow: 0 0 12px rgba(201,168,76,0.15);
        }

        select.form-input {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23c9a84c' stroke-width='1.5' fill='none'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 36px;
        }
        select.form-input option { background: #1a1535; color: var(--krem); }

        /* RENK GRİDİ */
        .renk-satir {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 10px;
            align-items: center;
        }

        .renk-kutu-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        input[type="color"] {
            width: 50px;
            height: 38px;
            border: 1px solid rgba(201,168,76,0.3);
            border-radius: 4px;
            background: transparent;
            cursor: pointer;
            padding: 2px;
            flex-shrink: 0;
        }

        .renk-hex {
            width: 100%;
            padding: 9px 12px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 4px;
            color: var(--krem);
            font-family: 'Cinzel', serif;
            font-size: 13px;
            outline: none;
            transition: border-color 0.3s;
            letter-spacing: 0.1em;
        }
        .renk-hex:focus { border-color: var(--altin); }

        /* BOYUT SLIDER */
        .boyut-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .boyut-slider {
            flex: 1;
            -webkit-appearance: none;
            height: 4px;
            border-radius: 2px;
            background: linear-gradient(90deg, var(--altin) 0%, rgba(201,168,76,0.2) 100%);
            outline: none;
            cursor: pointer;
        }
        .boyut-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 16px; height: 16px;
            border-radius: 50%;
            background: var(--altin);
            box-shadow: 0 0 8px rgba(201,168,76,0.5);
            cursor: pointer;
        }
        .boyut-deger {
            font-family: 'Cinzel', serif;
            font-size: 13px;
            color: var(--altin-acik);
            width: 45px;
            text-align: right;
            flex-shrink: 0;
        }

        /* ÖNİZLEME KARTI */
        .onizleme-kart {
            grid-column: 1 / -1;
            background: rgba(26,21,53,0.5);
            border: 1px solid rgba(201,168,76,0.18);
            border-radius: 8px;
            padding: 24px;
        }

        .onizleme-cerceve {
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid rgba(201,168,76,0.15);
            transition: all 0.3s;
        }

        .oniz-navbar {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.3s;
        }
        .oniz-logo { font-size: 20px; }
        .oniz-logo-yazi { font-family: 'Cinzel Decorative', cursive; font-size: 13px; transition: color 0.3s; }

        .oniz-hero {
            padding: 40px 20px;
            text-align: center;
            transition: background 0.3s;
        }
        .oniz-baslik { font-size: 28px; font-weight: bold; margin-bottom: 8px; transition: color 0.3s, font-family 0.3s, font-size 0.3s; }
        .oniz-metin  { font-size: 14px; transition: color 0.3s, font-family 0.3s, font-size 0.3s; opacity: 0.8; }

        .oniz-kartlar {
            padding: 20px;
            display: flex;
            gap: 12px;
            transition: background 0.3s;
        }
        .oniz-kitap {
            flex: 1;
            height: 80px;
            border-radius: 4px;
            border: 1px solid rgba(201,168,76,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s;
        }
        .oniz-kitap span { font-size: 24px; }

        /* KAYDET BUTONU */
        .kaydet-satir {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn-kaydet {
            padding: 14px 40px;
            background: linear-gradient(135deg, #7a5a10, #c9a84c);
            color: var(--koyu);
            font-family: 'Cinzel', serif;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.15em;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-kaydet:hover { box-shadow: 0 0 25px rgba(201,168,76,0.4); transform: translateY(-2px); }

        .btn-sifirla {
            padding: 14px 24px;
            background: transparent;
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 13px;
            letter-spacing: 0.1em;
            border: 1px solid rgba(201,168,76,0.25);
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-sifirla:hover { border-color: var(--altin); color: var(--altin); }

        footer { position: relative; z-index: 1; border-top: 1px solid rgba(201,168,76,0.15); padding: 20px 40px; text-align: center; }
        footer p { font-family: 'Cinzel', serif; font-size: 11px; letter-spacing: 0.15em; color: var(--krem-koyu); opacity: 0.35; }

        @media(max-width: 800px) {
            .form-alan { grid-template-columns: 1fr; padding: 0 20px; }
            .onizleme-kart, .kaydet-satir { grid-column: 1; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="navbar-ic">
        <a href="#" class="logo">
            <span class="logo-ikon">🦉</span>
            <span class="logo-yazi">Büyülü Kütüphane<small>✦ Admin Panel ✦</small></span>
        </a>
        <div class="navbar-sag">
            <a href="anasayfa.php" class="nav-btn">← Siteye Dön</a>
            <a href="index.php" class="nav-btn">Çıkış</a>
        </div>
    </div>
</nav>

<!-- SAYFA BAŞLIĞI -->
<div class="sayfa-baslik">
    <h1>⚙ Site Ayarları</h1>
    <p>Aşağıdaki ayarlar kaydedildiğinde sitenin tüm sayfalarına anında yansır.</p>
    <div class="altin-cizgi"></div>
</div>

<!-- MESAJ -->
<?php if($mesaj): ?>
<div class="mesaj-kutu">
    <div class="mesaj mesaj-<?php echo $mesaj_tur=='basari'?'basari':'hata'; ?>">
        <?php echo $mesaj; ?>
    </div>
</div>
<?php endif; ?>

<!-- FORM -->
<form method="POST">
<div class="form-alan">

    <!-- KART 1: Genel Bilgiler -->
    <div class="ayar-kart">
        <div class="kart-baslik">📋 Genel Bilgiler</div>

        <div class="form-satir">
            <label class="form-label">Site Başlığı</label>
            <input type="text" name="site_baslik" class="form-input"
                   value="<?php echo a($ayar,'site_baslik','Büyülü Kütüphane'); ?>"
                   placeholder="Büyülü Kütüphane">
        </div>

        <div class="form-satir">
            <label class="form-label">İletişim Numarası</label>
            <input type="text" name="telefon" class="form-input"
                   value="<?php echo a($ayar,'iletisim_numarasi'); ?>"
                   placeholder="0555 000 00 00">
        </div>
    </div>

    <!-- KART 2: Renkler -->
    <div class="ayar-kart">
        <div class="kart-baslik">🎨 Renkler</div>

        <?php
        $renkler = [
            ['arka_plan_rengi', 'Arka Plan Rengi',    '#0d0a1a', 'bgRenk'],
            ['navbar_rengi',    'Navbar Arka Planı',   '#1a1535', 'navbarRenk'],
            ['kart_rengi',      'Kart / Kutu Rengi',   '#1a1535', 'kartRenk'],
            ['baslik_rengi',    'Başlık / Aksan Rengi','#c9a84c', 'baslikRenk'],
            ['metin_rengi',     'Metin Rengi',         '#d4c4a0', 'metinRenk'],
        ];
        foreach($renkler as [$key, $label, $varsayilan, $jsId]):
            $deger = a($ayar, $key, $varsayilan);
        ?>
        <div class="form-satir">
            <label class="form-label"><?php echo $label; ?></label>
            <div class="renk-kutu-wrapper">
                <input type="color" id="renk_<?php echo $jsId; ?>"
                       value="<?php echo $deger; ?>"
                       oninput="document.getElementById('hex_<?php echo $jsId; ?>').value=this.value; guncelleonizleme();">
                <input type="text" id="hex_<?php echo $jsId; ?>" name="<?php echo $key; ?>"
                       class="renk-hex" value="<?php echo $deger; ?>"
                       oninput="if(this.value.match(/^#[0-9a-fA-F]{6}$/)){document.getElementById('renk_<?php echo $jsId; ?>').value=this.value; guncelleonizleme();}">
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- KART 3: Yazı Tipi -->
    <div class="ayar-kart">
        <div class="kart-baslik">✒ Yazı Tipleri</div>

        <div class="form-satir">
            <label class="form-label">Genel Yazı Fontu</label>
            <select name="yazi_fontu" class="form-input" id="yaziFontu" onchange="guncelleonizleme()">
                <?php
                $yaziFontlar = ['IM Fell English','Lora','Playfair Display','Cormorant Garamond','Libre Baskerville','Merriweather'];
                $mevcutYazi = a($ayar,'yazi_fontu','IM Fell English');
                foreach($yaziFontlar as $f):
                ?>
                <option value="<?php echo $f; ?>" <?php echo $mevcutYazi==$f?'selected':''; ?>><?php echo $f; ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-satir">
            <label class="form-label">Başlık Fontu</label>
            <select name="baslik_fontu" class="form-input" id="baslikFontu" onchange="guncelleonizleme()">
                <?php
                $baslikFontlar = ['Cinzel Decorative','Cinzel','Playfair Display','Cormorant Garamond'];
                $mevcutBaslik = a($ayar,'baslik_fontu','Cinzel Decorative');
                foreach($baslikFontlar as $f):
                ?>
                <option value="<?php echo $f; ?>" <?php echo $mevcutBaslik==$f?'selected':''; ?>><?php echo $f; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- KART 4: Boyutlar -->
    <div class="ayar-kart">
        <div class="kart-baslik">📐 Boyutlar</div>

        <div class="form-satir">
            <label class="form-label">Hero Başlık Boyutu</label>
            <?php
            $heroVal = (int)filter_var(a($ayar,'hero_baslik_boyutu','52px'), FILTER_SANITIZE_NUMBER_INT) ?: 52;
            ?>
            <div class="boyut-wrapper">
                <input type="range" class="boyut-slider" id="heroSlider"
                       min="28" max="80" value="<?php echo $heroVal; ?>"
                       oninput="document.getElementById('heroDeger').textContent=this.value+'px';
                                document.getElementById('heroGizli').value=this.value+'px';
                                guncelleonizleme();">
                <span class="boyut-deger" id="heroDeger"><?php echo $heroVal; ?>px</span>
            </div>
            <input type="hidden" name="hero_baslik_boyutu" id="heroGizli" value="<?php echo $heroVal; ?>px">
        </div>

        <div class="form-satir">
            <label class="form-label">Genel Yazı Boyutu</label>
            <?php
            $yaziBoy = (int)filter_var(a($ayar,'genel_yazi_boyutu','15px'), FILTER_SANITIZE_NUMBER_INT) ?: 15;
            ?>
            <div class="boyut-wrapper">
                <input type="range" class="boyut-slider" id="yaziSlider"
                       min="12" max="20" value="<?php echo $yaziBoy; ?>"
                       oninput="document.getElementById('yaziBoyDeger').textContent=this.value+'px';
                                document.getElementById('yaziBoyGizli').value=this.value+'px';
                                guncelleonizleme();">
                <span class="boyut-deger" id="yaziBoyDeger"><?php echo $yaziBoy; ?>px</span>
            </div>
            <input type="hidden" name="genel_yazi_boyutu" id="yaziBoyGizli" value="<?php echo $yaziBoy; ?>px">
        </div>
    </div>

    <!-- ÖNİZLEME -->
    <div class="onizleme-kart">
        <div class="kart-baslik">👁 Canlı Önizleme</div>
        <div class="onizleme-cerceve">
            <div class="oniz-navbar" id="onizNavbar">
                <span class="oniz-logo">🦉</span>
                <span class="oniz-logo-yazi" id="onizLogoYazi">Büyülü Kütüphane</span>
            </div>
            <div class="oniz-hero" id="onizHero">
                <div class="oniz-baslik" id="onizBaslik">✦ Büyülü Kütüphane ✦</div>
                <div class="oniz-metin"  id="onizMetin">"Kitaplar, uyuyan büyücülerin ruhlarıdır..."</div>
            </div>
            <div class="oniz-kartlar" id="onizKartlar">
                <div class="oniz-kitap" id="onizKitap1"><span>📖</span></div>
                <div class="oniz-kitap" id="onizKitap2"><span>📚</span></div>
                <div class="oniz-kitap" id="onizKitap3"><span>📕</span></div>
            </div>
        </div>
    </div>

    <!-- KAYDET -->
    <div class="kaydet-satir">
        <button type="button" class="btn-sifirla" onclick="sifirlaVarsayilan()">↺ Varsayılana Sıfırla</button>
        <button type="submit" class="btn-kaydet">💾 Ayarları Kaydet</button>
    </div>

</div>
</form>

<footer>
    <p>✦ Büyülü Kütüphane — Admin Paneli ✦</p>
</footer>

<script>
// Canlı önizleme güncelle
function guncelleonizleme() {
    const bg     = document.getElementById('hex_bgRenk')?.value     || '#0d0a1a';
    const navbar = document.getElementById('hex_navbarRenk')?.value  || '#1a1535';
    const kart   = document.getElementById('hex_kartRenk')?.value    || '#1a1535';
    const baslik = document.getElementById('hex_baslikRenk')?.value  || '#c9a84c';
    const metin  = document.getElementById('hex_metinRenk')?.value   || '#d4c4a0';
    const bFont  = document.getElementById('baslikFontu')?.value     || 'Cinzel Decorative';
    const yFont  = document.getElementById('yaziFontu')?.value       || 'IM Fell English';
    const hBoy   = document.getElementById('heroDeger')?.textContent || '52px';

    document.getElementById('onizNavbar').style.background   = navbar;
    document.getElementById('onizHero').style.background     = bg;
    document.getElementById('onizKartlar').style.background  = bg;
    [1,2,3].forEach(i => {
        const el = document.getElementById('onizKitap'+i);
        if(el) el.style.background = kart;
    });
    document.getElementById('onizLogoYazi').style.color      = baslik;
    document.getElementById('onizBaslik').style.color        = baslik;
    document.getElementById('onizBaslik').style.fontFamily   = bFont + ', cursive';
    document.getElementById('onizBaslik').style.fontSize     = hBoy;
    document.getElementById('onizMetin').style.color         = metin;
    document.getElementById('onizMetin').style.fontFamily    = yFont + ', serif';
}

// Sayfa yüklenince bir kere çalıştır
guncelleonizleme();

// Varsayılana sıfırla
function sifirlaVarsayilan() {
    const varsayilanlar = {
        bgRenk: '#0d0a1a', navbarRenk: '#1a1535', kartRenk: '#1a1535',
        baslikRenk: '#c9a84c', metinRenk: '#d4c4a0'
    };
    for(const [id, deger] of Object.entries(varsayilanlar)) {
        const renk = document.getElementById('renk_'+id);
        const hex  = document.getElementById('hex_'+id);
        if(renk) renk.value = deger;
        if(hex)  hex.value  = deger;
    }
    const heroSlider = document.getElementById('heroSlider');
    if(heroSlider) {
        heroSlider.value = 52;
        document.getElementById('heroDeger').textContent = '52px';
        document.getElementById('heroGizli').value = '52px';
    }
    const yaziSlider = document.getElementById('yaziSlider');
    if(yaziSlider) {
        yaziSlider.value = 15;
        document.getElementById('yaziBoyDeger').textContent = '15px';
        document.getElementById('yaziBoyGizli').value = '15px';
    }
    document.getElementById('yaziFontu').value  = 'IM Fell English';
    document.getElementById('baslikFontu').value = 'Cinzel Decorative';
    guncelleonizleme();
}

// Mesaj otomatik söndür
const mesajEl = document.querySelector('.mesaj');
if(mesajEl) setTimeout(()=>{ mesajEl.style.transition='opacity 0.8s'; mesajEl.style.opacity='0'; }, 5000);
</script>

</body>
</html>
