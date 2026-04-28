<?php
session_start();
include("vt_baglan.php");

if(!isset($_SESSION['kullanici_id'])) {
    header("Location: kullanici_giris.php");
    exit();
}

$kullanici_id = (int)$_SESSION['kullanici_id'];
$bugun = date('Y-m-d');

// Süresi dolmuş ödünçleri otomatik kapat
$suresi_dolmus = mysqli_query($baglanti,
    "SELECT id, kitap_id FROM odunc 
     WHERE kullanici_id=$kullanici_id 
     AND durum='aktif' 
     AND iade_tarihi < '$bugun'"
);
while($d = mysqli_fetch_assoc($suresi_dolmus)) {
    mysqli_query($baglanti, "UPDATE odunc SET durum='iade_edildi' WHERE id={$d['id']}");
    mysqli_query($baglanti, "UPDATE kitaplar SET odunc_stok = odunc_stok + 1 WHERE id={$d['kitap_id']}");
}

// Aktif ödünçler
$aktif = mysqli_query($baglanti,
    "SELECT o.*, k.kitap_adi, k.yazar_adi, k.kapak_resmi, k.pdf_dosya, k.tur
     FROM odunc o
     JOIN kitaplar k ON o.kitap_id = k.id
     WHERE o.kullanici_id=$kullanici_id AND o.durum='aktif'
     ORDER BY o.iade_tarihi ASC"
);

// Geçmiş ödünçler
$gecmis = mysqli_query($baglanti,
    "SELECT o.*, k.kitap_adi, k.yazar_adi, k.kapak_resmi
     FROM odunc o
     JOIN kitaplar k ON o.kitap_id = k.id
     WHERE o.kullanici_id=$kullanici_id AND o.durum='iade_edildi'
     ORDER BY o.iade_tarihi DESC
     LIMIT 10"
);

$aktif_arr  = [];
while($r = mysqli_fetch_assoc($aktif))  $aktif_arr[]  = $r;
$gecmis_arr = [];
while($r = mysqli_fetch_assoc($gecmis)) $gecmis_arr[] = $r;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ödünçlerim — Büyülü Kütüphane</title>
	<?php include("css_uret.php"); ?>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Cinzel:wght@400;500;600&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --koyu: #0d0a1a; --lacivert: #1a1535; --bordo: #6b1a2a;
            --altin: #c9a84c; --altin-acik: #e8d08a;
            --krem: #f5edd6; --krem-koyu: #d4c4a0;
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
        .nav-btn { padding:7px 16px; border-radius:3px; font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.1em; text-decoration:none; transition:all 0.3s; border:none; }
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

        /* BÖLÜM BAŞLIĞI */
        .bolum-baslik {
            font-family: 'Cinzel', serif;
            color: var(--altin);
            font-size: 13px;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .bolum-baslik::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, rgba(201,168,76,0.3), transparent);
        }

        /* ÖDÜNÇ KART */
        .odunc-kart {
            background: linear-gradient(160deg, rgba(26,21,53,0.7), rgba(13,10,26,0.85));
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 4px;
            margin-bottom: 16px;
            display: flex;
            align-items: stretch;
            overflow: hidden;
            transition: border-color 0.3s, transform 0.2s;
            animation: yuksel 0.5s ease backwards;
        }
        @keyframes yuksel { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:translateY(0)} }
        .odunc-kart:hover { border-color: rgba(201,168,76,0.4); transform: translateY(-2px); }

        /* Sol şerit (süre rengi) */
        .kart-serit {
            width: 5px;
            flex-shrink: 0;
        }
        .serit-guvenli  { background: linear-gradient(180deg, #2a7a4a, #1a5a35); }
        .serit-dikkat   { background: linear-gradient(180deg, #c9a84c, #8b6914); }
        .serit-kritik   { background: linear-gradient(180deg, #c0445a, #8b1a2a); animation: serit-yanip 1.5s ease-in-out infinite; }
        .serit-bitti    { background: rgba(100,100,100,0.3); }
        @keyframes serit-yanip { 0%,100%{opacity:1} 50%{opacity:0.4} }

        .kart-ic {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px 24px;
            flex: 1;
        }

        .odunc-kapak {
            width: 60px; height: 85px;
            object-fit: cover;
            border-radius: 2px 4px 4px 2px;
            box-shadow: 2px 2px 10px rgba(0,0,0,0.5);
            flex-shrink: 0;
        }
        .odunc-kapak-yok {
            width: 60px; height: 85px;
            border-radius: 2px 4px 4px 2px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
            box-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }
        .odunc-kart:nth-child(3n+1) .odunc-kapak-yok { background:linear-gradient(145deg,#1a2a4a,#0d1a35); border-left:4px solid #2a4a8a; }
        .odunc-kart:nth-child(3n+2) .odunc-kapak-yok { background:linear-gradient(145deg,#3a0d1a,#1a0810); border-left:4px solid #8a1a35; }
        .odunc-kart:nth-child(3n+3) .odunc-kapak-yok { background:linear-gradient(145deg,#2a1a3a,#150d20); border-left:4px solid #5a2a8a; }

        .odunc-bilgi { flex: 1; min-width: 0; }
        .odunc-kitap { font-family:'Cinzel',serif; color:var(--altin-acik); font-size:15px; margin-bottom:4px; }
        .odunc-yazar { font-style:italic; color:var(--krem-koyu); font-size:12px; opacity:0.7; margin-bottom:10px; }

        .tarih-bilgi {
            display: flex;
            gap: 20px;
            font-family: 'Cinzel', serif;
            font-size: 11px;
            color: var(--krem-koyu);
            opacity: 0.7;
            margin-bottom: 10px;
        }

        /* Kalan gün göstergesi */
        .kalan-goster {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .kalan-bar-arka {
            flex: 1;
            max-width: 180px;
            height: 4px;
            background: rgba(255,255,255,0.08);
            border-radius: 2px;
            overflow: hidden;
        }
        .kalan-bar-dolu {
            height: 100%;
            border-radius: 2px;
            transition: width 1s ease;
        }
        .bar-guvenli { background: linear-gradient(90deg, #2a9a5a, #5acc8a); }
        .bar-dikkat  { background: linear-gradient(90deg, #c9a84c, #e8d08a); }
        .bar-kritik  { background: linear-gradient(90deg, #c0445a, #e07090); }

        .kalan-yazi {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            white-space: nowrap;
        }
        .yazi-guvenli { color: #5acc8a; }
        .yazi-dikkat  { color: var(--altin-acik); }
        .yazi-kritik  { color: #e07090; animation: yanip 1.5s ease-in-out infinite; }
        @keyframes yanip { 0%,100%{opacity:1} 50%{opacity:0.5} }

        /* Sağ taraf butonlar */
        .kart-butonlar {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: flex-end;
            flex-shrink: 0;
        }

        .btn-pdf {
            padding: 8px 18px;
            background: linear-gradient(135deg, rgba(45,27,78,0.8), rgba(26,21,53,0.9));
            border: 1px solid rgba(201,168,76,0.35);
            border-radius: 3px;
            color: var(--altin-acik);
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.08em;
            text-decoration: none;
            transition: all 0.3s;
            white-space: nowrap;
        }
        .btn-pdf:hover {
            background: rgba(201,168,76,0.15);
            border-color: var(--altin);
            box-shadow: 0 0 15px rgba(201,168,76,0.2);
            transform: translateY(-1px);
        }

        .btn-detay {
            padding: 6px 14px;
            background: transparent;
            border: 1px solid rgba(201,168,76,0.15);
            border-radius: 3px;
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 10px;
            letter-spacing: 0.08em;
            text-decoration: none;
            transition: all 0.3s;
            opacity: 0.6;
            white-space: nowrap;
        }
        .btn-detay:hover { opacity: 1; border-color: rgba(201,168,76,0.3); }

        .pdf-yok-badge {
            padding: 6px 14px;
            background: rgba(100,100,100,0.1);
            border: 1px solid rgba(100,100,100,0.2);
            border-radius: 3px;
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 10px;
            opacity: 0.4;
            white-space: nowrap;
        }

        /* GEÇMİŞ ÖDÜNÇLER */
        .gecmis-kart {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 20px;
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(201,168,76,0.08);
            border-radius: 4px;
            margin-bottom: 10px;
            opacity: 0.6;
            transition: opacity 0.2s;
        }
        .gecmis-kart:hover { opacity: 0.85; }

        .gecmis-kapak {
            width: 36px; height: 50px;
            object-fit: cover;
            border-radius: 2px 3px 3px 2px;
            flex-shrink: 0;
            filter: grayscale(0.5);
        }
        .gecmis-kapak-yok {
            width: 36px; height: 50px;
            background: rgba(255,255,255,0.05);
            border-left: 3px solid rgba(201,168,76,0.3);
            border-radius: 2px 3px 3px 2px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; flex-shrink: 0;
        }
        .gecmis-bilgi { flex: 1; }
        .gecmis-kitap { font-family:'Cinzel',serif; color:var(--krem-koyu); font-size:13px; margin-bottom:3px; }
        .gecmis-yazar { font-style:italic; font-size:11px; opacity:0.6; }
        .gecmis-tarih { font-family:'Cinzel',serif; font-size:10px; color:var(--krem-koyu); opacity:0.5; text-align:right; white-space:nowrap; }

        /* BOŞ DURUM */
        .bos-durum { text-align:center; padding:50px 20px; color:var(--krem-koyu); opacity:0.4; }
        .bos-durum .ikon { font-size:40px; display:block; margin-bottom:12px; }
        .bos-durum p { font-style:italic; font-size:14px; margin-bottom:16px; }
        .bos-durum a { color:var(--altin); font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.1em; }

        /* BÖLÜM ARA BOŞLUK */
        .bolum { margin-bottom: 48px; }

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
            <a href="odunclerim.php" class="nav-btn nav-btn-aktif">📖 Ödünçlerim</a>
            <a href="siparislerim.php" class="nav-btn nav-btn-cerceve">📦 Siparişlerim</a>
            <a href="kullanici_cikis.php" class="nav-btn nav-btn-cerceve">Çıkış</a>
        </div>
    </div>
</nav>

<div class="sayfa">
    <h1 class="sayfa-baslik">📖 Ödünçlerim</h1>
    <p class="sayfa-alt">Sihirli kitaplarınla geçirdiğin zamanın izleri...</p>
    <div class="altin-ayrac"><span>✦</span></div>

    <!-- AKTİF ÖDÜNÇLER -->
    <div class="bolum">
        <div class="bolum-baslik">✦ Aktif Ödünçler (<?php echo count($aktif_arr); ?>)</div>

        <?php if(empty($aktif_arr)): ?>
        <div class="bos-durum">
            <span class="ikon">📚</span>
            <p>Şu an aktif ödüncün yok...</p>
            <a href="anasayfa.php">✦ Kitaplara Göz At</a>
        </div>
        <?php else: ?>

        <?php foreach($aktif_arr as $i => $o):
            $toplam_gun  = max(1, (int)ceil((strtotime($o['iade_tarihi']) - strtotime($o['alis_tarihi'])) / 86400));
            $kalan_gun   = max(0, (int)ceil((strtotime($o['iade_tarihi']) - strtotime($bugun)) / 86400));
            $gecen_gun   = $toplam_gun - $kalan_gun;
            $yuzde       = max(0, min(100, (int)(($gecen_gun / $toplam_gun) * 100)));
            $kalan_yuzde = 100 - $yuzde;

            // Renk belirleme
            if($kalan_gun > 5)      { $renk = 'guvenli'; }
            elseif($kalan_gun > 2)  { $renk = 'dikkat'; }
            else                    { $renk = 'kritik'; }

            // PDF erişimi var mı
            $pdf_var = !empty($o['pdf_dosya']) && file_exists($o['pdf_dosya']);
        ?>
        <div class="odunc-kart" style="animation-delay: <?php echo $i*0.08; ?>s">
            <div class="kart-serit serit-<?php echo $renk; ?>"></div>
            <div class="kart-ic">
                <?php if($o['kapak_resmi'] && file_exists($o['kapak_resmi'])): ?>
                    <img src="<?php echo $o['kapak_resmi']; ?>" class="odunc-kapak" alt="">
                <?php else: ?>
                    <div class="odunc-kapak-yok">📖</div>
                <?php endif; ?>

                <div class="odunc-bilgi">
                    <div class="odunc-kitap"><?php echo htmlspecialchars($o['kitap_adi']); ?></div>
                    <div class="odunc-yazar"><?php echo htmlspecialchars($o['yazar_adi']); ?></div>
                    <div class="tarih-bilgi">
                        <span>📅 Alış: <?php echo date('d.m.Y', strtotime($o['alis_tarihi'])); ?></span>
                        <span>⏰ İade: <?php echo date('d.m.Y', strtotime($o['iade_tarihi'])); ?></span>
                    </div>
                    <div class="kalan-goster">
                        <div class="kalan-bar-arka">
                            <div class="kalan-bar-dolu bar-<?php echo $renk; ?>" 
                                 style="width: <?php echo $kalan_yuzde; ?>%"></div>
                        </div>
                        <span class="kalan-yazi yazi-<?php echo $renk; ?>">
                            <?php if($kalan_gun == 0): ?>
                                ⚠ Son gün!
                            <?php elseif($kalan_gun == 1): ?>
                                ⚠ 1 gün kaldı
                            <?php else: ?>
                                <?php echo $kalan_gun; ?> gün kaldı
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="kart-butonlar">
                    <?php if($pdf_var): ?>
                        <a href="pdf_goruntule.php?kitap_id=<?php echo $o['kitap_id']; ?>" 
                           class="btn-pdf">📄 PDF Oku</a>
                    <?php else: ?>
                        <span class="pdf-yok-badge">PDF Yok</span>
                    <?php endif; ?>
                    <a href="kitap_detay.php?id=<?php echo $o['kitap_id']; ?>" class="btn-detay">Kitap Detayı →</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- GEÇMİŞ ÖDÜNÇLER -->
    <?php if(!empty($gecmis_arr)): ?>
    <div class="bolum">
        <div class="bolum-baslik">📜 Geçmiş Ödünçler</div>
        <?php foreach($gecmis_arr as $g): ?>
        <div class="gecmis-kart">
            <?php if($g['kapak_resmi'] && file_exists($g['kapak_resmi'])): ?>
                <img src="<?php echo $g['kapak_resmi']; ?>" class="gecmis-kapak" alt="">
            <?php else: ?>
                <div class="gecmis-kapak-yok">📖</div>
            <?php endif; ?>
            <div class="gecmis-bilgi">
                <div class="gecmis-kitap"><?php echo htmlspecialchars($g['kitap_adi']); ?></div>
                <div class="gecmis-yazar"><?php echo htmlspecialchars($g['yazar_adi']); ?></div>
            </div>
            <div class="gecmis-tarih">
                <?php echo date('d.m.Y', strtotime($g['alis_tarihi'])); ?> — 
                <?php echo date('d.m.Y', strtotime($g['iade_tarihi'])); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<footer>
    <p>✦ Büyülü Kütüphane — Sihirli Kitapların Evidir ✦</p>
</footer>

</body>
</html>
