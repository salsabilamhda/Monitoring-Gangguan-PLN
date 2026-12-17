<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . '/rekap_tm_helper.php';

$rule = get_pengaturan_rekap_tm();

// Parameter filter
$selected_tahun = isset($_REQUEST['tahun']) ? trim($_REQUEST['tahun']) : 'ALL';
$selected_bulan = isset($_REQUEST['bulan']) ? trim($_REQUEST['bulan']) : 'ALL';
$selected_ulp = isset($_REQUEST['ulp']) ? trim($_REQUEST['ulp']) : 'ALL';
$selected_switching = isset($_REQUEST['switching']) ? trim($_REQUEST['switching']) : 'ALL';
$sumber_baris = isset($_REQUEST['sumber_baris']) ? trim($_REQUEST['sumber_baris']) : 'MONITORING_ALL';

$month_names = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$month_short = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

// Helper hitung durasi menit desimal
function dash_compute_durasi_menit($tgl_ggn, $tgl_nyala, $durasi_str = '') {
    if (!empty($tgl_ggn) && !empty($tgl_nyala)) {
        $t1 = strtotime($tgl_ggn);
        $t2 = strtotime($tgl_nyala);
        if ($t1 !== false && $t2 !== false) {
            $diff = $t2 - $t1;
            if ($diff < 0) $diff = 0;
            return $diff / 60.0;
        }
    }
    $s = trim((string)$durasi_str);
    if ($s !== '') {
        if (preg_match('/^(\d+)\s*-\s*(\d{1,2}):(\d{1,2}):(\d{1,2})$/', $s, $m)) {
            return (((int)$m[1] * 86400) + ((int)$m[2] * 3600) + ((int)$m[3] * 60) + (int)$m[4]) / 60.0;
        }
        if (preg_match('/^(\d{1,2}):(\d{1,2}):(\d{1,2})$/', $s, $m)) {
            return (((int)$m[1] * 3600) + ((int)$m[2] * 60) + (int)$m[3]) / 60.0;
        }
    }
    return null;
}

function normalize_ulp_label($raw) {
    $u = strtoupper(trim((string)$raw));
    $u = trim((string)preg_replace('/^(ULP|POSKO)\s+/i', '', $u));
    return $u !== '' ? $u : 'LAINNYA';
}

function normalize_switching_label($raw) {
    $s = trim((string)$raw);
    if ($s === '') return 'Belum Terpetakan';
    return $s;
}

// Bangun peta VLOOKUP bertingkat: Tier 1 (Rekap Kode J) -> Tier 2 (Rekap FCO) -> Tier 3 (Monitoring All)
$maps = build_rekap_tm_lookup_maps();
$map_kodej = $maps['kodej'];
$map_fco = $maps['fco'];
$overrides = get_rekap_tm_overrides();

$all_entries = [];
$seen_keys = [];
$available_years = [];
$available_ulps = [];
$available_switchings = [];

// 1. Ambil baris utama dari Monitoring ALL APKT (No. Gangguan TM berawalan J)
$q_ma = @mysql_query("SELECT * FROM data_monitoring_all
                      WHERE UPPER(LEFT(TRIM(no_lapor), 1)) = 'J'
                      ORDER BY COALESCE(tanggal_padam, tanggal_lapor) DESC, id DESC");
if ($q_ma) {
    while ($ma = mysql_fetch_assoc($q_ma)) {
        $no_ggn = rtrim(trim((string)$ma['no_lapor']), '*');
        $lookup_key = normalize_kode_tm($no_ggn);
        if ($lookup_key !== '') {
            $seen_keys[$lookup_key] = true;
        }

        if ($lookup_key !== '' && isset($map_kodej[$lookup_key])) {
            $ulp = normalize_ulp_label($map_kodej[$lookup_key]['ulp']);
            $switching = normalize_switching_label($map_kodej[$lookup_key]['switching']);
            $penyulang = trim((string)$map_kodej[$lookup_key]['penyulang']);
            $recloser = trim((string)$map_kodej[$lookup_key]['recloser']);
            $sumber = 'Rekap Kode J';
        } elseif ($lookup_key !== '' && isset($map_fco[$lookup_key])) {
            $ulp = normalize_ulp_label($map_fco[$lookup_key]['ulp']);
            $switching = normalize_switching_label($map_fco[$lookup_key]['switching']);
            $penyulang = trim((string)$map_fco[$lookup_key]['penyulang']);
            $recloser = trim((string)$map_fco[$lookup_key]['recloser']);
            $sumber = 'Rekap FCO';
        } else {
            $raw_ulp = trim((string)((isset($ma['ulp']) ? $ma['ulp'] : (isset($ma['posko']) ? $ma['posko'] : ''))));
            $ulp = normalize_ulp_label($raw_ulp);
            $switching = 'Belum Terpetakan';
            $penyulang = '';
            $recloser = '';
            $sumber = 'Monitoring All';
        }

        $tgl_ggn = !empty($ma['tanggal_padam']) ? $ma['tanggal_padam'] : $ma['tanggal_lapor'];
        $tgl_nyala = !empty($ma['tanggal_nyala']) ? $ma['tanggal_nyala'] : '';
        $durasi_menit = dash_compute_durasi_menit($tgl_ggn, $tgl_nyala, (isset($ma['durasi']) ? $ma['durasi'] : ''));
        $ts = !empty($tgl_ggn) ? strtotime($tgl_ggn) : false;
        $yr = $ts ? (int)date('Y', $ts) : 0;
        $mo = $ts ? (int)date('n', $ts) : 0;

        if ($yr > 2000) $available_years[$yr] = true;
        $available_ulps[$ulp] = true;
        $available_switchings[$switching] = true;

        $all_entries[] = [
            'no_gangguan' => $no_ggn,
            'tahun' => $yr,
            'bulan' => $mo,
            'ulp' => $ulp,
            'switching' => $switching,
            'penyulang' => $penyulang,
            'recloser' => $recloser,
            'tgl_gangguan' => $tgl_ggn,
            'tgl_nyala' => $tgl_nyala,
            'durasi_menit' => $durasi_menit,
            'jml_plgn' => (int)((isset($ma['jml_plgn']) ? $ma['jml_plgn'] : 0)),
            'weather' => trim((string)((isset($ma['weather']) ? $ma['weather'] : ''))),
            'kategori' => evaluasi_kategori_tm($durasi_menit, $rule),
            'sumber' => $sumber
        ];
    }
}

// 2. Mode GABUNGAN (jika dipilih)
if ($sumber_baris === 'GABUNGAN') {
    foreach ($map_kodej as $k => $kj) {
        if (isset($seen_keys[$k])) continue;
        $seen_keys[$k] = true;
        $durasi_menit = dash_compute_durasi_menit($kj['tgl_gangguan'], $kj['tgl_nyala'], '');
        $ts = !empty($kj['tgl_gangguan']) ? strtotime($kj['tgl_gangguan']) : false;
        $yr = $ts ? (int)date('Y', $ts) : 0;
        $mo = $ts ? (int)date('n', $ts) : 0;
        $ulp = normalize_ulp_label($kj['ulp']);
        $sw = normalize_switching_label($kj['switching']);
        if ($yr > 2000) $available_years[$yr] = true;
        $available_ulps[$ulp] = true;
        $available_switchings[$sw] = true;

        $all_entries[] = [
            'no_gangguan' => $kj['kode_asli'],
            'tahun' => $yr,
            'bulan' => $mo,
            'ulp' => $ulp,
            'switching' => $sw,
            'penyulang' => trim((string)$kj['penyulang']),
            'recloser' => trim((string)$kj['recloser']),
            'tgl_gangguan' => $kj['tgl_gangguan'],
            'tgl_nyala' => $kj['tgl_nyala'],
            'durasi_menit' => $durasi_menit,
            'jml_plgn' => 0,
            'weather' => '',
            'kategori' => evaluasi_kategori_tm($durasi_menit, $rule),
            'sumber' => 'Rekap Kode J'
        ];
    }
    foreach ($map_fco as $k => $fc) {
        if (isset($seen_keys[$k])) continue;
        $seen_keys[$k] = true;
        $durasi_menit = dash_compute_durasi_menit($fc['tgl_gangguan'], $fc['tgl_nyala'], '');
        $ts = !empty($fc['tgl_gangguan']) ? strtotime($fc['tgl_gangguan']) : false;
        $yr = $ts ? (int)date('Y', $ts) : 0;
        $mo = $ts ? (int)date('n', $ts) : 0;
        $ulp = normalize_ulp_label($fc['ulp']);
        $sw = normalize_switching_label($fc['switching']);
        if ($yr > 2000) $available_years[$yr] = true;
        $available_ulps[$ulp] = true;
        $available_switchings[$sw] = true;

        $all_entries[] = [
            'no_gangguan' => $fc['kode_asli'],
            'tahun' => $yr,
            'bulan' => $mo,
            'ulp' => $ulp,
            'switching' => $sw,
            'penyulang' => trim((string)$fc['penyulang']),
            'recloser' => '',
            'tgl_gangguan' => $fc['tgl_gangguan'],
            'tgl_nyala' => $fc['tgl_nyala'],
            'durasi_menit' => $durasi_menit,
            'jml_plgn' => 0,
            'weather' => '',
            'kategori' => evaluasi_kategori_tm($durasi_menit, $rule),
            'sumber' => 'Rekap FCO'
        ];
    }
    usort($all_entries, function ($a, $b) {
        return strcmp((string)$b['tgl_gangguan'], (string)$a['tgl_gangguan']);
    });
}

$years_list = array_keys($available_years);
rsort($years_list);
if (empty($years_list)) $years_list[] = (int)date('Y');

$ulps_list = array_keys($available_ulps);
sort($ulps_list);

$switchings_list = array_keys($available_switchings);
sort($switchings_list);

// Terapkan filter & hitung agregasi
$filtered = [];
$monthly_perm = array_fill(1, 12, 0);
$monthly_temp = array_fill(1, 12, 0);
$monthly_by_ulp = []; // ulp => ['total'=>[1..12], 'perm'=>[1..12], 'temp'=>[1..12]]

$kpi_total = 0;
$kpi_perm = 0;
$kpi_temp = 0;
$kpi_durasi_sum = 0.0;
$kpi_durasi_cnt = 0;
$kpi_plgn_sum = 0;
$src_kodej = 0;
$src_fco = 0;
$src_ma = 0;

$by_ulp = [];       // ulp => [perm, temp, total, dur_sum, dur_cnt, pmt, recl, cotrafo, cojar, lain]
$by_switching = []; // sw => count
$by_penyulang = []; // penyulang => [perm, temp, total]
$by_recloser = [];  // recloser => count
$by_weather = [];   // weather => count

foreach ($all_entries as $e) {
    $ov_key = normalize_kode_tm($e['no_gangguan']);
    if ($ov_key !== '' && isset($overrides[$ov_key])) {
        $ov = $overrides[$ov_key];
        if ((int)$ov['is_deleted'] === 1) continue;
        if ($ov['ulp'] !== null && $ov['ulp'] !== '') $e['ulp'] = normalize_ulp_label($ov['ulp']);
        if ($ov['switching'] !== null && $ov['switching'] !== '') $e['switching'] = normalize_switching_label($ov['switching']);
        if ($ov['penyulang'] !== null && $ov['penyulang'] !== '') $e['penyulang'] = trim((string)$ov['penyulang']);
        if ($ov['recloser'] !== null) $e['recloser'] = trim((string)$ov['recloser']);
        if (!empty($ov['tgl_gangguan'])) $e['tgl_gangguan'] = $ov['tgl_gangguan'];
        if (!empty($ov['tgl_nyala'])) $e['tgl_nyala'] = $ov['tgl_nyala'];
        if (!empty($ov['tgl_gangguan']) || !empty($ov['tgl_nyala'])) {
            $e['durasi_menit'] = dash_compute_durasi_menit($e['tgl_gangguan'], $e['tgl_nyala'], '');
            $e['kategori'] = evaluasi_kategori_tm($e['durasi_menit'], $rule);
        }
        $e['sumber'] = 'Manual Admin';
    }

    if ($selected_tahun !== 'ALL' && (int)$selected_tahun !== (int)$e['tahun']) continue;
    if ($selected_ulp !== 'ALL' && strcasecmp($selected_ulp, $e['ulp']) !== 0) continue;
    if ($selected_switching !== 'ALL' && strcasecmp($selected_switching, $e['switching']) !== 0) continue;

    $is_perm = (strcasecmp($e['kategori'], $rule['label_benar']) === 0);

    // Trend bulanan mengabaikan filter bulan agar grafik 12 bulan tetap utuh
    if ($e['bulan'] >= 1 && $e['bulan'] <= 12) {
        if ($is_perm) $monthly_perm[$e['bulan']]++;
        else $monthly_temp[$e['bulan']]++;

        $u_m = $e['ulp'];
        if (!isset($monthly_by_ulp[$u_m])) {
            $monthly_by_ulp[$u_m] = [
                'total' => array_fill(1, 12, 0),
                'perm' => array_fill(1, 12, 0),
                'temp' => array_fill(1, 12, 0)
            ];
        }
        $monthly_by_ulp[$u_m]['total'][$e['bulan']]++;
        if ($is_perm) $monthly_by_ulp[$u_m]['perm'][$e['bulan']]++;
        else $monthly_by_ulp[$u_m]['temp'][$e['bulan']]++;
    }

    if ($selected_bulan !== 'ALL' && (int)$selected_bulan !== (int)$e['bulan']) continue;

    $filtered[] = $e;
    $kpi_total++;
    if ($is_perm) $kpi_perm++;
    else $kpi_temp++;

    if ($e['durasi_menit'] !== null) {
        $kpi_durasi_sum += (float)$e['durasi_menit'];
        $kpi_durasi_cnt++;
    }
    $kpi_plgn_sum += (int)$e['jml_plgn'];

    if ($e['sumber'] === 'Rekap Kode J') $src_kodej++;
    elseif ($e['sumber'] === 'Rekap FCO') $src_fco++;
    else $src_ma++;

    // Per ULP
    $u = $e['ulp'];
    if (!isset($by_ulp[$u])) {
        $by_ulp[$u] = ['perm' => 0, 'temp' => 0, 'total' => 0, 'dur_sum' => 0.0, 'dur_cnt' => 0, 'pmt' => 0, 'recl' => 0, 'cotrafo' => 0, 'cojar' => 0, 'lain' => 0];
    }
    $by_ulp[$u]['total']++;
    if ($is_perm) $by_ulp[$u]['perm']++; else $by_ulp[$u]['temp']++;
    if ($e['durasi_menit'] !== null) {
        $by_ulp[$u]['dur_sum'] += (float)$e['durasi_menit'];
        $by_ulp[$u]['dur_cnt']++;
    }
    $sw_up = strtoupper($e['switching']);
    if ($sw_up === 'PMT') $by_ulp[$u]['pmt']++;
    elseif (strpos($sw_up, 'RECL') !== false) $by_ulp[$u]['recl']++;
    elseif (strpos($sw_up, 'TRAFO') !== false) $by_ulp[$u]['cotrafo']++;
    elseif (strpos($sw_up, 'JARINGAN') !== false || strpos($sw_up, 'BRANCH') !== false) $by_ulp[$u]['cojar']++;
    else $by_ulp[$u]['lain']++;

    // Per Switching
    $sw = $e['switching'];
    $by_switching[$sw] = ((isset($by_switching[$sw]) ? $by_switching[$sw] : 0)) + 1;

    // Per Penyulang
    if ($e['penyulang'] !== '') {
        $p = strtoupper($e['penyulang']);
        if (!isset($by_penyulang[$p])) $by_penyulang[$p] = ['perm' => 0, 'temp' => 0, 'total' => 0];
        $by_penyulang[$p]['total']++;
        if ($is_perm) $by_penyulang[$p]['perm']++; else $by_penyulang[$p]['temp']++;
    }

    // Per Recloser
    if ($e['recloser'] !== '') {
        $rc = strtoupper($e['recloser']);
        $by_recloser[$rc] = ((isset($by_recloser[$rc]) ? $by_recloser[$rc] : 0)) + 1;
    }

    // Per Weather
    if ($e['weather'] !== '') {
        $w = ucwords(strtolower($e['weather']));
        $by_weather[$w] = ((isset($by_weather[$w]) ? $by_weather[$w] : 0)) + 1;
    }
}

$kpi_avg_durasi = ($kpi_durasi_cnt > 0) ? ($kpi_durasi_sum / $kpi_durasi_cnt) : 0.0;
$kpi_total_jam = $kpi_durasi_sum / 60.0;
$pct_perm = ($kpi_total > 0) ? round(($kpi_perm / $kpi_total) * 100, 1) : 0;
$pct_temp = ($kpi_total > 0) ? round(($kpi_temp / $kpi_total) * 100, 1) : 0;

// Urutkan ULP berdasarkan total desc
uasort($by_ulp, function ($a, $b) { return $b['total'] - $a['total']; });
arsort($by_switching);
uasort($by_penyulang, function ($a, $b) { return $b['total'] - $a['total']; });
$top_penyulang = array_slice($by_penyulang, 0, 10, true);
arsort($by_recloser);
$top_recloser = array_slice($by_recloser, 0, 10, true);
arsort($by_weather);

// 10 gangguan terbaru & 10 durasi terlama
$recent_rows = array_slice($filtered, 0, 10);
$longest_rows = $filtered;
usort($longest_rows, function ($a, $b) {
    $va = (float)(isset($a['durasi_menit']) ? $a['durasi_menit'] : -1);
    $vb = (float)(isset($b['durasi_menit']) ? $b['durasi_menit'] : -1);
    if ($vb == $va) return 0;
    return ($vb > $va) ? 1 : -1;
});
$longest_rows = array_slice($longest_rows, 0, 10);

$nilai_rule_fmt = rtrim(rtrim(number_format((float)$rule['nilai_batas'], 4, ',', ''), '0'), ',');
if ($nilai_rule_fmt === '') $nilai_rule_fmt = '0';
$satuan_label = ($rule['satuan'] === 'detik') ? 'Detik' : 'Menit';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Monitoring Gangguan TM</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>

  <style>
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      background-color: #f4f6f9;
      color: #1e293b;
      padding: 14px 16px 60px 16px;
      margin: 0;
    }
    .dash-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .dash-title {
      font-weight: 700;
      color: #242c6d;
      margin: 0;
      font-size: 20px;
    }
    .dash-subtitle {
      font-size: 12px;
      color: #64748b;
    }
    .card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
      background: #ffffff;
    }
    .card-header-clean {
      background: transparent;
      border-bottom: 1px solid #eef2f7;
      padding: 12px 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 6px;
    }
    .card-header-clean h6 {
      margin: 0;
      font-weight: 700;
      font-size: 13.5px;
      color: #242c6d;
    }
    .kpi-card {
      border-left: 4px solid #242c6d;
      transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .kpi-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }
    .kpi-label {
      font-size: 11px;
      font-weight: 700;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .kpi-value {
      font-size: 24px;
      font-weight: 800;
      margin: 4px 0 2px 0;
      line-height: 1.15;
    }
    .kpi-meta {
      font-size: 11px;
      color: #64748b;
    }
    .kpi-total { border-left-color: #242c6d; }
    .kpi-perm  { border-left-color: #dc2626; }
    .kpi-temp  { border-left-color: #16a34a; }
    .kpi-avg   { border-left-color: #f59e0b; }
    .kpi-sum   { border-left-color: #7c3aed; }
    .kpi-plg   { border-left-color: #0284c7; }
    .chart-wrap {
      position: relative;
      height: 270px;
      width: 100%;
    }
    .chart-wrap-tall {
      position: relative;
      height: 310px;
      width: 100%;
    }
    .filter-label {
      font-size: 11px;
      font-weight: 700;
      color: #475569;
      margin-bottom: 3px;
      text-transform: uppercase;
    }
    .table-tm thead th {
      background-color: #242c6d;
      color: #ffffff;
      font-size: 11px;
      font-weight: 600;
      text-align: center;
      vertical-align: middle;
      white-space: nowrap;
      padding: 8px 6px;
    }
    .table-tm tbody td {
      font-size: 11.5px;
      vertical-align: middle;
      padding: 6px 8px;
    }
    .badge-perm {
      background-color: #fee2e2;
      color: #b91c1c;
      font-weight: 700;
      font-size: 10.5px;
      padding: 3px 8px;
      border-radius: 10px;
    }
    .badge-temp {
      background-color: #dcfce7;
      color: #15803d;
      font-weight: 700;
      font-size: 10.5px;
      padding: 3px 8px;
      border-radius: 10px;
    }
    .badge-rule {
      background: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-size: 11.5px;
      font-weight: 600;
      padding: 5px 10px;
      border-radius: 8px;
    }
  </style>
</head>
<body>
<div id="content-wrapper">

<div class="dash-header">
  <div>
    <h4 class="dash-title"><i class="fa fa-bolt text-warning me-2"></i>Dashboard Monitoring Gangguan TM</h4>
    <div class="dash-subtitle">
      Analisis khusus Gangguan TM hasil VLOOKUP Bertingkat: <b>Rekap Kode J</b> &rarr; <b>Rekap FCO</b> &rarr; <b>Monitoring ALL APKT</b>
    </div>
  </div>
  <div class="d-flex align-items-center gap-2 flex-wrap no-print">
    <span class="badge-rule">
      <i class="fa fa-sliders-h me-1"></i>
      Aturan: Durasi <?php echo htmlspecialchars($rule['operator'] . ' ' . $nilai_rule_fmt . ' ' . $satuan_label); ?> = <?php echo htmlspecialchars($rule['label_benar']); ?>
    </span>
    <button type="button" class="btn btn-danger btn-sm shadow-sm d-flex align-items-center gap-1" id="btnExportPdf" onclick="exportToPdf()">
      <i class="fa fa-file-pdf"></i> <span>Export PDF</span>
    </button>
    <a href="rekap_gangguan_tm.php" class="btn btn-primary btn-sm" style="background-color:#242c6d; border-color:#242c6d;">
      <i class="fa fa-table me-1"></i> Buka Rekap Gangguan TM
    </a>
  </div>
</div>

<!-- Filter Bar -->
<div class="card mb-3 filter-card">
  <div class="card-body py-3">
    <form method="GET" action="" class="row g-2 align-items-end">
      <div class="col-md-2 col-6">
        <label class="filter-label">Tahun</label>
        <select name="tahun" class="form-select form-select-sm">
          <option value="ALL" <?php echo $selected_tahun === 'ALL' ? 'selected' : ''; ?>>Semua Tahun</option>
          <?php foreach ($years_list as $y): ?>
            <option value="<?php echo $y; ?>" <?php echo (string)$selected_tahun === (string)$y ? 'selected' : ''; ?>><?php echo $y; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 col-6">
        <label class="filter-label">Bulan</label>
        <select name="bulan" class="form-select form-select-sm">
          <option value="ALL" <?php echo $selected_bulan === 'ALL' ? 'selected' : ''; ?>>Semua Bulan</option>
          <?php foreach ($month_names as $num => $name): ?>
            <option value="<?php echo $num; ?>" <?php echo (string)$selected_bulan === (string)$num ? 'selected' : ''; ?>><?php echo $name; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 col-6">
        <label class="filter-label">ULP</label>
        <select name="ulp" class="form-select form-select-sm">
          <option value="ALL" <?php echo $selected_ulp === 'ALL' ? 'selected' : ''; ?>>Semua ULP</option>
          <?php foreach ($ulps_list as $u): ?>
            <option value="<?php echo htmlspecialchars($u); ?>" <?php echo strcasecmp($selected_ulp, $u) === 0 ? 'selected' : ''; ?>><?php echo htmlspecialchars($u); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 col-6">
        <label class="filter-label">Switching</label>
        <select name="switching" class="form-select form-select-sm">
          <option value="ALL" <?php echo $selected_switching === 'ALL' ? 'selected' : ''; ?>>Semua Switching</option>
          <?php foreach ($switchings_list as $sw): ?>
            <option value="<?php echo htmlspecialchars($sw); ?>" <?php echo strcasecmp($selected_switching, $sw) === 0 ? 'selected' : ''; ?>><?php echo htmlspecialchars($sw); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 col-6">
        <label class="filter-label">Sumber Baris</label>
        <select name="sumber_baris" class="form-select form-select-sm">
          <option value="MONITORING_ALL" <?php echo $sumber_baris === 'MONITORING_ALL' ? 'selected' : ''; ?>>Monitoring All (Excel)</option>
          <option value="GABUNGAN" <?php echo $sumber_baris === 'GABUNGAN' ? 'selected' : ''; ?>>Gabungan Semua Rekap</option>
        </select>
      </div>
      <div class="col-md-2 col-6 d-flex gap-1">
        <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-semibold" style="background-color:#242c6d; border-color:#242c6d;">
          <i class="fa fa-filter me-1"></i> Terapkan
        </button>
        <a href="dashboard_gangguan_tm.php" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
          <i class="fa fa-undo"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-3">
  <div class="col-xl-2 col-md-4 col-6">
    <div class="card kpi-card kpi-total h-100">
      <div class="card-body py-3">
        <div class="kpi-label">Total Gangguan TM</div>
        <div class="kpi-value text-primary"><?php echo number_format($kpi_total); ?></div>
        <div class="kpi-meta">Kode J: <b><?php echo $src_kodej; ?></b> | FCO: <b><?php echo $src_fco; ?></b> | MA: <b><?php echo $src_ma; ?></b></div>
      </div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-6">
    <div class="card kpi-card kpi-perm h-100">
      <div class="card-body py-3">
        <div class="kpi-label"><?php echo htmlspecialchars($rule['label_benar']); ?></div>
        <div class="kpi-value text-danger"><?php echo number_format($kpi_perm); ?></div>
        <div class="kpi-meta"><b><?php echo $pct_perm; ?>%</b> dari total gangguan</div>
      </div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-6">
    <div class="card kpi-card kpi-temp h-100">
      <div class="card-body py-3">
        <div class="kpi-label"><?php echo htmlspecialchars($rule['label_salah']); ?></div>
        <div class="kpi-value text-success"><?php echo number_format($kpi_temp); ?></div>
        <div class="kpi-meta"><b><?php echo $pct_temp; ?>%</b> dari total gangguan</div>
      </div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-6">
    <div class="card kpi-card kpi-avg h-100">
      <div class="card-body py-3">
        <div class="kpi-label">Rata-rata Durasi</div>
        <div class="kpi-value text-warning"><?php echo number_format($kpi_avg_durasi, 1, ',', '.'); ?> <small class="fs-6 fw-normal">mnt</small></div>
        <div class="kpi-meta">Dari <?php echo number_format($kpi_durasi_cnt); ?> kejadian terukur</div>
      </div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-6">
    <div class="card kpi-card kpi-sum h-100">
      <div class="card-body py-3">
        <div class="kpi-label">Total Durasi Padam</div>
        <div class="kpi-value" style="color:#7c3aed;"><?php echo number_format($kpi_total_jam, 1, ',', '.'); ?> <small class="fs-6 fw-normal">jam</small></div>
        <div class="kpi-meta"><?php echo number_format($kpi_durasi_sum, 0, ',', '.'); ?> menit kumulatif</div>
      </div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-6">
    <div class="card kpi-card kpi-plg h-100">
      <div class="card-body py-3">
        <div class="kpi-label">Pelanggan Terdampak</div>
        <div class="kpi-value text-info"><?php echo number_format($kpi_plgn_sum, 0, ',', '.'); ?></div>
        <div class="kpi-meta">Akumulasi Jml Plgn APKT</div>
      </div>
    </div>
  </div>
</div>

<!-- Charts Row 1: Tren Bulanan & Proporsi Kategori -->
<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header-clean">
        <h6><i class="fa fa-chart-column me-2"></i>Tren Gangguan TM per Bulan (<?php echo htmlspecialchars($rule['label_benar']); ?> vs <?php echo htmlspecialchars($rule['label_salah']); ?>)</h6>
        <span class="badge bg-light text-secondary border">12 Bulan</span>
      </div>
      <div class="card-body">
        <div class="chart-wrap"><canvas id="chartMonthly"></canvas></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header-clean">
        <h6><i class="fa fa-chart-pie me-2"></i>Proporsi Kategori Gangguan TM</h6>
        <span class="badge bg-light text-secondary border"><?php echo number_format($kpi_total); ?> Kasus</span>
      </div>
      <div class="card-body">
        <div class="chart-wrap"><canvas id="chartKategori"></canvas></div>
      </div>
    </div>
  </div>
</div>

<!-- Charts Row 2: Per ULP & Per Switching -->
<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header-clean">
        <h6><i class="fa fa-building me-2"></i>Distribusi Gangguan TM per ULP</h6>
        <span class="badge bg-light text-secondary border"><?php echo count($by_ulp); ?> ULP</span>
      </div>
      <div class="card-body">
        <div class="chart-wrap"><canvas id="chartUlp"></canvas></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header-clean">
        <h6><i class="fa fa-code-branch me-2"></i>Distribusi Berdasarkan Switching</h6>
        <span class="badge bg-light text-secondary border">PMT / RECL-PMCB / CO Trafo</span>
      </div>
      <div class="card-body">
        <div class="chart-wrap"><canvas id="chartSwitching"></canvas></div>
      </div>
    </div>
  </div>
</div>

<!-- Charts Row 2b: Tren Gangguan TM per ULP per Bulan (12 Bulan) -->
<div class="row g-3 mb-3">
  <div class="col-12">
    <div class="card">
      <div class="card-header-clean">
        <h6><i class="fa fa-chart-bar me-2"></i>Tren Gangguan TM per ULP per Bulan (Jan &ndash; Des)</h6>
        <div class="btn-group btn-group-sm" role="group" aria-label="Mode Grafik ULP Bulanan">
          <button type="button" class="btn btn-primary active py-1 px-2" data-ulp-mode="total" style="font-size:11px;">Total</button>
          <button type="button" class="btn btn-outline-danger py-1 px-2" data-ulp-mode="perm" style="font-size:11px;"><?php echo htmlspecialchars($rule['label_benar']); ?></button>
          <button type="button" class="btn btn-outline-success py-1 px-2" data-ulp-mode="temp" style="font-size:11px;"><?php echo htmlspecialchars($rule['label_salah']); ?></button>
        </div>
      </div>
      <div class="card-body">
        <div class="chart-wrap"><canvas id="chartUlpMonthly"></canvas></div>
      </div>
    </div>
  </div>
</div>

<!-- Charts Row 3: Top 10 Penyulang & Top 10 Recloser -->
<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header-clean">
        <h6><i class="fa fa-project-diagram me-2"></i>Top 10 Penyulang Gangguan TM Terbanyak</h6>
        <span class="badge bg-light text-secondary border">Permanen vs Temporer</span>
      </div>
      <div class="card-body">
        <div class="chart-wrap-tall"><canvas id="chartPenyulang"></canvas></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header-clean">
        <h6><i class="fa fa-broadcast-tower me-2"></i>Top 10 Recloser / Keypoint Terbanyak</h6>
        <span class="badge bg-light text-secondary border">Dari Rekap Kode J</span>
      </div>
      <div class="card-body">
        <div class="chart-wrap-tall"><canvas id="chartRecloser"></canvas></div>
      </div>
    </div>
  </div>
</div>

<!-- Matriks Ringkasan ULP x Switching -->
<div class="card mb-3">
  <div class="card-header-clean">
    <h6><i class="fa fa-th me-2"></i>Matriks Ringkasan ULP &times; Switching</h6>
    <span class="badge bg-light text-secondary border">Rekap Otomatis</span>
  </div>
  <div class="card-body p-2">
    <div class="table-responsive">
      <table class="table table-bordered table-hover table-sm table-tm mb-0">
        <thead>
          <tr>
            <th>ULP</th>
            <th>PMT</th>
            <th>RECL-PMCB</th>
            <th>CO Trafo</th>
            <th>CO Jaringan</th>
            <th>Lainnya</th>
            <th><?php echo htmlspecialchars($rule['label_benar']); ?></th>
            <th><?php echo htmlspecialchars($rule['label_salah']); ?></th>
            <th>Total</th>
            <th>Rata-rata Durasi (mnt)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($by_ulp)): ?>
            <tr><td colspan="10" class="text-center text-muted py-3">Belum ada data untuk filter ini.</td></tr>
          <?php else: ?>
            <?php foreach ($by_ulp as $u_name => $st):
              $avg_u = $st['dur_cnt'] > 0 ? ($st['dur_sum'] / $st['dur_cnt']) : 0;
            ?>
            <tr>
              <td class="fw-bold"><?php echo htmlspecialchars($u_name); ?></td>
              <td class="text-center"><?php echo number_format($st['pmt']); ?></td>
              <td class="text-center"><?php echo number_format($st['recl']); ?></td>
              <td class="text-center"><?php echo number_format($st['cotrafo']); ?></td>
              <td class="text-center"><?php echo number_format($st['cojar']); ?></td>
              <td class="text-center"><?php echo number_format($st['lain']); ?></td>
              <td class="text-center"><span class="badge-perm"><?php echo number_format($st['perm']); ?></span></td>
              <td class="text-center"><span class="badge-temp"><?php echo number_format($st['temp']); ?></span></td>
              <td class="text-center fw-bold"><?php echo number_format($st['total']); ?></td>
              <td class="text-center"><?php echo number_format($avg_u, 1, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Tabel Kejadian Terbaru & Durasi Terlama -->
<div class="card">
  <div class="card-header-clean">
    <h6><i class="fa fa-list me-2"></i>Daftar Kejadian Gangguan TM</h6>
    <ul class="nav nav-pills nav-pills-sm" id="tmTab" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active py-1 px-3 small" data-bs-toggle="pill" data-bs-target="#tabRecent" type="button">10 Terbaru</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link py-1 px-3 small" data-bs-toggle="pill" data-bs-target="#tabLongest" type="button">10 Durasi Terlama</button>
      </li>
    </ul>
  </div>
  <div class="card-body p-2">
    <div class="tab-content">
      <div class="tab-pane fade show active" id="tabRecent">
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-sm table-tm mb-0">
            <thead>
              <tr>
                <th>No</th>
                <th>No. Gangguan TM</th>
                <th>ULP</th>
                <th>Switching</th>
                <th>Penyulang</th>
                <th>Recloser</th>
                <th>Tgl Gangguan</th>
                <th>Durasi (mnt)</th>
                <th>Kategori</th>
                <th>Sumber VLOOKUP</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recent_rows)): ?>
                <tr><td colspan="10" class="text-center text-muted py-3">Belum ada data.</td></tr>
              <?php else: $i = 1; foreach ($recent_rows as $r):
                $is_p = (strcasecmp($r['kategori'], $rule['label_benar']) === 0);
              ?>
              <tr>
                <td class="text-center"><?php echo $i++; ?></td>
                <td class="text-center fw-bold"><?php echo htmlspecialchars($r['no_gangguan']); ?></td>
                <td><?php echo htmlspecialchars($r['ulp']); ?></td>
                <td class="text-center"><?php echo htmlspecialchars($r['switching']); ?></td>
                <td><?php echo htmlspecialchars($r['penyulang'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($r['recloser'] ?: '-'); ?></td>
                <td class="text-center"><?php echo !empty($r['tgl_gangguan']) ? date('d/m/Y H:i:s', strtotime($r['tgl_gangguan'])) : '-'; ?></td>
                <td class="text-center fw-semibold"><?php echo format_durasi_desimal_id($r['durasi_menit']); ?></td>
                <td class="text-center"><span class="<?php echo $is_p ? 'badge-perm' : 'badge-temp'; ?>"><?php echo htmlspecialchars($r['kategori']); ?></span></td>
                <td class="text-center"><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($r['sumber']); ?></span></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-pane fade" id="tabLongest">
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-sm table-tm mb-0">
            <thead>
              <tr>
                <th>No</th>
                <th>No. Gangguan TM</th>
                <th>ULP</th>
                <th>Switching</th>
                <th>Penyulang</th>
                <th>Recloser</th>
                <th>Tgl Gangguan</th>
                <th>Durasi (mnt)</th>
                <th>Kategori</th>
                <th>Sumber VLOOKUP</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($longest_rows)): ?>
                <tr><td colspan="10" class="text-center text-muted py-3">Belum ada data.</td></tr>
              <?php else: $i = 1; foreach ($longest_rows as $r):
                $is_p = (strcasecmp($r['kategori'], $rule['label_benar']) === 0);
              ?>
              <tr>
                <td class="text-center"><?php echo $i++; ?></td>
                <td class="text-center fw-bold"><?php echo htmlspecialchars($r['no_gangguan']); ?></td>
                <td><?php echo htmlspecialchars($r['ulp']); ?></td>
                <td class="text-center"><?php echo htmlspecialchars($r['switching']); ?></td>
                <td><?php echo htmlspecialchars($r['penyulang'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($r['recloser'] ?: '-'); ?></td>
                <td class="text-center"><?php echo !empty($r['tgl_gangguan']) ? date('d/m/Y H:i:s', strtotime($r['tgl_gangguan'])) : '-'; ?></td>
                <td class="text-center fw-bold text-danger"><?php echo format_durasi_desimal_id($r['durasi_menit']); ?></td>
                <td class="text-center"><span class="<?php echo $is_p ? 'badge-perm' : 'badge-temp'; ?>"><?php echo htmlspecialchars($r['kategori']); ?></span></td>
                <td class="text-center"><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($r['sumber']); ?></span></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  Chart.register(ChartDataLabels);

  const labelPerm = <?php echo json_encode($rule['label_benar']); ?>;
  const labelTemp = <?php echo json_encode($rule['label_salah']); ?>;

  // 1. Tren Bulanan
  new Chart(document.getElementById('chartMonthly'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(array_values($month_short)); ?>,
      datasets: [
        {
          label: labelPerm,
          data: <?php echo json_encode(array_values($monthly_perm)); ?>,
          backgroundColor: '#ef4444',
          borderRadius: 4
        },
        {
          label: labelTemp,
          data: <?php echo json_encode(array_values($monthly_temp)); ?>,
          backgroundColor: '#22c55e',
          borderRadius: 4
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' },
        datalabels: {
          color: '#fff',
          font: { weight: 'bold', size: 10 },
          formatter: v => v > 0 ? v : ''
        }
      },
      scales: {
        x: { stacked: true, grid: { display: false } },
        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
      }
    }
  });

  // 2. Proporsi Kategori
  new Chart(document.getElementById('chartKategori'), {
    type: 'doughnut',
    data: {
      labels: [labelPerm, labelTemp],
      datasets: [{
        data: [<?php echo (int)$kpi_perm; ?>, <?php echo (int)$kpi_temp; ?>],
        backgroundColor: ['#ef4444', '#22c55e'],
        borderWidth: 2,
        borderColor: '#ffffff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '58%',
      plugins: {
        legend: { position: 'bottom' },
        datalabels: {
          color: '#fff',
          font: { weight: 'bold', size: 12 },
          formatter: (v, ctx) => {
            const sum = ctx.dataset.data.reduce((a, b) => a + b, 0);
            if (!sum || !v) return '';
            return v + ' (' + ((v / sum) * 100).toFixed(1) + '%)';
          }
        }
      }
    }
  });

  // 3. Per ULP
  new Chart(document.getElementById('chartUlp'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(array_keys($by_ulp)); ?>,
      datasets: [
        {
          label: labelPerm,
          data: <?php echo json_encode(array_map(function($x){ return $x['perm']; }, array_values($by_ulp))); ?>,
          backgroundColor: '#ef4444',
          borderRadius: 4
        },
        {
          label: labelTemp,
          data: <?php echo json_encode(array_map(function($x){ return $x['temp']; }, array_values($by_ulp))); ?>,
          backgroundColor: '#22c55e',
          borderRadius: 4
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' },
        datalabels: {
          color: '#1e293b',
          anchor: 'end',
          align: 'top',
          font: { weight: 'bold', size: 10 },
          formatter: v => v > 0 ? v : ''
        }
      },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 } }
      }
    }
  });

  // 4. Per Switching
  new Chart(document.getElementById('chartSwitching'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(array_keys($by_switching)); ?>,
      datasets: [{
        label: 'Jumlah Gangguan',
        data: <?php echo json_encode(array_values($by_switching)); ?>,
        backgroundColor: ['#242c6d', '#0284c7', '#f59e0b', '#7c3aed', '#64748b', '#10b981'],
        borderRadius: 6
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        datalabels: {
          color: '#1e293b',
          anchor: 'end',
          align: 'right',
          font: { weight: 'bold', size: 11 },
          formatter: v => v > 0 ? v : ''
        }
      },
      scales: {
        x: { beginAtZero: true, ticks: { precision: 0 } },
        y: { grid: { display: false } }
      }
    }
  });

  // 4b. Tren Gangguan TM per ULP per Bulan (12 Bulan)
  const monthlyByUlpRaw = <?php echo json_encode($monthly_by_ulp); ?>;
  const ulpPalette = {
    'PONOROGO': '#242c6d',
    'TRENGGALEK': '#0284c7',
    'PACITAN': '#f59e0b',
    'BALONG': '#10b981'
  };
  const fallbackColors = ['#7c3aed', '#ec4899', '#64748b', '#14b8a6'];
  const ulpKeysMonthly = Object.keys(monthlyByUlpRaw).sort();

  function buildUlpMonthlyDatasets(mode) {
    return ulpKeysMonthly.map((u, idx) => ({
      label: u,
      data: Object.values(monthlyByUlpRaw[u][mode]),
      backgroundColor: ulpPalette[u] || fallbackColors[idx % fallbackColors.length],
      borderRadius: 4
    }));
  }

  const chartUlpMonthly = new Chart(document.getElementById('chartUlpMonthly'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(array_values($month_short)); ?>,
      datasets: buildUlpMonthlyDatasets('total')
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' },
        datalabels: {
          color: '#1e293b',
          anchor: 'end',
          align: 'top',
          font: { weight: 'bold', size: 10 },
          formatter: v => v > 0 ? v : ''
        }
      },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 } }
      }
    }
  });

  document.querySelectorAll('[data-ulp-mode]').forEach(btn => {
    btn.addEventListener('click', function() {
      const mode = this.getAttribute('data-ulp-mode');
      document.querySelectorAll('[data-ulp-mode]').forEach(b => {
        const m = b.getAttribute('data-ulp-mode');
        b.classList.remove('active', 'btn-primary', 'btn-danger', 'btn-success', 'btn-outline-primary', 'btn-outline-danger', 'btn-outline-success');
        if (m === mode) {
          b.classList.add('active', m === 'perm' ? 'btn-danger' : (m === 'temp' ? 'btn-success' : 'btn-primary'));
        } else {
          b.classList.add(m === 'perm' ? 'btn-outline-danger' : (m === 'temp' ? 'btn-outline-success' : 'btn-outline-primary'));
        }
      });
      chartUlpMonthly.data.datasets = buildUlpMonthlyDatasets(mode);
      chartUlpMonthly.update();
    });
  });

  // 5. Top 10 Penyulang
  new Chart(document.getElementById('chartPenyulang'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(array_keys($top_penyulang)); ?>,
      datasets: [
        {
          label: labelPerm,
          data: <?php echo json_encode(array_map(function($x){ return $x['perm']; }, array_values($top_penyulang))); ?>,
          backgroundColor: '#ef4444',
          borderRadius: 3
        },
        {
          label: labelTemp,
          data: <?php echo json_encode(array_map(function($x){ return $x['temp']; }, array_values($top_penyulang))); ?>,
          backgroundColor: '#22c55e',
          borderRadius: 3
        }
      ]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' },
        datalabels: {
          color: '#fff',
          font: { weight: 'bold', size: 10 },
          formatter: v => v > 0 ? v : ''
        }
      },
      scales: {
        x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
        y: { stacked: true, grid: { display: false } }
      }
    }
  });

  // 6. Top 10 Recloser
  new Chart(document.getElementById('chartRecloser'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(array_keys($top_recloser)); ?>,
      datasets: [{
        label: 'Jumlah Gangguan',
        data: <?php echo json_encode(array_values($top_recloser)); ?>,
        backgroundColor: '#0284c7',
        borderRadius: 4
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        datalabels: {
          color: '#1e293b',
          anchor: 'end',
          align: 'right',
          font: { weight: 'bold', size: 11 },
          formatter: v => v > 0 ? v : ''
        }
      },
      scales: {
        x: { beginAtZero: true, ticks: { precision: 0 } },
        y: { grid: { display: false } }
      }
    }
  });
</script>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
  async function exportToPdf() {
    const btn = document.getElementById('btnExportPdf');
    const originalHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <span>Menyiapkan 1 Halaman A4...</span>';
    btn.disabled = true;

    const noPrintElements = document.querySelectorAll('.no-print, .filter-card');
    noPrintElements.forEach(el => el.style.display = 'none');

    const wrapper = document.getElementById('content-wrapper');

    try {
      const canvas = await html2canvas(wrapper, {
        scale: 2,
        useCORS: true,
        backgroundColor: '#ffffff',
        logging: false,
        scrollX: 0,
        scrollY: 0
      });

      const imgData = canvas.toDataURL('image/jpeg', 0.98);
      const { jsPDF } = window.jspdf;
      const pdf = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4'
      });

      const pageWidth = 210;
      const pageHeight = 297;
      const margin = 6;
      const maxWidth = pageWidth - (margin * 2);
      const maxHeight = pageHeight - (margin * 2);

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

      const x = margin + (maxWidth - finalWidth) / 2;
      const y = margin + (maxHeight - finalHeight) / 2;

      pdf.addImage(imgData, 'JPEG', x, y, finalWidth, finalHeight);

      const fileName = 'Dashboard_Gangguan_TM_<?php echo preg_replace('/[^a-zA-Z0-9_-]/', '_', $selected_tahun . '_' . $selected_bulan); ?>.pdf';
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
</script>
</body>
</html>
