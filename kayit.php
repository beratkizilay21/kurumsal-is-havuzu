<?php
require_once 'baglanti.php';
$mesaj = "";

if ($_POST) {
    $ad_soyad = trim($_POST['ad_soyad']);
    $email = trim($_POST['email']);
    $sifre = $_POST['sifre'];
    $rol = $_POST['rol'];

    if (!empty($ad_soyad) && !empty($email) && !empty($sifre)) {
        $sorgu = $db->prepare("SELECT id FROM kullanicilar WHERE email = ?");
        $sorgu->execute([$email]);
        
        if ($sorgu->rowCount() > 0) {
            $mesaj = "Bu e-posta adresi zaten kayıtlı!";
        } else {
            $guvenli_sifre = password_hash($sifre, PASSWORD_DEFAULT);
            $ekle = $db->prepare("INSERT INTO kullanicilar (ad_soyad, email, sifre, rol) VALUES (?, ?, ?, ?)");
            if ($ekle->execute([$ad_soyad, $email, $guvenli_sifre, $rol])) {
                $yeni_id = $db->lastInsertId();
                if($rol == 'aday') {
                    $cv_ekle = $db->prepare("INSERT INTO ozgecmisler (aday_id, meslek_unvan) VALUES (?, ?)");
                    $cv_ekle->execute([$yeni_id, 'Belirtilmemiş Ünvan']);
                }
                header("Location: giris.php?kayit=basarili");
                exit;
            } else {
                $mesaj = "Kayıt sırasında bir hata oluştu.";
            }
        }
    } else {
        $mesaj = "Lütfen tüm alanları doldurun.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kayıt Ol | KariyerHavuzu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center min-vh-100 py-5">
<div class="container" style="max-width: 460px;">
    <div class="text-center mb-4">
        <a href="index.php" class="text-decoration-none fs-3 fw-bolder text-dark">
            <i class="bi bi-briefcase-fill text-primary"></i> Kariyer<span class="text-primary">Havuzu</span>
        </a>
        <p class="text-muted mt-1">Ücretsiz hesap oluşturun</p>
    </div>

    <div class="panel-card p-4 p-md-5">
        <?php if($mesaj): ?>
            <div class="alert alert-danger small"><?= htmlspecialchars($mesaj) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold small">Hesap Türü</label>
                <select name="rol" class="form-select">
                    <option value="aday">👨‍💻 İş Arıyorum (Aday Hesabı)</option>
                    <option value="isveren">🏢 İş Veriyorum (İşveren Hesabı)</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold small">Ad Soyad / Firma Yetkilisi</label>
                <input type="text" name="ad_soyad" class="form-control" placeholder="Adınız ve Soyadınız" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold small">E-posta Adresi</label>
                <input type="email" name="email" class="form-control" placeholder="ornek@mail.com" required>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold small">Şifre</label>
                <input type="password" name="sifre" class="form-control" placeholder="En az 6 karakter" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">Hesabı Oluştur</button>
        </form>
        <div class="mt-4 text-center small text-muted">
            Zaten hesabın var mı? <a href="giris.php" class="fw-bold text-decoration-none">Giriş Yap</a>
        </div>
    </div>
</div>
</body>
</html>