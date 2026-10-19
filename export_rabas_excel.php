<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
include "connect.php";

$filter_ulp = isset($_GET['filter_ulp']) ? trim($_GET['filter_ulp']) : '';
$tgl_awal = isset($_GET['tgl_awal']) ? trim($_GET['tgl_awal']) : '';
$tgl_akhir = isset($_GET['tgl_akhir']) ? trim($_GET['tgl_akhir']) : '';

$conditions = [];
$ulp_label = "Semua ULP (Ponorogo, Balong, Pacitan, Trenggalek)";

if (!empty($filter_ulp) && $filter_ulp !== 'ALL') {
    $conditions[] = "ulp = '" . mysql_real_escape_string($filter_ulp) . "'";
    $ulp_label = "ULP " . htmlspecialchars($filter_ulp);
}

if (!empty($tgl_awal)) {
    $conditions[] = "tanggal >= '" . mysql_real_escape_string($tgl_awal) . "'";
}
if (!empty($tgl_akhir)) {
    $conditions[] = "tanggal <= '" . mysql_real_escape_string($tgl_akhir) . "'";
}

$where_clause = "";
if (count($conditions) > 0) {
    $where_clause = "WHERE " . implode(" AND ", $conditions);
}

$query = @mysql_query("SELECT * FROM data_rabas_tebang $where_clause ORDER BY tanggal DESC, id DESC");

// Helper tanggal bahasa Indonesia
$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$tgl_cetak = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y');

// Nama file export
$file_suffix = (!empty($filter_ulp) && $filter_ulp !== 'ALL') ? "_" . preg_replace('/[^A-Za-z0-9]/', '', $filter_ulp) : "";
$filename = "Laporan_Rabas_Tebang_Potong" . $file_suffix . "_" . date('Ymd_His') . ".xls";

// Header HTTP untuk download file Excel
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" 
      xmlns:x="urn:schemas-microsoft-com:office:excel" 
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
  <!--[if gte mso 9]>
  <xml>
    <x:ExcelWorkbook>
      <x:ExcelWorksheets>
        <x:ExcelWorksheet>
          <x:Name>Rabas Tebang Potong</x:Name>
          <x:WorksheetOptions>
            <x:DisplayGridlines/>
            <x:FitToPage/>
          </x:WorksheetOptions>
        </x:ExcelWorksheet>
      </x:ExcelWorksheets>
    </x:ExcelWorkbook>
  </xml>
  <![endif]-->
  <style>
    body {
      font-family: 'Calibri', 'Arial', sans-serif;
      font-size: 11pt;
    }
    .header-company {
      font-size: 13pt;
      font-weight: bold;
      color: #1e3a8a;
      text-align: center;
    }
    .header-title {
      font-size: 12pt;
      font-weight: bold;
      color: #0f172a;
      text-align: center;
    }
    .header-meta {
      font-size: 9.5pt;
      color: #475569;
      text-align: center;
      font-style: italic;
    }
    table {
      border-collapse: collapse;
      width: 100%;
    }
    th, td {
      border: 0.5pt solid #000000;
      padding: 6px 8px;
      vertical-align: middle;
    }
    /* Header Kolom Utama */
    .th-main {
      background-color: #242c6d;
      color: #ffffff;
      font-weight: bold;
      text-align: center;
      font-size: 10.5pt;
    }
    .th-rabas {
      background-color: #2f65b9;
      color: #ffffff;
      font-weight: bold;
      text-align: center;
      font-size: 10.5pt;
    }
    .th-tebang {
      background-color: #ea7326;
      color: #ffffff;
      font-weight: bold;
      text-align: center;
      font-size: 10.5pt;
    }
    .th-potong {
      background-color: #64748b;
      color: #ffffff;
      font-weight: bold;
      text-align: center;
      font-size: 10.5pt;
    }
    /* Sub Header Kolom */
    .sub-rabas {
      background-color: #ebf3ff;
      color: #1e40af;
      font-weight: bold;
      text-align: center;
      font-size: 10pt;
    }
    .sub-tebang {
      background-color: #fff4ea;
      color: #9a3412;
      font-weight: bold;
      text-align: center;
      font-size: 10pt;
    }
    .sub-potong {
      background-color: #f1f5f9;
      color: #334155;
      font-weight: bold;
      text-align: center;
      font-size: 10pt;
    }
    /* Cell Formatting */
    .text-center {
      text-align: center;
    }
    .text-left {
      text-align: left;
    }
    .text-right {
      text-align: right;
    }
    .row-even {
      background-color: #ffffff;
    }
    .row-odd {
      background-color: #f8fafc;
    }
    .cell-number {
      mso-number-format: "\#\,\#\#0";
      text-align: right;
      font-weight: 600;
    }
    .cell-date {
      mso-number-format: "dd\/mm\/yyyy";
      text-align: center;
    }
    .cell-text {
      mso-number-format: "\@";
    }
    /* Total & Summary */
    .total-header {
      background-color: #e2e8f0;
      color: #0f172a;
      font-weight: bold;
      text-align: center;
      font-size: 10pt;
    }
    .total-rabas {
      background-color: #ebf3ff;
      color: #1e40af;
      font-weight: bold;
      text-align: right;
      mso-number-format: "\#\,\#\#0";
    }
    .total-tebang {
      background-color: #fff4ea;
      color: #9a3412;
      font-weight: bold;
      text-align: right;
      mso-number-format: "\#\,\#\#0";
    }
    .total-potong {
      background-color: #f1f5f9;
      color: #334155;
      font-weight: bold;
      text-align: right;
      mso-number-format: "\#\,\#\#0";
    }
  </style>
</head>
<body>

  <!-- Judul Laporan -->
  <table>
    <tr>
      <td colspan="9" class="header-company" style="border:none;">PT PLN (PERSERO) UP3 PONOROGO</td>
    </tr>
    <tr>
      <td colspan="9" class="header-title" style="border:none;">REKAPITULASI DATA PEKERJAAN ROW (RABAS, TEBANG, DAN POTONG POHON)</td>
    </tr>
    <tr>
      <td colspan="9" class="header-meta" style="border:none;">Unit Layanan: <?php echo $ulp_label; ?> &bull; Waktu Cetak: <?php echo $tgl_cetak . ' ' . date('H:i'); ?> WIB</td>
    </tr>
    <tr>
      <td colspan="9" style="border:none; height: 12px;"></td>
    </tr>
  </table>

  <!-- Tabel Data Rabas, Tebang, dan Potong -->
  <table>
    <thead>
      <tr>
        <th rowspan="2" class="th-main" style="width: 45px;">No</th>
        <th rowspan="2" class="th-main" style="width: 100px;">Tanggal</th>
        <th rowspan="2" class="th-main" style="width: 110px;">ULP</th>
        <th colspan="2" class="th-rabas" style="width: 220px;">Rabas</th>
        <th colspan="2" class="th-tebang" style="width: 220px;">Tebang</th>
        <th colspan="2" class="th-potong" style="width: 220px;">Potong</th>
      </tr>
      <tr>
        <th class="sub-rabas" style="width: 150px;">Penyulang</th>
        <th class="sub-rabas" style="width: 70px;">Vol (titik)</th>
        <th class="sub-tebang" style="width: 150px;">Penyulang</th>
        <th class="sub-tebang" style="width: 70px;">Vol (titik)</th>
        <th class="sub-potong" style="width: 150px;">Penyulang</th>
        <th class="sub-potong" style="width: 70px;">Vol (Titik)</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $no = 1;
      $tot_rabas = 0;
      $tot_tebang = 0;
      $tot_potong = 0;

      if ($query && mysql_num_rows($query) > 0):
        while ($row = mysql_fetch_assoc($query)):
          $row_class = ($no % 2 === 0) ? 'row-odd' : 'row-even';
          $tgl_formatted = date('d/m/Y', strtotime($row['tanggal']));
          
          $vr = (int)$row['vol_rabas'];
          $vt = (int)$row['vol_tebang'];
          $vp = (int)$row['vol_potong'];

          $tot_rabas += $vr;
          $tot_tebang += $vt;
          $tot_potong += $vp;
      ?>
        <tr class="<?php echo $row_class; ?>">
          <td class="text-center cell-text"><?php echo $no++; ?></td>
          <td class="cell-date"><?php echo $tgl_formatted; ?></td>
          <td class="text-center cell-text" style="font-weight: bold;"><?php echo htmlspecialchars($row['ulp']); ?></td>
          
          <!-- Rabas -->
          <td class="text-left cell-text"><?php echo htmlspecialchars($row['penyulang_rabas']) ?: '-'; ?></td>
          <td class="cell-number" style="color: #1e40af;"><?php echo $vr; ?></td>
          
          <!-- Tebang -->
          <td class="text-left cell-text"><?php echo htmlspecialchars($row['penyulang_tebang']) ?: '-'; ?></td>
          <td class="cell-number" style="color: #9a3412;"><?php echo $vt; ?></td>
          
          <!-- Potong -->
          <td class="text-left cell-text"><?php echo htmlspecialchars($row['penyulang_potong']) ?: '-'; ?></td>
          <td class="cell-number" style="color: #334155;"><?php echo $vp; ?></td>
        </tr>
      <?php 
        endwhile;
      else:
      ?>
        <tr>
          <td colspan="9" class="text-center" style="padding: 15px; color: #64748b; font-style: italic;">
            Tidak ada data pekerjaan rabas, tebang, atau potong yang sesuai.
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
    <tfoot>
      <!-- Baris Total Per Kategori -->
      <tr>
        <th colspan="3" class="total-header">TOTAL VOLUME</th>
        <th class="total-header" style="text-align: right; font-size: 9pt; color: #475569;">Total Rabas:</th>
        <th class="total-rabas"><?php echo $tot_rabas; ?></th>
        <th class="total-header" style="text-align: right; font-size: 9pt; color: #475569;">Total Tebang:</th>
        <th class="total-tebang"><?php echo $tot_tebang; ?></th>
        <th class="total-header" style="text-align: right; font-size: 9pt; color: #475569;">Total Potong:</th>
        <th class="total-potong"><?php echo $tot_potong; ?></th>
      </tr>
    </tfoot>
  </table>

</body>
</html>
