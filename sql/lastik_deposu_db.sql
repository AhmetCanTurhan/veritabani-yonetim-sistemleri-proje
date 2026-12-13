CREATE TABLE "Kisi" (
    "kisiID" SERIAL PRIMARY KEY,
    "ad" VARCHAR(50) NOT NULL,
    "soyad" VARCHAR(50) NOT NULL,
    "telefon" VARCHAR(15) NOT NULL,
    "eposta" VARCHAR(100) UNIQUE,
    "kisiTuru" VARCHAR(20) NOT NULL CHECK ("kisiTuru" IN ('Musteri', 'Personel')),
    "kayitTarih" DATE NOT NULL DEFAULT CURRENT_DATE
);

CREATE TABLE "Musteri" (
    "kisiID" INT PRIMARY KEY REFERENCES "Kisi"("kisiID") ON DELETE CASCADE ON UPDATE CASCADE,
    "musteriTip" VARCHAR(20) NOT NULL CHECK ("musteriTip" IN ('Bireysel', 'Filo')),
    "vergiNo" VARCHAR(20),
    "adres" TEXT NOT NULL,
    CHECK ("musteriTip" = 'Bireysel' OR ("vergiNo" IS NOT NULL AND "vergiNo" <> ''))
);

CREATE TABLE "Personel" (
    "kisiID" INT PRIMARY KEY REFERENCES "Kisi"("kisiID") ON DELETE CASCADE ON UPDATE CASCADE,
    "sicilNo" VARCHAR(20) UNIQUE NOT NULL,
    "gorev" VARCHAR(50) NOT NULL,
    "iseGirisTarih" DATE NOT NULL DEFAULT CURRENT_DATE,
    "maas" NUMERIC(10,2) NOT NULL CHECK ("maas" > 0)
);

CREATE TABLE "LastikMarka" (
    "markaID" SERIAL PRIMARY KEY,
    "markaAdi" VARCHAR(50) UNIQUE NOT NULL,
    "ulke" VARCHAR(50)
);

CREATE TABLE "LastikEbat" (
    "ebatID" SERIAL PRIMARY KEY,
    "genislik" SMALLINT NOT NULL CHECK ("genislik" BETWEEN 125 AND 355),
    "yanak" SMALLINT NOT NULL CHECK ("yanak" BETWEEN 25 AND 85),
    "jantCapi" SMALLINT NOT NULL CHECK ("jantCapi" BETWEEN 12 AND 24),
    UNIQUE ("genislik", "yanak", "jantCapi")
);

CREATE TABLE "LastikMevsim" (
    "mevsimID" SERIAL PRIMARY KEY,
    "mevsimAdi" VARCHAR(20) UNIQUE NOT NULL
);

CREATE TABLE "Arac" (
    "aracID" SERIAL PRIMARY KEY,
    "musteriID" INT NOT NULL REFERENCES "Musteri"("kisiID") ON DELETE CASCADE,
    "plaka" VARCHAR(15) UNIQUE NOT NULL,
    "markaModel" VARCHAR(80) NOT NULL,
    "modelYil" SMALLINT NOT NULL CHECK ("modelYil" BETWEEN 1970 AND 2030),
    "aracTip" VARCHAR(30) NOT NULL
);

CREATE TABLE "LastikTakimi" (
    "takimID" SERIAL PRIMARY KEY,
    "aracID" INT NOT NULL REFERENCES "Arac"("aracID") ON DELETE CASCADE,
    "markaID" INT NOT NULL REFERENCES "LastikMarka"("markaID"),
    "ebatID" INT NOT NULL REFERENCES "LastikEbat"("ebatID"),
    "mevsimID" INT NOT NULL REFERENCES "LastikMevsim"("mevsimID"),
    "dotTarih" CHAR(4) NOT NULL,
    "disDerinligi" NUMERIC(4,2) NOT NULL CHECK ("disDerinligi" >= 0),
    "adet" SMALLINT NOT NULL DEFAULT 4 CHECK ("adet" BETWEEN 1 AND 8),
    "durum" VARCHAR(20) NOT NULL DEFAULT 'Araçta' CHECK ("durum" IN ('Depoda', 'Araçta', 'Hurda'))
);

CREATE TABLE "Depo" (
    "depoID" SERIAL PRIMARY KEY,
    "depoAdi" VARCHAR(80) NOT NULL,
    "adres" TEXT NOT NULL,
    "toplamKapasite" INT NOT NULL CHECK ("toplamKapasite" > 0)
);

CREATE TABLE "Raf" (
    "rafID" SERIAL PRIMARY KEY,
    "depoID" INT NOT NULL REFERENCES "Depo"("depoID") ON DELETE CASCADE,
    "rafKodu" VARCHAR(20) NOT NULL,
    "kapasite" SMALLINT NOT NULL CHECK ("kapasite" > 0),
    "doluMiktar" SMALLINT NOT NULL DEFAULT 0 CHECK ("doluMiktar" >= 0),
    "durum" VARCHAR(20) NOT NULL DEFAULT 'Müsait' CHECK ("durum" IN ('Müsait', 'Dolu', 'Bakımda')),
    UNIQUE ("depoID", "rafKodu")
);

CREATE TABLE "DepolamaKaydi" (
    "kayitID" SERIAL PRIMARY KEY,
    "takimID" INT NOT NULL REFERENCES "LastikTakimi"("takimID") ON DELETE CASCADE,
    "rafID" INT NOT NULL REFERENCES "Raf"("rafID"),
    "personelID" INT NOT NULL REFERENCES "Personel"("kisiID"),
    "girisTarih" DATE NOT NULL DEFAULT CURRENT_DATE,
    "tahminiCikisTarih" DATE NOT NULL,
    "gercekCikisTarih" DATE,
    "aktifMi" BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE "HizmetTuru" (
    "hizmetID" SERIAL PRIMARY KEY,
    "hizmetAdi" VARCHAR(80) UNIQUE NOT NULL,
    "birimUcret" NUMERIC(10,2) NOT NULL CHECK ("birimUcret" >= 0)
);

CREATE TABLE "Fatura" (
    "faturaID" SERIAL PRIMARY KEY,
    "kayitID" INT NOT NULL REFERENCES "DepolamaKaydi"("kayitID") ON DELETE CASCADE,
    "musteriID" INT NOT NULL REFERENCES "Musteri"("kisiID"),
    "faturaTarih" DATE NOT NULL DEFAULT CURRENT_DATE,
    "toplamTutar" NUMERIC(10,2) NOT NULL DEFAULT 0,
    "odemeDurumu" VARCHAR(20) NOT NULL DEFAULT 'Ödenmedi' CHECK ("odemeDurumu" IN ('Ödendi', 'Ödenmedi'))
);

CREATE TABLE "FaturaDetay" (
    "detayID" SERIAL PRIMARY KEY,
    "faturaID" INT NOT NULL REFERENCES "Fatura"("faturaID") ON DELETE CASCADE,
    "hizmetID" INT NOT NULL REFERENCES "HizmetTuru"("hizmetID"),
    "adet" SMALLINT NOT NULL DEFAULT 1 CHECK ("adet" > 0),
    "araToplam" NUMERIC(10,2) NOT NULL DEFAULT 0
);

CREATE TABLE "HareketLog" (
    "logID" SERIAL PRIMARY KEY,
    "tabloAdi" VARCHAR(50) NOT NULL,
    "kayitID" INT NOT NULL,
    "islemTip" VARCHAR(20) NOT NULL,
    "aciklama" TEXT,
    "islemTarih" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE OR REPLACE FUNCTION rafKapasiteKontrol()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    rafKapasitesi SMALLINT;
    rafDoluSayisi SMALLINT;
    rafDurumu VARCHAR(20);
BEGIN
    SELECT "kapasite", "doluMiktar", "durum"
    INTO rafKapasitesi, rafDoluSayisi, rafDurumu
    FROM "Raf"
    WHERE "rafID" = NEW."rafID";

    IF rafDurumu = 'Bakımda' OR rafDoluSayisi >= rafKapasitesi THEN
        RAISE EXCEPTION 'Seçilen raf (No: %) dolu veya bakımda. Yeni lastik yerleştirilemez.', NEW."rafID";
    END IF;

    UPDATE "Raf"
    SET "doluMiktar" = "doluMiktar" + 1,
        "durum" = CASE WHEN ("doluMiktar" + 1) >= "kapasite" THEN 'Dolu' ELSE 'Müsait' END
    WHERE "rafID" = NEW."rafID";

    UPDATE "LastikTakimi"
    SET "durum" = 'Depoda'
    WHERE "takimID" = NEW."takimID";

    RETURN NEW;
END;
$$;

CREATE TRIGGER rafKapasiteKontrol
BEFORE INSERT ON "DepolamaKaydi"
FOR EACH ROW
EXECUTE FUNCTION rafKapasiteKontrol();

CREATE OR REPLACE FUNCTION lastikCikisRafGuncelle()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF OLD."aktifMi" = TRUE AND NEW."aktifMi" = FALSE THEN
        UPDATE "Raf"
        SET "doluMiktar" = CASE WHEN "doluMiktar" > 0 THEN "doluMiktar" - 1 ELSE 0 END,
            "durum" = 'Müsait'
        WHERE "rafID" = NEW."rafID";

        UPDATE "LastikTakimi"
        SET "durum" = 'Araçta'
        WHERE "takimID" = NEW."takimID";

        INSERT INTO "HareketLog" ("tabloAdi", "kayitID", "islemTip", "aciklama")
        VALUES ('Depolama Kaydı', NEW."kayitID", 'Çıkış', 'Lastik takımı (No: ' || NEW."takimID" || ') depodan teslim edildi.');
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER lastikCikisRafGuncelle
AFTER UPDATE OF "aktifMi" ON "DepolamaKaydi"
FOR EACH ROW
EXECUTE FUNCTION lastikCikisRafGuncelle();

CREATE OR REPLACE FUNCTION faturaTutarHesapla()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    hedefFaturaID INT;
    faturaToplami NUMERIC(10,2);
BEGIN
    IF TG_OP = 'DELETE' THEN
        hedefFaturaID := OLD."faturaID";
    ELSE
        hedefFaturaID := NEW."faturaID";
    END IF;

    SELECT SUM(detay."adet" * hizmet."birimUcret")
    INTO faturaToplami
    FROM "FaturaDetay" detay
    JOIN "HizmetTuru" hizmet ON detay."hizmetID" = hizmet."hizmetID"
    WHERE detay."faturaID" = hedefFaturaID;

    IF faturaToplami IS NULL THEN
        faturaToplami := 0;
    END IF;

    UPDATE "Fatura"
    SET "toplamTutar" = faturaToplami
    WHERE "faturaID" = hedefFaturaID;

    RETURN NULL;
END;
$$;

CREATE TRIGGER faturaTutarHesapla
AFTER INSERT OR UPDATE OR DELETE ON "FaturaDetay"
FOR EACH ROW
EXECUTE FUNCTION faturaTutarHesapla();

CREATE OR REPLACE FUNCTION lastikSilmeLogla()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO "HareketLog" ("tabloAdi", "kayitID", "islemTip", "aciklama")
    VALUES (
        'Lastik Takımı',
        OLD."takimID",
        'Silme',
        'Araç No ' || OLD."aracID" || ' için kayıtlı ' || OLD."adet" || ' adet lastik silindi (DOT: ' || OLD."dotTarih" || ').'
    );
    RETURN OLD;
END;
$$;

CREATE TRIGGER lastikSilmeLogla
AFTER DELETE ON "LastikTakimi"
FOR EACH ROW
EXECUTE FUNCTION lastikSilmeLogla();

CREATE OR REPLACE FUNCTION plakayaGoreLastikAra(arananPlaka VARCHAR)
RETURNS TABLE (
    "plaka" VARCHAR,
    "musteriAdSoyad" TEXT,
    "telefon" VARCHAR,
    "markaAdi" VARCHAR,
    "ebat" TEXT,
    "mevsimAdi" VARCHAR,
    "disDerinligi" NUMERIC,
    "durum" VARCHAR,
    "rafKodu" VARCHAR
)
LANGUAGE plpgsql
AS $$
BEGIN
    RETURN QUERY
    SELECT
        arac."plaka",
        (kisi."ad" || ' ' || kisi."soyad")::TEXT AS "musteriAdSoyad",
        kisi."telefon",
        marka."markaAdi",
        (ebat."genislik"::TEXT || '/' || ebat."yanak"::TEXT || ' R' || ebat."jantCapi"::TEXT)::TEXT AS "ebat",
        mevsim."mevsimAdi",
        takim."disDerinligi",
        takim."durum",
        CASE WHEN raf."rafKodu" IS NULL THEN 'Depoda Değil' ELSE raf."rafKodu" END::VARCHAR AS "rafKodu"
    FROM "Arac" arac
    JOIN "Musteri" musteri ON arac."musteriID" = musteri."kisiID"
    JOIN "Kisi" kisi ON musteri."kisiID" = kisi."kisiID"
    JOIN "LastikTakimi" takim ON takim."aracID" = arac."aracID"
    JOIN "LastikMarka" marka ON takim."markaID" = marka."markaID"
    JOIN "LastikEbat" ebat ON takim."ebatID" = ebat."ebatID"
    JOIN "LastikMevsim" mevsim ON takim."mevsimID" = mevsim."mevsimID"
    LEFT JOIN "DepolamaKaydi" kayit ON kayit."takimID" = takim."takimID" AND kayit."aktifMi" = TRUE
    LEFT JOIN "Raf" raf ON kayit."rafID" = raf."rafID"
    WHERE arac."plaka" ILIKE '%' || arananPlaka || '%';
END;
$$;

CREATE OR REPLACE PROCEDURE lastigiDepoyaAl(
    secilenTakimID INT,
    secilenRafID INT,
    sorumluPersonelID INT,
    tahminiCikis DATE
)
LANGUAGE plpgsql
AS $$
DECLARE
    yeniKayitID INT;
    ilgiliMusteriID INT;
    yeniFaturaID INT;
    hizmetUcreti NUMERIC(10,2);
BEGIN
    INSERT INTO "DepolamaKaydi" ("takimID", "rafID", "personelID", "girisTarih", "tahminiCikisTarih", "aktifMi")
    VALUES (secilenTakimID, secilenRafID, sorumluPersonelID, CURRENT_DATE, tahminiCikis, TRUE)
    RETURNING "kayitID" INTO yeniKayitID;

    SELECT arac."musteriID"
    INTO ilgiliMusteriID
    FROM "LastikTakimi" takim
    JOIN "Arac" arac ON takim."aracID" = arac."aracID"
    WHERE takim."takimID" = secilenTakimID;

    INSERT INTO "Fatura" ("kayitID", "musteriID", "faturaTarih", "toplamTutar", "odemeDurumu")
    VALUES (yeniKayitID, ilgiliMusteriID, CURRENT_DATE, 0, 'Ödenmedi')
    RETURNING "faturaID" INTO yeniFaturaID;

    SELECT "birimUcret"
    INTO hizmetUcreti
    FROM "HizmetTuru"
    WHERE "hizmetID" = 1;

    IF hizmetUcreti IS NULL THEN
        hizmetUcreti := 1200.00;
    END IF;

    INSERT INTO "FaturaDetay" ("faturaID", "hizmetID", "adet", "araToplam")
    VALUES (yeniFaturaID, 1, 1, hizmetUcreti);
END;
$$;

CREATE OR REPLACE FUNCTION depoDolulukRaporu()
RETURNS TABLE (
    "depoID" INT,
    "depoAdi" VARCHAR,
    "toplamRafKapasitesi" BIGINT,
    "doluTakimSayisi" BIGINT,
    "bosYerSayisi" BIGINT,
    "dolulukYuzdesi" NUMERIC
)
LANGUAGE plpgsql
AS $$
BEGIN
    RETURN QUERY
    SELECT
        depo."depoID",
        depo."depoAdi",
        CASE WHEN SUM(raf."kapasite") IS NULL THEN 0 ELSE SUM(raf."kapasite") END::BIGINT AS "toplamRafKapasitesi",
        CASE WHEN SUM(raf."doluMiktar") IS NULL THEN 0 ELSE SUM(raf."doluMiktar") END::BIGINT AS "doluTakimSayisi",
        CASE WHEN SUM(raf."kapasite" - raf."doluMiktar") IS NULL THEN 0 ELSE SUM(raf."kapasite" - raf."doluMiktar") END::BIGINT AS "bosYerSayisi",
        CASE
            WHEN SUM(raf."kapasite") IS NULL OR SUM(raf."kapasite") = 0 THEN 0::NUMERIC
            ELSE ROUND((SUM(raf."doluMiktar")::NUMERIC / SUM(raf."kapasite")::NUMERIC) * 100, 2)
        END AS "dolulukYuzdesi"
    FROM "Depo" depo
    LEFT JOIN "Raf" raf ON depo."depoID" = raf."depoID"
    GROUP BY depo."depoID", depo."depoAdi"
    ORDER BY depo."depoID";
END;
$$;

CREATE OR REPLACE FUNCTION riskliLastikleriGetir(sinirDerinlik NUMERIC DEFAULT 3.0)
RETURNS TABLE (
    "takimID" INT,
    "plaka" VARCHAR,
    "musteriAdSoyad" TEXT,
    "telefon" VARCHAR,
    "markaAdi" VARCHAR,
    "disDerinligi" NUMERIC,
    "durum" VARCHAR
)
LANGUAGE plpgsql
AS $$
BEGIN
    RETURN QUERY
    SELECT
        takim."takimID",
        arac."plaka",
        (kisi."ad" || ' ' || kisi."soyad")::TEXT AS "musteriAdSoyad",
        kisi."telefon",
        marka."markaAdi",
        takim."disDerinligi",
        takim."durum"
    FROM "LastikTakimi" takim
    JOIN "Arac" arac ON takim."aracID" = arac."aracID"
    JOIN "Musteri" musteri ON arac."musteriID" = musteri."kisiID"
    JOIN "Kisi" kisi ON musteri."kisiID" = kisi."kisiID"
    JOIN "LastikMarka" marka ON takim."markaID" = marka."markaID"
    WHERE takim."disDerinligi" < sinirDerinlik
    ORDER BY takim."disDerinligi" ASC;
END;
$$;

INSERT INTO "Kisi" ("ad", "soyad", "telefon", "eposta", "kisiTuru", "kayitTarih") VALUES ('Emre', 'Çelik', '05354445566', 'emre.celik@lastikdepo.com', 'Personel', '2025-03-01'),('Burak', 'Arslan', '05365556677', 'burak.arslan@lastikdepo.com', 'Personel', '2025-06-15');

INSERT INTO "Personel" ("kisiID", "sicilNo", "gorev", "iseGirisTarih", "maas") VALUES (1, 'PRS-001', 'Depo Sorumlusu', '2025-03-01', 34000.00),(2, 'PRS-002', 'Lastik Teknisyeni', '2025-06-15', 29500.00);

INSERT INTO "LastikMarka" ("markaAdi", "ulke") VALUES ('Michelin', 'Fransa'),('Bridgestone', 'Japonya'),('Continental', 'Almanya'),('Lassa', 'Türkiye');

INSERT INTO "LastikEbat" ("genislik", "yanak", "jantCapi") VALUES (205, 55, 16),(225, 45, 17),(195, 65, 15),(235, 55, 18);

INSERT INTO "LastikMevsim" ("mevsimAdi") VALUES ('Yaz'),('Kış'),('4 Mevsim');

INSERT INTO "Depo" ("depoAdi", "adres", "toplamKapasite") VALUES ('Serdivan Merkez Depo', 'Kemalpaşa Mah. Serdivan/Sakarya', 200),('Erenler Ek Depo', 'Erenler Sanayi Mah. Sakarya', 150);

INSERT INTO "Raf" ("depoID", "rafKodu", "kapasite", "doluMiktar", "durum") VALUES (1, 'A-01', 10, 0, 'Müsait'),(1, 'A-02', 10, 0, 'Müsait'),(1, 'B-01', 8, 0, 'Müsait'),(2, 'C-01', 12, 0, 'Müsait');

INSERT INTO "HizmetTuru" ("hizmetAdi", "birimUcret") VALUES ('Sezonluk Lastik Saklama (6 Ay)', 1200.00),('4 Lastik Sökme-Takma', 600.00),('Balans Ayarı', 350.00),('Jant Yıkama ve Koruma', 250.00);