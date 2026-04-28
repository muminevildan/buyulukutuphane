<?php
session_start();
include("vt_baglan.php");

// Arama ve filtreleme
$where = "WHERE 1=1";
if(isset($_GET["ara"]) && $_GET["ara"] != "") {
    $ara = mysqli_real_escape_string($baglanti, $_GET["ara"]);
    $where .= " AND (kitap_adi LIKE '%$ara%' OR yazar_adi LIKE '%$ara%')";
}
if(isset($_GET["tur"]) && $_GET["tur"] != "") {
    $tur = mysqli_real_escape_string($baglanti, $_GET["tur"]);
    $where .= " AND tur='$tur'";
}

// Sayfalama
$sayfa_basi  = 24;
$sayfa       = isset($_GET['sayfa']) && is_numeric($_GET['sayfa']) ? max(1, (int)$_GET['sayfa']) : 1;
$baslangic   = ($sayfa - 1) * $sayfa_basi;

// Toplam kitap sayısı
$toplam_sonuc = mysqli_fetch_assoc(mysqli_query($baglanti, "SELECT COUNT(*) as toplam FROM kitaplar $where"));
$toplam_kitap = (int)$toplam_sonuc['toplam'];
$toplam_sayfa = (int)ceil($toplam_kitap / $sayfa_basi);
if($sayfa > $toplam_sayfa && $toplam_sayfa > 0) $sayfa = $toplam_sayfa;

$kitaplar = mysqli_query($baglanti, "SELECT * FROM kitaplar $where ORDER BY id DESC LIMIT $baslangic, $sayfa_basi");
$turler = mysqli_query($baglanti, "SELECT DISTINCT tur FROM kitaplar WHERE tur IS NOT NULL AND tur != ''");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Büyülü Kütüphane</title>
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
            --tahta: #2a1a0e;
        }

        body {
            font-family: 'IM Fell English', serif;
            background-color: var(--koyu);
            color: var(--krem);
            min-height: 100vh;
        }

        /* Arka plan doku */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse at 10% 0%, rgba(45,27,78,0.6) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 100%, rgba(107,26,42,0.3) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: linear-gradient(180deg, rgba(13,10,26,0.98) 0%, rgba(26,21,53,0.95) 100%);
            border-bottom: 1px solid rgba(201,168,76,0.25);
            box-shadow: 0 4px 30px rgba(0,0,0,0.5);
            padding: 0 40px;
        }

        .navbar::after {
            content: '';
            display: block;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--altin), var(--altin-acik), var(--altin), transparent);
        }

        .navbar-ic {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            height: 70px;
            gap: 24px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            flex-shrink: 0;
        }

        .logo-ikon { font-size: 28px; }

        .logo-yazi {
            font-family: 'Cinzel Decorative', cursive;
            color: var(--altin);
            font-size: 16px;
            text-shadow: 0 0 20px rgba(201,168,76,0.4);
            line-height: 1.2;
        }

        .logo-yazi small {
            display: block;
            font-family: 'Cinzel', serif;
            font-size: 9px;
            letter-spacing: 0.2em;
            color: var(--krem-koyu);
            opacity: 0.7;
        }

        /* Arama */
        .arama-form {
            flex: 1;
            max-width: 400px;
            position: relative;
        }

        .arama-form input {
            width: 100%;
            padding: 9px 16px 9px 40px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 3px;
            color: var(--krem);
            font-family: 'IM Fell English', serif;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .arama-form input:focus {
            border-color: rgba(201,168,76,0.5);
            box-shadow: 0 0 15px rgba(201,168,76,0.1);
        }

        .arama-form input::placeholder { color: rgba(245,237,214,0.3); font-style: italic; }

        .arama-ikon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--altin);
            opacity: 0.6;
            font-size: 14px;
        }

        /* Navbar sağ */
        .navbar-sag {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-left: auto;
        }

        .nav-btn {
            padding: 7px 16px;
            border-radius: 3px;
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.1em;
            text-decoration: none;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
        }

        .nav-btn-altin {
            background: linear-gradient(135deg, #8b6914, #c9a84c);
            color: var(--koyu);
            font-weight: 600;
        }

        .nav-btn-altin:hover {
            box-shadow: 0 0 15px rgba(201,168,76,0.3);
            transform: translateY(-1px);
        }

        .nav-btn-cerceve {
            background: transparent;
            color: var(--krem-koyu);
            border: 1px solid rgba(201,168,76,0.3);
        }

        .nav-btn-cerceve:hover {
            border-color: var(--altin);
            color: var(--altin);
        }

        .kullanici-bilgi {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--altin-acik);
            font-family: 'Cinzel', serif;
            font-size: 12px;
        }

        /* ===== HERO ===== */
        .hero {
            position: relative;
            z-index: 1;
            text-align: center;
            padding: 90px 40px 60px;
            overflow: hidden;
            min-height: 320px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        #hero-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .hero-icerik {
            position: relative;
            z-index: 2;
        }

        .hero-ust {
            font-family: 'Cinzel', serif;
            font-size: 10px;
            letter-spacing: 0.45em;
            color: var(--altin);
            opacity: 0.7;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .hero-baslik {
            font-family: 'Cinzel Decorative', cursive;
            color: var(--altin);
            font-size: 52px;
            text-shadow: 0 0 40px rgba(201,168,76,0.4);
            margin-bottom: 14px;
            animation: parlak 3s ease-in-out infinite;
            line-height: 1.2;
        }

        @keyframes parlak {
            0%, 100% { text-shadow: 0 0 20px rgba(201,168,76,0.3); }
            50% { text-shadow: 0 0 60px rgba(201,168,76,0.7), 0 0 120px rgba(201,168,76,0.25); }
        }

        .hero-alt {
            font-family: 'IM Fell English', serif;
            font-style: italic;
            color: var(--krem-koyu);
            font-size: 17px;
            opacity: 0.8;
            margin-bottom: 30px;
        }

        .hero-butonlar {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .hero-btn {
            padding: 12px 28px;
            font-family: 'Cinzel', serif;
            font-size: 12px;
            letter-spacing: 0.15em;
            text-decoration: none;
            border-radius: 3px;
            transition: all 0.3s;
            cursor: pointer;
        }

        .hero-btn-ana {
            background: linear-gradient(135deg, #7a5a10, #c9a84c, #e8d08a, #c9a84c);
            background-size: 200% auto;
            color: var(--koyu);
            font-weight: 700;
            border: none;
            animation: parla-btn 3s linear infinite;
        }

        @keyframes parla-btn {
            0% { background-position: 0% center; }
            100% { background-position: 200% center; }
        }

        .hero-btn-ana:hover {
            box-shadow: 0 0 25px rgba(201,168,76,0.5);
            transform: translateY(-2px);
        }

        .hero-btn-ikincil {
            background: transparent;
            color: var(--krem-koyu);
            border: 1px solid rgba(201,168,76,0.35);
        }

        .hero-btn-ikincil:hover {
            border-color: var(--altin);
            color: var(--altin);
            box-shadow: 0 0 15px rgba(201,168,76,0.15);
        }

        /* Altın çizgi ayraç */
        .altin-ayrac {
            display: flex;
            align-items: center;
            gap: 16px;
            max-width: 600px;
            margin: 24px auto;
        }
        .altin-ayrac::before, .altin-ayrac::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--altin), transparent);
        }
        .altin-ayrac span { color: var(--altin); font-size: 20px; }

        /* ===== STOK ROZET ===== */
        .stok-rozet {
            position: absolute;
            top: 8px;
            right: 4px;
            z-index: 10;
            font-family: 'Cinzel', serif;
            font-size: 9px;
            letter-spacing: 0.05em;
            padding: 3px 7px;
            border-radius: 2px;
            font-weight: 600;
            pointer-events: none;
        }

        .stok-var {
            background: rgba(30, 80, 30, 0.92);
            color: #7ecf7e;
            border: 1px solid rgba(100,200,100,0.35);
        }

        .stok-az {
            background: rgba(100, 60, 10, 0.95);
            color: var(--altin-acik);
            border: 1px solid rgba(201,168,76,0.4);
            animation: titres 1.5s ease-in-out infinite;
        }

        @keyframes titres {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .stok-yok {
            background: rgba(80, 10, 20, 0.95);
            color: #e06060;
            border: 1px solid rgba(200,80,80,0.35);
        }

        /* Stoku tükenen kitap kartı karartma */
        .kitap-kart.stok-tukendi .kitap-kapak,
        .kitap-kart.stok-tukendi .kitap-kapak-yok {
            filter: grayscale(60%) brightness(0.6);
        }

        .kitap-kart.stok-tukendi {
            cursor: not-allowed;
            pointer-events: none;
        }

        .kitap-kart.stok-tukendi:hover {
            transform: none;
        }

        /* ===== FİLTRELER ===== */
        .filtre-alan {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 40px 24px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filtre-baslik {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.15em;
            color: var(--altin);
            text-transform: uppercase;
        }

        .filtre-btn {
            padding: 6px 16px;
            background: transparent;
            border: 1px solid rgba(201,168,76,0.25);
            border-radius: 2px;
            color: var(--krem-koyu);
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.08em;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.25s;
        }

        .filtre-btn:hover, .filtre-btn.aktif {
            background: rgba(201,168,76,0.15);
            border-color: var(--altin);
            color: var(--altin);
        }

        /* ===== RAF SİSTEMİ ===== */
        .raf-alan {
            position: relative;
            z-index: 1;
            max-width: 1260px;
            margin: 0 auto;
            padding: 0 40px 60px;
        }

        .raf-etiket {
            font-family: 'Cinzel', serif;
            font-size: 10px;
            letter-spacing: 0.3em;
            color: var(--altin);
            opacity: 0.45;
            text-align: right;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        /* Dış vintage çerçeve */
        .raf-cerceve {
            position: relative;
            margin-bottom: 50px;
            padding: 16px 16px 0;
            background: linear-gradient(180deg, rgba(42,26,14,0.88) 0%, rgba(28,16,6,0.94) 100%);
            box-shadow:
                0 10px 45px rgba(0,0,0,0.75),
                inset 0 0 50px rgba(0,0,0,0.25),
                inset 1px 1px 0 rgba(201,168,76,0.1),
                inset -1px -1px 0 rgba(0,0,0,0.4);
        }

        /* Altın kenarlık — 4 taraf çizgili */
        .raf-cerceve-ic {
            position: absolute;
            inset: 5px;
            border: 1px solid rgba(201,168,76,0.25);
            pointer-events: none;
            z-index: 3;
        }

        .raf-cerceve-ic::before {
            content: '';
            position: absolute;
            inset: 3px;
            border: 1px solid rgba(201,168,76,0.1);
        }

        /* Köşe süs ikonları */
        .raf-koseler {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 6;
        }

        .raf-koseler span {
            position: absolute;
            font-size: 13px;
            color: var(--altin);
            opacity: 0.65;
            line-height: 1;
        }

        .raf-koseler span:nth-child(1) { top: 4px;   left: 6px; }
        .raf-koseler span:nth-child(2) { top: 4px;   right: 6px; }
        .raf-koseler span:nth-child(3) { bottom: 28px; left: 6px; }
        .raf-koseler span:nth-child(4) { bottom: 28px; right: 6px; }

        /* Üst ince altın çizgi */
        .raf-cerceve-ust-cizgi {
            position: absolute;
            top: 10px; left: 28px; right: 28px;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(201,168,76,0.5), rgba(232,208,138,0.7), rgba(201,168,76,0.5), transparent);
            pointer-events: none;
            z-index: 4;
        }

        /* Kitap grid — tam 6 kolon */
        .kitap-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 10px;
            padding: 8px 0 0;
            align-items: flex-end;
        }

        /* Tahta raf — detaylı vintage */
        .raf-tahta {
            position: relative;
            height: 22px;
            margin-top: -2px;
            background: linear-gradient(
                180deg,
                #5a3518 0%, #3d2410 20%,
                #2a1a0e 60%, #1e1008 85%, #150c06 100%
            );
            box-shadow:
                0 6px 20px rgba(0,0,0,0.8),
                0 2px 4px rgba(0,0,0,0.9),
                inset 0 2px 0 rgba(255,200,100,0.15),
                inset 0 -2px 4px rgba(0,0,0,0.6);
        }

        .raf-tahta::before {
            content: '';
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(
                90deg,
                transparent 0px, transparent 30px,
                rgba(0,0,0,0.1) 30px, rgba(0,0,0,0.1) 31px,
                transparent 31px, transparent 58px,
                rgba(255,180,80,0.04) 58px, rgba(255,180,80,0.04) 59px
            );
        }

        .raf-tahta::after {
            content: '';
            position: absolute;
            bottom: -7px; left: 0; right: 0;
            height: 7px;
            background: linear-gradient(180deg, #120a04 0%, transparent 100%);
        }

        /* Alt SVG süs çerçevesi */
        .raf-alt-sus {
            position: relative;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .raf-alt-sus svg {
            width: 100%;
            height: 34px;
            overflow: visible;
        }

        /* Kitap kartı */
        .kitap-kart {
            width: 155px;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: transform 0.3s;
            transform-origin: bottom center;
        }

        .kitap-kart:hover {
            transform: translateY(-12px);
            z-index: 5;
        }

        .kitap-kapak {
            width: 155px;
            height: 220px;
            object-fit: cover;
            display: block;
            border-radius: 2px 6px 6px 2px;
            box-shadow:
                -3px 0 8px rgba(0,0,0,0.4),
                3px 0 15px rgba(0,0,0,0.6),
                inset -3px 0 6px rgba(0,0,0,0.3);
        }

        /* Kapak yoksa */
        .kitap-kapak-yok {
            width: 155px;
            height: 220px;
            border-radius: 2px 6px 6px 2px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 12px;
            text-align: center;
            box-shadow:
                -3px 0 8px rgba(0,0,0,0.4),
                3px 0 15px rgba(0,0,0,0.6);
            position: relative;
            overflow: hidden;
        }

        /* Her kitaba farklı renk */
        .kitap-kart:nth-child(6n+1) .kitap-kapak-yok { background: linear-gradient(160deg, #1a2a4a, #0d1a35); border-left: 6px solid #2a4a8a; }
        .kitap-kart:nth-child(6n+2) .kitap-kapak-yok { background: linear-gradient(160deg, #3a0d1a, #1a0810); border-left: 6px solid #8a1a35; }
        .kitap-kart:nth-child(6n+3) .kitap-kapak-yok { background: linear-gradient(160deg, #1a3a1a, #0d1a0d); border-left: 6px solid #2a7a2a; }
        .kitap-kart:nth-child(6n+4) .kitap-kapak-yok { background: linear-gradient(160deg, #2a1a3a, #150d20); border-left: 6px solid #5a2a8a; }
        .kitap-kart:nth-child(6n+5) .kitap-kapak-yok { background: linear-gradient(160deg, #3a2a0d, #1a1408); border-left: 6px solid #8a6a1a; }
        .kitap-kart:nth-child(6n+6) .kitap-kapak-yok { background: linear-gradient(160deg, #1a2a3a, #0d1520); border-left: 6px solid #1a5a7a; }

        .kitap-kapak-yok .kitap-adi-sirt {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            color: var(--altin-acik);
            letter-spacing: 0.05em;
            line-height: 1.4;
        }

        .kitap-kapak-yok .kitap-yazar-sirt {
            font-family: 'IM Fell English', serif;
            font-style: italic;
            font-size: 10px;
            color: var(--krem-koyu);
            margin-top: 8px;
            opacity: 0.7;
        }

        .kitap-kapak-yok::after {
            content: '📖';
            font-size: 28px;
            margin-bottom: 10px;
        }

        /* Hover tooltip */
        .kitap-tooltip {
            position: absolute;
            bottom: calc(100% + 10px);
            left: 50%;
            transform: translateX(-50%);
            width: 200px;
            background: linear-gradient(160deg, rgba(26,21,53,0.98), rgba(13,10,26,0.99));
            border: 1px solid rgba(201,168,76,0.3);
            border-radius: 4px;
            padding: 14px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
            z-index: 20;
            box-shadow: 0 10px 30px rgba(0,0,0,0.8);
        }

        .kitap-tooltip::before {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 6px solid transparent;
            border-top-color: rgba(201,168,76,0.3);
        }

        .kitap-kart:hover .kitap-tooltip { opacity: 1; }

        .tooltip-baslik {
            font-family: 'Cinzel', serif;
            color: var(--altin);
            font-size: 13px;
            margin-bottom: 4px;
            line-height: 1.3;
        }

        .tooltip-yazar {
            font-style: italic;
            color: var(--krem-koyu);
            font-size: 11px;
            margin-bottom: 8px;
            opacity: 0.8;
        }

        .tooltip-fiyat {
            font-family: 'Cinzel', serif;
            color: var(--altin-acik);
            font-size: 14px;
            font-weight: 600;
        }

        .tooltip-ozet {
            color: var(--krem-koyu);
            font-size: 11px;
            opacity: 0.7;
            margin-top: 6px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Boş durum */
        .bos-durum {
            text-align: center;
            padding: 80px 20px;
            color: var(--krem-koyu);
            opacity: 0.5;
        }

        .bos-durum .ikon { font-size: 48px; margin-bottom: 16px; display: block; }
        .bos-durum p { font-style: italic; font-size: 16px; }

        /* ===== SAYFALAMA ===== */
        .sayfalama {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 40px 60px;
            flex-wrap: wrap;
        }

        .sayfa-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
            padding: 0 14px;
            font-family: 'Cinzel', serif;
            font-size: 12px;
            letter-spacing: 0.08em;
            text-decoration: none;
            border-radius: 3px;
            transition: all 0.25s;
            border: 1px solid rgba(201,168,76,0.2);
            color: var(--krem-koyu);
            background: rgba(255,255,255,0.03);
        }

        .sayfa-btn:hover {
            border-color: var(--altin);
            color: var(--altin);
            background: rgba(201,168,76,0.08);
            transform: translateY(-1px);
        }

        .sayfa-btn.aktif {
            background: linear-gradient(135deg, #7a5a10, #c9a84c);
            color: var(--koyu);
            border-color: var(--altin);
            font-weight: 700;
            box-shadow: 0 0 15px rgba(201,168,76,0.25);
        }

        .sayfa-btn.disabled {
            opacity: 0.25;
            pointer-events: none;
            cursor: not-allowed;
        }

        .sayfa-bilgi {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.15em;
            color: var(--altin);
            opacity: 0.6;
            padding: 0 12px;
        }

        .sayfa-nokta {
            color: var(--krem-koyu);
            opacity: 0.35;
            font-family: 'Cinzel', serif;
            font-size: 14px;
            letter-spacing: 0.1em;
            padding: 0 4px;
        }

        /* ===== FOOTER ===== */
        footer {
            position: relative;
            z-index: 1;
            border-top: 1px solid rgba(201,168,76,0.15);
            padding: 24px 40px;
            text-align: center;
            background: rgba(13,10,26,0.8);
        }

        footer p {
            font-family: 'Cinzel', serif;
            font-size: 11px;
            letter-spacing: 0.15em;
            color: var(--krem-koyu);
            opacity: 0.4;
        }

        /* Scroll animasyonu */
        .kitap-kart {
            animation: yuksel 0.5s ease backwards;
        }
        @keyframes yuksel {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        <?php $i = 1; $kitaplar2 = mysqli_query($baglanti, "SELECT id FROM kitaplar $where"); while(mysqli_fetch_array($kitaplar2)): ?>
        .kitap-kart:nth-child(<?php echo $i; ?>) { animation-delay: <?php echo ($i-1)*0.07; ?>s; }
        <?php $i++; endwhile; ?>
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
            <span class="logo-yazi">
                Büyülü Kütüphane
                <small>✦ Sihirli Kitaplar ✦</small>
            </span>
        </a>

        <form class="arama-form" method="GET" action="anasayfa.php">
            <span class="arama-ikon">🔍</span>
            <input type="text" name="ara" placeholder="Kitap veya yazar ara..." value="<?php echo isset($_GET['ara']) ? htmlspecialchars($_GET['ara']) : ''; ?>">
        </form>

        <div class="navbar-sag">
            <?php if(isset($_SESSION["kullanici_id"])): ?>
                <span class="kullanici-bilgi">⚡ <?php echo $_SESSION["ad_soyad"]; ?></span>
                <a href="sepet.php" class="nav-btn nav-btn-cerceve">🛒 Sepet</a>
                <a href="odunclerim.php" class="nav-btn nav-btn-cerceve">📚 Ödünçlerim</a>
                <a href="kullanici_cikis.php" class="nav-btn nav-btn-cerceve">Çıkış</a>
            <?php else: ?>
                <a href="kullanici_giris.php" class="nav-btn nav-btn-cerceve">Giriş Yap</a>
                <a href="kullanici_giris.php" class="nav-btn nav-btn-altin">Kayıt Ol</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- HERO -->
<div class="hero">
    <canvas id="hero-canvas"></canvas>
    <div class="hero-icerik">
        <div class="hero-ust">✦ &nbsp; S i h i r l i &nbsp; K i t a p l a r ı n &nbsp; E v i &nbsp; ✦</div>
      <h1 class="hero-baslik">Büyülü Kütüphane</h1>
      <p class="hero-alt">"Kitaplar, uyuyan büyücülerin ruhlarıdır..."</p>
        <div class="hero-butonlar">
            <a href="#kitaplar" class="hero-btn hero-btn-ana">📚 Kitaplara Göz At</a>
            <?php if(!isset($_SESSION["kullanici_id"])): ?>
            <a href="kullanici_giris.php" class="hero-btn hero-btn-ikincil">⚡ Üye Ol, Ödünç Al</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- FİLTRELER -->
<div class="filtre-alan">
    <span class="filtre-baslik">Tür:</span>
    <a href="anasayfa.php<?php echo isset($_GET['ara']) ? '?ara='.$_GET['ara'] : ''; ?>" 
       class="filtre-btn <?php echo !isset($_GET['tur']) ? 'aktif' : ''; ?>">Tümü</a>
    <?php 
    $turler2 = mysqli_query($baglanti, "SELECT DISTINCT tur FROM kitaplar WHERE tur IS NOT NULL AND tur != ''");
    while($t = mysqli_fetch_array($turler2)): 
    ?>
    <a href="anasayfa.php?tur=<?php echo urlencode($t['tur']); ?><?php echo isset($_GET['ara']) ? '&ara='.$_GET['ara'] : ''; ?>" 
       class="filtre-btn <?php echo (isset($_GET['tur']) && $_GET['tur'] == $t['tur']) ? 'aktif' : ''; ?>">
        <?php echo $t['tur']; ?>
    </a>
    <?php endwhile; ?>
</div>

<!-- RAF VE KİTAPLAR -->
<div class="raf-alan" id="kitaplar">
    <?php
    mysqli_data_seek($kitaplar, 0);
    $tumKitaplar = [];
    while($k = mysqli_fetch_array($kitaplar)) {
        $tumKitaplar[] = $k;
    }

    if(count($tumKitaplar) == 0):
    ?>
    <div class="bos-durum">
        <span class="ikon">🔮</span>
        <p>Hiç kitap bulunamadı...</p>
    </div>
    <?php else:
        $raflar = array_chunk($tumKitaplar, 6);
        foreach($raflar as $rafNo => $rafKitaplari):
            $rafNumarasi = $rafNo + 1;
            $toplamRaf   = count($raflar);
    ?>

    <div class="raf-etiket">Raf <?php echo $rafNumarasi; ?> / <?php echo $toplamRaf; ?></div>

    <div class="raf-cerceve">
        <!-- Köşe süsleri -->
        <div class="raf-cerceve-ic"></div>
        <div class="raf-koseler">
            <span>✦</span><span>✦</span><span>✦</span><span>✦</span>
        </div>
        <div class="raf-cerceve-ust-cizgi"></div>

        <!-- Kitaplar -->
        <div class="kitap-grid">
            <?php foreach($rafKitaplari as $kitap):
                $stok      = isset($kitap['stok']) ? (int)$kitap['stok'] : 999;
                $stokClass = $stok <= 0 ? 'stok-tukendi' : '';
            ?>
            <a href="<?php echo $stok > 0 ? 'kitap_detay.php?id='.$kitap['id'] : '#'; ?>"
               class="kitap-kart <?php echo $stokClass; ?>">

                <!-- Stok Rozeti -->
                <?php if($stok <= 0): ?>
                    <span class="stok-rozet stok-yok">✕ Tükendi</span>
                <?php elseif($stok <= 3): ?>
                    <span class="stok-rozet stok-az">⚠ Son <?php echo $stok; ?></span>
                <?php else: ?>
                    <span class="stok-rozet stok-var">✓</span>
                <?php endif; ?>

                <?php if($kitap['kapak_resmi'] && file_exists($kitap['kapak_resmi'])): ?>
                    <img src="<?php echo $kitap['kapak_resmi']; ?>"
                         alt="<?php echo $kitap['kitap_adi']; ?>"
                         class="kitap-kapak">
                <?php else: ?>
                    <div class="kitap-kapak-yok">
                        <span class="kitap-adi-sirt"><?php echo $kitap['kitap_adi']; ?></span>
                        <span class="kitap-yazar-sirt"><?php echo $kitap['yazar_adi']; ?></span>
                    </div>
                <?php endif; ?>

                <!-- Tooltip -->
                <div class="kitap-tooltip">
                    <div class="tooltip-baslik"><?php echo $kitap['kitap_adi']; ?></div>
                    <div class="tooltip-yazar"><?php echo $kitap['yazar_adi']; ?></div>
                    <div class="tooltip-fiyat"><?php echo number_format($kitap['fiyat'], 2); ?> ₺</div>
                    <?php if($stok <= 0): ?>
                        <div style="color:#e06060;font-family:'Cinzel',serif;font-size:11px;margin-top:6px;">✕ Stokta yok</div>
                    <?php elseif($stok <= 3): ?>
                        <div style="color:var(--altin-acik);font-family:'Cinzel',serif;font-size:11px;margin-top:6px;">⚠ Son <?php echo $stok; ?> adet!</div>
                    <?php endif; ?>
                    <?php if($kitap['kitap_ozet']): ?>
                    <div class="tooltip-ozet"><?php echo $kitap['kitap_ozet']; ?></div>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Tahta raf tahtası -->
        <div class="raf-tahta"></div>

        <!-- Alt vintage SVG süs çerçevesi -->
        <div class="raf-alt-sus">
            <svg viewBox="0 0 1000 34" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Ana yatay çizgi -->
                <line x1="0" y1="4" x2="1000" y2="4" stroke="rgba(201,168,76,0.3)" stroke-width="0.5"/>

                <!-- Sol taraf süs -->
                <path d="M 0,4 L 80,4 Q 100,4 110,10 L 120,16 Q 130,22 150,22 L 180,22"
                      fill="none" stroke="rgba(201,168,76,0.45)" stroke-width="1.2"/>
                <circle cx="80"  cy="4"  r="2.5" fill="rgba(201,168,76,0.5)"/>
                <circle cx="150" cy="22" r="2"   fill="rgba(201,168,76,0.35)"/>

                <!-- Sağ taraf süs (ayna) -->
                <path d="M 1000,4 L 920,4 Q 900,4 890,10 L 880,16 Q 870,22 850,22 L 820,22"
                      fill="none" stroke="rgba(201,168,76,0.45)" stroke-width="1.2"/>
                <circle cx="920" cy="4"  r="2.5" fill="rgba(201,168,76,0.5)"/>
                <circle cx="850" cy="22" r="2"   fill="rgba(201,168,76,0.35)"/>

                <!-- Orta süs grubu -->
                <path d="M 440,4 Q 460,4 470,12 L 480,20 Q 490,26 500,26 Q 510,26 520,20 L 530,12 Q 540,4 560,4"
                      fill="none" stroke="rgba(201,168,76,0.6)" stroke-width="1.2"/>
                <circle cx="500" cy="26" r="3"   fill="rgba(201,168,76,0.5)"/>
                <circle cx="440" cy="4"  r="2"   fill="rgba(201,168,76,0.4)"/>
                <circle cx="560" cy="4"  r="2"   fill="rgba(201,168,76,0.4)"/>

                <!-- Küçük yuvarlak noktalar arası -->
                <circle cx="200" cy="4" r="1.5" fill="rgba(201,168,76,0.3)"/>
                <circle cx="300" cy="4" r="1.5" fill="rgba(201,168,76,0.3)"/>
                <circle cx="380" cy="4" r="1.5" fill="rgba(201,168,76,0.3)"/>
                <circle cx="620" cy="4" r="1.5" fill="rgba(201,168,76,0.3)"/>
                <circle cx="700" cy="4" r="1.5" fill="rgba(201,168,76,0.3)"/>
                <circle cx="800" cy="4" r="1.5" fill="rgba(201,168,76,0.3)"/>

                <!-- Alt yatay kapanış çizgisi -->
                <line x1="0" y1="32" x2="1000" y2="32" stroke="rgba(201,168,76,0.12)" stroke-width="0.5"/>
            </svg>
        </div>
    </div>

    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- SAYFALAMA -->
<?php if($toplam_sayfa > 1): 
    // URL parametrelerini koru (ara, tur)
    $params = [];
    if(isset($_GET['ara'])  && $_GET['ara']  != '') $params[] = 'ara='  . urlencode($_GET['ara']);
    if(isset($_GET['tur'])  && $_GET['tur']  != '') $params[] = 'tur='  . urlencode($_GET['tur']);
    $param_str = count($params) ? '&' . implode('&', $params) : '';
?>
<div class="sayfalama">

    <!-- Önceki -->
    <a href="?sayfa=<?php echo $sayfa-1; ?><?php echo $param_str; ?>"
       class="sayfa-btn <?php echo $sayfa <= 1 ? 'disabled' : ''; ?>">
        ← Önceki
    </a>

    <?php
    // Sayfa numaraları — akıllı kısaltma
    $gosterilecek = [];
    for($i = 1; $i <= $toplam_sayfa; $i++) {
        if(
            $i == 1 || $i == $toplam_sayfa ||
            ($i >= $sayfa - 2 && $i <= $sayfa + 2)
        ) {
            $gosterilecek[] = $i;
        }
    }

    $onceki = null;
    foreach($gosterilecek as $no):
        if($onceki !== null && $no - $onceki > 1):
    ?>
        <span class="sayfa-nokta">···</span>
    <?php endif; ?>
        <a href="?sayfa=<?php echo $no; ?><?php echo $param_str; ?>"
           class="sayfa-btn <?php echo $no == $sayfa ? 'aktif' : ''; ?>">
            <?php echo $no; ?>
        </a>
    <?php
        $onceki = $no;
    endforeach;
    ?>

    <!-- Sonraki -->
    <a href="?sayfa=<?php echo $sayfa+1; ?><?php echo $param_str; ?>"
       class="sayfa-btn <?php echo $sayfa >= $toplam_sayfa ? 'disabled' : ''; ?>">
        Sonraki →
    </a>

    <span class="sayfa-bilgi">
        <?php echo $sayfa; ?> / <?php echo $toplam_sayfa; ?> sayfa
        &nbsp;·&nbsp;
        <?php echo $toplam_kitap; ?> kitap
    </span>

</div>
<?php endif; ?>

<footer>
    <p>✦ Büyülü Kütüphane — Sihirli Kitapların Evidir ✦</p>
</footer>

<script>
// ===== PARTİKÜL ANİMASYONU =====
(function() {
    const canvas = document.getElementById('hero-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    function resize() {
        canvas.width  = canvas.offsetWidth;
        canvas.height = canvas.offsetHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    const RENK_PALET = [
        'rgba(201,168,76,',   // altın
        'rgba(232,208,138,',  // açık altın
        'rgba(245,237,214,',  // krem
        'rgba(107,26,42,',    // bordo
        'rgba(180,150,255,'   // soluk mor
    ];

    function rastgeleRenk() {
        return RENK_PALET[Math.floor(Math.random() * RENK_PALET.length)];
    }

    class Partikul {
        constructor() { this.reset(); }
        reset() {
            this.x    = Math.random() * canvas.width;
            this.y    = Math.random() * canvas.height;
            this.r    = Math.random() * 1.6 + 0.3;
            this.hiz  = Math.random() * 0.35 + 0.08;
            this.aciX = (Math.random() - 0.5) * 0.25;
            this.aci  = Math.random() * Math.PI * 2;
            this.parlaklikHiz = Math.random() * 0.02 + 0.005;
            this.parlaklik = Math.random();
            this.renk = rastgeleRenk();
            this.yildiz = Math.random() > 0.7; // %30 yıldız şekli
        }
        guncelle() {
            this.y -= this.hiz;
            this.x += this.aciX;
            this.aci += 0.01;
            this.parlaklik += this.parlaklikHiz;
            if (this.parlaklik > 1 || this.parlaklik < 0) this.parlaklikHiz *= -1;
            if (this.y < -10 || this.x < -20 || this.x > canvas.width + 20) this.reset();
        }
        ciz() {
            const a = 0.2 + this.parlaklik * 0.8;
            ctx.save();
            ctx.translate(this.x, this.y);
            if (this.yildiz) {
                // 4 kollu yıldız
                ctx.rotate(this.aci);
                ctx.fillStyle = this.renk + a + ')';
                ctx.shadowColor = this.renk + '0.6)';
                ctx.shadowBlur = 6;
                for (let i = 0; i < 4; i++) {
                    ctx.beginPath();
                    ctx.ellipse(0, 0, this.r * 0.5, this.r * 2.5, (Math.PI / 4) * i, 0, Math.PI * 2);
                    ctx.fill();
                }
            } else {
                ctx.beginPath();
                ctx.arc(0, 0, this.r, 0, Math.PI * 2);
                ctx.fillStyle = this.renk + a + ')';
                ctx.shadowColor = this.renk + '0.8)';
                ctx.shadowBlur = this.r * 4;
                ctx.fill();
            }
            ctx.restore();
        }
    }

    const adet = 110;
    const parcalar = Array.from({length: adet}, () => new Partikul());

    // Başlangıçta dağılmış konumlarda oluştur
    parcalar.forEach(p => { p.y = Math.random() * canvas.height; });

    function animasyon() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        // Hafif gradient arka plan
        const g = ctx.createLinearGradient(0, 0, 0, canvas.height);
        g.addColorStop(0,   'rgba(45,27,78,0.35)');
        g.addColorStop(0.5, 'rgba(13,10,26,0.15)');
        g.addColorStop(1,   'rgba(107,26,42,0.2)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        parcalar.forEach(p => { p.guncelle(); p.ciz(); });
        requestAnimationFrame(animasyon);
    }
    animasyon();
})();
</script>

</body>
</html>
