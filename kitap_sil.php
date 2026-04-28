<?php
include("vt_baglan.php");
session_start();
if(!isset($_SESSION["kullanici"])) { header("location:index.php"); exit(); }

$silinecek_id = $_GET["id"];

// Veritabanından silme sorgusu
$sil = mysqli_query($baglanti, "DELETE FROM kitaplar WHERE id='$silinecek_id'");

if($sil) {
    echo "Kitap silindi, listeye dönülüyor...";
    header("Refresh:1; url=kitap_liste.php");
} else {
    echo "Hata oluştu.";
}
?>