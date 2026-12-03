<?php
session_start();
require_once 'baglanti.php';

$aranan = isset($_GET['aranan']) ? trim($_GET['aranan']) : '';
$sehir = isset($_GET['sehir']) ? trim($_GET['sehir']) : '';
$calisma = isset($_GET['calisma']) ? trim($_GET['calisma']) : '';

// Canlı İstatistikler
$toplam_ilan = $db->query("SELECT COUNT(*) FROM ilanlar WHERE durum = 'Aktif'")->fetchColumn();
$toplam_sirket = $db->query("SELECT COUNT(DISTINCT sirket_adi) FROM ilanlar")->fetchColumn();
$toplam_aday = $db->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'aday'")->fetchColumn();
$toplam_basvuru = $db->query("SELECT COUNT(*) FROM basvurular")->fetchColumn();

// Çalışma şekillerine göre dağılım (Grafik için)
$remote_sayisi = $db->query("SELECT COUNT(*) FROM ilanlar WHERE calisma_sekli = 'Uzaktan (Remote)' AND durum = 'Aktif'")->fetchColumn();
$tam_sayisi = $db->query("SELECT COUNT(*) FROM ilanlar WHERE calisma_sekli = 'Tam Zamanlı' AND durum = 'Aktif'")->fetchColumn();
$staj_sayisi = $db->query("SELECT COUNT(*) FROM ilanlar WHERE calisma_sekli = 'Stajyer' AND durum = 'Aktif'")->fetchColumn();

// İlanları çek
$sql = "SELECT i.*, k.ad_soyad as ilan_sahibi, 
        (SELECT COUNT(*) FROM basvurular b WHERE b.ilan_id = i.id) as basvuru_sayisi 
        FROM ilanlar i 
        JOIN kullanicilar k ON i.isveren_id = k.id 
        WHERE i.durum = 'Aktif'";
$parametreler = [];

if ($aranan) {
    $sql .= " AND (i.baslik LIKE ? OR i.sirket_adi LIKE ? OR i.aciklama LIKE ?)";
    $parametreler[] = "%$aranan%";
    $parametreler[] = "%$aranan%";
    $parametreler[] = "%$aranan%";
}

if ($sehir) {
    $sql .= " AND i.sehir LIKE ?";
    $parametreler[] = "%$sehir%";
}

if ($calisma) {
    $sql .= " AND i.calisma_sekli = ?";
    $parametreler[] = $calisma;
}

$sql .= " ORDER BY i.olusturma_tarihi DESC";
$sorgu = $db->prepare($sql);
$sorgu->execute($parametreler);
$ilanlar = $sorgu->fetchAll();

function zamanOnce($tarih) {
    $fark = time() - strtotime($tarih);
    if ($fark < 3600) return floor($fark / 60) . " dk önce";
    if ($fark < 86400) return floor($fark / 3600) . " saat önce";
    return floor($fark / 86400) . " gün önce";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KariyerHavuzu | Türkiye'nin Kurumsal İş & CV Platformu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

            <div class="d-flex align-items-center gap-2">
                <?php if(isset($_SESSION['kullanici_id'])): ?>
                    <span class="text-white-50 small d-none d-md-inline me-2">Hoş geldin, <strong class="text-white"><?= htmlspecialchars($_SESSION['ad_soyad']) ?></strong></span>
                    <a href="<?= $_SESSION['rol'] == 'isveren' ? 'isveren_panel.php' : 'aday_panel.php' ?>" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-person-circle me-1"></i> Panelim
                    </a>
                    <a href="cikis.php" class="btn btn-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Çıkış
                    </a>
                <?php else: ?>
                    <a href="giris.php" class="btn btn-outline-light btn-sm">Giriş Yap</a>
                    <a href="kayit.php" class="btn btn-primary btn-sm">Ücretsiz Kayıt Ol</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Alanı -->
    <section class="hero-section text-center">
        <div class="container">
            <span class="badge bg-success bg-opacity-25 text-info border border-info border-opacity-25 px-3 py-2 rounded-pill mb-3">
                <i class="bi bi-circle-fill text-success me-1" style="font-size: 8px;"></i> Şu an aktif olarak CV'ler inceleniyor
            </span>
            <h1 class="display-5 hero-title mb-3">Hayalindeki Kariyer Burada Başlıyor</h1>
            <p class="lead text-white-50 mx-auto" style="max-width: 650px;">
                Lider teknoloji ve kurumsal şirketlerin güncel iş ilanlarını incele, özgeçmişini oluştur ve tek tıkla başvur.
            </p>
        </div>
    </section>

    <!-- Canlı İstatistik Şeridi -->
    <div class="container mb-5" style="margin-top: -30px; position: relative; z-index: 10;">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="panel-card p-3 text-center shadow-sm">
                    <h3 class="fw-bold text-primary mb-0"><?= $toplam_ilan ?></h3>
                    <p class="text-muted small mb-0 fw-semibold">Aktif İş İlanı</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="panel-card p-3 text-center shadow-sm">
                    <h3 class="fw-bold text-success mb-0"><?= $toplam_sirket ?></h3>
                    <p class="text-muted small mb-0 fw-semibold">Kurumsal Firma</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="panel-card p-3 text-center shadow-sm">
                    <h3 class="fw-bold text-info mb-0"><?= $toplam_aday ?></h3>
                    <p class="text-muted small mb-0 fw-semibold">Kayıtlı Aday CV</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="panel-card p-3 text-center shadow-sm">
                    <h3 class="fw-bold text-warning mb-0"><?= $toplam_basvuru ?></h3>
                    <p class="text-muted small mb-0 fw-semibold">Toplam Başvuru</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container pb-5">
        <!-- Arama ve Gelişmiş Filtreleme -->
        <div class="search-box-card mb-4">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="aranan" class="form-control border-start-0 ps-0" placeholder="Pozisyon, unvan..." value="<?= htmlspecialchars($aranan) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-geo-alt"></i></span>
                        <input type="text" name="sehir" class="form-control border-start-0 ps-0" placeholder="Şehir..." value="<?= htmlspecialchars($sehir) ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="calisma" class="form-select">
                        <option value="">Çalışma Şekli</option>
                        <option value="Tam Zamanlı" <?= $calisma == 'Tam Zamanlı' ? 'selected' : '' ?>>Tam Zamanlı</option>
                        <option value="Uzaktan (Remote)" <?= $calisma == 'Uzaktan (Remote)' ? 'selected' : '' ?>>Uzaktan (Remote)</option>
                        <option value="Stajyer" <?= $calisma == 'Stajyer' ? 'selected' : '' ?>>Stajyer</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-sliders2 me-1"></i> Filtrele
                    </button>
                    <?php if($aranan || $sehir || $calisma): ?>
                        <a href="index.php" class="btn btn-light border" title="Temizle"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Simetrik Kurumsal Vitrin ve Popüler Sektörler Alanı -->
        <div class="row g-4 mb-5">
            <!-- Sol: Kurumsal Partnerler -->
            <div class="col-lg-7">
                <div class="panel-card p-4 h-100 shadow-sm border-0 bg-white">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-2"><i class="bi bi-award-fill"></i></div>
                        <h6 class="fw-bold mb-0 text-dark">Türkiye'nin Lider Kurumları</h6>
                    </div>
                    <div class="row g-2">
                        <div class="col-4">
                            <a href="index.php?aranan=Trendyol" class="p-2 border rounded-3 bg-light d-block text-center text-decoration-none text-dark fw-bold shadow-sm transition-hover" style="font-size: 0.85rem;">
                                <i class="bi bi-bag-check text-danger d-block fs-5 mb-1"></i> Trendyol
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="index.php?aranan=ASELSAN" class="p-2 border rounded-3 bg-light d-block text-center text-decoration-none text-dark fw-bold shadow-sm transition-hover" style="font-size: 0.85rem;">
                                <i class="bi bi-shield-shaded text-primary d-block fs-5 mb-1"></i> ASELSAN
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="index.php?aranan=Baykar" class="p-2 border rounded-3 bg-light d-block text-center text-decoration-none text-dark fw-bold shadow-sm transition-hover" style="font-size: 0.85rem;">
                                <i class="bi bi-airplane text-success d-block fs-5 mb-1"></i> Baykar
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sağ: Popüler Sektör Rozetleri -->
            <div class="col-lg-5">
                <div class="panel-card p-4 h-100 shadow-sm border-0 bg-white">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="bg-success bg-opacity-10 text-success p-2 rounded-2"><i class="bi bi-tags-fill"></i></div>
                        <h6 class="fw-bold mb-0 text-dark">Popüler Pozisyonlar</h6>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="index.php?aranan=PHP" class="badge bg-light text-dark border px-2 py-2 text-decoration-none rounded-pill">#PHP Developer</a>
                        <a href="index.php?aranan=Frontend" class="badge bg-light text-dark border px-2 py-2 text-decoration-none rounded-pill">#Frontend</a>
                        <a href="index.php?aranan=Yazılım" class="badge bg-light text-dark border px-2 py-2 text-decoration-none rounded-pill">#Yazılım</a>
                        <a href="index.php?calisma=Uzaktan+(Remote)" class="badge bg-light text-dark border px-2 py-2 text-decoration-none rounded-pill">#Remote</a>
                        <a href="index.php?calisma=Stajyer" class="badge bg-light text-dark border px-2 py-2 text-decoration-none rounded-pill">#Stajyer</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- İstatistik Grafikleri Alanı -->
        <div class="row g-4 mb-5">
            <div class="col-lg-12">
                <div class="panel-card p-4 shadow-sm border-0">
                    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-graph-up text-primary me-2"></i>Platform Çalışma Modelleri Dağılım Grafiği</h5>
                    <div style="max-height: 250px; display: flex; justify-content: center;">
                        <canvas id="calismaGrafik" style="max-width: 400px; max-height: 200px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0 text-dark">Güncel İş İlanları</h4>
            <span class="text-muted small fw-semibold"><?= count($ilanlar) ?> ilan listeleniyor</span>
        </div>

        <!-- İlan Kartları -->
        <div class="row g-4">
            <?php if(count($ilanlar) > 0): ?>
                <?php foreach($ilanlar as $ilan): ?>
                    <?php $basHarf = mb_strtoupper(mb_substr($ilan['sirket_adi'], 0, 1)); ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card job-card h-100 p-3 shadow-sm border-0">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="company-avatar"><?= htmlspecialchars($basHarf) ?></div>
                                        <div>
                                            <h5 class="card-title fw-bold mb-1 fs-6"><?= htmlspecialchars($ilan['baslik']) ?></h5>
                                            <div class="text-muted small fw-medium"><?= htmlspecialchars($ilan['sirket_adi']) ?></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <p class="card-text text-muted small flex-grow-1">
                                    <?= mb_substr(htmlspecialchars($ilan['aciklama']), 0, 115) ?>...
                                </p>

                                <div class="d-flex flex-wrap gap-2 my-3">
                                    <span class="badge-soft"><i class="bi bi-geo-alt-fill me-1"></i><?= htmlspecialchars($ilan['sehir']) ?></span>
                                    <span class="badge bg-light text-dark border px-2 py-2 rounded-3 fw-semibold" style="font-size: 0.8rem;">
                                        <i class="bi bi-clock me-1 text-primary"></i><?= htmlspecialchars($ilan['calisma_sekli']) ?>
                                    </span>
                                </div>

                                <div class="d-flex justify-content-between align-items-center text-muted small border-top pt-3 mb-3">
                                    <span><i class="bi bi-stopwatch me-1"></i><?= zamanOnce($ilan['olusturma_tarihi']) ?></span>
                                    <span class="text-success fw-semibold"><i class="bi bi-people-fill me-1"></i><?= $ilan['basvuru_sayisi'] ?> Başvuru</span>
                                </div>

                                <a href="ilan_detay.php?id=<?= $ilan['id'] ?>" class="btn btn-outline-primary w-100 mt-auto">
                                    İlanı İncele & Başvur <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="panel-card p-5 text-center">
                        <i class="bi bi-folder-x display-4 text-muted"></i>
                        <h5 class="mt-3 fw-bold">Uygun İlan Bulunamadı</h5>
                        <p class="text-muted">Arama kriterlerinizi değiştirerek tekrar deneyebilirsiniz.</p>
                        <a href="index.php" class="btn btn-primary btn-sm">Tüm İlanları Göster</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Kurumsal Footer -->
<footer class="footer-custom">
    <div class="container text-center">
        <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
            <div class="d-flex align-items-center justify-content-center bg-primary text-white rounded-3" style="width: 30px; height: 30px;">
                <i class="bi bi-briefcase-fill small"></i>
            </div>
            <h5 class="text-white fw-bold mb-0">Kariyer<span class="text-primary">Havuzu</span></h5>
        </div>
        <p class="small text-muted mb-3">Geleceğin profesyonelleri ile lider şirketleri buluşturan kurumsal kariyer platformu.</p>
        <hr class="border-secondary opacity-25 my-3 mx-auto" style="max-width: 400px;">
        <p class="small text-muted mb-0">&copy; 2026 KariyerHavuzu - Tüm Hakları Saklıdır.</p>
    </div>
</footer>

<script>
const ctx = document.getElementById('calismaGrafik').getContext('2d');
const calismaGrafik = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Tam Zamanlı', 'Uzaktan (Remote)', 'Stajyer'],
        datasets: [{
            data: [<?= $tam_sayisi ?>, <?= $remote_sayisi ?>, <?= $staj_sayisi ?>],
            backgroundColor: ['#2563eb', '#10b981', '#f59e0b'],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

</body>
</html>