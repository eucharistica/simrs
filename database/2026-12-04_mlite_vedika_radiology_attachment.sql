CREATE TABLE IF NOT EXISTS `mlite_vedika_radiology_attachment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `target_no_rawat` varchar(17) NOT NULL,
  `source_no_rawat` varchar(17) NOT NULL,
  `source_tgl_periksa` date NOT NULL,
  `source_jam` time NOT NULL,
  `created_by` varchar(50) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_radiology_attachment`
    (`target_no_rawat`,`source_no_rawat`,`source_tgl_periksa`,`source_jam`),
  KEY `idx_radiology_attachment_source`
    (`source_no_rawat`,`source_tgl_periksa`,`source_jam`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
