<?php
require_once 'lib/db.php';

$hata = '';
$mesaj = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    try {
        if ($islem === 'musteri_ekle') {
            $kisiAdi    = trim($_POST['ad'] ?? '');
            $kisiSoyadi = trim($_POST['soyad'] ?? '');
            $telefon    = trim($_POST['telefon'] ?? '');
            $eposta     = trim($_POST['eposta'] ?? '');
            $musteriTip = trim($_POST['musteriTip'] ?? '');
            $vergiNo    = trim($_POST['vergiNo'] ?? '');
            $adres      = trim($_POST['adres'] ?? '');

            if ($musteriTip === 'Bireysel') {
                $vergiNo = '';
            }

            if ($kisiAdi === '' || $kisiSoyadi === '' || $adres === '') {
                $hata = 'Ad, soyad ve adres alanları zorunludur.';
            } elseif (!telefonGecerliMi($telefon)) {
                $hata = 'Geçersiz telefon numarası! 0 ile başlayan 11 haneli rakam giriniz (Örn: 05321112233).';
            } elseif ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
                $hata = 'Geçerli bir e-posta adresi giriniz.';
            } elseif ($musteriTip === 'Filo' && preg_match('/^[0-9]{10}$/', $vergiNo) !== 1) {
                $hata = 'Filo müşterileri için 10 haneli vergi numarası zorunludur.';
            } else {
                $pdo->beginTransaction();

                $kisiSorgu = $pdo->prepare(
                    'INSERT INTO "Kisi" ("ad", "soyad", "telefon", "eposta", "kisiTuru")
                     VALUES (:ad, :soyad, :telefon, :eposta, \'Musteri\')
                     RETURNING "kisiID"'
                );
                $kisiSorgu->execute([
                    ':ad'      => $kisiAdi,
                    ':soyad'   => $kisiSoyadi,
                    ':telefon' => $telefon,
                    ':eposta'  => $eposta !== '' ? $eposta : null,
                ]);
                $yeniKisiID = $kisiSorgu->fetchColumn();

                $musteriSorgu = $pdo->prepare(
                    'INSERT INTO "Musteri" ("kisiID", "musteriTip", "vergiNo", "adres")
                     VALUES (:kisiID, :musteriTip, :vergiNo, :adres)'
                );
                $musteriSorgu->execute([
                    ':kisiID'     => $yeniKisiID,
                    ':musteriTip' => $musteriTip,
                    ':vergiNo'    => $vergiNo !== '' ? $vergiNo : null,
                    ':adres'      => $adres,
                ]);

                $pdo->commit();
                $mesaj = "Yeni müşteri başarıyla eklendi (#$yeniKisiID).";
            }
        }

        if ($islem === 'musteri_guncelle') {
            $kisiID  = (int)$_POST['kisiID'];
            $telefon = trim($_POST['telefon'] ?? '');
            $adres   = trim($_POST['adres'] ?? '');

            if (!telefonGecerliMi($telefon)) {
                $hata = 'Geçersiz telefon numarası! 0 ile başlayan 11 haneli rakam giriniz.';
            } elseif ($adres === '') {
                $hata = 'Adres alanı boş bırakılamaz.';
            } else {
                $pdo->beginTransaction();

                $kisiSorgu = $pdo->prepare('UPDATE "Kisi" SET "telefon" = :telefon WHERE "kisiID" = :kisiID');
                $kisiSorgu->execute([':telefon' => $telefon, ':kisiID' => $kisiID]);

                $musteriSorgu = $pdo->prepare('UPDATE "Musteri" SET "adres" = :adres WHERE "kisiID" = :kisiID');
                $musteriSorgu->execute([':adres' => $adres, ':kisiID' => $kisiID]);

                $pdo->commit();
                $mesaj = 'Müşteri telefon ve adres bilgileri güncellendi.';
            }
        }

        if ($islem === 'musteri_sil') {
            $kisiID = (int)$_POST['kisiID'];

            $pdo->beginTransaction();

            $musteriSorgu = $pdo->prepare('DELETE FROM "Musteri" WHERE "kisiID" = :kisiID');
            $musteriSorgu->execute([':kisiID' => $kisiID]);

            $kisiSorgu = $pdo->prepare('DELETE FROM "Kisi" WHERE "kisiID" = :kisiID');
            $kisiSorgu->execute([':kisiID' => $kisiID]);

            $pdo->commit();
            $mesaj = 'Müşteri kaydı silindi.';
        }

        if ($islem === 'arac_ekle' || $islem === 'arac_guncelle') {
            $plaka      = strtoupper(trim($_POST['plaka'] ?? ''));
            $markaModel = trim($_POST['markaModel'] ?? '');
            $modelYil   = (int)($_POST['modelYil'] ?? 0);
            $aracTip    = trim($_POST['aracTip'] ?? '');
            $musteriID  = (int)($_POST['musteriID'] ?? 0);

            if (!plakaGecerliMi($plaka)) {
                $hata = 'Geçersiz plaka formatı! Örnek: 54 ABC 123 (01-81 il kodu, boşluk, harf, boşluk, rakam).';
            } elseif (mb_strlen($markaModel, 'UTF-8') < 2) {
                $hata = 'Lütfen geçerli bir araç marka/model bilgisi giriniz.';
            } elseif ($modelYil < 1970 || $modelYil > 2030) {
                $hata = 'Model yılı 1970 ile 2030 arasında olmalıdır.';
            } elseif ($islem === 'arac_ekle') {
                $aracSorgu = $pdo->prepare(
                    'INSERT INTO "Arac" ("musteriID", "plaka", "markaModel", "modelYil", "aracTip")
                     VALUES (:musteriID, :plaka, :markaModel, :modelYil, :aracTip)'
                );
                $aracSorgu->execute([
                    ':musteriID'  => $musteriID,
                    ':plaka'      => $plaka,
                    ':markaModel' => $markaModel,
                    ':modelYil'   => $modelYil,
                    ':aracTip'    => $aracTip,
                ]);
                $mesaj = 'Yeni araç başarıyla eklendi.';
            } else {
                $aracSorgu = $pdo->prepare(
                    'UPDATE "Arac"
                     SET "musteriID" = :musteriID, "plaka" = :plaka, "markaModel" = :markaModel,
                         "modelYil" = :modelYil, "aracTip" = :aracTip
                     WHERE "aracID" = :aracID'
                );
                $aracSorgu->execute([
                    ':musteriID'  => $musteriID,
                    ':plaka'      => $plaka,
                    ':markaModel' => $markaModel,
                    ':modelYil'   => $modelYil,
                    ':aracTip'    => $aracTip,
                    ':aracID'     => (int)$_POST['aracID'],
                ]);
                $mesaj = 'Araç bilgileri güncellendi.';
            }
        }

        if ($islem === 'arac_sil') {
            $silSorgu = $pdo->prepare('DELETE FROM "Arac" WHERE "aracID" = :aracID');
            $silSorgu->execute([':aracID' => (int)$_POST['aracID']]);
            $mesaj = 'Araç kaydı silindi.';
        }
    } catch (PDOException $istisna) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $hata = pdoHataMesaji($istisna);
    }
}

$musteriler = [];
$araclar = [];
$duzenlenenArac = null;

try {
    $musteriListeSorgu = $pdo->query(
        'SELECT kisi."kisiID", kisi."ad", kisi."soyad", kisi."telefon", kisi."eposta",
                musteri."musteriTip", musteri."vergiNo", musteri."adres"
         FROM "Kisi" kisi
         JOIN "Musteri" musteri ON kisi."kisiID" = musteri."kisiID"
         ORDER BY kisi."kisiID" ASC'
    );
    $musteriler = $musteriListeSorgu->fetchAll();

    $aracListeSorgu = $pdo->query(
        'SELECT arac."aracID", arac."musteriID", arac."plaka", arac."markaModel", arac."modelYil", arac."aracTip",
                kisi."ad", kisi."soyad"
         FROM "Arac" arac
         JOIN "Musteri" musteri ON arac."musteriID" = musteri."kisiID"
         JOIN "Kisi" kisi ON musteri."kisiID" = kisi."kisiID"
         ORDER BY arac."aracID" ASC'
    );
    $araclar = $aracListeSorgu->fetchAll();

    if (isset($_GET['duzenle_arac'])) {
        $tekAracSorgu = $pdo->prepare('SELECT * FROM "Arac" WHERE "aracID" = :aracID');
        $tekAracSorgu->execute([':aracID' => (int)$_GET['duzenle_arac']]);
        $bulunanArac = $tekAracSorgu->fetch();
        if ($bulunanArac) {
            $duzenlenenArac = $bulunanArac;
        }
    }
} catch (PDOException $istisna) {
    $hata = pdoHataMesaji($istisna);
}

$bannerEtiket   = 'Müşteri & Araç Kayıtları';
$bannerBaslik   = 'Müşteri & Araç Yönetimi';
$bannerAciklama = 'Müşteri iletişim bilgilerini ve araç kayıtlarını tek ekrandan yönetin.';
require_once 'lib/header.php';
?>

<section class="section-block">
    <div class="section-head">
        <h2 class="section-title">Kayıtlı Müşteriler</h2>
        <span class="section-meta"><?= count($musteriler) ?> müşteri</span>
    </div>

    <div class="form-strip mb-4">
        <div class="form-strip-title">Yeni Müşteri Kaydı</div>
        <form method="post" action="musteriler.php" class="row g-3">
            <input type="hidden" name="islem" value="musteri_ekle">
            <div class="col-md-3">
                <label class="form-label-sm">Ad *</label>
                <input type="text" name="ad" class="form-control form-control-sm" placeholder="Örn: Ahmet" required>
            </div>
            <div class="col-md-3">
                <label class="form-label-sm">Soyad *</label>
                <input type="text" name="soyad" class="form-control form-control-sm" placeholder="Örn: Yılmaz" required>
            </div>
            <div class="col-md-3">
                <label class="form-label-sm">Telefon *</label>
                <input type="text" name="telefon" class="form-control form-control-sm" placeholder="Örn: 05321112233"
                       pattern="0[0-9]{10}" maxlength="11" inputmode="numeric"
                       oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,11)"
                       title="0 ile başlayan 11 haneli telefon numarası" required>
            </div>
            <div class="col-md-3">
                <label class="form-label-sm">E-posta</label>
                <input type="email" name="eposta" class="form-control form-control-sm" placeholder="Örn: ad.soyad@mail.com">
            </div>
            <div class="col-md-3">
                <label class="form-label-sm">Müşteri Tipi *</label>
                <select name="musteriTip" id="musteriTipSecim" class="form-select form-select-sm" onchange="vergiNoDurumunuGuncelle()" required>
                    <option value="Bireysel">Bireysel</option>
                    <option value="Filo">Filo</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label-sm" id="vergiNoEtiket">Vergi No</label>
                <input type="text" name="vergiNo" id="vergiNoGiris" class="form-control form-control-sm" placeholder="Sadece Filo müşterileri için"
                       pattern="[0-9]{10}" maxlength="10" inputmode="numeric"
                       oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)"
                       title="10 haneli vergi numarası" disabled>
            </div>
            <div class="col-md-4">
                <label class="form-label-sm">Adres *</label>
                <input type="text" name="adres" class="form-control form-control-sm" placeholder="Örn: Serdivan, Sakarya" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-lg me-1"></i>Ekle</button>
            </div>
        </form>
    </div>

    <script>
    function vergiNoDurumunuGuncelle() {
        var tipSecim = document.getElementById('musteriTipSecim');
        var vergiAlani = document.getElementById('vergiNoGiris');
        var vergiEtiketi = document.getElementById('vergiNoEtiket');
        if (tipSecim.value === 'Filo') {
            vergiAlani.disabled = false;
            vergiAlani.required = true;
            vergiAlani.placeholder = '10 haneli vergi no';
            vergiEtiketi.textContent = 'Vergi No *';
        } else {
            vergiAlani.value = '';
            vergiAlani.required = false;
            vergiAlani.disabled = true;
            vergiAlani.placeholder = 'Sadece Filo müşterileri için';
            vergiEtiketi.textContent = 'Vergi No';
        }
    }
    vergiNoDurumunuGuncelle();
    </script>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Ad Soyad</th>
                    <th>Tip / Vergi No</th>
                    <th>Telefon &amp; Adres Güncelle</th>
                    <th class="text-end">Sil</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($musteriler)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Henüz müşteri kaydı yok.</td></tr>
                <?php endif; ?>
                <?php foreach ($musteriler as $musteri): ?>
                    <tr>
                        <td class="text-muted fw-semibold">#<?= guvenli($musteri['kisiID']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= guvenli($musteri['ad'] . ' ' . $musteri['soyad']) ?></div>
                            <?php if (!empty($musteri['eposta'])): ?>
                                <div class="small text-muted"><?= guvenli($musteri['eposta']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="tag <?= $musteri['musteriTip'] === 'Filo' ? 'tag-red' : 'tag-dark' ?>"><?= guvenli($musteri['musteriTip']) ?></span>
                            <?php if (!empty($musteri['vergiNo'])): ?>
                                <div class="small text-muted mt-1"><?= guvenli($musteri['vergiNo']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="min-width: 360px;">
                            <form method="post" action="musteriler.php" class="row g-1">
                                <input type="hidden" name="islem" value="musteri_guncelle">
                                <input type="hidden" name="kisiID" value="<?= guvenli($musteri['kisiID']) ?>">
                                <div class="col-md-4">
                                    <input type="text" name="telefon" class="form-control form-control-sm"
                                           value="<?= guvenli($musteri['telefon']) ?>" pattern="0[0-9]{10}" maxlength="11" inputmode="numeric"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,11)" required>
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="adres" class="form-control form-control-sm" value="<?= guvenli($musteri['adres']) ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Güncelle</button>
                                </div>
                            </form>
                        </td>
                        <td class="text-end">
                            <form method="post" action="musteriler.php" onsubmit="return confirm('Bu müşteriyi silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="islem" value="musteri_sil">
                                <input type="hidden" name="kisiID" value="<?= guvenli($musteri['kisiID']) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Sil"><i class="bi bi-trash3"></i></button>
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
        <h2 class="section-title">Kayıtlı Araçlar</h2>
        <span class="section-meta"><?= count($araclar) ?> araç</span>
    </div>

    <div id="arac-form" class="form-strip form-strip-dark mb-4">
        <div class="form-strip-title">
            <span><?= $duzenlenenArac ? 'Araç Güncelle (#' . guvenli($duzenlenenArac['aracID']) . ')' : 'Yeni Araç Kaydı' ?></span>
            <?php if ($duzenlenenArac): ?>
                <a href="musteriler.php" data-keep-scroll class="btn btn-outline-secondary btn-sm">İptal</a>
            <?php endif; ?>
        </div>
        <form method="post" action="musteriler.php" class="row g-3">
            <input type="hidden" name="islem" value="<?= $duzenlenenArac ? 'arac_guncelle' : 'arac_ekle' ?>">
            <?php if ($duzenlenenArac): ?>
                <input type="hidden" name="aracID" value="<?= guvenli($duzenlenenArac['aracID']) ?>">
            <?php endif; ?>
            <div class="col-md-3">
                <label class="form-label-sm">Müşteri *</label>
                <select name="musteriID" class="form-select form-select-sm" required>
                    <option value="">-- Müşteri Seçiniz --</option>
                    <?php foreach ($musteriler as $musteri): ?>
                        <option value="<?= guvenli($musteri['kisiID']) ?>" <?= ($duzenlenenArac && (int)$duzenlenenArac['musteriID'] === (int)$musteri['kisiID']) ? 'selected' : '' ?>>
                            <?= guvenli($musteri['ad'] . ' ' . $musteri['soyad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label-sm">Plaka *</label>
                <input type="text" name="plaka" class="form-control form-control-sm text-uppercase" placeholder="Örn: 54 ABC 123"
                       pattern="(0[1-9]|[1-7][0-9]|8[01])\s[A-Za-z]{1,4}\s[0-9]{2,5}"
                       title="Örnek format: 54 ABC 123" value="<?= guvenli($duzenlenenArac['plaka'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label-sm">Marka / Model *</label>
                <input type="text" name="markaModel" class="form-control form-control-sm" placeholder="Örn: Renault Megane"
                       value="<?= guvenli($duzenlenenArac['markaModel'] ?? '') ?>" required>
            </div>
            <div class="col-md-1">
                <label class="form-label-sm">Yıl *</label>
                <input type="number" name="modelYil" class="form-control form-control-sm" min="1970" max="2030"
                       value="<?= guvenli($duzenlenenArac['modelYil'] ?? date('Y')) ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label-sm">Araç Tipi *</label>
                <input type="text" name="aracTip" class="form-control form-control-sm" placeholder="Örn: Sedan"
                       value="<?= guvenli($duzenlenenArac['aracTip'] ?? 'Sedan') ?>" required>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-dark btn-sm w-100"><?= $duzenlenenArac ? 'Kaydet' : 'Ekle' ?></button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Plaka</th>
                    <th>Marka / Model</th>
                    <th>Yıl &amp; Tip</th>
                    <th>Müşteri</th>
                    <th class="text-end">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($araclar)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Henüz araç kaydı yok.</td></tr>
                <?php endif; ?>
                <?php foreach ($araclar as $arac): ?>
                    <tr>
                        <td class="text-muted fw-semibold">#<?= guvenli($arac['aracID']) ?></td>
                        <td><span class="plaka"><?= guvenli($arac['plaka']) ?></span></td>
                        <td class="fw-semibold"><?= guvenli($arac['markaModel']) ?></td>
                        <td>
                            <span class="tag tag-dark"><?= guvenli($arac['modelYil']) ?></span>
                            <span class="tag tag-red ms-1"><?= guvenli($arac['aracTip']) ?></span>
                        </td>
                        <td><?= guvenli($arac['ad'] . ' ' . $arac['soyad']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="musteriler.php?duzenle_arac=<?= guvenli($arac['aracID']) ?>" data-keep-scroll class="btn btn-outline-primary btn-sm" title="Düzenle">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" action="musteriler.php" class="d-inline" onsubmit="return confirm('Bu aracı silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="islem" value="arac_sil">
                                <input type="hidden" name="aracID" value="<?= guvenli($arac['aracID']) ?>">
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
