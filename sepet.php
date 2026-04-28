<?php
session_start();
include("vt_baglan.php");

if(!isset($_SESSION['kullanici_id'])) {
    header("Location: kullanici_giris.php");
    exit();
}

$kullanici_id = (int)$_SESSION['kullanici_id'];
$mesaj = [];

// ===== SEPETTEN SİL =====
if(isset($_GET['sil'])) {
    $sil_id = (int)$_GET['sil'];
    mysqli_query($baglanti, "DELETE FROM sepet WHERE id=$sil_id AND kullanici_id=$kullanici_id");
    header("Location: sepet.php");
    exit();
}

// ===== ADET GÜNCELLE =====
if(isset($_POST['adet_guncelle'])) {
    $sepet_id  = (int)$_POST['sepet_id'];
    $yeni_adet = max(1, (int)$_POST['yeni_adet']);
    mysqli_query($baglanti, "UPDATE sepet SET adet=$yeni_adet WHERE id=$sepet_id AND kullanici_id=$kullanici_id");
    header("Location: sepet.php");
    exit();
}

// ===== SİPARİŞ VER =====
if(isset($_POST['siparis_ver'])) {
    $adres = mysqli_real_escape_string($baglanti, trim($_POST['adres']));
    if(empty($adres)) {
        $mesaj = ['tur' => 'hata', 'metin' => 'Lütfen teslimat adresinizi giriniz.'];
    } else {
        $sepet_sorgu = mysqli_query($baglanti,
            "SELECT s.*, k.fiyat, k.stok, k.kitap_adi FROM sepet s
             JOIN kitaplar k ON s.kitap_id = k.id
             WHERE s.kullanici_id=$kullanici_id AND s.tur='satin_alma'"
        );

        $stok_hatasi = false;
        $siparis_ids = [];

        while($urun = mysqli_fetch_assoc($sepet_sorgu)) {
            if($urun['stok'] < $urun['adet']) {
                $mesaj = ['tur' => 'hata', 'metin' => '"'.$urun['kitap_adi'].'" için yeterli stok bulunmamaktadır.'];
                $stok_hatasi = true;
                break;
            }
        }

        if(!$stok_hatasi) {
            mysqli_data_seek($sepet_sorgu, 0);
            while($urun = mysqli_fetch_assoc($sepet_sorgu)) {
                $toplam = $urun['fiyat'] * $urun['adet'];
                // Siparişi ekle
                mysqli_query($baglanti,
                    "INSERT INTO siparisler (kullanici_id, kitap_id, adet, toplam_fiyat, adres, durum)
                     VALUES ($kullanici_id, {$urun['kitap_id']}, {$urun['adet']}, $toplam, '$adres', 'hazirlaniyor')"
                );
                $siparis_id = mysqli_insert_id($baglanti);
                $siparis_ids[] = $siparis_id;
                // Stok düş
                mysqli_query($baglanti,
                    "UPDATE kitaplar SET stok = stok - {$urun['adet']} WHERE id={$urun['kitap_id']}"
                );
            }
            // Sepeti temizle
            mysqli_query($baglanti,
                "DELETE FROM sepet WHERE kullanici_id=$kullanici_id AND tur='satin_alma'"
            );
            $mesaj = ['tur' => 'basari', 'metin' => 'Siparişiniz alındı! Sipariş takibinden durumunu izleyebilirsiniz.'];
        }
    }
}

// Sepet verilerini çek
$sepet_sorgu = mysqli_query($baglanti,
    "SELECT s.*, k.kitap_adi, k.yazar_adi, k.fiyat, k.kapak_resmi, k.stok
     FROM sepet s
     JOIN kitaplar k ON s.kitap_id = k.id
     WHERE s.kullanici_id=$kullanici_id AND s.tur='satin_alma'
     ORDER BY s.id DESC"
);

$sepet_urunler = [];
$genel_toplam  = 0;
while($u = mysqli_fetch_assoc($sepet_sorgu)) {
    $u['ara_toplam'] = $u['fiyat'] * $u['adet'];
    $genel_toplam   += $u['ara_toplam'];
    $sepet_urunler[] = $u;
}

// Sepet adedi navbar için
$sepet_adet = count($sepet_urunler);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sepetim — Büyülü Kütüphane</title>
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
        .sayfa { position:relative; z-index:1; max-width:1100px; margin:0 auto; padding:40px 40px 80px; }

        .sayfa-baslik {
            font-family:'Cinzel Decorative',cursive;
            color:var(--altin);
            font-size:28px;
            text-align:center;
            margin-bottom:8px;
            text-shadow:0 0 30px rgba(201,168,76,0.3);
        }
        .sayfa-alt {
            text-align:center;
            font-style:italic;
            color:var(--krem-koyu);
            opacity:0.6;
            font-size:14px;
            margin-bottom:32px;
        }

        .altin-ayrac { display:flex; align-items:center; gap:16px; margin:0 auto 32px; max-width:400px; }
        .altin-ayrac::before,.altin-ayrac::after { content:''; flex:1; height:1px; background:linear-gradient(90deg,transparent,var(--altin),transparent); }
        .altin-ayrac span { color:var(--altin); }

        /* MESAJ */
        .mesaj { padding:14px 20px; border-radius:4px; font-family:'Cinzel',serif; font-size:13px; margin-bottom:24px; animation:kaydir 0.4s ease; }
        @keyframes kaydir { from{opacity:0;transform:translateY(-10px)} to{opacity:1;transform:translateY(0)} }
        .mesaj-basari { background:rgba(30,70,30,0.8); border:1px solid rgba(100,200,100,0.3); color:#7ecf7e; }
        .mesaj-hata   { background:rgba(80,20,20,0.8); border:1px solid rgba(200,80,80,0.3); color:#e07070; }

        /* LAYOUT */
        .sepet-layout { display:grid; grid-template-columns:1fr 360px; gap:28px; align-items:start; }

        /* ÜRÜNLER */
        .urunler-kutu {
            background:linear-gradient(160deg,rgba(26,21,53,0.7),rgba(13,10,26,0.8));
            border:1px solid rgba(201,168,76,0.2);
            border-radius:4px;
            overflow:hidden;
        }

        .urun-satir {
            display:flex;
            align-items:center;
            gap:16px;
            padding:20px 24px;
            border-bottom:1px solid rgba(201,168,76,0.1);
            transition:background 0.2s;
        }
        .urun-satir:last-child { border-bottom:none; }
        .urun-satir:hover { background:rgba(201,168,76,0.04); }

        .urun-kapak {
            width:60px; height:85px;
            object-fit:cover;
            border-radius:2px 4px 4px 2px;
            box-shadow:2px 2px 8px rgba(0,0,0,0.5);
            flex-shrink:0;
        }

        .urun-kapak-yok {
            width:60px; height:85px;
            background:linear-gradient(145deg,#1a2a4a,#0d1a35);
            border-left:4px solid var(--altin);
            border-radius:2px 4px 4px 2px;
            display:flex; align-items:center; justify-content:center;
            font-size:20px; flex-shrink:0;
        }

        .urun-bilgi { flex:1; min-width:0; }
        .urun-adi { font-family:'Cinzel',serif; color:var(--altin-acik); font-size:14px; margin-bottom:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .urun-yazar { font-style:italic; color:var(--krem-koyu); font-size:12px; opacity:0.7; margin-bottom:8px; }
        .urun-fiyat-birim { font-family:'Cinzel',serif; color:var(--krem-koyu); font-size:12px; opacity:0.6; }

        .adet-form { display:flex; align-items:center; gap:8px; }
        .adet-input {
            width:55px; padding:5px 8px;
            background:rgba(255,255,255,0.05);
            border:1px solid rgba(201,168,76,0.25);
            border-radius:3px;
            color:var(--krem);
            font-family:'Cinzel',serif; font-size:13px;
            text-align:center; outline:none;
        }
        .adet-btn {
            padding:5px 10px;
            background:rgba(201,168,76,0.1);
            border:1px solid rgba(201,168,76,0.25);
            border-radius:3px;
            color:var(--altin);
            font-size:11px; font-family:'Cinzel',serif;
            cursor:pointer; transition:all 0.2s;
        }
        .adet-btn:hover { background:rgba(201,168,76,0.2); }

        .urun-toplam { font-family:'Cinzel',serif; color:var(--altin); font-size:16px; font-weight:600; min-width:80px; text-align:right; }

        .sil-btn {
            color:rgba(200,80,80,0.6);
            text-decoration:none;
            font-size:18px;
            transition:color 0.2s;
            flex-shrink:0;
        }
        .sil-btn:hover { color:#e07070; }

        /* BOŞ SEPET */
        .bos-sepet {
            text-align:center; padding:60px 20px;
            color:var(--krem-koyu); opacity:0.5;
        }
        .bos-sepet .ikon { font-size:48px; display:block; margin-bottom:16px; }
        .bos-sepet p { font-style:italic; margin-bottom:20px; }
        .bos-sepet a { color:var(--altin); font-family:'Cinzel',serif; font-size:12px; letter-spacing:0.1em; }

        /* ÖZET KUTU */
        .ozet-kutu {
            background:linear-gradient(160deg,rgba(26,21,53,0.8),rgba(13,10,26,0.9));
            border:1px solid rgba(201,168,76,0.25);
            border-radius:4px;
            padding:28px;
            position:sticky;
            top:90px;
        }

        .ozet-baslik {
            font-family:'Cinzel',serif;
            color:var(--altin);
            font-size:14px;
            letter-spacing:0.12em;
            text-transform:uppercase;
            margin-bottom:20px;
            padding-bottom:12px;
            border-bottom:1px solid rgba(201,168,76,0.2);
        }

        .ozet-satir { display:flex; justify-content:space-between; margin-bottom:10px; font-size:13px; color:var(--krem-koyu); }
        .ozet-satir.toplam { font-family:'Cinzel',serif; color:var(--altin); font-size:18px; font-weight:600; margin-top:14px; padding-top:14px; border-top:1px solid rgba(201,168,76,0.2); }

        .adres-label { font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.12em; color:var(--altin-acik); text-transform:uppercase; display:block; margin-bottom:6px; margin-top:20px; }
        .adres-input {
            width:100%; padding:10px 12px;
            background:rgba(255,255,255,0.05);
            border:1px solid rgba(201,168,76,0.25);
            border-radius:3px;
            color:var(--krem);
            font-family:'IM Fell English',serif;
            font-size:13px; outline:none; resize:vertical;
            min-height:80px;
            transition:border-color 0.3s;
        }
        .adres-input:focus { border-color:rgba(201,168,76,0.5); }
        .adres-input::placeholder { color:rgba(245,237,214,0.25); font-style:italic; }

        .siparis-btn {
            width:100%; margin-top:16px; padding:13px;
            background:linear-gradient(135deg,#8b6914,#c9a84c,#8b6914);
            background-size:200% 100%;
            border:1px solid var(--altin);
            border-radius:3px;
            color:var(--koyu);
            font-family:'Cinzel',serif;
            font-size:13px; font-weight:600;
            letter-spacing:0.12em; text-transform:uppercase;
            cursor:pointer; transition:all 0.3s;
        }
        .siparis-btn:hover { background-position:right; box-shadow:0 0 20px rgba(201,168,76,0.3); transform:translateY(-1px); }
        .siparis-btn:disabled { opacity:0.4; cursor:not-allowed; transform:none; }

        .guvenli-odeme {
            text-align:center; margin-top:12px;
            font-family:'Cinzel',serif; font-size:10px;
            color:var(--krem-koyu); opacity:0.4; letter-spacing:0.1em;
        }

        /* SİPARİŞLERİM linki */
        .siparislerim-link {
            display:block; text-align:center; margin-top:14px;
            color:var(--altin-acik); font-family:'Cinzel',serif;
            font-size:11px; letter-spacing:0.1em; text-decoration:none;
            opacity:0.7; transition:opacity 0.2s;
        }
        .siparislerim-link:hover { opacity:1; }
    body,td,th {
    font-family: "IM Fell English", serif;
}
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
            <a href="sepet.php" class="nav-btn nav-btn-aktif">🛒 Sepet (<?php echo $sepet_adet; ?>)</a>
            <a href="odunclerim.php" class="nav-btn nav-btn-cerceve">📖 Ödünçlerim</a>
            <a href="siparislerim.php" class="nav-btn nav-btn-cerceve">📦 Siparişlerim</a>
            <a href="kullanici_cikis.php" class="nav-btn nav-btn-cerceve">Çıkış</a>
        </div>
    </div>
</nav>

<div class="sayfa">
    <h1 class="sayfa-baslik">🛒 Sepetim</h1>
    <p class="sayfa-alt">Seçtiğin büyülü kitaplar seni bekliyor...</p>
    <div class="altin-ayrac"><span>✦</span></div>

    <?php if(!empty($mesaj)): ?>
    <div class="mesaj mesaj-<?php echo $mesaj['tur']; ?>">
        <?php echo $mesaj['tur'] == 'basari' ? '✓' : '⚠'; ?> <?php echo $mesaj['metin']; ?>
        <?php if($mesaj['tur'] == 'basari'): ?>
            <a href="siparislerim.php" style="color:var(--altin-acik); margin-left:12px; font-size:12px;">Siparişlerimi Görüntüle →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if(empty($sepet_urunler)): ?>
    <div class="bos-sepet">
        <span class="ikon">🛒</span>
        <p>Sepetin henüz boş, büyülü kitapları keşfet...</p>
        <a href="anasayfa.php">✦ Kitaplara Göz At</a>
    </div>
    <?php else: ?>

    <div class="sepet-layout">
        <!-- ÜRÜNLER -->
        <div class="urunler-kutu">
            <?php foreach($sepet_urunler as $urun): ?>
            <div class="urun-satir">
                <?php if($urun['kapak_resmi'] && file_exists($urun['kapak_resmi'])): ?>
                    <img src="<?php echo $urun['kapak_resmi']; ?>" class="urun-kapak" alt="">
                <?php else: ?>
                    <div class="urun-kapak-yok">📖</div>
                <?php endif; ?>

                <div class="urun-bilgi">
                    <div class="urun-adi"><?php echo htmlspecialchars($urun['kitap_adi']); ?></div>
                    <div class="urun-yazar"><?php echo htmlspecialchars($urun['yazar_adi']); ?></div>
                    <div class="urun-fiyat-birim"><?php echo number_format($urun['fiyat'],2); ?> ₺ / adet</div>
                    <form method="POST" class="adet-form" style="margin-top:8px;">
                        <input type="hidden" name="sepet_id" value="<?php echo $urun['id']; ?>">
                        <input type="number" name="yeni_adet" class="adet-input"
                               value="<?php echo $urun['adet']; ?>"
                               min="1" max="<?php echo $urun['stok']; ?>">
                        <button type="submit" name="adet_guncelle" class="adet-btn">Güncelle</button>
                    </form>
                </div>

                <div class="urun-toplam"><?php echo number_format($urun['ara_toplam'],2); ?> ₺</div>
                <a href="sepet.php?sil=<?php echo $urun['id']; ?>"
                   class="sil-btn"
                   onclick="return confirm('Bu kitabı sepetten çıkarmak istediğine emin misin?')">✕</a>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- ÖZET -->
        <div class="ozet-kutu">
            <div class="ozet-baslik">✦ Sipariş Özeti</div>

            <?php foreach($sepet_urunler as $urun): ?>
            <div class="ozet-satir">
                <span><?php echo htmlspecialchars(mb_strimwidth($urun['kitap_adi'],0,22,'...')); ?> x<?php echo $urun['adet']; ?></span>
                <span><?php echo number_format($urun['ara_toplam'],2); ?> ₺</span>
            </div>
            <?php endforeach; ?>

            <div class="ozet-satir toplam">
                <span>Toplam</span>
                <span><?php echo number_format($genel_toplam,2); ?> ₺</span>
            </div>

            <form method="POST">
                <label class="adres-label">Teslimat Adresi</label>
                <textarea name="adres" class="adres-input" placeholder="Mahalle, sokak, bina no, daire no, ilçe, şehir..."></textarea>
                <button type="submit" name="siparis_ver" class="siparis-btn">
                    ✦ Siparişi Tamamla
                </button>
            </form>

            <div class="guvenli-odeme">🔒 Güvenli Sipariş</div>
            <a href="siparislerim.php" class="siparislerim-link">📦 Siparişlerimi Görüntüle →</a>
        </div>
    </div>

    <?php endif; ?>
</div>

<footer style="position:relative;z-index:1;border-top:1px solid rgba(201,168,76,0.15);padding:24px 40px;text-align:center;background:rgba(13,10,26,0.8);">
    <p style="font-family:'Cinzel',serif;font-size:11px;letter-spacing:0.15em;color:var(--krem-koyu);opacity:0.4;">✦ Büyülü Kütüphane — Sihirli Kitapların Evidir ✦</p>
</footer>

</body>
</html>