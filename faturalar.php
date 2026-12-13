<?php
require_once 'lib/db.php';

$hata = '';
$mesaj = '';
$seciliFaturaID = 0;

if (isset($_REQUEST['faturaID'])) {
    $seciliFaturaID = (int)$_REQUEST['faturaID'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    try {
        if ($islem === 'odeme_guncelle') {
            $odemeSorgu = $pdo->prepare('UPDATE "Fatura" SET "odemeDurumu" = :odemeDurumu WHERE "faturaID" = :faturaID');
            $odemeSorgu->execute([
                ':odemeDurumu' => $_POST['odemeDurumu'],
                ':faturaID'    => (int)$_POST['faturaID'],
            ]);
            $mesaj = 'Fatura ödeme durumu güncellendi.';
        }

        if ($islem === 'detay_ekle') {
            $faturaID = (int)$_POST['faturaID'];
            $hizmetID = (int)$_POST['hizmetID'];
            $adet     = (int)$_POST['adet'];

            $ucretSorgu = $pdo->prepare('SELECT "birimUcret" FROM "HizmetTuru" WHERE "hizmetID" = :hizmetID');
            $ucretSorgu->execute([':hizmetID' => $hizmetID]);
            $birimUcret = (float)$ucretSorgu->fetchColumn();
            $araToplam  = $birimUcret * $adet;

            $detaySorgu = $pdo->prepare(
                'INSERT INTO "FaturaDetay" ("faturaID", "hizmetID", "adet", "araToplam")
                 VALUES (:faturaID, :hizmetID, :adet, :araToplam)'
            );
            $detaySorgu->execute([
                ':faturaID'  => $faturaID,
                ':hizmetID'  => $hizmetID,
                ':adet'      => $adet,
                ':araToplam' => $araToplam,
            ]);

            $seciliFaturaID = $faturaID;
            $mesaj = 'Hizmet kalemi eklendi ve fatura toplam tutarı güncellendi.';
        }

        if ($islem === 'detay_sil') {
            $silSorgu = $pdo->prepare('DELETE FROM "FaturaDetay" WHERE "detayID" = :detayID');
            $silSorgu->execute([':detayID' => (int)$_POST['detayID']]);
            $seciliFaturaID = (int)$_POST['faturaID'];
            $mesaj = 'Hizmet kalemi silindi ve fatura toplam tutarı güncellendi.';
        }
    } catch (PDOException $istisna) {
        $hata = pdoHataMesaji($istisna);
    }
}

$faturalar = [];
$hizmetler = [];
$detaylar = [];
$loglar = [];
$seciliFatura = null;

try {
    $faturalar = $pdo->query(
        'SELECT fatura."faturaID", fatura."kayitID", TO_CHAR(fatura."faturaTarih", \'DD.MM.YYYY\') AS "faturaTarih",
                fatura."toplamTutar", fatura."odemeDurumu", kisi."ad", kisi."soyad"
         FROM "Fatura" fatura
         JOIN "Musteri" musteri ON fatura."musteriID" = musteri."kisiID"
         JOIN "Kisi" kisi ON musteri."kisiID" = kisi."kisiID"
         ORDER BY fatura."faturaID" ASC'
    )->fetchAll();

    $hizmetler = $pdo->query(
        'SELECT "hizmetID", "hizmetAdi", "birimUcret" FROM "HizmetTuru" ORDER BY "hizmetAdi" ASC'
    )->fetchAll();

    if ($seciliFaturaID === 0 && !empty($faturalar)) {
        $seciliFaturaID = (int)$faturalar[0]['faturaID'];
    }

    foreach ($faturalar as $fatura) {
        if ((int)$fatura['faturaID'] === $seciliFaturaID) {
            $seciliFatura = $fatura;
            break;
        }
    }

    if ($seciliFatura !== null) {
        $detayListeSorgu = $pdo->prepare(
            'SELECT detay."detayID", detay."adet", detay."araToplam", hizmet."hizmetAdi", hizmet."birimUcret"
             FROM "FaturaDetay" detay
             JOIN "HizmetTuru" hizmet ON detay."hizmetID" = hizmet."hizmetID"
             WHERE detay."faturaID" = :faturaID
             ORDER BY detay."detayID" ASC'
        );
        $detayListeSorgu->execute([':faturaID' => $seciliFaturaID]);
        $detaylar = $detayListeSorgu->fetchAll();
    }

    $loglar = $pdo->query(
        'SELECT "logID", "tabloAdi", "kayitID", "islemTip", "aciklama",
                TO_CHAR("islemTarih", \'DD.MM.YYYY HH24:MI:SS\') AS "islemTarih"
         FROM "HareketLog"
         ORDER BY "logID" ASC'
    )->fetchAll();
} catch (PDOException $istisna) {
    $hata = pdoHataMesaji($istisna);
}

$bannerEtiket   = 'Fatura & Denetim Kayıtları';
$bannerBaslik   = 'Faturalar & İşlem Geçmişi';
$bannerAciklama = 'Ödeme takibi, fatura hizmet kalemleri ve sistem işlem kayıtları.';
require_once 'lib/header.php';
?>

<section class="section-block">
    <div class="section-head">
        <h2 class="section-title">Faturalar</h2>
        <span class="section-meta"><?= count($faturalar) ?> fatura</span>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Fatura No</th>
                    <th>Müşteri</th>
                    <th>Depolama Kaydı</th>
                    <th>Tarih</th>
                    <th class="text-end">Toplam Tutar</th>
                    <th>Ödeme Durumu</th>
                    <th class="text-end">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($faturalar)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Henüz fatura kaydı yok.</td></tr>
                <?php endif; ?>
                <?php foreach ($faturalar as $fatura): ?>
                    <?php $odendiMi = ($fatura['odemeDurumu'] === 'Ödendi'); ?>
                    <tr class="<?= ((int)$fatura['faturaID'] === $seciliFaturaID) ? 'row-active' : '' ?>">
                        <td class="fw-bold">#<?= guvenli($fatura['faturaID']) ?></td>
                        <td class="fw-semibold"><?= guvenli($fatura['ad'] . ' ' . $fatura['soyad']) ?></td>
                        <td class="text-muted"><?= $fatura['kayitID'] ? '#' . guvenli($fatura['kayitID']) : '-' ?></td>
                        <td class="text-muted small"><?= guvenli($fatura['faturaTarih']) ?></td>
                        <td class="text-end fw-bold"><?= number_format((float)$fatura['toplamTutar'], 2, ',', '.') ?> ₺</td>
                        <td><span class="tag <?= $odendiMi ? 'tag-green' : 'tag-amber' ?>"><?= guvenli($fatura['odemeDurumu']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="faturalar.php?faturaID=<?= guvenli($fatura['faturaID']) ?>" data-keep-scroll
                               class="btn btn-sm <?= ((int)$fatura['faturaID'] === $seciliFaturaID) ? 'btn-primary' : 'btn-outline-primary' ?>">Detaylar</a>
                            <form method="post" action="faturalar.php" class="d-inline">
                                <input type="hidden" name="islem" value="odeme_guncelle">
                                <input type="hidden" name="faturaID" value="<?= guvenli($fatura['faturaID']) ?>">
                                <input type="hidden" name="odemeDurumu" value="<?= $odendiMi ? 'Ödenmedi' : 'Ödendi' ?>">
                                <button type="submit" class="btn btn-outline-secondary btn-sm"><?= $odendiMi ? 'Ödenmedi Yap' : 'Ödendi Yap' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($seciliFatura !== null): ?>
<section id="fatura-detay" class="section-block">
    <div class="section-head">
        <h2 class="section-title">Fatura #<?= guvenli($seciliFatura['faturaID']) ?> Detay Kalemleri</h2>
        <span class="total-pill">Toplam: <?= number_format((float)$seciliFatura['toplamTutar'], 2, ',', '.') ?> ₺</span>
    </div>

    <div class="form-strip mb-3">
        <form method="post" action="faturalar.php" class="row g-2 align-items-end">
            <input type="hidden" name="islem" value="detay_ekle">
            <input type="hidden" name="faturaID" value="<?= guvenli($seciliFatura['faturaID']) ?>">
            <div class="col-md-7">
                <label class="form-label-sm">Hizmet Türü *</label>
                <select name="hizmetID" class="form-select form-select-sm" required>
                    <option value="">-- Hizmet Türü Seçiniz --</option>
                    <?php foreach ($hizmetler as $hizmet): ?>
                        <option value="<?= guvenli($hizmet['hizmetID']) ?>">
                            <?= guvenli($hizmet['hizmetAdi']) ?> (<?= number_format((float)$hizmet['birimUcret'], 2, ',', '.') ?> ₺)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label-sm">Adet *</label>
                <input type="number" name="adet" class="form-control form-control-sm" min="1" value="1" required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-lg me-1"></i>Kalem Ekle</button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Detay No</th>
                    <th>Hizmet</th>
                    <th class="text-end">Birim Ücret</th>
                    <th class="text-center">Adet</th>
                    <th class="text-end">Ara Toplam</th>
                    <th class="text-end">Sil</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($detaylar)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Bu faturada hizmet kalemi yok.</td></tr>
                <?php endif; ?>
                <?php foreach ($detaylar as $detay): ?>
                    <tr>
                        <td class="text-muted">#<?= guvenli($detay['detayID']) ?></td>
                        <td class="fw-semibold"><?= guvenli($detay['hizmetAdi']) ?></td>
                        <td class="text-end"><?= number_format((float)$detay['birimUcret'], 2, ',', '.') ?> ₺</td>
                        <td class="text-center"><span class="tag tag-dark"><?= guvenli($detay['adet']) ?></span></td>
                        <td class="text-end fw-bold"><?= number_format((float)$detay['araToplam'], 2, ',', '.') ?> ₺</td>
                        <td class="text-end">
                            <form method="post" action="faturalar.php" onsubmit="return confirm('Bu hizmet kalemini silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="islem" value="detay_sil">
                                <input type="hidden" name="detayID" value="<?= guvenli($detay['detayID']) ?>">
                                <input type="hidden" name="faturaID" value="<?= guvenli($seciliFatura['faturaID']) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Sil"><i class="bi bi-trash3"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="section-block">
    <div class="section-head">
        <h2 class="section-title">İşlem Geçmişi</h2>
        <span class="section-meta">Salt Okunur &bull; <?= count($loglar) ?> kayıt</span>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kayıt No</th>
                    <th>Bölüm</th>
                    <th>İlgili No</th>
                    <th>İşlem</th>
                    <th>Açıklama</th>
                    <th>Tarih</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loglar)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Henüz işlem kaydı yok.</td></tr>
                <?php endif; ?>
                <?php foreach ($loglar as $log): ?>
                    <?php
                    $renk = 'tag-dark';
                    if ($log['islemTip'] === 'Silme') {
                        $renk = 'tag-red';
                    } elseif ($log['islemTip'] === 'Çıkış') {
                        $renk = 'tag-amber';
                    }
                    ?>
                    <tr>
                        <td class="text-muted fw-semibold">#<?= guvenli($log['logID']) ?></td>
                        <td><?= guvenli($log['tabloAdi']) ?></td>
                        <td class="text-muted"><?= $log['kayitID'] !== null ? '#' . guvenli($log['kayitID']) : '-' ?></td>
                        <td><span class="tag <?= $renk ?>"><?= guvenli($log['islemTip']) ?></span></td>
                        <td><?= guvenli($log['aciklama']) ?></td>
                        <td class="text-muted small text-nowrap"><?= guvenli($log['islemTarih']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once 'lib/footer.php'; ?>
