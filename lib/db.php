<?php
$sunucu   = 'localhost';
$port     = '5432';
$veritabani = 'lastik_deposu_db';
$kullanici  = 'postgres';
$sifre      = 'şifrem';

try {
    $pdo = new PDO(
        "pgsql:host=$sunucu;port=$port;dbname=$veritabani",
        $kullanici,
        $sifre,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $istisna) {
    die('<div style="padding:20px;font-family:sans-serif;color:#842029;background:#f8d7da;border:1px solid #f5c2c7;">
            <strong>Veritabanı bağlantı hatası:</strong> ' . htmlspecialchars($istisna->getMessage()) . '
         </div>');
}

function guvenli($deger) {
    if (is_bool($deger)) {
        if ($deger) {
            return 'Evet';
        }
        return 'Hayır';
    }
    if ($deger === null) {
        return '';
    }
    return htmlspecialchars((string)$deger, ENT_QUOTES, 'UTF-8');
}

function telefonGecerliMi($telefon) {
    return preg_match('/^0[0-9]{10}$/', $telefon) === 1;
}

function plakaGecerliMi($plaka) {
    return preg_match('/^(0[1-9]|[1-7][0-9]|8[01])\s[A-Z]{1,4}\s[0-9]{2,5}$/', $plaka) === 1;
}

function dotGecerliMi($dotKodu) {
    return preg_match('/^(0[1-9]|[1-4][0-9]|5[0-3])[0-9]{2}$/', $dotKodu) === 1;
}

function pdoHataMesaji($istisna) {
    $hataKodu = $istisna->getCode();
    $hataMetni = $istisna->getMessage();

    if ($hataKodu === 'P0001') {
        $parcalar = explode('ERROR:', $hataMetni);
        if (isset($parcalar[1])) {
            $satirlar = explode("\n", trim($parcalar[1]));
            return trim($satirlar[0]);
        }
    }

    if ($hataKodu === '23502') {
        return 'Zorunlu alanlar boş bırakılamaz.';
    }
    if ($hataKodu === '23505') {
        if (stripos($hataMetni, 'plaka') !== false) {
            return 'Bu plaka sistemde zaten kayıtlı.';
        }
        if (stripos($hataMetni, 'eposta') !== false) {
            return 'Bu e-posta adresi başka bir kayıtta kullanılıyor.';
        }
        return 'Bu kayıt sistemde zaten mevcut.';
    }
    if ($hataKodu === '23503') {
        return 'Bu kayıt başka tablolarda kullanıldığı için silinemiyor veya güncellenemiyor.';
    }
    if ($hataKodu === '23514') {
        return 'Girilen değer veritabanı kurallarına uygun değil.';
    }

    return $hataMetni;
}

function turkceBaslik($kolonAdi) {
    $basliklar = [
        'depoID'              => 'No',
        'depoAdi'             => 'Depo',
        'toplamRafKapasitesi' => 'Kapasite',
        'doluTakimSayisi'     => 'Dolu',
        'bosYerSayisi'        => 'Boş',
        'dolulukYuzdesi'      => 'Doluluk',
        'takimID'             => 'No',
        'plaka'               => 'Plaka',
        'musteriAdSoyad'      => 'Müşteri',
        'telefon'             => 'Telefon',
        'markaAdi'            => 'Marka',
        'ebat'                => 'Ebat',
        'mevsimAdi'           => 'Mevsim',
        'disDerinligi'        => 'Diş (mm)',
        'durum'               => 'Durum',
        'rafKodu'             => 'Raf Kodu',
    ];

    if (isset($basliklar[$kolonAdi])) {
        return $basliklar[$kolonAdi];
    }
    return $kolonAdi;
}
