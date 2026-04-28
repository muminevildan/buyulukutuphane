<?php
session_start();
if(!isset($_SESSION["kullanici"])) { // Eğer oturum açılmamışsa
    header("location:index.php");
    exit();
}
echo "Hoş geldin, " . $_SESSION["user"];
echo "<br><a href='cikis.php'>Çıkış Yap</a>";
echo "<br><a href='girismenü.php'>Admin Paneli</a>";
?>
