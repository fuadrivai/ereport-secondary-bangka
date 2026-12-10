<?php

/**
 * Mendapatkan kategori penilaian mata pelajaran berdasarkan SOP MHIS (Section 6 & 7):
 * - 'without_written'    : Kategori 1 (Tanpa Ujian Tertulis): PE, Music, Art, PKWU/Makerspace, BTQ/Tahfiz, Project
 * - 'with_performance'   : Kategori 2 (Dengan Praktik/Kinerja): Science, Physics, Chemistry, Biology, CS, Languages (Arabic/Mandarin, English), GP
 * - 'without_performance': Kategori 3 (Teori Murni): Mathematics, Bahasa Indonesia, PKN, History, Geography, Accounting, Sociology, dsb.
 *
 * @param int|string $id_or_code_or_name ID mata pelajaran, kode singkat (kd_singkat), atau nama mapel
 * @return string 'without_written' | 'with_performance' | 'without_performance'
 */
function get_kategori_penilaian_mapel($id_or_code_or_name, $force_refresh = false)
{
	static $db_mapel_categories = null;

	if ($force_refresh) {
		$db_mapel_categories = null;
	}

	// 1. Muat kategori dinamis dari database (m_mapel) jika belum ada di memory cache
	if ($db_mapel_categories === null) {
		$db_mapel_categories = [
			'by_id' => [],
			'by_code' => [],
			'by_name' => []
		];

		if (function_exists('get_instance')) {
			$CI = &get_instance();
			if (!empty($CI->db)) {
				$query = $CI->db->query("SELECT id, kd_singkat, nama, kategori_penilaian FROM m_mapel");
				if ($query === false) {
					$error = $CI->db->error();
					throw new RuntimeException('Unable to load SOP subject categories: ' . ($error['message'] ?? 'database query failed'));
				}
				if (method_exists($query, 'result_array')) {
					$rows = $query->result_array();
					if (is_array($rows)) {
						foreach ($rows as $r) {
							if (!empty($r['kategori_penilaian'])) {
								$kat = trim($r['kategori_penilaian']);
								$db_mapel_categories['by_id'][(int)$r['id']] = $kat;
								if (!empty($r['kd_singkat'])) {
									$db_mapel_categories['by_code'][strtoupper(trim($r['kd_singkat']))] = $kat;
								}
								if (!empty($r['nama'])) {
									$db_mapel_categories['by_name'][strtoupper(trim($r['nama']))] = $kat;
								}
							}
						}
					}
				}
			}
		}
	}

	$id = is_numeric($id_or_code_or_name) ? (int)$id_or_code_or_name : 0;
	$str = strtoupper(trim((string)$id_or_code_or_name));

	// 2. Prioritas Utama: Konfigurasi Dinamis Admin dari Database (m_mapel)
	if ($id > 0 && isset($db_mapel_categories['by_id'][$id])) {
		return $db_mapel_categories['by_id'][$id];
	}
	if ($str !== '') {
		if (isset($db_mapel_categories['by_code'][$str])) {
			return $db_mapel_categories['by_code'][$str];
		}
		if (isset($db_mapel_categories['by_name'][$str])) {
			return $db_mapel_categories['by_name'][$str];
		}
	}

	// 3. Fallback: Pemetaan SOP Statis (untuk standalone unit test atau mapel baru sebelum disetting di DB)
	// 3.1 Kategori 1: Without Written Examination (Section 7 SOP)
	$codes_without_written = ['MUS', 'PE', 'PKWU', 'BTQ', 'TH', 'HMT', 'ART', 'SBUD', 'PJKES'];

	if (in_array($str, $codes_without_written, true)) {
		return 'without_written';
	}

	if (
		strpos($str, 'PHYSICAL EDUCATION') !== false ||
		strpos($str, 'PJKES') !== false ||
		strpos($str, 'MUSIC') !== false ||
		strpos($str, 'SENI MUSIK') !== false ||
		strpos($str, 'SENI BUDAYA') !== false ||
		strpos($str, 'ART') !== false ||
		strpos($str, 'MAKERSPACE') !== false ||
		strpos($str, 'PRAKARYA') !== false ||
		strpos($str, 'PKWU') !== false ||
		strpos($str, 'BACA TULIS QURAN') !== false ||
		strpos($str, 'BTQ') !== false ||
		strpos($str, 'TAHFIZ') !== false ||
		strpos($str, 'HAFALAN') !== false ||
		strpos($str, 'QURAN') !== false ||
		strpos($str, 'PROJECT') !== false
	) {
		return 'without_written';
	}

	// 3.2 Kategori 2: With Performance-Based Assessment (Section 6 SOP)
	$codes_with_perf = ['SCIE', 'PHY', 'CHEM', 'BIO', 'CS', 'MAND', 'ARAB', 'GP', 'IPA', 'ENG', 'B.ARB', 'B.ING'];

	if (in_array($str, $codes_with_perf, true)) {
		return 'with_performance';
	}

	if (
		strpos($str, 'SCIENCE') !== false ||
		strpos($str, 'PHYSICS') !== false ||
		strpos($str, 'CHEMISTRY') !== false ||
		strpos($str, 'BIOLOGY') !== false ||
		strpos($str, 'ILMU PENGETAHUAN ALAM') !== false ||
		strpos($str, 'COMPUTER SCIENCE') !== false ||
		strpos($str, 'INFORMATIKA') !== false ||
		strpos($str, 'MANDARIN') !== false ||
		strpos($str, 'ARABIC') !== false ||
		strpos($str, 'BAHASA ARAB') !== false ||
		strpos($str, 'GLOBAL PERSPECTIVE') !== false
	) {
		return 'with_performance';
	}

	// 3.3 Kategori 3: Without Performance-Based Assessment (Teori Murni)
	return 'without_performance';
}

/**
 * Mendapatkan komposisi persentase bobot penilaian berdasarkan kategori SOP dan semester.
 *
 * @param string $kategori 'without_written' | 'with_performance' | 'without_performance'
 * @param int $semester Semester 1 atau Semester 2
 * @param bool $is_pts Apakah untuk penilaian Mid-Term (PTS)
 * @return array Bobot ['ut' => .., 'buzz' => .., 'mid' => .., 'final' => .., 'perf' => ..]
 */
function get_bobot_penilaian_sop($kategori, $semester = 1, $is_pts = false)
{
	// Bobot dasar penilaian selalu menggunakan matriks resmi SOP (tidak merubah persentase bobot dasar).
	// Pada periode Mid-Term (PTS), normalisasi pembagi dilakukan secara dinamis pada hitung_nilai_sop()
	// dengan tidak memasukkan komponen yang bernilai 0 atau belum ada ke dalam bobot pembagi.

	// Bobot Semester 2 (End-of-Year Exam bernilai kumulatif 40%)
	if ((int)$semester === 2) {
		// Semester 2 (End-of-Year Exam bernilai kumulatif 40%)
		if ($kategori === 'without_written') {
			return ['ut' => 35, 'buzz' => 10, 'mid' => 0, 'final' => 0, 'perf' => 55];
		} elseif ($kategori === 'with_performance') {
			return ['ut' => 20, 'buzz' => 10, 'mid' => 20, 'final' => 40, 'perf' => 10];
		} else {
			return ['ut' => 30, 'buzz' => 10, 'mid' => 20, 'final' => 40, 'perf' => 0];
		}
	} else {
		// Semester 1 (Final Semester Exam 30% - 35%)
		if ($kategori === 'without_written') {
			return ['ut' => 35, 'buzz' => 10, 'mid' => 0, 'final' => 0, 'perf' => 55];
		} elseif ($kategori === 'with_performance') {
			return ['ut' => 25, 'buzz' => 10, 'mid' => 25, 'final' => 30, 'perf' => 10];
		} else {
			return ['ut' => 30, 'buzz' => 10, 'mid' => 25, 'final' => 35, 'perf' => 0];
		}
	}
}

/**
 * Menghitung nilai akhir mata pelajaran berdasarkan SOP Assessment Policy.
 *
 * Mendukung 3 kategori SOP:
 * 1. without_written (PE, Musik, Art, Makerspace, BTQ, dll)
 * 2. with_performance (Science, CS, Bahasa Asing, English, dll)
 * 3. without_performance (Matematika, B. Indo, PKN, IPS, dll)
 *
 * Fitur Khusus:
 * - Zero Re-input Guarantee: Untuk mapel without_written, nilai PTS yang terlanjur
 *   diinput di kolom Midterm ('t') otomatis dikonversi menjadi Alternative Assessment ('p').
 * - Normalisasi Dinamis / Fallback Buzz Assignment: Jika Buzz Assignment ('b') belum ada
 *   atau belum disinkronkan, kalkulasi dinormalisasi dari komponen yang aktif sehingga
 *   siswa tidak kehilangan persentase nilai.
 * - Dukungan Cambridge Grade 8, 11, dan Grade 12 (Pre-University Thesis).
 *
 * @param array $components Komponen nilai: ['h'=>..., 'b'=>..., 't'=>..., 'a'=>..., 'p'=>..., 'thesis'=>...]
 * @param int|string $id_or_code_or_name ID Mapel, kode singkat, atau nama mapel
 * @param int $semester Semester 1 atau Semester 2 (default: 1)
 * @param bool $is_pts Apakah untuk penilaian Mid-Term (PTS) (default: false)
 * @param int|string|null $tingkat Jenjang kelas (misal: 7, 8, 9, 10, 11, 12)
 * @param bool $return_details Jika true, mengembalikan array breakdown detail
 * @return int|float|array Nilai akhir bulat (atau array detail jika $return_details = true)
 */
function hitung_nilai_sop($components, $id_or_code_or_name, $semester = 1, $is_pts = false, $tingkat = null, $return_details = false)
{
	// 1. Ekstrak nilai Unit Tests (Harian / KD)
	$raw_h = $components['h'] ?? $components['ut'] ?? 0;
	$val_h = 0;
	if (is_array($raw_h)) {
		$sum_h = 0;
		$cnt_h = 0;
		foreach ($raw_h as $item) {
			if (is_numeric($item)) {
				$sum_h += (float)$item;
				$cnt_h++;
			} elseif (is_string($item) && strpos($item, '//') !== false) {
				$p = explode('//', $item);
				if (is_numeric($p[0])) {
					$sum_h += (float)$p[0];
					$cnt_h++;
				}
			}
		}
		$val_h = ($cnt_h > 0) ? ($sum_h / $cnt_h) : 0;
	} elseif (is_numeric($raw_h)) {
		$val_h = (float)$raw_h;
	}

	// 2. Ekstrak nilai komponen lainnya
	$val_b = (float)($components['b'] ?? $components['buzz'] ?? 0);
	$val_t = (float)($components['t'] ?? $components['mid'] ?? 0);
	$val_a = (float)($components['a'] ?? $components['final'] ?? 0);
	$val_p = (float)($components['p'] ?? $components['perf'] ?? 0);
	$has_buzz = isset($components['has_buzz']) ? (bool)$components['has_buzz'] : ($val_b > 0);

	// 3. Tentukan kategori mapel berdasarkan SOP
	$kategori = get_kategori_penilaian_mapel($id_or_code_or_name);

	// 4. Zero Re-input Guarantee untuk mapel without_written
	if ($kategori === 'without_written') {
		if ($val_p <= 0) {
			if ($is_pts) {
				// Pada PTS, jika guru input di kolom Midterm (t), konversi ke Alternative Assessment (p)
				if ($val_t > 0) {
					$val_p = $val_t;
				}
			} else {
				// Pada Final, jika ada input di kolom Final (a) atau Mid (t), gunakan sebagai Alternative Assessment
				if ($val_a > 0) {
					$val_p = $val_a;
				} elseif ($val_t > 0) {
					$val_p = $val_t;
				}
			}
		}
		// Mapel non-written tidak memiliki ujian tertulis mid & final
		$val_t = 0;
		$val_a = 0;
	}

	// 5. Ambil matriks bobot resmi SOP
	$bobot = get_bobot_penilaian_sop($kategori, $semester, $is_pts);

	// 6. Penanganan khusus Grade 12 Semester 2 (Pre-University Thesis)
	$val_thesis = (float)($components['thesis'] ?? 0);
	if ((string)$tingkat === '12' && (int)$semester === 2 && !$is_pts && $val_thesis > 0) {
		// SOP: Internal Assessment 40%, Thesis 20%, End-of-Year (Mock 3) 40%
		$bobot_internal = $bobot['ut'] + $bobot['mid'];
		$skor_internal = ($bobot['ut'] * $val_h) + ($bobot['mid'] * $val_t);
		if ($bobot['perf'] > 0 && ($kategori === 'without_written' || $val_p > 0)) {
			$bobot_internal += $bobot['perf'];
			$skor_internal += ($bobot['perf'] * $val_p);
		}
		if ($has_buzz || $val_b > 0) {
			$bobot_internal += $bobot['buzz'];
			$skor_internal += ($bobot['buzz'] * $val_b);
		}
		$skor_internal_scaled = ($bobot_internal > 0) ? ($skor_internal / $bobot_internal) * 40 : 0;

		$total_skor = $skor_internal_scaled + (20 * $val_thesis) + (40 * $val_a);
		$nilai_akhir = round($total_skor / 100);

		if ($return_details) {
			$kategori_labels = [
				'without_written' => 'Without Written Exam (Alternative Assessment)',
				'with_performance' => 'With Performance Assessment',
				'without_performance' => 'Without Performance Assessment'
			];
			$kat_label = $kategori_labels[$kategori] ?? 'Cambridge Pre-University Thesis (Grade 12)';
			$internal_val = ($bobot_internal > 0) ? round($skor_internal / $bobot_internal, 1) : 0;
			$langkah = "(Internal 40% Ã— {$internal_val}) + (Thesis 20% Ã— " . round($val_thesis, 1) . ") + (Final/Mock 40% Ã— " . round($val_a, 1) . ") = " . round($total_skor / 100, 2) . " â‰ˆ {$nilai_akhir}";
			return [
				'nilai_akhir' => (int)$nilai_akhir,
				'kategori' => $kategori,
				'kategori_label' => $kat_label,
				'bobot' => ['internal' => 40, 'thesis' => 20, 'final' => 40],
				'total_bobot_aktif' => 100,
				'komponen' => ['ut' => round($val_h, 1), 'buzz' => round($val_b, 1), 'mid' => round($val_t, 1), 'final' => round($val_a, 1), 'perf' => round($val_p, 1), 'thesis' => round($val_thesis, 1)],
				'raw' => $total_skor / 100,
				'langkah_hitung' => $langkah,
				'rumus_dasar' => "Internal: 40% | Thesis: 20% | Mock 3 / Final: 40%",
				'penjelasan' => "Cambridge Grade 12 SOP Rule: Internal Assessment 40%, Thesis 20%, Mock 3 / Final Exam 40%."
			];
		}
		return (int)$nilai_akhir;
	}

	// 7. Hitung nilai akhir dengan normalisasi dinamis
	$skor_tertimbang = 0;
	$total_bobot = 0;

	if ($is_pts) {
		// Pada penilaian Mid-Term (PTS):
		// Bobot dasar SOP tetap digunakan tanpa merubah persentase matriks resmi.
		// Sesuai aturan: komponen yang nilainya 0 atau tidak ada tidak dihitung ke dalam bobot pembagi.
		// Ujian Akhir (Final / End-of-Year) belum ada / tidak dihitung pada PTS.

		// UT (Harian)
		if ($bobot['ut'] > 0 && $val_h > 0) {
			$skor_tertimbang += ($bobot['ut'] * $val_h);
			$total_bobot += $bobot['ut'];
		}

		// Mid-Term Exam (PTS)
		if ($bobot['mid'] > 0 && $val_t > 0) {
			$skor_tertimbang += ($bobot['mid'] * $val_t);
			$total_bobot += $bobot['mid'];
		}

		// Buzz Assignment (LMS)
		if ($bobot['buzz'] > 0 && $val_b > 0) {
			$skor_tertimbang += ($bobot['buzz'] * $val_b);
			$total_bobot += $bobot['buzz'];
		}

		// Performance / Alternative Assessment
		if ($bobot['perf'] > 0 && $val_p > 0) {
			$skor_tertimbang += ($bobot['perf'] * $val_p);
			$total_bobot += $bobot['perf'];
		}

		// Catatan: $bobot['final'] tidak pernah dihitung pada periode PTS.
	} else {
		// Pada penilaian Akhir Semester (Final-Term / End-of-Year / PAS):
		// UT
		if ($bobot['ut'] > 0) {
			$skor_tertimbang += ($bobot['ut'] * $val_h);
			$total_bobot += $bobot['ut'];
		}

		// Mid
		if ($bobot['mid'] > 0) {
			$skor_tertimbang += ($bobot['mid'] * $val_t);
			$total_bobot += $bobot['mid'];
		}

		// Final / End-of-Year
		if ($bobot['final'] > 0) {
			$skor_tertimbang += ($bobot['final'] * $val_a);
			$total_bobot += $bobot['final'];
		}

		// Performance / Alternative
		if ($bobot['perf'] > 0) {
			if ($kategori === 'without_written' || $val_p > 0) {
				$skor_tertimbang += ($bobot['perf'] * $val_p);
				$total_bobot += $bobot['perf'];
			}
		}

		// Buzz Assignment: jika ada atau sudah disinkronkan, masukkan bobot Buzz
		if ($bobot['buzz'] > 0) {
			if ($has_buzz || $val_b > 0) {
				$skor_tertimbang += ($bobot['buzz'] * $val_b);
				$total_bobot += $bobot['buzz'];
			} else {
				// Jika belum disinkronkan, jangan kurangi nilai siswa (normalisasi over active weights)
				// Total bobot tetap menggunakan komponen aktif yang ada
			}
		}
	}

	if ($total_bobot <= 0) {
		$total_bobot = 100;
	}

	$raw_nilai = $skor_tertimbang / $total_bobot;
	$nilai_akhir = round($raw_nilai);

	if ($return_details) {
		$kategori_labels = [
			'without_written' => 'Without Written Exam (Alternative Assessment)',
			'with_performance' => 'With Performance Assessment',
			'without_performance' => 'Without Performance Assessment'
		];
		$kat_label = $kategori_labels[$kategori] ?? $kategori;

		$terms = [];
		if ($is_pts) {
			if ($bobot['ut'] > 0 && $val_h > 0) {
				$terms[] = "({$bobot['ut']}% Ã— " . round($val_h, 1) . ")";
			}
			if ($bobot['buzz'] > 0 && $val_b > 0) {
				$terms[] = "({$bobot['buzz']}% Ã— " . round($val_b, 1) . ")";
			}
			if ($bobot['mid'] > 0 && $val_t > 0) {
				$terms[] = "({$bobot['mid']}% Ã— " . round($val_t, 1) . ")";
			}
			if ($bobot['perf'] > 0 && $val_p > 0) {
				$terms[] = "({$bobot['perf']}% Ã— " . round($val_p, 1) . ")";
			}
		} else {
			if ($bobot['ut'] > 0) {
				$terms[] = "({$bobot['ut']}% Ã— " . round($val_h, 1) . ")";
			}
			if ($bobot['buzz'] > 0 && ($has_buzz || $val_b > 0)) {
				$terms[] = "({$bobot['buzz']}% Ã— " . round($val_b, 1) . ")";
			}
			if ($bobot['mid'] > 0) {
				$terms[] = "({$bobot['mid']}% Ã— " . round($val_t, 1) . ")";
			}
			if ($bobot['final'] > 0) {
				$terms[] = "({$bobot['final']}% Ã— " . round($val_a, 1) . ")";
			}
			if ($bobot['perf'] > 0 && ($kategori === 'without_written' || $val_p > 0)) {
				$terms[] = "({$bobot['perf']}% Ã— " . round($val_p, 1) . ")";
			}
		}

		if (empty($terms)) {
			$langkah_hitung = "No assessment scores recorded (Score: 0)";
			$penjelasan = "Assessment components not yet entered.";
		} else {
			$terms_str = implode(" + ", $terms);
			if ($total_bobot < 100) {
				$langkah_hitung = "[ " . $terms_str . " ] / {$total_bobot}% = " . round($skor_tertimbang / 100, 2) . " / " . ($total_bobot / 100) . " = " . round($raw_nilai, 2) . " â‰ˆ {$nilai_akhir}";
				$penjelasan = $is_pts
					? "Mid-Term (PTS) dynamic weighting: Total bobot pembagi aktif adalah {$total_bobot}%. Komponen bernilai 0 atau tidak ada tidak dihitung ke pembagi."
					: "Dynamic weighting active: Active weight total is {$total_bobot}%. Student score is not penalized for unentered/unsynced components.";
			} else {
				$langkah_hitung = $terms_str . " = " . round($raw_nilai, 2) . " â‰ˆ {$nilai_akhir}";
				$penjelasan = "Standard calculation with full 100% SOP weighting.";
			}
		}

		$rumus_dasar = [];
		if ($bobot['ut'] > 0) $rumus_dasar[] = "UT: {$bobot['ut']}%";
		if ($bobot['buzz'] > 0) $rumus_dasar[] = "Buzz: {$bobot['buzz']}%";
		if ($bobot['mid'] > 0) $rumus_dasar[] = "Mid: {$bobot['mid']}%";
		if ($bobot['final'] > 0) $rumus_dasar[] = "Final: {$bobot['final']}%";
		if ($bobot['perf'] > 0) $rumus_dasar[] = ($kategori === 'without_written') ? "Alternative: {$bobot['perf']}%" : "Practical: {$bobot['perf']}%";
		$rumus_dasar_str = implode(" | ", $rumus_dasar);

		return [
			'nilai_akhir' => (int)$nilai_akhir,
			'kategori' => $kategori,
			'kategori_label' => $kat_label,
			'bobot' => $bobot,
			'total_bobot_aktif' => $total_bobot,
			'komponen' => [
				'ut' => round($val_h, 1),
				'buzz' => round($val_b, 1),
				'mid' => round($val_t, 1),
				'final' => round($val_a, 1),
				'perf' => round($val_p, 1)
			],
			'raw' => $raw_nilai,
			'langkah_hitung' => $langkah_hitung,
			'rumus_dasar' => $rumus_dasar_str,
			'penjelasan' => $penjelasan
		];
	}

	return (int)$nilai_akhir;
}

/**
 * Menghitung nilai akhir Keterampilan (Skill) berdasarkan SOP.
 *
 * @param array $components Komponen nilai: ['h' => ..., 'p' => ...]
 * @param int|string $id_or_code_or_name ID Mapel atau kode
 * @param bool $return_details True untuk mengembalikan array rincian audit
 * @return int|array Nilai keterampilan bulat atau array detail
 */
function hitung_nilai_keterampilan_sop($components, $id_or_code_or_name, $return_details = false)
{
	$raw_h = $components['h'] ?? 0;
	$val_h = 0;
	if (is_array($raw_h)) {
		$sum_h = 0;
		$cnt_h = 0;
		foreach ($raw_h as $item) {
			if (is_numeric($item)) {
				$sum_h += (float)$item;
				$cnt_h++;
			} elseif (is_string($item) && strpos($item, '//') !== false) {
				$p = explode('//', $item);
				if (is_numeric($p[0])) {
					$sum_h += (float)$p[0];
					$cnt_h++;
				}
			}
		}
		$val_h = ($cnt_h > 0) ? ($sum_h / $cnt_h) : 0;
	} elseif (is_numeric($raw_h)) {
		$val_h = (float)$raw_h;
	}

	$val_p = (float)($components['p'] ?? $components['perf'] ?? 0);
	$kategori = get_kategori_penilaian_mapel($id_or_code_or_name);

	if ($kategori === 'with_performance') {
		if ($val_p > 0 && $val_h > 0) {
			// Gabungan KD Keterampilan (50%) dan Practical Test (50%)
			$nilai_akhir = (int)round((0.5 * $val_h) + (0.5 * $val_p));
			$langkah = "(50% Ã— " . round($val_h, 1) . ") + (50% Ã— " . round($val_p, 1) . ") = " . round((0.5 * $val_h) + (0.5 * $val_p), 2) . " â‰ˆ {$nilai_akhir}";
		} elseif ($val_p > 0) {
			$nilai_akhir = (int)round($val_p);
			$langkah = "100% Practical Test (" . round($val_p, 1) . ") = {$nilai_akhir}";
		} else {
			$nilai_akhir = (int)round($val_h);
			$langkah = "100% Skills Assessment (KD) (" . round($val_h, 1) . ") = {$nilai_akhir}";
		}
	} else {
		// Mapel without_performance atau without_written: nilai keterampilan murni dari KD Keterampilan
		if ($val_h > 0) {
			$nilai_akhir = (int)round($val_h);
			$langkah = "100% Skills Assessment (KD) (" . round($val_h, 1) . ") = {$nilai_akhir}";
		} elseif ($val_p > 0) {
			$nilai_akhir = (int)round($val_p);
			$langkah = "100% Practical / Alternative (" . round($val_p, 1) . ") = {$nilai_akhir}";
		} else {
			$nilai_akhir = 0;
			$langkah = "No skills assessment scores recorded (Score: 0)";
		}
	}

	if ($return_details) {
		return [
			'nilai_akhir' => (int)$nilai_akhir,
			'kategori' => $kategori,
			'komponen' => [
				'kd' => round($val_h, 1),
				'perf' => round($val_p, 1)
			],
			'langkah_hitung' => $langkah
		];
	}

	return (int)$nilai_akhir;
}

/**
 * Menghitung nilai ledger live untuk satu siswa per mata pelajaran sesuai SOP.
 * Digunakan sebagai fallback kalkulasi pada modul cetak_leger dan view_ledger jika rapor belum dikunci.
 *
 * @param int $id_siswa ID Siswa
 * @param string $tasm Kode TASM (contoh: '20251')
 * @param bool $is_pts True untuk Midterm (PTS), False untuk Final-Term / End-of-Year
 * @param int|string|null $tingkat Jenjang kelas siswa (misal: 7, 8, 9, 10, 11, 12)
 * @param bool $return_details True untuk menyertakan array rincian audit komponen & rumus
 * @return array ['np' => [id_mapel => nilai, ...], 'nk' => [id_mapel => nilai, ...]]
 */
function get_live_ledger_scores_siswa($id_siswa, $tasm, $is_pts = false, $tingkat = null, $return_details = false)
{
	$sem = (int)substr($tasm, 4, 1);
	if ($sem === 0) { $sem = 1; }

	// 1. Ambil data nilai pengetahuan
	$ambil_np = get_nilai_utama('t_nilai', $id_siswa, $tasm, $is_pts);
	$ambil_uts = get_nilai_uts('t_nilai', $id_siswa, $tasm, $is_pts);

	$mapel_comp_p = [];
	foreach ($ambil_np as $row) {
		$mid = (int)$row['idmapel'];
		if (!$mid) continue;
		if (!isset($mapel_comp_p[$mid])) {
			$mapel_comp_p[$mid] = ['h' => [], 't' => 0, 'a' => 0, 'p' => 0, 'b' => 0];
		}
		if ($row['jenis'] === 'h') {
			$mapel_comp_p[$mid]['h'][] = $row['nilai'];
		}
	}
	foreach ($ambil_uts as $row) {
		$mid = (int)$row['idmapel'];
		if (!$mid) continue;
		if (!isset($mapel_comp_p[$mid])) {
			$mapel_comp_p[$mid] = ['h' => [], 't' => 0, 'a' => 0, 'p' => 0, 'b' => 0];
		}
		if (in_array($row['jenis'], ['t', 'a', 'p', 'b'], true)) {
			$mapel_comp_p[$mid][$row['jenis']] = (float)$row['nilai'];
		}
	}

	$scores_p = [];
	$details_p = [];
	foreach ($mapel_comp_p as $mid => $comp) {
		if ($return_details) {
			$det = hitung_nilai_sop($comp, $mid, $sem, $is_pts, $tingkat, true);
			$scores_p[$mid] = $det['nilai_akhir'];
			$details_p[$mid] = $det;
		} else {
			$scores_p[$mid] = hitung_nilai_sop($comp, $mid, $sem, $is_pts, $tingkat);
		}
	}

	// 2. Ambil data nilai keterampilan
	$ambil_nk = get_nilai_utama('t_nilai_ket', $id_siswa, $tasm, $is_pts);
	$ambil_nkuts = get_nilai_uts('t_nilai_ket', $id_siswa, $tasm, $is_pts);

	$mapel_comp_k = [];
	foreach ($ambil_nk as $row) {
		$mid = (int)$row['idmapel'];
		if (!$mid) continue;
		if (!isset($mapel_comp_k[$mid])) {
			$mapel_comp_k[$mid] = ['h' => [], 'p' => 0];
		}
		if ($row['jenis'] === 'h') {
			$mapel_comp_k[$mid]['h'][] = $row['nilai'];
		}
	}
	foreach ($ambil_nkuts as $row) {
		$mid = (int)$row['idmapel'];
		if (!$mid) continue;
		if (!isset($mapel_comp_k[$mid])) {
			$mapel_comp_k[$mid] = ['h' => [], 'p' => 0];
		}
		if ($row['jenis'] === 'p') {
			$mapel_comp_k[$mid]['p'] = (float)$row['nilai'];
		}
	}

	foreach ($mapel_comp_k as $mid => &$comp) {
		if (empty($comp['p']) && !empty($mapel_comp_p[$mid]['p'])) {
			$comp['p'] = (float)$mapel_comp_p[$mid]['p'];
		}
	}
	unset($comp);

	$scores_k = [];
	$details_k = [];
	foreach ($mapel_comp_k as $mid => $comp) {
		if ($return_details) {
			$det_k = hitung_nilai_keterampilan_sop($comp, $mid, true);
			$scores_k[$mid] = $det_k['nilai_akhir'];
			$details_k[$mid] = $det_k;
		} else {
			$scores_k[$mid] = hitung_nilai_keterampilan_sop($comp, $mid);
		}
	}

	if ($return_details) {
		return [
			'np' => $scores_p,
			'nk' => $scores_k,
			'details_p' => $details_p,
			'details_k' => $details_k
		];
	}

	return [
		'np' => $scores_p,
		'nk' => $scores_k
	];
}
