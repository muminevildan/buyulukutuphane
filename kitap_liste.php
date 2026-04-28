<?php
session_start();
if(!isset($_SESSION["kullanici"])) {
    header("location:index.php");
    exit();
}
include("vt_baglan.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kitap Listesi</title>
<meta charset="utf-8">
</head>
<body>
<?php include("menu.php"); ?>
    <h2>Kitap Listesi</h2>
    <table border="1" width="800">
        <tr>
            <th>Kapak</th>
            <th>Kitap Adı</th>
            <th>Yazar</th>
            <th>Fiyat</th>
            <th>İşlemler</th>
        </tr>
        <?php
        $getir = mysqli_query($baglanti, "SELECT * FROM kitaplar");
        while($satir = mysqli_fetch_array($getir)) {
            echo "<tr>";
            echo "<td><img src='../resimler/".$satir['kapak_resmi']."' width='50'></td>";
            echo "<td>".$satir['kitap_adi']."</td>";
            echo "<td>".$satir['yazar_adi']."</td>";
            echo "<td>".$satir['fiyat']." TL</td>";
            echo "<td>
                    <a href='kitap_guncelle.php?id=".$satir['id']."'>Güncelle</a> | 
                    <a href='kitap_sil.php?id=".$satir['id']."' onclick='return confirm(\"Silmek istediğine emin misin?\")'>Sil</a>
                  </td>";
            echo "</tr>";
        }
        ?>
    </table>
    <br><a href="girismenü.php">Panele Dön</a>
</body>
</html>
