<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include "connect.php";
require_admin_page();

$error = "";
$success = "";

// Check flash message from session
if (isset($_SESSION['flash_msg'])) {
    if ($_SESSION['flash_msg']['type'] === 'success') {
        $success = $_SESSION['flash_msg']['text'];
    } else {
        $error = $_SESSION['flash_msg']['text'];
    }
    unset($_SESSION['flash_msg']);
}

// Fetch list of Penyulang for autocomplete datalist
$penyulang_list = [];
$qp = @mysql_query("SELECT DISTINCT uraianpenyul FROM kodepenyulang WHERE uraianpenyul != '' ORDER BY uraianpenyul ASC");
if ($qp) {
    while ($rp = mysql_fetch_assoc($qp)) {
        $penyulang_list[] = $rp['uraianpenyul'];
    }
}

// Summary stats
$stat_rabas = 0;
$stat_tebang = 0;
$stat_potong = 0;
$stat_total_rows = 0;

$qs = @mysql_query("SELECT COUNT(*) as total_rows, SUM(vol_rabas) as tot_rabas, SUM(vol_tebang) as tot_tebang, SUM(vol_potong) as tot_potong FROM data_rabas_tebang");
if ($qs && $rs = mysql_fetch_assoc($qs)) {
    $stat_total_rows = (int)$rs['total_rows'];
    $stat_rabas = (int)$rs['tot_rabas'];
    $stat_tebang = (int)$rs['tot_tebang'];
    $stat_potong = (int)$rs['tot_potong'];
}

// Fetch data
$filter_ulp = isset($_GET['filter_ulp']) ? trim($_GET['filter_ulp']) : '';
$where_clause = "";
if (!empty($filter_ulp) && $filter_ulp !== 'ALL') {
    $where_clause = "WHERE ulp = '" . mysql_real_escape_string($filter_ulp) . "'";
}
$data_query = @mysql_query("SELECT * FROM data_rabas_tebang $where_clause ORDER BY tanggal DESC, id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Input & Data Rabas, Tebang, Potong - PLN</title>

  <!-- CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />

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
      margin-bottom: 20px;
    }
    .card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
      margin-bottom: 20px;
    }
    .table thead th {
      background-color: #242c6d;
      color: #ffffff;
      font-weight: 600;
      vertical-align: middle;
      text-align: center;
      border-color: #3d4785;
    }
    .badge-ulp {
      font-size: 12px;
      font-weight: 600;
      padding: 5px 10px;
      border-radius: 6px;
    }
    .stat-card {
      border-left: 4px solid #242c6d;
      transition: transform 0.2s ease;
    }
    .stat-card:hover {
      transform: translateY(-2px);
    }
    .stat-rabas { border-left-color: #3b82f6; }
    .stat-tebang { border-left-color: #f97316; }
    .stat-potong { border-left-color: #64748b; }
    .stat-total { border-left-color: #10b981; }

    .header-rabas {
      background-color: #2f65b9 !important;
      color: #ffffff !important;
    }
    .header-tebang {
      background-color: #ea7326 !important;
      color: #ffffff !important;
    }
    .header-potong {
      background-color: #64748b !important;
      color: #ffffff !important;
    }
  </style>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<datalist id="listPenyulang">
  <?php foreach ($penyulang_list as $peny): ?>
    <option value="<?php echo htmlspecialchars($peny); ?>"></option>
  <?php endforeach; ?>
</datalist>

<div id="content-wrapper">
  
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h4 class="page-title mb-1">Entri & Data Rabas, Tebang, Potong</h4>
      <span class="text-secondary small fw-semibold">Pencatatan volume pemeliharaan pohon di sekitar jaringan SUTM</span>
    </div>
    <div class="d-flex gap-2">
      <a href="export_rabas_excel.php<?php echo (!empty($filter_ulp) && $filter_ulp !== 'ALL') ? '?filter_ulp=' . urlencode($filter_ulp) : ''; ?>" class="btn btn-success btn-sm d-flex align-items-center gap-1 shadow-sm">
        <i class="fa fa-file-excel me-1"></i> <span>Export Excel</span>
      </a>
      <a href="visualisasi.php" class="btn btn-outline-primary btn-sm">
        <i class="fa fa-chart-line me-1"></i> Lihat Visualisasi Dashboard
      </a>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="fa fa-exclamation-triangle me-2"></i><?php echo $error; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fa fa-check-circle me-2"></i><?php echo $success; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <!-- Summary Metric Cards -->
  <div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-rabas h-100">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">TOTAL TITIK RABAS</span>
          <h3 class="fw-bold text-primary mb-0 mt-1"><?php echo number_format($stat_rabas); ?> <small class="fs-6 fw-normal text-muted">titik</small></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-tebang h-100">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">TOTAL TITIK TEBANG</span>
          <h3 class="fw-bold text-warning mb-0 mt-1"><?php echo number_format($stat_tebang); ?> <small class="fs-6 fw-normal text-muted">titik</small></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-potong h-100">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">TOTAL TITIK POTONG</span>
          <h3 class="fw-bold text-secondary mb-0 mt-1"><?php echo number_format($stat_potong); ?> <small class="fs-6 fw-normal text-muted">titik</small></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card stat-card stat-total h-100">
        <div class="card-body py-3">
          <span class="text-secondary small fw-bold">TOTAL LAPORAN</span>
          <h3 class="fw-bold text-success mb-0 mt-1"><?php echo number_format($stat_total_rows); ?> <small class="fs-6 fw-normal text-muted">entri</small></h3>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Input Data -->
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
      <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-plus-circle me-2"></i>Form Input Pekerjaan Rabas / Tebang / Potong</h6>
      <span class="badge bg-light text-dark border">Input Cepat</span>
    </div>
    <div class="card-body">
      <form action="proses_rabas.php" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="redirect" value="rabastebang.php">

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-bold small text-secondary">Tanggal Pekerjaan <span class="text-danger">*</span></label>
            <input type="date" name="tanggal" class="form-control form-control-sm" required value="<?php echo date('Y-m-d'); ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-bold small text-secondary">ULP <span class="text-danger">*</span></label>
            <select name="ulp" class="form-select form-select-sm" required>
              <option value="">-- Pilih ULP --</option>
              <option value="Ponorogo">Ponorogo</option>
              <option value="Balong">Balong</option>
              <option value="Pacitan">Pacitan</option>
              <option value="Trenggalek">Trenggalek</option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <!-- Rabas -->
          <div class="col-md-4">
            <div class="p-3 rounded border border-primary-subtle" style="background-color: #f0f7ff;">
              <div class="d-flex align-items-center mb-2">
                <span class="badge bg-primary me-2">1</span>
                <h6 class="mb-0 fw-bold text-primary">Rabas (Pemangkasan Dahan)</h6>
              </div>
              <div class="mb-2">
                <label for="inp_penyulang_rabas" class="form-label small text-secondary mb-1">Penyulang</label>
                <input type="text" id="inp_penyulang_rabas" name="penyulang_rabas" list="listPenyulang" class="form-control form-control-sm" placeholder="Ketik / pilih penyulang">
              </div>
              <div>
                <label for="inp_vol_rabas" class="form-label small text-secondary mb-1">Vol (Titik)</label>
                <input type="number" id="inp_vol_rabas" name="vol_rabas" min="0" value="0" onfocus="if(this.value=='0')this.value=''" onblur="if(this.value=='')this.value='0'" class="form-control form-control-sm">
              </div>
            </div>
          </div>

          <!-- Tebang -->
          <div class="col-md-4">
            <div class="p-3 rounded border border-warning-subtle" style="background-color: #fffaf0;">
              <div class="d-flex align-items-center mb-2">
                <span class="badge bg-warning text-dark me-2">2</span>
                <h6 class="mb-0 fw-bold text-warning-emphasis">Tebang (Penebangan Pohon)</h6>
              </div>
              <div class="mb-2">
                <label for="inp_penyulang_tebang" class="form-label small text-secondary mb-1">Penyulang</label>
                <input type="text" id="inp_penyulang_tebang" name="penyulang_tebang" list="listPenyulang" class="form-control form-control-sm" placeholder="Ketik / pilih penyulang">
              </div>
              <div>
                <label for="inp_vol_tebang" class="form-label small text-secondary mb-1">Vol (Titik)</label>
                <input type="number" id="inp_vol_tebang" name="vol_tebang" min="0" value="0" onfocus="if(this.value=='0')this.value=''" onblur="if(this.value=='')this.value='0'" class="form-control form-control-sm">
              </div>
            </div>
          </div>

          <!-- Potong -->
          <div class="col-md-4">
            <div class="p-3 rounded border border-secondary-subtle" style="background-color: #f8fafc;">
              <div class="d-flex align-items-center mb-2">
                <span class="badge bg-secondary me-2">3</span>
                <h6 class="mb-0 fw-bold text-secondary">Potong (Pemotongan Batang)</h6>
              </div>
              <div class="mb-2">
                <label for="inp_penyulang_potong" class="form-label small text-secondary mb-1">Penyulang</label>
                <input type="text" id="inp_penyulang_potong" name="penyulang_potong" list="listPenyulang" class="form-control form-control-sm" placeholder="Ketik / pilih penyulang">
              </div>
              <div>
                <label for="inp_vol_potong" class="form-label small text-secondary mb-1">Vol (Titik)</label>
                <input type="number" id="inp_vol_potong" name="vol_potong" min="0" value="0" onfocus="if(this.value=='0')this.value=''" onblur="if(this.value=='')this.value='0'" class="form-control form-control-sm">
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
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

  <!-- Table Data -->
  <div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div class="d-flex align-items-center gap-2">
        <h6 class="mb-0 fw-bold text-primary"><i class="fa fa-table me-2"></i>Daftar Riwayat Data Rabas, Tebang, dan Potong</h6>
      </div>
      <div class="d-flex align-items-center gap-2">
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="small text-secondary fw-semibold">Filter ULP:</label>
          <select name="filter_ulp" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
            <option value="ALL">Semua ULP</option>
            <option value="Ponorogo" <?php echo $filter_ulp === 'Ponorogo' ? 'selected' : ''; ?>>Ponorogo</option>
            <option value="Balong" <?php echo $filter_ulp === 'Balong' ? 'selected' : ''; ?>>Balong</option>
            <option value="Pacitan" <?php echo $filter_ulp === 'Pacitan' ? 'selected' : ''; ?>>Pacitan</option>
            <option value="Trenggalek" <?php echo $filter_ulp === 'Trenggalek' ? 'selected' : ''; ?>>Trenggalek</option>
          </select>
        </form>
        <a href="export_rabas_excel.php<?php echo (!empty($filter_ulp) && $filter_ulp !== 'ALL') ? '?filter_ulp=' . urlencode($filter_ulp) : ''; ?>" class="btn btn-success btn-sm d-flex align-items-center gap-1 shadow-sm" title="Download Excel">
          <i class="fa fa-file-excel me-1"></i> <span>Export Excel</span>
        </a>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-bordered table-striped text-center align-middle mb-0" style="font-size: 13px;">
          <thead>
            <tr>
              <th rowspan="2" style="width: 50px;">No</th>
              <th rowspan="2" style="width: 110px;">Tanggal</th>
              <th rowspan="2" style="width: 120px;">ULP</th>
              <th colspan="2" class="header-rabas">Rabas</th>
              <th colspan="2" class="header-tebang">Tebang</th>
              <th colspan="2" class="header-potong">Potong</th>
              <th rowspan="2" style="width: 100px;">Aksi</th>
            </tr>
            <tr>
              <th class="header-rabas" style="opacity: 0.95;">Penyulang</th>
              <th class="header-rabas" style="opacity: 0.95;">Vol (titik)</th>
              <th class="header-tebang" style="opacity: 0.95;">Penyulang</th>
              <th class="header-tebang" style="opacity: 0.95;">Vol (titik)</th>
              <th class="header-potong" style="opacity: 0.95;">Penyulang</th>
              <th class="header-potong" style="opacity: 0.95;">Vol (Titik)</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $no = 1;
            if ($data_query && mysql_num_rows($data_query) > 0):
              while ($row = mysql_fetch_assoc($data_query)):
                $tgl_formatted = date('d/m/Y', strtotime($row['tanggal']));
            ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo $tgl_formatted; ?></td>
                <td class="fw-semibold">
                  <span class="badge bg-secondary badge-ulp"><?php echo htmlspecialchars($row['ulp']); ?></span>
                </td>
                <!-- Rabas -->
                <td class="text-start"><?php echo htmlspecialchars($row['penyulang_rabas']) ?: '-'; ?></td>
                <td class="fw-bold text-primary"><?php echo (int)$row['vol_rabas']; ?></td>
                <!-- Tebang -->
                <td class="text-start"><?php echo htmlspecialchars($row['penyulang_tebang']) ?: '-'; ?></td>
                <td class="fw-bold text-warning-emphasis"><?php echo (int)$row['vol_tebang']; ?></td>
                <!-- Potong -->
                <td class="text-start"><?php echo htmlspecialchars($row['penyulang_potong']) ?: '-'; ?></td>
                <td class="fw-bold text-secondary"><?php echo (int)$row['vol_potong']; ?></td>
                <!-- Action -->
                <td>
                  <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="editData(<?php echo $row['id']; ?>)" title="Edit">
                      <i class="fa fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteData(<?php echo $row['id']; ?>)" title="Hapus">
                      <i class="fa fa-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
            <?php 
              endwhile;
            else: 
            ?>
              <tr>
                <td colspan="10" class="text-muted py-4">Belum ada data pekerjaan rabas, tebang, atau potong.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="proses_rabas.php" method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="redirect" value="rabastebang.php">
        <input type="hidden" name="id" id="edit_id">

        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title fs-6" id="modalEditLabel"><i class="fa fa-edit me-2"></i>Edit Data Rabas / Tebang / Potong</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-bold small text-secondary">Tanggal Pekerjaan <span class="text-danger">*</span></label>
              <input type="date" name="tanggal" id="edit_tanggal" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold small text-secondary">ULP <span class="text-danger">*</span></label>
              <select name="ulp" id="edit_ulp" class="form-select form-select-sm" required>
                <option value="">-- Pilih ULP --</option>
                <option value="Ponorogo">Ponorogo</option>
                <option value="Balong">Balong</option>
                <option value="Pacitan">Pacitan</option>
                <option value="Trenggalek">Trenggalek</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <!-- Rabas -->
            <div class="col-md-4">
              <div class="p-2 rounded border border-primary-subtle" style="background-color: #f0f7ff;">
                <h6 class="small fw-bold text-primary mb-2">Rabas</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_rabas" id="edit_penyulang_rabas" list="listPenyulang" class="form-control form-control-sm">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_rabas" id="edit_vol_rabas" min="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>

            <!-- Tebang -->
            <div class="col-md-4">
              <div class="p-2 rounded border border-warning-subtle" style="background-color: #fffaf0;">
                <h6 class="small fw-bold text-warning-emphasis mb-2">Tebang</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_tebang" id="edit_penyulang_tebang" list="listPenyulang" class="form-control form-control-sm">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_tebang" id="edit_vol_tebang" min="0" class="form-control form-control-sm">
                </div>
              </div>
            </div>

            <!-- Potong -->
            <div class="col-md-4">
              <div class="p-2 rounded border border-secondary-subtle" style="background-color: #f8fafc;">
                <h6 class="small fw-bold text-secondary mb-2">Potong</h6>
                <div class="mb-2">
                  <label class="form-label small text-secondary mb-1">Penyulang</label>
                  <input type="text" name="penyulang_potong" id="edit_penyulang_potong" list="listPenyulang" class="form-control form-control-sm">
                </div>
                <div>
                  <label class="form-label small text-secondary mb-1">Vol (Titik)</label>
                  <input type="number" name="vol_potong" id="edit_vol_potong" min="0" class="form-control form-control-sm">
                </div>
              </div>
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
  const modalEdit = new bootstrap.Modal(document.getElementById('modalEdit'));

  function editData(id) {
    fetch('proses_rabas.php?action=get&id=' + id)
      .then(res => res.json())
      .then(res => {
        if (res.success && res.data) {
          const d = res.data;
          document.getElementById('edit_id').value = d.id;
          document.getElementById('edit_tanggal').value = d.tanggal;
          document.getElementById('edit_ulp').value = d.ulp;
          document.getElementById('edit_penyulang_rabas').value = d.penyulang_rabas;
          document.getElementById('edit_vol_rabas').value = d.vol_rabas;
          document.getElementById('edit_penyulang_tebang').value = d.penyulang_tebang;
          document.getElementById('edit_vol_tebang').value = d.vol_tebang;
          document.getElementById('edit_penyulang_potong').value = d.penyulang_potong;
          document.getElementById('edit_vol_potong').value = d.vol_potong;
          modalEdit.show();
        } else {
          Swal.fire('Error', res.message || 'Gagal mengambil data', 'error');
        }
      })
      .catch(err => {
        console.error(err);
        Swal.fire('Error', 'Terjadi kesalahan saat memuat data', 'error');
      });
  }

  function deleteData(id) {
    Swal.fire({
      title: 'Hapus data ini?',
      text: 'Data yang dihapus tidak dapat dikembalikan!',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc3545',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Hapus!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = 'proses_rabas.php?action=delete&id=' + id + '&redirect=rabastebang.php';
      }
    });
  }

  // Auto advance focus to Volume input when selecting a Penyulang
  ['rabas', 'tebang', 'potong'].forEach(t => {
    const pInp = document.getElementById('inp_penyulang_' + t);
    const vInp = document.getElementById('inp_vol_' + t);
    if (pInp && vInp) {
      pInp.addEventListener('change', () => {
        if (pInp.value && (!vInp.value || vInp.value === '0')) {
          vInp.focus();
          vInp.select();
        }
      });
    }
  });
</script>
</body>
</html>
