<?php
require_once 'lib/db.php';

$hata = '';
$mesaj = '';
$plaka = '';
$minDerinlik = 3.0;

if (isset($_GET['plaka'])) {
    $plaka = trim($_GET['plaka']);
}

if (isset($_GET['minDerinlik']) && $_GET['minDerinlik'] !== '') {
    $girilenSinir = (float)$_GET['minDerinlik'];
    if (!is_numeric($_GET['minDerinlik']) || $girilenSinir < 0.5 || $girilenSinir > 15.0) {
        $hata = 'Geçersiz diş derinliği sınırı! Lütfen 0.5 ile 15 mm arasında bir değer giriniz.';
    } else {
        $minDerinlik = $girilenSinir;
    }
}

$aramaSonuclari = [];
$depoRaporu = [];
$riskliLastikler = [];

try {
    if ($plaka !== '') {
        $aramaSorgu = $pdo->prepare('SELECT * FROM plakayaGoreLastikAra(:plaka)');
        $aramaSorgu->execute([':plaka' => $plaka]);
        $aramaSonuclari = $aramaSorgu->fetchAll();
    }

    $depoSorgu = $pdo->query('SELECT * FROM depoDolulukRaporu()');
    $depoRaporu = $depoSorgu->fetchAll();

    $riskSorgu = $pdo->prepare('SELECT * FROM riskliLastikleriGetir(:minDerinlik)');
    $riskSorgu->execute([':minDerinlik' => $minDerinlik]);
    $riskliLastikler = $riskSorgu->fetchAll();
} catch (PDOException $istisna) {
    $hata = pdoHataMesaji($istisna);
}

function raporHucresi($kolon, $deger) {
    if ($kolon === 'plaka') {
        return '<span class="plaka">' . guvenli($deger) . '</span>';
    }
    if ($kolon === 'depoAdi') {
        return '<span class="fw-semibold">' . guvenli($deger) . '</span>';
    }
    if ($kolon === 'dolulukYuzdesi') {
        return '<strong>%' . guvenli($deger) . '</strong>';
    }
    if ($kolon === 'durum') {
        if ($deger === 'Depoda') {
            return '<span class="tag tag-green">' . guvenli($deger) . '</span>';
        }
        return '<span class="tag tag-dark">' . guvenli($deger) . '</span>';
    }
    if ($kolon === 'disDerinligi') {
        $derinlik = (float)$deger;
        if ($derinlik < 3.0) {
            return '<span class="tag tag-red">' . guvenli($deger) . ' mm</span>';
        } elseif ($derinlik < 4.0) {
            return '<span class="tag tag-amber">' . guvenli($deger) . ' mm</span>';
        }
        return '<span class="tag tag-green">' . guvenli($deger) . ' mm</span>';
    }
    if ($deger === null) {
        return '-';
    }
    return guvenli($deger);
}

$bannerTam = true;
require_once 'lib/header.php';
?>

<?php if ($plaka !== ''): ?>
<section class="section-block">
    <div class="section-head">
        <h2 class="section-title">
            Arama Sonuçları <span class="plaka ms-2"><?= guvenli(mb_strtoupper($plaka, 'UTF-8')) ?></span>
        </h2>
        <span class="section-meta"><?= count($aramaSonuclari) ?> kayıt</span>
    </div>

    <?php if (empty($aramaSonuclari)): ?>
        <p class="text-muted py-3 mb-0">Bu plakaya ait lastik kaydı bulunamadı.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php foreach (array_keys($aramaSonuclari[0]) as $kolon): ?>
                            <th><?= guvenli(turkceBaslik($kolon)) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aramaSonuclari as $satir): ?>
                        <tr>
                            <?php foreach ($satir as $kolon => $deger): ?>
                                <td><?= raporHucresi($kolon, $deger) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="row g-5">
    <div class="col-xl-5">
        <section class="section-block mb-0">
            <div class="section-head">
                <h2 class="section-title">Depo Doluluk Raporu</h2>
                <span class="section-meta"><?= count($depoRaporu) ?> depo</span>
            </div>

            <?php if (empty($depoRaporu)): ?>
                <p class="text-muted py-3 mb-0">Depo kaydı bulunamadı.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <?php foreach (array_keys($depoRaporu[0]) as $kolon): ?>
                                    <th><?= guvenli(turkceBaslik($kolon)) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($depoRaporu as $satir): ?>
                                <tr>
                                    <?php foreach ($satir as $kolon => $deger): ?>
                                        <td><?= raporHucresi($kolon, $deger) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-xl-7">
        <section class="section-block mb-0">
            <div class="section-head">
                <h2 class="section-title">Riskli Lastikler</h2>
                <form method="get" class="d-flex align-items-center gap-2">
                    <?php if ($plaka !== ''): ?>
                        <input type="hidden" name="plaka" value="<?= guvenli($plaka) ?>">
                    <?php endif; ?>
                    <div class="input-group input-group-sm" style="width: 140px;">
                        <input type="number" step="0.1" min="0.5" max="15" name="minDerinlik"
                               class="form-control" value="<?= guvenli($minDerinlik) ?>" required>
                        <span class="input-group-text">mm</span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Filtrele</button>
                </form>
            </div>

            <?php if (empty($riskliLastikler)): ?>
                <p class="text-muted py-3 mb-0">
                    <strong><?= guvenli($minDerinlik) ?> mm</strong> altında riskli lastik bulunmuyor.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <?php foreach (array_keys($riskliLastikler[0]) as $kolon): ?>
                                    <th><?= guvenli(turkceBaslik($kolon)) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riskliLastikler as $satir): ?>
                                <tr>
                                    <?php foreach ($satir as $kolon => $deger): ?>
                                        <td><?= raporHucresi($kolon, $deger) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require_once 'lib/footer.php'; ?>
