<?php
/**
 * css_uret.php
 * ------------
 * Veritabanındaki site_ayarlari tablosunu okur,
 * tüm CSS değişkenlerini ve font import'larını üretir.
 *
 * KULLANIM: Her sayfanın <head> bölümünde, mevcut <style> bloğundan ÖNCE:
 *   <?php include("css_uret.php"); ?>
 *
 * NOT: Bu dosya zaten session/vt_baglan gerektirmez,
 *      ama vt_baglan.php include edilmiş olmalı.
 *      Eğer edilmemişse aşağıdaki satırı aktif et:
 */
// if(!isset($baglanti)) include("vt_baglan.php");

// Ayarları çek
$_ayar = mysqli_fetch_assoc(mysqli_query($baglanti,
    "SELECT * FROM site_ayarlari WHERE id=1 LIMIT 1"
));

// Güvenli çekme fonksiyonu (sütun yoksa varsayılan döner)
function ayar($key, $varsayilan = '') {
    global $_ayar;
    return isset($_ayar[$key]) && $_ayar[$key] !== ''
        ? htmlspecialchars($_ayar[$key])
        : $varsayilan;
}

// Font listesi — Google Fonts URL'si için
$font_eslestir = [
    'IM Fell English'     => 'IM+Fell+English:ital@0;1',
    'Cinzel'              => 'Cinzel:wght@400;500;600',
    'Cinzel Decorative'   => 'Cinzel+Decorative:wght@400;700',
    'Lora'                => 'Lora:ital,wght@0,400;0,600;1,400',
    'Playfair Display'    => 'Playfair+Display:ital,wght@0,400;0,700;1,400',
    'Cormorant Garamond'  => 'Cormorant+Garamond:ital,wght@0,300;0,400;1,300',
    'Libre Baskerville'   => 'Libre+Baskerville:ital,wght@0,400;0,700;1,400',
    'Merriweather'        => 'Merriweather:ital,wght@0,300;0,400;1,300',
];

$yazi_fontu   = ayar('yazi_fontu',   'IM Fell English');
$baslik_fontu = ayar('baslik_fontu', 'Cinzel Decorative');

// Google Fonts URL oluştur
$font_params = [];
foreach([$yazi_fontu, $baslik_fontu, 'Cinzel'] as $f) {
    if(isset($font_eslestir[$f])) {
        $font_params[] = 'family=' . $font_eslestir[$f];
    }
}
$font_params = array_unique($font_params);
$google_fonts_url = 'https://fonts.googleapis.com/css2?' . implode('&', $font_params) . '&display=swap';

// Değerleri hazırla
$arka_plan  = ayar('arka_plan_rengi',    '#0d0a1a');
$navbar     = ayar('navbar_rengi',       '#1a1535');
$kart       = ayar('kart_rengi',         '#1a1535');
$baslik_r   = ayar('baslik_rengi',       '#c9a84c');
$metin_r    = ayar('metin_rengi',        '#d4c4a0');
$hero_boy   = ayar('hero_baslik_boyutu', '52px');
$genel_boy  = ayar('genel_yazi_boyutu',  '15px');
?>
<!-- ===== CSS_URET: Dinamik Site Ayarları ===== -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="<?php echo $google_fonts_url; ?>" rel="stylesheet">

<style>
    /* === VERİTABANINDAN GELEN DİNAMİK DEĞİŞKENLER === */
    :root {
        /* Renkler */
        --db-arka-plan:  <?php echo $arka_plan; ?>;
        --db-navbar:     <?php echo $navbar; ?>;
        --db-kart:       <?php echo $kart; ?>;
        --db-baslik:     <?php echo $baslik_r; ?>;
        --db-metin:      <?php echo $metin_r; ?>;

        /* Fontlar */
        --db-yazi-font:   '<?php echo $yazi_fontu; ?>', serif;
        --db-baslik-font: '<?php echo $baslik_fontu; ?>', cursive;

        /* Boyutlar */
        --db-hero-boyut:  <?php echo $hero_boy; ?>;
        --db-yazi-boyut:  <?php echo $genel_boy; ?>;
    }

    /* === MEVCUT DEĞİŞKENLERİ DB DEĞERLERİYLE BAĞLA === */
    /* Bu blok sayfa CSS'ini DEĞİŞTİRMEZ, sadece :root değişkenlerini ezer */
    :root {
        --koyu:      var(--db-arka-plan);
        --lacivert:  var(--db-navbar);
        --altin:     var(--db-baslik);
        --krem-koyu: var(--db-metin);
    }

    /* Doğrudan etiket atamaları (değişken kullanmayan eski CSS için) */
    body {
        background-color: var(--db-arka-plan) !important;
        font-family: var(--db-yazi-font) !important;
        font-size: var(--db-yazi-boyut);
        color: var(--db-metin);
    }

    nav, .navbar {
        background: linear-gradient(180deg,
            color-mix(in srgb, var(--db-navbar) 98%, black),
            color-mix(in srgb, var(--db-navbar) 95%, black)
        ) !important;
    }

    .kitap-kart, .sepet-form, .odunc-form,
    .detay-bilgi, .pdf-kart {
        background-color: color-mix(in srgb, var(--db-kart) 60%, transparent) !important;
    }

    .hero-baslik, .detay-baslik, .logo-yazi {
        color: var(--db-baslik) !important;
        font-family: var(--db-baslik-font) !important;
        font-size: var(--db-hero-boyut);
    }

    h1, h2, h3, h4 {
        color: var(--db-baslik) !important;
        font-family: var(--db-baslik-font) !important;
    }

    p, li, td, th, label, span:not(.stok-rozet):not(.sepet-sayi) {
        color: var(--db-metin);
    }
</style>
<!-- ===== /CSS_URET ===== -->
