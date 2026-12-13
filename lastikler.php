<?php
require_once 'lib/db.php';

$hata = '';
$mesaj = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    try {
        if ($islem === 'lastik_ekle') {
            $dotKodu   = trim($_POST['dotTarih'] ?? '');
            $derinlik  = (float)($_POST['disDerinligi'] ?? -1);
            $lastikAdet = (int)($_POST['adet'] ?? 0);
            $durum     = trim($_POST['durum'] ?? '');
            if ($durum === '') {
                $durum = 'Araçta';
            }

            if (!dotGecerliMi($dotKodu)) {
                $hata = 'Geçersiz DOT kodu! İlk 2 hane hafta (01-53), son 2 hane yıl olmalıdır (Örn: 2423).';
            } elseif ($derinlik < 0 || $derinlik > 20) {
                $hata = 'Diş derinliği 0 ile 20 mm arasında olmalıdır.';
            } elseif ($lastikAdet < 1 || $lastikAdet > 8) {
                $hata = 'Lastik adedi 1 ile 8 arasında olmalıdır.';
            } else {
                $ekleSorgu = $pdo->prepare(
                    'INSERT INTO "LastikTakimi" ("aracID", "markaID", "ebatID", "mevsimID", "dotTarih", "disDerinligi", "adet", "durum")
                     VALUES (:aracID, :markaID, :ebatID, :mevsimID, :dotTarih, :disDerinligi, :adet, :durum)'
                );
                $ekleSorgu->execute([
                    ':aracID'       => (int)$_POST['aracID'],
                    ':markaID'      => (int)$_POST['markaID'],
                    ':ebatID'       => (int)$_POST['ebatID'],
                    ':mevsimID'     => (int)$_POST['mevsimID'],
                    ':dotTarih'     => $dotKodu,
                    ':disDerinligi' => $derinlik,
                    ':adet'         => $lastikAdet,
                    ':durum'        => $durum,
                ]);
                $mesaj = 'Yeni lastik takımı başarıyla eklendi.';
            }
        }

        if ($islem === 'dis_guncelle') {
            $derinlik = (float)($_POST['disDerinligi'] ?? -1);
            if ($derinlik < 0 || $derinlik > 20) {
                $hata = 'Diş derinliği 0 ile 20 mm arasında olmalıdır.';
            } else {
                $guncelleSorgu = $pdo->prepare('UPDATE "LastikTakimi" SET "disDerinligi" = :derinlik WHERE "takimID" = :takimID');
                $guncelleSorgu->execute([':derinlik' => $derinlik, ':takimID' => (int)$_POST['takimID']]);
                $mesaj = 'Lastik diş derinliği güncellendi.';
            }
        }

        if ($islem === 'lastik_sil') {
            $silSorgu = $pdo->prepare('DELETE FROM "LastikTakimi" WHERE "takimID" = :takimID');
            $silSorgu->execute([':takimID' => (int)$_POST['takimID']]);
            $mesaj = 'Lastik takımı silindi.';
        }

        if ($islem === 'depoya_al') {
            $depoSorgu = $pdo->prepare('CALL lastigiDepoyaAl(:takimID, :rafID, :personelID, :tahminiCikis)');
            $depoSorgu->bindValue(':takimID', (int)$_POST['takimID'], PDO::PARAM_INT);
            $depoSorgu->bindValue(':rafID', (int)$_POST['rafID'], PDO::PARAM_INT);
            $depoSorgu->bindValue(':personelID', (int)$_POST['personelID'], PDO::PARAM_INT);
            $depoSorgu->bindValue(':tahminiCikis', trim($_POST['tahminiCikis']), PDO::PARAM_STR);
            $depoSorgu->execute();
            $mesaj = 'Lastik takımı depoya alındı.';
        }

        if ($islem === 'depodan_cikar') {
            $cikisSorgu = $pdo->prepare(
                'UPDATE "DepolamaKaydi"
                 SET "aktifMi" = FALSE, "gercekCikisTarih" = CURRENT_DATE
                 WHERE "kayitID" = :kayitID'
            );
            $cikisSorgu->execute([':kayitID' => (int)$_POST['kayitID']]);
            $mesaj = 'Lastik takımı depodan çıkarıldı ve raf güncellendi.';
        }
    } catch (PDOException $istisna) {
        $hata = pdoHataMesaji($istisna);
    }
}

$araclar = [];
$markalar = [];
$ebatlar = [];
$mevsimler = [];
$raflar = [];
$personeller = [];
$lastikler = [];
$aktifKayitlar = [];

try {
    $araclar   = $pdo->query('SELECT "aracID", "plaka", "markaModel" FROM "Arac" ORDER BY "aracID" ASC')->fetchAll();
    $markalar  = $pdo->query('SELECT "markaID", "markaAdi" FROM "LastikMarka" ORDER BY "markaAdi" ASC')->fetchAll();
    $ebatlar   = $pdo->query('SELECT "ebatID", "genislik", "yanak", "jantCapi" FROM "LastikEbat" ORDER BY "genislik" ASC')->fetchAll();
    $mevsimler = $pdo->query('SELECT "mevsimID", "mevsimAdi" FROM "LastikMevsim" ORDER BY "mevsimID" ASC')->fetchAll();

    $raflar = $pdo->query(
        'SELECT raf."rafID", raf."rafKodu", raf."kapasite", raf."doluMiktar", raf."durum", depo."depoAdi"
         FROM "Raf" raf
         JOIN "Depo" depo ON raf."depoID" = depo."depoID"
         ORDER BY depo."depoAdi" ASC, raf."rafKodu" ASC'
    )->fetchAll();

    $personeller = $pdo->query(
        'SELECT personel."kisiID", personel."sicilNo", kisi."ad", kisi."soyad"
         FROM "Personel" personel
         JOIN "Kisi" kisi ON personel."kisiID" = kisi."kisiID"
         ORDER BY kisi."ad" ASC'
    )->fetchAll();

    $lastikler = $pdo->query(
        'SELECT takim."takimID", takim."dotTarih", takim."disDerinligi", takim."adet", takim."durum",
                arac."plaka", marka."markaAdi", ebat."genislik", ebat."yanak", ebat."jantCapi", mevsim."mevsimAdi"
         FROM "LastikTakimi" takim
         JOIN "Arac" arac ON takim."aracID" = arac."aracID"
         JOIN "LastikMarka" marka ON takim."markaID" = marka."markaID"
         JOIN "LastikEbat" ebat ON takim."ebatID" = ebat."ebatID"
         JOIN "LastikMevsim" mevsim ON takim."mevsimID" = mevsim."mevsimID"
         ORDER BY takim."takimID" ASC'
    )->fetchAll();

    $aktifKayitlar = $pdo->query(
        'SELECT kayit."kayitID",
                TO_CHAR(kayit."girisTarih", \'DD.MM.YYYY\') AS "girisTarih",
                TO_CHAR(kayit."tahminiCikisTarih", \'DD.MM.YYYY\') AS "tahminiCikisTarih",
                arac."plaka", marka."markaAdi", mevsim."mevsimAdi",
                depo."depoAdi", raf."rafKodu", raf."doluMiktar", raf."kapasite",
                kisi."ad" AS "personelAd", kisi."soyad" AS "personelSoyad"
         FROM "DepolamaKaydi" kayit
         JOIN "LastikTakimi" takim ON kayit."takimID" = takim."takimID"
         JOIN "Arac" arac ON takim."aracID" = arac."aracID"
         JOIN "LastikMarka" marka ON takim."markaID" = marka."markaID"
         JOIN "LastikMevsim" mevsim ON takim."mevsimID" = mevsim."mevsimID"
         JOIN "Raf" raf ON kayit."rafID" = raf."rafID"
         JOIN "Depo" depo ON raf."depoID" = depo."depoID"
         JOIN "Personel" personel ON kayit."personelID" = personel."kisiID"
         JOIN "Kisi" kisi ON personel."kisiID" = kisi."kisiID"
         WHERE kayit."aktifMi" = TRUE
         ORDER BY kayit."kayitID" ASC'
    )->fetchAll();
} catch (PDOException $istisna) {
    $hata = pdoHataMesaji($istisna);
}

$bannerEtiket   = 'Depo & Raf Operasyonları';
$bannerBaslik   = 'Lastik & Depo İşlemleri';
$bannerAciklama = 'Lastik takımı kayıtları, depoya alma ve depodan çıkış işlemleri.';
require_once 'lib/header.php';
?>

<section class="section-block">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="form-strip form-strip-dark h-100">
                <div class="form-strip-title">Yeni Lastik Takımı Ekle</div>
                <form method="post" action="lastikler.php" class="row g-3">
                    <input type="hidden" name="islem" value="lastik_ekle">
                    <div class="col-12">
                        <label class="form-label-sm">Araç *</label>
                        <select name="aracID" class="form-select form-select-sm" required>
                            <option value="">-- Araç Seçiniz --</option>
                            <?php foreach ($araclar as $arac): ?>
                                <option value="<?= guvenli($arac['aracID']) ?>"><?= guvenli($arac['plaka'] . ' - ' . $arac['markaModel']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-sm">Marka *</label>
                        <select name="markaID" class="form-select form-select-sm" required>
                            <option value="">-- Marka Seçiniz --</option>
                            <?php foreach ($markalar as $marka): ?>
                                <option value="<?= guvenli($marka['markaID']) ?>"><?= guvenli($marka['markaAdi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-sm">Ebat *</label>
                        <select name="ebatID" class="form-select form-select-sm" required>
                            <option value="">-- Ebat Seçiniz --</option>
                            <?php foreach ($ebatlar as $ebat): ?>
                                <option value="<?= guvenli($ebat['ebatID']) ?>"><?= guvenli($ebat['genislik'] . '/' . $ebat['yanak'] . ' R' . $ebat['jantCapi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-sm">Mevsim *</label>
                        <select name="mevsimID" class="form-select form-select-sm" required>
                            <option value="">-- Mevsim Seçiniz --</option>
                            <?php foreach ($mevsimler as $mevsim): ?>
                                <option value="<?= guvenli($mevsim['mevsimID']) ?>"><?= guvenli($mevsim['mevsimAdi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-3">
                        <label class="form-label-sm">DOT *</label>
                        <input type="text" name="dotTarih" class="form-control form-control-sm" placeholder="Örn: 2423"
                               pattern="(0[1-9]|[1-4][0-9]|5[0-3])[0-9]{2}" maxlength="4" inputmode="numeric"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,4)"
                               title="4 haneli DOT kodu: Hafta (01-53) + Yıl (Örn: 2423)" required>
                    </div>
                    <div class="col-3">
                        <label class="form-label-sm">Diş (mm) *</label>
                        <input type="number" step="0.1" min="0" max="20" name="disDerinligi" class="form-control form-control-sm" value="6.5" required>
                    </div>
                    <div class="col-2">
                        <label class="form-label-sm">Adet *</label>
                        <input type="number" name="adet" class="form-control form-control-sm" value="4" min="1" max="8" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label-sm">Durum</label>
                        <select name="durum" class="form-select form-select-sm">
                            <option value="">Varsayılan</option>
                            <option value="Araçta">Araçta</option>
                            <option value="Depoda">Depoda</option>
                            <option value="Hurda">Hurda</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-dark btn-sm w-100 py-2"><i class="bi bi-check-lg me-1"></i>Lastik Takımı Ekle</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="form-strip h-100">
                <div class="form-strip-title">Depoya Al</div>
                <form method="post" action="lastikler.php" class="row g-3">
                    <input type="hidden" name="islem" value="depoya_al">
                    <div class="col-12">
                        <label class="form-label-sm">Lastik Takımı *</label>
                        <select name="takimID" class="form-select form-select-sm" required>
                            <option value="">-- Lastik Takımı Seçiniz --</option>
                            <?php foreach ($lastikler as $lastik): ?>
                                <option value="<?= guvenli($lastik['takimID']) ?>">
                                    #<?= guvenli($lastik['takimID']) ?> - <?= guvenli($lastik['plaka'] . ' / ' . $lastik['markaAdi'] . ' (' . $lastik['mevsimAdi'] . ' - ' . $lastik['durum'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label-sm">Depo / Raf *</label>
                        <select name="rafID" class="form-select form-select-sm" required>
                            <option value="">-- Raf Seçiniz --</option>
                            <?php foreach ($raflar as $raf): ?>
                                <option value="<?= guvenli($raf['rafID']) ?>">
                                    <?= guvenli($raf['depoAdi'] . ' - ' . $raf['rafKodu'] . ' (' . $raf['doluMiktar'] . '/' . $raf['kapasite'] . ' - ' . $raf['durum'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label-sm">Sorumlu Personel *</label>
                        <select name="personelID" class="form-select form-select-sm" required>
                            <option value="">-- Personel Seçiniz --</option>
                            <?php foreach ($personeller as $personel): ?>
                                <option value="<?= guvenli($personel['kisiID']) ?>"><?= guvenli($personel['ad'] . ' ' . $personel['soyad'] . ' (' . $personel['sicilNo'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label-sm">Tahmini Çıkış *</label>
                        <input type="date" name="tahminiCikis" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+6 months')) ?>" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm w-100 py-2"><i class="bi bi-box-arrow-in-down me-1"></i>Depoya Al</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="section-block">
    <div class="section-head">
        <h2 class="section-title">Aktif Depolama Kayıtları</h2>
        <span class="section-meta"><?= count($aktifKayitlar) ?> aktif kayıt</span>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kayıt No</th>
                    <th>Plaka</th>
                    <th>Lastik</th>
                    <th>Depo / Raf</th>
                    <th>Sorumlu Personel</th>
                    <th>Giriş / Tahmini Çıkış</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($aktifKayitlar)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Aktif depolama kaydı yok.</td></tr>
                <?php endif; ?>
                <?php foreach ($aktifKayitlar as $kayit): ?>
                    <tr>
                        <td class="text-muted fw-semibold">#<?= guvenli($kayit['kayitID']) ?></td>
                        <td><span class="plaka"><?= guvenli($kayit['plaka']) ?></span></td>
                        <td>
                            <span class="fw-semibold"><?= guvenli($kayit['markaAdi']) ?></span>
                            <span class="tag tag-red ms-1"><?= guvenli($kayit['mevsimAdi']) ?></span>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= guvenli($kayit['depoAdi']) ?></div>
                            <span class="tag tag-dark"><?= guvenli($kayit['rafKodu']) ?></span>
                            <small class="text-muted ms-1"><?= guvenli($kayit['doluMiktar']) ?>/<?= guvenli($kayit['kapasite']) ?></small>
                        </td>
                        <td><?= guvenli($kayit['personelAd'] . ' ' . $kayit['personelSoyad']) ?></td>
                        <td class="small">
                            <div><?= guvenli($kayit['girisTarih']) ?></div>
                            <div class="text-muted">Tahmini: <?= guvenli($kayit['tahminiCikisTarih']) ?></div>
                        </td>
                        <td class="text-end">
                            <form method="post" action="lastikler.php" onsubmit="return confirm('Bu lastik takımını depodan çıkarmak istediğinize emin misiniz?');">
                                <input type="hidden" name="islem" value="depodan_cikar">
                                <input type="hidden" name="kayitID" value="<?= guvenli($kayit['kayitID']) ?>">
                                <button type="submit" class="btn btn-warning btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Depodan Çıkar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="section-block">
    <div class="section-head">
        <h2 class="section-title">Kayıtlı Lastik Takımları</h2>
        <span class="section-meta"><?= count($lastikler) ?> takım</span>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Plaka</th>
                    <th>Marka &amp; Ebat</th>
                    <th>Mevsim / Durum / DOT</th>
                    <th>Diş Derinliği (mm)</th>
                    <th class="text-end">Sil</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lastikler)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Henüz lastik takımı yok.</td></tr>
                <?php endif; ?>
                <?php foreach ($lastikler as $lastik): ?>
                    <tr>
                        <td class="text-muted fw-semibold">#<?= guvenli($lastik['takimID']) ?></td>
                        <td><span class="plaka"><?= guvenli($lastik['plaka']) ?></span></td>
                        <td>
                            <div class="fw-semibold"><?= guvenli($lastik['markaAdi']) ?></div>
                            <div class="small text-muted"><?= guvenli($lastik['genislik'] . '/' . $lastik['yanak'] . ' R' . $lastik['jantCapi']) ?> &bull; <?= guvenli($lastik['adet']) ?> adet</div>
                        </td>
                        <td>
                            <span class="tag tag-red"><?= guvenli($lastik['mevsimAdi']) ?></span>
                            <span class="tag <?= $lastik['durum'] === 'Depoda' ? 'tag-green' : 'tag-dark' ?> ms-1"><?= guvenli($lastik['durum']) ?></span>
                            <div class="small text-muted mt-1">DOT: <?= guvenli($lastik['dotTarih']) ?></div>
                        </td>
                        <td>
                            <form method="post" action="lastikler.php" class="d-flex align-items-center gap-1">
                                <input type="hidden" name="islem" value="dis_guncelle">
                                <input type="hidden" name="takimID" value="<?= guvenli($lastik['takimID']) ?>">
                                <input type="number" step="0.1" min="0" max="20" name="disDerinligi"
                                       class="form-control form-control-sm" style="width: 82px;" value="<?= guvenli($lastik['disDerinligi']) ?>" required>
                                <button type="submit" class="btn btn-outline-primary btn-sm">Güncelle</button>
                            </form>
                        </td>
                        <td class="text-end">
                            <form method="post" action="lastikler.php" onsubmit="return confirm('Bu lastik takımını silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="islem" value="lastik_sil">
                                <input type="hidden" name="takimID" value="<?= guvenli($lastik['takimID']) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Sil"><i class="bi bi-trash3"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once 'lib/footer.php'; ?>
