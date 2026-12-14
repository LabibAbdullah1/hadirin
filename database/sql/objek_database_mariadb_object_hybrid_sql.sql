-- ============================================================================
-- PROYEK 7 (VERSI HYBRID TERBAIK): OBJEK DATABASE MARIADB (03_objek.sql)
-- Objek: 4 VIEW, 2 FUNCTION, 5 STORED PROCEDURE (termasuk Demo Sidang Lambat),
--        7 TRIGGER, 1 EVENT, 3 USER & GRANT
-- ============================================================================

-- Target database dipilih oleh skrip/client saat impor (tanpa hardcode USE).

-- ============================================================================
-- BAGIAN 1: 4 VIEW (MASKING DATA SENSITIF & ISOLASI DATA GAJI - AB-8)
-- ============================================================================

CREATE OR REPLACE VIEW vw_karyawan_publik AS
SELECT
    k.karyawan_id,
    k.nik_karyawan,
    CONCAT(LEFT(k.no_ktp, 4), '********', RIGHT(k.no_ktp, 4)) AS no_ktp_masked,
    CONCAT('****-****-', RIGHT(k.no_rekening, 4)) AS no_rekening_masked,
    k.nama_lengkap,
    k.jenis_kelamin,
    k.email_kantor,
    CONCAT(LEFT(k.no_hp, 4), '****', RIGHT(k.no_hp, 3)) AS no_hp_masked,
    u.kode_unit,
    u.nama_unit,
    u.tingkat AS tingkat_unit,
    j.nama_jabatan,
    j.level_jabatan,
    k.tanggal_masuk,
    k.status_karyawan
FROM karyawan k
JOIN unit_organisasi u ON k.unit_id = u.unit_id
JOIN jabatan j ON k.jabatan_id = j.jabatan_id;

CREATE OR REPLACE VIEW vw_rekap_absensi_harian AS
SELECT
    js.jadwal_id,
    js.tanggal_kerja,
    DATE_FORMAT(js.tanggal_kerja, '%Y-%m') AS periode_bulan,
    k.karyawan_id,
    k.nik_karyawan,
    k.nama_lengkap,
    u.unit_id,
    u.nama_unit,
    ms.kode_shift,
    ms.nama_shift,
    ms.lintas_hari,
    js.waktu_mulai_rencana,
    js.waktu_selesai_rencana,
    a.waktu_scan_masuk,
    a.waktu_scan_pulang,
    COALESCE(a.menit_terlambat, 0) AS menit_terlambat,
    COALESCE(a.menit_lembur, 0) AS menit_lembur,
    js.status_kehadiran
FROM jadwal_shift js
JOIN karyawan k ON js.karyawan_id = k.karyawan_id
JOIN unit_organisasi u ON k.unit_id = u.unit_id
JOIN master_shift ms ON js.shift_id = ms.shift_id
LEFT JOIN absensi a ON js.jadwal_id = a.jadwal_id;

CREATE OR REPLACE VIEW vw_status_cuti_karyawan AS
SELECT
    sc.saldo_cuti_id,
    sc.tahun,
    k.karyawan_id,
    k.nik_karyawan,
    k.nama_lengkap,
    u.nama_unit,
    j.nama_jabatan,
    sc.kuota_awal,
    sc.kuota_terpakai,
    sc.sisa_kuota
FROM saldo_cuti sc
JOIN karyawan k ON sc.karyawan_id = k.karyawan_id
JOIN unit_organisasi u ON k.unit_id = u.unit_id
JOIN jabatan j ON k.jabatan_id = j.jabatan_id;

CREATE OR REPLACE VIEW vw_rekap_gaji_unit AS
SELECT
    pg.periode_id,
    pg.kode_periode,
    pg.status_periode,
    u.unit_id,
    u.parent_id,
    u.kode_unit,
    u.nama_unit,
    u.tingkat,
    COUNT(sg.slip_id) AS jumlah_karyawan_digaji,
    SUM(sg.penghasilan_bruto) AS total_bruto,
    SUM(sg.pph21_bulanan) AS total_pph21,
    SUM(sg.gaji_bersih) AS total_gaji_bersih
FROM periode_gaji pg
JOIN slip_gaji sg ON pg.periode_id = sg.periode_id
JOIN karyawan k ON sg.karyawan_id = k.karyawan_id
JOIN unit_organisasi u ON k.unit_id = u.unit_id
GROUP BY pg.periode_id, pg.kode_periode, pg.status_periode,
         u.unit_id, u.parent_id, u.kode_unit, u.nama_unit, u.tingkat;

-- ============================================================================
-- BAGIAN 2: 2 FUNCTION (DATA-DRIVEN PPH 21 & KALKULASI KETERLAMBATAN)
-- ============================================================================

DELIMITER $$

-- FUNCTION 1: Hitung PPh 21 Bulanan berbasis tabel master_ptkp & tarif_pph21
CREATE FUNCTION fn_hitung_pph21_bulanan(
    p_bruto_bulanan DECIMAL(15,2),
    p_kode_ptkp VARCHAR(10)
) RETURNS DECIMAL(15,2)
READS SQL DATA
BEGIN
    DECLARE v_bruto_tahunan DECIMAL(18,2);
    DECLARE v_biaya_jabatan DECIMAL(18,2);
    DECLARE v_neto_tahunan DECIMAL(18,2);
    DECLARE v_ptkp DECIMAL(18,2) DEFAULT 54000000.00;
    DECLARE v_pkp DECIMAL(18,2);
    DECLARE v_pph_tahunan DECIMAL(18,2) DEFAULT 0.00;

    SELECT nilai_tahunan INTO v_ptkp
    FROM master_ptkp
    WHERE kode_ptkp = p_kode_ptkp;

    SET v_bruto_tahunan = p_bruto_bulanan * 12;
    SET v_biaya_jabatan = LEAST(v_bruto_tahunan * 0.05, 6000000.00);
    SET v_neto_tahunan = GREATEST(v_bruto_tahunan - v_biaya_jabatan, 0);
    SET v_pkp = FLOOR(GREATEST(v_neto_tahunan - COALESCE(v_ptkp, 54000000.00), 0) / 1000) * 1000;

    SELECT COALESCE(
        SUM((LEAST(v_pkp, COALESCE(batas_atas, v_pkp)) - batas_bawah) * (tarif_persen / 100)),
        0.00
    ) INTO v_pph_tahunan
    FROM tarif_pph21
    WHERE v_pkp > batas_bawah;

    RETURN ROUND(v_pph_tahunan / 12, 2);
END$$

-- FUNCTION 1B: Hitung PPh 21 TER Bulanan (PP 58/2023 untuk Jan-Nov, Progresif Des)
CREATE FUNCTION fn_hitung_pph21_ter_bulanan(
    p_bruto_bulanan DECIMAL(15,2),
    p_kode_ptkp VARCHAR(10),
    p_bulan TINYINT UNSIGNED
) RETURNS DECIMAL(15,2)
READS SQL DATA
BEGIN
    DECLARE v_kat CHAR(1) DEFAULT 'A';
    DECLARE v_tarif_ter DECIMAL(5,2) DEFAULT 0.00;

    IF p_bulan = 12 THEN
        RETURN fn_hitung_pph21_bulanan(p_bruto_bulanan, p_kode_ptkp);
    END IF;

    SELECT COALESCE(kategori_ter, 'A') INTO v_kat
    FROM master_ptkp
    WHERE kode_ptkp = p_kode_ptkp;

    SELECT COALESCE(tarif_persen, 0.00) INTO v_tarif_ter
    FROM master_ter_pph21
    WHERE kategori_ter = v_kat
      AND p_bruto_bulanan >= batas_bawah
      AND (batas_atas IS NULL OR p_bruto_bulanan <= batas_atas)
    ORDER BY batas_bawah DESC
    LIMIT 1;

    RETURN ROUND(p_bruto_bulanan * (v_tarif_ter / 100), 2);
END$$

-- FUNCTION 2: Hitung Selisih Menit Keterlambatan Shift (Mendukung Shift Lintas Hari)
CREATE FUNCTION fn_hitung_menit_terlambat(
    p_waktu_mulai_rencana DATETIME,
    p_waktu_scan_masuk DATETIME
) RETURNS INT UNSIGNED
DETERMINISTIC
BEGIN
    IF p_waktu_scan_masuk <= p_waktu_mulai_rencana THEN
        RETURN 0;
    END IF;
    RETURN TIMESTAMPDIFF(MINUTE, p_waktu_mulai_rencana, p_waktu_scan_masuk);
END$$

-- ============================================================================
-- BAGIAN 3: 5 STORED PROCEDURE (OPERASIONAL + DEMO KONKURENSI SIDANG)
-- ============================================================================

-- SP 1: Catat Absensi Masuk (Mendukung Shift Malam Lintas Hari & Validasi Jendela)
CREATE PROCEDURE sp_catat_absensi_masuk(
    IN p_karyawan_id INT UNSIGNED,
    IN p_waktu_scan DATETIME,
    IN p_metode ENUM('MESIN_FINGERPRINT', 'FACE_RECOGNITION', 'KOREKSI_HR', 'QR_CODE')
)
BEGIN
    DECLARE v_jadwal_id BIGINT UNSIGNED;
    DECLARE v_mulai DATETIME;
    DECLARE v_selesai DATETIME;
    DECLARE v_status_jadwal VARCHAR(20);
    DECLARE v_tol_sebelum INT;
    DECLARE v_batas_sesudah INT;
    DECLARE v_menit_telat INT UNSIGNED;
    DECLARE v_status_baru VARCHAR(20);

    SELECT
        js.jadwal_id, js.waktu_mulai_rencana, js.waktu_selesai_rencana,
        js.status_kehadiran, ms.toleransi_masuk_sebelum_menit, ms.batas_scan_masuk_sesudah_menit
    INTO
        v_jadwal_id, v_mulai, v_selesai, v_status_jadwal, v_tol_sebelum, v_batas_sesudah
    FROM jadwal_shift js
    JOIN master_shift ms ON js.shift_id = ms.shift_id
    WHERE js.karyawan_id = p_karyawan_id
      AND p_waktu_scan BETWEEN DATE_SUB(js.waktu_mulai_rencana, INTERVAL 6 HOUR)
                           AND DATE_ADD(js.waktu_selesai_rencana, INTERVAL 2 HOUR)
    ORDER BY ABS(TIMESTAMPDIFF(MINUTE, js.waktu_mulai_rencana, p_waktu_scan)) ASC
    LIMIT 1;

    IF v_jadwal_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Tidak ditemukan jadwal shift aktif untuk waktu scan tersebut.';
    END IF;

    IF v_status_jadwal IN ('CUTI', 'LIBUR') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Karyawan sedang berstatus CUTI atau LIBUR pada jadwal ini.';
    END IF;

    IF p_waktu_scan < DATE_SUB(v_mulai, INTERVAL v_tol_sebelum MINUTE) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Scan masuk terlalu dini di luar jendela toleransi shift.';
    END IF;

    IF p_waktu_scan > DATE_ADD(v_mulai, INTERVAL v_batas_sesudah MINUTE) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Scan masuk melewati batas maksimal keterlambatan shift.';
    END IF;

    IF EXISTS (SELECT 1 FROM absensi WHERE jadwal_id = v_jadwal_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Karyawan sudah melakukan scan masuk untuk jadwal shift ini.';
    END IF;

    SET v_menit_telat = fn_hitung_menit_terlambat(v_mulai, p_waktu_scan);
    SET v_status_baru = IF(v_menit_telat > 0, 'TERLAMBAT', 'HADIR');

    START TRANSACTION;
        INSERT INTO absensi (jadwal_id, karyawan_id, waktu_scan_masuk, menit_terlambat, metode_scan)
        VALUES (v_jadwal_id, p_karyawan_id, p_waktu_scan, v_menit_telat, p_metode);

        UPDATE jadwal_shift
        SET status_kehadiran = v_status_baru
        WHERE jadwal_id = v_jadwal_id;
    COMMIT;
END$$

-- SP 2: Catat Absensi Pulang
CREATE PROCEDURE sp_catat_absensi_pulang(
    IN p_karyawan_id INT UNSIGNED,
    IN p_waktu_scan_pulang DATETIME
)
BEGIN
    DECLARE v_absensi_id BIGINT UNSIGNED;
    DECLARE v_selesai DATETIME;
    DECLARE v_scan_masuk DATETIME;
    DECLARE v_batas_pulang INT;
    DECLARE v_pulang_cepat INT UNSIGNED DEFAULT 0;
    DECLARE v_lembur INT UNSIGNED DEFAULT 0;

    SELECT
        a.absensi_id, a.waktu_scan_masuk, js.waktu_selesai_rencana, ms.batas_scan_pulang_sesudah_menit
    INTO
        v_absensi_id, v_scan_masuk, v_selesai, v_batas_pulang
    FROM absensi a
    JOIN jadwal_shift js ON a.jadwal_id = js.jadwal_id
    JOIN master_shift ms ON js.shift_id = ms.shift_id
    WHERE a.karyawan_id = p_karyawan_id
      AND a.waktu_scan_pulang IS NULL
    ORDER BY a.waktu_scan_masuk DESC
    LIMIT 1;

    IF v_absensi_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Tidak ada data scan masuk yang belum memiliki scan pulang.';
    END IF;

    IF p_waktu_scan_pulang <= v_scan_masuk THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Waktu scan pulang harus lebih besar dari waktu scan masuk.';
    END IF;

    IF p_waktu_scan_pulang > DATE_ADD(v_selesai, INTERVAL v_batas_pulang MINUTE) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Waktu scan pulang terlalu jauh melewati batas akhir shift.';
    END IF;

    IF p_waktu_scan_pulang < v_selesai THEN
        SET v_pulang_cepat = TIMESTAMPDIFF(MINUTE, p_waktu_scan_pulang, v_selesai);
    ELSEIF p_waktu_scan_pulang > DATE_ADD(v_selesai, INTERVAL 30 MINUTE) THEN
        SET v_lembur = TIMESTAMPDIFF(MINUTE, v_selesai, p_waktu_scan_pulang);
    END IF;

    UPDATE absensi
    SET waktu_scan_pulang = p_waktu_scan_pulang,
        menit_pulang_cepat = v_pulang_cepat,
        menit_lembur = v_lembur
    WHERE absensi_id = v_absensi_id;
END$$

-- SP 3: Persetujuan Cuti (Transaksi Atomik Multi-Tabel)
CREATE PROCEDURE sp_persetujuan_cuti(
    IN p_cuti_id BIGINT UNSIGNED,
    IN p_approver_id INT UNSIGNED,
    IN p_keputusan ENUM('DISETUJUI', 'DITOLAK')
)
BEGIN
    DECLARE v_karyawan_id INT UNSIGNED;
    DECLARE v_tgl_mulai DATE;
    DECLARE v_tgl_selesai DATE;
    DECLARE v_jumlah_hari TINYINT UNSIGNED;
    DECLARE v_status_saat_ini VARCHAR(20);
    DECLARE v_potong_saldo TINYINT(1);
    DECLARE v_sisa_kuota TINYINT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
        SELECT pc.karyawan_id, pc.tanggal_mulai, pc.tanggal_selesai,
               pc.jumlah_hari, pc.status_pengajuan, jc.potong_saldo_tahunan
        INTO v_karyawan_id, v_tgl_mulai, v_tgl_selesai,
             v_jumlah_hari, v_status_saat_ini, v_potong_saldo
        FROM pengajuan_cuti pc
        JOIN jenis_cuti jc ON pc.jenis_cuti_id = jc.jenis_cuti_id
        WHERE pc.cuti_id = p_cuti_id
        FOR UPDATE;

        IF v_karyawan_id IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Data pengajuan cuti tidak ditemukan.';
        END IF;

        IF v_status_saat_ini <> 'MENUNGGU' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengajuan cuti sudah diproses sebelumnya.';
        END IF;

        IF p_keputusan = 'DISETUJUI' THEN
            IF v_potong_saldo = 1 THEN
                SELECT sisa_kuota INTO v_sisa_kuota
                FROM saldo_cuti
                WHERE karyawan_id = v_karyawan_id AND tahun = YEAR(v_tgl_mulai)
                FOR UPDATE;

                IF v_sisa_kuota IS NULL OR v_sisa_kuota < v_jumlah_hari THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Saldo cuti tahunan tidak mencukupi saat persetujuan.';
                END IF;

                UPDATE saldo_cuti
                SET kuota_terpakai = kuota_terpakai + v_jumlah_hari,
                    sisa_kuota = sisa_kuota - v_jumlah_hari
                WHERE karyawan_id = v_karyawan_id AND tahun = YEAR(v_tgl_mulai);
            END IF;

            UPDATE jadwal_shift
            SET status_kehadiran = 'CUTI'
            WHERE karyawan_id = v_karyawan_id
              AND tanggal_kerja BETWEEN v_tgl_mulai AND v_tgl_selesai
              AND status_kehadiran = 'TERJADWAL';
        END IF;

        UPDATE pengajuan_cuti
        SET status_pengajuan = p_keputusan,
            disetujui_oleh = p_approver_id,
            waktu_persetujuan = NOW()
        WHERE cuti_id = p_cuti_id;
    COMMIT;
END$$

-- SP 4: Proses Penggajian Bulanan All-or-Nothing + Locking (Aturan Bisnis 6)
CREATE PROCEDURE sp_proses_penggajian_periode(
    IN p_kode_periode CHAR(7),
    IN p_user_id INT UNSIGNED
)
BEGIN
    CALL sp_proses_penggajian_core(p_kode_periode, p_user_id, 0);
END$$

-- SP 5: Prosedur Inti & Demo Konkurensi 2 Terminal Sidang (DO SLEEP)
CREATE PROCEDURE sp_proses_penggajian_core(
    IN p_kode_periode CHAR(7),
    IN p_user_id INT UNSIGNED,
    IN p_jeda_detik INT
)
BEGIN
    DECLARE v_periode_id INT UNSIGNED;
    DECLARE v_tgl_awal DATE;
    DECLARE v_tgl_akhir DATE;
    DECLARE v_status_periode VARCHAR(20);
    DECLARE v_bulan TINYINT UNSIGNED;
    DECLARE v_total_karyawan INT UNSIGNED DEFAULT 0;
    DECLARE v_total_bersih DECIMAL(18,2) DEFAULT 0.00;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
        SELECT periode_id, tanggal_awal, tanggal_akhir, status_periode
        INTO v_periode_id, v_tgl_awal, v_tgl_akhir, v_status_periode
        FROM periode_gaji
        WHERE kode_periode = p_kode_periode
        FOR UPDATE;

        IF v_periode_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'GAGAL: Kode periode penggajian tidak ditemukan.';
        END IF;

        IF v_status_periode = 'FINAL' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'DITOLAK: Periode penggajian sudah berstatus FINAL dan tidak dapat diproses ulang atau diubah.';
        END IF;

        SET v_bulan = MONTH(v_tgl_awal);

        UPDATE periode_gaji
        SET status_periode = 'PROSES', diproses_oleh = p_user_id
        WHERE periode_id = v_periode_id;

        -- Jeda simulasi untuk demonstrasi konkurensi 2 terminal di depan dosen
        IF p_jeda_detik > 0 THEN
            DO SLEEP(p_jeda_detik);
        END IF;

        DELETE FROM slip_gaji WHERE periode_id = v_periode_id;

        INSERT INTO slip_gaji (
            periode_id, karyawan_id, gaji_pokok_snapshot, total_tunjangan, total_lembur,
            penghasilan_bruto, potongan_absensi, potongan_lain, pph21_bulanan, gaji_bersih,
            hari_hadir, hari_terlambat, hari_cuti, hari_alpha
        )
        SELECT
            v_periode_id,
            k.karyawan_id,
            k.gaji_pokok,
            (j.tunjangan_jabatan + COALESCE(rekap.total_tunj_shift, 0)) AS total_tunjangan,
            ROUND(COALESCE(rekap.faktor_jam_lembur, 0) * (k.gaji_pokok / 173), 2) AS total_lembur,
            (
                k.gaji_pokok + j.tunjangan_jabatan + COALESCE(rekap.total_tunj_shift, 0) +
                ROUND(COALESCE(rekap.faktor_jam_lembur, 0) * (k.gaji_pokok / 173), 2)
            ) AS penghasilan_bruto,
            ROUND(
                (COALESCE(rekap.jml_alpha, 0) * (k.gaji_pokok / 22)) +
                ((COALESCE(rekap.total_menit_telat, 0) + COALESCE(rekap.total_menit_pulang_cepat, 0)) * (k.gaji_pokok / 10380)),
                2
            ) AS potongan_absensi,
            (
                ROUND(k.gaji_pokok * 0.02, 2) +
                ROUND(LEAST(k.gaji_pokok, 10042300.00) * 0.01, 2) +
                ROUND(LEAST(k.gaji_pokok, 12000000.00) * 0.01, 2)
            ) AS potongan_lain,
            fn_hitung_pph21_ter_bulanan(
                (
                    k.gaji_pokok + j.tunjangan_jabatan + COALESCE(rekap.total_tunj_shift, 0) +
                    ROUND(COALESCE(rekap.faktor_jam_lembur, 0) * (k.gaji_pokok / 173), 2)
                ),
                k.kode_ptkp,
                v_bulan
            ) AS pph21_bulanan,
            0.00,
            COALESCE(rekap.jml_hadir, 0),
            COALESCE(rekap.jml_terlambat, 0),
            COALESCE(rekap.jml_cuti, 0),
            COALESCE(rekap.jml_alpha, 0)
        FROM karyawan k
        JOIN jabatan j ON k.jabatan_id = j.jabatan_id
        LEFT JOIN (
            SELECT
                js.karyawan_id,
                SUM(CASE WHEN js.status_kehadiran = 'HADIR' THEN 1 ELSE 0 END) AS jml_hadir,
                SUM(CASE WHEN js.status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS jml_terlambat,
                SUM(CASE WHEN js.status_kehadiran = 'CUTI' THEN 1 ELSE 0 END) AS jml_cuti,
                SUM(CASE WHEN js.status_kehadiran = 'ALPHA' THEN 1 ELSE 0 END) AS jml_alpha,
                SUM(CASE WHEN js.status_kehadiran IN ('HADIR', 'TERLAMBAT') THEN ms.tunjangan_shift ELSE 0 END) AS total_tunj_shift,
                SUM(COALESCE(a.menit_terlambat, 0)) AS total_menit_telat,
                SUM(COALESCE(a.menit_pulang_cepat, 0)) AS total_menit_pulang_cepat,
                SUM(
                    CASE
                        WHEN COALESCE(a.menit_lembur, 0) <= 0 THEN 0
                        WHEN a.menit_lembur <= 60 THEN (a.menit_lembur / 60) * 1.5
                        ELSE 1.5 + ((a.menit_lembur - 60) / 60) * 2.0
                    END
                ) AS faktor_jam_lembur
            FROM jadwal_shift js
            JOIN master_shift ms ON js.shift_id = ms.shift_id
            LEFT JOIN absensi a ON js.jadwal_id = a.jadwal_id
            WHERE js.tanggal_kerja BETWEEN v_tgl_awal AND v_tgl_akhir
            GROUP BY js.karyawan_id
        ) rekap ON k.karyawan_id = rekap.karyawan_id
        WHERE k.status_karyawan = 'AKTIF'
          AND k.tanggal_masuk <= v_tgl_akhir;

        UPDATE slip_gaji
        SET gaji_bersih = GREATEST(
            penghasilan_bruto - potongan_absensi - potongan_lain - pph21_bulanan,
            0.00
        )
        WHERE periode_id = v_periode_id;

        INSERT INTO slip_gaji_detail (slip_id, komponen_id, nominal, keterangan)
        SELECT sg.slip_id, kg.komponen_id,
            CASE kg.kode_komponen
                WHEN 'GAPOK' THEN sg.gaji_pokok_snapshot
                WHEN 'TUNJ_JAB' THEN j.tunjangan_jabatan
                WHEN 'TUNJ_SHIFT' THEN GREATEST(sg.total_tunjangan - j.tunjangan_jabatan, 0)
                WHEN 'LEMBUR' THEN sg.total_lembur
                WHEN 'POT_ABSEN' THEN sg.potongan_absensi
                WHEN 'POT_JHT' THEN ROUND(sg.gaji_pokok_snapshot * 0.02, 2)
                WHEN 'POT_JP' THEN ROUND(LEAST(sg.gaji_pokok_snapshot, 10042300.00) * 0.01, 2)
                WHEN 'POT_BPJS_KES' THEN ROUND(LEAST(sg.gaji_pokok_snapshot, 12000000.00) * 0.01, 2)
                WHEN 'PPH21' THEN sg.pph21_bulanan
            END,
            CONCAT('Otomatis periode ', p_kode_periode)
        FROM slip_gaji sg
        JOIN karyawan k ON sg.karyawan_id = k.karyawan_id
        JOIN jabatan j ON k.jabatan_id = j.jabatan_id
        CROSS JOIN komponen_gaji kg
        WHERE sg.periode_id = v_periode_id
          AND kg.kode_komponen IN ('GAPOK', 'TUNJ_JAB', 'TUNJ_SHIFT', 'LEMBUR', 'POT_ABSEN', 'POT_JHT', 'POT_JP', 'POT_BPJS_KES', 'PPH21');

        SELECT COUNT(*), COALESCE(SUM(gaji_bersih), 0.00)
        INTO v_total_karyawan, v_total_bersih
        FROM slip_gaji
        WHERE periode_id = v_periode_id;

        UPDATE periode_gaji
        SET status_periode = 'FINAL',
            diproses_oleh = p_user_id,
            waktu_finalisasi = NOW(),
            total_karyawan = v_total_karyawan,
            total_gaji_bersih = v_total_bersih
        WHERE periode_id = v_periode_id;

        INSERT INTO log_aktivitas_hris (tahun_log, waktu_log, nama_tabel, aksi, record_id, user_db, keterangan)
        VALUES (
            YEAR(NOW()), NOW(), 'periode_gaji', 'PROSES_GAJI', CAST(v_periode_id AS CHAR),
            CURRENT_USER(), CONCAT('Finalisasi gaji periode ', p_kode_periode, ' untuk ', v_total_karyawan, ' karyawan.')
        );
    COMMIT;
END$$

-- ============================================================================
-- BAGIAN 4: 7 TRIGGER VALIDASI ATURAN BISNIS, IMMUTABILITY & AUDIT LOG
-- ============================================================================

CREATE TRIGGER trg_unit_organisasi_hierarki
BEFORE INSERT ON unit_organisasi
FOR EACH ROW
BEGIN
    DECLARE v_parent_tingkat VARCHAR(20);

    IF NEW.tingkat = 'DIREKTORAT' AND NEW.parent_id IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Tingkat DIREKTORAT tidak boleh memiliki induk (parent_id harus NULL).';
    END IF;

    IF NEW.tingkat <> 'DIREKTORAT' THEN
        IF NEW.parent_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'DITOLAK: Unit di bawah DIREKTORAT wajib memiliki induk (parent_id).';
        END IF;

        SELECT tingkat INTO v_parent_tingkat
        FROM unit_organisasi
        WHERE unit_id = NEW.parent_id;

        IF (NEW.tingkat = 'DIVISI' AND v_parent_tingkat <> 'DIREKTORAT') OR
           (NEW.tingkat = 'DEPARTEMEN' AND v_parent_tingkat <> 'DIVISI') OR
           (NEW.tingkat = 'SEKSI' AND v_parent_tingkat <> 'DEPARTEMEN') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'DITOLAK: Urutan hierarki organisasi harus Direktorat -> Divisi -> Departemen -> Seksi.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_unit_organisasi_hierarki_upd
BEFORE UPDATE ON unit_organisasi
FOR EACH ROW
BEGIN
    DECLARE v_parent_tingkat VARCHAR(20);

    IF NEW.parent_id = NEW.unit_id THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Unit tidak boleh menjadi induk bagi dirinya sendiri.';
    END IF;

    IF NEW.tingkat = 'DIREKTORAT' AND NEW.parent_id IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Tingkat DIREKTORAT tidak boleh memiliki induk (parent_id harus NULL).';
    END IF;

    IF NEW.tingkat <> 'DIREKTORAT' THEN
        IF NEW.parent_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'DITOLAK: Unit di bawah DIREKTORAT wajib memiliki induk (parent_id).';
        END IF;

        SELECT tingkat INTO v_parent_tingkat
        FROM unit_organisasi
        WHERE unit_id = NEW.parent_id;

        IF (NEW.tingkat = 'DIVISI' AND v_parent_tingkat <> 'DIREKTORAT') OR
           (NEW.tingkat = 'DEPARTEMEN' AND v_parent_tingkat <> 'DIVISI') OR
           (NEW.tingkat = 'SEKSI' AND v_parent_tingkat <> 'DEPARTEMEN') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'DITOLAK: Urutan hierarki organisasi harus Direktorat -> Divisi -> Departemen -> Seksi.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_karyawan_validasi_gaji_ins
BEFORE INSERT ON karyawan
FOR EACH ROW
BEGIN
    DECLARE v_min DECIMAL(15,2);
    DECLARE v_max DECIMAL(15,2);

    SELECT gaji_min, gaji_max INTO v_min, v_max
    FROM jabatan
    WHERE jabatan_id = NEW.jabatan_id;

    IF NEW.gaji_pokok < v_min OR NEW.gaji_pokok > v_max THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Gaji pokok karyawan berada di luar rentang gaji jabatan yang ditetapkan.';
    END IF;
END$$

CREATE TRIGGER trg_karyawan_validasi_gaji_upd
BEFORE UPDATE ON karyawan
FOR EACH ROW
BEGIN
    DECLARE v_min DECIMAL(15,2);
    DECLARE v_max DECIMAL(15,2);

    SELECT gaji_min, gaji_max INTO v_min, v_max
    FROM jabatan
    WHERE jabatan_id = NEW.jabatan_id;

    IF NEW.gaji_pokok < v_min OR NEW.gaji_pokok > v_max THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Perubahan gaji pokok di luar rentang gaji jabatan.';
    END IF;
END$$

CREATE TRIGGER trg_pengajuan_cuti_validasi
BEFORE INSERT ON pengajuan_cuti
FOR EACH ROW
BEGIN
    DECLARE v_potong TINYINT(1);
    DECLARE v_sisa TINYINT UNSIGNED;
    DECLARE v_bentrok INT DEFAULT 0;

    SELECT potong_saldo_tahunan INTO v_potong
    FROM jenis_cuti
    WHERE jenis_cuti_id = NEW.jenis_cuti_id;

    IF v_potong = 1 THEN
        SELECT sisa_kuota INTO v_sisa
        FROM saldo_cuti
        WHERE karyawan_id = NEW.karyawan_id
          AND tahun = YEAR(NEW.tanggal_mulai);

        IF v_sisa IS NULL OR NEW.jumlah_hari > v_sisa THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'DITOLAK: Pengajuan cuti melebihi sisa saldo cuti tahunan karyawan.';
        END IF;
    END IF;

    SELECT COUNT(*) INTO v_bentrok
    FROM pengajuan_cuti
    WHERE karyawan_id = NEW.karyawan_id
      AND status_pengajuan IN ('MENUNGGU', 'DISETUJUI')
      AND NEW.tanggal_mulai <= tanggal_selesai
      AND NEW.tanggal_selesai >= tanggal_mulai;

    IF v_bentrok > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Rentang tanggal cuti tumpang tindih dengan pengajuan cuti lain yang aktif.';
    END IF;
END$$

CREATE TRIGGER trg_slip_gaji_proteksi_final_upd
BEFORE UPDATE ON slip_gaji
FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(20);
    SELECT status_periode INTO v_status FROM periode_gaji WHERE periode_id = OLD.periode_id;
    IF v_status = 'FINAL' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Slip gaji pada periode FINAL tidak dapat diubah.';
    END IF;
END$$

CREATE TRIGGER trg_slip_gaji_proteksi_final_del
BEFORE DELETE ON slip_gaji
FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(20);
    SELECT status_periode INTO v_status FROM periode_gaji WHERE periode_id = OLD.periode_id;
    IF v_status = 'FINAL' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'DITOLAK: Slip gaji pada periode FINAL tidak dapat dihapus.';
    END IF;
END$$

CREATE TRIGGER trg_audit_perubahan_gaji_karyawan
AFTER UPDATE ON karyawan
FOR EACH ROW
BEGIN
    IF OLD.gaji_pokok <> NEW.gaji_pokok OR OLD.jabatan_id <> NEW.jabatan_id THEN
        INSERT INTO log_aktivitas_hris (tahun_log, waktu_log, nama_tabel, aksi, record_id, user_db, keterangan)
        VALUES (
            YEAR(NOW()), NOW(), 'karyawan', 'UPDATE', CAST(NEW.karyawan_id AS CHAR),
            CURRENT_USER(),
            CONCAT('Perubahan gaji pokok NIK ', NEW.nik_karyawan, ' dari ', OLD.gaji_pokok, ' menjadi ', NEW.gaji_pokok)
        );
    END IF;
END$$

-- ============================================================================
-- BAGIAN 5: 1 EVENT TERJADWAL (JADWAL TANPA ABSENSI DICATAT ALPHA - AB-7)
-- ============================================================================
-- SET GLOBAL event_scheduler = ON$$

CREATE EVENT evt_tandai_alpha_harian
ON SCHEDULE EVERY 1 HOUR
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    DECLARE v_terdampak INT DEFAULT 0;

    UPDATE jadwal_shift js
    LEFT JOIN absensi a ON js.jadwal_id = a.jadwal_id
    SET js.status_kehadiran = 'ALPHA'
    WHERE js.status_kehadiran = 'TERJADWAL'
      AND a.absensi_id IS NULL
      AND js.waktu_selesai_rencana < NOW();

    SET v_terdampak = ROW_COUNT();

    IF v_terdampak > 0 THEN
        INSERT INTO log_aktivitas_hris (tahun_log, waktu_log, nama_tabel, aksi, record_id, user_db, keterangan)
        VALUES (
            YEAR(NOW()), NOW(), 'jadwal_shift', 'EVENT_ALPHA', 'BATCH',
            'EVENT_SCHEDULER', CONCAT('Otomatis menandai ', v_terdampak, ' jadwal shift tanpa absensi sebagai ALPHA.')
        );
    END IF;
END$$

DELIMITER ;

-- ============================================================================
-- BAGIAN 6: KEAMANAN 3 USER DATABASE & PRIVILEGE (ATURAN BISNIS 8)
-- ============================================================================
-- CREATE USER IF NOT EXISTS 'hris_admin'@'%' IDENTIFIED BY 'HrisAdmin#2026Strong!';
-- CREATE USER IF NOT EXISTS 'hris_aplikasi'@'%' IDENTIFIED BY 'HrisApp#2026Secure!';
-- CREATE USER IF NOT EXISTS 'hris_laporan'@'%' IDENTIFIED BY 'HrisReport#2026Read!';

-- GRANT ALL PRIVILEGES ON db_hris_manufaktur.* TO 'hris_admin'@'%';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON db_hris_manufaktur.* TO 'hris_aplikasi'@'%';
-- GRANT EXECUTE ON db_hris_manufaktur.* TO 'hris_aplikasi'@'%';

-- GRANT SELECT ON db_hris_manufaktur.vw_karyawan_publik TO 'hris_laporan'@'%';
-- GRANT SELECT ON db_hris_manufaktur.vw_rekap_absensi_harian TO 'hris_laporan'@'%';
-- GRANT SELECT ON db_hris_manufaktur.vw_status_cuti_karyawan TO 'hris_laporan'@'%';
-- GRANT SELECT ON db_hris_manufaktur.vw_rekap_gaji_unit TO 'hris_laporan'@'%';

-- FLUSH PRIVILEGES;