<?php
require_once __DIR__ . '/proses_fco.php';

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

// Ambil daftar UP3/Unit dari kodeunit + distinct up3 di data_fco
$up3_list = [];
$qu = @mysql_query("SELECT DISTINCT uraian FROM kodeunit WHERE uraian != '' ORDER BY kodeunit ASC");
if ($qu) {
    while ($ru = mysql_fetch_assoc($qu)) {
        $up3_list[] = $ru['uraian'];
    }
}
$qu2 = @mysql_query("SELECT DISTINCT up3 FROM data_fco WHERE up3 != '' ORDER BY up3 ASC");
if ($qu2) {
    while ($ru2 = mysql_fetch_assoc($qu2)) {
        if (!in_array($ru2['up3'], $up3_list, true)) {
            $up3_list[] = $ru2['up3'];
        }
    }
}

// Ambil daftar penyulang dari kodepenyulang
$penyulang_list = [];
$qp = @mysql_query("SELECT DISTINCT uraianpenyul FROM kodepenyulang WHERE uraianpenyul != '' ORDER BY uraianpenyul ASC");
if ($qp) {
    while ($rp = mysql_fetch_assoc($qp)) {
        $penyulang_list[] = $rp['uraianpenyul'];
    }
}

// Ambil saran FCO (Branch/Trafo)
$fco_list = ['BRANCH', 'TRAFO'];
$qf = @mysql_query("SELECT DISTINCT fco_branch_trafo FROM data_fco WHERE fco_branch_trafo != '' ORDER BY fco_branch_trafo ASC LIMIT 100");
if ($qf) {
    while ($rf = mysql_fetch_assoc($qf)) {
        if (!in_array($rf['fco_branch_trafo'], $fco_list, true)) {
            $fco_list[] = $rf['fco_branch_trafo'];
        }
    }
}

// Statistik ringkasan
$stat_total = 0;
$stat_ada_kode = 0;
$stat_belum_kode = 0;
$stat_pelanggan = 0;
$qs = @mysql_query("SELECT
    COUNT(*) AS total_rows,
    SUM(CASE WHEN UPPER(COALESCE(status_kode_j, '')) LIKE '%BELUM%' OR COALESCE(kode_j_apkt, '') = '' THEN 0 ELSE 1 END) AS ada_kode,
    SUM(CASE WHEN UPPER(COALESCE(status_kode_j, '')) LIKE '%BELUM%' OR COALESCE(kode_j_apkt, '') = '' THEN 1 ELSE 0 END) AS belum_kode,
    COALESCE(SUM(jumlah_pelanggan), 0) AS total_pelanggan
    FROM data_fco");
if ($qs && $rs = mysql_fetch_assoc($qs)) {
    $stat_total = (int)$rs['total_rows'];
    $stat_ada_kode = (int)$rs['ada_kode'];
    $stat_belum_kode = (int)$rs['belum_kode'];
    $stat_pelanggan = (int)$rs['total_pelanggan'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Insert FCO - Input Manual</title>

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
    .stat-ada { border-left-color: #10b981; }
    .stat-belum { border-left-color: #f59e0b; }
    .stat-pelanggan { border-left-color: #3b82f6; }
    .form-label-fco {
      font-size: 11.5px;
      font-weight: 700;
      color: #475569;
      letter-spacing: 0.2px;
      margin-bottom: 4px;
      text-transform: uppercase;
    }
    .req-hint {
      font-size: 10.5px;
      font-weight: 600;
      color: #dc2626;
      text-transform: none;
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
      font-size: 12.5px;
      vertical-align: middle;
      padding: 8px;
    }
    .badge-status-ada {
      background-color: #dcfce7;
      color: #166534;
      border: 1px solid #bbf7d0;
    }
    .badge-status-belum {
      background-color: #fef3c7;
      color: #92400e;
      border: 1px solid #fde68a;
    }
  </style>
</head>
<body>

<datalist id="listUp3">
  <?php foreach ($up3_list as $u): ?>
    <option value="<?php echo htmlspecialchars($u); ?>"></option>
  <?php endforeach; ?>
</datalist>

<datalist id="listPenyulang">
  <?php foreach ($penyulang_list as $p): ?>
    <option value="<?php echo htmlspecialchars($p); ?>"></option>
  <?php endforeach; ?>
</datalist>

<datalist id="listFcoJenis">
  <?php foreach ($fco_list as $f): ?>
    <option value="<?php echo htmlspecialchars($f); ?>"></option>
  <?php endforeach; ?>
</datalist>

<datalist id="listStatusKodeJ">
  <option value="KODE J APKT"></option>
  <option value="BELUM ADA KODE J"></option>
</datalist>

<div id="content-wrapper">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h4 class="page-title">Insert FCO (Input Manual)</h4>
      <span class="text-secondary small fw-semibold">Pencatatan manual gangguan FCO (Branch / Trafo) dan status Kode J APKT</span>
    </div>
    <div class="d-flex gap-2">
      <a href="rekap_fco.php" class="btn btn-primary btn-sm shadow-sm">
        <i class="fa fa-list-alt me-1"></i> Lihat Daftar Rekap FCO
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
          <span class="text-secondary small fw-bold">TOTAL DATA FCO</span>
          <h3 class="fw-bold text-primary mb-0 mt-1"><?php echo number_format($stat_total); ?> <small class="fs-6 fw-normal text-muted">entri</small></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-ada h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">SUDAH KODE J APKT</span>
          <h3 class="fw-bold text-success mb-0 mt-1"><?php echo number_format($stat_ada_kode); ?> <small class="fs-6 fw-normal text-muted">entri</small></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-belum h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">BELUM ADA KODE J</span>
          <h3 class="fw-bold text-warning mb-0 mt-1"><?php echo number_format($stat_belum_kode); ?> <small class="fs-6 fw-normal text-muted">entri</small></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-pelanggan h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">TOTAL PELANGGAN</span>
          <h3 class="fw-bold text-info mb-0 mt-1"><?php echo number_format($stat_pelanggan); ?> <small class="fs-6 fw-normal text-muted">plg</small></h3>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Insert Data Manual -->
  <div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
      <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-plus-circle me-2"></i>Form Input Manual FCO</h6>
      <span class="badge bg-light text-dark border">Kolom bertanda <span class="text-danger">(hrs terisi)</span> wajib diisi</span>
    </div>
    <div class="card-body">
      <form id="formTambahFco" action="proses_fco.php" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="redirect" value="insertfco.php">

        <div class="row g-3 mb-3">
          <div class="col-md-3 col-sm-6">
            <label for="add_kode_j_apkt" class="form-label form-label-fco">Kode J APKT</label>
            <input type="text" id="add_kode_j_apkt" name="kode_j_apkt" class="form-control form-control-sm" placeholder="Contoh: J-2026xxxx">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_tanggal" class="form-label form-label-fco">TANGGAL <span class="req-hint">(hrs terisi) *</span></label>
            <input type="date" id="add_tanggal" name="tanggal" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_up3" class="form-label form-label-fco">UP3 <span class="req-hint">(hrs terisi) *</span></label>
            <input type="text" id="add_up3" name="up3" list="listUp3" class="form-control form-control-sm" placeholder="Pilih / ketik UP3" required>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_penyulang" class="form-label form-label-fco">PENYULANG <span class="req-hint">(hrs terisi) *</span></label>
            <input type="text" id="add_penyulang" name="penyulang" list="listPenyulang" class="form-control form-control-sm" placeholder="Pilih / ketik penyulang" required>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-4 col-sm-6">
            <label for="add_fco_branch_trafo" class="form-label form-label-fco">FCO (BRANCH/ TRAFO) <span class="req-hint">(hrs terisi) *</span></label>
            <input type="text" id="add_fco_branch_trafo" name="fco_branch_trafo" list="listFcoJenis" class="form-control form-control-sm" placeholder="Contoh: BRANCH / TRAFO ..." required>
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_jam_gangguan" class="form-label form-label-fco">JAM GANGGUAN</label>
            <input type="time" step="1" id="add_jam_gangguan" name="jam_gangguan" class="form-control form-control-sm">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_jam_normal" class="form-label form-label-fco">JAM NORMAL</label>
            <input type="time" step="1" id="add_jam_normal" name="jam_normal" class="form-control form-control-sm">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_lama_gguan" class="form-label form-label-fco">LAMA GGUAN</label>
            <input type="text" id="add_lama_gguan" name="lama_gguan" class="form-control form-control-sm" placeholder="Otomatis / HH:MM:SS">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_jumlah_pelanggan" class="form-label form-label-fco">JUMLAH PELANGGAN</label>
            <input type="number" min="0" id="add_jumlah_pelanggan" name="jumlah_pelanggan" class="form-control form-control-sm" value="0" onfocus="if(this.value=='0')this.value=''" onblur="if(this.value=='')this.value='0'">
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-4 col-sm-6">
            <label for="add_status_kode_j" class="form-label form-label-fco">KODE J APKT/ BELUM ADA KODE J</label>
            <input type="text" id="add_status_kode_j" name="status_kode_j" list="listStatusKodeJ" class="form-control form-control-sm" value="BELUM ADA KODE J" placeholder="KODE J APKT / BELUM ADA KODE J">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_tanggal_entry_kode_j" class="form-label form-label-fco">TANGGAL ENTRY KODE J</label>
            <input type="date" id="add_tanggal_entry_kode_j" name="tanggal_entry_kode_j" class="form-control form-control-sm">
          </div>
          <div class="col-md-5 col-sm-12">
            <label for="add_keterangan_penyebab" class="form-label form-label-fco">KETERANGAN PENYEBAB</label>
            <input type="text" id="add_keterangan_penyebab" name="keterangan_penyebab" class="form-control form-control-sm" placeholder="Penyebab gangguan FCO">
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12">
            <label for="add_keterangan" class="form-label form-label-fco">KETERANGAN</label>
            <textarea id="add_keterangan" name="keterangan" rows="2" class="form-control form-control-sm" placeholder="Catatan tambahan (opsional)"></textarea>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <button type="reset" class="btn btn-outline-secondary btn-sm px-3">
            <i class="fa fa-undo me-1"></i> Reset
          </button>
          <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
            <i class="fa fa-save me-1"></i> Simpan Data FCO
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  function toSeconds(timeStr) {
    if (!timeStr) return null;
    const parts = timeStr.split(':').map(Number);
    if (parts.length < 2 || parts.some(isNaN)) return null;
    const h = parts[0] || 0;
    const m = parts[1] || 0;
    const s = parts[2] || 0;
    return h * 3600 + m * 60 + s;
  }

  function formatHMS(totalSec) {
    const pad = n => String(n).padStart(2, '0');
    const h = Math.floor(totalSec / 3600);
    const m = Math.floor((totalSec % 3600) / 60);
    const s = totalSec % 60;
    return pad(h) + ':' + pad(m) + ':' + pad(s);
  }

  function bindAutoFcoHelpers(prefix) {
    const jamGg = document.getElementById(prefix + '_jam_gangguan');
    const jamNorm = document.getElementById(prefix + '_jam_normal');
    const lamaEl = document.getElementById(prefix + '_lama_gguan');
    const kodeEl = document.getElementById(prefix + '_kode_j_apkt');
    const statusEl = document.getElementById(prefix + '_status_kode_j');

    function recalcDuration() {
      const s1 = toSeconds(jamGg.value);
      const s2 = toSeconds(jamNorm.value);
      if (s1 !== null && s2 !== null) {
        let diff = s2 - s1;
        if (diff < 0) diff += 86400;
        lamaEl.value = formatHMS(diff);
      }
    }

    if (jamGg && jamNorm && lamaEl) {
      jamGg.addEventListener('change', recalcDuration);
      jamNorm.addEventListener('change', recalcDuration);
    }

    if (kodeEl && statusEl) {
      kodeEl.addEventListener('input', function () {
        const val = this.value.trim();
        if (val !== '' && (statusEl.value.trim() === '' || statusEl.value.trim() === 'BELUM ADA KODE J')) {
          statusEl.value = 'KODE J APKT';
        } else if (val === '' && statusEl.value.trim() === 'KODE J APKT') {
          statusEl.value = 'BELUM ADA KODE J';
        }
      });
    }
  }

  bindAutoFcoHelpers('add');
</script>
</body>
</html>
