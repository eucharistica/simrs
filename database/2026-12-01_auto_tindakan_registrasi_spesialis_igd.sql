-- Tindakan pemeriksaan otomatis untuk seluruh sumber registrasi:
-- Khanza desktop, kiosk, Mobile JKN/Jaksehat, dan aplikasi lain yang menulis
-- registrasi langsung ke reg_periksa.
--
-- Berlaku untuk seluruh cara bayar. Tindakan menjadi bagian dari transaksi
-- INSERT reg_periksa; bila penyimpanan tindakan gagal, registrasi ikut gagal.

DROP TRIGGER IF EXISTS `after_reg_periksa_auto_tindakan`;

DELIMITER $$

CREATE TRIGGER `after_reg_periksa_auto_tindakan`
AFTER INSERT ON `reg_periksa`
FOR EACH ROW
BEGIN
  IF NEW.`status_lanjut` = 'Ralan' AND NEW.`kd_poli` = 'IGDK' THEN
    INSERT INTO `rawat_jl_drpr`
      (`no_rawat`, `kd_jenis_prw`, `kd_dokter`, `nip`,
       `tgl_perawatan`, `jam_rawat`, `material`, `bhp`,
       `tarif_tindakandr`, `tarif_tindakanpr`, `kso`, `menejemen`,
       `biaya_rawat`, `stts_bayar`)
    SELECT
      NEW.`no_rawat`, jp.`kd_jenis_prw`, NEW.`kd_dokter`, '7116-085',
      NEW.`tgl_registrasi`, NEW.`jam_reg`, jp.`material`, jp.`bhp`,
      jp.`tarif_tindakandr`, jp.`tarif_tindakanpr`, jp.`kso`, jp.`menejemen`,
      jp.`total_byrdrpr`, 'Belum'
    FROM `jns_perawatan` jp
    WHERE jp.`kd_jenis_prw` = 'CON-1118'
      AND jp.`status` = '1'
    LIMIT 1;

  ELSEIF NEW.`status_lanjut` = 'Ralan'
     AND NEW.`kd_poli` IN (
       'U0025', 'U0046', 'U0034', 'U0027', 'U0059', 'U0028',
       'U0013', 'U0024', 'U0045', 'U0026', 'U0040'
     ) THEN
    INSERT INTO `rawat_jl_dr`
      (`no_rawat`, `kd_jenis_prw`, `kd_dokter`, `tgl_perawatan`, `jam_rawat`,
       `material`, `bhp`, `tarif_tindakandr`, `kso`, `menejemen`,
       `biaya_rawat`, `stts_bayar`)
    SELECT
      NEW.`no_rawat`, jp.`kd_jenis_prw`, NEW.`kd_dokter`,
      NEW.`tgl_registrasi`, NEW.`jam_reg`, jp.`material`, jp.`bhp`,
      jp.`tarif_tindakandr`, jp.`kso`, jp.`menejemen`, jp.`total_byrdr`, 'Belum'
    FROM `jns_perawatan` jp
    WHERE jp.`kd_jenis_prw` = 'CON-1119'
      AND jp.`status` = '1'
    LIMIT 1;

  ELSEIF NEW.`status_lanjut` = 'Ralan' AND NEW.`kd_poli` = 'U0057' THEN
    INSERT INTO `rawat_jl_dr`
      (`no_rawat`, `kd_jenis_prw`, `kd_dokter`, `tgl_perawatan`, `jam_rawat`,
       `material`, `bhp`, `tarif_tindakandr`, `kso`, `menejemen`,
       `biaya_rawat`, `stts_bayar`)
    SELECT
      NEW.`no_rawat`, jp.`kd_jenis_prw`, NEW.`kd_dokter`,
      NEW.`tgl_registrasi`, NEW.`jam_reg`, jp.`material`, jp.`bhp`,
      jp.`tarif_tindakandr`, jp.`kso`, jp.`menejemen`, jp.`total_byrdr`, 'Belum'
    FROM `jns_perawatan` jp
    WHERE jp.`kd_jenis_prw` = 'CON-11119'
      AND jp.`status` = '1'
    LIMIT 1;
  END IF;
END$$

DELIMITER ;
