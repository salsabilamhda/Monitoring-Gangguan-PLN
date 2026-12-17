<?php
require_once __DIR__ . '/proses_fco.php';

// Hapus data FCO dari halaman Rekap FCO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_hapus']) && isset($_POST['id_hapus'])) {
    require_admin_action(false);
    $id_hapus = (int)$_POST['id_hapus'];
    $red_awal = isset($_POST['awal']) ? trim($_POST['awal']) : '';
    $red_akhir = isset($_POST['akhir']) ? trim($_POST['akhir']) : '';
    $red_ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : 'ALL';
    $red_status = isset($_POST['status_kode_j']) ? trim($_POST['status_kode_j']) : 'ALL';

    $res_del = false;
    if ($id_hapus > 0) {
        $res_del = mysql_query("DELETE FROM data_fco WHERE id = $id_hapus");
    }
    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => $red_awal,
        'akhir' => $red_akhir,
        'ulp' => $red_ulp,
        'status_kode_j' => $red_status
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
            text: '<?php echo $res_del ? "Data FCO berhasil dihapus!" : ("Gagal menghapus data: " . addslashes(mysql_error())); ?>',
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

// Edit data FCO dari halaman Rekap FCO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_fco') {
    require_admin_action(false);
    $id_edit = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $d = parse_fco_post_payload();

    $red_awal = isset($_POST['redirect_awal']) ? trim($_POST['redirect_awal']) : '';
    $red_akhir = isset($_POST['redirect_akhir']) ? trim($_POST['redirect_akhir']) : '';
    $red_ulp = isset($_POST['redirect_ulp']) ? trim($_POST['redirect_ulp']) : 'ALL';
    $red_status = isset($_POST['redirect_status']) ? trim($_POST['redirect_status']) : 'ALL';

    $redirect_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'awal' => $red_awal,
        'akhir' => $red_akhir,
        'ulp' => $red_ulp,
        'status_kode_j' => $red_status
    ]);

    $res_upd = false;
    $err_msg = '';

    if ($id_edit <= 0) {
        $err_msg = 'ID data FCO tidak valid.';
    } elseif ($d['tanggal'] === '' || $d['up3'] === '' || $d['ulp'] === '' || $d['penyulang'] === '') {
        $err_msg = 'Kolom TANGGAL, UP3, ULP, dan PENYULANG wajib diisi.';
    } else {
        $kode_j_sql = sql_nullable_str($d['kode_j_apkt']);
        $tanggal_sql = "'" . mysql_real_escape_string($d['tanggal']) . "'";
        $up3_sql = "'" . mysql_real_escape_string($d['up3']) . "'";
        $ulp_sql = "'" . mysql_real_escape_string($d['ulp']) . "'";
        $penyulang_sql = "'" . mysql_real_escape_string($d['penyulang']) . "'";
        $fco_sql = sql_nullable_str($d['fco_branch_trafo']);
        $jam_gg_sql = sql_nullable_str($d['jam_gangguan']);
        $jam_norm_sql = sql_nullable_str($d['jam_normal']);
        $lama_sql = sql_nullable_str($d['lama_gguan']);
        $status_sql = sql_nullable_str($d['status_kode_j']);
        $jml_pel_sql = ($d['jumlah_pelanggan'] === null) ? 'NULL' : (int)$d['jumlah_pelanggan'];
        $penyebab_sql = sql_nullable_str($d['keterangan_penyebab']);
        $tgl_entry_sql = sql_nullable_str($d['tanggal_entry_kode_j']);
        $ket_sql = sql_nullable_str($d['keterangan']);
        $switching_sql = sql_nullable_str($d['switching']);

        $update_sql = "UPDATE data_fco SET
            kode_j_apkt = $kode_j_sql,
            tanggal = $tanggal_sql,
            up3 = $up3_sql,
            ulp = $ulp_sql,
            penyulang = $penyulang_sql,
            fco_branch_trafo = $fco_sql,
            jam_gangguan = $jam_gg_sql,
            jam_normal = $jam_norm_sql,
            lama_gguan = $lama_sql,
            status_kode_j = $status_sql,
            jumlah_pelanggan = $jml_pel_sql,
            keterangan_penyebab = $penyebab_sql,
            tanggal_entry_kode_j = $tgl_entry_sql,
            keterangan = $ket_sql,
            switching = $switching_sql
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
            text: '<?php echo $res_upd ? "Data FCO berhasil diperbarui!" : ("Gagal memperbarui data: " . addslashes($err_msg)); ?>',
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

// Daftar opsi untuk Modal Edit
$up3_list = ['PNG', 'UP3 PONOROGO'];
$ulp_list = ['PONOROGO', 'TRENGGALEK', 'PACITAN', 'BALONG'];
$qu_ulp = @mysql_query("SELECT DISTINCT UPPER(TRIM(ulp)) AS ulp_val FROM data_fco WHERE ulp != '' ORDER BY ulp_val ASC");
if ($qu_ulp) {
    while ($ru = @mysql_fetch_assoc($qu_ulp)) {
        if (!in_array($ru['ulp_val'], $ulp_list, true)) $ulp_list[] = $ru['ulp_val'];
    }
}
$penyulang_list = [];
$penyulang_code_map = [];
$qp = @mysql_query("SELECT kodepenyul, uraianpenyul FROM kodepenyulang WHERE uraianpenyul != '' ORDER BY uraianpenyul ASC");
if ($qp) {
    while ($rp = @mysql_fetch_assoc($qp)) {
        $p_val = strtoupper(trim((string)$rp['uraianpenyul']));
        $p_code = strtoupper(trim((string)$rp['kodepenyul']));
        if ($p_val !== '' && !in_array($p_val, $penyulang_list, true)) {
            $penyulang_list[] = $p_val;
        }
        if ($p_code !== '' && $p_val !== '') {
            $penyulang_code_map[$p_code] = $p_val;
        }
    }
}
sort($penyulang_list);
$ket_list = ['MATCH', 'TIDAK MATCH'];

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

$filter_ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : (isset($_GET['ulp']) ? trim($_GET['ulp']) : 'ALL');
$filter_status = isset($_POST['status_kode_j']) ? trim($_POST['status_kode_j']) : (isset($_GET['status_kode_j']) ? trim($_GET['status_kode_j']) : 'ALL');

$conditions = [];
if ($current_awal !== '' && $current_akhir !== '') {
    $aw_esc = mysql_real_escape_string($current_awal);
    $ak_esc = mysql_real_escape_string($current_akhir);
    $conditions[] = "tanggal BETWEEN '$aw_esc' AND '$ak_esc'";
}
if ($filter_ulp !== '' && $filter_ulp !== 'ALL') {
    $ulp_esc = mysql_real_escape_string($filter_ulp);
    $conditions[] = "UPPER(TRIM(ulp)) = UPPER('$ulp_esc')";
}
if ($filter_status === 'ADA') {
    $conditions[] = "(COALESCE(kode_j_apkt, '') != '' AND UPPER(COALESCE(status_kode_j, '')) NOT LIKE '%BELUM%')";
} elseif ($filter_status === 'BELUM') {
    $conditions[] = "(COALESCE(kode_j_apkt, '') = '' OR UPPER(COALESCE(status_kode_j, '')) LIKE '%BELUM%')";
}

$where_sql = count($conditions) > 0 ? ('WHERE ' . implode(' AND ', $conditions)) : '';
$query = "SELECT * FROM data_fco $where_sql ORDER BY tanggal DESC, id DESC";
$hasil = @mysql_query($query);

$all_rows_data = [];
$rows_list = [];
$sum_total = 0;
$sum_ada = 0;
$sum_belum = 0;
$sum_pelanggan = 0;

if ($hasil) {
    while ($row = mysql_fetch_assoc($hasil)) {
        $id = (int)$row['id'];
        $is_belum = (stripos((string)$row['status_kode_j'], 'BELUM') !== false || trim((string)$row['kode_j_apkt']) === '');
        $row['_is_belum'] = $is_belum;
        $rows_list[] = $row;
        $all_rows_data[$id] = $row;

        $sum_total++;
        if ($is_belum) {
            $sum_belum++;
        } else {
            $sum_ada++;
        }
        $sum_pelanggan += (int)((isset($row['jumlah_pelanggan']) ? $row['jumlah_pelanggan'] : 0));
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Daftar Rekap FCO (Jurnal FCO)</title>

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
    .summary-pill.pill-ada { border-left: 3px solid #16a34a; }
    .summary-pill.pill-belum { border-left: 3px solid #d97706; }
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
    #tabelRekapFco_wrapper,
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
    .badge-kode-ada {
      background-color: #16a34a;
      color: #ffffff;
      font-size: 10px;
      padding: 4px 8px;
      border-radius: 10px;
    }
    .badge-kode-belum {
      background-color: #f59e0b;
      color: #ffffff;
      font-size: 10px;
      padding: 4px 8px;
      border-radius: 10px;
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
    }
    .form-label-fco {
      font-size: 11px;
      font-weight: 700;
      color: #475569;
      text-transform: uppercase;
      margin-bottom: 4px;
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
      max-height: 460px !important;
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
  <div class="card shadow-sm border-0">
    <div class="card-body">

      <!-- Ringkasan Cepat Hasil Filter -->
      <div class="summary-strip">
        <span class="summary-pill pill-total">
          <i class="fa fa-database text-primary"></i> Total Data FCO: <b><?php echo number_format($sum_total); ?></b>
        </span>
        <span class="summary-pill pill-ada">
          <i class="fa fa-check-circle text-success"></i> Sudah Kode J APKT: <b><?php echo number_format($sum_ada); ?></b>
        </span>
        <span class="summary-pill pill-belum">
          <i class="fa fa-clock text-warning"></i> Belum Ada Kode J: <b><?php echo number_format($sum_belum); ?></b>
        </span>
        <span class="summary-pill pill-plg">
          <i class="fa fa-users text-info"></i> Total Pelanggan: <b><?php echo number_format($sum_pelanggan); ?></b>
        </span>
      </div>

      <div class="table-responsive">
        <table id="tabelRekapFco" class="display nowrap" style="width:100%">
          <thead>
            <tr>
              <th>Kode J APKT</th>
              <th>TANGGAL (hrs terisi)</th>
              <th>UP3 (hrs terisi)</th>
              <th>ULP (hrs terisi)</th>
              <th>PENYULANG (hrs terisi)</th>
              <th>FCO (BRANCH/ TRAFO) (hrs terisi)</th>
              <th>JAM GANGGUAN</th>
              <th>JAM NORMAL</th>
              <th>LAMA GGUAN</th>
              <th>KODE J APKT/ BELUM ADA KODE J</th>
              <th>JUMLAH PELANGGAN</th>
              <th>KETERANGAN PENYEBAB</th>
              <th>TANGGAL ENTRY KODE J</th>
              <th>KETERANGAN</th>
              <th>SWITCHING</th>
              <th>Act</th>
            </tr>
          </thead>
          <tbody>
            <?php
            foreach ($rows_list as $row):
                $id = (int)$row['id'];
                $is_belum = $row['_is_belum'];
                $status_label = !empty($row['status_kode_j']) ? $row['status_kode_j'] : ($is_belum ? 'BELUM ADA KODE J' : $row['kode_j_apkt']);
                $tgl_disp = !empty($row['tanggal']) ? date('d/m/Y', strtotime($row['tanggal'])) : '-';
                $tgl_entry_disp = !empty($row['tanggal_entry_kode_j']) ? $row['tanggal_entry_kode_j'] : '-';
                $penyebab_full = (string)((isset($row['keterangan_penyebab']) ? $row['keterangan_penyebab'] : ''));
                $penyebab_short = $penyebab_full !== '' ? (strlen($penyebab_full) > 35 ? substr($penyebab_full, 0, 35) . '...' : $penyebab_full) : '-';
                $ket_full = (string)((isset($row['keterangan']) ? $row['keterangan'] : ''));
                $ket_short = $ket_full !== '' ? (strlen($ket_full) > 35 ? substr($ket_full, 0, 35) . '...' : $ket_full) : '-';
            ?>
            <tr>
              <td><b><?php echo htmlspecialchars($row['kode_j_apkt'] ?: '-'); ?></b></td>
              <td data-order="<?php echo htmlspecialchars((isset($row['tanggal']) ? $row['tanggal'] : '')); ?>"><?php echo htmlspecialchars($tgl_disp); ?></td>
              <td><?php echo htmlspecialchars($row['up3']); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['ulp'] ?: '-'); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars($row['penyulang']); ?></td>
              <td class="text-start-col"><?php echo htmlspecialchars(((isset($row['fco_branch_trafo']) ? $row['fco_branch_trafo'] : '')) !== '' ? $row['fco_branch_trafo'] : '-'); ?></td>
              <td><?php echo htmlspecialchars($row['jam_gangguan'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($row['jam_normal'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($row['lama_gguan'] ?: '-'); ?></td>
              <td>
                <span class="badge <?php echo $is_belum ? 'badge-kode-belum' : 'badge-kode-ada'; ?>">
                  <?php echo htmlspecialchars($status_label); ?>
                </span>
              </td>
              <td><?php echo ($row['jumlah_pelanggan'] !== null && $row['jumlah_pelanggan'] !== '') ? number_format((int)$row['jumlah_pelanggan']) : '-'; ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($penyebab_full); ?>"><?php echo htmlspecialchars($penyebab_short); ?></td>
              <td><?php echo htmlspecialchars($tgl_entry_disp); ?></td>
              <td class="text-start-col" title="<?php echo htmlspecialchars($ket_full); ?>"><?php echo htmlspecialchars($ket_short); ?></td>
              <td><?php echo htmlspecialchars(((isset($row['switching']) ? $row['switching'] : '')) !== '' ? $row['switching'] : 'CO Trafo'); ?></td>
              <td>
                <div class="btn-action-group">
                  <button type="button" class="btn btn-sm btn-info text-white btn-view" data-id="<?php echo $id; ?>" title="Lihat Detail Data FCO">
                    <i class="fa fa-eye"></i> View
                  </button>
                  <?php if (is_admin()): ?>
                  <button type="button" class="btn btn-sm btn-warning text-dark btn-edit" data-id="<?php echo $id; ?>" title="Edit / Koreksi Data FCO">
                    <i class="fa fa-edit"></i> Edit
                  </button>
                  <form method="POST" action="" style="display:inline;" class="form-delete-fco">
                    <input type="hidden" name="action_hapus" value="1">
                    <input type="hidden" name="id_hapus" value="<?php echo $id; ?>">
                    <input type="hidden" name="awal" value="<?php echo htmlspecialchars($current_awal); ?>">
                    <input type="hidden" name="akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
                    <input type="hidden" name="ulp" value="<?php echo htmlspecialchars($filter_ulp); ?>">
                    <input type="hidden" name="status_kode_j" value="<?php echo htmlspecialchars($filter_status); ?>">
                    <button type="button" class="btn btn-sm btn-danger btn-delete" title="Hapus Data FCO">
                      <i class="fa fa-trash"></i> Hapus
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal View Detail FCO -->
  <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header modal-header-custom">
          <h5 class="modal-title fs-6 fw-bold" id="viewModalLabel">
            <i class="fa fa-bolt me-2"></i>Detail Data Jurnal FCO
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
            <span class="badge bg-dark fs-6 px-3 py-2" id="view_badge_kode">-</span>
            <span class="badge px-3 py-2" id="view_badge_status">-</span>
            <span class="badge bg-primary px-3 py-2" id="view_badge_durasi">-</span>
            <span class="badge bg-info text-dark px-3 py-2" id="view_badge_switching">-</span>
          </div>

          <div class="view-card-section">
            <div class="view-card-title"><i class="fa fa-sitemap"></i> Identitas Jaringan & FCO</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">UP3</div>
                <div class="view-field-value" id="view_up3">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">ULP</div>
                <div class="view-field-value" id="view_ulp">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Penyulang</div>
                <div class="view-field-value" id="view_penyulang">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">FCO (Branch / Trafo)</div>
                <div class="view-field-value" id="view_fco">-</div>
              </div>
            </div>
          </div>

          <div class="view-card-section">
            <div class="view-card-title"><i class="fa fa-clock"></i> Waktu Gangguan & Pelanggan</div>
            <div class="row g-3">
              <div class="col-md-3">
                <div class="view-field-label">Tanggal</div>
                <div class="view-field-value" id="view_tanggal">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Jam Gangguan</div>
                <div class="view-field-value" id="view_jam_gangguan">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Jam Normal</div>
                <div class="view-field-value" id="view_jam_normal">-</div>
              </div>
              <div class="col-md-3">
                <div class="view-field-label">Jumlah Pelanggan</div>
                <div class="view-field-value" id="view_jumlah_pelanggan">-</div>
              </div>
            </div>
          </div>

          <div class="view-card-section mb-0">
            <div class="view-card-title"><i class="fa fa-clipboard-check"></i> Evaluasi Kode J & Penyebab</div>
            <div class="row g-3">
              <div class="col-md-4">
                <div class="view-field-label">Tanggal Entry Kode J</div>
                <div class="view-field-value" id="view_tgl_entry">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Keterangan Penyebab</div>
                <div class="view-field-value" id="view_penyebab">-</div>
              </div>
              <div class="col-md-4">
                <div class="view-field-label">Keterangan</div>
                <div class="view-field-value" id="view_keterangan">-</div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <?php if (is_admin()): ?>
          <button type="button" class="btn btn-warning btn-sm fw-semibold" id="btnSwitchToEdit">
            <i class="fa fa-edit me-1"></i> Edit Data Ini
          </button>
          <?php endif; ?>
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Edit Data FCO -->
  <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <form method="POST" action="">
          <input type="hidden" name="action" value="edit_fco">
          <input type="hidden" name="id" id="edit_id">
          <input type="hidden" name="redirect_awal" value="<?php echo htmlspecialchars($current_awal); ?>">
          <input type="hidden" name="redirect_akhir" value="<?php echo htmlspecialchars($current_akhir); ?>">
          <input type="hidden" name="redirect_ulp" value="<?php echo htmlspecialchars($filter_ulp); ?>">
          <input type="hidden" name="redirect_status" value="<?php echo htmlspecialchars($filter_status); ?>">

          <div class="modal-header modal-header-custom">
            <h5 class="modal-title fs-6 fw-bold" id="editModalLabel">
              <i class="fa fa-edit me-2"></i>Edit Data Jurnal FCO
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-2 mb-3">
              <div class="col-md-3">
                <label class="form-label form-label-fco">Kode J APKT</label>
                <input type="text" name="kode_j_apkt" id="edit_kode_j_apkt" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label form-label-fco">TANGGAL <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" id="edit_tanggal" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-2">
                <label class="form-label form-label-fco">UP3 <span class="text-danger">*</span></label>
                <input type="text" name="up3" id="edit_up3" list="listUp3" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-2">
                <label class="form-label form-label-fco">ULP <span class="text-danger">*</span></label>
                <select name="ulp" id="edit_ulp" class="form-select form-select-sm" required>
                  <option value="">-- Pilih ULP --</option>
                  <?php foreach ($ulp_list as $u): ?>
                    <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label form-label-fco">PENYULANG <span class="text-danger">*</span></label>
                <select name="penyulang" id="edit_penyulang" class="form-select form-select-sm" required>
                  <option value="">-- Pilih Penyulang --</option>
                  <?php foreach ($penyulang_list as $p): ?>
                    <option value="<?php echo htmlspecialchars($p); ?>"><?php echo htmlspecialchars($p); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-md-4">
                <label class="form-label form-label-fco">FCO (BRANCH/ TRAFO)</label>
                <input type="text" name="fco_branch_trafo" id="edit_fco_branch_trafo" class="form-control form-control-sm">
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
                <input type="text" name="lama_gguan" id="edit_lama_gguan" class="form-control form-control-sm" placeholder="HH:MM:SS">
              </div>
              <div class="col-md-2">
                <label class="form-label form-label-fco">SWITCHING</label>
                <select name="switching" id="edit_switching" class="form-select form-select-sm">
                  <option value="CO Trafo">CO Trafo</option>
                  <option value="CO Jaringan">CO Jaringan</option>
                </select>
              </div>
            </div>

            <div class="row g-2">
              <div class="col-md-3">
                <label class="form-label form-label-fco">KODE J APKT/ BELUM ADA KODE J</label>
                <input type="text" name="status_kode_j" id="edit_status_kode_j" list="listStatusKodeJ" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label form-label-fco">JUMLAH PELANGGAN</label>
                <input type="number" min="0" name="jumlah_pelanggan" id="edit_jumlah_pelanggan" class="form-control form-control-sm">
              </div>
              <div class="col-md-3">
                <label class="form-label form-label-fco">KETERANGAN PENYEBAB</label>
                <input type="text" name="keterangan_penyebab" id="edit_keterangan_penyebab" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label form-label-fco">TANGGAL ENTRY KODE J</label>
                <input type="text" name="tanggal_entry_kode_j" id="edit_tanggal_entry_kode_j" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label form-label-fco">KETERANGAN</label>
                <input type="text" name="keterangan" id="edit_keterangan" list="listKeterangan" class="form-control form-control-sm">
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
    const fcoData = <?php echo json_encode($all_rows_data); ?>;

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

    $(document).ready(function() {
      var table = $('#tabelRekapFco').DataTable({
        scrollX: false,
        paging: true,
        dom: 'Bfrtip',
        buttons: [
          {
            extend: 'excelHtml5',
            title: 'jurnal_FCO',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14],
              format: {
                body: function(data, row, column, node) {
                  if (node && node.getAttribute && node.getAttribute('title') && (column === 11 || column === 13)) {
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
            title: 'Rekap Jurnal FCO',
            orientation: 'landscape',
            pageSize: 'A4',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14]
            },
            customize: function(doc) {
              doc.defaultStyle.fontSize = 7;
              doc.styles.tableHeader.fontSize = 8;
            }
          },
          {
            extend: 'print',
            title: 'Rekap Jurnal FCO',
            exportOptions: {
              columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14]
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
        notifyParentResize(640);
      });
      $('#viewModal, #editModal').on('hidden.bs.modal', function() {
        notifyParentResize(0);
      });

      function recalcEditDuration() {
        const s1 = toSeconds($('#edit_jam_gangguan').val());
        const s2 = toSeconds($('#edit_jam_normal').val());
        if (s1 !== null && s2 !== null) {
          let diff = s2 - s1;
          if (diff < 0) diff += 86400;
          $('#edit_lama_gguan').val(formatHMS(diff));
        }
      }
      $('#edit_jam_gangguan, #edit_jam_normal').on('change', recalcEditDuration);
    });

    function formatDateDMY(isoStr) {
      if (!isoStr) return '-';
      const p = isoStr.split('-');
      if (p.length === 3) return p[2] + '/' + p[1] + '/' + p[0];
      return isoStr;
    }

    // View Modal
    $(document).on('click', '.btn-view', function() {
      const id = $(this).data('id');
      const d = fcoData[id];
      if (!d) return;

      const isBelum = !!d._is_belum;
      const statusLabel = d.status_kode_j ? d.status_kode_j : (isBelum ? 'BELUM ADA KODE J' : d.kode_j_apkt);

      $('#view_badge_kode').text(d.kode_j_apkt ? ('Kode J: ' + d.kode_j_apkt) : ('ID FCO: #' + d.id));
      $('#view_badge_status')
        .text(statusLabel)
        .removeClass('badge-kode-ada badge-kode-belum')
        .addClass(isBelum ? 'badge-kode-belum' : 'badge-kode-ada');
      $('#view_badge_durasi').text('Lama Gguan: ' + (d.lama_gguan || '-'));
      $('#view_badge_switching').text(d.switching || 'CO Trafo');

      $('#view_up3').text(d.up3 || '-');
      $('#view_ulp').text(d.ulp || '-');
      $('#view_penyulang').text(d.penyulang || '-');
      $('#view_fco').text(d.fco_branch_trafo || '-');

      $('#view_tanggal').text(formatDateDMY(d.tanggal));
      $('#view_jam_gangguan').text(d.jam_gangguan || '-');
      $('#view_jam_normal').text(d.jam_normal || '-');
      $('#view_jumlah_pelanggan').text((d.jumlah_pelanggan !== null && d.jumlah_pelanggan !== '') ? d.jumlah_pelanggan : '-');

      $('#view_tgl_entry').text(d.tanggal_entry_kode_j || '-');
      $('#view_penyebab').text(d.keterangan_penyebab || '-');
      $('#view_keterangan').text(d.keterangan || '-');

      $('#btnSwitchToEdit').data('id', id);

      var modal = new bootstrap.Modal(document.getElementById('viewModal'));
      modal.show();
      scrollToModalInIframe();
    });

    const penyulangCodeMap = <?php echo json_encode($penyulang_code_map); ?>;

    function setSelectValFco($sel, val) {
      let v = String(val || '').trim();
      if (!v) { $sel.val(''); return; }
      const up = v.toUpperCase();
      if (penyulangCodeMap[up]) {
        v = penyulangCodeMap[up];
      }
      const compact = v.toUpperCase().replace(/\s+/g, '');
      let matched = null;
      $sel.find('option').each(function() {
        const opt = $(this).val().toUpperCase();
        if (opt === v.toUpperCase() || opt.replace(/\s+/g, '') === compact) {
          matched = $(this).val();
          return false;
        }
      });
      if (matched !== null) {
        $sel.val(matched);
      } else {
        $sel.append($('<option>', { value: v, text: v }));
        $sel.val(v);
      }
    }

    function openEditModalById(id) {
      const d = fcoData[id];
      if (!d) return;

      $('#edit_id').val(d.id);
      $('#edit_kode_j_apkt').val(d.kode_j_apkt || '');
      $('#edit_tanggal').val(d.tanggal || '');
      $('#edit_up3').val(d.up3 || '');
      setSelectValFco($('#edit_ulp'), d.ulp || '');
      setSelectValFco($('#edit_penyulang'), d.penyulang || '');
      $('#edit_fco_branch_trafo').val(d.fco_branch_trafo || '');
      $('#edit_jam_gangguan').val(d.jam_gangguan || '');
      $('#edit_jam_normal').val(d.jam_normal || '');
      $('#edit_lama_gguan').val(d.lama_gguan || '');
      $('#edit_status_kode_j').val(d.status_kode_j || '');
      $('#edit_jumlah_pelanggan').val((d.jumlah_pelanggan !== null && d.jumlah_pelanggan !== undefined) ? d.jumlah_pelanggan : '');
      $('#edit_tanggal_entry_kode_j').val(d.tanggal_entry_kode_j || '');
      $('#edit_keterangan_penyebab').val(d.keterangan_penyebab || '');
      $('#edit_keterangan').val(d.keterangan || '');
      setSelectValFco($('#edit_switching'), d.switching || 'CO Trafo');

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
        title: 'Hapus data FCO ini?',
        text: 'Data FCO yang dihapus tidak dapat dikembalikan!',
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
