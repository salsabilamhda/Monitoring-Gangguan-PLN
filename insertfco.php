<?php
require_once __DIR__ . '/proses_fco.php';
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

// Daftar saran UP3
$up3_list = ['PNG', 'UP3 PONOROGO'];
$qu_up3 = @mysql_query("SELECT DISTINCT up3 FROM data_fco WHERE up3 != '' ORDER BY up3 ASC");
if ($qu_up3) {
    while ($r = mysql_fetch_assoc($qu_up3)) {
        if (!in_array($r['up3'], $up3_list, true)) $up3_list[] = $r['up3'];
    }
}

// Daftar saran ULP (dinormalisasi uppercase unik)
$ulp_list = ['PONOROGO', 'TRENGGALEK', 'PACITAN', 'BALONG'];
$qu_ulp = @mysql_query("SELECT DISTINCT UPPER(TRIM(ulp)) AS ulp_val FROM data_fco WHERE ulp != '' ORDER BY ulp_val ASC");
if ($qu_ulp) {
    while ($r = mysql_fetch_assoc($qu_ulp)) {
        if (!in_array($r['ulp_val'], $ulp_list, true)) $ulp_list[] = $r['ulp_val'];
    }
}

// Daftar penyulang resmi dari master kodepenyulang
$penyulang_list = [];
$qp = @mysql_query("SELECT DISTINCT UPPER(TRIM(uraianpenyul)) AS p_val FROM kodepenyulang WHERE uraianpenyul != '' ORDER BY p_val ASC");
if ($qp) {
    while ($rp = mysql_fetch_assoc($qp)) {
        if (!in_array($rp['p_val'], $penyulang_list, true)) $penyulang_list[] = $rp['p_val'];
    }
}
sort($penyulang_list);

// Daftar keterangan & switching standar
$ket_list = ['MATCH', 'TIDAK MATCH'];
$switching_list = ['CO Trafo', 'CO Jaringan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <title>Insert FCO - Input Manual</title>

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
    .form-control:focus {
      border-color: #242c6d;
      box-shadow: 0 0 0 0.15rem rgba(36, 44, 109, 0.12);
    }
    #importExcelFcoModal {
      bottom: 70px !important;
    }
    #importExcelFcoModal .modal-content {
      max-height: calc(100vh - 200px);
      display: flex;
      flex-direction: column;
    }
    #importExcelFcoModal .modal-body {
      overflow-y: auto;
      flex: 1 1 auto;
    }
  </style>
  <script src="assets/js/sweetalert2.all.min.js"></script>
</head>
<body class="fixed-left">

<datalist id="listUp3">
  <?php foreach ($up3_list as $u): ?><option value="<?php echo htmlspecialchars($u); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listStatusKodeJ">
  <option value="BELUM ADA KODE J"></option>
</datalist>
<datalist id="listKeterangan">
  <?php foreach ($ket_list as $k): ?><option value="<?php echo htmlspecialchars($k); ?>"></option><?php endforeach; ?>
</datalist>

<div id="content-wrapper">
  <div class="d-flex justify-content-between align-items-center mb-3 mt-2 flex-wrap">
    <h4 class="page-title mb-0">Insert FCO</h4>
    <div class="d-flex align-items-center">
      <a href="rekap_fco.php" class="btn btn-outline-primary mr-2">
        <i class="mdi mdi-format-list-bulleted mr-1"></i> Lihat Rekap FCO
      </a>
      <button type="button" class="btn btn-success" data-toggle="modal" data-target="#importExcelFcoModal">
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

  <!-- Form Insert Data Manual -->
  <form id="formTambahFco" action="proses_fco.php" method="POST">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="redirect" value="insertfco.php">
    <div class="card">
      <div class="card-body p-4">
        <div class="row">
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title"><b>Kode J APKT</b></h6>
            <input type="text" id="add_kode_j_apkt" name="kode_j_apkt" class="form-control" placeholder="Contoh: J5126010200026">
          </div>
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Tanggal <span class="text-danger font-weight-normal small">(hrs terisi) *</span></h6>
            <input type="date" id="add_tanggal" name="tanggal" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">UP3 <span class="text-danger font-weight-normal small">(hrs terisi) *</span></h6>
            <input type="text" id="add_up3" name="up3" list="listUp3" class="form-control" value="PNG" placeholder="Contoh: PNG" required>
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">ULP <span class="text-danger font-weight-normal small">(hrs terisi) *</span></h6>
            <select id="add_ulp" name="ulp" class="form-control custom-select" required>
              <option value="">-- Pilih ULP --</option>
              <?php foreach ($ulp_list as $u): ?>
                <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Penyulang <span class="text-danger font-weight-normal small">(hrs terisi) *</span></h6>
            <select id="add_penyulang" name="penyulang" class="form-control custom-select" required>
              <option value="">-- Pilih Penyulang --</option>
              <?php foreach ($penyulang_list as $p): ?>
                <option value="<?php echo htmlspecialchars($p); ?>"><?php echo htmlspecialchars($p); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">FCO (Branch / Trafo)</h6>
            <input type="text" id="add_fco_branch_trafo" name="fco_branch_trafo" class="form-control" placeholder="Contoh: TA333 / TD116 fco putus (opsional)">
          </div>
          <div class="col-md-6 col-12 mb-3">
            <h6 class="sub-title">Switching (CO)</h6>
            <select id="add_switching" name="switching" class="form-control custom-select">
              <?php foreach ($switching_list as $sw): ?>
                <option value="<?php echo htmlspecialchars($sw); ?>"><?php echo htmlspecialchars($sw); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Jam Gangguan</h6>
            <input type="time" step="1" id="add_jam_gangguan" name="jam_gangguan" class="form-control">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Jam Normal</h6>
            <input type="time" step="1" id="add_jam_normal" name="jam_normal" class="form-control">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Lama Gguan</h6>
            <input type="text" id="add_lama_gguan" name="lama_gguan" class="form-control" placeholder="Otomatis / HH:MM:SS">
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Kode J APKT / Belum Ada Kode J</h6>
            <input type="text" id="add_status_kode_j" name="status_kode_j" list="listStatusKodeJ" class="form-control" placeholder="Kode J / BELUM ADA KODE J">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Jumlah Pelanggan</h6>
            <input type="number" min="0" id="add_jumlah_pelanggan" name="jumlah_pelanggan" class="form-control" placeholder="0">
          </div>
          <div class="col-md-4 col-12 mb-3">
            <h6 class="sub-title">Tanggal Entry Kode J</h6>
            <input type="text" id="add_tanggal_entry_kode_j" name="tanggal_entry_kode_j" class="form-control" placeholder="dd/mm/yyyy">
          </div>
        </div>

        <div class="row mb-3">
          <div class="col-md-6 col-12 mb-3 mb-md-0">
            <h6 class="sub-title">Keterangan Penyebab</h6>
            <input type="text" id="add_keterangan_penyebab" name="keterangan_penyebab" class="form-control" placeholder="Contoh: FCO PUTUS">
          </div>
          <div class="col-md-6 col-12">
            <h6 class="sub-title">Keterangan</h6>
            <input type="text" id="add_keterangan" name="keterangan" list="listKeterangan" class="form-control" placeholder="MATCH / TIDAK MATCH">
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-2">Simpan Data FCO</button>
      </div>
    </div>
  </form>

  <!-- Modal Import Excel Jurnal FCO -->
  <div class="modal fade" id="importExcelFcoModal" tabindex="-1" role="dialog" aria-labelledby="importExcelFcoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
      <div class="modal-content">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title text-white" id="importExcelFcoModalLabel">
            <i class="mdi mdi-file-excel mr-1"></i> Import Excel - Jurnal FCO
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info">
            <strong>Petunjuk:</strong> Pilih file Excel (<code>.xlsx</code> / <code>.xls</code>) dengan format sheet <b>jurnal FCO</b>. Sheet akan otomatis terpilih jika tersedia.
            <br>
            <button type="button" onclick="downloadTemplateFcoExcel()" class="btn btn-sm btn-outline-primary mt-2">
              <i class="mdi mdi-download mr-1"></i> Unduh Template Excel
            </button>
          </div>

          <div class="row mb-3">
            <div class="col-md-5 col-12 mb-2 mb-md-0">
              <label for="excelFileFco" class="font-weight-bold">Pilih File Excel (.xlsx, .xls)</label>
              <input type="file" id="excelFileFco" class="form-control-file" accept=".xlsx,.xls">
            </div>
            <div class="col-md-3 col-12 mb-2 mb-md-0">
              <label for="excelSheetFco" class="font-weight-bold">Pilih Sheet</label>
              <select id="excelSheetFco" class="form-control custom-select" disabled>
                <option value="">-- Upload file dulu --</option>
              </select>
            </div>
            <div class="col-md-4 col-12">
              <label class="font-weight-bold d-block">Mode Import Duplikat (Kode J APKT)</label>
              <div class="custom-control custom-radio custom-control-inline mt-1">
                <input class="custom-control-input" type="radio" name="importModeFco" id="modeSkipFco" value="skip" checked>
                <label class="custom-control-label" for="modeSkipFco">Skip Duplikat</label>
              </div>
              <div class="custom-control custom-radio custom-control-inline mt-1">
                <input class="custom-control-input" type="radio" name="importModeFco" id="modeReplaceFco" value="replace">
                <label class="custom-control-label" for="modeReplaceFco">Replace / Timpa Data Lama</label>
              </div>
            </div>
          </div>

          <div id="previewContainerFco" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small font-weight-bold text-primary" id="previewCountFco">0 baris siap diimport</span>
              <span class="small text-muted">Menampilkan maks. 10 baris pertama</span>
            </div>
            <div class="table-responsive" style="max-height:300px; overflow:auto;">
              <table class="table table-bordered table-striped table-sm mb-0" style="font-size:11px;">
                <thead class="thead-dark">
                  <tr>
                    <th>No</th>
                    <th>Kode J APKT</th>
                    <th>TANGGAL</th>
                    <th>UP3</th>
                    <th>ULP</th>
                    <th>PENYULANG</th>
                    <th>FCO (BRANCH/ TRAFO)</th>
                    <th>JAM GGN</th>
                    <th>JAM NORM</th>
                    <th>LAMA</th>
                    <th>SWITCHING</th>
                  </tr>
                </thead>
                <tbody id="previewBodyFco"></tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="button" id="btnConfirmImportFco" class="btn btn-success" disabled>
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
  function toSeconds(timeStr) {
    if (!timeStr) return null;
    const parts = timeStr.split(':').map(Number);
    if (parts.length < 2 || parts.some(isNaN)) return null;
    return (parts[0] || 0) * 3600 + (parts[1] || 0) * 60 + (parts[2] || 0);
  }

  function formatHMS(totalSec) {
    const pad = n => String(n).padStart(2, '0');
    const h = Math.floor(totalSec / 3600);
    const m = Math.floor((totalSec % 3600) / 60);
    const s = totalSec % 60;
    return pad(h) + ':' + pad(m) + ':' + pad(s);
  }

  (function bindAutoFcoHelpers() {
    const jamGg = document.getElementById('add_jam_gangguan');
    const jamNorm = document.getElementById('add_jam_normal');
    const lamaEl = document.getElementById('add_lama_gguan');
    const kodeEl = document.getElementById('add_kode_j_apkt');
    const statusEl = document.getElementById('add_status_kode_j');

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
        if (val !== '') {
          statusEl.value = val;
        } else {
          statusEl.value = 'BELUM ADA KODE J';
        }
      });
    }
  })();

  // ===== IMPORT EXCEL JURNAL FCO =====
  let fcoWorkbook = null;
  let fcoParsedRows = [];

  function downloadTemplateFcoExcel() {
    const headers = [
      'Kode J APKT', 'TANGGAL (hrs terisi)', 'UP3 (hrs terisi)', 'ULP (hrs terisi)',
      'PENYULANG (hrs terisi)', 'FCO (BRANCH/ TRAFO) (hrs terisi)',
      'JAM GANGGUAN', 'JAM NORMAL', 'LAMA GGUAN',
      'KODE J APKT/ BELUM ADA KODE J', 'JUMLAH PELANGGAN',
      'KETERANGAN PENYEBAB', 'TANGGAL ENTRY KODE J', 'KETERANGAN', 'SWITCHING'
    ];
    const sample = [
      'J5126010200026', '2026-01-02', 'PNG', 'TRENGGALEK',
      'Durenan', 'TD116 fco putus', '12:06', '12:45', '00:39:00',
      'J5126010200026', '', 'FCO PUTUS', '02/01/2026', 'MATCH', 'CO Trafo'
    ];
    const ws = XLSX.utils.aoa_to_sheet([headers, sample]);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'jurnal FCO');
    XLSX.writeFile(wb, 'Template_Jurnal_FCO.xlsx');
  }

  function normFcoHeader(h) {
    return String(h || '').toLowerCase().replace(/[^a-z0-9]/g, '');
  }

  function parseFcoSheet(sheetName) {
    fcoParsedRows = [];
    const ws = fcoWorkbook.Sheets[sheetName];
    if (!ws) return;
    const rawRows = XLSX.utils.sheet_to_json(ws, { header: 1, raw: false, defval: '' });
    if (rawRows.length < 2) {
      renderFcoPreview();
      return;
    }

    const headerRow = rawRows[0].map(normFcoHeader);
    const findCol = (candidates, fallbackIdx) => {
      for (const c of candidates) {
        const idx = headerRow.findIndex(h => h === c || h.includes(c));
        if (idx !== -1) return idx;
      }
      return fallbackIdx;
    };

    const col = {
      kode_j_apkt: findCol(['kodejapkt'], 0),
      tanggal: findCol(['tanggal'], 1),
      up3: findCol(['up3'], 2),
      ulp: findCol(['ulp'], 3),
      penyulang: findCol(['penyulang'], 4),
      fco_branch_trafo: findCol(['fcobranchtrafo', 'fco'], 5),
      jam_gangguan: findCol(['jamgangguan'], 6),
      jam_normal: findCol(['jamnormal'], 7),
      lama_gguan: findCol(['lamagguan', 'lamagangguan'], 8),
      status_kode_j: findCol(['kodejapktbelumadakodej', 'statuskodej'], 9),
      jumlah_pelanggan: findCol(['jumlahpelanggan', 'jmlpelanggan'], 10),
      keterangan_penyebab: findCol(['keteranganpenyebab'], 11),
      tanggal_entry_kode_j: findCol(['tanggalentrykodej', 'tglentrykodej'], 12),
      keterangan: findCol(['keterangan'], 13),
      switching: findCol(['switching'], 14)
    };
    const exactKetIdx = headerRow.findIndex(h => h === 'keterangan');
    if (exactKetIdx !== -1) col.keterangan = exactKetIdx;

    const getVal = (row, idx) => (idx >= 0 && row[idx] !== undefined && row[idx] !== null) ? String(row[idx]).trim() : '';

    for (let i = 1; i < rawRows.length; i++) {
      const r = rawRows[i];
      if (!r || !r.length) continue;
      const tanggal = getVal(r, col.tanggal);
      const up3 = getVal(r, col.up3);
      const ulp = getVal(r, col.ulp);
      const penyulang = getVal(r, col.penyulang);
      const fco = getVal(r, col.fco_branch_trafo);
      if (!tanggal || !up3 || !ulp || !penyulang) continue;

      const sw = getVal(r, col.switching) || (/jaringan|branch/i.test(fco) ? 'CO Jaringan' : 'CO Trafo');
      fcoParsedRows.push({
        kode_j_apkt: getVal(r, col.kode_j_apkt),
        tanggal: tanggal,
        up3: up3,
        ulp: ulp,
        penyulang: penyulang,
        fco_branch_trafo: fco,
        jam_gangguan: getVal(r, col.jam_gangguan),
        jam_normal: getVal(r, col.jam_normal),
        lama_gguan: getVal(r, col.lama_gguan),
        status_kode_j: getVal(r, col.status_kode_j),
        jumlah_pelanggan: getVal(r, col.jumlah_pelanggan),
        keterangan_penyebab: getVal(r, col.keterangan_penyebab),
        tanggal_entry_kode_j: getVal(r, col.tanggal_entry_kode_j),
        keterangan: getVal(r, col.keterangan),
        switching: sw
      });
    }
    renderFcoPreview();
  }

  function escHtmlFco(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function renderFcoPreview() {
    const container = document.getElementById('previewContainerFco');
    const body = document.getElementById('previewBodyFco');
    const countEl = document.getElementById('previewCountFco');
    const btn = document.getElementById('btnConfirmImportFco');

    container.style.display = 'block';
    countEl.textContent = fcoParsedRows.length + ' baris valid siap diimport';
    btn.disabled = fcoParsedRows.length === 0;

    if (fcoParsedRows.length === 0) {
      body.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-3">Tidak ada baris valid ditemukan pada sheet ini.</td></tr>';
      return;
    }

    body.innerHTML = fcoParsedRows.slice(0, 10).map((r, i) => `
      <tr>
        <td class="text-center">${i + 1}</td>
        <td><b>${escHtmlFco(r.kode_j_apkt)}</b></td>
        <td>${escHtmlFco(r.tanggal)}</td>
        <td>${escHtmlFco(r.up3)}</td>
        <td>${escHtmlFco(r.ulp)}</td>
        <td>${escHtmlFco(r.penyulang)}</td>
        <td>${escHtmlFco(r.fco_branch_trafo)}</td>
        <td>${escHtmlFco(r.jam_gangguan)}</td>
        <td>${escHtmlFco(r.jam_normal)}</td>
        <td>${escHtmlFco(r.lama_gguan)}</td>
        <td>${escHtmlFco(r.switching)}</td>
      </tr>
    `).join('');
  }

  document.getElementById('excelFileFco').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(evt) {
      try {
        fcoWorkbook = XLSX.read(new Uint8Array(evt.target.result), { type: 'array' });
        const sel = document.getElementById('excelSheetFco');
        sel.innerHTML = '';
        fcoWorkbook.SheetNames.forEach(name => {
          const opt = document.createElement('option');
          opt.value = name;
          opt.textContent = name;
          sel.appendChild(opt);
        });
        sel.disabled = false;
        const preferred = fcoWorkbook.SheetNames.find(n => /fco/i.test(n)) || fcoWorkbook.SheetNames[0];
        sel.value = preferred;
        parseFcoSheet(preferred);
      } catch (err) {
        Swal.fire('Gagal Membaca File', 'Pastikan file berformat Excel (.xlsx / .xls) yang valid.', 'error');
      }
    };
    reader.readAsArrayBuffer(file);
  });

  document.getElementById('excelSheetFco').addEventListener('change', function() {
    if (fcoWorkbook && this.value) parseFcoSheet(this.value);
  });

  document.getElementById('btnConfirmImportFco').addEventListener('click', async function() {
    if (fcoParsedRows.length === 0) return;
    const mode = document.querySelector('input[name="importModeFco"]:checked').value;
    const btn = this;
    btn.disabled = true;
    btn.innerHTML = '<i class="mdi mdi-loading mdi-spin mr-1"></i> Mengimport...';

    try {
      const res = await fetch('proses_fco.php?action=import_excel', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mode: mode, rows: fcoParsedRows })
      });
      const json = await res.json();
      if (json.success) {
        Swal.fire({
          icon: 'success',
          title: 'Import FCO Berhasil!',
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
