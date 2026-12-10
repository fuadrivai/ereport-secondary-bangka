-- Jalankan pada database aplikasi setelah upgrade_sop_ledger.sql.

ALTER TABLE `t_nilai`
  MODIFY `jenis` enum('h','t','a','p','b','c') NOT NULL;

SET @has_t_nilai_ket_jenis = (
  SELECT COUNT(*)
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 't_nilai_ket'
    AND column_name = 'jenis'
);
SET @sql = IF(
  @has_t_nilai_ket_jenis = 0,
  'ALTER TABLE `t_nilai_ket` ADD COLUMN `jenis` enum(''h'',''p'') NOT NULL DEFAULT ''h'' AFTER `tasm`',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE `t_nilai_ket`
  MODIFY `jenis` enum('h','p') NOT NULL DEFAULT 'h';

SET @has_t_nilai_ket_jenis_key = (
  SELECT COUNT(*)
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 't_nilai_ket'
    AND index_name = 'PRIMARY'
    AND column_name = 'jenis'
);
SET @sql = IF(
  @has_t_nilai_ket_jenis_key = 0,
  'ALTER TABLE `t_nilai_ket` DROP PRIMARY KEY, ADD PRIMARY KEY (`tasm`,`jenis`,`id_guru_mapel`,`id_mapel_kd`,`id_siswa`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `t_nilai_buzz_detail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_guru_mapel` int(6) NOT NULL,
  `id_siswa` int(6) NOT NULL,
  `tasm` varchar(5) NOT NULL,
  `item_id` varchar(100) NOT NULL,
  `item_title` varchar(255) NOT NULL,
  `nilai` decimal(7,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_t_nilai_buzz_item` (`id_guru_mapel`,`id_siswa`,`tasm`,`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
