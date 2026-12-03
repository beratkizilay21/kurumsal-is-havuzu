<?php
session_start();
require_once 'baglanti.php';

if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'aday') {
    header("Location: giris.php");
    exit;
}

$aday_id = $_SESSION['kullanici_id'];
$mesaj = '';

// CV Güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $meslek_unvan = trim($_POST['meslek_unvan']);
    $deneyim_yil = intval($_POST['deneyim_yil']);
    $egitim = trim($_POST['egitim']);
    $yetenekler = trim($_POST['yetenekler']);
    $hakkimda = trim($_POST['hakkimda']);

    $kontrol = $db->prepare("SELECT id FROM ozgecmisler WHERE aday_id = ?");
    $kontrol->execute([$aday_id]);

    if ($kontrol->rowCount() > 0) {
        $guncelle = $db->prepare("UPDATE ozgecmisler SET meslek_unvan=?, deneyim_yil=?, egitim=?, yetenekler=?, hakkimda=? WHERE aday_id=?");
        $guncelle->execute([$meslek_unvan, $deneyim_yil, $egitim, $yetenekler, $hakkimda, $aday_id]);
    } else {
        $ekle = $db->prepare("INSERT INTO ozgecmisler (aday_id, meslek_unvan, deneyim_yil, egitim, yetenekler, hakkimda) VALUES (?, ?, ?, ?, ?, ?)");
        $ekle->execute([$aday_id, $meslek_unvan, $deneyim_yil, $egitim, $yetenekler, $hakkimda]);
    }
    $mesaj = "Özgeçmişiniz başarıyla güncellendi!";
}

// Aday CV
$cv_sorgu = $db->prepare("SELECT * FROM ozgecmisler WHERE aday_id = ?");
$cv_sorgu->execute([$aday_id]);
$cv = $cv_sorgu->fetch();

$doluluk = 0;
if ($cv) {
    if (!empty($cv['meslek_unvan'])) $doluluk += 20;
    if (!empty($cv['deneyim_yil'])) $doluluk += 20;
    if (!empty($cv['egitim'])) $doluluk += 20;
    if (!empty($cv['yetenekler'])) $doluluk += 20;
    if (!empty($cv['hakkimda'])) $doluluk += 20;
}

// Başvurular
$basvuru_sorgu = $db->prepare("SELECT b.*, i.baslik, i.sirket_adi, i.sehir FROM basvurular b JOIN ilanlar i ON b.ilan_id = i.id WHERE b.aday_id = ? ORDER BY b.basvuru_tarihi DESC");
$basvuru_sorgu->execute([$aday_id]);
$basvurular = $basvuru_sorgu->fetchAll();

// Bildirimler
$bildirim_sorgu = $db->prepare("SELECT * FROM bildirimler WHERE kullanici_id = ? ORDER BY tarih DESC LIMIT 5");
$bildirim_sorgu->execute([$aday_id]);
$bildirimler = $bildirim_sorgu->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aday Paneli | KariyerHavuzu</title>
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
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-search me-1"></i> İlan Ara</a>
                <a href="cikis.php" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Çıkış</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <?php if($mesaj): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= $mesaj ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Bildirimler Alanı -->
        <?php if(count($bildirimler) > 0): ?>
            <div class="alert alert-info border-info mb-4 shadow-sm">
                <h6 class="fw-bold mb-2"><i class="bi bi-bell-fill me-2"></i>Sistem Bildirimleri ve Başvuru Güncellemeleri</h6>
                <ul class="mb-0 ps-3 small">
                    <?php foreach($bildirimler as $n): ?>
                        <li><?= htmlspecialchars($n['mesaj']) ?> <span class="text-muted" style="font-size: 0.75rem;">(<?= $n['tarih'] ?>)</span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Karşılama ve CV Doluluk -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="panel-card p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="fw-bold mb-1">Hoş Geldin, <?= htmlspecialchars($_SESSION['ad_soyad']) ?> 👋</h4>
                        <p class="text-muted small mb-0">Özgeçmişini güncel tut, kariyer fırsatlarını yakala.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="panel-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-muted">CV Doluluk Oranı</span>
                        <span class="fw-bold text-primary"><?= $doluluk ?>%</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-primary rounded-pill" role="progressbar" style="width: <?= $doluluk ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Sol: CV Form -->
            <div class="col-lg-5">
                <div class="panel-card p-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2"><i class="bi bi-file-earmark-person me-2 text-primary"></i>Özgeçmişim (CV)</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Meslek / Unvan</label>
                            <input type="text" name="meslek_unvan" class="form-control" value="<?= htmlspecialchars($cv['meslek_unvan'] ?? '') ?>" placeholder="Örn: Frontend Developer" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deneyim (Yıl)</label>
                            <input type="number" name="deneyim_yil" class="form-control" value="<?= htmlspecialchars($cv['deneyim_yil'] ?? '') ?>" placeholder="Örn: 2" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Eğitim</label>
                            <input type="text" name="egitim" class="form-control" value="<?= htmlspecialchars($cv['egitim'] ?? '') ?>" placeholder="Örn: Üniversite / Bölüm" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Yetenekler</label>
                            <input type="text" name="yetenekler" class="form-control" value="<?= htmlspecialchars($cv['yetenekler'] ?? '') ?>" placeholder="PHP, MySQL, Git" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Hakkımda</label>
                            <textarea name="hakkimda" class="form-control" rows="3" required><?= htmlspecialchars($cv['hakkimda'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save2 me-1"></i> CV'yi Güncelle
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sağ: Başvuru Takip -->
            <div class="col-lg-7">
                <div class="panel-card p-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2"><i class="bi bi-briefcase me-2 text-primary"></i>Başvurduğum İlanlar</h5>
                    <div class="table-responsive">
                        <table class="table table-custom mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>İlan / Şirket</th>
                                    <th>Şehir</th>
                                    <th>Durum</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($basvurular) > 0): ?>
                                    <?php foreach($basvurular as $b): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($b['baslik']) ?></div>
                                                <div class="text-muted small"><?= htmlspecialchars($b['sirket_adi']) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($b['sehir']) ?></td>
                                            <td>
                                                <?php if($b['durum'] == 'Beklemede'): ?>
                                                    <span class="badge bg-warning bg-opacity-25 text-warning px-2 py-1">Beklemede</span>
                                                <?php elseif($b['durum'] == 'İnceleniyor'): ?>
                                                    <span class="badge bg-primary bg-opacity-25 text-primary px-2 py-1">İnceleniyor</span>
                                                <?php elseif($b['durum'] == 'Mülakata Çağrıldı'): ?>
                                                    <span class="badge bg-info bg-opacity-25 text-info px-2 py-1">Mülakat 🎙️</span>
                                                <?php elseif($b['durum'] == 'Olumlu'): ?>
                                                    <span class="badge bg-success bg-opacity-25 text-success px-2 py-1">Olumlu 🎉</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger bg-opacity-25 text-danger px-2 py-1"><?= $b['durum'] ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center text-muted py-4">Henüz başvuru yapmadınız.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="footer-custom">
    <div class="container text-center">
        <h5 class="text-white fw-bold mb-2">Kariyer<span class="text-primary">Havuzu</span></h5>
        <p class="small text-muted mb-0">&copy; 2026 KariyerHavuzu - Tüm Hakları Saklıdır.</p>
    </div>
</footer>

</body>
</html>