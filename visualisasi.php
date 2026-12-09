<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Prevent aggressive browser/iframe caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

include "connect.php";

// Fetch distinct years from database for filter dropdown
$years = [];
$qy = mysql_query("SELECT DISTINCT YEAR(tglgangguan) as tahun FROM datagangguan WHERE tglgangguan > '2000-01-01 00:00:00' ORDER BY tahun DESC");
while ($ry = mysql_fetch_assoc($qy)) {
    if ($ry['tahun'] > 2000) {
        $years[] = $ry['tahun'];
    }
}
if (empty($years)) {
    $years[] = date('Y');
}

// Fetch units for filter dropdown
$units = [];
$qu = mysql_query("SELECT * FROM kodeunit ORDER BY uraian ASC");
while ($ru = mysql_fetch_assoc($qu)) {
    $units[] = $ru;
}

// Setup Filters
$selected_tahun = isset($_REQUEST['tahun']) ? $_REQUEST['tahun'] : 'ALL';
$selected_bulan = isset($_REQUEST['bulan']) ? $_REQUEST['bulan'] : 'ALL';
$selected_unit = isset($_REQUEST['unit']) ? $_REQUEST['unit'] : 'ALL';

$month_names = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

// Construct WHERE clauses
$where_clauses = ["g.tglgangguan > '2000-01-01 00:00:00'"];
$where_clauses_no_month = ["g.tglgangguan > '2000-01-01 00:00:00'"];

if ($selected_tahun !== 'ALL' && !empty($selected_tahun)) {
    $where_clauses[] = "YEAR(g.tglgangguan) = '" . mysql_real_escape_string($selected_tahun) . "'";
    $where_clauses_no_month[] = "YEAR(g.tglgangguan) = '" . mysql_real_escape_string($selected_tahun) . "'";
}
if ($selected_bulan !== 'ALL' && !empty($selected_bulan)) {
    $where_clauses[] = "MONTH(g.tglgangguan) = '" . mysql_real_escape_string($selected_bulan) . "'";
}
$is_all_unit = ($selected_unit === 'ALL' || empty($selected_unit) || $selected_unit === '5125' || $selected_unit === '5152');
if (!$is_all_unit) {
    if ($selected_unit === '51540') {
        $where_clauses[] = "(g.unit = '51540' OR g.unit = '5125' OR g.unit = '5152')";
        $where_clauses_no_month[] = "(g.unit = '51540' OR g.unit = '5125' OR g.unit = '5152')";
    } else {
        $where_clauses[] = "g.unit = '" . mysql_real_escape_string($selected_unit) . "'";
        $where_clauses_no_month[] = "g.unit = '" . mysql_real_escape_string($selected_unit) . "'";
    }
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

$where_sql_no_month = "";
if (count($where_clauses_no_month) > 0) {
    $where_sql_no_month = "WHERE " . implode(" AND ", $where_clauses_no_month);
}

// 1. Overview Cards Data
// Total Gangguan
$q_total = mysql_query("SELECT COUNT(*) as total FROM datagangguan g $where_sql");
$r_total = mysql_fetch_assoc($q_total);
$total_gangguan = $r_total['total'];

// Total PMT (Permanen)
$pmt_clauses = $where_clauses;
$pmt_clauses[] = "g.kategorigangguan = 'PERMANEN'";
$pmt_where_sql = "WHERE " . implode(" AND ", $pmt_clauses);
$q_pmt = mysql_query("SELECT COUNT(*) as total FROM datagangguan g $pmt_where_sql");
$r_pmt = mysql_fetch_assoc($q_pmt);
$total_pmt = $r_pmt['total'];

// Total REC (Temporer)
$rec_clauses = $where_clauses;
$rec_clauses[] = "g.kategorigangguan = 'TEMPORER'";
$rec_where_sql = "WHERE " . implode(" AND ", $rec_clauses);
$q_rec = mysql_query("SELECT COUNT(*) as total FROM datagangguan g $rec_where_sql");
$r_rec = mysql_fetch_assoc($q_rec);
$total_rec = $r_rec['total'];

// Top Cause
$q_top_cause = mysql_query("
    SELECT j.uraianjenisgangguan, COUNT(*) as jumlah 
    FROM datagangguan g 
    JOIN kodejenisgangguan j ON g.jeniskode = j.idjenisgangguan 
    $where_sql 
    GROUP BY g.jeniskode, j.uraianjenisgangguan 
    ORDER BY jumlah DESC 
    LIMIT 1
");
$r_top_cause = mysql_fetch_assoc($q_top_cause);
$top_cause = isset($r_top_cause['uraianjenisgangguan']) ? $r_top_cause['uraianjenisgangguan'] : '-';
$top_cause_count = isset($r_top_cause['jumlah']) ? $r_top_cause['jumlah'] : 0;

// Top Weather
$q_top_weather = mysql_query("
    SELECT c.uraiancuaca, COUNT(*) as jumlah 
    FROM datagangguan g 
    JOIN kodecuaca c ON g.cuacakode = c.idcuaca 
    $where_sql 
    GROUP BY g.cuacakode, c.uraiancuaca 
    ORDER BY jumlah DESC 
    LIMIT 1
");
$r_top_weather = mysql_fetch_assoc($q_top_weather);
$top_weather = isset($r_top_weather['uraiancuaca']) ? $r_top_weather['uraiancuaca'] : '-';

// 1b. Data Visualisasi Penyebab Gangguan (Pie Chart Sesuai Standar Template Excel PLN)
$std_penyebab_order = [
    'TIDAK DITEMUKAN',
    'PERALATAN',
    'PIHAK KE 3',
    'POHON',
    'BENCANA ALAM',
    'TIANG',
    'HEWAN',
    'LAYANGAN',
    'TRAFO'
];

$penyebab_palette = [
    'TIDAK DITEMUKAN' => '#4472c4', // Excel Royal Blue
    'PERALATAN'       => '#ed7d31', // Excel Warm Orange
    'PIHAK KE 3'      => '#a5a5a5', // Excel Grey
    'POHON'           => '#ffc000', // Excel Gold / Yellow
    'BENCANA ALAM'    => '#5b9bd5', // Excel Light Blue
    'TIANG'           => '#70ad47', // Excel Green
    'HEWAN'           => '#264478', // Excel Navy Blue
    'LAYANGAN'        => '#9e480e', // Excel Brown
    'TRAFO'           => '#636363'  // Excel Dark Slate / Grey
];

$penyebab_counts = array_fill_keys($std_penyebab_order, 0);

if (!function_exists('normalisasi_penyebab_gangguan')) {
    function normalisasi_penyebab_gangguan($raw_name) {
        $clean = strtoupper(trim($raw_name));
        
        if (in_array($clean, ['FORCE MAYOR', 'FORCE MAJEURE', 'BENCANA ALAM', 'PETIR', 'BANJIR', 'LONGSOR', 'CUACA BURUK', 'ANGIN'])) {
            return 'BENCANA ALAM';
        }
        if (in_array($clean, ['PIHAK KE-3', 'PIHAK KE 3', 'PIHAK KETIGA', 'BALON', 'BANGUNAN', 'BALIHO', 'TRUK', 'KENDARAAN'])) {
            return 'PIHAK KE 3';
        }
        if (in_array($clean, [
            'PERALATAN', 'KONDUKTOR', 'CO BRANCH', 'KABEL', 'ARRESTER', 
            'TERMINASI', 'JOINTING', 'DS LBS', 'CTPT METER EXIM', 'AVR KAPASITOR', 
            'ISOLATOR', 'FUSE', 'JUMPER', 'KONEKTOR'
        ])) {
            return 'PERALATAN';
        }
        if (strpos($clean, 'POHON') !== false || $clean === 'RANTING' || $clean === 'DAHAN') {
            return 'POHON';
        }
        if (strpos($clean, 'HEWAN') !== false || in_array($clean, ['BINATANG', 'BURUNG', 'KELELAWAR', 'TUPAI', 'ULAR', 'KUCING', 'KODOK'])) {
            return 'HEWAN';
        }
        if (strpos($clean, 'LAYANG') !== false) {
            return 'LAYANGAN';
        }
        if (strpos($clean, 'TRAFO') !== false || strpos($clean, 'TRANSFORMATOR') !== false) {
            return 'TRAFO';
        }
        if (strpos($clean, 'TIANG') !== false) {
            return 'TIANG';
        }
        if (empty($clean) || in_array($clean, ['TIDAK DITEMUKAN', 'TIDAK TERENCANA', 'NIHIL', '-', 'NONE', 'NULL', 'NORMAL', 'AMAN'])) {
            return 'TIDAK DITEMUKAN';
        }
        return $clean;
    }
}

$q_penyebab = mysql_query("
    SELECT 
        COALESCE(NULLIF(TRIM(j.uraianjenisgangguan), ''), NULLIF(TRIM(g.jeniskode), ''), 'TIDAK DITEMUKAN') as nama_jenis,
        COUNT(*) as jumlah
    FROM datagangguan g
    LEFT JOIN kodejenisgangguan j ON g.jeniskode = j.idjenisgangguan
    $where_sql
    GROUP BY g.jeniskode, j.uraianjenisgangguan
");

if ($q_penyebab) {
    while ($rp = mysql_fetch_assoc($q_penyebab)) {
        $mapped_cat = normalisasi_penyebab_gangguan($rp['nama_jenis']);
        $cnt = (int)$rp['jumlah'];
        if (isset($penyebab_counts[$mapped_cat])) {
            $penyebab_counts[$mapped_cat] += $cnt;
        } else {
            $penyebab_counts[$mapped_cat] = $cnt;
            if (!isset($penyebab_palette[$mapped_cat])) {
                $penyebab_palette[$mapped_cat] = '#888888';
            }
        }
    }
}

$penyebab_total = array_sum($penyebab_counts);

$penyebab_chart_labels = [];
$penyebab_chart_data = [];
$penyebab_chart_colors = [];

foreach ($penyebab_counts as $cat_key => $cnt_val) {
    if ($cnt_val > 0 || $penyebab_total == 0) {
        $penyebab_chart_labels[] = $cat_key;
        $penyebab_chart_data[]   = $cnt_val;
        $penyebab_chart_colors[] = isset($penyebab_palette[$cat_key]) ? $penyebab_palette[$cat_key] : '#6c757d';
    }
}

// 2. Data Top ULP Gangguan Permanen & Temporer
$ulp_map = [
    'TGK' => ['label' => 'TGK', 'permanen' => 0, 'temporer' => 0, 'total' => 0],
    'PNG' => ['label' => 'PNG', 'permanen' => 0, 'temporer' => 0, 'total' => 0],
    'PCT' => ['label' => 'PCT', 'permanen' => 0, 'temporer' => 0, 'total' => 0],
    'BLG' => ['label' => 'BLG', 'permanen' => 0, 'temporer' => 0, 'total' => 0],
];

$q_ulp_stats = mysql_query("
    SELECT COALESCE(u.uraian, g.unit) as uraian, g.unit,
           SUM(CASE WHEN UPPER(TRIM(g.kategorigangguan)) = 'PERMANEN' THEN 1 ELSE 0 END) as permanen,
           SUM(CASE WHEN UPPER(TRIM(g.kategorigangguan)) = 'TEMPORER' THEN 1 ELSE 0 END) as temporer,
           COUNT(*) as total_all
    FROM datagangguan g
    LEFT JOIN kodeunit u ON TRIM(g.unit) = TRIM(u.kodeunit)
    $where_sql
    GROUP BY g.unit, u.uraian
    ORDER BY total_all DESC
");

if ($q_ulp_stats) {
    while ($row = mysql_fetch_assoc($q_ulp_stats)) {
        $unit_val = trim($row['unit']);
        if ($unit_val === '' || $unit_val === null) continue;

        $name = !empty($row['uraian']) ? $row['uraian'] : $unit_val;
        $upper = strtoupper($name);
        $short = '';
        if (strpos($upper, 'TRENGGALEK') !== false || $unit_val === '51543') $short = 'TGK';
        elseif (strpos($upper, 'PACITAN') !== false || $unit_val === '51542') $short = 'PCT';
        elseif (strpos($upper, 'BALONG') !== false || $unit_val === '51541') $short = 'BLG';
        elseif (strpos($upper, 'PONOROGO') !== false || $unit_val === '51540' || $unit_val === '5125' || $unit_val === '5152') $short = 'PNG';
        else continue;

        $p = (int)$row['permanen'];
        $t = (int)$row['temporer'];

        if (isset($ulp_map[$short])) {
            $ulp_map[$short]['permanen'] += $p;
            $ulp_map[$short]['temporer'] += $t;
            $ulp_map[$short]['total'] += ($p + $t);
        }
    }
}

// Urutkan ULP berdasarkan total gangguan (seperti pada Excel)
uasort($ulp_map, function($a, $b) {
    if ($b['total'] === $a['total']) return 0;
    return ($b['total'] > $a['total']) ? 1 : -1;
});

$ulp_stats = [];
$ulp_labels = [];
$ulp_permanen = [];
$ulp_temporer = [];
foreach ($ulp_map as $item) {
    $ulp_stats[] = $item;
    $ulp_labels[] = $item['label'];
    $ulp_permanen[] = $item['permanen'];
    $ulp_temporer[] = $item['temporer'];
}

// 3. Data Gangguan Permanen & Temporer per ULP Bulanan
$chart_ulps = ['PNG', 'BLG', 'PCT', 'TGK', 'UP3 PNG'];

$monthly_data_pmt = [];
$monthly_data_rec = [];
$available_months = [];

$q_monthly_ulp = mysql_query("
    SELECT g.unit, COALESCE(u.uraian, g.unit) as uraian, MONTH(g.tglgangguan) as bulan,
           SUM(CASE WHEN UPPER(TRIM(g.kategorigangguan)) = 'PERMANEN' THEN 1 ELSE 0 END) as permanen,
           SUM(CASE WHEN UPPER(TRIM(g.kategorigangguan)) = 'TEMPORER' THEN 1 ELSE 0 END) as temporer
    FROM datagangguan g
    LEFT JOIN kodeunit u ON TRIM(g.unit) = TRIM(u.kodeunit)
    $where_sql_no_month
    GROUP BY g.unit, u.uraian, MONTH(g.tglgangguan)
");
while ($row = mysql_fetch_assoc($q_monthly_ulp)) {
    $raw_unit = trim($row['unit']);
    $raw_name = strtoupper($row['uraian']);
    $mapped_name = '';

    if ($raw_unit === '51540' || strpos($raw_name, 'PONOROGO') !== false) {
        $mapped_name = 'PNG';
    } elseif ($raw_unit === '51541' || strpos($raw_name, 'BALONG') !== false) {
        $mapped_name = 'BLG';
    } elseif ($raw_unit === '51542' || strpos($raw_name, 'PACITAN') !== false) {
        $mapped_name = 'PCT';
    } elseif ($raw_unit === '51543' || strpos($raw_name, 'TRENGGALEK') !== false) {
        $mapped_name = 'TGK';
    }

    if ($mapped_name === '') continue;

    $bulan = (int)$row['bulan'];
    $available_months[$bulan] = true;
    
    if (!isset($monthly_data_pmt[$mapped_name])) $monthly_data_pmt[$mapped_name] = [];
    if (!isset($monthly_data_rec[$mapped_name])) $monthly_data_rec[$mapped_name] = [];
    
    $monthly_data_pmt[$mapped_name][$bulan] = (int)$row['permanen'];
    $monthly_data_rec[$mapped_name][$bulan] = (int)$row['temporer'];
}

// Hitung UP3 PNG sebagai akumulasi penjumlahan (SUM) dari ke-4 ULP per bulan
foreach ($available_months as $bulan => $v_m) {
    $sum_pmt = 0;
    $sum_rec = 0;
    foreach (['PNG', 'BLG', 'PCT', 'TGK'] as $u) {
        $sum_pmt += isset($monthly_data_pmt[$u][$bulan]) ? $monthly_data_pmt[$u][$bulan] : 0;
        $sum_rec += isset($monthly_data_rec[$u][$bulan]) ? $monthly_data_rec[$u][$bulan] : 0;
    }
    $monthly_data_pmt['UP3 PNG'][$bulan] = $sum_pmt;
    $monthly_data_rec['UP3 PNG'][$bulan] = $sum_rec;
}

ksort($available_months);
$available_months_keys = array_keys($available_months);
if (empty($available_months_keys)) {
    $available_months_keys = [(int)date('m')];
}

$month_abbrev = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agt', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$datasets_pmt = [];
$datasets_rec = [];

$colors_monthly = [
    1 => '#242c6d', // Jan
    2 => '#fd7e14', // Feb
    3 => '#6c757d', // Mar
    4 => '#ffc107', // Apr
    5 => '#17a2b8', // Mei
    6 => '#28a745', // Jun
    7 => '#e83e8c', // Jul
    8 => '#dc3545', // Agt
    9 => '#20c997', // Sep
    10 => '#6610f2', // Okt
    11 => '#a83e8c', // Nov
    12 => '#555555'  // Des
];

foreach ($available_months_keys as $m) {
    $data_pmt_m = [];
    $data_rec_m = [];
    foreach ($chart_ulps as $ulp) {
        $data_pmt_m[] = isset($monthly_data_pmt[$ulp][$m]) ? $monthly_data_pmt[$ulp][$m] : 0;
        $data_rec_m[] = isset($monthly_data_rec[$ulp][$m]) ? $monthly_data_rec[$ulp][$m] : 0;
    }
    
    $color = isset($colors_monthly[$m]) ? $colors_monthly[$m] : '#6c757d';
    
    $datasets_pmt[] = [
        'label' => isset($month_abbrev[$m]) ? $month_abbrev[$m] : ('Bulan ' . $m),
        'data' => $data_pmt_m,
        'backgroundColor' => $color
    ];
    $datasets_rec[] = [
        'label' => isset($month_abbrev[$m]) ? $month_abbrev[$m] : ('Bulan ' . $m),
        'data' => $data_rec_m,
        'backgroundColor' => $color
    ];
}

// 4. Data Trend Gangguan 3 Top Skor Temporer & Permanen Keypoint
$ulp_keypoint_data = [];
$target_ulps = [
    51540 => 'PONOROGO',
    51541 => 'BALONG',
    51542 => 'PACITAN',
    51543 => 'TRENGGALEK'
];

$is_specific_month = ($selected_bulan !== 'ALL' && !empty($selected_bulan) && is_numeric($selected_bulan));

if (!$is_all_unit && isset($target_ulps[$selected_unit])) {
    $active_target_ulps = [$selected_unit => $target_ulps[$selected_unit]];
    $limit_clause = $is_specific_month ? "" : "LIMIT 10";
} else {
    $active_target_ulps = $target_ulps;
    $limit_clause = $is_specific_month ? "" : "LIMIT 3";
}

foreach ($active_target_ulps as $ulp_id => $ulp_name) {
    $unit_cond = ($ulp_id == 51540) ? "(g.unit = '51540' OR g.unit = '5125' OR g.unit = '5152')" : "g.unit = '$ulp_id'";

    $q_kp = mysql_query("
        SELECT 
            CASE 
                WHEN NULLIF(TRIM(k.keterangan), '') IS NOT NULL THEN 
                    CONCAT(COALESCE(NULLIF(TRIM(g.penyulang), ''), NULLIF(TRIM(k.kodepenyul), ''), '-'), '/', TRIM(k.keterangan))
                ELSE 
                    CONCAT(COALESCE(NULLIF(TRIM(g.penyulang), ''), '-'), '/PMT')
            END as nama_keypoint,
            SUM(CASE WHEN UPPER(TRIM(g.kategorigangguan)) = 'TEMPORER' THEN 1 ELSE 0 END) as temporer,
            SUM(CASE WHEN UPPER(TRIM(g.kategorigangguan)) = 'PERMANEN' THEN 1 ELSE 0 END) as permanen,
            COUNT(*) as total
        FROM datagangguan g
        LEFT JOIN kodepenyulang c ON g.penyulang = c.kodepenyul
        LEFT JOIN kodekeypoint k ON g.keypointid = k.idkeypoint
        $where_sql AND $unit_cond
        GROUP BY nama_keypoint
        HAVING nama_keypoint IS NOT NULL AND TRIM(nama_keypoint) != '' AND TRIM(nama_keypoint) != '-/PMT'
        ORDER BY total DESC
        $limit_clause
    ");
    
    $kp_list = [];
    if ($q_kp) {
        while ($r_kp = mysql_fetch_assoc($q_kp)) {
            $raw_k = trim($r_kp['nama_keypoint']);
            $clean_name = preg_replace('/\s+/', ' ', $raw_k);
            if ($clean_name === '') $clean_name = $raw_k;

            $kp_list[] = [
                'name' => $clean_name,
                'permanen' => (int)$r_kp['permanen'],
                'temporer' => (int)$r_kp['temporer'],
                'total' => (int)$r_kp['total']
            ];
        }
    }
    $ulp_keypoint_data[$ulp_name] = $kp_list;
}

$keypoint_labels = [];
$keypoint_pmt = [];
$keypoint_rec = [];
$ulp_groups = [];

$curr_idx = 0;
foreach ($ulp_keypoint_data as $ulp_name => $kp_list) {
    $cnt = count($kp_list);
    if ($cnt > 0) {
        $ulp_groups[] = [
            'name' => $ulp_name,
            'startIndex' => $curr_idx,
            'endIndex' => $curr_idx + $cnt - 1,
            'count' => $cnt
        ];
        foreach ($kp_list as $kp) {
            $keypoint_labels[] = $kp['name'];
            $keypoint_pmt[] = $kp['permanen'];
            $keypoint_rec[] = $kp['temporer'];
            $curr_idx++;
        }
    }
}

// 5. Data Hari Tanpa Padam (Calendar Grid)
// Opsi Akumulasi: Jika bulan dipilih spesifik, tampilkan bulan tersebut. Jika "Semua Bulan", akumulasikan seluruh bulan.
$is_all_months = ($selected_bulan === 'ALL' || empty($selected_bulan) || !is_numeric($selected_bulan));
$is_all_years = ($selected_tahun === 'ALL' || empty($selected_tahun) || !is_numeric($selected_tahun));

if (!$is_all_months) {
    $grid_bulan = (int)$selected_bulan;
    $ref_tahun = !$is_all_years ? (int)$selected_tahun : (!empty($years[0]) ? (int)$years[0] : (int)date('Y'));
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $grid_bulan, $ref_tahun);
    $grid_month_name = isset($month_names[$grid_bulan]) ? $month_names[$grid_bulan] : 'Bulan ' . $grid_bulan;
    $grid_title_text = "Hari Tanpa Padam - " . $grid_month_name . " " . (!$is_all_years ? $selected_tahun : $ref_tahun);
} else {
    $days_in_month = 31; // Representasi tanggal 1 s/d 31 sepanjang tahun
    $grid_title_text = "Hari Tanpa Padam - Akumulasi " . (!$is_all_years ? ("Tahun " . $selected_tahun) : "Semua Tahun");
}

// Filter kalender: mendeteksi SEMUA gangguan Permanen & Temporer
$grid_where_clauses = ["g.tglgangguan > '2000-01-01 00:00:00'"];

if (!$is_all_years) {
    $grid_where_clauses[] = "YEAR(g.tglgangguan) = " . (int)$selected_tahun;
}

if (!$is_all_months) {
    $grid_where_clauses[] = "MONTH(g.tglgangguan) = " . (int)$selected_bulan;
}

if (!$is_all_unit) {
    if ($selected_unit === '51540') {
        $grid_where_clauses[] = "(g.unit = '51540' OR g.unit = '5125' OR g.unit = '5152')";
    } else {
        $grid_where_clauses[] = "g.unit = '" . mysql_real_escape_string($selected_unit) . "'";
    }
}

$grid_where_sql = "WHERE " . implode(" AND ", $grid_where_clauses);

$outage_days = [];
$outage_details = [];
$q_outages = mysql_query("
    SELECT g.unit, DAY(g.tglgangguan) as hari, g.kategorigangguan, COUNT(*) as jml
    FROM datagangguan g
    $grid_where_sql
    GROUP BY g.unit, DAY(g.tglgangguan), g.kategorigangguan
");
if ($q_outages) {
    while ($row = mysql_fetch_assoc($q_outages)) {
        $raw_unit = trim($row['unit']);
        $day = (int)$row['hari'];
        $kat = !empty($row['kategorigangguan']) ? $row['kategorigangguan'] : 'GANGGUAN';
        $jml = (int)$row['jml'];
        
        $ulp_name = '';
        if ($raw_unit == '51543' || stripos($raw_unit, 'TRENGGALEK') !== false) $ulp_name = 'TGK';
        elseif ($raw_unit == '51542' || stripos($raw_unit, 'PACITAN') !== false) $ulp_name = 'PCT';
        elseif ($raw_unit == '51541' || stripos($raw_unit, 'BALONG') !== false) $ulp_name = 'BLG';
        elseif ($raw_unit == '51540' || $raw_unit == '5125' || $raw_unit == '5152' || stripos($raw_unit, 'PONOROGO') !== false) $ulp_name = 'PNG';
        
        if ($ulp_name !== '') {
            $outage_days[$ulp_name][$day] = true;
            if (!isset($outage_details[$ulp_name][$day])) {
                $outage_details[$ulp_name][$day] = [];
            }
            $outage_details[$ulp_name][$day][] = "$jml $kat";
        }
    }
}

$selected_month_name = ($selected_bulan !== 'ALL' && isset($month_names[$selected_bulan])) ? $month_names[$selected_bulan] : 'Semua Bulan';
$selected_year_name = ($selected_tahun !== 'ALL') ? $selected_tahun : 'Semua Tahun';

// 8. Recloser Trip Data - queried directly from datagangguan table with joins (immune to view/definer issues)
$where_parts_rec = ["g.tglgangguan > '2000-01-01 00:00:00'"];

if ($selected_tahun !== 'ALL' && is_numeric($selected_tahun)) {
    $where_parts_rec[] = "YEAR(g.tglgangguan) = " . (int)$selected_tahun;
}

if ($selected_bulan !== 'ALL' && is_numeric($selected_bulan)) {
    $where_parts_rec[] = "MONTH(g.tglgangguan) = " . (int)$selected_bulan;
}

if (!$is_all_unit) {
    if ($selected_unit === '51540') {
        $where_parts_rec[] = "(g.unit = '51540' OR g.unit = '5125' OR g.unit = '5152')";
    } else {
        $where_parts_rec[] = "g.unit = '" . mysql_real_escape_string($selected_unit) . "'";
    }
}

$where_sql_rec = "WHERE " . implode(" AND ", $where_parts_rec);

// Find latest date separately for Temporer & Permanen (for tambahan calculation)
$latest_date_temp = null;
$q_latest_temp = mysql_query("SELECT MAX(DATE(g.tglgangguan)) FROM datagangguan g $where_sql_rec AND UPPER(TRIM(g.kategorigangguan)) = 'TEMPORER'");
if ($q_latest_temp && mysql_num_rows($q_latest_temp) > 0) {
    $row_lt = mysql_fetch_array($q_latest_temp);
    $latest_date_temp = $row_lt[0];
}

$latest_date_perm = null;
$q_latest_perm = mysql_query("SELECT MAX(DATE(g.tglgangguan)) FROM datagangguan g $where_sql_rec AND UPPER(TRIM(g.kategorigangguan)) = 'PERMANEN'");
if ($q_latest_perm && mysql_num_rows($q_latest_perm) > 0) {
    $row_lp = mysql_fetch_array($q_latest_perm);
    $latest_date_perm = $row_lp[0];
}

// Build tambahan expressions safely based on each category's own latest date
$tambahan_expr_temp = !empty($latest_date_temp)
    ? "SUM(IF(DATE(g.tglgangguan) = '" . mysql_real_escape_string($latest_date_temp) . "', COALESCE(g.hitung, 1), 0))"
    : "0";

$tambahan_expr_perm = !empty($latest_date_perm)
    ? "SUM(IF(DATE(g.tglgangguan) = '" . mysql_real_escape_string($latest_date_perm) . "', COALESCE(g.hitung, 1), 0))"
    : "0";

// Query Temporer recloser trips
$q_temp = mysql_query("
    SELECT 
        COALESCE(d.keterangan, CONCAT('PMT ', COALESCE(c.uraianpenyul, g.penyulang))) as recloser_name,
        CASE 
            WHEN g.unit = '51540' OR g.unit = '5125' OR g.unit = '5152' THEN 'PNG'
            WHEN g.unit = '51541' THEN 'BLG'
            WHEN g.unit = '51542' THEN 'PCT'
            WHEN g.unit = '51543' THEN 'TGK'
            ELSE 'PNG'
        END as ulp,
        SUM(COALESCE(g.hitung, 1)) as jumlah_trip,
        $tambahan_expr_temp as tambahan
    FROM datagangguan g
    LEFT JOIN kodepenyulang c ON g.penyulang = c.kodepenyul
    LEFT JOIN kodekeypoint d ON g.keypointid = d.idkeypoint
    $where_sql_rec AND UPPER(TRIM(g.kategorigangguan)) = 'TEMPORER' AND (d.keterangan IS NOT NULL AND TRIM(d.keterangan) != '')
    GROUP BY recloser_name, ulp
    ORDER BY jumlah_trip DESC, tambahan DESC
    LIMIT 10
");

// Query Permanen recloser trips
$q_perm = mysql_query("
    SELECT 
        COALESCE(d.keterangan, CONCAT('PMT ', COALESCE(c.uraianpenyul, g.penyulang))) as recloser_name,
        CASE 
            WHEN g.unit = '51540' OR g.unit = '5125' OR g.unit = '5152' THEN 'PNG'
            WHEN g.unit = '51541' THEN 'BLG'
            WHEN g.unit = '51542' THEN 'PCT'
            WHEN g.unit = '51543' THEN 'TGK'
            ELSE 'PNG'
        END as ulp,
        SUM(COALESCE(g.hitung, 1)) as jumlah_trip,
        $tambahan_expr_perm as tambahan
    FROM datagangguan g
    LEFT JOIN kodepenyulang c ON g.penyulang = c.kodepenyul
    LEFT JOIN kodekeypoint d ON g.keypointid = d.idkeypoint
    $where_sql_rec AND UPPER(TRIM(g.kategorigangguan)) = 'PERMANEN'
    GROUP BY recloser_name, ulp
    ORDER BY jumlah_trip DESC, tambahan DESC
    LIMIT 10
");

// 9. Data Rabas, Tebang, Potong (Visualisasi & 10 Data Terbaru)
@mysql_query("CREATE TABLE IF NOT EXISTS `data_rabas_tebang` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8");

$rtp_where = [];
if ($selected_tahun !== 'ALL' && !empty($selected_tahun)) {
    $rtp_where[] = "YEAR(tanggal) = '" . mysql_real_escape_string($selected_tahun) . "'";
}
if ($selected_bulan !== 'ALL' && !empty($selected_bulan)) {
    $rtp_where[] = "MONTH(tanggal) = '" . mysql_real_escape_string($selected_bulan) . "'";
}
$rtp_sql_where = count($rtp_where) > 0 ? "WHERE " . implode(" AND ", $rtp_where) : "";

// Query 10 data terbaru untuk tabel (User request: "untuk data yang muncul dalam tabel adalah 10 data terbaru")
$q_rtp_table = mysql_query("SELECT * FROM data_rabas_tebang $rtp_sql_where ORDER BY tanggal DESC, id DESC LIMIT 10");
if (!$q_rtp_table || mysql_num_rows($q_rtp_table) == 0) {
    // Fallback to 10 latest overall if filter has no entries yet
    $q_rtp_table = mysql_query("SELECT * FROM data_rabas_tebang ORDER BY tanggal DESC, id DESC LIMIT 10");
}

// Query akumulasi volume per ULP untuk grafik batang
$rtp_chart_ulps = ['Ponorogo', 'Balong', 'Pacitan', 'Trenggalek'];
$rtp_chart_series = [
    'rabas' => [0, 0, 0, 0],
    'tebang' => [0, 0, 0, 0],
    'potong' => [0, 0, 0, 0]
];

$q_rtp_chart = mysql_query("
    SELECT ulp, 
           SUM(vol_rabas) as tot_rabas, 
           SUM(vol_tebang) as tot_tebang, 
           SUM(vol_potong) as tot_potong 
    FROM data_rabas_tebang 
    $rtp_sql_where 
    GROUP BY ulp
");
if (!$q_rtp_chart || mysql_num_rows($q_rtp_chart) == 0) {
    $q_rtp_chart = mysql_query("
        SELECT ulp, 
               SUM(vol_rabas) as tot_rabas, 
               SUM(vol_tebang) as tot_tebang, 
               SUM(vol_potong) as tot_potong 
        FROM data_rabas_tebang 
        GROUP BY ulp
    ");
}

if ($q_rtp_chart) {
    while ($rc = mysql_fetch_assoc($q_rtp_chart)) {
        $ulp_idx = -1;
        foreach ($rtp_chart_ulps as $idx => $u_name) {
            if (strcasecmp(trim($rc['ulp']), trim($u_name)) === 0) {
                $ulp_idx = $idx;
                break;
            }
        }
        if ($ulp_idx !== -1) {
            $rtp_chart_series['rabas'][$ulp_idx] = (int)$rc['tot_rabas'];
            $rtp_chart_series['tebang'][$ulp_idx] = (int)$rc['tot_tebang'];
            $rtp_chart_series['potong'][$ulp_idx] = (int)$rc['tot_potong'];
        }
    }
}

// Fetch distinct penyulang untuk datalist input modal
$penyulang_options = [];
$qp_opts = mysql_query("SELECT DISTINCT uraianpenyul FROM kodepenyulang WHERE uraianpenyul != '' ORDER BY uraianpenyul ASC");
if ($qp_opts) {
    while ($rpo = mysql_fetch_assoc($qp_opts)) {
        $penyulang_options[] = $rpo['uraianpenyul'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Visualisasi Gangguan - PLN</title>
  
  <!-- CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />

  <style>
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      background-color: #f4f6f9;
      color: #333;
      padding: 20px 20px 80px 20px !important;
      margin: 0 !important;
    }
    .page-title {
      font-weight: 700;
      color: #242c6d;
      margin-bottom: 20px;
    }
    .card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
      margin-bottom: 20px;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
    }
    .metric-card {
      position: relative;
      overflow: hidden;
    }
    .metric-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 4px;
      height: 100%;
    }
    .border-primary-custom::before { background-color: #242c6d; }
    .border-danger-custom::before { background-color: #dc3545; }
    .border-success-custom::before { background-color: #28a745; }
    .border-warning-custom::before { background-color: #ffc107; }
    .border-info-custom::before { background-color: #17a2b8; }
    
    .metric-value {
      font-size: 28px;
      font-weight: 700;
      color: #242c6d;
      margin-bottom: 5px;
    }
    .metric-title {
      font-size: 13px;
      text-transform: uppercase;
      font-weight: 600;
      color: #6c757d;
      letter-spacing: 0.5px;
    }
    .metric-icon {
      font-size: 32px;
      opacity: 0.15;
      position: absolute;
      right: 15px;
      bottom: 15px;
    }
    .filter-card {
      background-color: #ffffff;
      border-radius: 10px;
      padding: 15px;
      margin-bottom: 20px;
    }
    .chart-container {
      position: relative;
      margin: auto;
      height: 280px;
      width: 100%;
    }
    .chart-title {
      font-size: 15px;
      font-weight: 600;
      color: #242c6d;
      border-bottom: 1px solid #eee;
      padding-bottom: 10px;
      margin-bottom: 15px;
    }
    /* Print & PDF Export 1-Page A4 Portrait */
    @page {
      size: A4 portrait;
      margin: 6mm;
    }
    @media print {
      html, body {
        height: 100% !important;
        overflow: hidden !important;
        background-color: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
      .no-print, .filter-card, .btn {
        display: none !important;
      }
      #content-wrapper {
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
      }
      .page-title {
        font-size: 15px !important;
        margin-bottom: 2px !important;
      }
      .card {
        box-shadow: none !important;
        border: 1px solid #dee2e6 !important;
        margin-bottom: 5px !important;
        border-radius: 4px !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
      }
      .card-body {
        padding: 4px 6px !important;
      }
      .chart-title {
        font-size: 10px !important;
        padding-bottom: 2px !important;
        margin-bottom: 3px !important;
      }
      .metric-value {
        font-size: 15px !important;
        margin-bottom: 0 !important;
      }
      .metric-title {
        font-size: 8px !important;
      }
      .metric-icon {
        font-size: 16px !important;
        right: 6px !important;
        bottom: 4px !important;
      }
      .chart-container {
        height: 120px !important;
      }
      .chart-container[style*="min-width"] {
        min-width: 100% !important;
        height: 145px !important;
      }
      div[style*="overflow-x: auto"] {
        overflow: visible !important;
      }
      .table {
        font-size: 8px !important;
        margin-bottom: 0 !important;
      }
      .table th, .table td {
        padding: 1px 3px !important;
        height: auto !important;
      }
      .hari-tanpa-padam-table td {
        height: 14px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
      .hari-tanpa-padam-table th {
        padding: 1px !important;
        font-size: 8px !important;
      }
      .row {
        --bs-gutter-x: 6px;
        --bs-gutter-y: 5px;
      }
    }

  </style>

  <!-- JS Bootstrap, Chart.js, html2canvas & jsPDF CDN -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body>

<div id="content-wrapper">
  
  <!-- Header -->
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
      <h3 class="page-title mb-1"><i class="fa fa-chart-line me-2"></i>Visualisasi Data Gangguan</h3>
      <span class="text-secondary small fw-bold">
        PLN UP3 Ponorogo &bull; Periode: <span class="badge bg-primary text-white"><?php echo $selected_month_name . ' ' . $selected_year_name; ?></span>
      </span>
    </div>
    <div class="no-print">
      <button type="button" class="btn btn-danger btn-sm shadow-sm d-flex align-items-center gap-1" id="btnExportPdf" onclick="exportToPdf()">
        <i class="fa fa-file-pdf"></i> <span>Export PDF</span>
      </button>
    </div>
  </div>

  <!-- Filter Bar -->
  <div class="card filter-card">
    <form method="GET" action="" class="row g-3 align-items-end">
      <div class="col-md-3">
        <label for="tahun" class="form-label fw-semibold text-secondary small">Filter Tahun</label>
        <select class="form-select form-select-sm" id="tahun" name="tahun">
          <option value="ALL" <?php echo $selected_tahun == 'ALL' ? 'selected' : ''; ?>>Semua Tahun</option>
          <?php foreach ($years as $y): ?>
            <option value="<?php echo $y; ?>" <?php echo $selected_tahun == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label for="bulan" class="form-label fw-semibold text-secondary small">Filter Bulan</label>
        <select class="form-select form-select-sm" id="bulan" name="bulan">
          <option value="ALL" <?php echo $selected_bulan == 'ALL' ? 'selected' : ''; ?>>Semua Bulan</option>
          <?php foreach ($month_names as $m_num => $m_name): ?>
            <option value="<?php echo $m_num; ?>" <?php echo $selected_bulan == $m_num ? 'selected' : ''; ?>><?php echo $m_name; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label for="unit" class="form-label fw-semibold text-secondary small">Filter Unit / ULP</label>
        <select class="form-select form-select-sm" id="unit" name="unit">
          <option value="ALL" <?php echo $selected_unit == 'ALL' ? 'selected' : ''; ?>>Semua ULP / Unit</option>
          <?php foreach ($units as $u): ?>
            <option value="<?php echo $u['kodeunit']; ?>" <?php echo $selected_unit == $u['kodeunit'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['uraian']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-grid">
        <button type="submit" class="btn btn-primary btn-sm" style="background-color: #242c6d; border-color: #242c6d;">
          <i class="fa fa-filter me-1"></i> Terapkan Filter
        </button>
      </div>
    </form>
  </div>

  <!-- Metrics Row -->
  <div class="row">
    <!-- Card 1: Total Gangguan -->
    <div class="col-lg-3 col-md-6 col-sm-12">
      <div class="card metric-card border-primary-custom">
        <div class="card-body">
          <div class="metric-value"><?php echo number_format($total_gangguan); ?></div>
          <div class="metric-title">Total Gangguan</div>
          <i class="fa fa-bolt metric-icon text-primary"></i>
        </div>
      </div>
    </div>
    <!-- Card 2: Total PMT -->
    <div class="col-lg-3 col-md-6 col-sm-12">
      <div class="card metric-card border-danger-custom">
        <div class="card-body">
          <div class="metric-value"><?php echo number_format($total_pmt); ?></div>
          <div class="metric-title">Permanen</div>
          <i class="fa fa-toggle-off metric-icon text-danger"></i>
        </div>
      </div>
    </div>
    <!-- Card 3: Total REC -->
    <div class="col-lg-3 col-md-6 col-sm-12">
      <div class="card metric-card border-success-custom">
        <div class="card-body">
          <div class="metric-value"><?php echo number_format($total_rec); ?></div>
          <div class="metric-title">Temporer</div>
          <i class="fa fa-retweet metric-icon text-success"></i>
        </div>
      </div>
    </div>
    <!-- Card 4: Top Cause & Weather -->
    <div class="col-lg-3 col-md-6 col-sm-12">
      <div class="card metric-card border-warning-custom">
        <div class="card-body py-3">
          <div class="lh-1 mb-1">
            <span class="text-secondary small fw-bold uppercase">Penyebab:</span>
            <span class="fw-bold text-dark text-truncate d-block" style="font-size: 13px; max-width: 170px;"><?php echo $top_cause; ?> (<?php echo $top_cause_count; ?>)</span>
          </div>
          <div class="lh-1">
            <span class="text-secondary small fw-bold uppercase">Cuaca Terbanyak:</span>
            <span class="fw-bold text-dark text-truncate d-block" style="font-size: 13px; max-width: 170px;"><?php echo $top_weather; ?></span>
          </div>
          <i class="fa fa-cloud-showers-heavy metric-icon text-warning"></i>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 1: Top ULP Stacked Bar & Penyebab Gangguan Pie Chart -->
  <div class="row g-4 mb-4">
    <!-- Top ULP Gangguan Permanen & Temporer -->
    <div class="col-lg-6 col-md-12 d-flex">
      <div class="card h-100 w-100">
        <div class="card-body d-flex flex-column justify-content-between">
          <div>
            <div class="chart-title">
              <i class="fa fa-align-left me-2"></i>Top ULP Gangguan Permanen & Temporer
            </div>
            <div class="chart-container" style="height: 320px; margin-top: 15px;">
              <canvas id="ulpStackedChart"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Visualisasi Penyebab Gangguan (Pie Chart Sesuai Template Excel PLN) -->
    <div class="col-lg-6 col-md-12 d-flex">
      <div class="card h-100 w-100">
        <div class="card-body d-flex flex-column justify-content-between">
          <div>
            <div class="chart-title d-flex justify-content-between align-items-center">
              <span><i class="fa fa-chart-pie me-2"></i>Penyebab Gangguan</span>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 11px; font-weight: 600;">
                Total: <?php echo number_format($penyebab_total); ?> Gangguan
              </span>
            </div>
            <div class="chart-container" id="penyebabGangguanChartContainer" style="height: 320px; margin-top: 15px; position: relative;">
              <?php if ($penyebab_total > 0): ?>
                <canvas id="penyebabGangguanChart"></canvas>
              <?php else: ?>
                <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted">
                  <i class="fa fa-chart-pie fa-3x mb-2 text-secondary opacity-50"></i>
                  <span>Tidak ada data gangguan untuk filter ini</span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 2: Hari Tanpa Padam Grid (Full Width) -->
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="card w-100">
        <div class="card-body d-flex flex-column justify-content-between">
          <div>
            <div class="chart-title">
              <i class="fa fa-calendar-alt me-2"></i><?php echo $grid_title_text; ?>
            </div>
            <div class="table-responsive" style="margin-top: 15px;">
              <table class="table table-bordered text-center align-middle hari-tanpa-padam-table" style="font-size: 11px; margin-bottom: 0;">
                <thead>
                  <tr class="table-dark">
                    <th style="min-width: 90px; text-align: left; font-size: 10px;">ULP</th>
                    <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                      <th style="padding: 3px !important; font-size: 9px;"><?php echo $d; ?></th>
                    <?php endfor; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $calendar_ulps = [
                    'PNG' => 'PNG',
                    'BLG' => 'BLG',
                    'PCT' => 'PCT',
                    'TGK' => 'TGK'
                  ];
                  foreach ($calendar_ulps as $ulp_key => $ulp_disp): 
                  ?>
                    <tr>
                      <td class="fw-bold text-center" style="padding: 5px !important; font-size: 11px; height: 38px;"><?php echo $ulp_disp; ?></td>
                      <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                        <?php 
                          $has_outage = isset($outage_days[$ulp_key][$d]);
                          $bg_color = $has_outage ? '#dc3545' : '#ffc107'; // Merah (Ada Gangguan) vs Kuning (Tanpa Padam / Nyala)
                          $detail_txt = $has_outage ? ('Ada Gangguan: ' . implode(', ', $outage_details[$ulp_key][$d])) : 'Tanpa Padam / Nyala';
                        ?>
                        <td style="background-color: <?php echo $bg_color; ?>; padding: 0 !important; height: 38px;" 
                            title="<?php echo $ulp_disp . ' - Tanggal ' . $d . ': ' . $detail_txt; ?>">
                          <!-- Empty space to show color -->
                        </td>
                      <?php endfor; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-3" style="font-size: 11px;">
            <div class="d-flex align-items-center"><span class="d-inline-block rounded-1 me-1" style="width:12px; height:12px; background-color:#ffc107;"></span> Nyala (Tanpa Padam)</div>
            <div class="d-flex align-items-center"><span class="d-inline-block rounded-1 me-1" style="width:12px; height:12px; background-color:#dc3545;"></span> Padam (Ada Gangguan Permanen / Temporer)</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 3: Monthly Permanen & Temporer per ULP -->
  <div class="row">
    <!-- Gangguan Permanen per ULP -->
    <div class="col-lg-6 col-md-12">
      <div class="card">
        <div class="card-body">
          <div class="chart-title">
            <i class="fa fa-ban me-2"></i>Gangguan Permanen Per ULP
          </div>
          <div class="chart-container" style="height: 300px;">
            <canvas id="monthlyPmtChart"></canvas>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Gangguan Temporer per ULP -->
    <div class="col-lg-6 col-md-12">
      <div class="card">
        <div class="card-body">
          <div class="chart-title">
            <i class="fa fa-clock me-2"></i>Gangguan Temporer Per ULP
          </div>
          <div class="chart-container" style="height: 300px;">
            <canvas id="monthlyRecChart"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 4: Trend Gangguan 3 Top Skor Temporer & Permanen -->
  <div class="row">
    <div class="col-lg-12 col-md-12">
      <div class="card">
        <div class="card-body">
          <div class="chart-title">
            <i class="fa fa-chart-bar me-2"></i>Trend Gangguan 3 Top Skor Temporer & Permanen - <?php echo $selected_month_name . ' ' . $selected_year_name; ?>
          </div>
          <div style="width: 100%; overflow-x: auto;">
            <div class="chart-container" style="height: 420px; min-width: 1100px;">
              <canvas id="keypointChart"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 5: Recloser Trip Tertinggi -->
  <div class="row g-4 mb-4">
    <!-- 10 Temporer Recloser Trip Tertinggi -->
    <div class="col-lg-6 col-md-12 d-flex">
      <div class="card h-100 w-100">
        <div class="card-body">
          <div class="chart-title">
            <i class="fa fa-retweet me-2"></i>10 Temporer Recloser Trip Tertinggi (<?php echo $selected_month_name . ' ' . $selected_year_name; ?>)
          </div>
          <div class="table-responsive" style="margin-top: 15px;">
            <table class="table table-striped table-bordered text-center align-middle" style="font-size: 13px;">
              <thead class="table-dark">
                <tr>
                  <th style="width: 8%;">No</th>
                  <th>Recloser</th>
                  <th style="width: 15%;">ULP</th>
                  <th style="width: 25%; background-color: #242c6d; color: white;">Jumlah Trip</th>
                  <th style="width: 20%;">Tambahan</th>
                  <th style="width: 15%; font-weight: bold;">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $no_temp = 1;
                while ($r = mysql_fetch_assoc($q_temp)):
                  $tambahan_temp = (int)$r['tambahan'];
                  $jumlah_trip_temp = (int)$r['jumlah_trip'] - $tambahan_temp;
                  $total = (int)$r['jumlah_trip'];
                  $raw_recloser = trim($r['recloser_name']);
                  $clean_recloser = preg_replace('/^(REC\b\.?|CO\b\.?|PMCB\b\.?|LBS\b\.?|FCO\b\.?)\s*/i', '', $raw_recloser);
                  $clean_recloser = trim($clean_recloser);
                  if ($clean_recloser === 'TOP') $clean_recloser = 'PT TOP';
                  if ($clean_recloser === 'KOJUR') $clean_recloser = 'KOJOR';
                  if ($clean_recloser === 'SUMBERREJO') $clean_recloser = 'SUMBEREJO';
                  if ($clean_recloser === 'BOK MUSO') $clean_recloser = 'BOKSUMO';
                  if ($clean_recloser === 'JATIPRAHU') $clean_recloser = 'JATI PRAHU';
                  if (strpos($clean_recloser, 'TRANJANG') !== false) $clean_recloser = 'TRANJANG';
                  if ($clean_recloser === 'TEMON') {
                      $clean_recloser = 'TEMON_' . $r['ulp'];
                  }
                  if ($clean_recloser === '') $clean_recloser = $raw_recloser;
                ?>
                  <tr>
                    <td><?php echo $no_temp++; ?></td>
                    <td class="text-start fw-bold"><?php echo htmlspecialchars($clean_recloser); ?></td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($r['ulp']); ?></span></td>
                    <td style="background-color: #fcf8e3; font-weight: bold; color: #242c6d;"><?php echo $jumlah_trip_temp; ?></td>
                    <td><?php echo $tambahan_temp > 0 ? '<span class="badge bg-warning text-dark">+' . $tambahan_temp . '</span>' : '-'; ?></td>
                    <td class="fw-bold text-primary"><?php echo $total; ?></td>
                  </tr>
                <?php endwhile; ?>
                <?php if ($no_temp == 1): ?>
                  <tr>
                    <td colspan="6" class="text-muted">Tidak ada data untuk filter bulan/tahun ini.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- 10 Permanen Recloser Trip Tertinggi -->
    <div class="col-lg-6 col-md-12 d-flex">
      <div class="card h-100 w-100">
        <div class="card-body">
          <div class="chart-title">
            <i class="fa fa-ban me-2"></i>10 Permanen Recloser Trip Tertinggi (<?php echo $selected_month_name . ' ' . $selected_year_name; ?>)
          </div>
          <div class="table-responsive" style="margin-top: 15px;">
            <table class="table table-striped table-bordered text-center align-middle" style="font-size: 13px;">
              <thead class="table-dark">
                <tr>
                  <th style="width: 8%;">No</th>
                  <th>Recloser</th>
                  <th style="width: 15%;">ULP</th>
                  <th style="width: 25%; background-color: #dc3545; color: white;">Jumlah Trip</th>
                  <th style="width: 20%;">Tambahan</th>
                  <th style="width: 15%; font-weight: bold;">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $no_perm = 1;
                while ($r = mysql_fetch_assoc($q_perm)):
                  $tambahan_perm = (int)$r['tambahan'];
                  $jumlah_trip_perm = (int)$r['jumlah_trip'] - $tambahan_perm;
                  $total = (int)$r['jumlah_trip'];
                  $bg_class = ($no_perm == 1) ? 'style="background-color: #f8d7da; color: #721c24;"' : '';
                  $raw_recloser = trim($r['recloser_name']);
                  $clean_recloser = preg_replace('/^(REC\b\.?|CO\b\.?|PMCB\b\.?|LBS\b\.?|FCO\b\.?)\s*/i', '', $raw_recloser);
                  $clean_recloser = trim($clean_recloser);
                  if ($clean_recloser === 'TOP') $clean_recloser = 'PT TOP';
                  if ($clean_recloser === 'KOJUR') $clean_recloser = 'KOJOR';
                  if ($clean_recloser === 'SUMBERREJO') $clean_recloser = 'SUMBEREJO';
                  if ($clean_recloser === 'BOK MUSO') $clean_recloser = 'BOKSUMO';
                  if ($clean_recloser === 'JATIPRAHU') $clean_recloser = 'JATI PRAHU';
                  if (strpos($clean_recloser, 'TRANJANG') !== false) $clean_recloser = 'TRANJANG';
                  if ($clean_recloser === 'TEMON') {
                      $clean_recloser = 'TEMON_' . $r['ulp'];
                  }
                  if ($clean_recloser === '') $clean_recloser = $raw_recloser;
                ?>
                  <tr <?php echo $bg_class; ?>>
                    <td><?php echo $no_perm++; ?></td>
                    <td class="text-start fw-bold"><?php echo htmlspecialchars($clean_recloser); ?></td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($r['ulp']); ?></span></td>
                    <td style="background-color: #fcf8e3; font-weight: bold; color: #dc3545;"><?php echo $jumlah_trip_perm; ?></td>
                    <td><?php echo $tambahan_perm > 0 ? '<span class="badge bg-danger">+' . $tambahan_perm . '</span>' : '-'; ?></td>
                    <td class="fw-bold text-danger"><?php echo $total; ?></td>
                  </tr>
                <?php endwhile; ?>
                <?php if ($no_perm == 1): ?>
                  <tr>
                    <td colspan="6" class="text-muted">Tidak ada data untuk filter bulan/tahun ini.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 6: Visualisasi Rabas, Tebang, dan Potong -->
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="card w-100 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
          <div class="d-flex align-items-center gap-2">
            <div class="chart-title mb-0 border-0 p-0 text-primary fw-bold" style="font-size: 16px;">
              Visualisasi Rabas, Tebang, dan Potong
            </div>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">10 Data Terbaru</span>
          </div>
        </div>
        <div class="card-body">
          <div class="row g-4 align-items-stretch">
            
            <!-- Kolom Kiri: Tabel 10 Data Terbaru -->
            <div class="col-lg-7 col-xl-7 d-flex flex-column">
              <div class="fw-semibold small text-secondary mb-2 d-flex justify-content-between align-items-center">
                <span><i class="fa fa-table me-1"></i> 10 Data Pekerjaan Terbaru</span>
                <span class="text-muted" style="font-size: 11px;">Unit: Ponorogo &bull; Balong &bull; Pacitan &bull; Trenggalek</span>
              </div>
              <div class="table-responsive flex-grow-1 border rounded" style="background: #ffffff;">
                <table class="table table-bordered table-striped text-center align-middle mb-0" style="font-size: 12.5px;">
                  <thead class="align-middle">
                    <tr style="background-color: #242c6d; color: #ffffff;">
                      <th rowspan="2" style="width: 6%; background-color: #242c6d; color: #ffffff;">No</th>
                      <th rowspan="2" style="width: 14%; background-color: #242c6d; color: #ffffff;">Tanggal</th>
                      <th rowspan="2" style="width: 15%; background-color: #242c6d; color: #ffffff;">ULP</th>
                      <th colspan="2" style="background-color: #2f65b9; color: #ffffff;">Rabas</th>
                      <th colspan="2" style="background-color: #ea7326; color: #ffffff;">Tebang</th>
                      <th colspan="2" style="background-color: #64748b; color: #ffffff;">Potong</th>
                    </tr>
                    <tr style="font-size: 11.5px;">
                      <th style="background-color: #ebf3ff; color: #1e40af;">Penyulang</th>
                      <th style="background-color: #ebf3ff; color: #1e40af;">Vol (titik)</th>
                      <th style="background-color: #fff4ea; color: #9a3412;">Penyulang</th>
                      <th style="background-color: #fff4ea; color: #9a3412;">Vol (titik)</th>
                      <th style="background-color: #f1f5f9; color: #334155;">Penyulang</th>
                      <th style="background-color: #f1f5f9; color: #334155;">Vol (Titik)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $no_rtp = 1;
                    if ($q_rtp_table && mysql_num_rows($q_rtp_table) > 0):
                      while ($row_rtp = mysql_fetch_assoc($q_rtp_table)):
                        $tgl_disp = date('d/m/Y', strtotime($row_rtp['tanggal']));
                    ?>
                      <tr>
                        <td><?php echo $no_rtp++; ?></td>
                        <td><?php echo $tgl_disp; ?></td>
                        <td class="fw-bold text-dark"><?php echo htmlspecialchars($row_rtp['ulp']); ?></td>
                        <!-- Rabas -->
                        <td class="text-start"><?php echo htmlspecialchars($row_rtp['penyulang_rabas']) ?: '-'; ?></td>
                        <td class="fw-bold text-primary" style="background-color: #f8faff;"><?php echo (int)$row_rtp['vol_rabas']; ?></td>
                        <!-- Tebang -->
                        <td class="text-start"><?php echo htmlspecialchars($row_rtp['penyulang_tebang']) ?: '-'; ?></td>
                        <td class="fw-bold text-warning-emphasis" style="background-color: #fffaf5;"><?php echo (int)$row_rtp['vol_tebang']; ?></td>
                        <!-- Potong -->
                        <td class="text-start"><?php echo htmlspecialchars($row_rtp['penyulang_potong']) ?: '-'; ?></td>
                        <td class="fw-bold text-secondary" style="background-color: #fafbfc;"><?php echo (int)$row_rtp['vol_potong']; ?></td>
                      </tr>
                    <?php
                      endwhile;
                    else:
                    ?>
                      <tr>
                        <td colspan="9" class="text-muted py-4">Belum ada data pekerjaan rabas, tebang, atau potong.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Kolom Kanan: Grafik Grouped Bar Chart Per ULP -->
            <div class="col-lg-5 col-xl-5 d-flex flex-column">
              <div class="fw-semibold small text-secondary mb-2 d-flex justify-content-between align-items-center">
                <span><i class="fa fa-chart-bar me-1"></i> Grafik Volume (Titik) Per ULP</span>
                <span class="badge bg-light text-dark border">
                  <?php echo ($selected_bulan !== 'ALL' ? $month_names[$selected_bulan] . ' ' : '') . ($selected_tahun !== 'ALL' ? $selected_tahun : 'Semua Periode'); ?>
                </span>
              </div>
              <div class="p-2 border rounded flex-grow-1 d-flex flex-column justify-content-center" style="background: #ffffff; min-height: 330px;">
                <div style="position: relative; width: 100%; height: 320px;">
                  <canvas id="rtpChart"></canvas>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
  // Colors setup
  const primaryColor = '#242c6d';
  const orangeColor = '#fd7e14';
  const greenColor = '#28a745';
  
  // 1. Top ULP Gangguan Permanen & Temporer Stacked Horizontal Chart
  const ctxUlpStacked = document.getElementById('ulpStackedChart').getContext('2d');
  new Chart(ctxUlpStacked, {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(!empty($ulp_labels) ? $ulp_labels : array_column($ulp_stats, 'label')); ?>,
      datasets: [
        {
          label: 'Temporer',
          data: <?php echo json_encode(!empty($ulp_temporer) ? $ulp_temporer : array_column($ulp_stats, 'temporer')); ?>,
          backgroundColor: primaryColor,
          borderRadius: 4
        },
        {
          label: 'Permanen',
          data: <?php echo json_encode(!empty($ulp_permanen) ? $ulp_permanen : array_column($ulp_stats, 'permanen')); ?>,
          backgroundColor: orangeColor,
          borderRadius: 4
        }
      ]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: { boxWidth: 12, font: { size: 11 } }
        }
      },
      scales: {
        x: {
          stacked: true,
          beginAtZero: true,
          ticks: { stepSize: 1 }
        },
        y: {
          stacked: true
        }
      }
    }
  });

  // 1b. Visualisasi Penyebab Gangguan (Pie Chart Sesuai Template Excel PLN)
  const elPenyebab = document.getElementById('penyebabGangguanChart');
  if (elPenyebab) {
    const penyebabLabels = <?php echo json_encode($penyebab_chart_labels); ?>;
    const penyebabData = <?php echo json_encode($penyebab_chart_data); ?>;
    const penyebabColors = <?php echo json_encode($penyebab_chart_colors); ?>;
    const totalPenyebab = <?php echo (int)$penyebab_total; ?>;

    // Plugin untuk menampilkan teks angka persentase langsung pada irisan diagram lingkaran
    const pieSliceLabelsPlugin = {
      id: 'pieSliceLabels',
      afterDraw(chart) {
        const { ctx } = chart;
        const meta = chart.getDatasetMeta(0);
        if (!meta.data || meta.data.length === 0) return;

        const total = chart.data.datasets[0].data.reduce((sum, v) => sum + (Number(v) || 0), 0);
        if (total <= 0) return;

        ctx.save();
        ctx.font = 'bold 11px "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        meta.data.forEach((arc, i) => {
          const val = Number(chart.data.datasets[0].data[i]) || 0;
          if (val <= 0 || !chart.getDataVisibility(i)) return;

          const pct = (val / total) * 100;
          // Tampilkan angka persentase di dalam irisan jika >= 3.5% agar terbaca jelas
          if (pct < 3.5) return;

          const angle = (arc.startAngle + arc.endAngle) / 2;
          const r = arc.outerRadius * 0.65;
          const x = arc.x + Math.cos(angle) * r;
          const y = arc.y + Math.sin(angle) * r;

          // Kontras warna teks dinamis berdasarkan warna irisan
          const bg = (chart.data.datasets[0].backgroundColor[i] || '').replace('#', '');
          let isBright = false;
          if (bg.length === 6) {
            const cr = parseInt(bg.substr(0, 2), 16);
            const cg = parseInt(bg.substr(2, 2), 16);
            const cb = parseInt(bg.substr(4, 2), 16);
            isBright = (((cr * 299) + (cg * 587) + (cb * 114)) / 1000) >= 155;
          }

          ctx.fillStyle = isBright ? '#1a202c' : '#ffffff';
          ctx.shadowColor = isBright ? 'rgba(255, 255, 255, 0.8)' : 'rgba(0, 0, 0, 0.6)';
          ctx.shadowBlur = 3;
          ctx.fillText(pct.toFixed(1) + '%', x, y);
        });

        ctx.restore();
      }
    };

    new Chart(elPenyebab.getContext('2d'), {
      type: 'pie',
      data: {
        labels: penyebabLabels,
        datasets: [{
          data: penyebabData,
          backgroundColor: penyebabColors,
          borderColor: '#ffffff',
          borderWidth: 1.5,
          hoverOffset: 6
        }]
      },
      plugins: [pieSliceLabelsPlugin],
      options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: {
          padding: {
            top: 5,
            bottom: 5,
            left: 5,
            right: 5
          }
        },
        plugins: {
          title: {
            display: true,
            text: 'Penyebab Gangguan',
            color: '#333333',
            font: {
              size: 16,
              weight: '600',
              family: "'Segoe UI', Arial, sans-serif"
            },
            padding: {
              top: 4,
              bottom: 12
            }
          },
          legend: {
            position: window.innerWidth < 768 ? 'bottom' : 'right',
            align: 'center',
            labels: {
              usePointStyle: true,
              pointStyle: 'rect',
              boxWidth: 12,
              boxHeight: 12,
              padding: 9,
              font: {
                size: 11,
                weight: '600',
                family: "'Segoe UI', Arial, sans-serif"
              },
              color: '#333333',
              generateLabels: function(chart) {
                const data = chart.data;
                if (data.labels.length && data.datasets.length) {
                  return data.labels.map(function(label, i) {
                    const meta = chart.getDatasetMeta(0);
                    const style = meta.controller.getStyle(i);
                    const val = Number(data.datasets[0].data[i]) || 0;
                    const pct = totalPenyebab > 0 ? ((val / totalPenyebab) * 100).toFixed(1) : '0';
                    return {
                      text: label + ' (' + pct + '%)',
                      fillStyle: style.backgroundColor,
                      strokeStyle: style.borderColor,
                      lineWidth: style.borderWidth,
                      pointStyle: 'rect',
                      hidden: !chart.getDataVisibility(i),
                      index: i
                    };
                  });
                }
                return [];
              }
            }
          },
          tooltip: {
            backgroundColor: 'rgba(36, 44, 109, 0.95)',
            titleFont: { size: 12, weight: 'bold' },
            bodyFont: { size: 12 },
            padding: 10,
            cornerRadius: 6,
            callbacks: {
              label: function(context) {
                const label = context.label || '';
                const value = context.parsed || 0;
                const pct = totalPenyebab > 0 ? ((value / totalPenyebab) * 100).toFixed(1) : 0;
                return ' ' + label + ': ' + Number(value).toLocaleString('id-ID') + ' kejadian (' + pct + '%)';
              }
            }
          }
        }
      }
    });
  }

  // 2. Gangguan Permanen Per ULP Chart
  const ctxMonthlyPmt = document.getElementById('monthlyPmtChart').getContext('2d');
  new Chart(ctxMonthlyPmt, {
    type: 'bar',
    data: {
      labels: <?php echo json_encode($chart_ulps); ?>,
      datasets: <?php echo json_encode($datasets_pmt); ?>
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'right',
          labels: { boxWidth: 12, font: { size: 10 } }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { stepSize: 1 }
        }
      }
    }
  });

  // 3. Gangguan Temporer Per ULP Chart
  const ctxMonthlyRec = document.getElementById('monthlyRecChart').getContext('2d');
  new Chart(ctxMonthlyRec, {
    type: 'bar',
    data: {
      labels: <?php echo json_encode($chart_ulps); ?>,
      datasets: <?php echo json_encode($datasets_rec); ?>
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'right',
          labels: { boxWidth: 12, font: { size: 10 } }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { stepSize: 1 }
        }
      }
    }
  });

  // 4. Trend Gangguan 3 Top Skor Keypoint Chart (Grouped by ULP)
  const ulpGroups = <?php echo json_encode($ulp_groups); ?>;

  // Custom plugin to show values on top of the bars
  const topValuesPlugin = {
    id: 'topValues',
    afterDatasetsDraw(chart) {
      const { ctx } = chart;
      ctx.save();
      ctx.font = 'bold 9px sans-serif';
      ctx.fillStyle = '#444';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'bottom';
      
      chart.data.datasets.forEach((dataset, datasetIndex) => {
        const meta = chart.getDatasetMeta(datasetIndex);
        meta.data.forEach((bar, index) => {
          const val = dataset.data[index];
          if (val > 0) {
            ctx.fillText(val, bar.x, bar.y - 2);
          }
        });
      });
      ctx.restore();
    }
  };

  // Custom plugin to render lower-tier ULP group labels with divider lines (matching Excel)
  const ulpGroupPlugin = {
    id: 'ulpGroups',
    afterDraw(chart) {
      const { ctx, chartArea, scales: { x } } = chart;
      if (!ulpGroups || ulpGroups.length === 0) return;

      ctx.save();
      
      const tierHeight = 28;
      const tierBottom = x.bottom - 4;
      const tierTop = tierBottom - tierHeight;
      const textY = tierTop + (tierHeight / 2);

      // Garis horizontal pembatas antara ticks dan grup ULP
      ctx.strokeStyle = '#d0d4dc';
      ctx.lineWidth = 1;
      
      ctx.beginPath();
      ctx.moveTo(chartArea.left, tierTop);
      ctx.lineTo(chartArea.right, tierTop);
      ctx.stroke();

      // Garis horizontal paling bawah grup ULP
      ctx.beginPath();
      ctx.moveTo(chartArea.left, tierBottom);
      ctx.lineTo(chartArea.right, tierBottom);
      ctx.stroke();

      ctx.font = 'bold 11px "Segoe UI", sans-serif';
      ctx.fillStyle = '#495057';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';

      const tickCount = x.ticks.length;
      const halfBarWidth = (tickCount > 1) 
        ? (x.getPixelForTick(1) - x.getPixelForTick(0)) / 2 
        : (chartArea.width / 2);

      ulpGroups.forEach((grp, idx) => {
        const startX = x.getPixelForTick(grp.startIndex) - halfBarWidth;
        const endX = x.getPixelForTick(grp.endIndex) + halfBarWidth;
        const centerX = (startX + endX) / 2;

        // Render teks nama ULP di tengah area kelompoknya
        ctx.fillText(grp.name, centerX, textY);

        // Garis vertikal pemisah di sisi kanan grup (jika bukan yang terakhir)
        if (idx < ulpGroups.length - 1) {
          // Garis putus-putus lembut memanjang ke atas grafik
          ctx.beginPath();
          ctx.moveTo(endX, chartArea.top);
          ctx.lineTo(endX, tierBottom);
          ctx.strokeStyle = '#e2e6ea';
          ctx.setLineDash([3, 3]);
          ctx.stroke();

          // Garis solid pembatas di kotak tier ULP
          ctx.beginPath();
          ctx.moveTo(endX, tierTop);
          ctx.lineTo(endX, tierBottom);
          ctx.strokeStyle = '#adb5bd';
          ctx.setLineDash([]);
          ctx.stroke();
        }
      });

      // Garis vertikal di ujung paling kiri dan kanan
      ctx.beginPath();
      ctx.moveTo(chartArea.left, tierTop);
      ctx.lineTo(chartArea.left, tierBottom);
      ctx.moveTo(chartArea.right, tierTop);
      ctx.lineTo(chartArea.right, tierBottom);
      ctx.strokeStyle = '#adb5bd';
      ctx.setLineDash([]);
      ctx.stroke();

      ctx.restore();
    }
  };

  const ctxKeypoint = document.getElementById('keypointChart').getContext('2d');
  new Chart(ctxKeypoint, {
    type: 'bar',
    data: {
      labels: <?php echo json_encode($keypoint_labels); ?>,
      datasets: [
        {
          label: 'Permanen',
          data: <?php echo json_encode($keypoint_pmt); ?>,
          backgroundColor: '#4472c4', // Excel Royal Blue
          borderRadius: 2,
          barPercentage: 0.8,
          categoryPercentage: 0.7
        },
        {
          label: 'Temporer',
          data: <?php echo json_encode($keypoint_rec); ?>,
          backgroundColor: '#ed7d31', // Excel Warm Orange
          borderRadius: 2,
          barPercentage: 0.8,
          categoryPercentage: 0.7
        }
      ]
    },
    plugins: [topValuesPlugin, ulpGroupPlugin],
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: { boxWidth: 12, font: { size: 11 }, padding: 15 }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { stepSize: 1 }
        },
        x: {
          ticks: {
            font: { size: 10, weight: '500' },
            color: '#333',
            maxRotation: 90,
            minRotation: 90,
            autoSkip: false
          },
          grid: {
            display: false
          },
          afterFit: (scale) => {
            scale.height += 35; // Memberikan ruang di bawah rotated ticks untuk tier nama ULP
          }
        }
      }
    }
  });

  // 5. Rabas, Tebang, Potong Grouped Bar Chart Per ULP
  const elRtpChart = document.getElementById('rtpChart');
  if (elRtpChart) {
    new Chart(elRtpChart.getContext('2d'), {
      type: 'bar',
      data: {
        labels: <?php echo json_encode($rtp_chart_ulps); ?>,
        datasets: [
          {
            label: 'Rabas',
            data: <?php echo json_encode($rtp_chart_series['rabas']); ?>,
            backgroundColor: '#2f65b9',
            borderColor: '#244e8f',
            borderWidth: 1,
            borderRadius: 2,
            categoryPercentage: 0.7,
            barPercentage: 0.95
          },
          {
            label: 'Tebang',
            data: <?php echo json_encode($rtp_chart_series['tebang']); ?>,
            backgroundColor: '#ea7326',
            borderColor: '#bf5513',
            borderWidth: 1,
            borderRadius: 2,
            categoryPercentage: 0.7,
            barPercentage: 0.95
          },
          {
            label: 'Potong',
            data: <?php echo json_encode($rtp_chart_series['potong']); ?>,
            backgroundColor: '#8c959f',
            borderColor: '#6c757d',
            borderWidth: 1,
            borderRadius: 2,
            categoryPercentage: 0.7,
            barPercentage: 0.95
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'top',
            labels: {
              boxWidth: 14,
              font: { size: 12, weight: 'bold' },
              padding: 15
            }
          },
          tooltip: {
            callbacks: {
              label: function(context) {
                return context.dataset.label + ': ' + context.parsed.y + ' titik';
              }
            }
          }
        },
        scales: {
          x: {
            grid: {
              display: false
            },
            ticks: {
              font: { weight: 'bold', size: 12 }
            }
          },
          y: {
            beginAtZero: true,
            grid: {
              color: '#ebebeb'
            },
            ticks: {
              precision: 0,
              stepSize: 5
            }
          }
        }
      }
    });
  }

  // Fungsi Export PDF menjadi tepat 1 Halaman Kertas A4 Landscape
  async function exportToPdf() {
    const btn = document.getElementById('btnExportPdf');
    const originalHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <span>Menyiapkan 1 Halaman A4...</span>';
    btn.disabled = true;

    // Sembunyikan tombol & filter agar hasil bersih
    const noPrintElements = document.querySelectorAll('.no-print, .filter-card');
    noPrintElements.forEach(el => el.style.display = 'none');

    const wrapper = document.getElementById('content-wrapper');

    try {
      // Tangkap seluruh visualisasi dashboard secara utuh tanpa distorsi
      const canvas = await html2canvas(wrapper, {
        scale: 2, // Resolusi jernih tajam
        useCORS: true,
        backgroundColor: '#ffffff',
        logging: false,
        scrollX: 0,
        scrollY: 0
      });

      const imgData = canvas.toDataURL('image/jpeg', 0.98);

      // Inisialisasi dokumen jsPDF format A4 Portrait (210 x 297 mm)
      const { jsPDF } = window.jspdf;
      const pdf = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4'
      });

      const pageWidth = 210;
      const pageHeight = 297;
      const margin = 6; // margin 6mm di tepi kertas
      const maxWidth = pageWidth - (margin * 2);   // 198mm
      const maxHeight = pageHeight - (margin * 2);  // 285mm

      // Hitung skala proporsional agar memenuhi 1 lembar A4 Portrait
      const canvasRatio = canvas.width / canvas.height;
      const pageRatio = maxWidth / maxHeight;

      let finalWidth, finalHeight;
      if (canvasRatio > pageRatio) {
        finalWidth = maxWidth;
        finalHeight = finalWidth / canvasRatio;
      } else {
        finalHeight = maxHeight;
        finalWidth = finalHeight * canvasRatio;
      }

      // Posisikan tepat di tengah lembar A4 Portrait
      const x = margin + (maxWidth - finalWidth) / 2;
      const y = margin + (maxHeight - finalHeight) / 2;

      // Masukkan gambar ke halaman tunggal (Page 1)
      pdf.addImage(imgData, 'JPEG', x, y, finalWidth, finalHeight);

      const fileName = 'Visualisasi_Gangguan_PLN_<?php echo preg_replace('/[^a-zA-Z0-9_-]/', '_', $selected_month_name . '_' . $selected_year_name); ?>.pdf';
      pdf.save(fileName);
    } catch (err) {
      console.error('PDF export error:', err);
      alert('Gagal mengekspor PDF. Silakan coba lagi.');
    } finally {
      noPrintElements.forEach(el => el.style.display = '');
      btn.innerHTML = originalHtml;
      btn.disabled = false;
    }
  }

  // Edit & Delete handlers for Rabas Tebang Potong
  const modalEditRtp = new bootstrap.Modal(document.getElementById('modalEditRTP'));

  function editRtp(id) {
    fetch('proses_rabas.php?action=get&id=' + id)
      .then(res => res.json())
      .then(res => {
        if (res.success && res.data) {
          const d = res.data;
          document.getElementById('edit_rtp_id').value = d.id;
          document.getElementById('edit_rtp_tanggal').value = d.tanggal;
          document.getElementById('edit_rtp_ulp').value = d.ulp;
          document.getElementById('edit_rtp_penyulang_rabas').value = d.penyulang_rabas;
          document.getElementById('edit_rtp_vol_rabas').value = d.vol_rabas;
          document.getElementById('edit_rtp_penyulang_tebang').value = d.penyulang_tebang;
          document.getElementById('edit_rtp_vol_tebang').value = d.vol_tebang;
          document.getElementById('edit_rtp_penyulang_potong').value = d.penyulang_potong;
          document.getElementById('edit_rtp_vol_potong').value = d.vol_potong;
          modalEditRtp.show();
        } else {
          Swal.fire('Error', res.message || 'Gagal memuat data', 'error');
        }
      })
      .catch(err => {
        console.error(err);
        Swal.fire('Error', 'Terjadi kesalahan sistem saat memuat data', 'error');
      });
  }

  function deleteRtp(id) {
    Swal.fire({
      title: 'Hapus data ini?',
      text: 'Data pekerjaan rabas/tebang/potong ini akan dihapus permanen.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc3545',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Hapus!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = 'proses_rabas.php?action=delete&id=' + id + '&redirect=visualisasi.php';
      }
    });
  }
</script>

<!-- Datalist Autocomplete Penyulang -->
<datalist id="listPenyulangRTP">
  <?php foreach ($penyulang_options as $p_opt): ?>
    <option value="<?php echo htmlspecialchars($p_opt); ?>"></option>
  <?php endforeach; ?>
</datalist>

<!-- Modal Input Rabas Tebang Potong -->
<div class="modal fade no-print" id="modalInputRTP" tabindex="-1" aria-labelledby="modalInputRTPLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <form action="proses_rabas.php" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="redirect" value="visualisasi.php">

        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title fs-6 fw-bold" id="modalInputRTPLabel">
            <i class="fa fa-plus-circle me-2"></i>Input Data Rabas, Tebang, dan Potong
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-bold small text-secondary">Tanggal Pekerjaan <span class="text-danger">*</span></label>
              <input type="date" name="tanggal" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold small text-secondary">ULP <span class="text-danger">*</span></label>
              <select name="ulp" class="form-select" required>
                <option value="">-- Pilih ULP --</option>
                <option value="Ponorogo">Ponorogo</option>
                <option value="Balong">Balong</option>
                <option value="Pacitan">Pacitan</option>
                <option value="Trenggalek">Trenggalek</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <!-- Rabas -->
            <div class="col-md-4">
              <div class="p-3 rounded border border-primary-subtle" style="background-color: #f0f7ff;">
                <h6 class="fw-bold text-primary mb-2 small"><i class="fa fa-cut me-1"></i> Rabas</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_rabas" list="listPenyulangRTP" class="form-control form-control-sm" placeholder="Contoh: Sumoroto">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_rabas" min="0" value="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>

            <!-- Tebang -->
            <div class="col-md-4">
              <div class="p-3 rounded border border-warning-subtle" style="background-color: #fffaf0;">
                <h6 class="fw-bold text-warning-emphasis mb-2 small"><i class="fa fa-tree me-1"></i> Tebang</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_tebang" list="listPenyulangRTP" class="form-control form-control-sm" placeholder="Contoh: Pulung">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_tebang" min="0" value="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>

            <!-- Potong -->
            <div class="col-md-4">
              <div class="p-3 rounded border border-secondary-subtle" style="background-color: #f8fafc;">
                <h6 class="fw-bold text-secondary mb-2 small"><i class="fa fa-wrench me-1"></i> Potong</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_potong" list="listPenyulangRTP" class="form-control form-control-sm" placeholder="Contoh: Pulung">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_potong" min="0" value="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
            <i class="fa fa-save me-1"></i> Simpan Data
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Rabas Tebang Potong -->
<div class="modal fade no-print" id="modalEditRTP" tabindex="-1" aria-labelledby="modalEditRTPLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <form action="proses_rabas.php" method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="redirect" value="visualisasi.php">
        <input type="hidden" name="id" id="edit_rtp_id">

        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title fs-6 fw-bold" id="modalEditRTPLabel">
            <i class="fa fa-edit me-2"></i>Edit Data Rabas, Tebang, dan Potong
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-bold small text-secondary">Tanggal Pekerjaan <span class="text-danger">*</span></label>
              <input type="date" name="tanggal" id="edit_rtp_tanggal" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold small text-secondary">ULP <span class="text-danger">*</span></label>
              <select name="ulp" id="edit_rtp_ulp" class="form-select" required>
                <option value="">-- Pilih ULP --</option>
                <option value="Ponorogo">Ponorogo</option>
                <option value="Balong">Balong</option>
                <option value="Pacitan">Pacitan</option>
                <option value="Trenggalek">Trenggalek</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <!-- Rabas -->
            <div class="col-md-4">
              <div class="p-3 rounded border border-primary-subtle" style="background-color: #f0f7ff;">
                <h6 class="fw-bold text-primary mb-2 small"><i class="fa fa-cut me-1"></i> Rabas</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_rabas" id="edit_rtp_penyulang_rabas" list="listPenyulangRTP" class="form-control form-control-sm">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_rabas" id="edit_rtp_vol_rabas" min="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>

            <!-- Tebang -->
            <div class="col-md-4">
              <div class="p-3 rounded border border-warning-subtle" style="background-color: #fffaf0;">
                <h6 class="fw-bold text-warning-emphasis mb-2 small"><i class="fa fa-tree me-1"></i> Tebang</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_tebang" id="edit_rtp_penyulang_tebang" list="listPenyulangRTP" class="form-control form-control-sm">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_tebang" id="edit_rtp_vol_tebang" min="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>

            <!-- Potong -->
            <div class="col-md-4">
              <div class="p-3 rounded border border-secondary-subtle" style="background-color: #f8fafc;">
                <h6 class="fw-bold text-secondary mb-2 small"><i class="fa fa-wrench me-1"></i> Potong</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_potong" id="edit_rtp_penyulang_potong" list="listPenyulangRTP" class="form-control form-control-sm">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_potong" id="edit_rtp_vol_potong" min="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if (isset($_SESSION['flash_msg'])): ?>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
      icon: '<?php echo $_SESSION['flash_msg']['type']; ?>',
      title: '<?php echo $_SESSION['flash_msg']['type'] === 'success' ? 'Berhasil!' : 'Pemberitahuan'; ?>',
      text: '<?php echo addslashes($_SESSION['flash_msg']['text']); ?>',
      timer: 3000,
      showConfirmButton: false,
      toast: true,
      position: 'top-end'
    });
  });
</script>
<?php unset($_SESSION['flash_msg']); endif; ?>

</body>
</html>
