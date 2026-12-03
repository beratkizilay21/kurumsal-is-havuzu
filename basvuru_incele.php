<?php
session_start();
require_once 'baglanti.php';

if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'isveren') {
    header("Location: giris.php");
    exit;
}

$ilan_id = isset($_GET['ilan_id']) ? intval($_GET['ilan_id']) : 0;

if (isset($_GET['basvuru_id']) && isset($_GET['durum'])) {
    $b_id = intval($_GET['basvuru_id']);
    $yeni_durum = $_GET['durum'];
    $guncelle = $db->prepare("UPDATE basvurular SET durum = ? WHERE id = ?");
    $guncelle->execute([$yeni_durum, $b_id]);
    header("Location: basvuru_incele.php?ilan_id=$ilan_id");
    exit;
}

$sorgu = $db->prepare("
    SELECT b.*, k.ad_soyad, k.email, o.meslek_unvan, o.deneyim_yil, o.egitim, o.yetenekler, o.hakkimda 
    FROM basvurular b 
    JOIN kullanicilar k ON b.aday_id = k.id 
    LEFT JOIN ozgecmisler o ON k.id = o.aday_id 
    WHERE b.ilan_id = ?
");
$sorgu->execute([$ilan_id]);
$basvurular = $sorgu->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Başvuruları İncele | KariyerHavuzu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom mb-4">
    <div class="container">
        <a class="navbar-brand" href="isveren_panel.php"><i class="bi bi-arrow-left me-1"></i> İşveren Paneline Dön</a>
    </div>
</nav>

<div class="container pb-5">
    <h3 class="fw-bold mb-4">İlana Gelen Aday Başvuruları ve CV'ler</h3>
    <div class="row g-4">
        <?php if(count($basvurular) > 0): ?>
            <?php foreach($basvurular as $b): ?>
                <div class="col-12">
                    <div class="panel-card p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="fw-bold mb-1"><i class="bi bi-person-circle text-primary me-2"></i><?= htmlspecialchars($b['ad_soyad']) ?></h5>
                                <span class="text-muted small"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($b['email']) ?></span>
                            </div>
                            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2"><?= htmlspecialchars($b['durum']) ?></span>
                        </div>
                        <hr class="text-muted opacity-25">
                        <p class="mb-2"><strong>Unvan:</strong> <?= htmlspecialchars($b['meslek_unvan']) ?> &nbsp;|&nbsp; <strong>Deneyim:</strong> <?= intval($b['deneyim_yil']) ?> Yıl</p>
                        <p class="mb-2"><strong>Yetenekler:</strong> <?= htmlspecialchars($b['yetenekler']) ?></p>
                        <p class="mb-2"><strong>Eğitim:</strong> <?= htmlspecialchars($b['egitim']) ?></p>
                        <p class="mb-3"><strong>Ön Yazı:</strong> <em class="text-secondary">"<?= htmlspecialchars($b['on_yazi']) ?>"</em></p>
                        
                        <div class="d-flex gap-2">
                            <a href="basvuru_incele.php?ilan_id=<?= $ilan_id ?>&basvuru_id=<?= $b['id'] ?>&durum=İncelendi" class="btn btn-outline-secondary btn-sm">İncelendi</a>
                            <a href="basvuru_incele.php?ilan_id=<?= $ilan_id ?>&basvuru_id=<?= $b['id'] ?>&durum=Olumlu" class="btn btn-outline-success btn-sm">Olumlu</a>
                            <a href="basvuru_incele.php?ilan_id=<?= $ilan_id ?>&basvuru_id=<?= $b['id'] ?>&durum=Olumsuz" class="btn btn-outline-danger btn-sm">Olumsuz</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="panel-card p-5 text-center">
                    <i class="bi bi-inbox display-4 text-muted"></i>
                    <h5 class="mt-3 fw-bold">Henüz Başvuran Yok</h5>
                    <p class="text-muted mb-0">Bu ilana henüz adaylar tarafından yapılmış bir başvuru bulunmuyor.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>