<?php
session_start();
include("vt_baglan.php");

if(!isset($_SESSION['kullanici_id'])) {
    header("Location: kullanici_giris.php");
    exit();
}

$kullanici_id = (int)$_SESSION['kullanici_id'];

// ===== OTOMATİK DURUM GÜNCELLEME =====
// Sayfa her açıldığında sipariş tarihine göre durum otomatik ilerler
$guncelle_sorgu = mysqli_query($baglanti,
    "SELECT id, tarih, durum FROM siparisler WHERE kullanici_id=$kullanici_id AND durum != 'teslim_edildi'"
);
while($g = mysqli_fetch_assoc($guncelle_sorgu)) {
    $gecen_gun = (int)floor((time() - strtotime($g['tarih'])) / 86400);
    $yeni_durum = $g['durum'];

    if($gecen_gun >= 5)      $yeni_durum = 'teslim_edildi';
    elseif($gecen_gun >= 3)  $yeni_durum = 'kargoda';
    elseif($gecen_gun >= 1)  $yeni_durum = 'yola_cikti';

    if($yeni_durum !== $g['durum']) {
        mysqli_query($baglanti,
            "UPDATE siparisler SET durum='$yeni_durum' WHERE id={$g['id']}"
        );
    }
}

// Siparişleri getir
$siparisler = mysqli_query($baglanti,
    "SELECT s.*, k.kitap_adi, k.yazar_adi, k.kapak_resmi
     FROM siparisler s
     JOIN kitaplar k ON s.kitap_id = k.id
     WHERE s.kullanici_id = $kullanici_id
     ORDER BY s.tarih DESC"
);

$durum_listesi = [
    'hazirlaniyor'  => ['label' => 'Hazırlanıyor',   'ikon' => '📦', 'adim' => 1],
    'yola_cikti'    => ['label' => 'Yola Çıktı',     'ikon' => '🚚', 'adim' => 2],
    'kargoda'       => ['label' => 'Kargoda',         'ikon' => '📮', 'adim' => 3],
    'teslim_edildi' => ['label' => 'Teslim Edildi',   'ikon' => '✅', 'adim' => 4],
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siparişlerim — Büyülü Kütüphane</title>
	<?php include("css_uret.php"); ?>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Cinzel:wght@400;500;600&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --koyu: #0d0a1a; --lacivert: #1a1535; --bordo: #6b1a2a;
            --altin: #c9a84c; --altin-acik: #e8d08a;
            --krem: #f5edd6; --krem-koyu: #d4c4a0; --mor: #2d1b4e;
        }
        body { font-family:'IM Fell English',serif; background:var(--koyu); color:var(--krem); min-height:100vh; }
        body::before {
            content:''; position:fixed; inset:0; pointer-events:none; z-index:0;
            background: radial-gradient(ellipse at 15% 10%, rgba(45,27,78,0.5) 0%, transparent 50%),
                        radial-gradient(ellipse at 85% 90%, rgba(107,26,42,0.25) 0%, transparent 50%);
        }

        /* NAVBAR */
        .navbar { position:sticky; top:0; z-index:100; background:linear-gradient(180deg,rgba(13,10,26,0.98),rgba(26,21,53,0.95)); border-bottom:1px solid rgba(201,168,76,0.25); box-shadow:0 4px 30px rgba(0,0,0,0.5); padding:0 40px; }
        .navbar::after { content:''; display:block; height:2px; background:linear-gradient(90deg,transparent,var(--altin),var(--altin-acik),var(--altin),transparent); }
        .navbar-ic { max-width:1200px; margin:0 auto; display:flex; align-items:center; height:70px; gap:24px; }
        .logo { display:flex; align-items:center; gap:10px; text-decoration:none; flex-shrink:0; }
        .logo-ikon { font-size:28px; }
        .logo-yazi { font-family:'Cinzel Decorative',cursive; color:var(--altin); font-size:16px; text-shadow:0 0 20px rgba(201,168,76,0.4); line-height:1.2; }
        .logo-yazi small { display:block; font-family:'Cinzel',serif; font-size:9px; letter-spacing:0.2em; color:var(--krem-koyu); opacity:0.7; }
        .navbar-sag { display:flex; align-items:center; gap:12px; margin-left:auto; }
        .nav-btn { padding:7px 16px; border-radius:3px; font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.1em; text-decoration:none; transition:all 0.3s; border:none; cursor:pointer; }
        .nav-btn-cerceve { background:transparent; color:var(--krem-koyu); border:1px solid rgba(201,168,76,0.3); }
        .nav-btn-cerceve:hover { border-color:var(--altin); color:var(--altin); }
        .nav-btn-aktif { background:rgba(201,168,76,0.15); color:var(--altin); border:1px solid rgba(201,168,76,0.4); }
        .kullanici-bilgi { color:var(--altin-acik); font-family:'Cinzel',serif; font-size:12px; }

        /* SAYFA */
        .sayfa { position:relative; z-index:1; max-width:900px; margin:0 auto; padding:40px 40px 80px; }

        .sayfa-baslik { font-family:'Cinzel Decorative',cursive; color:var(--altin); font-size:28px; text-align:center; margin-bottom:8px; text-shadow:0 0 30px rgba(201,168,76,0.3); }
        .sayfa-alt { text-align:center; font-style:italic; color:var(--krem-koyu); opacity:0.6; font-size:14px; margin-bottom:32px; }
        .altin-ayrac { display:flex; align-items:center; gap:16px; margin:0 auto 40px; max-width:400px; }
        .altin-ayrac::before,.altin-ayrac::after { content:''; flex:1; height:1px; background:linear-gradient(90deg,transparent,var(--altin),transparent); }
        .altin-ayrac span { color:var(--altin); }

        /* SİPARİŞ KARTI */
        .siparis-kart {
            background: linear-gradient(160deg, rgba(26,21,53,0.7), rgba(13,10,26,0.85));
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 4px;
            margin-bottom: 24px;
            overflow: hidden;
            transition: border-color 0.3s;
            animation: yuksel 0.5s ease backwards;
        }
        @keyframes yuksel { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .siparis-kart:hover { border-color: rgba(201,168,76,0.4); }

        /* Kart başlığı */
        .kart-ust {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px 24px;
            border-bottom: 1px solid rgba(201,168,76,0.1);
            cursor: pointer;
            user-select: none;
        }

        .kart-ust:hover { background: rgba(201,168,76,0.03); }

        .siparis-kapak {
            width: 50px; height: 70px;
            object-fit: cover;
            border-radius: 2px 4px 4px 2px;
            box-shadow: 2px 2px 8px rgba(0,0,0,0.5);
            flex-shrink: 0;
        }
        .siparis-kapak-yok {
            width: 50px; height: 70px;
            background: linear-gradient(145deg,#1a2a4a,#0d1a35);
            border-left: 3px solid var(--altin);
            border-radius: 2px 4px 4px 2px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; flex-shrink: 0;
        }

        .kart-bilgi { flex: 1; min-width: 0; }
        .siparis-no { font-family:'Cinzel',serif; font-size:10px; letter-spacing:0.15em; color:var(--altin); opacity:0.7; margin-bottom:4px; }
        .siparis-kitap { font-family:'Cinzel',serif; color:var(--altin-acik); font-size:14px; margin-bottom:3px; }
        .siparis-yazar { font-style:italic; color:var(--krem-koyu); font-size:12px; opacity:0.7; margin-bottom:6px; }
        .siparis-meta { display:flex; gap:16px; font-family:'Cinzel',serif; font-size:11px; color:var(--krem-koyu); opacity:0.6; }

        .durum-badge {
            display: flex; align-items: center; gap:6px;
            padding: 5px 12px;
            border-radius: 3px;
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.08em;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .durum-hazirlaniyor  { background:rgba(201,168,76,0.15); border:1px solid rgba(201,168,76,0.3); color:var(--altin); }
        .durum-yola_cikti    { background:rgba(60,100,200,0.2);  border:1px solid rgba(80,130,230,0.3); color:#8ab4f8; }
        .durum-kargoda       { background:rgba(150,80,200,0.2);  border:1px solid rgba(180,100,230,0.3); color:#c8a0f0; }
        .durum-teslim_edildi { background:rgba(30,120,60,0.25);  border:1px solid rgba(60,180,90,0.3);  color:#7ecf7e; }

        .togel-ikon { color:var(--altin); opacity:0.5; font-size:16px; transition:transform 0.3s; flex-shrink:0; }
        .siparis-kart.acik .togel-ikon { transform: rotate(180deg); }

        /* TAKİP ALANI */
        .takip-alan {
            padding: 28px 24px;
            display: none;
        }
        .siparis-kart.acik .takip-alan { display: block; }

        /* Adım çubuğu */
        .adim-cubugu {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            position: relative;
            margin-bottom: 32px;
        }

        /* Bağlantı çizgisi */
        .adim-cubugu::before {
            content: '';
            position: absolute;
            top: 20px;
            left: calc(12.5% + 10px);
            right: calc(12.5% + 10px);
            height: 2px;
            background: rgba(201,168,76,0.15);
            z-index: 0;
        }

        .adim {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            flex: 1;
            position: relative;
            z-index: 1;
        }

        .adim-daire {
            width: 42px; height: 42px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
            border: 2px solid rgba(201,168,76,0.2);
            background: rgba(13,10,26,0.8);
            transition: all 0.5s;
            position: relative;
        }

        .adim.tamamlandi .adim-daire {
            border-color: var(--altin);
            background: rgba(201,168,76,0.15);
            box-shadow: 0 0 15px rgba(201,168,76,0.25);
        }

        .adim.aktif-adim .adim-daire {
            border-color: var(--altin-acik);
            background: rgba(201,168,76,0.2);
            box-shadow: 0 0 20px rgba(201,168,76,0.4);
            animation: nefes 2s ease-in-out infinite;
        }

        @keyframes nefes {
            0%,100% { box-shadow: 0 0 15px rgba(201,168,76,0.3); }
            50%      { box-shadow: 0 0 30px rgba(201,168,76,0.6); }
        }

        /* Adım arası çizgi dolum */
        .adim-cizgi {
            position: absolute;
            top: 20px;
            left: 50%;
            right: -50%;
            height: 2px;
            background: rgba(201,168,76,0.15);
            z-index: 0;
        }
        .adim:last-child .adim-cizgi { display: none; }
        .adim.tamamlandi .adim-cizgi { background: linear-gradient(90deg, var(--altin), rgba(201,168,76,0.3)); }

        .adim-etiket {
            font-family: 'Cinzel', serif;
            font-size: 10px;
            letter-spacing: 0.08em;
            color: var(--krem-koyu);
            opacity: 0.4;
            text-align: center;
            line-height: 1.4;
        }
        .adim.tamamlandi .adim-etiket { opacity: 0.8; color: var(--krem-koyu); }
        .adim.aktif-adim .adim-etiket { opacity: 1; color: var(--altin-acik); font-weight: 600; }

        /* Sipariş detay bilgileri */
        .detay-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .detay-kutu {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(201,168,76,0.1);
            border-radius: 3px;
            padding: 12px 16px;
        }

        .detay-ust { font-family:'Cinzel',serif; font-size:9px; letter-spacing:0.15em; color:var(--altin); opacity:0.6; text-transform:uppercase; margin-bottom:4px; }
        .detay-deger { font-family:'Cinzel',serif; font-size:13px; color:var(--krem); }

        .adres-kutu {
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(201,168,76,0.1);
            border-radius: 3px;
            padding: 12px 16px;
        }
        .adres-kutu .detay-ust { margin-bottom: 6px; }
        .adres-kutu .adres-metin { font-size: 13px; color: var(--krem-koyu); opacity: 0.8; line-height: 1.6; }

        /* BOŞ DURUM */
        .bos-durum { text-align:center; padding:60px 20px; color:var(--krem-koyu); opacity:0.5; }
        .bos-durum .ikon { font-size:48px; display:block; margin-bottom:16px; }
        .bos-durum p { font-style:italic; margin-bottom:20px; }
        .bos-durum a { color:var(--altin); font-family:'Cinzel',serif; font-size:12px; letter-spacing:0.1em; }

        footer { position:relative; z-index:1; border-top:1px solid rgba(201,168,76,0.15); padding:24px 40px; text-align:center; background:rgba(13,10,26,0.8); }
        footer p { font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.15em; color:var(--krem-koyu); opacity:0.4; }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="navbar-ic">
        <a href="anasayfa.php" class="logo">
            <span class="logo-ikon">🦉</span>
            <span class="logo-yazi">Büyülü Kütüphane<small>✦ Sihirli Kitaplar ✦</small></span>
        </a>
        <div class="navbar-sag">
            <span class="kullanici-bilgi">⚡ <?php echo htmlspecialchars($_SESSION['ad_soyad']); ?></span>
            <a href="anasayfa.php" class="nav-btn nav-btn-cerceve">📚 Kitaplar</a>
            <a href="sepet.php" class="nav-btn nav-btn-cerceve">🛒 Sepet</a>
            <a href="odunclerim.php" class="nav-btn nav-btn-cerceve">📖 Ödünçlerim</a>
            <a href="siparislerim.php" class="nav-btn nav-btn-aktif">📦 Siparişlerim</a>
            <a href="kullanici_cikis.php" class="nav-btn nav-btn-cerceve">Çıkış</a>
        </div>
    </div>
</nav>

<div class="sayfa">
    <h1 class="sayfa-baslik">📦 Siparişlerim</h1>
    <p class="sayfa-alt">Siparişlerinin büyülü yolculuğunu takip et...</p>
    <div class="altin-ayrac"><span>✦</span></div>

    <?php
    $siparisler_arr = [];
    while($s = mysqli_fetch_assoc($siparisler)) {
        $siparisler_arr[] = $s;
    }
    ?>

    <?php if(empty($siparisler_arr)): ?>
    <div class="bos-durum">
        <span class="ikon">📦</span>
        <p>Henüz hiç siparişin yok...</p>
        <a href="anasayfa.php">✦ Kitaplara Göz At</a>
    </div>
    <?php else: ?>

    <?php foreach($siparisler_arr as $i => $siparis):
        $durum_bilgi = $durum_listesi[$siparis['durum']] ?? $durum_listesi['hazirlaniyor'];
        $aktif_adim  = $durum_bilgi['adim'];
    ?>
    <div class="siparis-kart <?php echo $i === 0 ? 'acik' : ''; ?>" id="kart-<?php echo $siparis['id']; ?>">

        <!-- Kart başlığı -->
        <div class="kart-ust" onclick="togel(<?php echo $siparis['id']; ?>)">

            <?php if($siparis['kapak_resmi'] && file_exists($siparis['kapak_resmi'])): ?>
                <img src="<?php echo $siparis['kapak_resmi']; ?>" class="siparis-kapak" alt="">
            <?php else: ?>
                <div class="siparis-kapak-yok">📖</div>
            <?php endif; ?>

            <div class="kart-bilgi">
                <div class="siparis-no">SİPARİŞ #<?php echo str_pad($siparis['id'], 5, '0', STR_PAD_LEFT); ?></div>
                <div class="siparis-kitap"><?php echo htmlspecialchars($siparis['kitap_adi']); ?></div>
                <div class="siparis-yazar"><?php echo htmlspecialchars($siparis['yazar_adi']); ?></div>
                <div class="siparis-meta">
                    <span>📅 <?php echo date('d.m.Y H:i', strtotime($siparis['tarih'])); ?></span>
                    <span>✦ <?php echo number_format($siparis['toplam_fiyat'], 2); ?> ₺</span>
                    <span>x<?php echo $siparis['adet']; ?> adet</span>
                </div>
            </div>

            <div class="durum-badge durum-<?php echo $siparis['durum']; ?>">
                <?php echo $durum_bilgi['ikon']; ?> <?php echo $durum_bilgi['label']; ?>
            </div>

            <span class="togel-ikon">▼</span>
        </div>

        <!-- Takip alanı -->
        <div class="takip-alan">

            <!-- Adım çubuğu -->
            <div class="adim-cubugu">
                <?php foreach($durum_listesi as $durum_key => $durum_bilgi_item): 
                    $adim_no = $durum_bilgi_item['adim'];
                    $sinif = '';
                    if($adim_no < $aktif_adim)       $sinif = 'tamamlandi';
                    elseif($adim_no === $aktif_adim)  $sinif = 'aktif-adim tamamlandi';
                ?>
                <div class="adim <?php echo $sinif; ?>">
                    <div class="adim-cizgi"></div>
                    <div class="adim-daire"><?php echo $durum_bilgi_item['ikon']; ?></div>
                    <div class="adim-etiket"><?php echo $durum_bilgi_item['label']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Detay bilgileri -->
            <div class="detay-grid">
                <div class="detay-kutu">
                    <div class="detay-ust">Sipariş No</div>
                    <div class="detay-deger">#<?php echo str_pad($siparis['id'], 5, '0', STR_PAD_LEFT); ?></div>
                </div>
                <div class="detay-kutu">
                    <div class="detay-ust">Toplam Tutar</div>
                    <div class="detay-deger"><?php echo number_format($siparis['toplam_fiyat'], 2); ?> ₺</div>
                </div>
                <div class="detay-kutu">
                    <div class="detay-ust">Sipariş Tarihi</div>
                    <div class="detay-deger"><?php echo date('d.m.Y', strtotime($siparis['tarih'])); ?></div>
                </div>
            </div>

            <?php if($siparis['adres']): ?>
            <div class="adres-kutu">
                <div class="detay-ust">📍 Teslimat Adresi</div>
                <div class="adres-metin"><?php echo nl2br(htmlspecialchars($siparis['adres'])); ?></div>
            </div>
            <?php endif; ?>

        </div>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
</div>

<footer>
    <p>✦ Büyülü Kütüphane — Sihirli Kitapların Evidir ✦</p>
</footer>

<script>
function togel(id) {
    const kart = document.getElementById('kart-' + id);
    kart.classList.toggle('acik');
}
</script>

</body>
</html>
