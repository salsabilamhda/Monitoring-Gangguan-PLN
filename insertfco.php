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

// Filter tabel
$filter_up3 = isset($_GET['filter_up3']) ? trim($_GET['filter_up3']) : '';
$filter_status = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';
$search_q = isset($_GET['q']) ? trim($_GET['q']) : '';

$conditions = [];
if ($filter_up3 !== '' && $filter_up3 !== 'ALL') {
    $conditions[] = "up3 = '" . mysql_real_escape_string($filter_up3) . "'";
}
if ($filter_status === 'ADA') {
    $conditions[] = "(COALESCE(kode_j_apkt, '') != '' AND UPPER(COALESCE(status_kode_j, '')) NOT LIKE '%BELUM%')";
} elseif ($filter_status === 'BELUM') {
    $conditions[] = "(COALESCE(kode_j_apkt, '') = '' OR UPPER(COALESCE(status_kode_j, '')) LIKE '%BELUM%')";
}
if ($search_q !== '') {
    $sq = mysql_real_escape_string($search_q);
    $conditions[] = "(kode_j_apkt LIKE '%$sq%' OR up3 LIKE '%$sq%' OR penyulang LIKE '%$sq%' OR fco_branch_trafo LIKE '%$sq%' OR keterangan_penyebab LIKE '%$sq%' OR keterangan LIKE '%$sq%')";
}

$where_clause = count($conditions) > 0 ? ('WHERE ' . implode(' AND ', $conditions)) : '';
$data_query = @mysql_query("SELECT * FROM data_fco $where_clause ORDER BY tanggal DESC, id DESC");
$rows = [];
if ($data_query) {
    while ($r = mysql_fetch_assoc($data_query)) {
        $rows[] = $r;
    }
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
      <button type="button" class="btn btn-success btn-sm shadow-sm" onclick="exportFcoExcel()">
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

  <!-- Tabel Data FCO -->
  <div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
      <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-table me-2"></i>Daftar Data Insert FCO</h6>
      <form method="GET" class="d-flex align-items-center flex-wrap gap-2">
        <select name="filter_up3" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
          <option value="ALL">Semua UP3</option>
          <?php foreach ($up3_list as $u): ?>
            <option value="<?php echo htmlspecialchars($u); ?>" <?php echo $filter_up3 === $u ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($u); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="filter_status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
          <option value="">Semua Status Kode J</option>
          <option value="ADA" <?php echo $filter_status === 'ADA' ? 'selected' : ''; ?>>Sudah Kode J APKT</option>
          <option value="BELUM" <?php echo $filter_status === 'BELUM' ? 'selected' : ''; ?>>Belum Ada Kode J</option>
        </select>
        <div class="input-group input-group-sm" style="width: 220px;">
          <input type="text" name="q" class="form-control" placeholder="Cari penyulang / FCO / Kode J..." value="<?php echo htmlspecialchars($search_q); ?>">
          <button class="btn btn-outline-primary" type="submit"><i class="fa fa-search"></i></button>
        </div>
      </form>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table id="tabelFco" class="table table-bordered table-striped table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>No</th>
              <th>Kode J APKT</th>
              <th>TANGGAL</th>
              <th>UP3</th>
              <th>PENYULANG</th>
              <th>FCO (BRANCH/ TRAFO)</th>
              <th>JAM GANGGUAN</th>
              <th>JAM NORMAL</th>
              <th>LAMA GGUAN</th>
              <th>KODE J APKT/ BELUM ADA KODE J</th>
              <th>JUMLAH PELANGGAN</th>
              <th>KETERANGAN PENYEBAB</th>
              <th>TANGGAL ENTRY KODE J</th>
              <th>KETERANGAN</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($rows) > 0): ?>
              <?php $no = 1; foreach ($rows as $row): ?>
                <?php
                  $is_belum = (stripos((string)$row['status_kode_j'], 'BELUM') !== false || trim((string)$row['kode_j_apkt']) === '');
                  $tgl_fmt = !empty($row['tanggal']) ? date('d/m/Y', strtotime($row['tanggal'])) : '-';
                  $tgl_entry_fmt = !empty($row['tanggal_entry_kode_j']) ? date('d/m/Y', strtotime($row['tanggal_entry_kode_j'])) : '-';
                ?>
                <tr>
                  <td class="text-center"><?php echo $no++; ?></td>
                  <td class="text-nowrap fw-semibold"><?php echo htmlspecialchars($row['kode_j_apkt'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap"><?php echo $tgl_fmt; ?></td>
                  <td class="text-nowrap"><?php echo htmlspecialchars($row['up3']); ?></td>
                  <td class="fw-semibold text-nowrap"><?php echo htmlspecialchars($row['penyulang']); ?></td>
                  <td><?php echo htmlspecialchars($row['fco_branch_trafo']); ?></td>
                  <td class="text-center text-nowrap"><?php echo htmlspecialchars($row['jam_gangguan'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap"><?php echo htmlspecialchars($row['jam_normal'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap fw-semibold"><?php echo htmlspecialchars($row['lama_gguan'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap">
                    <span class="badge <?php echo $is_belum ? 'badge-status-belum' : 'badge-status-ada'; ?>">
                      <?php echo htmlspecialchars($row['status_kode_j'] ?: ($is_belum ? 'BELUM ADA KODE J' : 'KODE J APKT')); ?>
                    </span>
                  </td>
                  <td class="text-end fw-semibold"><?php echo number_format((int)$row['jumlah_pelanggan']); ?></td>
                  <td><?php echo htmlspecialchars($row['keterangan_penyebab'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap"><?php echo $tgl_entry_fmt; ?></td>
                  <td><?php echo htmlspecialchars($row['keterangan'] ?: '-'); ?></td>
                  <td class="text-center text-nowrap">
                    <div class="btn-group btn-group-sm">
                      <button type="button" class="btn btn-outline-primary btn-sm" onclick="editFco(<?php echo (int)$row['id']; ?>)" title="Edit">
                        <i class="fa fa-edit"></i>
                      </button>
                      <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteFco(<?php echo (int)$row['id']; ?>)" title="Hapus">
                        <i class="fa fa-trash"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="15" class="text-center text-muted py-4">Belum ada data FCO yang diinput.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Form Hapus Tersembunyi (POST) -->
<form id="formDeleteFco" action="proses_fco.php" method="POST" style="display:none;">
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="redirect" value="insertfco.php">
  <input type="hidden" name="id" id="delete_id">
</form>

<!-- Modal Edit FCO -->
<div class="modal fade" id="modalEditFco" tabindex="-1" aria-labelledby="modalEditFcoLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <form action="proses_fco.php" method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="redirect" value="insertfco.php">
        <input type="hidden" name="id" id="edit_id">

        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title fs-6" id="modalEditFcoLabel"><i class="fa fa-edit me-2"></i>Edit Data FCO</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-3">
              <label class="form-label form-label-fco">Kode J APKT</label>
              <input type="text" name="kode_j_apkt" id="edit_kode_j_apkt" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-fco">TANGGAL <span class="req-hint">(hrs terisi) *</span></label>
              <input type="date" name="tanggal" id="edit_tanggal" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-fco">UP3 <span class="req-hint">(hrs terisi) *</span></label>
              <input type="text" name="up3" id="edit_up3" list="listUp3" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-fco">PENYULANG <span class="req-hint">(hrs terisi) *</span></label>
              <input type="text" name="penyulang" id="edit_penyulang" list="listPenyulang" class="form-control form-control-sm" required>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label form-label-fco">FCO (BRANCH/ TRAFO) <span class="req-hint">(hrs terisi) *</span></label>
              <input type="text" name="fco_branch_trafo" id="edit_fco_branch_trafo" list="listFcoJenis" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
              <label class="form-label form-label-fco">JAM GANGGUAN</label>
              <input type="time" step="1" name="jam_gangguan" id="edit_jam_gangguan" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
              <label class="form-label form-label-fco">JAM NORMAL</label>
              <input type="time" step="1" name="jam_normal" id="edit_jam_normal" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
              <label class="form-label form-label-fco">LAMA GGUAN</label>
              <input type="text" name="lama_gguan" id="edit_lama_gguan" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
              <label class="form-label form-label-fco">JUMLAH PELANGGAN</label>
              <input type="number" min="0" name="jumlah_pelanggan" id="edit_jumlah_pelanggan" class="form-control form-control-sm">
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label form-label-fco">KODE J APKT/ BELUM ADA KODE J</label>
              <input type="text" name="status_kode_j" id="edit_status_kode_j" list="listStatusKodeJ" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-fco">TANGGAL ENTRY KODE J</label>
              <input type="date" name="tanggal_entry_kode_j" id="edit_tanggal_entry_kode_j" class="form-control form-control-sm">
            </div>
            <div class="col-md-5">
              <label class="form-label form-label-fco">KETERANGAN PENYEBAB</label>
              <input type="text" name="keterangan_penyebab" id="edit_keterangan_penyebab" class="form-control form-control-sm">
            </div>
          </div>

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label form-label-fco">KETERANGAN</label>
              <textarea name="keterangan" id="edit_keterangan" rows="2" class="form-control form-control-sm"></textarea>
            </div>
          </div>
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
  const modalEditFco = new bootstrap.Modal(document.getElementById('modalEditFco'));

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
  bindAutoFcoHelpers('edit');

  function editFco(id) {
    fetch('proses_fco.php?action=get&id=' + id)
      .then(res => res.json())
      .then(res => {
        if (res.success && res.data) {
          const d = res.data;
          document.getElementById('edit_id').value = d.id;
          document.getElementById('edit_kode_j_apkt').value = d.kode_j_apkt || '';
          document.getElementById('edit_tanggal').value = d.tanggal || '';
          document.getElementById('edit_up3').value = d.up3 || '';
          document.getElementById('edit_penyulang').value = d.penyulang || '';
          document.getElementById('edit_fco_branch_trafo').value = d.fco_branch_trafo || '';
          document.getElementById('edit_jam_gangguan').value = d.jam_gangguan || '';
          document.getElementById('edit_jam_normal').value = d.jam_normal || '';
          document.getElementById('edit_lama_gguan').value = d.lama_gguan || '';
          document.getElementById('edit_status_kode_j').value = d.status_kode_j || '';
          document.getElementById('edit_jumlah_pelanggan').value = d.jumlah_pelanggan || 0;
          document.getElementById('edit_keterangan_penyebab').value = d.keterangan_penyebab || '';
          document.getElementById('edit_tanggal_entry_kode_j').value = d.tanggal_entry_kode_j || '';
          document.getElementById('edit_keterangan').value = d.keterangan || '';
          modalEditFco.show();
        } else {
          Swal.fire('Error', res.message || 'Gagal mengambil data FCO', 'error');
        }
      })
      .catch(() => {
        Swal.fire('Error', 'Terjadi kesalahan saat memuat data', 'error');
      });
  }

  function deleteFco(id) {
    Swal.fire({
      title: 'Hapus data FCO ini?',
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
        document.getElementById('formDeleteFco').submit();
      }
    });
  }

  function exportFcoExcel() {
    if (typeof XLSX === 'undefined') {
      Swal.fire('Error', 'Library Excel tidak tersedia.', 'error');
      return;
    }
    const headers = [
      'Kode J APKT',
      'TANGGAL',
      'UP3',
      'PENYULANG',
      'FCO (BRANCH/ TRAFO)',
      'JAM GANGGUAN',
      'JAM NORMAL',
      'LAMA GGUAN',
      'KODE J APKT/ BELUM ADA KODE J',
      'JUMLAH PELANGGAN',
      'KETERANGAN PENYEBAB',
      'TANGGAL ENTRY KODE J',
      'KETERANGAN'
    ];
    const table = document.getElementById('tabelFco');
    const data = [headers];
    const bodyRows = table.querySelectorAll('tbody tr');
    bodyRows.forEach(tr => {
      const cells = tr.querySelectorAll('td');
      if (cells.length >= 14) {
        const rowVals = [];
        for (let i = 1; i <= 13; i++) {
          rowVals.push(cells[i].innerText.trim());
        }
        data.push(rowVals);
      }
    });
    const ws = XLSX.utils.aoa_to_sheet(data);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Insert FCO');
    XLSX.writeFile(wb, 'Data_Insert_FCO.xlsx');
  }
</script>
</body>
</html>
