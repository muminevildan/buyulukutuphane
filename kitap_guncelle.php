<?php
session_start();
ob_start();
if(!isset($_SESSION["kullanici"])) {
    header("location:index.php");
    exit();
}
include("vt_baglan.php");

$id  = (int)$_GET["id"];
$bul = mysqli_query($baglanti, "SELECT * FROM kitaplar WHERE id='$id'");
$satir = mysqli_fetch_array($bul);

if($_POST) {
    $adi        = mysqli_real_escape_string($baglanti, $_POST["kitap_adi"]);
    $yazar      = mysqli_real_escape_string($baglanti, $_POST["yazar"]);
    $fiyat      = mysqli_real_escape_string($baglanti, $_POST["fiyat"]);
    $ozet       = mysqli_real_escape_string($baglanti, $_POST["ozet"]);
    $tur        = mysqli_real_escape_string($baglanti, $_POST["tur"]);
    $stok       = (int)$_POST["stok"];
    $odunc_stok = (int)$_POST["odunc_stok"];
    $hata       = '';

    // Kapak resmi
    if($_FILES["kapak"]["name"] != "") {
        $dosya     = $_FILES["kapak"]["name"];
        $resim_yolu = "../resimler/" . $dosya;
        move_uploaded_file($_FILES["kapak"]["tmp_name"], $resim_yolu);
    } else {
        $resim_yolu = $satir["kapak_resmi"];
    }

    // PDF
    if($_FILES["pdf"]["name"] != "") {
        $pdf_uzanti = strtolower(pathinfo($_FILES["pdf"]["name"], PATHINFO_EXTENSION));
        if($pdf_uzanti === 'pdf') {
            $pdf_yolu = 'pdfler/' . time() . '_' . basename($_FILES["pdf"]["name"]);
            move_uploaded_file($_FILES["pdf"]["tmp_name"], $pdf_yolu);
        } else {
            $hata = "Sadece PDF dosyası yükleyebilirsiniz!";
        }
    } else {
        $pdf_yolu = $satir["pdf_dosya"]; // eskiyi koru
    }

    if($hata == '') {
        $pdf_yolu = mysqli_real_escape_string($baglanti, $pdf_yolu);
        $guncelle = mysqli_query($baglanti, "UPDATE kitaplar SET 
            kitap_adi='$adi',
            yazar_adi='$yazar',
            fiyat='$fiyat',
            kapak_resmi='$resim_yolu',
            kitap_ozet='$ozet',
            tur='$tur',
            stok='$stok',
            odunc_stok='$odunc_stok',
            pdf_dosya='$pdf_yolu'
            WHERE id='$id'");

        if($guncelle) {
            echo "<div style='color:green;'>Başarıyla Güncellendi!</div>";
            header("Refresh:1; url=kitap_liste.php");
        }
    } else {
        echo "<div style='color:red;'>$hata</div>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Kitap Güncelle</title>
</head>
<body>
<?php include("menu.php"); ?>
    <h2>Kitabı Düzenle</h2>
    <form method="POST" enctype="multipart/form-data">
        Kitap Adı: <br><input type="text" name="kitap_adi" value="<?php echo htmlspecialchars($satir['kitap_adi']); ?>"><br><br>
        Yazar: <br><input type="text" name="yazar" value="<?php echo htmlspecialchars($satir['yazar_adi']); ?>"><br><br>
        Fiyat: <br><input type="text" name="fiyat" value="<?php echo $satir['fiyat']; ?>"><br><br>
        Tür: <br><input type="text" name="tur" value="<?php echo htmlspecialchars($satir['tur']); ?>" placeholder="Roman, Şiir, Bilim..."><br><br>
        Stok: <br><input type="number" name="stok" value="<?php echo $satir['stok']; ?>" min="0"><br><br>
        Ödünç Stok: <br><input type="number" name="odunc_stok" value="<?php echo $satir['odunc_stok']; ?>" min="0"><br><br>
        Kitap Özeti:<br>
        <textarea name="ozet" rows="8" cols="40"><?php echo htmlspecialchars($satir['kitap_ozet']); ?></textarea><br><br>

        Mevcut Kapak: <br>
        <?php if($satir['kapak_resmi']): ?>
            <img src="<?php echo $satir['kapak_resmi']; ?>" width="80"><br>
        <?php else: ?>
            <span style="color:gray; font-size:12px;">Kapak yok</span><br>
        <?php endif; ?>
        Yeni Kapak (Değiştirmek istemiyorsan boş bırak): <br>
        <input type="file" name="kapak" accept="image/*"><br><br>

        Mevcut PDF: <br>
        <?php if($satir['pdf_dosya'] && file_exists($satir['pdf_dosya'])): ?>
            <span style="color:green; font-size:13px;">✓ PDF mevcut</span>
            <a href="<?php echo $satir['pdf_dosya']; ?>" target="_blank" style="font-size:12px; margin-left:8px;">Görüntüle</a><br>
        <?php else: ?>
            <span style="color:gray; font-size:12px;">PDF yüklenmemiş</span><br>
        <?php endif; ?>
        Yeni PDF (Değiştirmek istemiyorsan boş bırak): <br>
        <input type="file" name="pdf" accept=".pdf"><br><br>

        <input type="submit" value="Değişiklikleri Kaydet">
    </form>
    <br>
    <a href="kitap_liste.php">Vazgeç ve Listeye Dön</a>
</body>
</html>
