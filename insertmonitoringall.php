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

// Daftar saran UP3 & ULP
$up3_list = ['UP3 PONOROGO'];
$q_up3 = @mysql_query("SELECT DISTINCT up3 FROM data_monitoring_all WHERE up3 IS NOT NULL AND up3 != '' ORDER BY up3 ASC");
if ($q_up3) {
    while ($r = mysql_fetch_assoc($q_up3)) {
        if (!in_array($r['up3'], $up3_list, true)) {
            $up3_list[] = $r['up3'];
        }
    }
}

$ulp_list = ['ULP PONOROGO', 'ULP TRENGGALEK', 'ULP PACITAN', 'ULP BALONG'];
$qu = @mysql_query("SELECT DISTINCT uraian FROM kodeunit WHERE uraian != '' ORDER BY kodeunit ASC");
if ($qu) {
    while ($ru = mysql_fetch_assoc($qu)) {
        $u_name = (stripos($ru['uraian'], 'ULP') === 0 || stripos($ru['uraian'], 'UP3') === 0) ? $ru['uraian'] : ('ULP ' . $ru['uraian']);
        if (!in_array($u_name, $ulp_list, true)) {
            $ulp_list[] = $u_name;
        }
    }
}
$q_ulp = @mysql_query("SELECT DISTINCT ulp FROM data_monitoring_all WHERE ulp IS NOT NULL AND ulp != '' ORDER BY ulp ASC");
if ($q_ulp) {
    while ($r = mysql_fetch_assoc($q_ulp)) {
        if (!in_array($r['ulp'], $ulp_list, true)) {
            $ulp_list[] = $r['ulp'];
        }
    }
}

$prioritas_list = ['Normal', 'Urgent', 'Hard Complaint'];
$status_list = ['SELESAI', 'DALAM PENGERJAAN', 'DALAM PERJALANAN', 'PENUGASAN REGU', 'LAPOR', 'DIBATALKAN'];
$weather_list = ['Hujan', 'Cerah', 'Mendung', 'Berawan', 'Hujan Angin', 'Petir'];

// Statistik ringkasan
$stat_total = 0;
$stat_proses = 0;
$stat_selesai = 0;
$stat_plgn = 0;
$qs = @mysql_query("SELECT
    COUNT(*) AS total_rows,
    SUM(CASE WHEN UPPER(COALESCE(status, '')) LIKE 'SELESAI%' THEN 1 ELSE 0 END) AS total_selesai,
    SUM(CASE WHEN UPPER(COALESCE(status, '')) NOT LIKE 'SELESAI%' AND UPPER(COALESCE(status, '')) != 'DIBATALKAN' THEN 1 ELSE 0 END) AS total_proses,
    COALESCE(SUM(jml_plgn), 0) AS total_plgn
    FROM data_monitoring_all");
if ($qs && $rs = mysql_fetch_assoc($qs)) {
    $stat_total = (int)$rs['total_rows'];
    $stat_selesai = (int)$rs['total_selesai'];
    $stat_proses = (int)$rs['total_proses'];
    $stat_plgn = (int)$rs['total_plgn'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Insert Monitoring ALL APKT</title>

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
    .stat-plgn { border-left-color: #3b82f6; }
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
  </style>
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
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h4 class="page-title">Insert Monitoring ALL APKT (Input Manual)</h4>
      <span class="text-secondary small fw-semibold">Format input sama persis dengan sheet Excel <b>Monitoring ALL APKT</b></span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <button type="button" class="btn btn-success btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal">
        <i class="fa fa-file-excel me-1"></i> Import Excel
      </button>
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
          <span class="text-secondary small fw-bold">TOTAL GANGGUAN TM</span>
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
      <div class="card stat-card stat-plgn h-100 mb-0">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">TOTAL JML PLGN</span>
          <h3 class="fw-bold text-info mb-0 mt-1"><?php echo number_format($stat_plgn); ?></h3>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Input Manual -->
  <div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
      <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-plus-circle me-2"></i>Form Input Manual Monitoring ALL APKT</h6>
      <span class="badge bg-light text-dark border">Kolom bertanda <span class="text-danger">*</span> wajib diisi</span>
    </div>
    <div class="card-body">
      <form id="formTambahMa" action="proses_monitoring_all.php" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="redirect" value="insertmonitoringall.php">

        <!-- Baris 1: Identitas Gangguan & Unit -->
        <div class="row g-2 mb-2">
          <div class="col-md-3 col-sm-6">
            <label for="add_no_gangguan_tm" class="form-label form-label-ma">No. Gangguan TM <span class="req-hint">*</span></label>
            <input type="text" id="add_no_gangguan_tm" name="no_gangguan_tm" class="form-control form-control-sm" placeholder="Contoh: J5126113000105" required>
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_prioritas" class="form-label form-label-ma">Prioritas</label>
            <input type="text" id="add_prioritas" name="prioritas" list="listPrioritas" class="form-control form-control-sm" placeholder="Normal / Urgent">
          </div>
          <div class="col-md-4 col-sm-6">
            <label for="add_up3" class="form-label form-label-ma">Unit Pelaksana Pelayanan Pelanggan</label>
            <input type="text" id="add_up3" name="up3" list="listUp3" class="form-control form-control-sm" value="UP3 PONOROGO" placeholder="Contoh: UP3 PONOROGO">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_ulp" class="form-label form-label-ma">Unit Layanan Pelanggan</label>
            <select id="add_ulp" name="ulp" class="form-select form-select-sm">
              <option value="">-- Pilih ULP --</option>
              <?php foreach ($ulp_list as $u): ?>
                <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Baris 2: Area, Estimasi, No. Tiang, Weather -->
        <div class="row g-2 mb-2">
          <div class="col-md-4 col-sm-6">
            <label for="add_perkiraan_area_padam" class="form-label form-label-ma">Perkiraan Area Padam</label>
            <input type="text" id="add_perkiraan_area_padam" name="perkiraan_area_padam" class="form-control form-control-sm" placeholder="Contoh: GD01.63146646">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_estimasi_padam" class="form-label form-label-ma">Estimasi Padam</label>
            <input type="text" id="add_estimasi_padam" name="estimasi_padam" class="form-control form-control-sm" placeholder="Estimasi Padam">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_no_tiang" class="form-label form-label-ma">No. Tiang</label>
            <input type="text" id="add_no_tiang" name="no_tiang" class="form-control form-control-sm" placeholder="No. Tiang">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_weather" class="form-label form-label-ma">Weather</label>
            <input type="text" id="add_weather" name="weather" list="listWeather" class="form-control form-control-sm" placeholder="Hujan / Cerah / Mendung">
          </div>
        </div>

        <!-- Baris 3: Titik Gangguan & Nama Aset -->
        <div class="row g-2 mb-2">
          <div class="col-md-6">
            <label for="add_titik_gangguan" class="form-label form-label-ma">Titik Gangguan</label>
            <textarea id="add_titik_gangguan" name="titik_gangguan" rows="2" class="form-control form-control-sm" placeholder="Contoh: TR515400119;TR515400122;..."></textarea>
          </div>
          <div class="col-md-6">
            <label for="add_nama_aset" class="form-label form-label-ma">Nama Aset</label>
            <textarea id="add_nama_aset" name="nama_aset" rows="2" class="form-control form-control-sm" placeholder="Contoh: TRAFO.1 GD TA0173;TRAFO.1 GD TA0215;..."></textarea>
          </div>
        </div>

        <!-- Baris 4: Waktu & Status -->
        <div class="row g-2 mb-2">
          <div class="col-md-3 col-sm-6">
            <label for="add_tgl_catat" class="form-label form-label-ma">Tgl Catat</label>
            <input type="datetime-local" step="1" id="add_tgl_catat" name="tgl_catat" class="form-control form-control-sm" value="<?php echo date('Y-m-d\TH:i:s'); ?>">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_tgl_gangguan" class="form-label form-label-ma">Tgl Gangguan <span class="req-hint">*</span></label>
            <input type="datetime-local" step="1" id="add_tgl_gangguan" name="tgl_gangguan" class="form-control form-control-sm" value="<?php echo date('Y-m-d\TH:i:s'); ?>" required>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_tanggal_nyala" class="form-label form-label-ma">Tanggal Nyala</label>
            <input type="datetime-local" step="1" id="add_tanggal_nyala" name="tanggal_nyala" class="form-control form-control-sm">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_status" class="form-label form-label-ma">Status</label>
            <select id="add_status" name="status" class="form-select form-select-sm">
              <?php foreach ($status_list as $st): ?>
                <option value="<?php echo htmlspecialchars($st); ?>" <?php echo $st === 'SELESAI' ? 'selected' : ''; ?>><?php echo htmlspecialchars($st); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Baris 5: Durasi, Pelanggan, Ampere -->
        <div class="row g-2 mb-2">
          <div class="col-md-2 col-sm-6">
            <label for="add_durasi" class="form-label form-label-ma">Durasi</label>
            <input type="text" id="add_durasi" name="durasi" class="form-control form-control-sm" placeholder="0 - 00:00:00">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_jml_plgn" class="form-label form-label-ma">Jml Plgn</label>
            <input type="number" min="0" id="add_jml_plgn" name="jml_plgn" class="form-control form-control-sm" placeholder="0">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_jml_x_plgn_padam" class="form-label form-label-ma">Jml X Plgn Padam</label>
            <input type="text" id="add_jml_x_plgn_padam" name="jml_x_plgn_padam" class="form-control form-control-sm" placeholder="Contoh: 21539.017">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_jml_plgn_termarking" class="form-label form-label-ma">Jml Plgn Termarking</label>
            <input type="number" min="0" id="add_jml_plgn_termarking" name="jml_plgn_termarking" class="form-control form-control-sm" placeholder="0">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_ampere" class="form-label form-label-ma">Ampere</label>
            <input type="text" id="add_ampere" name="ampere" class="form-control form-control-sm" placeholder="Ampere">
          </div>
        </div>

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
  <!-- Modal Import Excel Monitoring ALL APKT -->
  <div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <div class="modal-header text-white" style="background-color:#242c6d;">
          <h5 class="modal-title fs-6 fw-bold" id="importExcelModalLabel">
            <i class="fa fa-file-excel me-2"></i>Import Excel - Monitoring ALL APKT
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info py-2 px-3 small mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <strong>Petunjuk:</strong> Pilih file Excel (<code>.xlsx</code> / <code>.xls</code>) dengan format sheet <b>Monitoring ALL APKT</b>. Sheet akan otomatis terpilih jika tersedia.
            </div>
            <button type="button" onclick="downloadTemplateMaExcel()" class="btn btn-sm btn-outline-primary">
              <i class="fa fa-download me-1"></i> Unduh Template Excel
            </button>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <label for="excelFileMa" class="form-label form-label-ma">Pilih File Excel (.xlsx, .xls)</label>
              <input type="file" id="excelFileMa" class="form-control form-control-sm" accept=".xlsx,.xls">
            </div>
            <div class="col-md-3">
              <label for="excelSheetMa" class="form-label form-label-ma">Pilih Sheet</label>
              <select id="excelSheetMa" class="form-select form-select-sm" disabled>
                <option value="">-- Upload file dulu --</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-ma">Mode Import Duplikat (No. Gangguan TM)</label>
              <div class="d-flex gap-3 mt-1">
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="importModeMa" id="modeSkipMa" value="skip" checked>
                  <label class="form-check-label small" for="modeSkipMa">Skip Duplikat</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="importModeMa" id="modeReplaceMa" value="replace">
                  <label class="form-check-label small" for="modeReplaceMa">Replace / Timpa Data Lama</label>
                </div>
              </div>
            </div>
          </div>

          <div id="previewContainerMa" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small fw-bold text-primary" id="previewCountMa">0 baris siap diimport</span>
              <span class="small text-muted">Menampilkan maks. 10 baris pertama</span>
            </div>
            <div class="table-responsive" style="max-height:300px; overflow:auto;">
              <table class="table table-bordered table-striped table-sm mb-0" style="font-size:11px;">
                <thead class="table-dark">
                  <tr>
                    <th>No</th>
                    <th>No. Gangguan TM</th>
                    <th>UP3</th>
                    <th>ULP</th>
                    <th>Tgl Catat</th>
                    <th>Tgl Gangguan</th>
                    <th>Tanggal Nyala</th>
                    <th>Status</th>
                    <th>Durasi</th>
                    <th>Jml Plgn</th>
                    <th>Weather</th>
                  </tr>
                </thead>
                <tbody id="previewBodyMa"></tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="button" id="btnConfirmImportMa" class="btn btn-success btn-sm px-4 fw-semibold" disabled>
            <i class="fa fa-upload me-1"></i> Proses Import
          </button>
        </div>
      </div>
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

  (function bindAutoDuration() {
    const ggnEl = document.getElementById('add_tgl_gangguan');
    const nyalaEl = document.getElementById('add_tanggal_nyala');
    const durasiEl = document.getElementById('add_durasi');

    function recalc() {
      if (!ggnEl.value || !nyalaEl.value) return;
      const t1 = new Date(ggnEl.value);
      const t2 = new Date(nyalaEl.value);
      if (!isNaN(t1.getTime()) && !isNaN(t2.getTime()) && t2 >= t1) {
        durasiEl.value = formatDurationDaysHMS(t2.getTime() - t1.getTime());
      }
    }

    if (ggnEl) ggnEl.addEventListener('change', recalc);
    if (nyalaEl) nyalaEl.addEventListener('change', recalc);
  })();

  // ===== IMPORT EXCEL MONITORING ALL APKT =====
  let maWorkbook = null;
  let maParsedRows = [];

  function downloadTemplateMaExcel() {
    const headers = [
      'No', 'No. Gangguan TM', 'Prioritas',
      'Unit Pelaksana Pelayanan Pelanggan', 'Unit Layanan Pelanggan',
      'Perkiraan Area Padam', 'Estimasi Padam', 'Titik Gangguan',
      'No. Tiang', 'Nama Aset', 'Tgl Catat', 'Tgl Gangguan',
      'Tanggal Nyala', 'Status', 'Durasi', 'Jml Plgn',
      'Jml X Plgn Padam', 'Jml Plgn Termarking', 'Ampere', 'Weather'
    ];
    const sample = [
      1, 'J5126113000105', '', 'UP3 PONOROGO', 'ULP PONOROGO',
      '', '', 'TR515400119', '', 'TRAFO.1 GD TA0173',
      '30/11/2026 17:46:02', '30/11/2026 17:38:32', '30/11/2026 19:21:43',
      'SELESAI', '0 - 01:43:11', 12547, '21539.017', '', '', 'Hujan'
    ];
    const ws = XLSX.utils.aoa_to_sheet([headers, sample]);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Monitoring ALL APKT');
    XLSX.writeFile(wb, 'Template_Monitoring_ALL_APKT.xlsx');
  }

  function normHeaderKey(h) {
    return String(h || '').toLowerCase().replace(/[^a-z0-9]/g, '');
  }

  function parseMaSheet(sheetName) {
    maParsedRows = [];
    const ws = maWorkbook.Sheets[sheetName];
    if (!ws) return;
    const rawRows = XLSX.utils.sheet_to_json(ws, { header: 1, raw: false, defval: '' });
    if (rawRows.length < 2) {
      renderMaPreview();
      return;
    }

    const headerRow = rawRows[0].map(normHeaderKey);
    const findCol = (candidates, fallbackIdx) => {
      for (const c of candidates) {
        const idx = headerRow.findIndex(h => h === c || h.includes(c));
        if (idx !== -1) return idx;
      }
      return fallbackIdx;
    };

    const col = {
      no_gangguan_tm: findCol(['nogangguantm', 'nolapor'], 1),
      prioritas: findCol(['prioritas'], 2),
      up3: findCol(['unitpelaksanapelayananpelanggan', 'up3'], 3),
      ulp: findCol(['unitlayananpelanggan', 'ulp', 'posko'], 4),
      perkiraan_area_padam: findCol(['perkiraanareapadam'], 5),
      estimasi_padam: findCol(['estimasipadam'], 6),
      titik_gangguan: findCol(['titikgangguan'], 7),
      no_tiang: findCol(['notiang'], 8),
      nama_aset: findCol(['namaaset'], 9),
      tgl_catat: findCol(['tglcatat', 'tanggallapor'], 10),
      tgl_gangguan: findCol(['tglgangguan', 'tanggalpadam'], 11),
      tanggal_nyala: findCol(['tanggalnyala', 'tglnyala'], 12),
      status: findCol(['status'], 13),
      durasi: findCol(['durasi'], 14),
      jml_plgn: findCol(['jmlplgn'], 15),
      jml_x_plgn_padam: findCol(['jmlxplgnpadam'], 16),
      jml_plgn_termarking: findCol(['jmlplgntermarking'], 17),
      ampere: findCol(['ampere'], 18),
      weather: findCol(['weather', 'cuaca'], 19)
    };

    const getVal = (row, idx) => (idx >= 0 && row[idx] !== undefined && row[idx] !== null) ? String(row[idx]).trim() : '';

    for (let i = 1; i < rawRows.length; i++) {
      const r = rawRows[i];
      if (!r || !r.length) continue;
      const noGgn = getVal(r, col.no_gangguan_tm);
      const tglGgn = getVal(r, col.tgl_gangguan);
      const tglCatat = getVal(r, col.tgl_catat);
      if (!noGgn || (!tglGgn && !tglCatat)) continue;

      maParsedRows.push({
        no_gangguan_tm: noGgn,
        prioritas: getVal(r, col.prioritas),
        up3: getVal(r, col.up3),
        ulp: getVal(r, col.ulp),
        perkiraan_area_padam: getVal(r, col.perkiraan_area_padam),
        estimasi_padam: getVal(r, col.estimasi_padam),
        titik_gangguan: getVal(r, col.titik_gangguan),
        no_tiang: getVal(r, col.no_tiang),
        nama_aset: getVal(r, col.nama_aset),
        tgl_catat: tglCatat,
        tgl_gangguan: tglGgn,
        tanggal_nyala: getVal(r, col.tanggal_nyala),
        status: getVal(r, col.status),
        durasi: getVal(r, col.durasi),
        jml_plgn: getVal(r, col.jml_plgn),
        jml_x_plgn_padam: getVal(r, col.jml_x_plgn_padam),
        jml_plgn_termarking: getVal(r, col.jml_plgn_termarking),
        ampere: getVal(r, col.ampere),
        weather: getVal(r, col.weather)
      });
    }
    renderMaPreview();
  }

  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function renderMaPreview() {
    const container = document.getElementById('previewContainerMa');
    const body = document.getElementById('previewBodyMa');
    const countEl = document.getElementById('previewCountMa');
    const btn = document.getElementById('btnConfirmImportMa');

    container.style.display = 'block';
    countEl.textContent = maParsedRows.length + ' baris valid siap diimport';
    btn.disabled = maParsedRows.length === 0;

    if (maParsedRows.length === 0) {
      body.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-3">Tidak ada baris valid ditemukan pada sheet ini.</td></tr>';
      return;
    }

    body.innerHTML = maParsedRows.slice(0, 10).map((r, i) => `
      <tr>
        <td class="text-center">${i + 1}</td>
        <td><b>${escHtml(r.no_gangguan_tm)}</b></td>
        <td>${escHtml(r.up3)}</td>
        <td>${escHtml(r.ulp)}</td>
        <td>${escHtml(r.tgl_catat)}</td>
        <td>${escHtml(r.tgl_gangguan)}</td>
        <td>${escHtml(r.tanggal_nyala)}</td>
        <td>${escHtml(r.status)}</td>
        <td>${escHtml(r.durasi)}</td>
        <td>${escHtml(r.jml_plgn)}</td>
        <td>${escHtml(r.weather)}</td>
      </tr>
    `).join('');
  }

  document.getElementById('excelFileMa').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(evt) {
      try {
        maWorkbook = XLSX.read(new Uint8Array(evt.target.result), { type: 'array' });
        const sel = document.getElementById('excelSheetMa');
        sel.innerHTML = '';
        maWorkbook.SheetNames.forEach(name => {
          const opt = document.createElement('option');
          opt.value = name;
          opt.textContent = name;
          sel.appendChild(opt);
        });
        sel.disabled = false;
        const preferred = maWorkbook.SheetNames.find(n => /monitoring\s*all/i.test(n)) || maWorkbook.SheetNames[0];
        sel.value = preferred;
        parseMaSheet(preferred);
      } catch (err) {
        Swal.fire('Gagal Membaca File', 'Pastikan file berformat Excel (.xlsx / .xls) yang valid.', 'error');
      }
    };
    reader.readAsArrayBuffer(file);
  });

  document.getElementById('excelSheetMa').addEventListener('change', function() {
    if (maWorkbook && this.value) parseMaSheet(this.value);
  });

  document.getElementById('btnConfirmImportMa').addEventListener('click', async function() {
    if (maParsedRows.length === 0) return;
    const mode = document.querySelector('input[name="importModeMa"]:checked').value;
    const btn = this;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Mengimport...';

    try {
      const res = await fetch('proses_monitoring_all.php?action=import_excel', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mode: mode, rows: maParsedRows })
      });
      const json = await res.json();
      if (json.success) {
        Swal.fire({
          icon: 'success',
          title: 'Import Berhasil!',
          html: `<b>${json.inserted}</b> data ditambah, <b>${json.updated}</b> diperbarui, <b>${json.skipped}</b> dilewati` + (json.failed ? `, <b>${json.failed}</b> gagal` : '') + '.',
          confirmButtonColor: '#242c6d'
        }).then(() => window.location.reload());
      } else {
        Swal.fire('Gagal Import', json.message || 'Terjadi kesalahan saat import.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-upload me-1"></i> Proses Import';
      }
    } catch (err) {
      Swal.fire('Error', 'Gagal mengirim data ke server: ' + err.message, 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-upload me-1"></i> Proses Import';
    }
  });
</script>
</body>
</html>
