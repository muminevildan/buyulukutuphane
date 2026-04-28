<?php
session_start();
if(!isset($_SESSION["kullanici"])) {
    header("location:index.php");
    exit();
}
include("vt_baglan.php");

if($_POST){
    // Kapak resmi
    $resim_yolu = '';
    if($_FILES['resim']['name'] != '') {
        $dizin = '../resimler/';
        $resim_yolu = $dizin . basename($_FILES['resim']['name']);
        move_uploaded_file($_FILES['resim']['tmp_name'], $resim_yolu);
    }

    // PDF yükleme
    $pdf_yolu = '';
    $hata = '';
    if($_FILES['pdf']['name'] != '') {
        $pdf_uzanti = strtolower(pathinfo($_FILES['pdf']['name'], PATHINFO_EXTENSION));
        if($pdf_uzanti === 'pdf') {
            $pdf_dizin = 'pdfler/';
            $pdf_yolu  = $pdf_dizin . time() . '_' . basename($_FILES['pdf']['name']);
            move_uploaded_file($_FILES['pdf']['tmp_name'], $pdf_yolu);
        } else {
            $hata = "Sadece PDF dosyası yükleyebilirsiniz!";
        }
    }

    if($hata == '') {
        $kitap_adi  = mysqli_real_escape_string($baglanti, $_POST["kitap_adi"]);
        $yazar      = mysqli_real_escape_string($baglanti, $_POST["yazar"]);
        $fiyat      = mysqli_real_escape_string($baglanti, $_POST["fiyat"]);
        $ozet       = mysqli_real_escape_string($baglanti, $_POST["ozet"]);
        $tur        = mysqli_real_escape_string($baglanti, $_POST["tur"]);
        $stok       = (int)$_POST["stok"];
        $odunc_stok = (int)$_POST["odunc_stok"];
        $pdf_yolu   = mysqli_real_escape_string($baglanti, $pdf_yolu);

        $ekle = mysqli_query($baglanti, "INSERT INTO kitaplar 
            (kitap_adi, yazar_adi, fiyat, kapak_resmi, kitap_ozet, tur, stok, odunc_stok, pdf_dosya) 
            VALUES ('$kitap_adi','$yazar','$fiyat','$resim_yolu','$ozet','$tur','$stok','$odunc_stok','$pdf_yolu')");

        if($ekle){
            echo "<div style='color:green;'>Kitap başarıyla kaydedildi.</div>";
            header("Refresh:1; url=kitap_liste.php");
        } else {
            echo "<div style='color:red;'>Bir hata oluştu!</div>";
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
    <title>Kitap Ekle</title>
</head>
<body>
<?php include("menu.php"); ?>
<div style="padding:20px;">
    <h2>Yeni Kitap Ekle</h2>
    <form name="form" method="post" action="" enctype="multipart/form-data">
        Kitap Adı: <input type="text" name="kitap_adi"><br>
        Yazar Adı: <input type="text" name="yazar"><br>
        Fiyat: <input type="text" name="fiyat"><br>
        Tür: <input type="text" name="tur" placeholder="Roman, Şiir, Bilim..."><br>
        Stok: <input type="number" name="stok" value="10" min="0"><br>
        Ödünç Stok: <input type="number" name="odunc_stok" value="5" min="0"><br>
        Kapak Resmi: <input type="file" name="resim" accept="image/*"><br>
        PDF Dosyası: <input type="file" name="pdf" accept=".pdf"><br>
        Kitap Özeti:<br>
        <textarea name="ozet" rows="5" cols="40"></textarea><br>
        <input type="submit" name="kaydet" value="Kaydet">
    </form>
</div>
</body>
</html>
