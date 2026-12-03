<?php
session_start();
require_once 'baglanti.php';
$mesaj = "";

if ($_POST) {
    $email = trim($_POST['email']);
    $sifre = $_POST['sifre'];

    $sorgu = $db->prepare("SELECT * FROM kullanicilar WHERE email = ?");
    $sorgu->execute([$email]);
    $kullanici = $sorgu->fetch();

    if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
        $_SESSION['kullanici_id'] = $kullanici['id'];
        $_SESSION['ad_soyad'] = $kullanici['ad_soyad'];
        $_SESSION['rol'] = trim($kullanici['rol']); // Rolü güvenli şekilde alıyoruz

        // Rol kontrolü ve yönlendirme
        if ($_SESSION['rol'] == 'isveren') {
            header("Location: isveren_panel.php");
            exit;
        } else {
            header("Location: aday_panel.php");
            exit;
        }
    } else {
        $mesaj = "E-posta veya şifre hatalı!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Giriş Yap | KariyerHavuzu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center min-vh-100 py-5">
<div class="container" style="max-width: 430px;">
    <div class="text-center mb-4">
        <a href="index.php" class="text-decoration-none fs-3 fw-bolder text-dark">
            <i class="bi bi-briefcase-fill text-primary"></i> Kariyer<span class="text-primary">Havuzu</span>
        </a>
        <p class="text-muted mt-1">Hesabınıza giriş yaparak devam edin</p>
    </div>

    <div class="panel-card p-4 p-md-5">
        <?php if(isset($_GET['kayit'])): ?>
            <div class="alert alert-success small"><i class="bi bi-check-circle me-1"></i> Kayıt başarılı! Giriş yapabilirsiniz.</div>
        <?php endif; ?>
        <?php if($mesaj): ?>
            <div class="alert alert-danger small"><i class="bi bi-exclamation-triangle me-1"></i> <?= htmlspecialchars($mesaj) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold small">E-posta Adresi</label>
                <input type="email" name="email" class="form-control" placeholder="ornek@mail.com" required>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold small">Şifre</label>
                <input type="password" name="sifre" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">Giriş Yap</button>
        </form>
        <div class="mt-4 text-center small text-muted">
            Henüz hesabın yok mu? <a href="kayit.php" class="fw-bold text-decoration-none">Hemen Kayıt Ol</a>
        </div>
    </div>
</div>
</body>
</html>