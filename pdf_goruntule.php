<?php
session_start();
include("vt_baglan.php");

if(!isset($_SESSION['kullanici_id'])) {
    header("Location: kullanici_giris.php");
    exit();
}

$kullanici_id = (int)$_SESSION['kullanici_id'];
$kitap_id     = isset($_GET['kitap_id']) ? (int)$_GET['kitap_id'] : 0;

if(!$kitap_id) {
    header("Location: anasayfa.php");
    exit();
}

// Aktif ödünç kontrolü
$bugun = date('Y-m-d');
$odunc = mysqli_fetch_assoc(mysqli_query($baglanti,
    "SELECT * FROM odunc 
     WHERE kullanici_id=$kullanici_id 
     AND kitap_id=$kitap_id 
     AND durum='aktif' 
     AND iade_tarihi >= '$bugun'
     LIMIT 1"
));

if(!$odunc) {
    header("Location: kitap_detay.php?id=$kitap_id");
    exit();
}

// Kitabı getir
$kitap = mysqli_fetch_assoc(mysqli_query($baglanti,
    "SELECT * FROM kitaplar WHERE id=$kitap_id"
));

if(!$kitap || empty($kitap['pdf_dosya']) || !file_exists($kitap['pdf_dosya'])) {
    header("Location: kitap_detay.php?id=$kitap_id");
    exit();
}

$kalan_gun = (int)ceil((strtotime($odunc['iade_tarihi']) - strtotime($bugun)) / 86400);

// ?oku=1 varsa PDF'i PHP üzerinden tarayıcıya gönder (indirilemez)
if(isset($_GET['oku'])) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="kitap.pdf"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($kitap['pdf_dosya']));
    ob_clean();
    flush();
    readfile($kitap['pdf_dosya']);
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($kitap['kitap_adi']); ?> — PDF Görüntüleyici</title>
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
            flex-direction: column;
            user-select: none;
            -webkit-user-select: none;
        }

        .ust-bar {
            position: relative;
            background: linear-gradient(180deg, rgba(13,10,26,0.98), rgba(26,21,53,0.95));
            border-bottom: 1px solid rgba(201,168,76,0.25);
            padding: 0 24px;
            display: flex;
            align-items: center;
            height: 56px;
            gap: 16px;
            flex-shrink: 0;
            z-index: 10;
        }
        .ust-bar::after {
            content: ''; position: absolute;
            bottom: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, var(--altin), transparent);
        }

        .kitap-adi-bar {
            font-family: 'Cinzel', serif;
            color: var(--altin);
            font-size: 14px;
            letter-spacing: 0.08em;
        }

        .sure-badge {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            color: var(--krem-koyu);
            background: rgba(201,168,76,0.1);
            border: 1px solid rgba(201,168,76,0.2);
            padding: 4px 12px;
            border-radius: 3px;
        }
        <?php if($kalan_gun <= 2): ?>
        .sure-badge {
            background: rgba(180,50,50,0.2);
            border-color: rgba(220,80,80,0.35);
            color: #f4a0a0;
            animation: yanip 1.5s ease-in-out infinite;
        }
        @keyframes yanip { 0%,100%{opacity:1} 50%{opacity:0.6} }
        <?php endif; ?>

        .geri-btn {
            margin-left: auto;
            padding: 6px 14px;
            background: transparent;
            border: 1px solid rgba(201,168,76,0.3);
            border-radius: 3px;
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 11px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .geri-btn:hover { border-color: var(--altin); color: var(--altin); }

        .pdf-wrapper {
            flex: 1;
            position: relative;
            width: 100%;
            overflow: hidden;
        }

        /* Şeffaf overlay — iframe üzerinde sağ tık engeli */
        .pdf-overlay {
            position: absolute;
            inset: 0;
            z-index: 5;
            background: transparent;
            pointer-events: none;
        }

        .pdf-cerceve {
            width: 100%;
            height: 100%;
            min-height: calc(100vh - 56px);
            border: none;
            display: block;
        }
    </style>
</head>
<body>

<div class="ust-bar">
    <span style="font-size:20px;">📖</span>
    <span class="kitap-adi-bar"><?php echo htmlspecialchars($kitap['kitap_adi']); ?></span>
    <span class="sure-badge">
        ⏳ <?php echo $kalan_gun; ?> gün kaldı — 
        <?php echo date('d.m.Y', strtotime($odunc['iade_tarihi'])); ?> tarihine kadar
    </span>
    <a href="kitap_detay.php?id=<?php echo $kitap_id; ?>" class="geri-btn">← Geri Dön</a>
</div>

<div class="pdf-wrapper">
    <div class="pdf-overlay" oncontextmenu="return false;"></div>
    <!-- PDF direkt dosya yolu değil, PHP üzerinden sunuluyor -->
    <iframe
        class="pdf-cerceve"
        src="pdf_goruntule.php?kitap_id=<?php echo $kitap_id; ?>&oku=1#toolbar=0&navpanes=0&scrollbar=1"
        type="application/pdf">
        <p style="padding:40px; text-align:center; color:var(--krem-koyu);">
            Tarayıcınız PDF görüntülemeyi desteklemiyor.
        </p>
    </iframe>
</div>

<script>
    // Sağ tık engeli
    document.addEventListener('contextmenu', e => e.preventDefault());

    // Ctrl+S, Ctrl+P engeli
    document.addEventListener('keydown', function(e) {
        if(e.ctrlKey && ['s','S','p','P','u','U'].includes(e.key)) {
            e.preventDefault();
        }
    });
</script>

</body>
</html>
