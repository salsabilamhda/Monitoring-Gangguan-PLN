<?php
require_once __DIR__ . '/rekap_tm_helper.php';

// Hapus data dari Rekap Gangguan TM (soft-delete override)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'hapus_tm') {
    require_admin_action(false);
    $no_ggn_del = isset($_POST['no_gangguan']) ? trim($_POST['no_gangguan']) : '';
    $res_del = ($no_ggn_del !== '') ? delete_rekap_tm_override($no_ggn_del) : false;

    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => isset($_POST['redirect_awal']) ? $_POST['redirect_awal'] : '',
        'akhir' => isset($_POST['redirect_akhir']) ? $_POST['redirect_akhir'] : '',
        'ulp' => isset($_POST['redirect_ulp']) ? $_POST['redirect_ulp'] : 'ALL',
        'kategori' => isset($_POST['redirect_kategori']) ? $_POST['redirect_kategori'] : 'ALL',
        'sumber_baris' => isset($_POST['redirect_sumber']) ? $_POST['redirect_sumber'] : 'MONITORING_ALL'
    ]);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <script src="assets/js/sweetalert2.all.min.js"></script>
        <link href="assets/css/style.css" rel="stylesheet" type="text/css">
    </head>
    <body>
    <script>
        Swal.fire({
            icon: '<?php echo $res_del ? "success" : "error"; ?>',
            title: '<?php echo $res_del ? "Berhasil Dihapus" : "Gagal"; ?>',
            text: '<?php echo $res_del ? "Data Gangguan TM berhasil dihapus dari Rekap Gangguan TM!" : "Gagal menghapus data Gangguan TM."; ?>',
            confirmButtonColor: '#242c6d'
        }).then(() => {
            window.location.href = '<?php echo $redirect_url; ?>';
        });
    </script>
    </body>
    </html>
    <?php
    exit;
}

// Edit manual data Rekap Gangguan TM oleh Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_tm') {
    require_admin_action(false);
    $no_ggn_ed = isset($_POST['no_gangguan']) ? trim($_POST['no_gangguan']) : '';
    $ulp_ed = isset($_POST['ulp']) ? trim($_POST['ulp']) : '';
    $sw_ed = isset($_POST['switching']) ? trim($_POST['switching']) : '';
    if ($sw_ed === '__LAINNYA__') {
        $sw_ed = isset($_POST['switching_lainnya']) ? trim($_POST['switching_lainnya']) : '';
    }
    $peny_ed = isset($_POST['penyulang']) ? trim($_POST['penyulang']) : '';
    $rec_ed = isset($_POST['recloser']) ? trim($_POST['recloser']) : '';
    $tg_ed = isset($_POST['tgl_gangguan']) ? trim($_POST['tgl_gangguan']) : '';
    $tn_ed = isset($_POST['tgl_nyala']) ? trim($_POST['tgl_nyala']) : '';

    $res_upd = ($no_ggn_ed !== '') ? save_rekap_tm_override($no_ggn_ed, $ulp_ed, $sw_ed, $peny_ed, $rec_ed, $tg_ed, $tn_ed) : false;

    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => isset($_POST['redirect_awal']) ? $_POST['redirect_awal'] : '',
        'akhir' => isset($_POST['redirect_akhir']) ? $_POST['redirect_akhir'] : '',
        'ulp' => isset($_POST['redirect_ulp']) ? $_POST['redirect_ulp'] : 'ALL',
        'kategori' => isset($_POST['redirect_kategori']) ? $_POST['redirect_kategori'] : 'ALL',
        'sumber_baris' => isset($_POST['redirect_sumber']) ? $_POST['redirect_sumber'] : 'MONITORING_ALL'
    ]);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <script src="assets/js/sweetalert2.all.min.js"></script>
        <link href="assets/css/style.css" rel="stylesheet" type="text/css">
    </head>
    <body>
    <script>
        Swal.fire({
            icon: '<?php echo $res_upd ? "success" : "error"; ?>',
            title: '<?php echo $res_upd ? "Berhasil Diperbarui" : "Gagal"; ?>',
            text: '<?php echo $res_upd ? "Data Rekap Gangguan TM berhasil diperbarui!" : "Gagal menyimpan perubahan data Gangguan TM."; ?>',
            confirmButtonColor: '#242c6d'
        }).then(() => {
            window.location.href = '<?php echo $redirect_url; ?>';
        });
    </script>
    </body>
    </html>
    <?php
    exit;
}

// Simpan perubahan Ketentuan Kategori (Permanen / Temporer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_kategori_rule') {
    require_admin_action(false);
    $op = isset($_POST['rule_operator']) ? trim($_POST['rule_operator']) : '>';
    $nilai = isset($_POST['rule_nilai']) ? trim($_POST['rule_nilai']) : '2';
    $satuan = isset($_POST['rule_satuan']) ? trim($_POST['rule_satuan']) : 'menit';
    $label_benar = isset($_POST['rule_label_benar']) ? trim($_POST['rule_label_benar']) : 'Permanen';
    $label_salah = isset($_POST['rule_label_salah']) ? trim($_POST['rule_label_salah']) : 'Temporer';

    $saved = save_pengaturan_rekap_tm($op, $nilai, $satuan, $label_benar, $label_salah);

    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => isset($_POST['redirect_awal']) ? $_POST['redirect_awal'] : '',
        'akhir' => isset($_POST['redirect_akhir']) ? $_POST['redirect_akhir'] : '',
        'ulp' => isset($_POST['redirect_ulp']) ? $_POST['redirect_ulp'] : 'ALL',
        'kategori' => isset($_POST['redirect_kategori']) ? $_POST['redirect_kategori'] : 'ALL',
        'sumber_baris' => isset($_POST['redirect_sumber']) ? $_POST['redirect_sumber'] : 'MONITORING_ALL'
    ]);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <script src="assets/js/sweetalert2.all.min.js"></script>
        <link href="assets/css/style.css" rel="stylesheet" type="text/css">
    </head>
    <body>
    <script>
        Swal.fire({
            icon: '<?php echo $saved ? "success" : "error"; ?>',
            title: '<?php echo $saved ? "Ketentuan Tersimpan" : "Gagal"; ?>',
            text: '<?php echo $saved ? "Ketentuan waktu Kategori Gangguan TM berhasil diperbarui!" : "Gagal menyimpan ketentuan kategori."; ?>',
            confirmButtonColor: '#242c6d'
        }).then(() => {
            window.location.href = '<?php echo $redirect_url; ?>';
        });
    </script>
    </body>
    </html>
    <?php
    exit;
}

$rule = get_pengaturan_rekap_tm();

// Parsing parameter filter
$tglawal_post = isset($_POST['tglawal']) ? trim($_POST['tglawal']) : '';
$tglakhir_post = isset($_POST['tglakhir']) ? trim($_POST['tglakhir']) : '';

$gabungawal = '';
if ($tglawal_post !== '') {
    $parts = explode('/', $tglawal_post);
    if (count($parts) === 3) {
        $gabungawal = $parts[2] . '-' . $parts[0] . '-' . $parts[1];
    }
}

$gabungakhir = '';
if ($tglakhir_post !== '') {
    $parts = explode('/', $tglakhir_post);
    if (count($parts) === 3) {
        $gabungakhir = $parts[2] . '-' . $parts[0] . '-' . $parts[1];
    }
}

$get_awal = isset($_GET['awal']) ? trim($_GET['awal']) : '';
$get_akhir = isset($_GET['akhir']) ? trim($_GET['akhir']) : '';

$current_awal = ($gabungawal !== '') ? $gabungawal : $get_awal;
$current_akhir = ($gabungakhir !== '') ? $gabungakhir : $get_akhir;

$filter_ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : (isset($_GET['ulp']) ? trim($_GET['ulp']) : 'ALL');
$filter_kategori = isset($_POST['kategori']) ? trim($_POST['kategori']) : (isset($_GET['kategori']) ? trim($_GET['kategori']) : 'ALL');
$sumber_baris = isset($_POST['sumber_baris']) ? trim($_POST['sumber_baris']) : (isset($_GET['sumber_baris']) ? trim($_GET['sumber_baris']) : 'MONITORING_ALL');

// Bangun peta VLOOKUP: Tier 1 (Rekap Kode J) -> Tier 2 (Rekap FCO) -> Tier 3 (Monitoring All)
$maps = build_rekap_tm_lookup_maps();
$map_kodej = $maps['kodej'];
$map_fco = $maps['fco'];
$overrides = get_rekap_tm_overrides();

// Datalist penyulang untuk Modal Edit
$penyulang_opt_list = [];
$qp_opt = @mysql_query("SELECT DISTINCT uraianpenyul FROM kodepenyulang WHERE uraianpenyul != '' ORDER BY uraianpenyul ASC");
if ($qp_opt) {
    while ($rp_opt = @mysql_fetch_assoc($qp_opt)) {
        $penyulang_opt_list[] = $rp_opt['uraianpenyul'];
    }
}

/**
 * Helper menghitung durasi menit desimal dari tgl_gangguan & tgl_nyala (atau string durasi D - HH:MM:SS).
 */
function compute_durasi_menit_tm($tgl_ggn, $tgl_nyala, $durasi_str = '') {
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
        // Format Monitoring All: "0 - 01:43:11"
        if (preg_match('/^(\d+)\s*-\s*(\d{1,2}):(\d{1,2}):(\d{1,2})$/', $s, $m)) {
            $sec = ((int)$m[1] * 86400) + ((int)$m[2] * 3600) + ((int)$m[3] * 60) + (int)$m[4];
            return $sec / 60.0;
        }
        // Format HH:MM:SS
        if (preg_match('/^(\d{1,2}):(\d{1,2}):(\d{1,2})$/', $s, $m)) {
            $sec = ((int)$m[1] * 3600) + ((int)$m[2] * 60) + (int)$m[3];
            return $sec / 60.0;
        }
    }
    return null;
}

$raw_entries = [];
$seen_keys = [];

// 1. Ambil baris utama dari Rekap Monitoring All (No. Lapor berawalan J)
$q_ma = @mysql_query("SELECT * FROM data_monitoring_all
                      WHERE UPPER(LEFT(TRIM(no_lapor), 1)) = 'J'
                      ORDER BY COALESCE(tanggal_padam, tanggal_lapor) DESC, id DESC");
$total_ma_j_in_db = 0;
if ($q_ma) {
    while ($ma = mysql_fetch_assoc($q_ma)) {
        $total_ma_j_in_db++;
        $no_gangguan_raw = rtrim(trim((string)$ma['no_lapor']), '*');
        $lookup_key = normalize_kode_tm($no_gangguan_raw);
        if ($lookup_key !== '') {
            $seen_keys[$lookup_key] = true;
        }

        // VLOOKUP Bertingkat: Rekap Kode J -> Rekap FCO -> Rekap Monitoring All
        if ($lookup_key !== '' && isset($map_kodej[$lookup_key])) {
            $ulp = $map_kodej[$lookup_key]['ulp'];
            $switching = $map_kodej[$lookup_key]['switching'];
            $penyulang = $map_kodej[$lookup_key]['penyulang'];
            $recloser = $map_kodej[$lookup_key]['recloser'];
            $sumber_attr = 'Rekap Kode J';
        } elseif ($lookup_key !== '' && isset($map_fco[$lookup_key])) {
            $ulp = $map_fco[$lookup_key]['ulp'];
            $switching = $map_fco[$lookup_key]['switching'];
            $penyulang = $map_fco[$lookup_key]['penyulang'];
            $recloser = $map_fco[$lookup_key]['recloser'];
            $sumber_attr = 'Rekap FCO';
        } else {
            $raw_ulp_ma = trim((string)((isset($ma['ulp']) ? $ma['ulp'] : '')));
            if ($raw_ulp_ma === '') {
                $raw_ulp_ma = trim((string)((isset($ma['posko']) ? $ma['posko'] : '')));
            }
            $ulp = trim((string)preg_replace('/^POSKO\s+/i', '', $raw_ulp_ma));
            $switching = '';
            $penyulang = '';
            $recloser = '';
            $sumber_attr = 'Monitoring All';
        }

        $tgl_ggn = !empty($ma['tanggal_padam']) ? $ma['tanggal_padam'] : $ma['tanggal_lapor'];
        $tgl_nyala = !empty($ma['tanggal_nyala']) ? $ma['tanggal_nyala'] : '';
        $durasi_menit = compute_durasi_menit_tm($tgl_ggn, $tgl_nyala, (isset($ma['durasi']) ? $ma['durasi'] : ''));

        $raw_entries[] = [
            'no_gangguan' => $no_gangguan_raw,
            'ulp' => $ulp,
            'switching' => $switching,
            'penyulang' => $penyulang,
            'recloser' => $recloser,
            'tgl_gangguan' => $tgl_ggn,
            'tgl_nyala' => $tgl_nyala,
            'durasi_menit' => $durasi_menit,
            'sumber_atribut' => $sumber_attr
        ];
    }
}

// 2. Jika mode GABUNGAN dipilih, tambahkan Kode J dari Rekap Kode J dan Rekap FCO yang belum ada di Monitoring All
if ($sumber_baris === 'GABUNGAN') {
    foreach ($map_kodej as $k => $kj) {
        if (isset($seen_keys[$k])) continue;
        $seen_keys[$k] = true;
        $durasi_menit = compute_durasi_menit_tm($kj['tgl_gangguan'], $kj['tgl_nyala'], '');
        $raw_entries[] = [
            'no_gangguan' => $kj['kode_asli'],
            'ulp' => $kj['ulp'],
            'switching' => $kj['switching'],
            'penyulang' => $kj['penyulang'],
            'recloser' => $kj['recloser'],
            'tgl_gangguan' => $kj['tgl_gangguan'],
            'tgl_nyala' => $kj['tgl_nyala'],
            'durasi_menit' => $durasi_menit,
            'sumber_atribut' => 'Rekap Kode J'
        ];
    }
    foreach ($map_fco as $k => $fc) {
        if (isset($seen_keys[$k])) continue;
        $seen_keys[$k] = true;
        $durasi_menit = compute_durasi_menit_tm($fc['tgl_gangguan'], $fc['tgl_nyala'], '');
        $raw_entries[] = [
            'no_gangguan' => $fc['kode_asli'],
            'ulp' => $fc['ulp'],
            'switching' => $fc['switching'],
            'penyulang' => $fc['penyulang'],
            'recloser' => $fc['recloser'],
            'tgl_gangguan' => $fc['tgl_gangguan'],
            'tgl_nyala' => $fc['tgl_nyala'],
            'durasi_menit' => $durasi_menit,
            'sumber_atribut' => 'Rekap FCO'
        ];
    }

    usort($raw_entries, function ($a, $b) {
        return strcmp((string)$b['tgl_gangguan'], (string)$a['tgl_gangguan']);
    });
}

// Terapkan filter Tanggal, ULP, dan Kategori + Hitung Statistik
$final_rows = [];
$all_rows_map = [];
$sum_total = 0;
$sum_permanen = 0;
$sum_temporer = 0;
$sum_match_kodej = 0;
$sum_match_fco = 0;
$sum_match_ma = 0;

foreach ($raw_entries as $item) {
    $ov_key = normalize_kode_tm($item['no_gangguan']);
    if ($ov_key !== '' && isset($overrides[$ov_key])) {
        $ov = $overrides[$ov_key];
        if ((int)$ov['is_deleted'] === 1) {
            continue;
        }
        if ($ov['ulp'] !== null && $ov['ulp'] !== '') $item['ulp'] = $ov['ulp'];
        if ($ov['switching'] !== null && $ov['switching'] !== '') $item['switching'] = $ov['switching'];
        if ($ov['penyulang'] !== null && $ov['penyulang'] !== '') $item['penyulang'] = $ov['penyulang'];
        if ($ov['recloser'] !== null) $item['recloser'] = $ov['recloser'];
        if (!empty($ov['tgl_gangguan'])) $item['tgl_gangguan'] = $ov['tgl_gangguan'];
        if (!empty($ov['tgl_nyala'])) $item['tgl_nyala'] = $ov['tgl_nyala'];
        if (!empty($ov['tgl_gangguan']) || !empty($ov['tgl_nyala'])) {
            $item['durasi_menit'] = compute_durasi_menit_tm($item['tgl_gangguan'], $item['tgl_nyala'], '');
        }
        $item['sumber_atribut'] = 'Manual Admin';
    }
    $tgl_iso = '';
    $bulan_nama = '-';
    $tgl_ggn_disp = '-';
    if (!empty($item['tgl_gangguan'])) {
        $ts_g = strtotime($item['tgl_gangguan']);
        if ($ts_g !== false) {
            $tgl_iso = date('Y-m-d', $ts_g);
            $bulan_nama = nama_bulan_indo_tm((int)date('n', $ts_g));
            $tgl_ggn_disp = date('d/m/Y H:i:s', $ts_g);
        }
    }

    if ($current_awal !== '' && $current_akhir !== '' && $tgl_iso !== '') {
        if ($tgl_iso < $current_awal || $tgl_iso > $current_akhir) {
            continue;
        }
    }

    if ($filter_ulp !== '' && $filter_ulp !== 'ALL') {
        if (stripos((string)$item['ulp'], $filter_ulp) === false) {
            continue;
        }
    }

    $kategori_val = evaluasi_kategori_tm($item['durasi_menit'], $rule);
    if ($filter_kategori !== '' && $filter_kategori !== 'ALL') {
        if (strcasecmp($kategori_val, $filter_kategori) !== 0) {
            continue;
        }
    }

    $tgl_nyala_disp = '';
    if (!empty($item['tgl_nyala'])) {
        $ts_n = strtotime($item['tgl_nyala']);
        $tgl_nyala_disp = ($ts_n !== false) ? date('d/m/Y H:i:s', $ts_n) : $item['tgl_nyala'];
    }

    $item['bulan'] = $bulan_nama;
    $item['tgl_ggn_disp'] = $tgl_ggn_disp;
    $item['tgl_nyala_disp'] = $tgl_nyala_disp;
    $item['durasi_disp'] = format_durasi_desimal_id($item['durasi_menit']);
    $item['kategori'] = $kategori_val;

    $final_rows[] = $item;
    $all_rows_map[$item['no_gangguan']] = $item;
    $sum_total++;

    if (strcasecmp($kategori_val, $rule['label_benar']) === 0) {
        $sum_permanen++;
    } else {
        $sum_temporer++;
    }

    if ($item['sumber_atribut'] === 'Rekap Kode J') $sum_match_kodej++;
    elseif ($item['sumber_atribut'] === 'Rekap FCO') $sum_match_fco++;
    else $sum_match_ma++;
}

$nilai_rule_fmt = rtrim(rtrim(number_format((float)$rule['nilai_batas'], 4, ',', ''), '0'), ',');
if ($nilai_rule_fmt === '') $nilai_rule_fmt = '0';
$satuan_label = ($rule['satuan'] === 'detik') ? 'Detik' : 'Menit';
$excel_batas_menit = ($rule['satuan'] === 'detik')
    ? rtrim(rtrim(number_format((float)$rule['nilai_batas'] / 60.0, 4, ',', ''), '0'), ',')
    : $nilai_rule_fmt;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Daftar Rekap Gangguan TM</title>

  <style>
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      background-color: #f4f6f9;
      color: #333;
      padding: 0 !important;
      margin: 0 !important;
    }
    #content-wrapper {
      padding-bottom: 80px !important;
    }
    .card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
      margin: 0 0 10px 0 !important;
    }
    .card-body {
      padding: 12px;
    }
    .top-bar-tm {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 12px;
      padding-bottom: 10px;
      border-bottom: 1px solid #eef2f7;
    }
    .summary-strip {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
    }
    .summary-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 11.5px;
      font-weight: 600;
      padding: 5px 12px;
      border-radius: 20px;
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      color: #334155;
    }
    .summary-pill.pill-total { border-left: 3px solid #242c6d; }
    .summary-pill.pill-perm { border-left: 3px solid #dc2626; }
    .summary-pill.pill-temp { border-left: 3px solid #16a34a; }
    .summary-pill.pill-src { border-left: 3px solid #0284c7; }

    .rule-box {
      display: inline-flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
      background-color: #eff6ff;
      border: 1px solid #bfdbfe;
      border-radius: 8px;
      padding: 6px 12px;
      font-size: 11.5px;
      color: #1e3a8a;
    }
    .rule-code {
      font-family: Consolas, monospace;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      padding: 2px 6px;
      font-weight: 700;
      color: #0f172a;
    }

    table.dataTable thead th {
      background-color: #242c6d !important;
      color: #ffffff !important;
      text-align: center;
      vertical-align: middle;
      font-weight: 600;
      border-bottom: 2px solid #dee2e6 !important;
      font-size: 11px;
      white-space: nowrap;
    }
    table.dataTable tbody td {
      font-size: 11px;
      vertical-align: middle;
      text-align: center;
    }
    table.dataTable tbody td.text-start-col {
      text-align: left !important;
    }
    table.dataTable tbody td.text-end-col {
      text-align: right !important;
    }
    #tabelRekapTm_wrapper,
    .dataTables_scroll,
    .dataTables_scrollHead,
    .dataTables_scrollBody,
    table.dataTable {
      width: 100% !important;
    }
    .table-responsive {
      width: 100% !important;
      overflow-x: auto !important;
      -webkit-overflow-scrolling: touch;
      border: 1px solid #dee2e6;
      border-radius: 8px;
    }
    .badge-perm {
      background-color: #dc2626;
      color: #ffffff;
      font-size: 10px;
      padding: 4px 9px;
      border-radius: 10px;
    }
    .badge-temp {
      background-color: #16a34a;
      color: #ffffff;
      font-size: 10px;
      padding: 4px 9px;
      border-radius: 10px;
    }
    .src-dot {
      display: inline-block;
      width: 7px;
      height: 7px;
      border-radius: 50%;
      margin-left: 4px;
      vertical-align: middle;
    }
    .src-kj { background-color: #2563eb; }
    .src-fco { background-color: #d97706; }
    .src-ma { background-color: #64748b; }
    .src-manual { background-color: #7c3aed; }

    .btn-action-group {
      display: inline-flex;
      gap: 4px;
      align-items: center;
      justify-content: center;
      white-space: nowrap;
    }
    .btn-action-group .btn {
      font-size: 11px;
      padding: 3px 8px;
      line-height: 1.2;
      border-radius: 4px;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }
    .view-card-section {
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 12px 15px;
      margin-bottom: 12px;
    }
    .view-card-title {
      font-size: 12px;
      font-weight: 700;
      color: #242c6d;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 10px;
      border-bottom: 2px solid #242c6d;
      padding-bottom: 5px;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .view-field-label {
      font-size: 11px;
      color: #64748b;
      font-weight: 600;
      margin-bottom: 2px;
      text-transform: uppercase;
    }
    .view-field-value {
      font-size: 13px;
      color: #0f172a;
      font-weight: 600;
    }

    .modal-header-custom {
      background-color: #242c6d !important;
      color: #ffffff !important;
    }
    .modal-header-custom .btn-close {
      filter: invert(1) grayscale(100%) brightness(200%);
    }
  </style>

  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" />
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css" />

  <!-- Bootstrap CSS & Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />

  <!-- jQuery + DataTables + Buttons -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/sweetalert2.all.min.js"></script>
</head>
<body>
<div id="content-wrapper">
  <div class="card shadow-sm border-0">
    <div class="card-body">

      <!-- Bar Ringkasan & Pengaturan Ketentuan Kategori -->
      <div class="top-bar-tm">
        <div class="summary-strip">
          <span class="summary-pill pill-total">
            <i class="fa fa-bolt text-primary"></i> Total Gangguan TM: <b><?php echo number_format($sum_total); ?></b>
          </span>
          <span class="summary-pill pill-perm">
            <i class="fa fa-exclamation-circle text-danger"></i> <?php echo htmlspecialchars($rule['label_benar']); ?>: <b><?php echo number_format($sum_permanen); ?></b>
          </span>
          <span class="summary-pill pill-temp">
            <i class="fa fa-check-circle text-success"></i> <?php echo htmlspecialchars($rule['label_salah']); ?>: <b><?php echo number_format($sum_temporer); ?></b>
          </span>
          <span class="summary-pill pill-src" title="Jumlah kecocokan atribut jaringan dari masing-masing halaman Rekap">
            <i class="fa fa-link text-info"></i> Sumber Atribut: Kode J (<b><?php echo $sum_match_kodej; ?></b>) | FCO (<b><?php echo $sum_match_fco; ?></b>) | Monit All (<b><?php echo $sum_match_ma; ?></b>)
          </span>
        </div>

        <div class="rule-box">
          <span><i class="fa fa-sliders-h me-1"></i>Ketentuan Kategori:</span>
          <span class="rule-code">
            =IF(Durasi <?php echo htmlspecialchars($rule['operator']); ?> <?php echo htmlspecialchars($nilai_rule_fmt . ' ' . $satuan_label); ?>; "<?php echo htmlspecialchars($rule['label_benar']); ?>"; "<?php echo htmlspecialchars($rule['label_salah']); ?>")
          </span>
          <?php if (is_admin()): ?>
          <button type="button" class="btn btn-sm btn-primary py-1 px-2 fw-semibold" style="font-size:11px; background-color:#242c6d; border-color:#242c6d;" data-bs-toggle="modal" data-bs-target="#modalRuleKategori">
            <i class="fa fa-cog me-1"></i> Edit Ketentuan
          </button>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($sumber_baris === 'MONITORING_ALL' && $total_ma_j_in_db === 0): ?>
        <div class="alert alert-warning py-2 px-3 small mb-3">
          <i class="fa fa-info-circle me-1"></i>
          Belum ada data <b>No. Lapor berawalan huruf J</b> pada halaman <b>Rekap Monitoring All</b>. Sesuai rumus, daftar <i>No. Gangguan TM, Bulan, Tgl Gangguan, Tanggal Nyala, dan Durasi</i> diambil dari Rekap Monitoring All. Silakan input data gangguan Kode J pada menu <b>Insert Monitoring All</b>, atau ubah filter <b>Sumber No. Gangguan TM</b> di atas menjadi <b>Gabungan Semua Rekap</b> untuk melihat data dari Rekap Kode J &amp; Rekap FCO yang sudah ada.
        </div>
      <?php endif; ?>

      <div class="table-responsive">
        <table id="tabelRekapTm" class="display nowrap" style="width:100%">
          <thead>
            <tr>
              <th>No</th>
              <th>No. Gangguan TM</th>
              <th>BULAN</th>
              <th>ULP</th>
              <th>SWITCHING</th>
              <th>PENYULANG</th>
              <th>RECLOSER</th>
              <th>Tgl Gangguan</th>
              <th>Tanggal Nyala</th>
              <th>Durasi</th>
              <th>KATEGORI</th>
              <th>Act</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $no = 1;
            foreach ($final_rows as $row):
                $is_perm = (strcasecmp($row['kategori'], $rule['label_benar']) === 0);
                $src = $row['sumber_atribut'];
                $dot_cls = ($src === 'Rekap Kode J') ? 'src-kj' : (($src === 'Rekap FCO') ? 'src-fco' : (($src === 'Manual Admin') ? 'src-manual' : 'src-ma'));
            ?>
            <tr>
              <td><?php echo $no++; ?></td>
              <td data-export="<?php echo htmlspecialchars($row['no_gangguan']); ?>" title="Sumber atribut: <?php echo htmlspecialchars($src); ?>">
                <?php echo htmlspecialchars($row['no_gangguan']); ?>
                <span class="src-dot <?php echo $dot_cls; ?>"></span>
              </td>
              <td><?php echo htmlspecialchars($row['bulan']); ?></td>
              <td><?php echo htmlspecialchars($row['ulp']); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['switching']); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['penyulang']); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['recloser']); ?></td>
              <td data-order="<?php echo htmlspecialchars((isset($row['tgl_gangguan']) ? $row['tgl_gangguan'] : '')); ?>"><?php echo htmlspecialchars($row['tgl_ggn_disp']); ?></td>
              <td data-order="<?php echo htmlspecialchars((isset($row['tgl_nyala']) ? $row['tgl_nyala'] : '')); ?>"><?php echo htmlspecialchars($row['tgl_nyala_disp']); ?></td>
              <td class="text-end-col" data-order="<?php echo htmlspecialchars((string)((isset($row['durasi_menit']) ? $row['durasi_menit'] : -1))); ?>">
                <?php echo htmlspecialchars($row['durasi_disp']); ?>
              </td>
              <td>
                <span class="badge <?php echo $is_perm ? 'badge-perm' : 'badge-temp'; ?>">
                  <?php echo htmlspecialchars($row['kategori']); ?>
                </span>
              </td>
              <td>
                <div class="btn-action-group">
                  <button type="button" class="btn btn-sm btn-info text-white btn-view" data-kode="<?php echo htmlspecialchars($row['no_gangguan']); ?>" title="Lihat Detail Gangguan TM">
                    <i class="fa fa-eye"></i> View
                  </button>
                  <?php if (is_admin()): ?>
                  <button type="button" class="btn btn-sm btn-warning text-dark btn-edit" data-kode="<?php echo htmlspecialchars($row['no_gangguan']); ?>" title="Edit / Isi Manual Switching & Atribut">
                    <i class="fa fa-edit"></i> Edit
                  </button>
                  <form method="POST" action="" style="display:inline;" class="form-delete-tm">
                    <input type="hidden" name="action" value="hapus_tm">
                    <input type="hidden" name="no_gangguan" value="<?php echo htmlspecialchars($row['no_gangguan']); ?>">
                    <input type="hidden" name="redirect_awal" value="<?php echo htmlspecialchars($current_awal); ?>">
                    <input type="hidden" name="redirect_akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
                    <input type="hidden" name="redirect_ulp" value="<?php echo htmlspecialchars($filter_ulp); ?>">
                    <input type="hidden" name="redirect_kategori" value="<?php echo htmlspecialchars($filter_kategori); ?>">
                    <input type="hidden" name="redirect_sumber" value="<?php echo htmlspecialchars($sumber_baris); ?>">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus dari Rekap Gangguan TM">
                      <i class="fa fa-trash"></i> Hapus
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Datalists untuk Modal Edit -->
  <datalist id="listUlpTm">
    <option value="PONOROGO"></option>
    <option value="TRENGGALEK"></option>
    <option value="PACITAN"></option>
    <option value="BALONG"></option>
  </datalist>
  <datalist id="listSwitchingTm">
    <option value="PMT"></option>
    <option value="RECL-PMCB"></option>
    <option value="CO Trafo"></option>
    <option value="CO Jaringan"></option>
    <option value="CO Branch"></option>
    <option value="FCO"></option>
  </datalist>
  <datalist id="listPenyulangTm">
    <?php foreach ($penyulang_opt_list as $po): ?>
      <option value="<?php echo htmlspecialchars($po); ?>"></option>
    <?php endforeach; ?>
  </datalist>

  <!-- Modal View Detail Gangguan TM -->
  <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content" style="border-radius:12px; overflow:hidden;">
        <div class="modal-header modal-header-custom">
          <h5 class="modal-title fs-6 fw-bold" id="viewModalLabel">
            <i class="fa fa-bolt me-2"></i>Detail Rekap Gangguan TM
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
            <span class="badge bg-dark fs-6 px-3 py-2" id="view_badge_kode">-</span>
            <span class="badge px-3 py-2" id="view_badge_kat">-</span>
            <span class="badge bg-primary px-3 py-2" id="view_badge_dur">-</span>
            <span class="badge bg-secondary px-3 py-2" id="view_badge_src">-</span>
          </div>

          <div class="view-card-section">
            <div class="view-card-title"><i class="fa fa-sitemap"></i> Atribut Jaringan</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">ULP</div>
                <div class="view-field-value" id="view_ulp">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Switching</div>
                <div class="view-field-value" id="view_switching">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Penyulang</div>
                <div class="view-field-value" id="view_penyulang">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Recloser</div>
                <div class="view-field-value" id="view_recloser">-</div>
              </div>
            </div>
          </div>

          <div class="view-card-section mb-0">
            <div class="view-card-title"><i class="fa fa-clock"></i> Waktu & Durasi Padam</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">Bulan</div>
                <div class="view-field-value" id="view_bulan">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Tgl Gangguan</div>
                <div class="view-field-value" id="view_tgl_ggn">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Tanggal Nyala</div>
                <div class="view-field-value" id="view_tgl_nyala">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Durasi (Menit)</div>
                <div class="view-field-value" id="view_durasi">-</div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-warning btn-sm fw-semibold" id="btnSwitchToEdit">
            <i class="fa fa-edit me-1"></i> Edit Data Ini
          </button>
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Edit Manual Gangguan TM -->
  <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content" style="border-radius:12px; overflow:hidden;">
        <form method="POST" action="">
          <input type="hidden" name="action" value="edit_tm">
          <input type="hidden" name="no_gangguan" id="edit_no_gangguan_hidden">
          <input type="hidden" name="redirect_awal" value="<?php echo htmlspecialchars($current_awal); ?>">
          <input type="hidden" name="redirect_akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
          <input type="hidden" name="redirect_ulp" value="<?php echo htmlspecialchars($filter_ulp); ?>">
          <input type="hidden" name="redirect_kategori" value="<?php echo htmlspecialchars($filter_kategori); ?>">
          <input type="hidden" name="redirect_sumber" value="<?php echo htmlspecialchars($sumber_baris); ?>">

          <div class="modal-header modal-header-custom">
            <h5 class="modal-title fs-6 fw-bold" id="editModalLabel">
              <i class="fa fa-edit me-2"></i>Edit Manual Data Rekap Gangguan TM
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-info py-2 px-3 small mb-3">
              <i class="fa fa-info-circle me-1"></i>
              Anda dapat melengkapi atau mengoreksi <b>ULP</b>, <b>SWITCHING</b>, <b>PENYULANG</b>, <b>RECLOSER</b>, maupun waktu padam secara manual. Perubahan otomatis diterapkan ke Rekap &amp; Dashboard Gangguan TM.
            </div>
            <div class="row g-2 mb-3">
              <div class="col-md-4">
                <label class="form-label small fw-bold text-uppercase">No. Gangguan TM</label>
                <input type="text" id="edit_no_gangguan_disp" class="form-control form-control-sm bg-light fw-bold" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold text-uppercase">ULP</label>
                <select name="ulp" id="edit_ulp" class="form-select form-select-sm">
                  <option value="">-- Pilih ULP --</option>
                  <option value="PONOROGO">PONOROGO</option>
                  <option value="TRENGGALEK">TRENGGALEK</option>
                  <option value="PACITAN">PACITAN</option>
                  <option value="BALONG">BALONG</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold text-uppercase">SWITCHING</label>
                <select name="switching" id="edit_switching" class="form-select form-select-sm">
                  <option value="">-- Pilih Switching --</option>
                  <option value="PMT">PMT</option>
                  <option value="RECL-PMCB">RECL-PMCB</option>
                  <option value="CO Trafo">CO Trafo</option>
                  <option value="CO Jaringan">CO Jaringan</option>
                  <option value="CO Branch">CO Branch</option>
                  <option value="FCO">FCO</option>
                  <option value="__LAINNYA__">Lainnya (ketik sendiri)...</option>
                </select>
                <input type="text" name="switching_lainnya" id="edit_switching_lainnya" class="form-control form-control-sm mt-1 d-none" placeholder="Ketik jenis switching...">
              </div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-md-6">
                <label class="form-label small fw-bold text-uppercase">PENYULANG</label>
                <select name="penyulang" id="edit_penyulang" class="form-select form-select-sm">
                  <option value="">-- Pilih Penyulang --</option>
                  <?php foreach ($penyulang_opt_list as $po): ?>
                    <option value="<?php echo htmlspecialchars($po); ?>"><?php echo htmlspecialchars($po); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold text-uppercase">RECLOSER</label>
                <input type="text" name="recloser" id="edit_recloser" class="form-control form-control-sm" placeholder="Nama Recloser / Keypoint (opsional)">
              </div>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label small fw-bold text-uppercase">Tgl Gangguan</label>
                <input type="datetime-local" step="1" name="tgl_gangguan" id="edit_tgl_gangguan" class="form-control form-control-sm">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold text-uppercase">Tanggal Nyala</label>
                <input type="datetime-local" step="1" name="tgl_nyala" id="edit_tgl_nyala" class="form-control form-control-sm">
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold" style="background-color:#242c6d; border-color:#242c6d;">
              <i class="fa fa-save me-1"></i> Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Pengaturan Ketentuan Kategori -->
  <div class="modal fade" id="modalRuleKategori" tabindex="-1" aria-labelledby="modalRuleKategoriLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content" style="border-radius:12px; overflow:hidden;">
        <form method="POST" action="">
          <input type="hidden" name="action" value="save_kategori_rule">
          <input type="hidden" name="redirect_awal" value="<?php echo htmlspecialchars($current_awal); ?>">
          <input type="hidden" name="redirect_akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
          <input type="hidden" name="redirect_ulp" value="<?php echo htmlspecialchars($filter_ulp); ?>">
          <input type="hidden" name="redirect_kategori" value="<?php echo htmlspecialchars($filter_kategori); ?>">
          <input type="hidden" name="redirect_sumber" value="<?php echo htmlspecialchars($sumber_baris); ?>">

          <div class="modal-header modal-header-custom">
            <h5 class="modal-title fs-6 fw-bold" id="modalRuleKategoriLabel">
              <i class="fa fa-sliders-h me-2"></i>Pengaturan Ketentuan Kategori Gangguan TM
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="small text-secondary mb-3">
              Atur batas waktu durasi padam untuk menentukan klasifikasi kategori gangguan (standar awal Excel: <code>=IF(J2&gt;2;"Permanen";"Temporer")</code>).
            </p>

            <div class="row g-2 mb-3">
              <div class="col-4">
                <label class="form-label small fw-bold text-uppercase">Operator</label>
                <select name="rule_operator" id="inp_rule_op" class="form-select form-select-sm">
                  <option value=">" <?php echo $rule['operator'] === '>' ? 'selected' : ''; ?>>&gt; (Lebih dari)</option>
                  <option value=">=" <?php echo $rule['operator'] === '>=' ? 'selected' : ''; ?>>&gt;= (Minimal)</option>
                  <option value="<" <?php echo $rule['operator'] === '<' ? 'selected' : ''; ?>>&lt; (Kurang dari)</option>
                  <option value="<=" <?php echo $rule['operator'] === '<=' ? 'selected' : ''; ?>>&lt;= (Maksimal)</option>
                </select>
              </div>
              <div class="col-4">
                <label class="form-label small fw-bold text-uppercase">Batas Waktu</label>
                <input type="number" step="0.01" min="0" name="rule_nilai" id="inp_rule_nilai" class="form-control form-control-sm" value="<?php echo htmlspecialchars((string)$rule['nilai_batas']); ?>" required>
              </div>
              <div class="col-4">
                <label class="form-label small fw-bold text-uppercase">Satuan Waktu</label>
                <select name="rule_satuan" id="inp_rule_satuan" class="form-select form-select-sm">
                  <option value="menit" <?php echo $rule['satuan'] === 'menit' ? 'selected' : ''; ?>>Menit</option>
                  <option value="detik" <?php echo $rule['satuan'] === 'detik' ? 'selected' : ''; ?>>Detik</option>
                </select>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label small fw-bold text-uppercase">Jika Terpenuhi (True)</label>
                <input type="text" name="rule_label_benar" id="inp_rule_benar" class="form-control form-control-sm" value="<?php echo htmlspecialchars($rule['label_benar']); ?>" required>
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold text-uppercase">Jika Tidak Terpenuhi (False)</label>
                <input type="text" name="rule_label_salah" id="inp_rule_salah" class="form-control form-control-sm" value="<?php echo htmlspecialchars($rule['label_salah']); ?>" required>
              </div>
            </div>

            <div class="p-2 rounded bg-light border small">
              <div class="text-muted fw-semibold mb-1">Pratinjau Rumus Excel:</div>
              <code id="preview_excel_formula" class="fw-bold text-dark fs-6">
                =IF(J2<?php echo htmlspecialchars($rule['operator'] . $excel_batas_menit); ?>;"<?php echo htmlspecialchars($rule['label_benar']); ?>";"<?php echo htmlspecialchars($rule['label_salah']); ?>")
              </code>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetDefaultRule()">Reset Default (&gt; 2 Menit)</button>
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold" style="background-color:#242c6d; border-color:#242c6d;">
              <i class="fa fa-save me-1"></i> Simpan Ketentuan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    const tmData = <?php echo json_encode($all_rows_map); ?>;
    const ruleLabelBenar = <?php echo json_encode($rule['label_benar']); ?>;

    function toDatetimeLocalValue(mysqlDt) {
      if (!mysqlDt) return '';
      return String(mysqlDt).replace(' ', 'T').slice(0, 19);
    }

    function notifyParentResize(minH) {
      try {
        if (window.parent && typeof window.parent.resizeIframe === 'function') {
          var iframe = window.parent.document.getElementsByName('frame23')[0];
          window.parent.resizeIframe(iframe, minH || 0);
        }
      } catch (e) {}
    }

    function updateFormulaPreview() {
      const op = $('#inp_rule_op').val() || '>';
      const rawVal = parseFloat($('#inp_rule_nilai').val() || '0');
      const satuan = $('#inp_rule_satuan').val() || 'menit';
      const benar = ($('#inp_rule_benar').val() || 'Permanen').trim();
      const salah = ($('#inp_rule_salah').val() || 'Temporer').trim();

      let valMenit = isNaN(rawVal) ? 0 : rawVal;
      if (satuan === 'detik') {
        valMenit = Math.round((valMenit / 60) * 10000) / 10000;
      }
      const valStr = String(valMenit).replace('.', ',');
      $('#preview_excel_formula').text('=IF(J2' + op + valStr + ';"' + benar + '";"' + salah + '")');
    }

    function resetDefaultRule() {
      $('#inp_rule_op').val('>');
      $('#inp_rule_nilai').val('2');
      $('#inp_rule_satuan').val('menit');
      $('#inp_rule_benar').val('Permanen');
      $('#inp_rule_salah').val('Temporer');
      updateFormulaPreview();
    }

    $(document).ready(function() {
      var table = $('#tabelRekapTm').DataTable({
        scrollX: false,
        paging: true,
        pageLength: 25,
        dom: 'Bfrtip',
        buttons: [
          {
            extend: 'excelHtml5',
            title: 'Rekap_Gangguan_TM',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
              format: {
                body: function(data, row, column, node) {
                  if (node && node.getAttribute && node.getAttribute('data-export')) {
                    return node.getAttribute('data-export');
                  }
                  var tmp = document.createElement('div');
                  tmp.innerHTML = data;
                  return (tmp.textContent || tmp.innerText || '').trim();
                }
              }
            }
          },
          {
            extend: 'pdfHtml5',
            title: 'Rekap Gangguan TM',
            orientation: 'landscape',
            pageSize: 'A4',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
              format: {
                body: function(data, row, column, node) {
                  if (node && node.getAttribute && node.getAttribute('data-export')) {
                    return node.getAttribute('data-export');
                  }
                  var tmp = document.createElement('div');
                  tmp.innerHTML = data;
                  return (tmp.textContent || tmp.innerText || '').trim();
                }
              }
            },
            customize: function(doc) {
              doc.defaultStyle.fontSize = 8;
              doc.styles.tableHeader.fontSize = 9;
            }
          },
          {
            extend: 'print',
            title: 'Rekap Gangguan TM',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
            }
          }
        ],
        orderCellsTop: true
      });

      table.on('draw', function() {
        notifyParentResize(0);
      });

      notifyParentResize(0);

      $('#modalRuleKategori, #viewModal, #editModal').on('show.bs.modal', function() {
        notifyParentResize(600);
        if (this.id === 'modalRuleKategori') updateFormulaPreview();
      });
      $('#modalRuleKategori, #viewModal, #editModal').on('hidden.bs.modal', function() {
        notifyParentResize(0);
      });

      $('#inp_rule_op, #inp_rule_nilai, #inp_rule_satuan, #inp_rule_benar, #inp_rule_salah').on('input change', updateFormulaPreview);
    });

    // View Modal
    $(document).on('click', '.btn-view', function() {
      const kode = $(this).data('kode');
      const d = tmData[kode];
      if (!d) return;

      const isPerm = String(d.kategori || '').toLowerCase() === String(ruleLabelBenar || '').toLowerCase();
      $('#view_badge_kode').text('No. Gangguan TM: ' + d.no_gangguan);
      $('#view_badge_kat')
        .text(d.kategori || '-')
        .removeClass('badge-perm badge-temp')
        .addClass(isPerm ? 'badge-perm' : 'badge-temp');
      $('#view_badge_dur').text('Durasi: ' + (d.durasi_disp || '-') + ' mnt');
      $('#view_badge_src').text('Sumber: ' + (d.sumber_atribut || '-'));

      $('#view_ulp').text(d.ulp || '-');
      $('#view_switching').text(d.switching || '-');
      $('#view_penyulang').text(d.penyulang || '-');
      $('#view_recloser').text(d.recloser || '-');
      $('#view_bulan').text(d.bulan || '-');
      $('#view_tgl_ggn').text(d.tgl_ggn_disp || '-');
      $('#view_tgl_nyala').text(d.tgl_nyala_disp || '-');
      $('#view_durasi').text(d.durasi_disp || '-');

      $('#btnSwitchToEdit').data('kode', kode);
      new bootstrap.Modal(document.getElementById('viewModal')).show();
    });

    function setSelectValTm($sel, val) {
      const v = String(val || '').trim();
      if (!v) { $sel.val(''); return; }
      const cleaned = v.replace(/^ULP\s+/i, '').trim();
      let matched = null;
      $sel.find('option').each(function() {
        const opt = $(this).val().toUpperCase();
        if (opt === v.toUpperCase() || opt === cleaned.toUpperCase()) { matched = $(this).val(); return false; }
      });
      if (matched !== null) {
        $sel.val(matched);
      } else {
        $sel.append($('<option>', { value: v, text: v }));
        $sel.val(v);
      }
    }

    function toggleSwitchingLainnya(val, customText) {
      const $inp = $('#edit_switching_lainnya');
      if (val === '__LAINNYA__') {
        $inp.removeClass('d-none').prop('required', true);
        if (typeof customText === 'string') $inp.val(customText);
        $inp.focus();
      } else {
        $inp.addClass('d-none').prop('required', false).val('');
      }
    }

    $('#edit_switching').on('change', function() {
      toggleSwitchingLainnya($(this).val());
    });

    function openEditTmModal(kode) {
      const d = tmData[kode];
      if (!d) return;

      $('#edit_no_gangguan_hidden').val(d.no_gangguan);
      $('#edit_no_gangguan_disp').val(d.no_gangguan);
      setSelectValTm($('#edit_ulp'), d.ulp || '');

      const swVal = String(d.switching || '').trim();
      const $swSel = $('#edit_switching');
      let swMatched = null;
      if (swVal !== '') {
        $swSel.find('option').each(function() {
          const opt = $(this).val();
          if (opt && opt !== '__LAINNYA__' && opt.toUpperCase() === swVal.toUpperCase()) {
            swMatched = opt;
            return false;
          }
        });
      }
      if (swVal === '') {
        $swSel.val('');
        toggleSwitchingLainnya('');
      } else if (swMatched !== null) {
        $swSel.val(swMatched);
        toggleSwitchingLainnya(swMatched);
      } else {
        $swSel.val('__LAINNYA__');
        toggleSwitchingLainnya('__LAINNYA__', swVal);
      }

      setSelectValTm($('#edit_penyulang'), d.penyulang || '');
      $('#edit_recloser').val(d.recloser || '');
      $('#edit_tgl_gangguan').val(toDatetimeLocalValue(d.tgl_gangguan));
      $('#edit_tgl_nyala').val(toDatetimeLocalValue(d.tgl_nyala));

      new bootstrap.Modal(document.getElementById('editModal')).show();
    }

    $(document).on('click', '.btn-edit', function() {
      openEditTmModal($(this).data('kode'));
    });

    $('#btnSwitchToEdit').on('click', function() {
      const kode = $(this).data('kode');
      const vEl = document.getElementById('viewModal');
      const vInst = bootstrap.Modal.getInstance(vEl);
      if (vInst) vInst.hide();
      setTimeout(function() { openEditTmModal(kode); }, 250);
    });

    $(document).on('click', '.btn-delete', function(e) {
      e.preventDefault();
      const form = $(this).closest('form');
      Swal.fire({
        title: 'Hapus data Gangguan TM ini?',
        text: 'Data ini akan dihapus dari tampilan Rekap & Dashboard Gangguan TM.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) {
          form.submit();
        }
      });
    });
  </script>
</div>
</body>
</html>
