<?php
session_start();
require_once 'baglanti.php';

if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'isveren') {
    header("Location: giris.php");
    exit;
}

$isveren_id = $_SESSION['kullanici_id'];
$mesaj = '';
$hata = '';

// Başvuru Durumu Güncelleme İşlemi + Bildirim Gönderimi
if (isset($_POST['durum_guncelle'])) {
    $basvuru_id = intval($_POST['basvuru_id']);
    $yeni_durum = $_POST['yeni_durum'];

    $guncelle = $db->prepare("UPDATE basvurular SET durum = ? WHERE id = ?");
    if ($guncelle->execute([$yeni_durum, $basvuru_id])) {
        // Adayın ID'sini bul ve bildirim ekle
        $b_bilgi = $db->prepare("SELECT b.aday_id, i.baslik FROM basvurular b JOIN ilanlar i ON b.ilan_id = i.id WHERE b.id = ?");
        $b_bilgi->execute([$basvuru_id]);
        $bilgi = $b_bilgi->fetch();
        
        if ($bilgi) {
            $notif_msg = "'" . $bilgi['baslik'] . "' pozisyonundaki başvurunuzun durumu güncellendi: " . $yeni_durum;
            $n_ekle = $db->prepare("INSERT INTO bildirimler (kullanici_id, mesaj) VALUES (?, ?)");
            $n_ekle->execute([$bilgi['aday_id'], $notif_msg]);
        }

        $mesaj = "Başvuru durumu başarıyla güncellendi ve adaya bildirildi!";
    } else {
        $hata = "Durum güncellenirken hata oluştu.";
    }
}

// Yeni İlan Ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ilan_ekle'])) {
    $baslik = trim($_POST['baslik']);
    $sirket_adi = trim($_POST['sirket_adi']);
    $sehir = trim($_POST['sehir']);
    $calisma_sekli = $_POST['calisma_sekli'];
    $aciklama = trim($_POST['aciklama']);

    if (!empty($baslik) && !empty($sirket_adi) && !empty($sehir) && !empty($aciklama)) {
        $ekle = $db->prepare("INSERT INTO ilanlar (isveren_id, baslik, sirket_adi, sehir, calisma_sekli, aciklama, durum) VALUES (?, ?, ?, ?, ?, ?, 'Aktif')");
        if ($ekle->execute([$isveren_id, $baslik, $sirket_adi, $sehir, $calisma_sekli, $aciklama])) {
            $mesaj = "İş ilanı başarıyla yayınlandı!";
        } else {
            $hata = "İlan yayınlanırken hata oluştu.";
        }
    } else {
        $hata = "Lütfen tüm zorunlu alanları doldurun.";
    }
}

// İşverenin İlanları
$ilan_sorgu = $db->prepare("SELECT * FROM ilanlar WHERE isveren_id = ? ORDER BY olusturma_tarihi DESC");
$ilan_sorgu->execute([$isveren_id]);
$ilanlar = $ilan_sorgu->fetchAll();

// Başvurular
$basvuru_sorgu = $db->prepare("
    SELECT b.*, i.baslik as ilan_baslik, k.ad_soyad as aday_ad, k.email as aday_email, o.meslek_unvan, o.deneyim_yil, o.yetenekler, o.egitim, o.hakkimda 
    FROM basvurular b 
    JOIN ilanlar i ON b.ilan_id = i.id 
    JOIN kullanicilar k ON b.aday_id = k.id 
    LEFT JOIN ozgecmisler o ON k.id = o.aday_id 
    WHERE i.isveren_id = ? 
    ORDER BY b.basvuru_tarihi DESC
");
$basvuru_sorgu->execute([$isveren_id]);
$basvurular = $basvuru_sorgu->fetchAll();

// Tüm Aday Havuzu (Sistemdeki Kayıtlı Aday CV'leri)
$aday_havuzu = $db->query("SELECT k.ad_soyad, k.email, o.* FROM ozgecmisler o JOIN kullanicilar k ON o.aday_id = k.id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İşveren Yönetim Paneli | KariyerHavuzu</title>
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
                <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-house me-1"></i> Ana Sayfa</a>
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

        <?php if($hata): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $hata ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="panel-card p-4 mb-4">
            <h4 class="fw-bold mb-1">Kurumsal Yönetim Paneli, <?= htmlspecialchars($_SESSION['ad_soyad']) ?> 🏢</h4>
            <p class="text-muted small mb-0">İlanlarınızı yönetin, aday başvurularını değerlendirin ve genel aday havuzunu inceleyin.</p>
        </div>

        <div class="row g-4">
            <!-- Sol: Yeni İlan Yayınla -->
            <div class="col-lg-4">
                <div class="panel-card p-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2"><i class="bi bi-plus-circle me-2 text-primary"></i>Yeni İlan Yayınla</h5>
                    <form method="POST">
                        <input type="hidden" name="ilan_ekle" value="1">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pozisyon / İlan Başlığı</label>
                            <input type="text" name="baslik" class="form-control" placeholder="Örn: Senior PHP Developer" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Şirket Adı</label>
                            <input type="text" name="sirket_adi" class="form-control" placeholder="Örn: Dicle Tech" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Şehir</label>
                            <input type="text" name="sehir" class="form-control" placeholder="Örn: Diyarbakır / İstanbul" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Çalışma Şekli</label>
                            <select name="calisma_sekli" class="form-select" required>
                                <option value="Tam Zamanlı">Tam Zamanlı</option>
                                <option value="Uzaktan (Remote)">Uzaktan (Remote)</option>
                                <option value="Stajyer">Stajyer</option>
                                <option value="Yarı Zamanlı">Yarı Zamanlı</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">İş Açıklaması ve Nitelikler</label>
                            <textarea name="aciklama" class="form-control" rows="4" placeholder="Aranan nitelikler..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send me-1"></i> İlanı Yayınla
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sağ: Başvurular ve Aday Havuzu -->
            <div class="col-lg-8">
                <!-- Başvurular Tablosu -->
                <div class="panel-card p-4 mb-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2"><i class="bi bi-people me-2 text-primary"></i>Gelen Başvurular (<?= count($basvurular) ?>)</h5>
                    <div class="table-responsive">
                        <table class="table table-custom mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Aday / Unvan</th>
                                    <th>İlan</th>
                                    <th>Önyazı / Yetenekler</th>
                                    <th>Durum</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($basvurular) > 0): ?>
                                    <?php foreach($basvurular as $b): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($b['aday_ad']) ?></div>
                                                <div class="text-muted small"><?= htmlspecialchars($b['meslek_unvan'] ?? '-') ?></div>
                                            </td>
                                            <td><span class="fw-semibold"><?= htmlspecialchars($b['ilan_baslik']) ?></span></td>
                                            <td>
                                                <div class="small text-secondary"><strong>Önyazı:</strong> <?= htmlspecialchars(mb_substr($b['on_yazi'], 0, 60)) ?>...</div>
                                                <div class="small text-muted"><strong>Yetenek:</strong> <?= htmlspecialchars($b['yetenekler'] ?? '-') ?></div>
                                            </td>
                                            <td>
                                                <form method="POST">
                                                    <input type="hidden" name="basvuru_id" value="<?= $b['id'] ?>">
                                                    <input type="hidden" name="durum_guncelle" value="1">
                                                    <select name="yeni_durum" class="form-select form-select-sm" onchange="this.form.submit()">
                                                        <option value="Beklemede" <?= $b['durum'] == 'Beklemede' ? 'selected' : '' ?>>Beklemede</option>
                                                        <option value="İnceleniyor" <?= $b['durum'] == 'İnceleniyor' ? 'selected' : '' ?>>İnceleniyor</option>
                                                        <option value="Mülakata Çağrıldı" <?= $b['durum'] == 'Mülakata Çağrıldı' ? 'selected' : '' ?>>Mülakat</option>
                                                        <option value="Olumlu" <?= $b['durum'] == 'Olumlu' ? 'selected' : '' ?>>Olumlu 🎉</option>
                                                        <option value="Olumsuz" <?= $b['durum'] == 'Olumsuz' ? 'selected' : '' ?>>Olumsuz</option>
                                                    </select>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Henüz başvuran aday yok.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Genel Aday Havuzu (CV Tarama) -->
                <div class="panel-card p-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2"><i class="bi bi-search me-2 text-primary"></i>Genel Aday Havuzu & CV Tarama</h5>
                    <div class="table-responsive">
                        <table class="table table-custom mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Aday Adı</th>
                                    <th>Meslek Unvanı</th>
                                    <th>Deneyim</th>
                                    <th>Yetenekler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($aday_havuzu) > 0): ?>
                                    <?php foreach($aday_havuzu as $ah): ?>
                                        <tr>
                                            <td class="fw-bold"><?= htmlspecialchars($ah['ad_soyad']) ?></td>
                                            <td><?= htmlspecialchars($ah['meslek_unvan']) ?></td>
                                            <td><?= htmlspecialchars($ah['deneyim_yil']) ?> Yıl</td>
                                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($ah['yetenekler']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Sistemde kayıtlı aday CV'si bulunmuyor.</td></tr>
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