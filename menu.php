<?php
// Bu dosya tek baÅŸÄ±na Ã§alÄ±ÅŸmaz, diÄŸer sayfalarÄ±n Ã¼stÃ¼ne eklenecek.
?>
<link rel="stylesheet" href="style.css">
<style>

@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500&family=Nunito:wght@400;500;600&display=swap');

.admin-nav {
  background: linear-gradient(135deg, #d4eaf7 0%, #f9e4f0 40%, #ddf2e6 75%, #fdf6d3 100%);
  padding: 0 28px;
  color: #5a5a7a;
  display: flex;
  align-items: center;
  height: 64px;
  position: relative;
  box-shadow: 0 4px 24px rgba(180,160,200,0.18), 0 1.5px 0 #e8d6f0;
  font-family: 'Nunito', sans-serif;
  border-bottom: 1.5px solid rgba(210,180,230,0.35);
  gap: 0;
  overflow: hidden;
}

.admin-nav::before {
  content: '';
  position: absolute;
  inset: 0;
  background: repeating-linear-gradient(105deg,
    rgba(255,255,255,0.18) 0px, rgba(255,255,255,0.08) 2px,
    transparent 2px, transparent 38px);
  pointer-events: none;
}

.admin-nav::after {
  content: '';
  position: absolute;
  bottom: 0; left: 0; right: 0;
  height: 2px;
  background: linear-gradient(90deg, #b8d9f5, #f4b8d8, #a8e4c0, #f9e4a0, #b8d9f5);
  background-size: 300% 100%;
  animation: shimmer 4s linear infinite;
}

@keyframes shimmer {
  0%   { background-position: 0% 0; }
  100% { background-position: 300% 0; }
}

.admin-brand {
  font-family: 'Playfair Display', serif;
  font-size: 17px;
  font-weight: 500;
  letter-spacing: 0.04em;
  color: #7b5ea7;
  margin-right: 28px;
  white-space: nowrap;
  flex-shrink: 0;
}

.admin-nav-links {
  display: flex;
  align-items: center;
  gap: 4px;
  flex: 1;
}

.nav-link {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #6b6b8f;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  padding: 7px 14px;
  border-radius: 20px;
  transition: background 0.22s, color 0.22s, transform 0.15s, box-shadow 0.22s;
  white-space: nowrap;
}

.nav-link:hover { transform: translateY(-1px); }
.nav-link.home:hover     { background: rgba(180,215,245,0.45); color: #2e6fa3; box-shadow: 0 2px 12px rgba(120,180,230,0.18); }
.nav-link.add:hover      { background: rgba(245,180,215,0.4);  color: #a04070; box-shadow: 0 2px 12px rgba(220,140,180,0.18); }
.nav-link.list:hover     { background: rgba(170,230,200,0.45); color: #2e7a55; box-shadow: 0 2px 12px rgba(100,200,150,0.18); }
.nav-link.settings:hover { background: rgba(250,240,175,0.55); color: #8a700a; box-shadow: 0 2px 12px rgba(220,200,80,0.18); }

.nav-exit {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #c0445a;
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 600;
  padding: 7px 16px;
  border-radius: 20px;
  border: 1.5px solid rgba(220,120,140,0.35);
  background: rgba(255,220,225,0.45);
  margin-left: auto;
  transition: background 0.22s, transform 0.15s, box-shadow 0.22s;
  white-space: nowrap;
  flex-shrink: 0;
}

.nav-exit:hover {
  background: rgba(255,160,175,0.55);
  color: #9a2035;
  transform: translateY(-1px);
  box-shadow: 0 3px 14px rgba(220,80,100,0.18);
}

.nav-divider {
  width: 1px;
  height: 22px;
  background: rgba(200,180,220,0.35);
  margin: 0 6px;
  flex-shrink: 0;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Nunito', sans-serif;
    background: linear-gradient(160deg, #eaf4fd 0%, #fdf0f8 45%, #e8f8f0 80%, #fdfae8 100%);
    min-height: 100vh;
}
body,td,th {
    font-family: Nunito, sans-serif;
}
h1,h2,h3,h4,h5,h6 {
    font-family: "Playfair Display", serif;
}
</style>

<nav class="admin-nav">
  <span class="admin-brand">Admin Paneli</span>
  <span class="nav-divider"></span>
  <div class="admin-nav-links">
    <a href="girismenü.php" class="nav-link home">  Ana Sayfa</a>
    <a href="kitap_ekle.php" class="nav-link add"> Kitap Ekle</a>
    <a href="kitap_liste.php" class="nav-link list"> Kitap Listesi / Sil / Güncelle</a>
    <a href="ayarlar.php" class="nav-link settings"> Site Ayarları</a>
  </div>
  <a href="cikis.php" class="nav-exit">Güvenli Çıkış</a>
</nav>
<hr style="border: none; border-top: 1px solid rgba(210,190,230,0.3); margin: 0;">