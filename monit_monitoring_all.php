<?php
require_once __DIR__ . '/proses_monitoring_all.php';

// Hapus data Monitoring All dari halaman Rekap Monitoring All
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_hapus']) && isset($_POST['id_hapus'])) {
    $id_hapus = (int)$_POST['id_hapus'];
    $red_awal = isset($_POST['awal']) ? trim($_POST['awal']) : '';
    $red_akhir = isset($_POST['akhir']) ? trim($_POST['akhir']) : '';
    $red_posko = isset($_POST['posko']) ? trim($_POST['posko']) : 'ALL';
    $red_status = isset($_POST['status_filter']) ? trim($_POST['status_filter']) : 'ALL';

    $res_del = false;
    if ($id_hapus > 0) {
        $res_del = mysql_query("DELETE FROM data_monitoring_all WHERE id = $id_hapus");
    }
    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => $red_awal,
        'akhir' => $red_akhir,
        'posko' => $red_posko,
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
            text: '<?php echo $res_del ? "Data Monitoring All berhasil dihapus!" : ("Gagal menghapus data: " . addslashes(mysql_error())); ?>',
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

// Edit data Monitoring All dari halaman Rekap Monitoring All
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_ma') {
    $id_edit = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $d = parse_monitoring_all_post();

    $red_awal = isset($_POST['redirect_awal']) ? trim($_POST['redirect_awal']) : '';
    $red_akhir = isset($_POST['redirect_akhir']) ? trim($_POST['redirect_akhir']) : '';
    $red_posko = isset($_POST['redirect_posko']) ? trim($_POST['redirect_posko']) : 'ALL';
    $red_status = isset($_POST['redirect_status']) ? trim($_POST['redirect_status']) : 'ALL';

    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => $red_awal,
        'akhir' => $red_akhir,
        'posko' => $red_posko,
        'status_filter' => $red_status
    ]);

    $res_upd = false;
    $err_msg = '';

    if ($id_edit <= 0) {
        $err_msg = 'ID data tidak valid.';
    } elseif ($d['no_lapor'] === '' || $d['tanggal_lapor'] === '') {
        $err_msg = 'Kolom No. Lapor dan Tanggal Lapor wajib diisi.';
    } else {
        $no_lapor_sql = "'" . mysql_real_escape_string($d['no_lapor']) . "'";
        $prioritas_sql = sql_nullable_val($d['prioritas']);
        $sumber_sql = sql_nullable_val($d['sumber_media']);
        $tipe_sql = sql_nullable_val($d['tipe_laporan']);
        $klasifikasi_sql = sql_nullable_val($d['klasifikasi']);
        $nama_sql = sql_nullable_val($d['nama']);
        $status_sql = sql_nullable_val($d['status']);
        $alamat_sql = sql_nullable_val($d['alamat_pelapor']);
        $lokasi_sql = sql_nullable_val($d['lokasi']);
        $posko_sql = sql_nullable_val($d['posko']);
        $telp_sql = sql_nullable_val($d['no_telepon']);
        $deskripsi_sql = sql_nullable_val($d['deskripsi']);
        $penyebab_sql = sql_nullable_val($d['penyebab']);
        $tgl_lapor_sql = "'" . mysql_real_escape_string($d['tanggal_lapor']) . "'";
        $tgl_padam_sql = sql_nullable_val($d['tanggal_padam']);
        $tgl_nyala_sql = sql_nullable_val($d['tanggal_nyala']);
        $jml_sql = ($d['jml_plgn_termarking'] === null) ? 'NULL' : (int)$d['jml_plgn_termarking'];
        $lapor_sql = sql_nullable_val($d['lapor']);
        $ket_sql = sql_nullable_val($d['keterangan']);
        $durasi_sql = sql_nullable_val($d['durasi']);
        $jarak_sql = sql_nullable_val($d['jarak_m']);
        $waktu_konf_sql = sql_nullable_val($d['waktu_konfirmasi']);

        $update_sql = "UPDATE data_monitoring_all SET
            no_lapor = $no_lapor_sql,
            prioritas = $prioritas_sql,
            sumber_media = $sumber_sql,
            tipe_laporan = $tipe_sql,
            klasifikasi = $klasifikasi_sql,
            nama = $nama_sql,
            status = $status_sql,
            alamat_pelapor = $alamat_sql,
            lokasi = $lokasi_sql,
            posko = $posko_sql,
            no_telepon = $telp_sql,
            deskripsi = $deskripsi_sql,
            penyebab = $penyebab_sql,
            tanggal_lapor = $tgl_lapor_sql,
            tanggal_padam = $tgl_padam_sql,
            tanggal_nyala = $tgl_nyala_sql,
            jml_plgn_termarking = $jml_sql,
            lapor = $lapor_sql,
            keterangan = $ket_sql,
            durasi = $durasi_sql,
            jarak_m = $jarak_sql,
            waktu_konfirmasi = $waktu_konf_sql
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
            text: '<?php echo $res_upd ? "Data Monitoring All berhasil diperbarui!" : ("Gagal memperbarui data: " . addslashes($err_msg)); ?>',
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
$posko_list = [];
$qu = @mysql_query("SELECT DISTINCT uraian FROM kodeunit WHERE uraian != '' ORDER BY kodeunit ASC");
if ($qu) {
    while ($ru = @mysql_fetch_assoc($qu)) {
        $posko_name = (stripos($ru['uraian'], 'POSKO') === 0) ? $ru['uraian'] : ('POSKO ' . $ru['uraian']);
        if (!in_array($posko_name, $posko_list, true)) {
            $posko_list[] = $posko_name;
        }
    }
}
$qp = @mysql_query("SELECT DISTINCT posko FROM data_monitoring_all WHERE posko IS NOT NULL AND posko != '' ORDER BY posko ASC LIMIT 100");
if ($qp) {
    while ($rp = @mysql_fetch_assoc($qp)) {
        if (!in_array($rp['posko'], $posko_list, true)) {
            $posko_list[] = $rp['posko'];
        }
    }
}

$prioritas_list = ['Normal', 'Urgent', 'Hard Complaint'];
$sumber_list = ['Call PLN 123', 'PLN Mobile', 'Live Chat PLN Mobile', 'Instagram', 'Facebook', 'Twitter', 'Email'];
$tipe_list = ['Kabel SR/JTR', 'Gardu/Trafo/kWh Meter/MCB', 'Kebutuhan listrik alat medis dll', 'Laporan berulang', 'Pelanggan marah'];
$status_list = [
    'Lapor', 'Lapor (Kwh Periksa)', 'Lapor (Lapor Ulang)', 'Lapor (Cancel WO)',
    'Penugasan Regu', 'Dalam Perjalanan', 'Dalam Pengerjaan', 'Menunggu Konfirmasi',
    'Selesai', 'Selesai(GANGGUAN SISTEM)', 'Selesai(PEMADAMAN MELUAS)', 'Selesai(PEMADAMAN TERENCANA)', 'Dibatalkan'
];
$penyebab_list = [
    'Dalam Investigasi', 'Overload', 'Pohon', 'Binatang', 'Benda Asing',
    'Sambungan Kendor / Loss Kontak', 'Korosif / Penggaraman',
    'Kesalahan Pemasangan', 'Kesalahan Procedure', 'Lifetime', 'Kegagalan Peralatan Proteksi Petir'
];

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

$filter_posko = isset($_POST['posko']) ? trim($_POST['posko']) : (isset($_GET['posko']) ? trim($_GET['posko']) : 'ALL');
$filter_status = isset($_POST['status_filter']) ? trim($_POST['status_filter']) : (isset($_GET['status_filter']) ? trim($_GET['status_filter']) : 'ALL');

$conditions = [];
if ($current_awal !== '' && $current_akhir !== '') {
    $aw_esc = mysql_real_escape_string($current_awal);
    $ak_esc = mysql_real_escape_string($current_akhir);
    $conditions[] = "DATE(tanggal_lapor) BETWEEN '$aw_esc' AND '$ak_esc'";
}
if ($filter_posko !== '' && $filter_posko !== 'ALL') {
    $pk_esc = mysql_real_escape_string($filter_posko);
    $conditions[] = "posko = '$pk_esc'";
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
$query = "SELECT * FROM data_monitoring_all $where_sql ORDER BY tanggal_lapor DESC, id DESC";
$hasil = @mysql_query($query);

$all_rows_data = [];
$rows_list = [];
$sum_total = 0;
$sum_proses = 0;
$sum_selesai = 0;
$sum_termarking = 0;

if ($hasil) {
    while ($row = mysql_fetch_assoc($hasil)) {
        $id = (int)$row['id'];
        $st_upper = strtoupper(trim((string)$row['status']));
        $is_selesai = (strpos($st_upper, 'SELESAI') === 0);
        $is_batal = ($st_upper === 'DIBATALKAN');

        $rows_list[] = $row;
        $all_rows_data[$id] = $row;

        $sum_total++;
        if ($is_selesai) {
            $sum_selesai++;
        } elseif (!$is_batal) {
            $sum_proses++;
        }
        $sum_termarking += (int)($row['jml_plgn_termarking'] ?? 0);
    }
}

function fmt_dt_rekap($dt) {
    if (empty($dt)) return '-';
    $ts = strtotime($dt);
    return $ts ? date('d/m/Y H:i:s', $ts) : $dt;
}

function short_txt_rekap($txt, $limit = 35) {
    $s = trim((string)$txt);
    if ($s === '') return '-';
    return (strlen($s) > $limit) ? (substr($s, 0, $limit) . '...') : $s;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Daftar Rekap Monitoring All</title>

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
    .badge-prio-urgent {
      background-color: #dc2626;
      color: #fff;
      font-size: 10px;
      padding: 3px 7px;
      border-radius: 8px;
    }
    .badge-prio-normal {
      background-color: #0284c7;
      color: #fff;
      font-size: 10px;
      padding: 3px 7px;
      border-radius: 8px;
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
      font-size: 13px;
      color: #0f172a;
      font-weight: 600;
      word-break: break-word;
    }
    .form-label-ma {
      font-size: 11px;
      font-weight: 700;
      color: #475569;
      text-transform: uppercase;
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
<datalist id="listSumberMedia">
  <?php foreach ($sumber_list as $s): ?><option value="<?php echo htmlspecialchars($s); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listTipeLaporan">
  <?php foreach ($tipe_list as $t): ?><option value="<?php echo htmlspecialchars($t); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listStatusMa">
  <?php foreach ($status_list as $st): ?><option value="<?php echo htmlspecialchars($st); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listPosko">
  <?php foreach ($posko_list as $pk): ?><option value="<?php echo htmlspecialchars($pk); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listPenyebab">
  <?php foreach ($penyebab_list as $py): ?><option value="<?php echo htmlspecialchars($py); ?>"></option><?php endforeach; ?>
</datalist>

<div id="content-wrapper">
  <div class="card shadow-sm border-0">
    <div class="card-body">

      <!-- Ringkasan Cepat Hasil Filter -->
      <div class="summary-strip">
        <span class="summary-pill pill-total">
          <i class="fa fa-database text-primary"></i> Total Laporan: <b><?php echo number_format($sum_total); ?></b>
        </span>
        <span class="summary-pill pill-proses">
          <i class="fa fa-spinner text-warning"></i> Dalam Proses / Lapor: <b><?php echo number_format($sum_proses); ?></b>
        </span>
        <span class="summary-pill pill-selesai">
          <i class="fa fa-check-circle text-success"></i> Selesai: <b><?php echo number_format($sum_selesai); ?></b>
        </span>
        <span class="summary-pill pill-plg">
          <i class="fa fa-users text-info"></i> Jml Plgn Termarking: <b><?php echo number_format($sum_termarking); ?></b>
        </span>
      </div>

      <div class="table-responsive">
        <table id="tabelRekapMa" class="display nowrap" style="width:100%">
          <thead>
            <tr>
              <th>No</th>
              <th>No. Lapor</th>
              <th>Prioritas</th>
              <th>Sumber Media</th>
              <th>Tipe Laporan</th>
              <th>Klasifikasi</th>
              <th>Nama</th>
              <th>Status</th>
              <th>Alamat Pelapor</th>
              <th>Lokasi</th>
              <th>Posko</th>
              <th>No. Telepon</th>
              <th>Deskripsi</th>
              <th>Penyebab</th>
              <th>Tanggal Lapor</th>
              <th>Tanggal Padam</th>
              <th>Tanggal Nyala</th>
              <th>Jml Plgn Termarking</th>
              <th>Lapor</th>
              <th>Keterangan</th>
              <th>Durasi</th>
              <th>Jarak (M)</th>
              <th>Waktu Konfirmasi</th>
              <th>Act</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $no = 1;
            foreach ($rows_list as $row):
                $id = (int)$row['id'];
                $st_val = trim((string)($row['status'] ?? ''));
                $st_up = strtoupper($st_val);
                if (strpos($st_up, 'SELESAI') === 0) {
                    $st_badge_cls = 'badge-st-selesai';
                } elseif ($st_up === 'DIBATALKAN') {
                    $st_badge_cls = 'badge-st-batal';
                } else {
                    $st_badge_cls = 'badge-st-proses';
                }

                $prio_val = trim((string)($row['prioritas'] ?? ''));
                $prio_up = strtoupper($prio_val);
                $is_urgent = (strpos($prio_up, 'URGENT') !== false || strpos($prio_up, 'HARD') !== false);

                $alamat_full = trim((string)($row['alamat_pelapor'] ?? ''));
                $lokasi_full = trim((string)($row['lokasi'] ?? ''));
                $desk_full = trim((string)($row['deskripsi'] ?? ''));
                $ket_full = trim((string)($row['keterangan'] ?? ''));
            ?>
            <tr>
              <td align="center"><?php echo $no++; ?></td>
              <td><?php echo htmlspecialchars($row['no_lapor']); ?></td>
              <td>
                <?php if ($prio_val !== ''): ?>
                  <span class="badge <?php echo $is_urgent ? 'badge-prio-urgent' : 'badge-prio-normal'; ?>">
                    <?php echo htmlspecialchars($prio_val); ?>
                  </span>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($row['sumber_media'] ?: '-'); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['tipe_laporan'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($row['klasifikasi'] ?: '-'); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['nama'] ?: '-'); ?></td>
              <td>
                <?php if ($st_val !== ''): ?>
                  <span class="badge <?php echo $st_badge_cls; ?>"><?php echo htmlspecialchars($st_val); ?></span>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($alamat_full); ?>"><?php echo htmlspecialchars(short_txt_rekap($alamat_full)); ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($lokasi_full); ?>"><?php echo htmlspecialchars(short_txt_rekap($lokasi_full)); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['posko'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($row['no_telepon'] ?: '-'); ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($desk_full); ?>"><?php echo htmlspecialchars(short_txt_rekap($desk_full)); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['penyebab'] ?: '-'); ?></td>
              <td data-order="<?php echo htmlspecialchars($row['tanggal_lapor'] ?? ''); ?>"><?php echo htmlspecialchars(fmt_dt_rekap($row['tanggal_lapor'])); ?></td>
              <td data-order="<?php echo htmlspecialchars($row['tanggal_padam'] ?? ''); ?>"><?php echo htmlspecialchars(fmt_dt_rekap($row['tanggal_padam'])); ?></td>
              <td data-order="<?php echo htmlspecialchars($row['tanggal_nyala'] ?? ''); ?>"><?php echo htmlspecialchars(fmt_dt_rekap($row['tanggal_nyala'])); ?></td>
              <td><?php echo ($row['jml_plgn_termarking'] !== null && $row['jml_plgn_termarking'] !== '') ? number_format((int)$row['jml_plgn_termarking']) : '-'; ?></td>
              <td><?php echo htmlspecialchars($row['lapor'] ?: '-'); ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($ket_full); ?>"><?php echo htmlspecialchars(short_txt_rekap($ket_full)); ?></td>
              <td><?php echo htmlspecialchars($row['durasi'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($row['jarak_m'] ?: '-'); ?></td>
              <td data-order="<?php echo htmlspecialchars($row['waktu_konfirmasi'] ?? ''); ?>"><?php echo htmlspecialchars(fmt_dt_rekap($row['waktu_konfirmasi'])); ?></td>
              <td>
                <div class="btn-action-group">
                  <button type="button" class="btn btn-sm btn-info text-white btn-view" data-id="<?php echo $id; ?>" title="Lihat Detail Laporan">
                    <i class="fa fa-eye"></i> View
                  </button>
                  <button type="button" class="btn btn-sm btn-warning text-dark btn-edit" data-id="<?php echo $id; ?>" title="Edit / Koreksi Laporan">
                    <i class="fa fa-edit"></i> Edit
                  </button>
                  <form method="POST" action="" style="display:inline;" class="form-delete-ma">
                    <input type="hidden" name="action_hapus" value="1">
                    <input type="hidden" name="id_hapus" value="<?php echo $id; ?>">
                    <input type="hidden" name="awal" value="<?php echo htmlspecialchars($current_awal); ?>">
                    <input type="hidden" name="akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
                    <input type="hidden" name="posko" value="<?php echo htmlspecialchars($filter_posko); ?>">
                    <input type="hidden" name="status_filter" value="<?php echo htmlspecialchars($filter_status); ?>">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Laporan">
                      <i class="fa fa-trash"></i> Hapus
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal View Detail Monitoring All -->
  <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <div class="modal-header modal-header-custom">
          <h5 class="modal-title fs-6 fw-bold" id="viewModalLabel">
            <i class="fa fa-file-alt me-2"></i>Detail Laporan Monitoring All - Gangguan
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
            <span class="badge bg-dark fs-6 px-3 py-2" id="view_badge_nolapor">-</span>
            <span class="badge px-3 py-2" id="view_badge_status">-</span>
            <span class="badge px-3 py-2" id="view_badge_prioritas">-</span>
            <span class="badge bg-primary px-3 py-2" id="view_badge_durasi">-</span>
          </div>

          <div class="view-card-section">
            <div class="view-card-title"><i class="fa fa-user"></i> Informasi Pelapor & Posko</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">Nama Pelapor</div>
                <div class="view-field-value" id="view_nama">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">No. Telepon</div>
                <div class="view-field-value" id="view_telepon">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Posko</div>
                <div class="view-field-value" id="view_posko">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Sumber Media</div>
                <div class="view-field-value" id="view_sumber">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Tipe Laporan</div>
                <div class="view-field-value" id="view_tipe">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Klasifikasi</div>
                <div class="view-field-value" id="view_klasifikasi">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Lapor Ulang</div>
                <div class="view-field-value" id="view_lapor">-</div>
              </div>
              <div class="col-md-6">
                <div class="view-field-label">Alamat Pelapor</div>
                <div class="view-field-value" id="view_alamat">-</div>
              </div>
              <div class="col-md-6">
                <div class="view-field-label">Lokasi</div>
                <div class="view-field-value" id="view_lokasi">-</div>
              </div>
            </div>
          </div>

          <div class="view-card-section">
            <div class="view-card-title"><i class="fa fa-clock"></i> Kronologi Waktu & Parameter Penanganan</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">Tanggal Lapor</div>
                <div class="view-field-value" id="view_tgl_lapor">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Tanggal Padam</div>
                <div class="view-field-value" id="view_tgl_padam">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Tanggal Nyala</div>
                <div class="view-field-value" id="view_tgl_nyala">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Waktu Konfirmasi</div>
                <div class="view-field-value" id="view_waktu_konf">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Durasi Penanganan</div>
                <div class="view-field-value" id="view_durasi_val">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Jml Plgn Termarking</div>
                <div class="view-field-value" id="view_jml_plgn">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Jarak (Meter)</div>
                <div class="view-field-value" id="view_jarak">-</div>
              </div>
            </div>
          </div>

          <div class="view-card-section mb-0">
            <div class="view-card-title"><i class="fa fa-clipboard-list"></i> Penyebab, Deskripsi, & Keterangan</div>
            <div class="row g-3">
              <div class="col-md-4">
                <div class="view-field-label">Penyebab</div>
                <div class="view-field-value" id="view_penyebab">-</div>
              </div>
              <div class="col-md-8">
                <div class="view-field-label">Deskripsi Keluhan / Gangguan</div>
                <div class="view-field-value" id="view_deskripsi">-</div>
              </div>
              <div class="col-12">
                <div class="view-field-label">Keterangan Tambahan</div>
                <div class="view-field-value" id="view_keterangan">-</div>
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

  <!-- Modal Edit Monitoring All -->
  <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <form method="POST" action="">
          <input type="hidden" name="action" value="edit_ma">
          <input type="hidden" name="id" id="edit_id">
          <input type="hidden" name="redirect_awal" value="<?php echo htmlspecialchars($current_awal); ?>">
          <input type="hidden" name="redirect_akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
          <input type="hidden" name="redirect_posko" value="<?php echo htmlspecialchars($filter_posko); ?>">
          <input type="hidden" name="redirect_status" value="<?php echo htmlspecialchars($filter_status); ?>">

          <div class="modal-header modal-header-custom">
            <h5 class="modal-title fs-6 fw-bold" id="editModalLabel">
              <i class="fa fa-edit me-2"></i>Edit Data Rekap Monitoring All
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-2 mb-2">
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">No. Lapor <span class="text-danger">*</span></label>
                <input type="text" id="edit_no_lapor" name="no_lapor" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">Prioritas</label>
                <input type="text" id="edit_prioritas" name="prioritas" list="listPrioritas" class="form-control form-control-sm">
              </div>
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">Sumber Media</label>
                <input type="text" id="edit_sumber_media" name="sumber_media" list="listSumberMedia" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Tipe Laporan</label>
                <input type="text" id="edit_tipe_laporan" name="tipe_laporan" list="listTipeLaporan" class="form-control form-control-sm">
              </div>
              <div class="col-md-2 col-sm-6">
                <label class="form-label form-label-ma">Klasifikasi</label>
                <input type="text" id="edit_klasifikasi" name="klasifikasi" class="form-control form-control-sm">
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Nama</label>
                <input type="text" id="edit_nama" name="nama" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Status</label>
                <input type="text" id="edit_status" name="status" list="listStatusMa" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Posko</label>
                <input type="text" id="edit_posko" name="posko" list="listPosko" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">No. Telepon</label>
                <input type="text" id="edit_no_telepon" name="no_telepon" class="form-control form-control-sm">
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-md-6">
                <label class="form-label form-label-ma">Alamat Pelapor</label>
                <textarea id="edit_alamat_pelapor" name="alamat_pelapor" rows="2" class="form-control form-control-sm"></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label form-label-ma">Lokasi</label>
                <textarea id="edit_lokasi" name="lokasi" rows="2" class="form-control form-control-sm"></textarea>
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-md-6">
                <label class="form-label form-label-ma">Deskripsi</label>
                <textarea id="edit_deskripsi" name="deskripsi" rows="2" class="form-control form-control-sm"></textarea>
              </div>
              <div class="col-md-3">
                <label class="form-label form-label-ma">Penyebab</label>
                <input type="text" id="edit_penyebab" name="penyebab" list="listPenyebab" class="form-control form-control-sm">
              </div>
              <div class="col-md-3">
                <label class="form-label form-label-ma">Lapor</label>
                <input type="text" id="edit_lapor" name="lapor" class="form-control form-control-sm">
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Tanggal Lapor <span class="text-danger">*</span></label>
                <input type="datetime-local" step="1" id="edit_tanggal_lapor" name="tanggal_lapor" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Tanggal Padam</label>
                <input type="datetime-local" step="1" id="edit_tanggal_padam" name="tanggal_padam" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Tanggal Nyala</label>
                <input type="datetime-local" step="1" id="edit_tanggal_nyala" name="tanggal_nyala" class="form-control form-control-sm">
              </div>
              <div class="col-md-3 col-sm-6">
                <label class="form-label form-label-ma">Waktu Konfirmasi</label>
                <input type="datetime-local" step="1" id="edit_waktu_konfirmasi" name="waktu_konfirmasi" class="form-control form-control-sm">
              </div>
            </div>

            <div class="row g-2">
              <div class="col-md-2 col-sm-4">
                <label class="form-label form-label-ma">Jml Plgn Termarking</label>
                <input type="number" min="0" id="edit_jml_plgn_termarking" name="jml_plgn_termarking" class="form-control form-control-sm">
              </div>
              <div class="col-md-2 col-sm-4">
                <label class="form-label form-label-ma">Durasi</label>
                <input type="text" id="edit_durasi" name="durasi" class="form-control form-control-sm" placeholder="0 - 00:00:00">
              </div>
              <div class="col-md-2 col-sm-4">
                <label class="form-label form-label-ma">Jarak (M)</label>
                <input type="text" id="edit_jarak_m" name="jarak_m" class="form-control form-control-sm">
              </div>
              <div class="col-md-6">
                <label class="form-label form-label-ma">Keterangan</label>
                <input type="text" id="edit_keterangan" name="keterangan" class="form-control form-control-sm">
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
            title: 'Rekap_Monitoring_All_Gangguan',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22],
              format: {
                body: function(data, row, column, node) {
                  if (node && node.getAttribute && node.getAttribute('title') && (column === 8 || column === 9 || column === 12 || column === 19)) {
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
            title: 'Rekap Monitoring All - Gangguan',
            orientation: 'landscape',
            pageSize: 'A4',
            exportOptions: {
              columns: [0, 1, 2, 3, 6, 7, 10, 13, 14, 15, 16, 17, 20]
            },
            customize: function(doc) {
              doc.defaultStyle.fontSize = 7;
              doc.styles.tableHeader.fontSize = 8;
            }
          },
          {
            extend: 'print',
            title: 'Rekap Monitoring All - Gangguan',
            exportOptions: {
              columns: [0, 1, 2, 3, 6, 7, 10, 13, 14, 15, 16, 17, 20]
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
        const startStr = $('#edit_tanggal_padam').val() || $('#edit_tanggal_lapor').val();
        const endStr = $('#edit_tanggal_nyala').val();
        if (!startStr || !endStr) return;
        const t1 = new Date(startStr);
        const t2 = new Date(endStr);
        if (!isNaN(t1.getTime()) && !isNaN(t2.getTime()) && t2 >= t1) {
          $('#edit_durasi').val(formatDurationDaysHMS(t2.getTime() - t1.getTime()));
        }
      }
      $('#edit_tanggal_lapor, #edit_tanggal_padam, #edit_tanggal_nyala').on('change', recalcEditDuration);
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

      const prioVal = (d.prioritas || 'Normal').trim();
      const prioUp = prioVal.toUpperCase();
      const isUrg = (prioUp.indexOf('URGENT') !== -1 || prioUp.indexOf('HARD') !== -1);

      $('#view_badge_nolapor').text('No. Lapor: ' + (d.no_lapor || '-'));
      $('#view_badge_status')
        .text(stVal)
        .removeClass('badge-st-selesai badge-st-proses badge-st-batal')
        .addClass(stCls);
      $('#view_badge_prioritas')
        .text('Prioritas: ' + prioVal)
        .removeClass('badge-prio-urgent badge-prio-normal')
        .addClass(isUrg ? 'badge-prio-urgent' : 'badge-prio-normal');
      $('#view_badge_durasi').text('Durasi: ' + (d.durasi || '-'));

      $('#view_nama').text(d.nama || '-');
      $('#view_telepon').text(d.no_telepon || '-');
      $('#view_posko').text(d.posko || '-');
      $('#view_sumber').text(d.sumber_media || '-');
      $('#view_tipe').text(d.tipe_laporan || '-');
      $('#view_klasifikasi').text(d.klasifikasi || '-');
      $('#view_lapor').text(d.lapor || '-');
      $('#view_alamat').text(d.alamat_pelapor || '-');
      $('#view_lokasi').text(d.lokasi || '-');

      $('#view_tgl_lapor').text(formatDtDisplay(d.tanggal_lapor));
      $('#view_tgl_padam').text(formatDtDisplay(d.tanggal_padam));
      $('#view_tgl_nyala').text(formatDtDisplay(d.tanggal_nyala));
      $('#view_waktu_konf').text(formatDtDisplay(d.waktu_konfirmasi));
      $('#view_durasi_val').text(d.durasi || '-');
      $('#view_jml_plgn').text((d.jml_plgn_termarking !== null && d.jml_plgn_termarking !== '') ? (d.jml_plgn_termarking + ' Pelanggan') : '-');
      $('#view_jarak').text(d.jarak_m ? (d.jarak_m + ' M') : '-');

      $('#view_penyebab').text(d.penyebab || '-');
      $('#view_deskripsi').text(d.deskripsi || '-');
      $('#view_keterangan').text(d.keterangan || '-');

      $('#btnSwitchToEdit').data('id', id);

      var modal = new bootstrap.Modal(document.getElementById('viewModal'));
      modal.show();
      scrollToModalInIframe();
    });

    function openEditModalById(id) {
      const d = maData[id];
      if (!d) return;

      $('#edit_id').val(d.id);
      $('#edit_no_lapor').val(d.no_lapor || '');
      $('#edit_prioritas').val(d.prioritas || '');
      $('#edit_sumber_media').val(d.sumber_media || '');
      $('#edit_tipe_laporan').val(d.tipe_laporan || '');
      $('#edit_klasifikasi').val(d.klasifikasi || '');
      $('#edit_nama').val(d.nama || '');
      $('#edit_status').val(d.status || '');
      $('#edit_posko').val(d.posko || '');
      $('#edit_no_telepon').val(d.no_telepon || '');
      $('#edit_alamat_pelapor').val(d.alamat_pelapor || '');
      $('#edit_lokasi').val(d.lokasi || '');
      $('#edit_deskripsi').val(d.deskripsi || '');
      $('#edit_penyebab').val(d.penyebab || '');
      $('#edit_lapor').val(d.lapor || '');
      $('#edit_tanggal_lapor').val(toDatetimeLocalValue(d.tanggal_lapor));
      $('#edit_tanggal_padam').val(toDatetimeLocalValue(d.tanggal_padam));
      $('#edit_tanggal_nyala').val(toDatetimeLocalValue(d.tanggal_nyala));
      $('#edit_waktu_konfirmasi').val(toDatetimeLocalValue(d.waktu_konfirmasi));
      $('#edit_jml_plgn_termarking').val((d.jml_plgn_termarking !== null && d.jml_plgn_termarking !== undefined) ? d.jml_plgn_termarking : '');
      $('#edit_durasi').val(d.durasi || '');
      $('#edit_jarak_m').val(d.jarak_m || '');
      $('#edit_keterangan').val(d.keterangan || '');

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
        title: 'Hapus data laporan ini?',
        text: 'Data laporan Monitoring All yang dihapus tidak dapat dikembalikan!',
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
