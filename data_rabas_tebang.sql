-- Table structure for table `data_rabas_tebang`
CREATE TABLE IF NOT EXISTS `data_rabas_tebang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `ulp` varchar(50) NOT NULL,
  `penyulang_rabas` varchar(100) DEFAULT '',
  `vol_rabas` int(11) NOT NULL DEFAULT '0',
  `penyulang_tebang` varchar(100) DEFAULT '',
  `vol_tebang` int(11) NOT NULL DEFAULT '0',
  `penyulang_potong` varchar(100) DEFAULT '',
  `vol_potong` int(11) NOT NULL DEFAULT '0',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tanggal` (`tanggal`),
  KEY `idx_ulp` (`ulp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Initial / Sample Data (Opsional)
INSERT INTO `data_rabas_tebang` (`id`, `tanggal`, `ulp`, `penyulang_rabas`, `vol_rabas`, `penyulang_tebang`, `vol_tebang`, `penyulang_potong`, `vol_potong`, `keterangan`, `created_at`) VALUES
(1, '2026-10-02', 'Ponorogo', 'Sumoroto', 13, 'Pulung', 5, 'Pulung', 5, NULL, '2026-10-05 09:45:30'),
(2, '2026-10-02', 'Pacitan', 'Tegalombo', 20, 'Pulung', 12, 'Pulung', 6, '', '2026-10-05 09:45:30')
ON DUPLICATE KEY UPDATE id=id;
