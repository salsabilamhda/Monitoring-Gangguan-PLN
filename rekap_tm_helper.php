<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/kodej_helper.php';
require_once __DIR__ . '/proses_fco.php';
require_once __DIR__ . '/proses_monitoring_all.php';

/**
 * Pastikan tabel pengaturan ketentuan kategori Rekap Gangguan TM tersedia.
 */
function ensure_pengaturan_rekap_tm_table() {
    $sql = "CREATE TABLE IF NOT EXISTS `pengaturan_rekap_tm` (
        `id` INT(11) NOT NULL PRIMARY KEY,
        `operator` VARCHAR(5) NOT NULL DEFAULT '>',
        `nilai_batas` DOUBLE NOT NULL DEFAULT 2,
        `satuan` VARCHAR(10) NOT NULL DEFAULT 'menit',
        `label_benar` VARCHAR(50) NOT NULL DEFAULT 'Permanen',
        `label_salah` VARCHAR(50) NOT NULL DEFAULT 'Temporer',
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    @mysql_query($sql);

    $q = @mysql_query("SELECT id FROM pengaturan_rekap_tm WHERE id = 1 LIMIT 1");
    if (!$q || mysql_num_rows($q) === 0) {
        @mysql_query("INSERT INTO pengaturan_rekap_tm (id, operator, nilai_batas, satuan, label_benar, label_salah)
                      VALUES (1, '>', 2, 'menit', 'Permanen', 'Temporer')");
    }
}

/**
 * Ambil ketentuan kategori aktif dari database.
 */
function get_pengaturan_rekap_tm() {
    ensure_pengaturan_rekap_tm_table();
    $default = [
        'operator' => '>',
        'nilai_batas' => 2.0,
        'satuan' => 'menit',
        'label_benar' => 'Permanen',
        'label_salah' => 'Temporer'
    ];
    $q = @mysql_query("SELECT * FROM pengaturan_rekap_tm WHERE id = 1 LIMIT 1");
    if ($q && $r = @mysql_fetch_assoc($q)) {
        $op = in_array($r['operator'], ['>', '>=', '<', '<='], true) ? $r['operator'] : '>';
        $satuan = in_array($r['satuan'], ['menit', 'detik'], true) ? $r['satuan'] : 'menit';
        return [
            'operator' => $op,
            'nilai_batas' => (float)$r['nilai_batas'],
            'satuan' => $satuan,
            'label_benar' => !empty($r['label_benar']) ? $r['label_benar'] : 'Permanen',
            'label_salah' => !empty($r['label_salah']) ? $r['label_salah'] : 'Temporer'
        ];
    }
    return $default;
}

/**
 * Simpan perubahan ketentuan kategori ke database.
 */
function save_pengaturan_rekap_tm($operator, $nilai_batas, $satuan, $label_benar = 'Permanen', $label_salah = 'Temporer') {
    ensure_pengaturan_rekap_tm_table();
    $op = in_array($operator, ['>', '>=', '<', '<='], true) ? $operator : '>';
    $val = max(0, (float)str_replace(',', '.', (string)$nilai_batas));
    $sat = in_array($satuan, ['menit', 'detik'], true) ? $satuan : 'menit';
    $lb = trim((string)$label_benar) !== '' ? trim((string)$label_benar) : 'Permanen';
    $ls = trim((string)$label_salah) !== '' ? trim((string)$label_salah) : 'Temporer';

    $op_esc = mysql_real_escape_string($op);
    $sat_esc = mysql_real_escape_string($sat);
    $lb_esc = mysql_real_escape_string($lb);
    $ls_esc = mysql_real_escape_string($ls);

    return @mysql_query("REPLACE INTO pengaturan_rekap_tm (id, operator, nilai_batas, satuan, label_benar, label_salah)
                         VALUES (1, '$op_esc', $val, '$sat_esc', '$lb_esc', '$ls_esc')");
}

/**
 * Evaluasi kategori (Permanen / Temporer) berdasarkan durasi (menit desimal) dan aturan aktif.
 */
function evaluasi_kategori_tm($durasi_menit, $rule) {
    if ($durasi_menit === null) {
        return $rule['label_salah'];
    }
    $batas_menit = ($rule['satuan'] === 'detik')
        ? ((float)$rule['nilai_batas'] / 60.0)
        : (float)$rule['nilai_batas'];

    $cond = false;
    switch ($rule['operator']) {
        case '>':
            $cond = ($durasi_menit > $batas_menit);
            break;
        case '>=':
            $cond = ($durasi_menit >= $batas_menit);
            break;
        case '<':
            $cond = ($durasi_menit < $batas_menit);
            break;
        case '<=':
            $cond = ($durasi_menit <= $batas_menit);
            break;
        default:
            $cond = ($durasi_menit > $batas_menit);
            break;
    }
    return $cond ? $rule['label_benar'] : $rule['label_salah'];
}

/**
 * Normalisasi kode gangguan J untuk pencocokan VLOOKUP lintas tabel (mengabaikan tanda * dan spasi).
 */
function normalize_kode_tm($kode) {
    $clean = strtoupper(trim((string)$kode));
    $clean = str_replace(['*', ' '], '', $clean);
    return $clean;
}

/**
 * Nama bulan Bahasa Indonesia dari angka bulan (1-12).
 */
function nama_bulan_indo_tm($month_num) {
    $map = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $m = (int)$month_num;
    return isset($map[$m]) ? $map[$m] : '-';
}

/**
 * Format angka durasi menit desimal ala Excel Indonesia (contoh: 1, 2,85, 164,4, 103,1833333).
 */
function format_durasi_desimal_id($val) {
    if ($val === null || $val === '') {
        return '-';
    }
    $num = (float)$val;
    if (abs($num - round($num)) < 1e-9) {
        return (string)(int)round($num);
    }
    $formatted = number_format($num, 7, ',', '');
    $formatted = rtrim(rtrim($formatted, '0'), ',');
    return $formatted;
}

/**
 * Bersihkan nama Recloser/Keypoint dari awalan REC / PMCB / LBS agar tampil seperti Excel (misal: PMCB BANGER -> BANGER).
 */
function clean_recloser_name_tm($raw_kp) {
    $kp = trim((string)$raw_kp);
    if ($kp === '') {
        return '';
    }
    $stripped = preg_replace('/^(RECL-PMCB|RECLOSER|RECL|REC|PMCB|LBS|FCO)\s+/i', '', $kp);
    $stripped = trim((string)$stripped);
    return ($stripped !== '') ? $stripped : $kp;
}

/**
 * Map kode unit / nama unit menjadi nama ULP bersih untuk Tier 1 (Rekap Kode J).
 */
function clean_ulp_kodej_tm($unit_code, $uraian_unit) {
    $u = trim((string)$uraian_unit);
    if ($u !== '') {
        $stripped = trim((string)preg_replace('/^ULP\s+/i', '', $u));
        if ($stripped !== '') {
            return strtoupper($stripped);
        }
    }
    $code = trim((string)$unit_code);
    $fallback = [
        '51540' => 'PONOROGO',
        '51541' => 'BALONG',
        '51542' => 'PACITAN',
        '51543' => 'TRENGGALEK',
        '5125'  => 'PONOROGO',
        '5152'  => 'PONOROGO'
    ];
    return isset($fallback[$code]) ? $fallback[$code] : strtoupper($code);
}

/**
 * Bangun peta VLOOKUP dari 3 tabel:
 * 1. Rekap Gangguan Kode J (rekap_gangguan_kode_j)
 * 2. Rekap FCO (data_fco)
 * 3. Rekap Monitoring All (data_monitoring_all)
 */
function build_rekap_tm_lookup_maps() {
    ensureRekapKodeJTable();
    ensure_data_fco_table();
    ensure_data_monitoring_all_table();

    $map_kodej = [];
    $v_rekap_kodej = getRekapKodeJViewSubquery();
    $q1 = @mysql_query("SELECT kodegangguan, unit, uraian, penyulang, uraianpenyul, kat_gangguan, keterangan, tglgangguan, tglmasuk
                        FROM $v_rekap_kodej
                        ORDER BY idgangguan DESC");
    if ($q1) {
        while ($r1 = mysql_fetch_assoc($q1)) {
            $key = normalize_kode_tm($r1['kodegangguan']);
            if ($key === '' || isset($map_kodej[$key])) {
                continue;
            }
            $kat = strtoupper(trim((string)$r1['kat_gangguan']));
            $ket_kp = trim((string)$r1['keterangan']);

            if ($kat === 'PMT') {
                $switching = 'PMT';
                $recloser = '';
            } else {
                if (stripos($ket_kp, 'CO TRAFO') === 0) {
                    $switching = 'CO Trafo';
                    $recloser = '';
                } elseif (stripos($ket_kp, 'CO BRANCH') === 0) {
                    $switching = 'CO Branch';
                    $recloser = '';
                } elseif (stripos($ket_kp, 'FCO') === 0) {
                    $switching = 'FCO';
                    $recloser = clean_recloser_name_tm($ket_kp);
                } else {
                    $switching = 'RECL-PMCB';
                    $recloser = clean_recloser_name_tm($ket_kp);
                }
            }

            $penyulang = trim((string)$r1['uraianpenyul']) !== ''
                ? trim((string)$r1['uraianpenyul'])
                : trim((string)$r1['penyulang']);

            $map_kodej[$key] = [
                'kode_asli' => rtrim(trim((string)$r1['kodegangguan']), '*'),
                'ulp' => clean_ulp_kodej_tm($r1['unit'], $r1['uraian']),
                'switching' => $switching,
                'penyulang' => $penyulang,
                'recloser' => $recloser,
                'tgl_gangguan' => $r1['tglgangguan'],
                'tgl_nyala' => $r1['tglmasuk'],
                'sumber_atribut' => 'Rekap Kode J'
            ];
        }
    }

    $map_fco = [];
    $q2 = @mysql_query("SELECT * FROM data_fco WHERE COALESCE(TRIM(kode_j_apkt), '') != '' ORDER BY id DESC");
    if ($q2) {
        while ($r2 = mysql_fetch_assoc($q2)) {
            $key = normalize_kode_tm($r2['kode_j_apkt']);
            if ($key === '' || isset($map_fco[$key])) {
                continue;
            }
            $raw_ulp = trim((string)((isset($r2['ulp']) ? $r2['ulp'] : '')));
            if ($raw_ulp === '') {
                $raw_ulp = trim((string)((isset($r2['up3']) ? $r2['up3'] : '')));
            }
            $ulp_fco = trim((string)preg_replace('/^ULP\s+/i', '', $raw_ulp));
            if ($ulp_fco === '') {
                $ulp_fco = $raw_ulp;
            }

            $raw_sw = trim((string)((isset($r2['switching']) ? $r2['switching'] : '')));
            if ($raw_sw !== '') {
                $switching_fco = $raw_sw;
            } else {
                $raw_fco_jenis = trim((string)$r2['fco_branch_trafo']);
                $upper_jenis = strtoupper($raw_fco_jenis);
                if ($upper_jenis === 'TRAFO' || $upper_jenis === 'CO TRAFO') {
                    $switching_fco = 'CO Trafo';
                } elseif ($upper_jenis === 'BRANCH' || $upper_jenis === 'CO BRANCH' || strpos($upper_jenis, 'JARINGAN') !== false) {
                    $switching_fco = 'CO Jaringan';
                } else {
                    $switching_fco = 'CO Trafo';
                }
            }

            $tgl_ggn_fco = '';
            $tgl_nyala_fco = '';
            if (!empty($r2['tanggal'])) {
                $tgl_ggn_fco = $r2['tanggal'] . ' ' . (!empty($r2['jam_gangguan']) ? $r2['jam_gangguan'] : '00:00:00');
                if (!empty($r2['jam_normal'])) {
                    $t_base = strtotime($tgl_ggn_fco);
                    $t_norm = strtotime($r2['tanggal'] . ' ' . $r2['jam_normal']);
                    if ($t_base !== false && $t_norm !== false && $t_norm < $t_base) {
                        $t_norm += 86400;
                    }
                    $tgl_nyala_fco = ($t_norm !== false) ? date('Y-m-d H:i:s', $t_norm) : '';
                }
            }

            $map_fco[$key] = [
                'kode_asli' => rtrim(trim((string)$r2['kode_j_apkt']), '*'),
                'ulp' => $ulp_fco,
                'switching' => $switching_fco,
                'penyulang' => trim((string)$r2['penyulang']),
                'recloser' => '',
                'tgl_gangguan' => $tgl_ggn_fco,
                'tgl_nyala' => $tgl_nyala_fco,
                'sumber_atribut' => 'Rekap FCO'
            ];
        }
    }

    return [
        'kodej' => $map_kodej,
        'fco' => $map_fco
    ];
}

/**
 * Pastikan tabel override manual Rekap Gangguan TM tersedia.
 * Menyimpan edit manual admin (ULP, Switching, Penyulang, Recloser, Waktu) & status hapus.
 */
function ensure_rekap_tm_override_table() {
    $sql = "CREATE TABLE IF NOT EXISTS `rekap_gangguan_tm_override` (
        `kode_norm` VARCHAR(60) NOT NULL PRIMARY KEY,
        `no_gangguan` VARCHAR(60) NOT NULL,
        `ulp` VARCHAR(100) DEFAULT NULL,
        `switching` VARCHAR(100) DEFAULT NULL,
        `penyulang` VARCHAR(150) DEFAULT NULL,
        `recloser` VARCHAR(150) DEFAULT NULL,
        `tgl_gangguan` DATETIME DEFAULT NULL,
        `tgl_nyala` DATETIME DEFAULT NULL,
        `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    return @mysql_query($sql);
}

/**
 * Ambil seluruh override manual & status hapus untuk Rekap Gangguan TM.
 */
function get_rekap_tm_overrides() {
    ensure_rekap_tm_override_table();
    $map = [];
    $q = @mysql_query("SELECT * FROM rekap_gangguan_tm_override");
    if ($q) {
        while ($r = mysql_fetch_assoc($q)) {
            $map[$r['kode_norm']] = $r;
        }
    }
    return $map;
}

/**
 * Simpan edit manual admin untuk satu No. Gangguan TM.
 */
function save_rekap_tm_override($no_gangguan, $ulp, $switching, $penyulang, $recloser, $tgl_gangguan = '', $tgl_nyala = '') {
    ensure_rekap_tm_override_table();
    $kode_norm = normalize_kode_tm($no_gangguan);
    if ($kode_norm === '') return false;

    $kn_sql = "'" . mysql_real_escape_string($kode_norm) . "'";
    $ng_sql = "'" . mysql_real_escape_string(trim((string)$no_gangguan)) . "'";
    $ulp_sql = ($ulp !== '') ? ("'" . mysql_real_escape_string($ulp) . "'") : 'NULL';
    $sw_sql = ($switching !== '') ? ("'" . mysql_real_escape_string($switching) . "'") : 'NULL';
    $peny_sql = ($penyulang !== '') ? ("'" . mysql_real_escape_string($penyulang) . "'") : 'NULL';
    $rec_sql = ($recloser !== '') ? ("'" . mysql_real_escape_string($recloser) . "'") : 'NULL';

    $tg_norm = normalize_datetime_input($tgl_gangguan);
    $tn_norm = normalize_datetime_input($tgl_nyala);
    $tg_sql = ($tg_norm !== '') ? ("'" . mysql_real_escape_string($tg_norm) . "'") : 'NULL';
    $tn_sql = ($tn_norm !== '') ? ("'" . mysql_real_escape_string($tn_norm) . "'") : 'NULL';

    $sql = "REPLACE INTO rekap_gangguan_tm_override
            (kode_norm, no_gangguan, ulp, switching, penyulang, recloser, tgl_gangguan, tgl_nyala, is_deleted)
            VALUES ($kn_sql, $ng_sql, $ulp_sql, $sw_sql, $peny_sql, $rec_sql, $tg_sql, $tn_sql, 0)";
    return (bool)mysql_query($sql);
}

/**
 * Tandai satu No. Gangguan TM sebagai dihapus dari Rekap Gangguan TM.
 */
function delete_rekap_tm_override($no_gangguan) {
    ensure_rekap_tm_override_table();
    $kode_norm = normalize_kode_tm($no_gangguan);
    if ($kode_norm === '') return false;

    $kn_sql = "'" . mysql_real_escape_string($kode_norm) . "'";
    $ng_sql = "'" . mysql_real_escape_string(trim((string)$no_gangguan)) . "'";
    $sql = "INSERT INTO rekap_gangguan_tm_override (kode_norm, no_gangguan, is_deleted)
            VALUES ($kn_sql, $ng_sql, 1)
            ON DUPLICATE KEY UPDATE is_deleted = 1";
    return (bool)mysql_query($sql);
}
