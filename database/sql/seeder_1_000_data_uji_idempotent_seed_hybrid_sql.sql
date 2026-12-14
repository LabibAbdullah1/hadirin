-- ============================================================================
-- PROYEK 7 (VERSI HYBRID TERBAIK): SEEDER MASTER & 1.000 DATA UJI SEIMBANG
-- File: 04_seed.sql (seed_hybrid.sql)
-- Aman dijalankan ulang (Idempotent: membersihkan data uji sebelum bangkit ulang)
-- ============================================================================

USE 2455201035_db_hris_manufaktur;

-- SET FOREIGN_KEY_CHECKS = 0;
-- TRUNCATE TABLE log_aktivitas_hris;
-- TRUNCATE TABLE slip_gaji_detail;
-- TRUNCATE TABLE slip_gaji;
-- TRUNCATE TABLE periode_gaji;
-- TRUNCATE TABLE pengajuan_cuti;
-- TRUNCATE TABLE saldo_cuti;
-- TRUNCATE TABLE absensi;
-- TRUNCATE TABLE jadwal_shift;
-- TRUNCATE TABLE pengguna_sistem;
-- TRUNCATE TABLE karyawan;
-- TRUNCATE TABLE komponen_gaji;
-- TRUNCATE TABLE jenis_cuti;
-- TRUNCATE TABLE master_shift;
-- TRUNCATE TABLE tarif_pph21;
-- TRUNCATE TABLE master_ptkp;
-- TRUNCATE TABLE jabatan;
-- TRUNCATE TABLE unit_organisasi;
-- SET FOREIGN_KEY_CHECKS = 1;

-- 1. MASTER UNIT ORGANISASI (4 TINGKAT HIERARKI)
INSERT INTO unit_organisasi (unit_id, parent_id, kode_unit, nama_unit, tingkat) VALUES
(1, NULL, 'DIR-OPS', 'Direktorat Operasional & Manufaktur', 'DIREKTORAT'),
(2, 1, 'DIV-PRD', 'Divisi Produksi Utama', 'DIVISI'),
(3, 1, 'DIV-SUP', 'Divisi Pendukung & Kualitas', 'DIVISI'),
(4, 2, 'DEP-ASM', 'Departemen Perakitan (Assembly)', 'DEPARTEMEN'),
(5, 2, 'DEP-MCH', 'Departemen Permesinan (Machining)', 'DEPARTEMEN'),
(6, 3, 'DEP-QCL', 'Departemen Quality Control & Logistik', 'DEPARTEMEN'),
(7, 4, 'SEK-ASM1', 'Seksi Line Perakitan A', 'SEKSI'),
(8, 4, 'SEK-ASM2', 'Seksi Line Perakitan B', 'SEKSI'),
(9, 5, 'SEK-CNC', 'Seksi Operator CNC & Bubut', 'SEKSI'),
(10, 6, 'SEK-QC1', 'Seksi Inspeksi Akhir & Gudang', 'SEKSI'),
(11, 3, 'DEP-HRD', 'Departemen SDM & HRD', 'DEPARTEMEN');

-- 2. MASTER JABATAN & RENTANG GAJI
INSERT INTO jabatan (jabatan_id, unit_id, kode_jabatan, nama_jabatan, level_jabatan, gaji_min, gaji_max, tunjangan_jabatan) VALUES
(1, 1, 'JAB-DIR', 'Direktur Operasional', 5, 22000000.00, 35000000.00, 5000000.00),
(2, NULL, 'JAB-MGR', 'Manajer Divisi / Departemen', 4, 13000000.00, 21000000.00, 2500000.00),
(3, NULL, 'JAB-SPV', 'Supervisor Lini Produksi', 3, 8000000.00, 12500000.00, 1250000.00),
(4, 11, 'JAB-HRS', 'Staf HRD & Payroll', 2, 5500000.00, 9000000.00, 750000.00),
(5, NULL, 'JAB-OPR', 'Operator Produksi Senior', 2, 5000000.00, 7800000.00, 500000.00),
(6, NULL, 'JAB-OPJ', 'Operator Produksi Junior', 1, 4200000.00, 5500000.00, 300000.00),
(7, 11, 'JAB-HRM', 'Manajer HRD & Personalia', 4, 12000000.00, 20000000.00, 2500000.00);

-- 3. MASTER PTKP, TER PP 58/2023 & LAPISAN TARIF PROGRESIF PPH 21 (DATA-DRIVEN)
INSERT INTO master_ptkp (kode_ptkp, deskripsi, nilai_tahunan, kategori_ter) VALUES
('TK/0', 'Tidak Kawin Tanpa Tanggungan', 54000000.00, 'A'),
('K/0',  'Kawin Tanpa Tanggungan', 58500000.00, 'A'),
('K/1',  'Kawin 1 Tanggungan', 63000000.00, 'B'),
('K/2',  'Kawin 2 Tanggungan', 67500000.00, 'B'),
('K/3',  'Kawin 3 Tanggungan', 72000000.00, 'C');

INSERT INTO tarif_pph21 (lapisan_id, batas_bawah, batas_atas, tarif_persen) VALUES
(1, 0.00, 60000000.00, 5.00),
(2, 60000000.00, 250000000.00, 15.00),
(3, 250000000.00, 500000000.00, 25.00),
(4, 500000000.00, 5000000000.00, 30.00),
(5, 5000000000.00, NULL, 35.00);

INSERT INTO master_ter_pph21 (kategori_ter, batas_bawah, batas_atas, tarif_persen) VALUES
('A', 0.00, 5400000.00, 0.00),
('A', 5400000.01, 5650000.00, 0.25),
('A', 5650000.01, 5950000.00, 0.50),
('A', 5950000.01, 6300000.00, 0.75),
('A', 6300000.01, 6750000.00, 1.00),
('A', 6750000.01, 7500000.00, 1.25),
('A', 7500000.01, 8550000.00, 1.50),
('A', 8550000.01, 9650000.00, 1.75),
('A', 9650000.01, 10050000.00, 2.00),
('A', 10050000.01, 10350000.00, 2.25),
('A', 10350000.01, 10700000.00, 2.50),
('A', 10700000.01, 11050000.00, 3.00),
('A', 11050000.01, 12500000.00, 4.00),
('A', 12500000.01, 15100000.00, 6.00),
('A', 15100000.01, 19500000.00, 8.00),
('A', 19500000.01, 26000000.00, 10.00),
('A', 26000000.01, 35000000.00, 14.00),
('A', 35000000.01, NULL, 18.00),
('B', 0.00, 6200000.00, 0.00),
('B', 6200000.01, 6500000.00, 0.25),
('B', 6500000.01, 6850000.00, 0.50),
('B', 6850000.01, 7300000.00, 0.75),
('B', 7300000.01, 9200000.00, 1.00),
('B', 9200000.01, 10750000.00, 1.50),
('B', 10750000.01, 12600000.00, 2.50),
('B', 12600000.01, 15100000.00, 4.00),
('B', 15100000.01, 19500000.00, 6.00),
('B', 19500000.01, 26000000.00, 9.00),
('B', 26000000.01, 35000000.00, 12.00),
('B', 35000000.01, NULL, 16.00),
('C', 0.00, 6600000.00, 0.00),
('C', 6600000.01, 6950000.00, 0.25),
('C', 6950000.01, 7350000.00, 0.50),
('C', 7350000.01, 7800000.00, 0.75),
('C', 7800000.01, 8850000.00, 1.00),
('C', 8850000.01, 10950000.00, 1.50),
('C', 10950000.01, 12950000.00, 2.50),
('C', 12950000.01, 15600000.00, 4.00),
('C', 15600000.01, 20000000.00, 6.00),
('C', 20000000.01, 27000000.00, 9.00),
('C', 27000000.01, 36000000.00, 12.00),
('C', 36000000.01, NULL, 16.00);

-- 4. MASTER SHIFT (TERMASUK SHIFT MALAM LINTAS HARI)
INSERT INTO master_shift (shift_id, kode_shift, nama_shift, jam_masuk, jam_pulang, lintas_hari, toleransi_masuk_sebelum_menit, batas_scan_masuk_sesudah_menit, tunjangan_shift) VALUES
(1, 'SHIFT-PAGI',  'Shift Pagi (06:00 - 14:00)',  '06:00:00', '14:00:00', 0, 90, 180, 15000.00),
(2, 'SHIFT-SORE',  'Shift Sore (14:00 - 22:00)',  '14:00:00', '22:00:00', 0, 90, 180, 20000.00),
(3, 'SHIFT-MALAM', 'Shift Malam (22:00 - 06:00)', '22:00:00', '06:00:00', 1, 90, 180, 35000.00),
(4, 'SHIFT-EKSEKUTIF', 'Shift Kerja Penuh HR & Manajemen (08:00 - 17:00)', '08:00:00', '17:00:00', 0, 120, 240, 0.00);

-- 5. JENIS CUTI & KOMPONEN GAJI
INSERT INTO jenis_cuti (jenis_cuti_id, kode_cuti, nama_cuti, potong_saldo_tahunan, maks_hari_per_pengajuan, dibayar_penuh) VALUES
(1, 'CT-THN', 'Cuti Tahunan Reguler', 1, 12, 1),
(2, 'CT-SKT', 'Cuti Sakit dengan Surat Dokter', 0, 14, 1),
(3, 'CT-KLR', 'Cuti Keperluan Penting Keluarga', 1, 3, 1);

INSERT INTO komponen_gaji (komponen_id, kode_komponen, nama_komponen, jenis, sifat, kena_pph21) VALUES
(1, 'GAPOK', 'Gaji Pokok Bulanan', 'PENDAPATAN', 'TETAP', 1),
(2, 'TUNJ_JAB', 'Tunjangan Jabatan', 'PENDAPATAN', 'TETAP', 1),
(3, 'LEMBUR', 'Upah Lembur Terhitung', 'PENDAPATAN', 'VARIABEL_OTOMATIS', 1),
(4, 'POT_ABSEN', 'Potongan Alpha & Keterlambatan', 'POTONGAN', 'VARIABEL_OTOMATIS', 0),
(5, 'POT_BPJS', 'Iuran JHT & BPJS Karyawan (2%)', 'POTONGAN', 'TETAP', 0),
(6, 'PPH21', 'Pajak Penghasilan PPh 21 Bulanan', 'POTONGAN', 'VARIABEL_OTOMATIS', 0),
(7, 'POT_JHT', 'Iuran JHT Karyawan (2%)', 'POTONGAN', 'TETAP', 0),
(8, 'POT_JP', 'Iuran Jaminan Pensiun (1%)', 'POTONGAN', 'TETAP', 0),
(9, 'POT_BPJS_KES', 'Iuran BPJS Kesehatan (1%)', 'POTONGAN', 'TETAP', 0),
(10, 'TUNJ_SHIFT', 'Tunjangan Shift Kehadiran', 'PENDAPATAN', 'VARIABEL_OTOMATIS', 1);

-- 6. GENERATOR 1.000 DATA UJI REALISTIS & MERATA (40 KARYAWAN x 25 HARI)
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_generate_seed_1000$$
CREATE PROCEDURE sp_generate_seed_1000()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE d INT DEFAULT 0;
    DECLARE v_unit_id INT UNSIGNED;
    DECLARE v_jab_id INT UNSIGNED;
    DECLARE v_gaji DECIMAL(15,2);
    DECLARE v_ptkp VARCHAR(10);
    DECLARE v_tgl DATE;
    DECLARE v_shift_id INT UNSIGNED;
    DECLARE v_mulai DATETIME;
    DECLARE v_selesai DATETIME;
    DECLARE v_jadwal_id BIGINT UNSIGNED;
    DECLARE v_rand INT;
    DECLARE v_telat INT;
    DECLARE v_lembur INT;

    WHILE i <= 40 DO
        SET v_unit_id = CASE
            WHEN i = 1 THEN 1
            WHEN i BETWEEN 2 AND 3 THEN 2 + (i % 2)
            WHEN i BETWEEN 4 AND 6 THEN 4 + (i % 3)
            ELSE 7 + (i % 4)
        END;

        SET v_jab_id = CASE
            WHEN i = 1 THEN 1
            WHEN i BETWEEN 2 AND 4 THEN 2
            WHEN i BETWEEN 5 AND 8 THEN 3
            WHEN i BETWEEN 9 AND 10 THEN 4
            WHEN i BETWEEN 11 AND 24 THEN 5
            ELSE 6
        END;

        SET v_gaji = CASE v_jab_id
            WHEN 1 THEN 26000000.00
            WHEN 2 THEN 15500000.00 + ((i % 3) * 1000000.00)
            WHEN 3 THEN 9200000.00 + ((i % 4) * 500000.00)
            WHEN 4 THEN 6500000.00 + ((i % 2) * 750000.00)
            WHEN 5 THEN 5600000.00 + ((i % 5) * 350000.00)
            ELSE 4500000.00 + ((i % 4) * 200000.00)
        END;

        SET v_ptkp = ELT((i % 5) + 1, 'TK/0', 'K/0', 'K/1', 'K/2', 'K/3');

        INSERT INTO karyawan (
            karyawan_id, nik_karyawan, no_ktp, npwp, no_rekening, nama_lengkap,
            jenis_kelamin, email_kantor, no_hp, unit_id, jabatan_id, kode_ptkp,
            tanggal_masuk, status_karyawan, gaji_pokok
        ) VALUES (
            i,
            CONCAT('EMP-2026-', LPAD(i, 4, '0')),
            CONCAT('14710', LPAD(10000000000 + i * 73, 11, '0')),
            CONCAT('09.', LPAD(i * 111, 3, '0'), '.', LPAD(i * 222, 3, '0'), '.1-216.000'),
            CONCAT('10800', LPAD(9000000 + i * 19, 10, '0')),
            CONCAT(
                ELT((i % 10) + 1, 'Ahmad', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fajar', 'Gita', 'Hendra', 'Indah', 'Joko'),
                ' ',
                ELT(((i * 3) % 10) + 1, 'Saputra', 'Wijaya', 'Lestari', 'Pratama', 'Nugroho', 'Kusuma', 'Hidayat', 'Rahmawati', 'Santoso', 'Permana'),
                ' #', i
            ),
            IF(i % 3 = 0, 'P', 'L'),
            CONCAT('karyawan', LPAD(i, 3, '0'), '@manufaktur-hris.co.id'),
            CONCAT('0812', LPAD(70000000 + i * 137, 8, '0')),
            v_unit_id,
            v_jab_id,
            v_ptkp,
            DATE_SUB('2026-01-15', INTERVAL (i * 12) DAY),
            'AKTIF',
            v_gaji
        );

        INSERT INTO saldo_cuti (karyawan_id, tahun, kuota_awal, kuota_terpakai, sisa_kuota)
        VALUES (i, 2026, 12, 0, 12);

        SET i = i + 1;
    END WHILE;

    -- Password default semua akun sampel: "password" (Bcrypt Laravel standar)
    INSERT INTO pengguna_sistem (user_id, karyawan_id, username, password_hash, peran) VALUES
    (1, 9,  'hr_admin',     '$2y$12$MtQnzT6PZ51IDAsQz9wBPO.lqSKdper7iuKuiFKv2PbINYxXZK1f.', 'HR_ADMIN'),
    (2, 2,  'manajer_prod', '$2y$12$MtQnzT6PZ51IDAsQz9wBPO.lqSKdper7iuKuiFKv2PbINYxXZK1f.', 'MANAJER_UNIT'),
    (3, 11, 'operator_11',  '$2y$12$MtQnzT6PZ51IDAsQz9wBPO.lqSKdper7iuKuiFKv2PbINYxXZK1f.', 'KARYAWAN');

    SET i = 1;
    WHILE i <= 40 DO
        SET d = 0;
        WHILE d < 25 DO
            SET v_tgl = IF(d < 15, DATE_ADD('2026-10-01', INTERVAL d DAY), DATE_ADD('2026-11-01', INTERVAL (d - 15) DAY));
            SET v_shift_id = ((i + d) % 3) + 1;

            SET v_mulai = CASE v_shift_id
                WHEN 1 THEN TIMESTAMP(v_tgl, '06:00:00')
                WHEN 2 THEN TIMESTAMP(v_tgl, '14:00:00')
                ELSE TIMESTAMP(v_tgl, '22:00:00')
            END;

            SET v_selesai = CASE v_shift_id
                WHEN 1 THEN TIMESTAMP(v_tgl, '14:00:00')
                WHEN 2 THEN TIMESTAMP(v_tgl, '22:00:00')
                ELSE TIMESTAMP(DATE_ADD(v_tgl, INTERVAL 1 DAY), '06:00:00')
            END;

            SET v_rand = ((i * 17) + (d * 31)) % 100;

            IF v_rand < 78 THEN
                INSERT INTO jadwal_shift (karyawan_id, shift_id, tanggal_kerja, waktu_mulai_rencana, waktu_selesai_rencana, status_kehadiran)
                VALUES (i, v_shift_id, v_tgl, v_mulai, v_selesai, 'HADIR');
                SET v_jadwal_id = LAST_INSERT_ID();
                SET v_lembur = IF(v_rand % 5 = 0, 60, 0);

                INSERT INTO absensi (jadwal_id, karyawan_id, waktu_scan_masuk, waktu_scan_pulang, menit_terlambat, menit_lembur, metode_scan)
                VALUES (
                    v_jadwal_id, i,
                    DATE_SUB(v_mulai, INTERVAL (5 + (v_rand % 10)) MINUTE),
                    DATE_ADD(v_selesai, INTERVAL (5 + v_lembur) MINUTE),
                    0, v_lembur, 'MESIN_FINGERPRINT'
                );

            ELSEIF v_rand < 90 THEN
                SET v_telat = 5 + (v_rand % 40);
                INSERT INTO jadwal_shift (karyawan_id, shift_id, tanggal_kerja, waktu_mulai_rencana, waktu_selesai_rencana, status_kehadiran)
                VALUES (i, v_shift_id, v_tgl, v_mulai, v_selesai, 'TERLAMBAT');
                SET v_jadwal_id = LAST_INSERT_ID();

                INSERT INTO absensi (jadwal_id, karyawan_id, waktu_scan_masuk, waktu_scan_pulang, menit_terlambat, menit_lembur, metode_scan)
                VALUES (
                    v_jadwal_id, i,
                    DATE_ADD(v_mulai, INTERVAL v_telat MINUTE),
                    DATE_ADD(v_selesai, INTERVAL 5 MINUTE),
                    v_telat, 0, 'FACE_RECOGNITION'
                );

            ELSEIF v_rand < 96 THEN
                INSERT INTO jadwal_shift (karyawan_id, shift_id, tanggal_kerja, waktu_mulai_rencana, waktu_selesai_rencana, status_kehadiran)
                VALUES (i, v_shift_id, v_tgl, v_mulai, v_selesai, 'CUTI');

            ELSE
                INSERT INTO jadwal_shift (karyawan_id, shift_id, tanggal_kerja, waktu_mulai_rencana, waktu_selesai_rencana, status_kehadiran)
                VALUES (i, v_shift_id, v_tgl, v_mulai, v_selesai, 'ALPHA');
            END IF;

            SET d = d + 1;
        END WHILE;
        SET i = i + 1;
    END WHILE;

    INSERT INTO pengajuan_cuti (karyawan_id, jenis_cuti_id, tanggal_mulai, tanggal_selesai, jumlah_hari, alasan, status_pengajuan, disetujui_oleh, waktu_persetujuan)
    VALUES
    (11, 1, '2026-11-18', '2026-11-19', 2, 'Keperluan keluarga di luar kota', 'DISETUJUI', 9, NOW()),
    (12, 1, '2026-11-20', '2026-11-22', 3, 'Acara pernikahan kerabat', 'MENUNGGU', NULL, NULL);

    UPDATE saldo_cuti SET kuota_terpakai = 2, sisa_kuota = 10 WHERE karyawan_id = 11 AND tahun = 2026;

    INSERT INTO periode_gaji (kode_periode, tanggal_awal, tanggal_akhir, status_periode) VALUES
    ('2026-10', '2026-10-01', '2026-10-31', 'DRAFT'),
    ('2026-11', '2026-11-01', '2026-11-30', 'DRAFT');

    -- Finalisasi periode 2026-10 agar laporan tren gaji (LAG) langsung terisi,
    -- Periode 2026-11 dibiarkan DRAFT siap untuk demo konkurensi 2 terminal!
    CALL sp_proses_penggajian_periode('2026-10', 1);
END$$

DELIMITER ;

CALL sp_generate_seed_1000();