<?php
require_once __DIR__ . '/proses_monitoring_all.php';

$error = "";
$success = "";
if (isset($_SESSION['flash_msg'])) {
    if ($_SESSION['flash_msg']['type'] === 'success') {
        $success = $_SESSION['flash_msg']['text'];
    } else {
        $error = $_SESSION['flash_msg']['text'];
    }
    unset($_SESSION['flash_msg']);
}

// Saran Posko dari kodeunit + data yang sudah pernah diinput
$posko_list = [];
$qu = @mysql_query("SELECT DISTINCT uraian FROM kodeunit WHERE uraian != '' ORDER BY kodeunit ASC");
if ($qu) {
    while ($ru = mysql_fetch_assoc($qu)) {
        $posko_name = (stripos($ru['uraian'], 'POSKO') === 0) ? $ru['uraian'] : ('POSKO ' . $ru['uraian']);
        if (!in_array($posko_name, $posko_list, true)) {
            $posko_list[] = $posko_name;
        }
    }
}
$qp = @mysql_query("SELECT DISTINCT posko FROM data_monitoring_all WHERE posko IS NOT NULL AND posko != '' ORDER BY posko ASC LIMIT 100");
if ($qp) {
    while ($rp = mysql_fetch_assoc($qp)) {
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

// Statistik ringkasan
$stat_total = 0;
$stat_proses = 0;
$stat_selesai = 0;
$stat_termarking = 0;
$qs = @mysql_query("SELECT
    COUNT(*) AS total_rows,
    SUM(CASE WHEN UPPER(COALESCE(status, '')) LIKE 'SELESAI%' THEN 1 ELSE 0 END) AS total_selesai,
    SUM(CASE WHEN UPPER(COALESCE(status, '')) NOT LIKE 'SELESAI%' AND UPPER(COALESCE(status, '')) != 'DIBATALKAN' THEN 1 ELSE 0 END) AS total_proses,
    COALESCE(SUM(jml_plgn_termarking), 0) AS total_termarking
    FROM data_monitoring_all");
if ($qs && $rs = mysql_fetch_assoc($qs)) {
    $stat_total = (int)$rs['total_rows'];
    $stat_selesai = (int)$rs['total_selesai'];
    $stat_proses = (int)$rs['total_proses'];
    $stat_termarking = (int)$rs['total_termarking'];
}

// Filter
$filter_media = isset($_GET['filter_media']) ? trim($_GET['filter_media']) : '';
$filter_status = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';
$search_q = isset($_GET['q']) ? trim($_GET['q']) : '';

$conditions = [];
if ($filter_media !== '' && $filter_media !== 'ALL') {
    $conditions[] = "sumber_media = '" . mysql_real_escape_string($filter_media) . "'";
}
if ($filter_status !== '' && $filter_status !== 'ALL') {
    $conditions[] = "status = '" . mysql_real_escape_string($filter_status) . "'";
}
if ($search_q !== '') {
    $sq = mysql_real_escape_string($search_q);
    $conditions[] = "(no_lapor LIKE '%$sq%' OR nama LIKE '%$sq%' OR posko LIKE '%$sq%' OR alamat_pelapor LIKE '%$sq%' OR deskripsi LIKE '%$sq%' OR penyebab LIKE '%$sq%')";
}

$where_clause = count($conditions) > 0 ? ('WHERE ' . implode(' AND ', $conditions)) : '';
$data_query = @mysql_query("SELECT * FROM data_monitoring_all $where_clause ORDER BY tanggal_lapor DESC, id DESC");
$rows = [];
if ($data_query) {
    while ($r = mysql_fetch_assoc($data_query)) {
        $rows[] = $r;
    }
}

function fmt_excel_dt($dt) {
    if (empty($dt)) return '-';
    $ts = strtotime($dt);
    return $ts ? date('d/m/Y H:i:s', $ts) : $dt;
}

/**
 * Render field input Monitoring All untuk form tambah atau modal edit.
 */
function render_monitoring_all_fields($prefix) {
    $default_lapor_dt = ($prefix === 'add') ? date('Y-m-d\TH:i:s') : '';
    ?>
    <div class="row g-2 mb-2">
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_no_lapor" class="form-label form-label-ma">No. Lapor <span class="req-hint">*</span></label>
        <input type="text" id="<?php echo $prefix; ?>_no_lapor" name="no_lapor" class="form-control form-control-sm" placeholder="Contoh: G5126120905758" required>
      </div>
      <div class="col-md-2 col-sm-6">
        <label for="<?php echo $prefix; ?>_prioritas" class="form-label form-label-ma">Prioritas</label>
        <input type="text" id="<?php echo $prefix; ?>_prioritas" name="prioritas" list="listPrioritas" class="form-control form-control-sm" placeholder="Normal / Urgent">
      </div>
      <div class="col-md-2 col-sm-6">
        <label for="<?php echo $prefix; ?>_sumber_media" class="form-label form-label-ma">Sumber Media</label>
        <input type="text" id="<?php echo $prefix; ?>_sumber_media" name="sumber_media" list="listSumberMedia" class="form-control form-control-sm" placeholder="PLN Mobile / Call 123">
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_tipe_laporan" class="form-label form-label-ma">Tipe Laporan</label>
        <input type="text" id="<?php echo $prefix; ?>_tipe_laporan" name="tipe_laporan" list="listTipeLaporan" class="form-control form-control-sm" placeholder="Kabel SR/JTR / dll">
      </div>
      <div class="col-md-2 col-sm-6">
        <label for="<?php echo $prefix; ?>_klasifikasi" class="form-label form-label-ma">Klasifikasi</label>
        <input type="text" id="<?php echo $prefix; ?>_klasifikasi" name="klasifikasi" class="form-control form-control-sm" placeholder="Klasifikasi">
      </div>
    </div>

    <div class="row g-2 mb-2">
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_nama" class="form-label form-label-ma">Nama</label>
        <input type="text" id="<?php echo $prefix; ?>_nama" name="nama" class="form-control form-control-sm" placeholder="Nama pelapor">
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_status" class="form-label form-label-ma">Status</label>
        <input type="text" id="<?php echo $prefix; ?>_status" name="status" list="listStatusMa" class="form-control form-control-sm" placeholder="Lapor / Penugasan Regu / Selesai">
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_posko" class="form-label form-label-ma">Posko</label>
        <input type="text" id="<?php echo $prefix; ?>_posko" name="posko" list="listPosko" class="form-control form-control-sm" placeholder="POSKO ULP ...">
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_no_telepon" class="form-label form-label-ma">No. Telepon</label>
        <input type="text" id="<?php echo $prefix; ?>_no_telepon" name="no_telepon" class="form-control form-control-sm" placeholder="08xxxxxxxxxx">
      </div>
    </div>

    <div class="row g-2 mb-2">
      <div class="col-md-6">
        <label for="<?php echo $prefix; ?>_alamat_pelapor" class="form-label form-label-ma">Alamat Pelapor</label>
        <textarea id="<?php echo $prefix; ?>_alamat_pelapor" name="alamat_pelapor" rows="2" class="form-control form-control-sm" placeholder="Alamat lengkap pelapor"></textarea>
      </div>
      <div class="col-md-6">
        <label for="<?php echo $prefix; ?>_lokasi" class="form-label form-label-ma">Lokasi</label>
        <textarea id="<?php echo $prefix; ?>_lokasi" name="lokasi" rows="2" class="form-control form-control-sm" placeholder="Acuan / titik lokasi"></textarea>
      </div>
    </div>

    <div class="row g-2 mb-2">
      <div class="col-md-6">
        <label for="<?php echo $prefix; ?>_deskripsi" class="form-label form-label-ma">Deskripsi</label>
        <textarea id="<?php echo $prefix; ?>_deskripsi" name="deskripsi" rows="2" class="form-control form-control-sm" placeholder="Deskripsi keluhan / gangguan"></textarea>
      </div>
      <div class="col-md-3">
        <label for="<?php echo $prefix; ?>_penyebab" class="form-label form-label-ma">Penyebab</label>
        <input type="text" id="<?php echo $prefix; ?>_penyebab" name="penyebab" list="listPenyebab" class="form-control form-control-sm" placeholder="Overload / Pohon / dll">
      </div>
      <div class="col-md-3">
        <label for="<?php echo $prefix; ?>_lapor" class="form-label form-label-ma">Lapor</label>
        <input type="text" id="<?php echo $prefix; ?>_lapor" name="lapor" class="form-control form-control-sm" placeholder="Contoh: 1 (jika lapor ulang)">
      </div>
    </div>

    <div class="row g-2 mb-2">
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_tanggal_lapor" class="form-label form-label-ma">Tanggal Lapor <span class="req-hint">*</span></label>
        <input type="datetime-local" step="1" id="<?php echo $prefix; ?>_tanggal_lapor" name="tanggal_lapor" class="form-control form-control-sm" value="<?php echo $default_lapor_dt; ?>" required>
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_tanggal_padam" class="form-label form-label-ma">Tanggal Padam</label>
        <input type="datetime-local" step="1" id="<?php echo $prefix; ?>_tanggal_padam" name="tanggal_padam" class="form-control form-control-sm">
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_tanggal_nyala" class="form-label form-label-ma">Tanggal Nyala</label>
        <input type="datetime-local" step="1" id="<?php echo $prefix; ?>_tanggal_nyala" name="tanggal_nyala" class="form-control form-control-sm">
      </div>
      <div class="col-md-3 col-sm-6">
        <label for="<?php echo $prefix; ?>_waktu_konfirmasi" class="form-label form-label-ma">Waktu Konfirmasi</label>
        <input type="datetime-local" step="1" id="<?php echo $prefix; ?>_waktu_konfirmasi" name="waktu_konfirmasi" class="form-control form-control-sm">
      </div>
    </div>

    <div class="row g-2 mb-2">
      <div class="col-md-2 col-sm-4">
        <label for="<?php echo $prefix; ?>_jml_plgn_termarking" class="form-label form-label-ma">Jml Plgn Termarking</label>
        <input type="number" min="0" id="<?php echo $prefix; ?>_jml_plgn_termarking" name="jml_plgn_termarking" class="form-control form-control-sm" placeholder="0">
      </div>
      <div class="col-md-2 col-sm-4">
        <label for="<?php echo $prefix; ?>_durasi" class="form-label form-label-ma">Durasi</label>
        <input type="text" id="<?php echo $prefix; ?>_durasi" name="durasi" class="form-control form-control-sm" placeholder="0 - 00:00:00">
      </div>
      <div class="col-md-2 col-sm-4">
        <label for="<?php echo $prefix; ?>_jarak_m" class="form-label form-label-ma">Jarak (M)</label>
        <input type="text" id="<?php echo $prefix; ?>_jarak_m" name="jarak_m" class="form-control form-control-sm" placeholder="Contoh: 1543">
      </div>
      <div class="col-md-6">
        <label for="<?php echo $prefix; ?>_keterangan" class="form-label form-label-ma">Keterangan</label>
        <input type="text" id="<?php echo $prefix; ?>_keterangan" name="keterangan" class="form-control form-control-sm" placeholder="Keterangan tambahan">
      </div>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Insert Monitoring All - Gangguan</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
  <script src="assets/js/sweetalert2.all.min.js"></script>
  <script src="assets/js/xlsx.full.min.js"></script>

  <style>
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      background-color: #f4f6f9;
      color: #333;
      padding: 15px !important;
      margin: 0 !important;
    }
    #content-wrapper {
      padding-bottom: 80px !important;
    }
    .page-title {
      font-weight: 700;
      color: #242c6d;
      margin-bottom: 4px;
    }
    .card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
      margin-bottom: 20px;
    }
    .stat-card {
      border-left: 4px solid #242c6d;
      transition: transform 0.2s ease;
    }
    .stat-card:hover {
      transform: translateY(-2px);
    }
    .stat-total { border-left-color: #242c6d; }
    .stat-proses { border-left-color: #f59e0b; }
    .stat-selesai { border-left-color: #10b981; }
    .stat-termarking { border-left-color: #3b82f6; }
    .form-label-ma {
      font-size: 11px;
      font-weight: 700;
      color: #475569;
      margin-bottom: 3px;
    }
    .req-hint {
      color: #dc2626;
      font-weight: 700;
    }
    .table thead th {
      background-color: #242c6d;
      color: #ffffff;
      font-weight: 600;
      font-size: 11.5px;
      vertical-align: middle;
      text-align: center;
      white-space: nowrap;
      border-color: #3d4785;
      padding: 10px 8px;
    }
    .table tbody td {
      font-size: 12px;
      vertical-align: middle;
      padding: 7px 8px;
    }
    .cell-truncate {
      max-width: 240px;
      white-space: pre-wrap;
      word-break: break-word;
    }
  </style>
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
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h4 class="page-title">Insert Monitoring All - Gangguan (Input Manual)</h4>
      <span class="text-secondary small fw-semibold">Input manual laporan gangguan Monitoring All sesuai format sheet Monitoring All - Gangguan</span>
    </div>
    <div class="d-flex gap-2">
      <button type="button" class="btn btn-success btn-sm shadow-sm" onclick="exportMonitoringAllExcel()">
        <i class="fa fa-file-excel me-1"></i> Export Excel
      </button>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="fa fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fa fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <!-- Ringkasan -->
  <div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-total h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">TOTAL LAPORAN</span>
          <h3 class="fw-bold text-primary mb-0 mt-1"><?php echo number_format($stat_total); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-proses h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">DALAM PROSES / LAPOR</span>
          <h3 class="fw-bold text-warning mb-0 mt-1"><?php echo number_format($stat_proses); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-selesai h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">SELESAI</span>
          <h3 class="fw-bold text-success mb-0 mt-1"><?php echo number_format($stat_selesai); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-termarking h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">JML PLGN TERMARKING</span>
          <h3 class="fw-bold text-info mb-0 mt-1"><?php echo number_format($stat_termarking); ?></h3>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Input Manual -->
  <div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
      <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-plus-circle me-2"></i>Form Input Manual Monitoring All - Gangguan</h6>
      <span class="badge bg-light text-dark border">Kolom bertanda <span class="text-danger">*</span> wajib diisi</span>
    </div>
    <div class="card-body">
      <form id="formTambahMa" action="proses_monitoring_all.php" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="redirect" value="insertmonitoringall.php">
        <?php render_monitoring_all_fields('add'); ?>
        <div class="d-flex justify-content-end gap-2 mt-3">
          <button type="reset" class="btn btn-outline-secondary btn-sm px-3">
            <i class="fa fa-undo me-1"></i> Reset
          </button>
          <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
            <i class="fa fa-save me-1"></i> Simpan Data
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabel Data -->
  <div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
      <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-table me-2"></i>Daftar Data Monitoring All - Gangguan</h6>
      <form method="GET" class="d-flex align-items-center flex-wrap gap-2">
        <select name="filter_media" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
          <option value="ALL">Semua Sumber Media</option>
          <?php foreach ($sumber_list as $s): ?>
            <option value="<?php echo htmlspecialchars($s); ?>" <?php echo $filter_media === $s ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($s); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="filter_status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
          <option value="ALL">Semua Status</option>
          <?php foreach ($status_list as $st): ?>
            <option value="<?php echo htmlspecialchars($st); ?>" <?php echo $filter_status === $st ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($st); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="input-group input-group-sm" style="width: 240px;">
          <input type="text" name="q" class="form-control" placeholder="Cari No. Lapor / Nama / Posko..." value="<?php echo htmlspecialchars($search_q); ?>">
          <button class="btn btn-outline-primary" type="submit"><i class="fa fa-search"></i></button>
        </div>
      </form>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table id="tabelMonitoringAll" class="table table-bordered table-striped table-hover align-middle mb-0">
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
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($rows) > 0): ?>
              <?php $no = 1; foreach ($rows as $row): ?>
                <tr>
                  <td class="text-center"><?php echo $no++; ?></td>
                  <td class="text-nowrap fw-semibold"><?php echo htmlspecialchars($row['no_lapor']); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['prioritas'] ?: '-'); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['sumber_media'] ?: '-'); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['tipe_laporan'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($row['klasifikasi'] ?: '-'); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['nama'] ?: '-'); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['status'] ?: '-'); ?></td>
                  <td class="cell-truncate"><?php echo htmlspecialchars($row['alamat_pelapor'] ?: '-'); ?></td>
                  <td class="cell-truncate"><?php echo htmlspecialchars($row['lokasi'] ?: '-'); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['posko'] ?: '-'); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['no_telepon'] ?: '-'); ?></td>
                  <td class="cell-truncate"><?php echo htmlspecialchars($row['deskripsi'] ?: '-'); ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['penyebab'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap"><?php echo fmt_excel_dt($row['tanggal_lapor']); ?></td>
                  <td class="text-center text-nowrap"><?php echo fmt_excel_dt($row['tanggal_padam']); ?></td>
                  <td class="text-center text-nowrap"><?php echo fmt_excel_dt($row['tanggal_nyala']); ?></td>
                  <td class="text-end"><?php echo ($row['jml_plgn_termarking'] !== null) ? number_format((int)$row['jml_plgn_termarking']) : '-'; ?></td>
                  <td class="text-center"><?php echo htmlspecialchars($row['lapor'] ?: '-'); ?></td>
                  <td class="cell-truncate"><?php echo htmlspecialchars($row['keterangan'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap fw-semibold"><?php echo htmlspecialchars($row['durasi'] ?: '-'); ?></td>
                  <td class="text-end text-nowrap"><?php echo htmlspecialchars($row['jarak_m'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap"><?php echo fmt_excel_dt($row['waktu_konfirmasi']); ?></td>
                  <td class="text-center text-nowrap">
                    <div class="btn-group btn-group-sm">
                      <button type="button" class="btn btn-outline-primary btn-sm" onclick="editMa(<?php echo (int)$row['id']; ?>)" title="Edit">
                        <i class="fa fa-edit"></i>
                      </button>
                      <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteMa(<?php echo (int)$row['id']; ?>)" title="Hapus">
                        <i class="fa fa-trash"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="24" class="text-center text-muted py-4">Belum ada data Monitoring All yang diinput.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Form Hapus Tersembunyi (POST) -->
<form id="formDeleteMa" action="proses_monitoring_all.php" method="POST" style="display:none;">
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="redirect" value="insertmonitoringall.php">
  <input type="hidden" name="id" id="delete_id">
</form>

<!-- Modal Edit -->
<div class="modal fade" id="modalEditMa" tabindex="-1" aria-labelledby="modalEditMaLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <form action="proses_monitoring_all.php" method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="redirect" value="insertmonitoringall.php">
        <input type="hidden" name="id" id="edit_id">

        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title fs-6" id="modalEditMaLabel"><i class="fa fa-edit me-2"></i>Edit Data Monitoring All - Gangguan</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php render_monitoring_all_fields('edit'); ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const modalEditMa = new bootstrap.Modal(document.getElementById('modalEditMa'));

  function toDatetimeLocalValue(mysqlDt) {
    if (!mysqlDt) return '';
    return mysqlDt.replace(' ', 'T').slice(0, 19);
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

  function bindAutoDuration(prefix) {
    const laporEl = document.getElementById(prefix + '_tanggal_lapor');
    const padamEl = document.getElementById(prefix + '_tanggal_padam');
    const nyalaEl = document.getElementById(prefix + '_tanggal_nyala');
    const durasiEl = document.getElementById(prefix + '_durasi');

    function recalc() {
      const startStr = (padamEl && padamEl.value) ? padamEl.value : (laporEl ? laporEl.value : '');
      const endStr = nyalaEl ? nyalaEl.value : '';
      if (!startStr || !endStr) return;
      const t1 = new Date(startStr);
      const t2 = new Date(endStr);
      if (!isNaN(t1.getTime()) && !isNaN(t2.getTime()) && t2 >= t1) {
        durasiEl.value = formatDurationDaysHMS(t2.getTime() - t1.getTime());
      }
    }

    [laporEl, padamEl, nyalaEl].forEach(el => {
      if (el) el.addEventListener('change', recalc);
    });
  }

  bindAutoDuration('add');
  bindAutoDuration('edit');

  function editMa(id) {
    fetch('proses_monitoring_all.php?action=get&id=' + id)
      .then(res => res.json())
      .then(res => {
        if (res.success && res.data) {
          const d = res.data;
          document.getElementById('edit_id').value = d.id;
          document.getElementById('edit_no_lapor').value = d.no_lapor || '';
          document.getElementById('edit_prioritas').value = d.prioritas || '';
          document.getElementById('edit_sumber_media').value = d.sumber_media || '';
          document.getElementById('edit_tipe_laporan').value = d.tipe_laporan || '';
          document.getElementById('edit_klasifikasi').value = d.klasifikasi || '';
          document.getElementById('edit_nama').value = d.nama || '';
          document.getElementById('edit_status').value = d.status || '';
          document.getElementById('edit_alamat_pelapor').value = d.alamat_pelapor || '';
          document.getElementById('edit_lokasi').value = d.lokasi || '';
          document.getElementById('edit_posko').value = d.posko || '';
          document.getElementById('edit_no_telepon').value = d.no_telepon || '';
          document.getElementById('edit_deskripsi').value = d.deskripsi || '';
          document.getElementById('edit_penyebab').value = d.penyebab || '';
          document.getElementById('edit_tanggal_lapor').value = toDatetimeLocalValue(d.tanggal_lapor);
          document.getElementById('edit_tanggal_padam').value = toDatetimeLocalValue(d.tanggal_padam);
          document.getElementById('edit_tanggal_nyala').value = toDatetimeLocalValue(d.tanggal_nyala);
          document.getElementById('edit_jml_plgn_termarking').value = (d.jml_plgn_termarking !== null && d.jml_plgn_termarking !== undefined) ? d.jml_plgn_termarking : '';
          document.getElementById('edit_lapor').value = d.lapor || '';
          document.getElementById('edit_keterangan').value = d.keterangan || '';
          document.getElementById('edit_durasi').value = d.durasi || '';
          document.getElementById('edit_jarak_m').value = d.jarak_m || '';
          document.getElementById('edit_waktu_konfirmasi').value = toDatetimeLocalValue(d.waktu_konfirmasi);
          modalEditMa.show();
        } else {
          Swal.fire('Error', res.message || 'Gagal mengambil data', 'error');
        }
      })
      .catch(() => {
        Swal.fire('Error', 'Terjadi kesalahan saat memuat data', 'error');
      });
  }

  function deleteMa(id) {
    Swal.fire({
      title: 'Hapus data laporan ini?',
      text: 'Data yang dihapus tidak dapat dikembalikan!',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc3545',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Hapus!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        document.getElementById('delete_id').value = id;
        document.getElementById('formDeleteMa').submit();
      }
    });
  }

  function exportMonitoringAllExcel() {
    if (typeof XLSX === 'undefined') {
      Swal.fire('Error', 'Library Excel tidak tersedia.', 'error');
      return;
    }
    const headers = [
      'No', 'No. Lapor', 'Prioritas', 'Sumber Media', 'Tipe Laporan', 'Klasifikasi',
      'Nama', 'Status', 'Alamat Pelapor', 'Lokasi', 'Posko', 'No. Telepon',
      'Deskripsi', 'Penyebab', 'Tanggal Lapor', 'Tanggal Padam', 'Tanggal Nyala',
      'Jml Plgn Termarking', 'Lapor', 'Keterangan', 'Durasi', 'Jarak (M)', 'Waktu Konfirmasi'
    ];
    const table = document.getElementById('tabelMonitoringAll');
    const data = [headers];
    table.querySelectorAll('tbody tr').forEach(tr => {
      const cells = tr.querySelectorAll('td');
      if (cells.length >= 24) {
        const rowVals = [];
        for (let i = 0; i < 23; i++) {
          const txt = cells[i].innerText.trim();
          rowVals.push(txt === '-' ? '' : txt);
        }
        data.push(rowVals);
      }
    });
    const ws = XLSX.utils.aoa_to_sheet(data);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Monitoring All - Gangguan');
    XLSX.writeFile(wb, 'Monitoring_All_Gangguan.xlsx');
  }
</script>
</body>
</html>
