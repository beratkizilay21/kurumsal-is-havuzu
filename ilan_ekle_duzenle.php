<?php
session_start();
require_once 'baglanti.php';

if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] != 'isveren') {
    header("Location: giris.php");
    exit;
}

$isveren_id = $_SESSION['kullanici_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$baslik = $sirket_adi = $sehir = $calisma_sekli = $aciklama = "";

if ($id > 0) {
    $sorgu = $db->prepare("SELECT * FROM ilanlar WHERE id = ? AND isveren_id = ?");
    $sorgu->execute([$id, $isveren_id]);
    $ilan = $sorgu->fetch();
    if ($ilan) {
        $baslik = $ilan['baslik'];
        $sirket_adi = $ilan['sirket_adi'];
        $sehir = $ilan['sehir'];
        $calisma_sekli = $ilan['calisma_sekli'];
        $aciklama = $ilan['aciklama'];
    }
}

if ($_POST) {
    $baslik = trim($_POST['baslik']);
    $sirket_adi = trim($_POST['sirket_adi']);
    $sehir = trim($_POST['sehir']);
    $calisma_sekli = trim($_POST['calisma_sekli']);
    $aciklama = trim($_POST['aciklama']);

    if ($id > 0) {
        $guncelle = $db->prepare("UPDATE ilanlar SET baslik = ?, sirket_adi = ?, sehir = ?, calisma_sekli = ?, aciklama = ? WHERE id = ? AND isveren_id = ?");
        $guncelle->execute([$baslik, $sirket_adi, $sehir, $calisma_sekli, $aciklama, $id, $isveren_id]);
    } else {
        $ekle = $db->prepare("INSERT INTO ilanlar (isveren_id, baslik, sirket_adi, sehir, calisma_sekli, aciklama) VALUES (?, ?, ?, ?, ?, ?)");
        $ekle->execute([$isveren_id, $baslik, $sirket_adi, $sehir, $calisma_sekli, $aciklama]);
    }
    header("Location: isveren_panel.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>İlan Yönetimi | KariyerHavuzu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width: 650px;">
    <a href="isveren_panel.php" class="btn btn-outline-secondary btn-sm mb-4"><i class="bi bi-arrow-left me-1"></i> Panele Dön</a>
    <div class="panel-card p-4 p-md-5">
        <h3 class="fw-bold mb-4"><?= $id > 0 ? 'İlanı Düzenle' : 'Yeni İlan Ekle' ?></h3>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">İlan Başlığı</label>
                <input type="text" name="baslik" class="form-control" value="<?= htmlspecialchars($baslik) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Şirket Adı</label>
                <input type="text" name="sirket_adi" class="form-control" value="<?= htmlspecialchars($sirket_adi) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Şehir</label>
                <input type="text" name="sehir" class="form-control" value="<?= htmlspecialchars($sehir) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Çalışma Şekli</label>
                <select name="calisma_sekli" class="form-select">
                    <option value="Tam Zamanlı" <?= $calisma_sekli == 'Tam Zamanlı' ? 'selected' : '' ?>>Tam Zamanlı</option>
                    <option value="Yarı Zamanlı" <?= $calisma_sekli == 'Yarı Zamanlı' ? 'selected' : '' ?>>Yarı Zamanlı</option>
                    <option value="Uzaktan (Remote)" <?= $calisma_sekli == 'Uzaktan (Remote)' ? 'selected' : '' ?>>Uzaktan (Remote)</option>
                    <option value="Stajyer" <?= $calisma_sekli == 'Stajyer' ? 'selected' : '' ?>>Stajyer</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">İlan Açıklaması</label>
                <textarea name="aciklama" class="form-control" rows="5" required><?= htmlspecialchars($aciklama) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">Kaydet</button>
        </form>
    </div>
</div>
</body>
</html>