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

// Daftar penyulang resmi dari master kodepenyulang (47 penyulang)
$penyulang_list = [];
$qp = @mysql_query("SELECT DISTINCT UPPER(TRIM(uraianpenyul)) AS p_val FROM kodepenyulang WHERE uraianpenyul != '' ORDER BY p_val ASC");
if ($qp) {
    while ($rp = mysql_fetch_assoc($qp)) {
        if (!in_array($rp['p_val'], $penyulang_list, true)) $penyulang_list[] = $rp['p_val'];
    }
}
sort($penyulang_list);

// Daftar keterangan standar Excel
$ket_list = ['MATCH', 'TIDAK MATCH'];
$switching_list = ['CO Trafo', 'CO Jaringan'];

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
      font-size: 11px;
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
  </style>
</head>
<body>

<datalist id="listUp3">
  <?php foreach ($up3_list as $u): ?><option value="<?php echo htmlspecialchars($u); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listUlp">
  <?php foreach ($ulp_list as $u): ?><option value="<?php echo htmlspecialchars($u); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listPenyulang">
  <?php foreach ($penyulang_list as $p): ?><option value="<?php echo htmlspecialchars($p); ?>"></option><?php endforeach; ?>
</datalist>
<datalist id="listStatusKodeJ">
  <option value="BELUM ADA KODE J"></option>
</datalist>
<datalist id="listKeterangan">
  <?php foreach ($ket_list as $k): ?><option value="<?php echo htmlspecialchars($k); ?>"></option><?php endforeach; ?>
</datalist>

<div id="content-wrapper">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h4 class="page-title">Insert FCO (Input Manual)</h4>
      <span class="text-secondary small fw-semibold">Format input sama persis dengan sheet Excel <b>jurnal FCO</b></span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <button type="button" class="btn btn-success btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#importExcelFcoModal">
        <i class="fa fa-file-excel me-1"></i> Import Excel
      </button>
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
      <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-plus-circle me-2"></i>Form Input Manual Jurnal FCO</h6>
      <span class="badge bg-light text-dark border">Kolom bertanda <span class="text-danger">(hrs terisi)</span> wajib diisi</span>
    </div>
    <div class="card-body">
      <form id="formTambahFco" action="proses_fco.php" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="redirect" value="insertfco.php">

        <!-- Baris 1: Kode J APKT, TANGGAL, UP3, ULP, PENYULANG -->
        <div class="row g-2 mb-3">
          <div class="col-md-3 col-sm-6">
            <label for="add_kode_j_apkt" class="form-label form-label-fco">Kode J APKT</label>
            <input type="text" id="add_kode_j_apkt" name="kode_j_apkt" class="form-control form-control-sm" placeholder="Contoh: J5126010200026">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_tanggal" class="form-label form-label-fco">TANGGAL <span class="req-hint">(hrs terisi) *</span></label>
            <input type="date" id="add_tanggal" name="tanggal" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_up3" class="form-label form-label-fco">UP3 <span class="req-hint">(hrs terisi) *</span></label>
            <input type="text" id="add_up3" name="up3" list="listUp3" class="form-control form-control-sm" value="PNG" placeholder="Contoh: PNG" required>
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_ulp" class="form-label form-label-fco">ULP <span class="req-hint">(hrs terisi) *</span></label>
            <select id="add_ulp" name="ulp" class="form-select form-select-sm" required>
              <option value="">-- Pilih ULP --</option>
              <?php foreach ($ulp_list as $u): ?>
                <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_penyulang" class="form-label form-label-fco">PENYULANG <span class="req-hint">(hrs terisi) *</span></label>
            <select id="add_penyulang" name="penyulang" class="form-select form-select-sm" required>
              <option value="">-- Pilih Penyulang --</option>
              <?php foreach ($penyulang_list as $p): ?>
                <option value="<?php echo htmlspecialchars($p); ?>"><?php echo htmlspecialchars($p); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Baris 2: FCO (BRANCH/ TRAFO), JAM GANGGUAN, JAM NORMAL, LAMA GGUAN, SWITCHING -->
        <div class="row g-2 mb-3">
          <div class="col-md-4 col-sm-6">
            <label for="add_fco_branch_trafo" class="form-label form-label-fco">FCO (BRANCH/ TRAFO)</label>
            <input type="text" id="add_fco_branch_trafo" name="fco_branch_trafo" class="form-control form-control-sm" placeholder="Contoh: TA333 / TD116 fco putus (opsional)">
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
            <label for="add_switching" class="form-label form-label-fco">SWITCHING (CO)</label>
            <select id="add_switching" name="switching" class="form-select form-select-sm">
              <?php foreach ($switching_list as $sw): ?>
                <option value="<?php echo htmlspecialchars($sw); ?>"><?php echo htmlspecialchars($sw); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Baris 3: KODE J APKT/ BELUM ADA KODE J, JUMLAH PELANGGAN, KETERANGAN PENYEBAB, TANGGAL ENTRY KODE J, KETERANGAN -->
        <div class="row g-2 mb-3">
          <div class="col-md-3 col-sm-6">
            <label for="add_status_kode_j" class="form-label form-label-fco">KODE J APKT/ BELUM ADA KODE J</label>
            <input type="text" id="add_status_kode_j" name="status_kode_j" list="listStatusKodeJ" class="form-control form-control-sm" placeholder="Kode J / BELUM ADA KODE J">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_jumlah_pelanggan" class="form-label form-label-fco">JUMLAH PELANGGAN</label>
            <input type="number" min="0" id="add_jumlah_pelanggan" name="jumlah_pelanggan" class="form-control form-control-sm" placeholder="0">
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="add_keterangan_penyebab" class="form-label form-label-fco">KETERANGAN PENYEBAB</label>
            <input type="text" id="add_keterangan_penyebab" name="keterangan_penyebab" class="form-control form-control-sm" placeholder="Contoh: FCO PUTUS">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_tanggal_entry_kode_j" class="form-label form-label-fco">TANGGAL ENTRY KODE J</label>
            <input type="text" id="add_tanggal_entry_kode_j" name="tanggal_entry_kode_j" class="form-control form-control-sm" placeholder="dd/mm/yyyy">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="add_keterangan" class="form-label form-label-fco">KETERANGAN</label>
            <input type="text" id="add_keterangan" name="keterangan" list="listKeterangan" class="form-control form-control-sm" placeholder="MATCH / TIDAK MATCH">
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
  <!-- Modal Import Excel Jurnal FCO -->
  <div class="modal fade" id="importExcelFcoModal" tabindex="-1" aria-labelledby="importExcelFcoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <div class="modal-header text-white" style="background-color:#242c6d;">
          <h5 class="modal-title fs-6 fw-bold" id="importExcelFcoModalLabel">
            <i class="fa fa-file-excel me-2"></i>Import Excel - Jurnal FCO
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info py-2 px-3 small mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <strong>Petunjuk:</strong> Pilih file Excel (<code>.xlsx</code> / <code>.xls</code>) dengan format sheet <b>jurnal FCO</b>. Sheet akan otomatis terpilih jika tersedia.
            </div>
            <button type="button" onclick="downloadTemplateFcoExcel()" class="btn btn-sm btn-outline-primary">
              <i class="fa fa-download me-1"></i> Unduh Template Excel
            </button>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <label for="excelFileFco" class="form-label form-label-fco">Pilih File Excel (.xlsx, .xls)</label>
              <input type="file" id="excelFileFco" class="form-control form-control-sm" accept=".xlsx,.xls">
            </div>
            <div class="col-md-3">
              <label for="excelSheetFco" class="form-label form-label-fco">Pilih Sheet</label>
              <select id="excelSheetFco" class="form-select form-select-sm" disabled>
                <option value="">-- Upload file dulu --</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-fco">Mode Import Duplikat (Kode J APKT)</label>
              <div class="d-flex gap-3 mt-1">
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="importModeFco" id="modeSkipFco" value="skip" checked>
                  <label class="form-check-label small" for="modeSkipFco">Skip Duplikat</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="importModeFco" id="modeReplaceFco" value="replace">
                  <label class="form-check-label small" for="modeReplaceFco">Replace / Timpa Data Lama</label>
                </div>
              </div>
            </div>
          </div>

          <div id="previewContainerFco" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small fw-bold text-primary" id="previewCountFco">0 baris siap diimport</span>
              <span class="small text-muted">Menampilkan maks. 10 baris pertama</span>
            </div>
            <div class="table-responsive" style="max-height:300px; overflow:auto;">
              <table class="table table-bordered table-striped table-sm mb-0" style="font-size:11px;">
                <thead class="table-dark">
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
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="button" id="btnConfirmImportFco" class="btn btn-success btn-sm px-4 fw-semibold" disabled>
            <i class="fa fa-upload me-1"></i> Proses Import
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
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
    // Pastikan kolom keterangan tidak tertukar dengan keterangan_penyebab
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
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Mengimport...';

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
