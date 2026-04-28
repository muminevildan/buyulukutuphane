<?php
session_start();
include("vt_baglan.php");

// Kitap ID kontrolü
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: anasayfa.php");
    exit;
}

$kitap_id     = (int)$_GET['id'];
$kullanici_id = isset($_SESSION['kullanici_id']) ? (int)$_SESSION['kullanici_id'] : 0;

// Kitabı getir
$kitap = mysqli_fetch_assoc(mysqli_query($baglanti,
    "SELECT * FROM kitaplar WHERE id = $kitap_id"
));
if(!$kitap) { header("Location: anasayfa.php"); exit; }

// ===== SEPETE EKLE =====
if(isset($_POST['sepete_ekle'])) {
    if(!$kullanici_id) { header("Location: kullanici_giris.php"); exit; }
    $adet = max(1, (int)$_POST['adet']);

    if($kitap['stok'] <= 0) {
        $mesaj = ['tur'=>'hata', 'metin'=>'Bu kitap stokta bulunmamaktadır.'];
    } else {
        $mevcut = mysqli_fetch_assoc(mysqli_query($baglanti,
            "SELECT id, adet FROM sepet WHERE kullanici_id=$kullanici_id AND kitap_id=$kitap_id AND tur='satin_alma'"
        ));
        if($mevcut) {
            $yeni_adet = min($mevcut['adet'] + $adet, $kitap['stok']);
            mysqli_query($baglanti, "UPDATE sepet SET adet=$yeni_adet WHERE id={$mevcut['id']}");
        } else {
            $adet = min($adet, $kitap['stok']);
            mysqli_query($baglanti,
                "INSERT INTO sepet (kullanici_id, kitap_id, adet, tur) VALUES ($kullanici_id, $kitap_id, $adet, 'satin_alma')"
            );
        }
        $mesaj = ['tur'=>'basari', 'metin'=>'Kitap sepetinize eklendi!'];
    }
}

// ===== ÖDÜNÇ AL =====
if(isset($_POST['odunc_al'])) {
    if(!$kullanici_id) { header("Location: kullanici_giris.php"); exit; }

    $alis = mysqli_real_escape_string($baglanti, $_POST['alis_tarihi']);
    $iade = mysqli_real_escape_string($baglanti, $_POST['iade_tarihi']);

    if(empty($alis) || empty($iade)) {
        $mesaj = ['tur'=>'hata', 'metin'=>'Lütfen tarih aralığı seçiniz.'];
    } elseif(strtotime($iade) <= strtotime($alis)) {
        $mesaj = ['tur'=>'hata', 'metin'=>'İade tarihi alış tarihinden sonra olmalıdır.'];
    } elseif($kitap['odunc_stok'] <= 0) {
        $mesaj = ['tur'=>'hata', 'metin'=>'Bu kitap için ödünç stoku tükenmiştir.'];
    } else {
        $aktif = mysqli_fetch_assoc(mysqli_query($baglanti,
            "SELECT id FROM odunc WHERE kullanici_id=$kullanici_id AND kitap_id=$kitap_id AND durum='aktif'"
        ));
        if($aktif) {
            $mesaj = ['tur'=>'hata', 'metin'=>'Bu kitabı zaten ödünç almaktasınız.'];
        } else {
            mysqli_query($baglanti,
                "INSERT INTO odunc (kullanici_id, kitap_id, alis_tarihi, iade_tarihi, durum)
                 VALUES ($kullanici_id, $kitap_id, '$alis', '$iade', 'aktif')"
            );
            mysqli_query($baglanti, "UPDATE kitaplar SET odunc_stok = odunc_stok - 1 WHERE id=$kitap_id");
            $mesaj = ['tur'=>'basari', 'metin'=>'Kitap ödünç listenize eklendi! PDF erişiminiz açıldı.'];
        }
    }
    $kitap = mysqli_fetch_assoc(mysqli_query($baglanti, "SELECT * FROM kitaplar WHERE id=$kitap_id"));
}

// ===== PDF ERİŞİM KONTROLÜ =====
$pdf_erisim  = false;
$pdf_mesaj   = '';
$odunc_bitis = null;
$kalan_gun   = 0;

if($kullanici_id) {
    $odunc = mysqli_fetch_assoc(mysqli_query($baglanti,
        "SELECT * FROM odunc WHERE kullanici_id=$kullanici_id AND kitap_id=$kitap_id AND durum='aktif' ORDER BY id DESC LIMIT 1"
    ));
    if($odunc) {
        $bugun = date('Y-m-d');
        if($bugun <= $odunc['iade_tarihi']) {
            $pdf_erisim  = true;
            $odunc_bitis = $odunc['iade_tarihi'];
            $kalan_gun   = (int)ceil((strtotime($odunc['iade_tarihi']) - strtotime($bugun)) / 86400);
        } else {
            mysqli_query($baglanti, "UPDATE odunc SET durum='iade' WHERE id={$odunc['id']}");
            mysqli_query($baglanti, "UPDATE kitaplar SET odunc_stok = odunc_stok + 1 WHERE id=$kitap_id");
            $pdf_mesaj = 'Ödünç süreniz dolmuştur. PDF erişiminiz kapatılmıştır.';
            $kitap = mysqli_fetch_assoc(mysqli_query($baglanti, "SELECT * FROM kitaplar WHERE id=$kitap_id"));
        }
    }
}

// Sepet adedi (navbar badge)
$sepet_adet = 0;
if($kullanici_id) {
    $sa = mysqli_fetch_assoc(mysqli_query($baglanti,
        "SELECT COUNT(*) as t FROM sepet WHERE kullanici_id=$kullanici_id"
    ));
    $sepet_adet = $sa['t'];
}

$stok       = (int)$kitap['stok'];
$odunc_stok = (int)$kitap['odunc_stok'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($kitap['kitap_adi']); ?> — Büyülü Kütüphane</title>
	<?php include("css_uret.php"); ?>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Cinzel:wght@400;500;600&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --koyu: #0d0a1a; --lacivert: #1a1535; --bordo: #6b1a2a;
            --altin: #c9a84c; --altin-acik: #e8d08a;
            --krem: #f5edd6; --krem-koyu: #d4c4a0; --mor: #2d1b4e;
        }
        body { font-family:'IM Fell English',serif; background-color:var(--koyu); color:var(--krem); min-height:100vh; }
        body::before {
            content:''; position:fixed; inset:0; pointer-events:none; z-index:0;
            background:
                radial-gradient(ellipse at 15% 10%, rgba(45,27,78,0.5) 0%, transparent 50%),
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
        .nav-btn { padding:7px 16px; border-radius:3px; font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.1em; text-decoration:none; transition:all 0.3s; cursor:pointer; border:none; }
        .nav-btn-altin { background:linear-gradient(135deg,#8b6914,#c9a84c); color:var(--koyu); font-weight:600; }
        .nav-btn-altin:hover { box-shadow:0 0 15px rgba(201,168,76,0.3); transform:translateY(-1px); }
        .nav-btn-cerceve { background:transparent; color:var(--krem-koyu); border:1px solid rgba(201,168,76,0.3); }
        .nav-btn-cerceve:hover { border-color:var(--altin); color:var(--altin); }
        .kullanici-bilgi { display:flex; align-items:center; gap:8px; color:var(--altin-acik); font-family:'Cinzel',serif; font-size:12px; }
        .sepet-badge { position:relative; }
        .sepet-sayi { position:absolute; top:-6px; right:-6px; background:var(--bordo); color:var(--krem); font-size:9px; font-family:'Cinzel',serif; width:16px; height:16px; border-radius:50%; display:flex; align-items:center; justify-content:center; }

        /* BREADCRUMB */
        .breadcrumb { position:relative; z-index:1; max-width:1200px; margin:0 auto; padding:20px 40px 0; font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.1em; color:var(--krem-koyu); opacity:0.6; }
        .breadcrumb a { color:var(--altin); text-decoration:none; }
        .breadcrumb a:hover { text-decoration:underline; }

        /* MESAJ */
        .mesaj-kutu { position:relative; z-index:1; max-width:1200px; margin:16px auto 0; padding:0 40px; }
        .mesaj { padding:14px 20px; border-radius:4px; font-family:'Cinzel',serif; font-size:13px; letter-spacing:0.05em; animation:kaydir 0.4s ease; }
        @keyframes kaydir { from{opacity:0;transform:translateY(-10px)} to{opacity:1;transform:translateY(0)} }
        .mesaj-basari { background:rgba(30,70,30,0.8); border:1px solid rgba(100,200,100,0.3); color:#7ecf7e; }
        .mesaj-hata   { background:rgba(80,20,20,0.8); border:1px solid rgba(200,80,80,0.3); color:#e07070; }

        /* ANA LAYOUT */
        .detay-alan { position:relative; z-index:1; max-width:1200px; margin:30px auto 60px; padding:0 40px; display:grid; grid-template-columns:300px 1fr; gap:50px; align-items:start; }

        /* KAPAK */
        .kapak-bolum { position:sticky; top:90px; }
        .kapak-cerceve { position:relative; width:100%; }
        .kapak-golge { position:absolute; inset:-20px; background:radial-gradient(ellipse at center,rgba(201,168,76,0.12) 0%,transparent 70%); border-radius:50%; animation:nabiz 4s ease-in-out infinite; }
        @keyframes nabiz { 0%,100%{opacity:0.4;transform:scale(0.95)} 50%{opacity:1;transform:scale(1.05)} }
        .kapak-img { position:relative; width:100%; height:420px; object-fit:cover; border-radius:3px 10px 10px 3px; box-shadow:-5px 0 15px rgba(0,0,0,0.5),5px 0 25px rgba(0,0,0,0.7),inset -4px 0 8px rgba(0,0,0,0.4); display:block; }
        .kapak-yok { position:relative; width:100%; height:420px; border-radius:3px 10px 10px 3px; background:linear-gradient(160deg,#1a2a4a,#0d1a35); border-left:8px solid #2a4a8a; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; box-shadow:-5px 0 15px rgba(0,0,0,0.5),5px 0 25px rgba(0,0,0,0.7); }
        .kapak-yok-ikon { font-size:48px; }
        .kapak-yok-adi { font-family:'Cinzel',serif; color:var(--altin-acik); font-size:14px; text-align:center; padding:0 16px; line-height:1.5; }
        .kapak-yok-yazar { font-style:italic; color:var(--krem-koyu); font-size:12px; opacity:0.7; }

        /* STOK GÖSTERGESİ */
        .stok-gosterge { margin-top:14px; padding:11px 16px; border-radius:4px; font-family:'Cinzel',serif; font-size:12px; letter-spacing:0.08em; display:flex; align-items:center; gap:8px; }
        .stok-var-gos  { background:rgba(30,70,30,0.6);  border:1px solid rgba(100,200,100,0.25); color:#7ecf7e; }
        .stok-az-gos   { background:rgba(80,55,10,0.7);  border:1px solid rgba(201,168,76,0.3);   color:var(--altin-acik); }
        .stok-yok-gos  { background:rgba(70,15,15,0.7);  border:1px solid rgba(200,80,80,0.25);   color:#e07070; }
        .stok-nokta { width:8px; height:8px; border-radius:50%; flex-shrink:0; }
        .stok-var-gos .stok-nokta { background:#7ecf7e; box-shadow:0 0 6px #7ecf7e; animation:yanip 2s ease infinite; }
        .stok-az-gos  .stok-nokta { background:var(--altin); box-shadow:0 0 6px var(--altin); animation:yanip 1s ease infinite; }
        .stok-yok-gos .stok-nokta { background:#e07070; }
        @keyframes yanip { 0%,100%{opacity:1} 50%{opacity:0.3} }

        /* DETAY BİLGİ */
        .detay-tur { font-family:'Cinzel',serif; font-size:10px; letter-spacing:0.3em; color:var(--altin); text-transform:uppercase; opacity:0.8; margin-bottom:10px; }
        .detay-baslik { font-family:'Cinzel Decorative',cursive; font-size:32px; color:var(--altin); line-height:1.3; margin-bottom:8px; text-shadow:0 0 30px rgba(201,168,76,0.3); }
        .detay-yazar { font-style:italic; color:var(--krem-koyu); font-size:16px; opacity:0.85; margin-bottom:24px; }
        .altin-cizgi { height:1px; background:linear-gradient(90deg,var(--altin),transparent); margin-bottom:24px; opacity:0.4; }
        .detay-fiyat { font-family:'Cinzel Decorative',cursive; font-size:36px; color:var(--altin-acik); margin-bottom:28px; text-shadow:0 0 20px rgba(201,168,76,0.2); }
        .detay-fiyat small { font-size:14px; color:var(--krem-koyu); opacity:0.6; font-family:'Cinzel',serif; }
        .detay-ozet { font-size:15px; line-height:1.8; color:var(--krem-koyu); opacity:0.85; margin-bottom:32px; border-left:2px solid rgba(201,168,76,0.3); padding-left:18px; font-style:italic; }

        /* AKSIYONLAR */
        .aksiyonlar { display:flex; flex-direction:column; gap:16px; margin-bottom:32px; }

        /* SEPET FORMU */
        .sepet-form { background:rgba(255,255,255,0.03); border:1px solid rgba(201,168,76,0.2); border-radius:6px; padding:20px; }
        .form-baslik { font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.2em; color:var(--altin); margin-bottom:14px; display:flex; align-items:center; gap:8px; }
        .adet-grup { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
        .adet-label { font-family:'Cinzel',serif; font-size:11px; color:var(--krem-koyu); letter-spacing:0.1em; }
        .adet-input { width:70px; padding:8px 12px; background:rgba(255,255,255,0.07); border:1px solid rgba(201,168,76,0.25); border-radius:3px; color:var(--krem); font-family:'Cinzel',serif; font-size:14px; text-align:center; outline:none; }
        .adet-input:focus { border-color:var(--altin); }
        .adet-max { font-size:11px; color:var(--krem-koyu); opacity:0.5; font-family:'Cinzel',serif; }
        .btn-sepet { width:100%; padding:13px; background:linear-gradient(135deg,#7a5a10,#c9a84c); color:var(--koyu); font-family:'Cinzel',serif; font-size:13px; font-weight:700; letter-spacing:0.15em; border:none; border-radius:4px; cursor:pointer; transition:all 0.3s; }
        .btn-sepet:hover { box-shadow:0 0 25px rgba(201,168,76,0.4); transform:translateY(-2px); }
        .btn-sepet:disabled { opacity:0.4; cursor:not-allowed; transform:none; box-shadow:none; }

        /* ÖDÜNÇ FORMU */
        .odunc-form { background:rgba(45,27,78,0.25); border:1px solid rgba(201,168,76,0.2); border-radius:6px; padding:20px; }
        .form-baslik-mor { font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.2em; color:var(--altin-acik); margin-bottom:14px; display:flex; align-items:center; gap:8px; }
        .tarih-grup { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px; }
        .tarih-alan label { display:block; font-family:'Cinzel',serif; font-size:10px; letter-spacing:0.15em; color:var(--krem-koyu); opacity:0.7; margin-bottom:6px; }
        .tarih-input { width:100%; padding:9px 12px; background:rgba(255,255,255,0.06); border:1px solid rgba(201,168,76,0.2); border-radius:3px; color:var(--krem); font-family:'Cinzel',serif; font-size:12px; outline:none; transition:border-color 0.3s; }
        .tarih-input:focus { border-color:var(--altin); }
        .tarih-input::-webkit-calendar-picker-indicator { filter:invert(0.7) sepia(1) saturate(2) hue-rotate(5deg); }
        .gun-goster { font-family:'Cinzel',serif; font-size:11px; color:var(--altin-acik); opacity:0.8; margin-bottom:12px; min-height:18px; }
        .btn-odunc { width:100%; padding:13px; background:linear-gradient(135deg,rgba(45,27,78,0.8),rgba(80,40,120,0.9)); color:var(--altin-acik); font-family:'Cinzel',serif; font-size:13px; font-weight:600; letter-spacing:0.15em; border:1px solid rgba(201,168,76,0.35); border-radius:4px; cursor:pointer; transition:all 0.3s; }
        .btn-odunc:hover { background:linear-gradient(135deg,rgba(60,35,100,0.9),rgba(100,55,160,0.95)); box-shadow:0 0 20px rgba(150,80,255,0.2); transform:translateY(-2px); }
        .btn-odunc:disabled { opacity:0.4; cursor:not-allowed; transform:none; box-shadow:none; }

        /* PDF KARTI */
        .pdf-kart { border-radius:6px; padding:20px; margin-bottom:4px; }
        .pdf-aktif { background:rgba(20,60,20,0.5); border:1px solid rgba(100,200,100,0.3); }
        .pdf-kapali { background:rgba(60,15,15,0.5); border:1px solid rgba(200,80,80,0.2); }
        .pdf-baslik { font-family:'Cinzel',serif; font-size:12px; letter-spacing:0.15em; margin-bottom:8px; }
        .pdf-aktif .pdf-baslik { color:#7ecf7e; }
        .pdf-kapali .pdf-baslik { color:#e07070; }
        .pdf-bitis { font-family:'Cinzel',serif; font-size:11px; color:var(--krem-koyu); opacity:0.7; margin-bottom:14px; }
        .btn-pdf { display:inline-flex; align-items:center; gap:8px; padding:11px 22px; background:linear-gradient(135deg,#1a4a1a,#2d7a2d); color:#a0e8a0; font-family:'Cinzel',serif; font-size:12px; letter-spacing:0.1em; border:1px solid rgba(100,200,100,0.35); border-radius:4px; text-decoration:none; transition:all 0.3s; }
        .btn-pdf:hover { box-shadow:0 0 20px rgba(100,200,100,0.2); transform:translateY(-2px); }

        /* VİDEO */
        .video-bolum { margin-top:32px; }
        .bolum-baslik { font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.25em; color:var(--altin); text-transform:uppercase; margin-bottom:14px; display:flex; align-items:center; gap:10px; opacity:0.8; }
        .bolum-baslik::after { content:''; flex:1; height:1px; background:linear-gradient(90deg,rgba(201,168,76,0.3),transparent); }
        .video-cerceve { border-radius:6px; overflow:hidden; border:1px solid rgba(201,168,76,0.2); background:rgba(0,0,0,0.4); }
        .video-cerceve iframe { width:100%; aspect-ratio:16/9; display:block; border:none; }
        .video-link-btn { display:inline-flex; align-items:center; gap:8px; padding:11px 22px; background:rgba(107,26,42,0.4); color:var(--krem-koyu); font-family:'Cinzel',serif; font-size:12px; letter-spacing:0.1em; border:1px solid rgba(201,168,76,0.2); border-radius:4px; text-decoration:none; transition:all 0.3s; }
        .video-link-btn:hover { border-color:var(--altin); color:var(--altin); }

        /* GİRİŞ UYARISI */
        .giris-uyari { background:rgba(45,27,78,0.4); border:1px solid rgba(201,168,76,0.2); border-radius:6px; padding:20px; text-align:center; }
        .giris-uyari p { font-size:13px; color:var(--krem-koyu); margin-bottom:14px; font-style:italic; }
        .giris-uyari a { color:var(--altin); text-decoration:none; font-family:'Cinzel',serif; font-size:12px; letter-spacing:0.1em; border:1px solid rgba(201,168,76,0.35); padding:9px 20px; border-radius:3px; display:inline-block; transition:all 0.3s; }
        .giris-uyari a:hover { background:rgba(201,168,76,0.1); }

        footer { position:relative; z-index:1; border-top:1px solid rgba(201,168,76,0.15); padding:24px 40px; text-align:center; background:rgba(13,10,26,0.8); margin-top:40px; }
        footer p { font-family:'Cinzel',serif; font-size:11px; letter-spacing:0.15em; color:var(--krem-koyu); opacity:0.4; }

        @media(max-width:900px) {
            .detay-alan { grid-template-columns:1fr; gap:30px; padding:0 20px; }
            .kapak-bolum { position:static; display:flex; flex-direction:column; align-items:center; }
            .kapak-img,.kapak-yok { height:300px; max-width:220px; }
            .detay-baslik { font-size:24px; }
            .tarih-grup { grid-template-columns:1fr; }
            .navbar { padding:0 20px; }
        }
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
            <?php if($kullanici_id): ?>
                <span class="kullanici-bilgi">⚡ <?php echo htmlspecialchars($_SESSION['ad_soyad']); ?></span>
                <a href="sepet.php" class="nav-btn nav-btn-cerceve sepet-badge">
                    🛒 Sepet
                    <?php if($sepet_adet > 0): ?><span class="sepet-sayi"><?php echo $sepet_adet; ?></span><?php endif; ?>
                </a>
                <a href="odunclerim.php" class="nav-btn nav-btn-cerceve">📚 Ödünçlerim</a>
                <a href="kullanici_cikis.php" class="nav-btn nav-btn-cerceve">Çıkış</a>
            <?php else: ?>
                <a href="kullanici_giris.php" class="nav-btn nav-btn-cerceve">Giriş Yap</a>
                <a href="kullanici_giris.php" class="nav-btn nav-btn-altin">Kayıt Ol</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="anasayfa.php">Ana Sayfa</a> ›
    <?php if($kitap['tur']): ?>
        <a href="anasayfa.php?tur=<?php echo urlencode($kitap['tur']); ?>"><?php echo htmlspecialchars($kitap['tur']); ?></a> ›
    <?php endif; ?>
    <?php echo htmlspecialchars($kitap['kitap_adi']); ?>
</div>

<!-- MESAJLAR -->
<?php if(isset($mesaj)): ?>
<div class="mesaj-kutu">
    <div class="mesaj mesaj-<?php echo $mesaj['tur']=='basari'?'basari':'hata'; ?>">
        <?php echo $mesaj['metin']; ?>
    </div>
</div>
<?php endif; ?>

<?php if($pdf_mesaj): ?>
<div class="mesaj-kutu">
    <div class="mesaj mesaj-hata">⚠ <?php echo $pdf_mesaj; ?></div>
</div>
<?php endif; ?>

<!-- İÇERİK -->
<div class="detay-alan">

    <!-- SOL: KAPAK -->
    <div class="kapak-bolum">
        <div class="kapak-cerceve">
            <div class="kapak-golge"></div>
            <?php if($kitap['kapak_resmi'] && file_exists($kitap['kapak_resmi'])): ?>
                <img src="<?php echo htmlspecialchars($kitap['kapak_resmi']); ?>"
                     alt="<?php echo htmlspecialchars($kitap['kitap_adi']); ?>"
                     class="kapak-img">
            <?php else: ?>
                <div class="kapak-yok">
                    <span class="kapak-yok-ikon">📖</span>
                    <span class="kapak-yok-adi"><?php echo htmlspecialchars($kitap['kitap_adi']); ?></span>
                    <span class="kapak-yok-yazar"><?php echo htmlspecialchars($kitap['yazar_adi']); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Satış stoğu -->
        <?php if($stok <= 0): ?>
            <div class="stok-gosterge stok-yok-gos"><span class="stok-nokta"></span> Satışta stok tükendi</div>
        <?php elseif($stok <= 3): ?>
            <div class="stok-gosterge stok-az-gos"><span class="stok-nokta"></span> Son <?php echo $stok; ?> adet!</div>
        <?php else: ?>
            <div class="stok-gosterge stok-var-gos"><span class="stok-nokta"></span> Stokta mevcut (<?php echo $stok; ?> adet)</div>
        <?php endif; ?>

        <!-- Ödünç stoğu -->
        <?php if($odunc_stok <= 0): ?>
            <div class="stok-gosterge stok-yok-gos" style="margin-top:8px"><span class="stok-nokta"></span> Ödünç stoku tükendi</div>
        <?php else: ?>
            <div class="stok-gosterge stok-var-gos" style="margin-top:8px"><span class="stok-nokta"></span> Ödünç verilebilir (<?php echo $odunc_stok; ?> kopya)</div>
        <?php endif; ?>
    </div>

    <!-- SAĞ: BİLGİ & AKSİYON -->
    <div class="detay-bilgi">

        <?php if($kitap['tur']): ?>
        <div class="detay-tur">✦ <?php echo htmlspecialchars($kitap['tur']); ?></div>
        <?php endif; ?>

        <h1 class="detay-baslik"><?php echo htmlspecialchars($kitap['kitap_adi']); ?></h1>
        <div class="detay-yazar">— <?php echo htmlspecialchars($kitap['yazar_adi']); ?></div>
        <div class="altin-cizgi"></div>
        <div class="detay-fiyat"><?php echo number_format($kitap['fiyat'],2); ?> ₺ <small>/ satın alma</small></div>

        <?php if($kitap['kitap_ozet']): ?>
        <div class="detay-ozet"><?php echo nl2br(htmlspecialchars($kitap['kitap_ozet'])); ?></div>
        <?php endif; ?>

        <div class="aksiyonlar">

        <?php if($kullanici_id): ?>

            <!-- PDF KARTI (aktif ödünç varsa) -->
            <?php if($pdf_erisim): ?>
            <div class="pdf-kart pdf-aktif">
                <div class="pdf-baslik">📖 PDF Erişiminiz Aktif</div>
                <div class="pdf-bitis">
                    Bitiş: <strong><?php echo date('d.m.Y', strtotime($odunc_bitis)); ?></strong>
                    &nbsp;•&nbsp; <?php echo $kalan_gun; ?> gün kaldı
                </div>
                <?php
                $pdf_url = '';
                if(!empty($kitap['pdf_dosya']) && file_exists($kitap['pdf_dosya'])) {
                    $pdf_url = 'pdf_goruntule.php?kitap_id='.$kitap_id;
                } elseif(!empty($kitap['pdf_link'])) {
                    $pdf_url = htmlspecialchars($kitap['pdf_link']);
                }
                ?>
                <?php if($pdf_url): ?>
                    <a href="<?php echo $pdf_url; ?>" target="_blank" class="btn-pdf">📄 PDF'i Görüntüle</a>
                <?php else: ?>
                    <p style="font-size:12px;color:var(--krem-koyu);opacity:0.6;font-style:italic;">PDF henüz yüklenmemiş.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- SEPETE EKLE -->
            <form method="POST" class="sepet-form">
                <div class="form-baslik">🛒 &nbsp; SATIN AL</div>
                <div class="adet-grup">
                    <span class="adet-label">Adet:</span>
                    <input type="number" name="adet" class="adet-input"
                           value="1" min="1" max="<?php echo max(1,$stok); ?>"
                           <?php if($stok<=0) echo 'disabled'; ?>>
                    <span class="adet-max">Maks: <?php echo $stok; ?></span>
                </div>
                <button type="submit" name="sepete_ekle" class="btn-sepet"
                        <?php if($stok<=0) echo 'disabled'; ?>>
                    <?php echo $stok>0 ? '🛒 Sepete Ekle' : '✕ Stok Tükendi'; ?>
                </button>
            </form>

            <!-- ÖDÜNÇ AL -->
            <?php if(!$pdf_erisim): ?>
            <form method="POST" class="odunc-form">
                <div class="form-baslik-mor">📚 &nbsp; ÖDÜNÇ AL</div>
                <div class="tarih-grup">
                    <div class="tarih-alan">
                        <label>Alış Tarihi</label>
                        <input type="date" name="alis_tarihi" class="tarih-input" id="alisTarihi"
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo date('Y-m-d'); ?>"
                               <?php if($odunc_stok<=0) echo 'disabled'; ?>>
                    </div>
                    <div class="tarih-alan">
                        <label>İade Tarihi</label>
                        <input type="date" name="iade_tarihi" class="tarih-input" id="iadeTarihi"
                               min="<?php echo date('Y-m-d',strtotime('+1 day')); ?>"
                               <?php if($odunc_stok<=0) echo 'disabled'; ?>>
                    </div>
                </div>
                <div class="gun-goster" id="gunGoster"></div>
                <button type="submit" name="odunc_al" class="btn-odunc"
                        <?php if($odunc_stok<=0) echo 'disabled'; ?>>
                    <?php echo $odunc_stok>0 ? '📚 Ödünç Al — PDF Erişimi Aç' : '✕ Ödünç Stoku Tükendi'; ?>
                </button>
            </form>
            <?php else: ?>
            <p style="font-family:'Cinzel',serif;font-size:11px;color:var(--krem-koyu);opacity:0.5;text-align:center;padding:8px;">
                Bu kitabı zaten ödünç almaktasınız.
            </p>
            <?php endif; ?>

        <?php else: ?>
            <div class="giris-uyari">
                <p>Kitap satın almak veya ödünç almak için giriş yapmalısınız.</p>
                <a href="kullanici_giris.php">🔑 Giriş Yap / Kayıt Ol</a>
            </div>
        <?php endif; ?>

        </div><!-- /aksiyonlar -->

        <!-- TANITIM VİDEOSU -->
        <?php if($kitap['tanitim_videosu']): ?>
        <div class="video-bolum">
            <div class="bolum-baslik">🎬 Tanıtım Videosu</div>
            <?php
            $video_url  = $kitap['tanitim_videosu'];
            $youtube_id = '';
            if(preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $video_url, $m)) {
                $youtube_id = $m[1];
            }
            ?>
            <?php if($youtube_id): ?>
            <div class="video-cerceve">
                <iframe src="https://www.youtube.com/embed/<?php echo $youtube_id; ?>"
                        allowfullscreen loading="lazy"></iframe>
            </div>
            <?php else: ?>
            <a href="<?php echo htmlspecialchars($video_url); ?>" target="_blank" class="video-link-btn">
                🎬 Videoyu İzle
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>
</div>

<footer>
    <p>✦ Büyülü Kütüphane — Sihirli Kitapların Evidir ✦</p>
</footer>

<script>
const alis   = document.getElementById('alisTarihi');
const iade   = document.getElementById('iadeTarihi');
const goster = document.getElementById('gunGoster');

function hesapla() {
    if(!alis||!iade||!alis.value||!iade.value) { if(goster) goster.textContent=''; return; }
    const fark = Math.round((new Date(iade.value) - new Date(alis.value)) / 86400000);
    if(fark > 0) {
        goster.textContent = '📅 ' + fark + ' günlük ödünç süresi';
        goster.style.color = 'var(--altin-acik)';
    } else {
        goster.textContent = '⚠ İade tarihi alış tarihinden sonra olmalı';
        goster.style.color = '#e07070';
    }
}

if(alis) alis.addEventListener('change', function() {
    if(iade) {
        const min = new Date(this.value);
        min.setDate(min.getDate()+1);
        iade.min = min.toISOString().split('T')[0];
        if(iade.value && iade.value <= this.value) iade.value = '';
    }
    hesapla();
});
if(iade) iade.addEventListener('change', hesapla);

// Mesaj otomatik söndür
const mesajEl = document.querySelector('.mesaj');
if(mesajEl) setTimeout(()=>{ mesajEl.style.transition='opacity 0.8s'; mesajEl.style.opacity='0'; }, 4000);
</script>

</body>
</html>