ALTER TABLE `m_mapel`
  ADD COLUMN `kategori_penilaian` enum('without_written','with_performance','without_performance')
  NOT NULL DEFAULT 'without_performance';

UPDATE `m_mapel`
SET `kategori_penilaian` = CASE
  WHEN `kd_singkat` IN ('SBUD', 'PJKES', 'PE', 'MUS', 'ART', 'PKWU', 'BTQ', 'TH', 'HMT') THEN 'without_written'
  WHEN `kd_singkat` IN ('B.ARB', 'B.ING', 'ENG', 'ARAB', 'SCIE', 'PHY', 'CHEM', 'BIO', 'CS', 'GP', 'IPA', 'MAND') THEN 'with_performance'
  ELSE 'without_performance'
END;
