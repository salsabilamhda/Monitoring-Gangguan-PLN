<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
        <title>Zoter - Responsive Bootstrap 4 Admin Dashboard</title>
        <meta content="Admin Dashboard" name="description" />
        <meta content="Mannatthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        <link rel="shortcut icon" href="assets/images/favicon.ico">
        <link href="assets/plugins/timepicker/tempusdominus-bootstrap-4.css" rel="stylesheet" />
        <link href="assets/plugins/timepicker/bootstrap-material-datetimepicker.css" rel="stylesheet">
        <link href="assets/plugins/clockpicker/jquery-clockpicker.min.css" rel="stylesheet" />
        <link href="assets/plugins/colorpicker/asColorPicker.min.css" rel="stylesheet" type="text/css" />
        <link href="assets/plugins/select2/select2.min.css" rel="stylesheet" type="text/css" />
        
        <link href="assets/plugins/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css" rel="stylesheet">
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
    function resizeIframe(obj) {
      if (obj && obj.contentWindow && obj.contentWindow.document) {
        var wrapper = obj.contentWindow.document.getElementById('content-wrapper');
        if (wrapper) {
          obj.style.height = (wrapper.scrollHeight + 40) + 'px';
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

    <h4 class="page-title">Rekap Gangguan Kode J</h4>
    <form action="monit_kodej.php" target="frame23" method="POST" enctype="multipart/form-data">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 col-12 mb-3">
                    <h6 class="sub-title mb-3">Range Tanggal</h6>
                    <div class="input-daterange input-group" id="date-range">
                        <input type="text" class="form-control" required="" name="tglawal" placeholder="Start Date" value="<?php echo date('m/d/Y'); ?>" />
                        <input type="text" class="form-control" required="" name="tglakhir" placeholder="End Date" value="<?php echo date('m/d/Y'); ?>" />
                    </div>
                    <?php
                    include_once "connect.php";
                    include_once "kodej_helper.php";
                    ensureRekapKodeJTable();
                    $q_last = @mysql_query("SELECT DATE_FORMAT(MAX(tglgangguan), '%d/%m/%Y') as last_date FROM rekap_gangguan_kode_j WHERE UPPER(LEFT(TRIM(kodegangguan), 1)) = 'J'");
                    $last_date = ($q_last && $r_last = @mysql_fetch_assoc($q_last)) ? $r_last['last_date'] : '';
                    if (!empty($last_date)) {
                        echo "<small class='text-muted mt-1 d-block'><i class='fa fa-info-circle text-primary'></i> Data gangguan terakhir tercatat: <b>{$last_date}</b></small>";
                    }
                    ?>
                </div>
                <div class="col-md-6 col-12 mb-3">
                    <h6 class="sub-title mb-3">Pilih Unit</h6>
                    <select class="select2 form-control custom-select" name="unit" required style="width: 100%;">
                        <option value=""></option>
                        <?php
                        include_once "connect.php";
                        $v = mysql_query("select * from kodeunit ORDER BY CASE WHEN uraian LIKE '%UP3%' THEN 0 ELSE 1 END, uraian ASC");
                        while($vata = mysql_fetch_object($v))
                        {
                            $is_sel = (stripos($vata->uraian, 'UP3') !== false || $vata->kodeunit == '5125' || $vata->kodeunit == '5152') ? 'selected' : '';
                            echo "<option value='{$vata->kodeunit}' {$is_sel}>{$vata->uraian}</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Pilih</button>
        </div>
    </div>
    </form>  
                                      <div style="width: 100%; margin: 10px 0 0 0; overflow: hidden;">
                                          <iframe onload="resizeIframe(this)" allowTransparency="true" frameborder="0" scrolling="no" style="width:100%; border:none;" name="frame23" src="monit_kodej.php" ></iframe>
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
        <script>
        $('#date-format').bootstrapMaterialDatePicker({
    format: 'YYYY-MM-DD HH:mm',
    lang: 'en',              // Bahasa
    weekStart: 1,            // Senin sebagai awal minggu
    cancelText: 'Batal',
    nowButton: true,
    switchOnClick: true,
    time: true,
    date: true
});
 $('#date-format2').bootstrapMaterialDatePicker({
    format: 'YYYY-MM-DD HH:mm',
    lang: 'en',              // Bahasa
    weekStart: 1,            // Senin sebagai awal minggu
    cancelText: 'Batal',
    nowButton: true,
    switchOnClick: true,
    time: true,
    date: true
});

          </script>
        <!-- Plugins Init js -->
        <script src="assets/pages/form-advanced.js"></script>
         
        <!-- App js -->
        <script src="assets/js/app.js"></script>

    </body>
</html>
