<?php
session_start();
if(!isset($_SESSION["kullanici"])) {
    header("location:index.php");
    exit();
}
include("vt_baglan.php");
$sorgu = mysqli_query($baglanti, "SELECT count(*) as toplam FROM kitaplar");
$sonuc = mysqli_fetch_array($sorgu);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin Paneli</title>
</head>
<body>
<?php include("menu.php"); ?>
    <div class="container">
        <h1>Hoş geldin, <?php echo $_SESSION["user"]; ?>!</h1>
        <p>Admin panelinden kütüphaneyi yönetebilirsin. Şu an <b><?php echo $sonuc['toplam']; ?></b> kitap sistemde kayıtlı.</p>
        <div class="kartlar">
            <a href="kitap_ekle.php" class="kart">
                <div style="font-size: 40px;">➕</div>
                <h3>Kitap Ekle</h3>
            </a>
            <a href="kitap_liste.php" class="kart">
                <div style="font-size: 40px;">📚</div>
                <h3>Kitapları Yönet (Sil ve Güncelle)</h3>
            </a>
            <a href="ayarlar.php" class="kart">
                <div style="font-size: 40px;">⚙️</div>
                <h3>Site Ayarları</h3>
            </a>
        </div>
    </div>
</body>
</html>