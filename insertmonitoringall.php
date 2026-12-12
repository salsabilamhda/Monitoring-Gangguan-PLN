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
      <a href="rekap_monitoring_all.php" class="btn btn-primary btn-sm shadow-sm">
        <i class="fa fa-list-alt me-1"></i> Lihat Daftar Rekap Monitoring All
      </a>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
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
</script>
</body>
</html>
