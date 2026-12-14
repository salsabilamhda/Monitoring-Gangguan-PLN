<?php
require_once __DIR__ . '/rekap_tm_helper.php';

$rule = get_pengaturan_rekap_tm();
$rule_nilai_disp = rtrim(rtrim(number_format((float)$rule['nilai_batas'], 4, ',', ''), '0'), ',');
if ($rule_nilai_disp === '') $rule_nilai_disp = '0';

// Cari rentang tanggal awal & akhir dari Monitoring All (No. Lapor J%) serta fallback dari Rekap Kode J / FCO
$min_iso = '';
$max_iso = '';
$count_ma_kodej = 0;

$q_ma = @mysql_query("SELECT 
    COUNT(*) AS cnt,
    MIN(DATE(COALESCE(tanggal_padam, tanggal_lapor))) AS min_d,
    MAX(DATE(COALESCE(tanggal_padam, tanggal_lapor))) AS max_d
    FROM data_monitoring_all
    WHERE UPPER(LEFT(TRIM(no_lapor), 1)) = 'J'");
if ($q_ma && $r_ma = @mysql_fetch_assoc($q_ma)) {
    $count_ma_kodej = (int)$r_ma['cnt'];
    if ($count_ma_kodej > 0) {
        $min_iso = $r_ma['min_d'];
        $max_iso = $r_ma['max_d'];
    }
}

if ($min_iso === '' || $max_iso === '') {
    $q_kj = @mysql_query("SELECT MIN(DATE(tglgangguan)) AS min_d, MAX(DATE(tglgangguan)) AS max_d
                          FROM rekap_gangguan_kode_j
                          WHERE UPPER(LEFT(TRIM(kodegangguan), 1)) = 'J'");
    if ($q_kj && $r_kj = @mysql_fetch_assoc($q_kj)) {
        if (!empty($r_kj['min_d'])) $min_iso = $r_kj['min_d'];
        if (!empty($r_kj['max_d'])) $max_iso = $r_kj['max_d'];
    }
}

$min_mdy = ($min_iso !== '') ? date('m/d/Y', strtotime($min_iso)) : date('m/01/Y');
$max_mdy = ($max_iso !== '' && $max_iso > date('Y-m-d')) ? date('m/d/Y', strtotime($max_iso)) : date('m/d/Y');
$last_dmy = ($max_iso !== '') ? date('d/m/Y', strtotime($max_iso)) : '';
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
        <title>Rekap Gangguan TM - Monitoring Gangguan</title>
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
            <h4 class="page-title">Rekap Gangguan TM</h4>
            <small class="text-muted mb-2">
                <i class="mdi mdi-information-outline text-primary"></i>
                VLOOKUP Bertingkat: <b>Rekap Kode J</b> &rarr; <b>Rekap FCO</b> &rarr; <b>Rekap Monitoring All</b>
            </small>
        </div>

        <form action="monit_gangguan_tm.php" target="frame23" method="POST">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 col-12 mb-3">
                            <h6 class="sub-title mb-3">Range Tanggal</h6>
                            <div class="input-daterange input-group" id="date-range">
                                <input type="text" class="form-control" required name="tglawal" placeholder="Start Date" value="<?php echo htmlspecialchars($min_mdy); ?>" />
                                <input type="text" class="form-control" required name="tglakhir" placeholder="End Date" value="<?php echo htmlspecialchars($max_mdy); ?>" />
                            </div>
                            <?php if (!empty($last_dmy)): ?>
                                <small class="text-muted mt-1 d-block">
                                    <i class="fa fa-info-circle text-primary"></i> Data terakhir tercatat: <b><?php echo htmlspecialchars($last_dmy); ?></b>
                                </small>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3 col-12 mb-3">
                            <h6 class="sub-title mb-3">Pilih ULP</h6>
                            <select class="select2 form-control custom-select" name="ulp" style="width: 100%;">
                                <option value="ALL" selected>Semua ULP (UP3 Ponorogo)</option>
                                <option value="PONOROGO">PONOROGO</option>
                                <option value="TRENGGALEK">TRENGGALEK</option>
                                <option value="PACITAN">PACITAN</option>
                                <option value="BALONG">BALONG</option>
                            </select>
                        </div>

                        <div class="col-md-2 col-12 mb-3">
                            <h6 class="sub-title mb-3">Kategori</h6>
                            <select class="form-control custom-select" name="kategori" style="width: 100%; height: 38px;">
                                <option value="ALL" selected>Semua Kategori</option>
                                <option value="Permanen">Permanen</option>
                                <option value="Temporer">Temporer</option>
                            </select>
                        </div>

                        <div class="col-md-3 col-12 mb-3">
                            <h6 class="sub-title mb-3">Sumber No. Gangguan TM</h6>
                            <select class="form-control custom-select" name="sumber_baris" style="width: 100%; height: 38px;">
                                <option value="MONITORING_ALL" selected>Rekap Monitoring All (Rumus Excel)</option>
                                <option value="GABUNGAN">Gabungan Semua Rekap (Monit All + Kode J + FCO)</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block">Pilih</button>
                </div>
            </div>
        </form>

        <div style="width: 100%; margin: 10px 0 0 0; overflow: hidden;">
            <iframe onload="resizeIframe(this)" allowTransparency="true" frameborder="0" scrolling="no" style="width:100%; border:none;" name="frame23" src="monit_gangguan_tm.php"></iframe>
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
