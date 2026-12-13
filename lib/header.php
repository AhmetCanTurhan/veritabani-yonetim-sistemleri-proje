<?php
$aktifSayfa = basename($_SERVER['PHP_SELF']);
if (!isset($bannerEtiket))   { $bannerEtiket = 'Araç Lastiği Deposu'; }
if (!isset($bannerBaslik))   { $bannerBaslik = 'Araç Lastiği Deposu'; }
if (!isset($bannerAciklama)) { $bannerAciklama = ''; }
if (!isset($bannerTam))      { $bannerTam = false; }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Araç Lastiği Deposu Yönetim Sistemi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/style.css?v=9" rel="stylesheet">
    <script>
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }
        if (sessionStorage.getItem('scroll_' + location.pathname) !== null) {
            document.documentElement.style.visibility = 'hidden';
            setTimeout(function () {
                document.documentElement.style.visibility = '';
            }, 300);
        }
    </script>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light app-navbar sticky-top">
    <div class="container app-container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <span class="brand-mark"><i class="bi bi-vinyl-fill"></i></span>
            <span>LASTİK <span class="brand-accent">DEPOSU</span></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#anaMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="anaMenu">
            <div class="navbar-nav ms-auto mt-2 mt-lg-0">
                <a class="nav-link <?= $aktifSayfa === 'index.php' ? 'active' : '' ?>" href="index.php">
                    <i class="bi bi-search me-1"></i>Ana Sayfa
                </a>
                <a class="nav-link <?= $aktifSayfa === 'musteriler.php' ? 'active' : '' ?>" href="musteriler.php">
                    <i class="bi bi-people me-1"></i>Müşteri &amp; Araçlar
                </a>
                <a class="nav-link <?= $aktifSayfa === 'lastikler.php' ? 'active' : '' ?>" href="lastikler.php">
                    <i class="bi bi-box-seam me-1"></i>Lastik &amp; Depo
                </a>
                <a class="nav-link <?= $aktifSayfa === 'faturalar.php' ? 'active' : '' ?>" href="faturalar.php">
                    <i class="bi bi-receipt me-1"></i>Faturalar &amp; Geçmiş
                </a>
            </div>
        </div>
    </div>
</nav>

<section class="site-banner">
    <div class="container app-container">
        <?php if ($bannerTam): ?>
            <span class="banner-kicker">Mevsimlik Lastik Saklama &amp; Depo Takip</span>
            <h1 class="banner-title">Güvenli Depolama, <span class="banner-title-red">Hızlı Kontrol.</span></h1>
            <p class="banner-subtitle">Araç plakasını girerek depodaki lastik takımı, raf konumu ve diş derinliği bilgilerini anında sorgulayın.</p>
            <form method="get" action="index.php" class="banner-search-box">
                <input type="hidden" name="minDerinlik" value="<?= guvenli($minDerinlik) ?>">
                <input type="text" name="plaka" class="form-control text-uppercase"
                       placeholder="Plaka giriniz (Örn: 54 ABC 123)" value="<?= guvenli($plaka) ?>" required>
                <button type="submit" class="btn btn-banner-search">
                    <i class="bi bi-search me-1"></i>Sorgula
                </button>
                <?php if ($plaka !== ''): ?>
                    <a href="index.php?minDerinlik=<?= guvenli($minDerinlik) ?>" class="btn btn-outline-light d-flex align-items-center px-3" title="Temizle">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </form>
        <?php else: ?>
            <span class="banner-kicker"><?= guvenli($bannerEtiket) ?></span>
            <h1 class="banner-title"><?= guvenli($bannerBaslik) ?></h1>
            <?php if ($bannerAciklama !== ''): ?>
                <p class="banner-subtitle"><?= guvenli($bannerAciklama) ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php if ($hata !== '' || $mesaj !== ''): ?>
<div class="toast-stack">
    <?php if ($hata !== ''): ?>
        <div class="alert alert-danger alert-dismissible notice-bar notice-error mb-2" role="alert">
            <i class="bi bi-exclamation-octagon-fill fs-5"></i>
            <div class="flex-grow-1"><strong>Hata:</strong> <?= guvenli($hata) ?></div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Kapat"></button>
        </div>
    <?php endif; ?>
    <?php if ($mesaj !== ''): ?>
        <div class="alert alert-success alert-dismissible notice-bar notice-ok mb-0" role="alert">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div class="flex-grow-1"><?= guvenli($mesaj) ?></div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Kapat"></button>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<main class="container app-container py-5">
