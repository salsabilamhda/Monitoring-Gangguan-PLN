<?php
require_once __DIR__ . '/proses_monitoring_all.php';

// Hapus data Monitoring ALL APKT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_hapus']) && isset($_POST['id_hapus'])) {
    require_admin_action(false);
    $id_hapus = (int)$_POST['id_hapus'];
    $red_awal = isset($_POST['awal']) ? trim($_POST['awal']) : '';
    $red_akhir = isset($_POST['akhir']) ? trim($_POST['akhir']) : '';
    $red_ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : 'ALL';
    $red_status = isset($_POST['status_filter']) ? trim($_POST['status_filter']) : 'ALL';

    $res_del = false;
    if ($id_hapus > 0) {
        $res_del = mysql_query("DELETE FROM data_monitoring_all WHERE id = $id_hapus");
    }
    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => $red_awal,
        'akhir' => $red_akhir,
        'ulp' => $red_ulp,
        'status_filter' => $red_status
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
            title: '<?php echo $res_del ? "Sukses" : "Gagal"; ?>',
            text: '<?php echo $res_del ? "Data Monitoring ALL APKT berhasil dihapus!" : ("Gagal menghapus data: " . addslashes(mysql_error())); ?>',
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

// Edit data Monitoring ALL APKT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_ma') {
    require_admin_action(false);
    $id_edit = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $d = parse_monitoring_all_post();

    $red_awal = isset($_POST['redirect_awal']) ? trim($_POST['redirect_awal']) : '';
    $red_akhir = isset($_POST['redirect_akhir']) ? trim($_POST['redirect_akhir']) : '';
    $red_ulp = isset($_POST['redirect_ulp']) ? trim($_POST['redirect_ulp']) : 'ALL';
    $red_status = isset($_POST['redirect_status']) ? trim($_POST['redirect_status']) : 'ALL';

    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => $red_awal,
        'akhir' => $red_akhir,
        'ulp' => $red_ulp,
        'status_filter' => $red_status
    ]);

    $res_upd = false;
    $err_msg = '';

    if ($id_edit <= 0) {
        $err_msg = 'ID data tidak valid.';
    } elseif ($d['no_lapor'] === '' || $d['tanggal_padam'] === '') {
        $err_msg = 'Kolom No. Gangguan TM dan Tgl Gangguan wajib diisi.';
    } else {
        $no_lapor_sql = "'" . mysql_real_escape_string($d['no_lapor']) . "'";
        $prioritas_sql = sql_nullable_val($d['prioritas']);
        $up3_sql = sql_nullable_val($d['up3']);
        $ulp_sql = sql_nullable_val($d['ulp']);
        $posko_sql = sql_nullable_val($d['posko']);
        $area_sql = sql_nullable_val($d['perkiraan_area_padam']);
        $estimasi_sql = sql_nullable_val($d['estimasi_padam']);
        $titik_sql = sql_nullable_val($d['titik_gangguan']);
        $tiang_sql = sql_nullable_val($d['no_tiang']);
        $aset_sql = sql_nullable_val($d['nama_aset']);
        $tgl_catat_sql = sql_nullable_val($d['tanggal_lapor']);
        $tgl_ggn_sql = "'" . mysql_real_escape_string($d['tanggal_padam']) . "'";
        $tgl_nyala_sql = sql_nullable_val($d['tanggal_nyala']);
        $status_sql = sql_nullable_val($d['status']);
        $durasi_sql = sql_nullable_val($d['durasi']);
        $jml_plgn_sql = ($d['jml_plgn'] === null) ? 'NULL' : (int)$d['jml_plgn'];
        $jml_x_sql = sql_nullable_val($d['jml_x_plgn_padam']);
        $jml_tm_sql = ($d['jml_plgn_termarking'] === null) ? 'NULL' : (int)$d['jml_plgn_termarking'];
        $ampere_sql = sql_nullable_val($d['ampere']);
        $weather_sql = sql_nullable_val($d['weather']);

        $update_sql = "UPDATE data_monitoring_all SET
            no_lapor = $no_lapor_sql,
            prioritas = $prioritas_sql,
            up3 = $up3_sql,
            ulp = $ulp_sql,
            posko = $posko_sql,
            perkiraan_area_padam = $area_sql,
            estimasi_padam = $estimasi_sql,
            titik_gangguan = $titik_sql,
            no_tiang = $tiang_sql,
            nama_aset = $aset_sql,
            tanggal_lapor = $tgl_catat_sql,
            tanggal_padam = $tgl_ggn_sql,
            tanggal_nyala = $tgl_nyala_sql,
            status = $status_sql,
            durasi = $durasi_sql,
            jml_plgn = $jml_plgn_sql,
            jml_x_plgn_padam = $jml_x_sql,
            jml_plgn_termarking = $jml_tm_sql,
            ampere = $ampere_sql,
            weather = $weather_sql
            WHERE id = $id_edit";
        $res_upd = mysql_query($update_sql);
        if (!$res_upd) {
            $err_msg = mysql_error();
        }
    }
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
            title: '<?php echo $res_upd ? "Berhasil" : "Gagal"; ?>',
            text: '<?php echo $res_upd ? "Data Monitoring ALL APKT berhasil diperbarui!" : ("Gagal memperbarui data: " . addslashes($err_msg)); ?>',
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

// Datalist referensi untuk Modal Edit
$up3_list = ['UP3 PONOROGO'];
$q_up3 = @mysql_query("SELECT DISTINCT up3 FROM data_monitoring_all WHERE up3 IS NOT NULL AND up3 != '' ORDER BY up3 ASC");
if ($q_up3) {
    while ($r = @mysql_fetch_assoc($q_up3)) {
        if (!in_array($r['up3'], $up3_list, true)) $up3_list[] = $r['up3'];
    }
}

$ulp_list = ['ULP PONOROGO', 'ULP TRENGGALEK', 'ULP PACITAN', 'ULP BALONG'];
$q_ulp = @mysql_query("SELECT DISTINCT COALESCE(NULLIF(ulp, ''), posko) AS ulp_val FROM data_monitoring_all WHERE COALESCE(NULLIF(ulp, ''), posko) != '' ORDER BY ulp_val ASC");
if ($q_ulp) {
    while ($r = @mysql_fetch_assoc($q_ulp)) {
        if (!in_array($r['ulp_val'], $ulp_list, true)) $ulp_list[] = $r['ulp_val'];
    }
}

$prioritas_list = ['Normal', 'Urgent', 'Hard Complaint'];
$status_list = ['SELESAI', 'DALAM PENGERJAAN', 'DALAM PERJALANAN', 'PENUGASAN REGU', 'LAPOR', 'DIBATALKAN'];
$weather_list = ['Hujan', 'Cerah', 'Mendung', 'Berawan', 'Hujan Angin', 'Petir'];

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

$filter_ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : (isset($_POST['posko']) ? trim($_POST['posko']) : (isset($_GET['ulp']) ? trim($_GET['ulp']) : (isset($_GET['posko']) ? trim($_GET['posko']) : 'ALL')));
$filter_status = isset($_POST['status_filter']) ? trim($_POST['status_filter']) : (isset($_GET['status_filter']) ? trim($_GET['status_filter']) : 'ALL');

$conditions = [];
if ($current_awal !== '' && $current_akhir !== '') {
    $aw_esc = mysql_real_escape_string($current_awal);
    $ak_esc = mysql_real_escape_string($current_akhir);
    $conditions[] = "DATE(COALESCE(tanggal_padam, tanggal_lapor)) BETWEEN '$aw_esc' AND '$ak_esc'";
}
if ($filter_ulp !== '' && $filter_ulp !== 'ALL') {
    $u_esc = mysql_real_escape_string($filter_ulp);
    $conditions[] = "(ulp = '$u_esc' OR posko = '$u_esc')";
}
if ($filter_status !== '' && $filter_status !== 'ALL') {
    if ($filter_status === '__SELESAI__') {
        $conditions[] = "UPPER(COALESCE(status, '')) LIKE 'SELESAI%'";
    } elseif ($filter_status === '__PROSES__') {
        $conditions[] = "(UPPER(COALESCE(status, '')) NOT LIKE 'SELESAI%' AND UPPER(COALESCE(status, '')) != 'DIBATALKAN')";
    } else {
        $st_esc = mysql_real_escape_string($filter_status);
        $conditions[] = "status = '$st_esc'";
    }
}

$where_sql = count($conditions) > 0 ? ('WHERE ' . implode(' AND ', $conditions)) : '';
$query = "SELECT * FROM data_monitoring_all $where_sql ORDER BY COALESCE(tanggal_padam, tanggal_lapor) DESC, id DESC";
$hasil = @mysql_query($query);

$all_rows_data = [];
$rows_list = [];
$sum_total = 0;
$sum_proses = 0;
$sum_selesai = 0;
$sum_plgn = 0;
$sum_termarking = 0;

if ($hasil) {
    while ($row = mysql_fetch_assoc($hasil)) {
        $id = (int)$row['id'];
        $st_upper = strtoupper(trim((string)((isset($row['status']) ? $row['status'] : ''))));
        $is_selesai = (strpos($st_upper, 'SELESAI') === 0);
        $is_batal = ($st_upper === 'DIBATALKAN');

        if (empty($row['ulp']) && !empty($row['posko'])) {
            $row['ulp'] = $row['posko'];
        }

        $rows_list[] = $row;
        $all_rows_data[$id] = $row;

        $sum_total++;
        if ($is_selesai) {
            $sum_selesai++;
        } elseif (!$is_batal) {
            $sum_proses++;
        }
        $sum_plgn += (int)((isset($row['jml_plgn']) ? $row['jml_plgn'] : 0));
        $sum_termarking += (int)((isset($row['jml_plgn_termarking']) ? $row['jml_plgn_termarking'] : 0));
    }
}

function fmt_dt_rekap($dt) {
    if (empty($dt)) return '-';
    $ts = strtotime($dt);
    return $ts ? date('d/m/Y H:i:s', $ts) : $dt;
}

function short_txt_rekap($txt, $limit = 32) {
    $s = trim((string)$txt);
    if ($s === '') return '-';
    return (strlen($s) > $limit) ? (substr($s, 0, $limit) . '...') : $s;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Daftar Rekap Monitoring ALL APKT</title>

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
    .summary-strip {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 12px;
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
    .summary-pill.pill-proses { border-left: 3px solid #d97706; }
    .summary-pill.pill-selesai { border-left: 3px solid #16a34a; }
    .summary-pill.pill-plg { border-left: 3px solid #0284c7; }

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
    #tabelRekapMa_wrapper,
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
    .badge-st-selesai {
      background-color: #16a34a;
      color: #fff;
      font-size: 10px;
      padding: 4px 8px;
      border-radius: 10px;
    }
    .badge-st-proses {
      background-color: #f59e0b;
      color: #fff;
      font-size: 10px;
      padding: 4px 8px;
      border-radius: 10px;
    }
    .badge-st-batal {
      background-color: #64748b;
      color: #fff;
      font-size: 10px;
      padding: 4px 8px;
      border-radius: 10px;
    }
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
    .modal-header-custom {
      background-color: #242c6d !important;
      color: #ffffff !important;
    }
    .modal-header-custom .btn-close {
      filter: invert(1) grayscale(100%) brightness(200%);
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
      font-size: 12.5px;
      color: #0f172a;
      font-weight: 600;
      word-break: break-word;
    }
    .form-label-ma {
      font-size: 11px;
      font-weight: 700;
      color: #475569;
      margin-bottom: 3px;
    }
    #editModal .modal-dialog,
    #viewModal .modal-dialog {
      margin-top: 1rem !important;
      margin-bottom: 1rem !important;
    }
    #editModal .modal-content,
    #viewModal .modal-content {
      display: flex;
      flex-direction: column;
      overflow: hidden;
      border-radius: 12px;
    }
    #editModal .modal-body,
    #viewModal .modal-body {
      overflow-y: auto !important;
      -webkit-overflow-scrolling: touch;
      flex: 1 1 auto;
      max-height: 480px !important;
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

<datalist id="listPrioritas">
  <?php foreach ($prioritas_list as $p): ?><option value="<?php echo htmlspecialchars($p); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listUp3">
  <?php foreach ($up3_list as $u): ?><option value="<?php echo htmlspecialchars($u); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listUlp">
  <?php foreach ($ulp_list as $u): ?><option value="<?php echo htmlspecialchars($u); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listStatusMa">
  <?php foreach ($status_list as $st): ?><option value="<?php echo htmlspecialchars($st); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listWeather">
  <?php foreach ($weather_list as $w): ?><option value="<?php echo htmlspecialchars($w); ?>"></option><?php endforeach; ?>
</datalist>

<div id="content-wrapper">
  <div class="card shadow-sm border-0">
    <div class="card-body">

      <!-- Ringkasan Cepat Hasil Filter -->
      <div class="summary-strip">
        <span class="summary-pill pill-total">
          <i class="fa fa-database text-primary"></i> Total Gangguan TM: <b><?php echo number_format($sum_total); ?></b>
        </span>
        <span class="summary-pill pill-proses">
          <i class="fa fa-spinner text-warning"></i> Dalam Proses: <b><?php echo number_format($sum_proses); ?></b>
        </span>
        <span class="summary-pill pill-selesai">
          <i class="fa fa-check-circle text-success"></i> Selesai: <b><?php echo number_format($sum_selesai); ?></b>
        </span>
        <span class="summary-pill pill-plg">
          <i class="fa fa-users text-info"></i> Total Jml Plgn: <b><?php echo number_format($sum_plgn); ?></b>
        </span>
        <span class="summary-pill pill-plg">
          <i class="fa fa-user-tag text-primary"></i> Termarking: <b><?php echo number_format($sum_termarking); ?></b>
        </span>
      </div>

      <div class="table-responsive">
        <table id="tabelRekapMa" class="display nowrap" style="width:100%">
          <thead>
            <tr>
              <th>No</th>
              <th>No. Gangguan TM</th>
              <th>Prioritas</th>
              <th>Unit Pelaksana Pelayanan Pelanggan</th>
              <th>Unit Layanan Pelanggan</th>
              <th>Perkiraan Area Padam</th>
              <th>Estimasi Padam</th>
              <th>Titik Gangguan</th>
              <th>No. Tiang</th>
              <th>Nama Aset</th>
              <th>Tgl Catat</th>
              <th>Tgl Gangguan</th>
              <th>Tanggal Nyala</th>
              <th>Status</th>
              <th>Durasi</th>
              <th>Jml Plgn</th>
              <th>Jml X Plgn Padam</th>
              <th>Jml Plgn Termarking</th>
              <th>Ampere</th>
              <th>Weather</th>
              <th>Act</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $no = 1;
            foreach ($rows_list as $row):
                $id = (int)$row['id'];
                $st_val = trim((string)((isset($row['status']) ? $row['status'] : '')));
                $st_up = strtoupper($st_val);
                if (strpos($st_up, 'SELESAI') === 0) {
                    $st_badge_cls = 'badge-st-selesai';
                } elseif ($st_up === 'DIBATALKAN') {
                    $st_badge_cls = 'badge-st-batal';
                } else {
                    $st_badge_cls = 'badge-st-proses';
                }

                $area_full = trim((string)((isset($row['perkiraan_area_padam']) ? $row['perkiraan_area_padam'] : '')));
                $titik_full = trim((string)((isset($row['titik_gangguan']) ? $row['titik_gangguan'] : '')));
                $aset_full = trim((string)((isset($row['nama_aset']) ? $row['nama_aset'] : '')));
            ?>
            <tr>
              <td align="center"><?php echo $no++; ?></td>
              <td><b><?php echo htmlspecialchars($row['no_lapor']); ?></b></td>
              <td><?php echo htmlspecialchars(((isset($row['prioritas']) ? $row['prioritas'] : '')) !== '' ? $row['prioritas'] : '-'); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars(((isset($row['up3']) ? $row['up3'] : '')) !== '' ? $row['up3'] : '-'); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars(((isset($row['ulp']) ? $row['ulp'] : '')) !== '' ? $row['ulp'] : '-'); ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($area_full); ?>"><?php echo htmlspecialchars(short_txt_rekap($area_full)); ?></td>
              <td><?php echo htmlspecialchars(((isset($row['estimasi_padam']) ? $row['estimasi_padam'] : '')) !== '' ? $row['estimasi_padam'] : '-'); ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($titik_full); ?>"><?php echo htmlspecialchars(short_txt_rekap($titik_full)); ?></td>
              <td><?php echo htmlspecialchars(((isset($row['no_tiang']) ? $row['no_tiang'] : '')) !== '' ? $row['no_tiang'] : '-'); ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($aset_full); ?>"><?php echo htmlspecialchars(short_txt_rekap($aset_full)); ?></td>
              <td data-order="<?php echo htmlspecialchars((isset($row['tanggal_lapor']) ? $row['tanggal_lapor'] : '')); ?>"><?php echo htmlspecialchars(fmt_dt_rekap($row['tanggal_lapor'])); ?></td>
              <td data-order="<?php echo htmlspecialchars((isset($row['tanggal_padam']) ? $row['tanggal_padam'] : '')); ?>"><?php echo htmlspecialchars(fmt_dt_rekap($row['tanggal_padam'])); ?></td>
              <td data-order="<?php echo htmlspecialchars((isset($row['tanggal_nyala']) ? $row['tanggal_nyala'] : '')); ?>"><?php echo htmlspecialchars(fmt_dt_rekap($row['tanggal_nyala'])); ?></td>
              <td>
                <?php if ($st_val !== ''): ?>
                  <span class="badge <?php echo $st_badge_cls; ?>"><?php echo htmlspecialchars($st_val); ?></span>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars(((isset($row['durasi']) ? $row['durasi'] : '')) !== '' ? $row['durasi'] : '-'); ?></td>
              <td><?php echo ($row['jml_plgn'] !== null && $row['jml_plgn'] !== '') ? number_format((int)$row['jml_plgn']) : '-'; ?></td>
              <td><?php echo htmlspecialchars(((isset($row['jml_x_plgn_padam']) ? $row['jml_x_plgn_padam'] : '')) !== '' ? $row['jml_x_plgn_padam'] : '-'); ?></td>
              <td><?php echo ($row['jml_plgn_termarking'] !== null && $row['jml_plgn_termarking'] !== '') ? number_format((int)$row['jml_plgn_termarking']) : '-'; ?></td>
              <td><?php echo htmlspecialchars(((isset($row['ampere']) ? $row['ampere'] : '')) !== '' ? $row['ampere'] : '-'); ?></td>
              <td><?php echo htmlspecialchars(((isset($row['weather']) ? $row['weather'] : '')) !== '' ? $row['weather'] : '-'); ?></td>
              <td>
                <div class="btn-action-group">
                  <button type="button" class="btn btn-sm btn-info text-white btn-view" data-id="<?php echo $id; ?>" title="Lihat Detail">
                    <i class="fa fa-eye"></i> View
                  </button>
                  <?php if (is_admin()): ?>
                  <button type="button" class="btn btn-sm btn-warning text-dark btn-edit" data-id="<?php echo $id; ?>" title="Edit Data">
                    <i class="fa fa-edit"></i> Edit
                  </button>
                  <form method="POST" action="" style="display:inline;" class="form-delete-ma">
                    <input type="hidden" name="action_hapus" value="1">
                    <input type="hidden" name="id_hapus" value="<?php echo $id; ?>">
                    <input type="hidden" name="awal" value="<?php echo htmlspecialchars($current_awal); ?>">
                    <input type="hidden" name="akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
                    <input type="hidden" name="ulp" value="<?php echo htmlspecialchars($filter_ulp); ?>">
                    <input type="hidden" name="status_filter" value="<?php echo htmlspecialchars($filter_status); ?>">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data">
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

  <!-- Modal View Detail Monitoring ALL APKT -->
  <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <div class="modal-header modal-header-custom">
          <h5 class="modal-title fs-6 fw-bold" id="viewModalLabel">
            <i class="fa fa-file-alt me-2"></i>Detail Monitoring ALL APKT
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
            <span class="badge bg-dark fs-6 px-3 py-2" id="view_badge_noggn">-</span>
            <span class="badge px-3 py-2" id="view_badge_status">-</span>
            <span class="badge bg-primary px-3 py-2" id="view_badge_durasi">-</span>
            <span class="badge bg-info text-dark px-3 py-2" id="view_badge_weather">-</span>
          </div>

          <div class="view-card-section">
            <div class="view-card-title"><i class="fa fa-building"></i> Unit & Area Padam</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">Prioritas</div>
                <div class="view-field-value" id="view_prioritas">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Unit Pelaksana Pelayanan Pelanggan</div>
                <div class="view-field-value" id="view_up3">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Unit Layanan Pelanggan</div>
                <div class="view-field-value" id="view_ulp">-</div>
              </div>
              <div class="col-md-2">
                <div class="view-field-label">No. Tiang</div>
                <div class="view-field-value" id="view_no_tiang">-</div>
              </div>
              <div class="col-md-8">
                <div class="view-field-label">Perkiraan Area Padam</div>
                <div class="view-field-value" id="view_area">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Estimasi Padam</div>
                <div class="view-field-value" id="view_estimasi">-</div>
              </div>
            </div>
          </div>

          <div class="view-card-section">
            <div class="view-card-title"><i class="fa fa-clock"></i> Waktu & Parameter Pelanggan</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">Tgl Catat</div>
                <div class="view-field-value" id="view_tgl_catat">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Tgl Gangguan</div>
                <div class="view-field-value" id="view_tgl_gangguan">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Tanggal Nyala</div>
                <div class="view-field-value" id="view_tgl_nyala">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Durasi</div>
                <div class="view-field-value" id="view_durasi">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Jml Plgn</div>
                <div class="view-field-value" id="view_jml_plgn">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Jml X Plgn Padam</div>
                <div class="view-field-value" id="view_jml_x">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Jml Plgn Termarking</div>
                <div class="view-field-value" id="view_jml_tm">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Ampere</div>
                <div class="view-field-value" id="view_ampere">-</div>
              </div>
            </div>
          </div>

          <div class="view-card-section mb-0">
            <div class="view-card-title"><i class="fa fa-bolt"></i> Titik Gangguan & Nama Aset</div>
            <div class="row g-3">
              <div class="col-12">
                <div class="view-field-label">Titik Gangguan</div>
                <div class="view-field-value" id="view_titik" style="max-height:110px; overflow-y:auto;">-</div>
              </div>
              <div class="col-12">
                <div class="view-field-label">Nama Aset</div>
                <div class="view-field-value" id="view_aset" style="max-height:110px; overflow-y:auto;">-</div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <?php if (is_admin()): ?>
          <button type="button" class="btn btn-warning btn-sm fw-semibold" id="btnSwitchToEdit">
            <i class="fa fa-edit me-1"></i> Edit Data Ini
          </button>
          <?php endif; ?>
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Edit Monitoring ALL APKT -->
  <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <form method="POST" action="">
          <input type="hidden" name="action" value="edit_ma">
          <input type="hidden" name="id" id="edit_id">
          <input type="hidden" name="redirect_awal" value="<?php echo htmlspecialchars($current_awal); ?>">
          <input type="hidden" name="redirect_akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
          <input type="hidden" name="redirect_ulp" value="<?php echo htmlspecialchars($filter_ulp); ?>">
          <input type="hidden" name="redirect_status" value="<?php echo htmlspecialchars($filter_status); ?>">

          <div class="modal-header modal-header-custom">
            <h5 class="modal-title fs-6 fw-bold" id="editModalLabel">
              <i class="fa fa-edit me-2"></i>Edit Data Monitoring ALL APKT
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-2 mb-2">
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">No. Gangguan TM <span class="text-danger">*</span></label>
                <input type="text" id="edit_no_gangguan_tm" name="no_gangguan_tm" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">Prioritas</label>
                <input type="text" id="edit_prioritas" name="prioritas" list="listPrioritas" class="form-control form-control-sm">
              </div>
              <div class="col-md-4 col-sm-6">
                <label class="form-label form-label-ma">Unit Pelaksana Pelayanan Pelanggan</label>
                <input type="text" id="edit_up3" name="up3" list="listUp3" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Unit Layanan Pelanggan</label>
                <select id="edit_ulp" name="ulp" class="form-select form-select-sm">
                  <option value="">-- Pilih ULP --</option>
                  <?php foreach ($ulp_list as $u): ?>
                    <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-md-4 col-sm-6">
                <label class="form-label form-label-ma">Perkiraan Area Padam</label>
                <input type="text" id="edit_perkiraan_area_padam" name="perkiraan_area_padam" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Estimasi Padam</label>
                <input type="text" id="edit_estimasi_padam" name="estimasi_padam" class="form-control form-control-sm">
              </div>
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">No. Tiang</label>
                <input type="text" id="edit_no_tiang" name="no_tiang" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Weather</label>
                <input type="text" id="edit_weather" name="weather" list="listWeather" class="form-control form-control-sm">
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-md-6">
                <label class="form-label form-label-ma">Titik Gangguan</label>
                <textarea id="edit_titik_gangguan" name="titik_gangguan" rows="2" class="form-control form-control-sm"></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label form-label-ma">Nama Aset</label>
                <textarea id="edit_nama_aset" name="nama_aset" rows="2" class="form-control form-control-sm"></textarea>
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Tgl Catat</label>
                <input type="datetime-local" step="1" id="edit_tgl_catat" name="tgl_catat" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Tgl Gangguan <span class="text-danger">*</span></label>
                <input type="datetime-local" step="1" id="edit_tgl_gangguan" name="tgl_gangguan" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Tanggal Nyala</label>
                <input type="datetime-local" step="1" id="edit_tanggal_nyala" name="tanggal_nyala" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Status</label>
                <select id="edit_status" name="status" class="form-select form-select-sm">
                  <option value="">-- Pilih Status --</option>
                  <?php foreach ($status_list as $st): ?>
                    <option value="<?php echo htmlspecialchars($st); ?>"><?php echo htmlspecialchars($st); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="row g-2">
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">Durasi</label>
                <input type="text" id="edit_durasi" name="durasi" class="form-control form-control-sm" placeholder="0 - 00:00:00">
              </div>
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">Jml Plgn</label>
                <input type="number" min="0" id="edit_jml_plgn" name="jml_plgn" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Jml X Plgn Padam</label>
                <input type="text" id="edit_jml_x_plgn_padam" name="jml_x_plgn_padam" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Jml Plgn Termarking</label>
                <input type="number" min="0" id="edit_jml_plgn_termarking" name="jml_plgn_termarking" class="form-control form-control-sm">
              </div>
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">Ampere</label>
                <input type="text" id="edit_ampere" name="ampere" class="form-control form-control-sm">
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

  <script>
    const maData = <?php echo json_encode($all_rows_data); ?>;

    function notifyParentResize(minH) {
      try {
        if (window.parent && typeof window.parent.resizeIframe === 'function') {
          var iframe = window.parent.document.getElementsByName('frame23')[0];
          window.parent.resizeIframe(iframe, minH || 0);
        }
      } catch (e) {}
    }

    function scrollToModalInIframe() {
      try {
        if (window.parent && window.parent !== window) {
          var iframe = window.parent.document.getElementsByName('frame23')[0];
          if (iframe) {
            var rect = iframe.getBoundingClientRect();
            var parentScroll = window.parent.pageYOffset || window.parent.document.documentElement.scrollTop || 0;
            var targetY = parentScroll + rect.top;
            if (targetY < parentScroll || targetY > parentScroll + 300) {
              window.parent.scrollTo({ top: Math.max(0, targetY - 20), behavior: 'smooth' });
            }
          }
        }
      } catch (e) {}
    }

    function toDatetimeLocalValue(mysqlDt) {
      if (!mysqlDt) return '';
      return mysqlDt.replace(' ', 'T').slice(0, 19);
    }

    function formatDtDisplay(mysqlDt) {
      if (!mysqlDt) return '-';
      const parts = mysqlDt.split(' ');
      const d = parts[0] ? parts[0].split('-') : [];
      if (d.length === 3) {
        return d[2] + '/' + d[1] + '/' + d[0] + (parts[1] ? (' ' + parts[1]) : '');
      }
      return mysqlDt;
    }

    function formatDurationDaysHMS(ms) {
      if (ms < 0) return '';
      const totalSec = Math.floor(ms / 1000);
      const days = Math.floor(totalSec / 86400);
      const rem = totalSec % 86400;
      const pad = n => String(n).padStart(2, '0');
      const h = Math.floor(rem / 3600);
      const m = Math.floor((rem % 3600) / 60);
      const s = rem % 60;
      return days + ' - ' + pad(h) + ':' + pad(m) + ':' + pad(s);
    }

    $(document).ready(function() {
      var table = $('#tabelRekapMa').DataTable({
        scrollX: false,
        paging: true,
        dom: 'Bfrtip',
        buttons: [
          {
            extend: 'excelHtml5',
            title: 'Monitoring_ALL_APKT',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19],
              format: {
                body: function(data, row, column, node) {
                  if (node && node.getAttribute && node.getAttribute('title') && (column === 5 || column === 7 || column === 9)) {
                    var fullText = node.getAttribute('title');
                    if (fullText !== '') return fullText;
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
            title: 'Monitoring ALL APKT',
            orientation: 'landscape',
            pageSize: 'A4',
            exportOptions: {
              columns: [0, 1, 3, 4, 10, 11, 12, 13, 14, 15, 16, 17, 19]
            },
            customize: function(doc) {
              doc.defaultStyle.fontSize = 7;
              doc.styles.tableHeader.fontSize = 8;
            }
          },
          {
            extend: 'print',
            title: 'Monitoring ALL APKT',
            exportOptions: {
              columns: [0, 1, 3, 4, 10, 11, 12, 13, 14, 15, 16, 17, 19]
            }
          }
        ],
        orderCellsTop: true
      });

      table.on('draw', function() {
        notifyParentResize(0);
      });

      notifyParentResize(0);

      $('#viewModal, #editModal').on('show.bs.modal', function() {
        notifyParentResize(680);
      });
      $('#viewModal, #editModal').on('hidden.bs.modal', function() {
        notifyParentResize(0);
      });

      // Auto hitung durasi pada Modal Edit
      function recalcEditDuration() {
        const startStr = $('#edit_tgl_gangguan').val();
        const endStr = $('#edit_tanggal_nyala').val();
        if (!startStr || !endStr) return;
        const t1 = new Date(startStr);
        const t2 = new Date(endStr);
        if (!isNaN(t1.getTime()) && !isNaN(t2.getTime()) && t2 >= t1) {
          $('#edit_durasi').val(formatDurationDaysHMS(t2.getTime() - t1.getTime()));
        }
      }
      $('#edit_tgl_gangguan, #edit_tanggal_nyala').on('change', recalcEditDuration);
    });

    // View Modal
    $(document).on('click', '.btn-view', function() {
      const id = $(this).data('id');
      const d = maData[id];
      if (!d) return;

      const stVal = (d.status || '-').trim();
      const stUp = stVal.toUpperCase();
      let stCls = 'badge-st-proses';
      if (stUp.indexOf('SELESAI') === 0) stCls = 'badge-st-selesai';
      else if (stUp === 'DIBATALKAN') stCls = 'badge-st-batal';

      $('#view_badge_noggn').text('No. Gangguan TM: ' + (d.no_lapor || '-'));
      $('#view_badge_status')
        .text(stVal)
        .removeClass('badge-st-selesai badge-st-proses badge-st-batal')
        .addClass(stCls);
      $('#view_badge_durasi').text('Durasi: ' + (d.durasi || '-'));
      $('#view_badge_weather').text('Weather: ' + (d.weather || '-'));

      $('#view_prioritas').text(d.prioritas || '-');
      $('#view_up3').text(d.up3 || '-');
      $('#view_ulp').text(d.ulp || d.posko || '-');
      $('#view_no_tiang').text(d.no_tiang || '-');
      $('#view_area').text(d.perkiraan_area_padam || '-');
      $('#view_estimasi').text(d.estimasi_padam || '-');

      $('#view_tgl_catat').text(formatDtDisplay(d.tanggal_lapor));
      $('#view_tgl_gangguan').text(formatDtDisplay(d.tanggal_padam));
      $('#view_tgl_nyala').text(formatDtDisplay(d.tanggal_nyala));
      $('#view_durasi').text(d.durasi || '-');
      $('#view_jml_plgn').text((d.jml_plgn !== null && d.jml_plgn !== '') ? d.jml_plgn : '-');
      $('#view_jml_x').text(d.jml_x_plgn_padam || '-');
      $('#view_jml_tm').text((d.jml_plgn_termarking !== null && d.jml_plgn_termarking !== '') ? d.jml_plgn_termarking : '-');
      $('#view_ampere').text(d.ampere || '-');

      $('#view_titik').text(d.titik_gangguan || '-');
      $('#view_aset').text(d.nama_aset || '-');

      $('#btnSwitchToEdit').data('id', id);

      var modal = new bootstrap.Modal(document.getElementById('viewModal'));
      modal.show();
      scrollToModalInIframe();
    });

    function setSelectVal($sel, val) {
      const v = String(val || '').trim();
      if (!v) { $sel.val(''); return; }
      let matched = null;
      $sel.find('option').each(function() {
        if ($(this).val().toUpperCase() === v.toUpperCase()) { matched = $(this).val(); return false; }
      });
      if (matched !== null) {
        $sel.val(matched);
      } else {
        $sel.append($('<option>', { value: v, text: v }));
        $sel.val(v);
      }
    }

    function openEditModalById(id) {
      const d = maData[id];
      if (!d) return;

      $('#edit_id').val(d.id);
      $('#edit_no_gangguan_tm').val(d.no_lapor || '');
      $('#edit_prioritas').val(d.prioritas || '');
      $('#edit_up3').val(d.up3 || '');
      setSelectVal($('#edit_ulp'), d.ulp || d.posko || '');
      $('#edit_perkiraan_area_padam').val(d.perkiraan_area_padam || '');
      $('#edit_estimasi_padam').val(d.estimasi_padam || '');
      $('#edit_titik_gangguan').val(d.titik_gangguan || '');
      $('#edit_no_tiang').val(d.no_tiang || '');
      $('#edit_nama_aset').val(d.nama_aset || '');
      $('#edit_tgl_catat').val(toDatetimeLocalValue(d.tanggal_lapor));
      $('#edit_tgl_gangguan').val(toDatetimeLocalValue(d.tanggal_padam));
      $('#edit_tanggal_nyala').val(toDatetimeLocalValue(d.tanggal_nyala));
      setSelectVal($('#edit_status'), d.status || '');
      $('#edit_durasi').val(d.durasi || '');
      $('#edit_jml_plgn').val((d.jml_plgn !== null && d.jml_plgn !== undefined) ? d.jml_plgn : '');
      $('#edit_jml_x_plgn_padam').val(d.jml_x_plgn_padam || '');
      $('#edit_jml_plgn_termarking').val((d.jml_plgn_termarking !== null && d.jml_plgn_termarking !== undefined) ? d.jml_plgn_termarking : '');
      $('#edit_ampere').val(d.ampere || '');
      $('#edit_weather').val(d.weather || '');

      var modal = new bootstrap.Modal(document.getElementById('editModal'));
      modal.show();
      scrollToModalInIframe();
    }

    $(document).on('click', '.btn-edit', function() {
      openEditModalById($(this).data('id'));
    });

    $('#btnSwitchToEdit').on('click', function() {
      const id = $(this).data('id');
      const viewEl = document.getElementById('viewModal');
      const viewInst = bootstrap.Modal.getInstance(viewEl);
      if (viewInst) viewInst.hide();
      setTimeout(function() {
        openEditModalById(id);
      }, 250);
    });

    $(document).on('click', '.btn-delete', function(e) {
      e.preventDefault();
      const form = $(this).closest('form');
      Swal.fire({
        title: 'Hapus data ini?',
        text: 'Data Monitoring ALL APKT yang dihapus tidak dapat dikembalikan!',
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
