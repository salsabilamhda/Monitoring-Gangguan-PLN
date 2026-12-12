<?php
require_once __DIR__ . '/proses_monitoring_all.php';

// Ambil rentang tanggal_lapor dari data_monitoring_all
$min_mdy = date('m/01/Y');
$max_mdy = date('m/d/Y');
$last_date = '';

$q_range = @mysql_query("SELECT 
    DATE_FORMAT(MIN(DATE(tanggal_lapor)), '%m/%d/%Y') AS min_mdy,
    DATE_FORMAT(MAX(DATE(tanggal_lapor)), '%m/%d/%Y') AS max_mdy,
    DATE_FORMAT(MAX(DATE(tanggal_lapor)), '%d/%m/%Y') AS last_dmy,
    MAX(DATE(tanggal_lapor)) AS max_iso
    FROM data_monitoring_all");
if ($q_range && $r_range = @mysql_fetch_assoc($q_range)) {
    if (!empty($r_range['min_mdy'])) {
        $min_mdy = $r_range['min_mdy'];
    }
    if (!empty($r_range['max_iso'])) {
        $max_mdy = ($r_range['max_iso'] > date('Y-m-d')) ? $r_range['max_mdy'] : date('m/d/Y');
        $last_date = $r_range['last_dmy'];
    }
}

// Ambil daftar Posko dari data_monitoring_all dan kodeunit
$posko_list = [];
$qp = @mysql_query("SELECT DISTINCT posko FROM data_monitoring_all WHERE posko IS NOT NULL AND posko != '' ORDER BY posko ASC");
if ($qp) {
    while ($rp = @mysql_fetch_assoc($qp)) {
        if (!in_array($rp['posko'], $posko_list, true)) {
            $posko_list[] = $rp['posko'];
        }
    }
}
$qu = @mysql_query("SELECT DISTINCT uraian FROM kodeunit WHERE uraian != '' ORDER BY kodeunit ASC");
if ($qu) {
    while ($ru = @mysql_fetch_assoc($qu)) {
        $posko_name = (stripos($ru['uraian'], 'POSKO') === 0) ? $ru['uraian'] : ('POSKO ' . $ru['uraian']);
        if (!in_array($posko_name, $posko_list, true)) {
            $posko_list[] = $posko_name;
        }
    }
}

// Ambil daftar Status unik
$status_options = [
    'Lapor', 'Lapor (Kwh Periksa)', 'Lapor (Lapor Ulang)', 'Lapor (Cancel WO)',
    'Penugasan Regu', 'Dalam Perjalanan', 'Dalam Pengerjaan', 'Menunggu Konfirmasi',
    'Selesai', 'Selesai(GANGGUAN SISTEM)', 'Selesai(PEMADAMAN MELUAS)', 'Selesai(PEMADAMAN TERENCANA)', 'Dibatalkan'
];
$qst = @mysql_query("SELECT DISTINCT status FROM data_monitoring_all WHERE status IS NOT NULL AND status != '' ORDER BY status ASC");
if ($qst) {
    while ($rst = @mysql_fetch_assoc($qst)) {
        if (!in_array($rst['status'], $status_options, true)) {
            $status_options[] = $rst['status'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
        <title>Rekap Monitoring All - Monitoring Gangguan</title>
        <meta content="Admin Dashboard" name="description" />
        <meta content="Mannatthemes" name="author" />

        <link rel="shortcut icon" href="assets/images/favicon.ico">
        <link href="assets/plugins/timepicker/tempusdominus-bootstrap-4.css" rel="stylesheet" />
        <link href="assets/plugins/timepicker/bootstrap-material-datetimepicker.css" rel="stylesheet">
        <link href="assets/plugins/clockpicker/jquery-clockpicker.min.css" rel="stylesheet" />
        <link href="assets/plugins/colorpicker/asColorPicker.min.css" rel="stylesheet" type="text/css" />
        <link href="assets/plugins/select2/select2.min.css" rel="stylesheet" type="text/css" />

        <link href="assets/plugins/bootstrap-colorpicker/js/bootstrap-colorpicker.min.css" rel="stylesheet">
        <link href="assets/plugins/bootstrap-datepicker/css/bootstrap-datepicker.min.css" rel="stylesheet">
        <link href="assets/plugins/bootstrap-touchspin/css/jquery.bootstrap-touchspin.min.css" rel="stylesheet" />
        <link href="assets/css/bootstrap.min.css" rel="stylesheet" type="text/css">
        <link href="assets/css/icons.css" rel="stylesheet" type="text/css">
        <link href="assets/css/style.css" rel="stylesheet" type="text/css">
        <style>
            .content {
                display: none;
            }
            .content.active {
                display: block;
            }
            body {
                padding: 0px 10px !important;
                background-color: #f4f6f9 !important;
            }
            .page-title {
                margin-top: 5px !important;
                margin-bottom: 10px !important;
            }
            .card {
                margin-bottom: 10px !important;
            }
        </style>
        <script>
            function resizeIframe(obj, minHeight) {
                if (obj && obj.contentWindow && obj.contentWindow.document) {
                    var wrapper = obj.contentWindow.document.getElementById('content-wrapper');
                    if (wrapper) {
                        var h = wrapper.scrollHeight + 40;
                        if (minHeight && h < minHeight) {
                            h = minHeight;
                        }
                        obj.style.height = h + 'px';
                    }
                }
            }
            window.addEventListener('resize', function() {
                var iframe = document.getElementsByName('frame23')[0];
                if (iframe) resizeIframe(iframe);
            });
        </script>
    </head>

    <body class="fixed-left">

        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h4 class="page-title">Rekap Monitoring All</h4>
            <a href="insertmonitoringall.php" class="btn btn-sm btn-outline-primary mb-2">
                <i class="mdi mdi-plus-circle-outline"></i> Tambah Data (Insert Monitoring All)
            </a>
        </div>

        <form action="monit_monitoring_all.php" target="frame23" method="POST">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-5 col-12 mb-3">
                            <h6 class="sub-title mb-3">Range Tanggal Lapor</h6>
                            <div class="input-daterange input-group" id="date-range">
                                <input type="text" class="form-control" required name="tglawal" placeholder="Start Date" value="<?php echo htmlspecialchars($min_mdy); ?>" />
                                <input type="text" class="form-control" required name="tglakhir" placeholder="End Date" value="<?php echo htmlspecialchars($max_mdy); ?>" />
                            </div>
                            <?php if (!empty($last_date)): ?>
                                <small class="text-muted mt-1 d-block">
                                    <i class="fa fa-info-circle text-primary"></i> Data Monitoring All terakhir tercatat: <b><?php echo htmlspecialchars($last_date); ?></b>
                                </small>
                            <?php else: ?>
                                <small class="text-muted mt-1 d-block">
                                    <i class="fa fa-info-circle text-secondary"></i> Belum ada data Monitoring All tercatat pada database.
                                </small>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-4 col-12 mb-3">
                            <h6 class="sub-title mb-3">Pilih Posko / Unit</h6>
                            <select class="select2 form-control custom-select" name="posko" style="width: 100%;">
                                <option value="ALL" selected>Semua Posko / Unit</option>
                                <?php foreach ($posko_list as $pk): ?>
                                    <option value="<?php echo htmlspecialchars($pk); ?>"><?php echo htmlspecialchars($pk); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3 col-12 mb-3">
                            <h6 class="sub-title mb-3">Status Laporan</h6>
                            <select class="form-control custom-select" name="status_filter" style="width: 100%; height: 38px;">
                                <option value="ALL" selected>Semua Status</option>
                                <option value="__PROSES__">Dalam Proses / Lapor (Semua)</option>
                                <option value="__SELESAI__">Selesai (Semua Kategori)</option>
                                <optgroup label="Status Spesifik">
                                    <?php foreach ($status_options as $st): ?>
                                        <option value="<?php echo htmlspecialchars($st); ?>"><?php echo htmlspecialchars($st); ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block">Pilih</button>
                </div>
            </div>
        </form>

        <div style="width: 100%; margin: 10px 0 0 0; overflow: hidden;">
            <iframe onload="resizeIframe(this)" allowTransparency="true" frameborder="0" scrolling="no" style="width:100%; border:none;" name="frame23" src="monit_monitoring_all.php"></iframe>
        </div>

        <!-- jQuery  -->
        <script src="assets/js/jquery.min.js"></script>
        <script src="assets/js/popper.min.js"></script>
        <script src="assets/js/bootstrap.min.js"></script>
        <script src="assets/js/modernizr.min.js"></script>
        <script src="assets/js/detect.js"></script>
        <script src="assets/js/fastclick.js"></script>
        <script src="assets/js/jquery.blockUI.js"></script>
        <script src="assets/js/waves.js"></script>
        <script src="assets/js/jquery.nicescroll.js"></script>

        <!-- Plugins js -->
        <script src="assets/plugins/timepicker/moment.js"></script>
        <script src="assets/plugins/timepicker/tempusdominus-bootstrap-4.js"></script>
        <script src="assets/plugins/timepicker/bootstrap-material-datetimepicker.js"></script>
        <script src="assets/plugins/clockpicker/jquery-clockpicker.min.js"></script>
        <script src="assets/plugins/colorpicker/jquery-asColor.js" type="text/javascript"></script>
        <script src="assets/plugins/colorpicker/jquery-asGradient.js" type="text/javascript"></script>
        <script src="assets/plugins/colorpicker/jquery-asColorPicker.min.js" type="text/javascript"></script>
        <script src="assets/plugins/select2/select2.min.js" type="text/javascript"></script>

        <script src="assets/plugins/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js"></script>
        <script src="assets/plugins/bootstrap-datepicker/js/bootstrap-datepicker.min.js"></script>
        <script src="assets/plugins/bootstrap-maxlength/bootstrap-maxlength.min.js" type="text/javascript"></script>
        <script src="assets/plugins/bootstrap-touchspin/js/jquery.bootstrap-touchspin.min.js" type="text/javascript"></script>
        <!-- Plugins Init js -->
        <script src="assets/pages/form-advanced.js"></script>

        <!-- App js -->
        <script src="assets/js/app.js"></script>
    </body>
</html>
