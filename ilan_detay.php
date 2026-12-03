<?php
session_start();
require_once 'baglanti.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$sorgu = $db->prepare("SELECT i.*, k.ad_soyad as ilan_sahibi, k.email FROM ilanlar i JOIN kullanicilar k ON i.isveren_id = k.id WHERE i.id = ?");
$sorgu->execute([$id]);
$ilan = $sorgu->fetch();

if (!$ilan) {
    header("Location: index.php");
    exit;
}

// Şirketin diğer ilanları
$diger_sorgu = $db->prepare("SELECT * FROM ilanlar WHERE sirket_adi = ? AND id != ? AND durum = 'Aktif' LIMIT 3");
$diger_sorgu->execute([$ilan['sirket_adi'], $id]);
$diger_ilanlar = $diger_sorgu->fetchAll();

$mesaj = '';
$hata = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['kullanici_id'])) {
    if ($_SESSION['rol'] == 'aday') {
        $aday_id = $_SESSION['kullanici_id'];
        $on_yazi = trim($_POST['on_yazi']);

        // Daha önce başvurmuş mu kontrol et
        $kontrol = $db->prepare("SELECT id FROM basvurular WHERE ilan_id = ? AND aday_id = ?");
        $kontrol->execute([$id, $aday_id]);

        if ($kontrol->rowCount() > 0) {
            $hata = "Bu ilana daha önce zaten başvuru yaptınız.";
        } else {
            $ekle = $db->prepare("INSERT INTO basvurular (ilan_id, aday_id, on_yazi, durum) VALUES (?, ?, ?, 'Beklemede')");
            if ($ekle->execute([$id, $aday_id, $on_yazi])) {
                $mesaj = "Başvurunuz başarıyla kurumsal firmaya iletildi!";
            } else {
                $hata = "Başvuru sırasında bir hata oluştu.";
            }
        }
    } else {
        $hata = "İşveren hesapları ilanlara başvuru yapamaz.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($ilan['baslik']) ?> - KariyerHavuzu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<div class="content-wrapper">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="index.php">
                <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-3 shadow-sm" style="width: 38px; height: 38px;">
                    <i class="bi bi-briefcase-fill fs-5"></i>
                </div>
                <span class="fw-bold text-white fs-4" style="letter-spacing: -0.5px;">
                    Kariyer<span class="text-primary">Havuzu</span>
                </span>
            </a>
            <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left me-1"></i> İlanlara Dön</a>
        </div>
    </nav>

    <div class="container py-5">
        <?php if($mesaj): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= $mesaj ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if($hata): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $hata ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Sol: İlan Detayları -->
            <div class="col-lg-8">
                <div class="panel-card p-4 p-md-5 mb-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="company-avatar" style="width: 64px; height: 64px; font-size: 1.6rem;">
                            <?= mb_strtoupper(mb_substr($ilan['sirket_adi'], 0, 1)) ?>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1"><?= htmlspecialchars($ilan['baslik']) ?></h3>
                            <p class="text-muted fs-5 mb-0 fw-semibold"><?= htmlspecialchars($ilan['sirket_adi']) ?></p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 mb-4 pb-3 border-bottom text-muted small fw-semibold">
                        <span><i class="bi bi-geo-alt-fill text-primary me-1"></i><?= htmlspecialchars($ilan['sehir']) ?></span>
                        <span><i class="bi bi-clock-fill text-success me-1"></i><?= htmlspecialchars($ilan['calisma_sekli']) ?></span>
                        <span><i class="bi bi-calendar-event text-warning me-1"></i>Yayın Tarihi: <?= date('d.m.Y', strtotime($ilan['olusturma_tarihi'])) ?></span>
                    </div>

                    <h5 class="fw-bold mb-3 text-dark">İş Açıklaması ve Nitelikler</h5>
                    <div class="text-secondary" style="white-space: pre-line; line-height: 1.7; font-size: 0.98rem;">
                        <?= htmlspecialchars($ilan['aciklama']) ?>
                    </div>
                </div>

                <!-- Başvuru Formu Alanı -->
                <?php if(isset($_SESSION['kullanici_id']) && $_SESSION['rol'] == 'aday'): ?>
                    <div class="panel-card p-4 p-md-5">
                        <h4 class="fw-bold mb-3">Hemen Başvuru Yap</h4>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-muted">Önyazı / Kendinizi Tanıtın</label>
                                <textarea name="on_yazi" class="form-control" rows="4" placeholder="Neden bu pozisyon için uygun olduğunuzu kısaca belirtin..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary px-4 py-2">
                                <i class="bi bi-send-fill me-2"></i> Başvuruyu Gönder
                            </button>
                        </form>
                    </div>
                <?php elseif(!isset($_SESSION['kullanici_id'])): ?>
                    <div class="panel-card p-4 text-center bg-light border-dashed">
                        <h5 class="fw-bold mb-2">Bu İlana Başvurmak İster misin?</h5>
                        <p class="text-muted small mb-3">Başvuru yapabilmek için aday hesabınızla giriş yapmanız gerekmektedir.</p>
                        <div class="d-flex justify-content-center gap-2">
                            <a href="giris.php" class="btn btn-primary btn-sm">Giriş Yap</a>
                            <a href="kayit.php" class="btn btn-outline-primary btn-sm">Kayıt Ol</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sağ: Şirket Sidebar Bilgi & Diğer İlanlar -->
            <div class="col-lg-4">
                <div class="panel-card p-4 mb-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Şirket Profili</h5>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="company-avatar" style="width: 48px; height: 48px; font-size: 1.2rem;">
                            <?= mb_strtoupper(mb_substr($ilan['sirket_adi'], 0, 1)) ?>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($ilan['sirket_adi']) ?></h6>
                            <span class="text-muted small">Kurumsal İş Ortağı</span>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">Bu şirket KariyerHavuzu platformunda doğrulanmış kurumsal hesap statüsündedir.</p>
                    <div class="d-grid">
                        <span class="badge bg-light text-dark border py-2 fw-semibold">
                            <i class="bi bi-shield-check text-success me-1"></i> Doğrulanmış Kurum
                        </span>
                    </div>
                </div>

                <!-- Şirketin Diğer İlanları -->
                <?php if(count($diger_ilanlar) > 0): ?>
                    <div class="panel-card p-4">
                        <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Şirketin Diğer İlanları</h5>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach($diger_ilanlar as $diger): ?>
                                <div class="p-3 bg-light rounded-3 border">
                                    <h6 class="fw-bold mb-1 fs-6"><a href="ilan_detay.php?id=<?= $diger['id'] ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($diger['baslik']) ?></a></h6>
                                    <div class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($diger['sehir']) ?></div>
                                    <a href="ilan_detay.php?id=<?= $diger['id'] ?>" class="text-primary small fw-semibold text-decoration-none">İncele <i class="bi bi-arrow-right"></i></a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Kurumsal Footer -->
<footer class="footer-custom">
    <div class="container text-center">
        <h5 class="text-white fw-bold mb-2">Kariyer<span class="text-primary">Havuzu</span></h5>
        <p class="small text-muted mb-0">&copy; 2026 KariyerHavuzu - Tüm Hakları Saklıdır.</p>
    </div>
</footer>

</body>
</html>