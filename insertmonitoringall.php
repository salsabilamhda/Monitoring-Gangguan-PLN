<?php
require_once __DIR__ . '/proses_monitoring_all.php';
require_admin_page();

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <title>Insert Monitoring ALL APKT</title>

  <link rel="shortcut icon" href="assets/images/favicon.ico">
  <link href="assets/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="assets/css/icons.css" rel="stylesheet" type="text/css">
  <link href="assets/css/style.css" rel="stylesheet" type="text/css">
  <style>
    body {
      padding: 10px 15px 80px 15px !important;
      background-color: #f4f6f9 !important;
      overflow-y: auto !important;
      overflow-x: auto !important;
      -webkit-overflow-scrolling: touch;
    }
    .card {
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      border: none;
      max-width: 100%;
    }
    .sub-title {
      font-size: 13.5px;
      font-weight: 600;
      color: #444d58;
      margin-bottom: 8px;
    }
    .form-control {
      border-color: #e2e8f0;
      border-radius: 5px;
      font-size: 13.5px;
      height: calc(2.35rem + 2px);
    }
    textarea.form-control {
      height: auto;
    }
    .form-control:focus {
      border-color: #242c6d;
      box-shadow: 0 0 0 0.15rem rgba(36, 44, 109, 0.12);
    }
    #importExcelModal {
      bottom: 70px !important;
    }
    #importExcelModal .modal-content {
      max-height: calc(100vh - 200px);
      display: flex;
      flex-direction: column;
    }
    #importExcelModal .modal-body {
      overflow-y: auto;
      flex: 1 1 auto;
    }
  </style>
  <script src="assets/js/sweetalert2.all.min.js"></script>
</head>
<body class="fixed-left">

<datalist id="listPrioritas">
  <?php foreach ($prioritas_list as $p): ?><option value="<?php echo htmlspecialchars($p); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listUp3">
  <?php foreach ($up3_list as $u): ?><option value="<?php echo htmlspecialchars($u); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listWeather">
  <?php foreach ($weather_list as $w): ?><option value="<?php echo htmlspecialchars($w); ?>"></option><?php endforeach; ?>
</datalist>

<div id="content-wrapper">
  <div class="d-flex justify-content-between align-items-center mb-3 mt-2 flex-wrap">
    <h4 class="page-title mb-0">Insert Monitoring ALL APKT</h4>
    <div class="d-flex align-items-center">
      <a href="rekap_monitoring_all.php" class="btn btn-outline-primary mr-2">
        <i class="mdi mdi-format-list-bulleted mr-1"></i> Lihat Rekap Monitoring All
      </a>
      <button type="button" class="btn btn-success" data-toggle="modal" data-target="#importExcelModal">
        <i class="mdi mdi-file-excel mr-1"></i> Import Excel
      </button>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?php echo htmlspecialchars($error); ?>
      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
      </button>
    </div>
  <?php endif; ?>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?php echo htmlspecialchars($success); ?>
      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
      </button>
    </div>
  <?php endif; ?>

  <!-- Form Input Manual -->
  <form id="formTambahMa" action="proses_monitoring_all.php" method="POST">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="redirect" value="insertmonitoringall.php">
    <div class="card">
      <div class="card-body p-4">
        <div class="row">
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title"><b>No. Gangguan TM</b> <span class="text-danger">*</span></h6>
            <input type="text" id="add_no_gangguan_tm" name="no_gangguan_tm" class="form-control" placeholder="Contoh: J5126113000105" required>
          </div>
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Prioritas</h6>
            <input type="text" id="add_prioritas" name="prioritas" list="listPrioritas" class="form-control" placeholder="Normal / Urgent / Hard Complaint">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Unit Pelaksana Pelayanan Pelanggan</h6>
            <input type="text" id="add_up3" name="up3" list="listUp3" class="form-control" value="UP3 PONOROGO" placeholder="Contoh: UP3 PONOROGO">
          </div>
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Unit Layanan Pelanggan</h6>
            <select id="add_ulp" name="ulp" class="form-control custom-select">
              <option value="">-- Pilih ULP --</option>
              <?php foreach ($ulp_list as $u): ?>
                <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Perkiraan Area Padam</h6>
            <input type="text" id="add_perkiraan_area_padam" name="perkiraan_area_padam" class="form-control" placeholder="Contoh: GD01.63146646">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Estimasi Padam</h6>
            <input type="text" id="add_estimasi_padam" name="estimasi_padam" class="form-control" placeholder="Estimasi Padam">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">No. Tiang</h6>
            <input type="text" id="add_no_tiang" name="no_tiang" class="form-control" placeholder="No. Tiang">
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Tgl Catat</h6>
            <input type="datetime-local" step="1" id="add_tgl_catat" name="tgl_catat" class="form-control" value="<?php echo date('Y-m-d\TH:i:s'); ?>">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Tgl Gangguan <span class="text-danger">*</span></h6>
            <input type="datetime-local" step="1" id="add_tgl_gangguan" name="tgl_gangguan" class="form-control" value="<?php echo date('Y-m-d\TH:i:s'); ?>" required>
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Tanggal Nyala</h6>
            <input type="datetime-local" step="1" id="add_tanggal_nyala" name="tanggal_nyala" class="form-control">
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Status</h6>
            <select id="add_status" name="status" class="form-control custom-select">
              <?php foreach ($status_list as $st): ?>
                <option value="<?php echo htmlspecialchars($st); ?>" <?php echo $st === 'SELESAI' ? 'selected' : ''; ?>><?php echo htmlspecialchars($st); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Durasi</h6>
            <input type="text" id="add_durasi" name="durasi" class="form-control" placeholder="Otomatis / 0 - 00:00:00">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Weather</h6>
            <input type="text" id="add_weather" name="weather" list="listWeather" class="form-control" placeholder="Hujan / Cerah / Mendung">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Jml Plgn</h6>
            <input type="number" min="0" id="add_jml_plgn" name="jml_plgn" class="form-control" placeholder="0">
          </div>
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Jml X Plgn Padam</h6>
            <input type="text" id="add_jml_x_plgn_padam" name="jml_x_plgn_padam" class="form-control" placeholder="Contoh: 21539.017">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Jml Plgn Termarking</h6>
            <input type="number" min="0" id="add_jml_plgn_termarking" name="jml_plgn_termarking" class="form-control" placeholder="0">
          </div>
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Ampere</h6>
            <input type="text" id="add_ampere" name="ampere" class="form-control" placeholder="Ampere">
          </div>
        </div>

        <div class="row mb-3">
          <div class="col-md-6 col-12 mb-3 mb-md-0">
            <h6 class="sub-title"><b>Titik Gangguan</b></h6>
            <textarea id="add_titik_gangguan" name="titik_gangguan" rows="3" class="form-control" placeholder="Contoh: TR515400119;TR515400122;..."></textarea>
          </div>
          <div class="col-md-6 col-12">
            <h6 class="sub-title"><b>Nama Aset</b></h6>
            <textarea id="add_nama_aset" name="nama_aset" rows="3" class="form-control" placeholder="Contoh: TRAFO.1 GD TA0173;TRAFO.1 GD TA0215;..."></textarea>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-2">Simpan Data Monitoring All</button>
      </div>
    </div>
  </form>

  <!-- Modal Import Excel Monitoring ALL APKT -->
  <div class="modal fade" id="importExcelModal" tabindex="-1" role="dialog" aria-labelledby="importExcelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
      <div class="modal-content">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title text-white" id="importExcelModalLabel">
            <i class="mdi mdi-file-excel mr-1"></i> Import Excel - Monitoring ALL APKT
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info">
            <strong>Petunjuk:</strong> Pilih file Excel (<code>.xlsx</code> / <code>.xls</code>) dengan format sheet <b>Monitoring ALL APKT</b>. Sheet akan otomatis terpilih jika tersedia.
            <br>
            <button type="button" onclick="downloadTemplateMaExcel()" class="btn btn-sm btn-outline-primary mt-2">
              <i class="mdi mdi-download mr-1"></i> Unduh Template Excel
            </button>
          </div>

          <div class="row mb-3">
            <div class="col-md-5 col-12 mb-2 mb-md-0">
              <label for="excelFileMa" class="font-weight-bold">Pilih File Excel (.xlsx, .xls)</label>
              <input type="file" id="excelFileMa" class="form-control-file" accept=".xlsx,.xls">
            </div>
            <div class="col-md-3 col-12 mb-2 mb-md-0">
              <label for="excelSheetMa" class="font-weight-bold">Pilih Sheet</label>
              <select id="excelSheetMa" class="form-control custom-select" disabled>
                <option value="">-- Upload file dulu --</option>
              </select>
            </div>
            <div class="col-md-4 col-12">
              <label class="font-weight-bold d-block">Mode Import Duplikat (No. Gangguan TM)</label>
              <div class="custom-control custom-radio custom-control-inline mt-1">
                <input class="custom-control-input" type="radio" name="importModeMa" id="modeSkipMa" value="skip" checked>
                <label class="custom-control-label" for="modeSkipMa">Skip Duplikat</label>
              </div>
              <div class="custom-control custom-radio custom-control-inline mt-1">
                <input class="custom-control-input" type="radio" name="importModeMa" id="modeReplaceMa" value="replace">
                <label class="custom-control-label" for="modeReplaceMa">Replace / Timpa Data Lama</label>
              </div>
            </div>
          </div>

          <div id="previewContainerMa" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small font-weight-bold text-primary" id="previewCountMa">0 baris siap diimport</span>
              <span class="small text-muted">Menampilkan maks. 10 baris pertama</span>
            </div>
            <div class="table-responsive" style="max-height:300px; overflow:auto;">
              <table class="table table-bordered table-striped table-sm mb-0" style="font-size:11px;">
                <thead class="thead-dark">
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
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="button" id="btnConfirmImportMa" class="btn btn-success" disabled>
            <i class="mdi mdi-upload mr-1"></i> Proses Import
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/popper.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/xlsx.full.min.js"></script>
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
    btn.innerHTML = '<i class="mdi mdi-loading mdi-spin mr-1"></i> Mengimport...';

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
        btn.innerHTML = '<i class="mdi mdi-upload mr-1"></i> Proses Import';
      }
    } catch (err) {
      Swal.fire('Error', 'Gagal mengirim data ke server: ' + err.message, 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="mdi mdi-upload mr-1"></i> Proses Import';
    }
  });
</script>
</body>
</html>
