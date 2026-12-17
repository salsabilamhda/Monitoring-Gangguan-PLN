<?php
require_once __DIR__ . '/connect.php';
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
        <title>Monit Gangguan</title>
        <meta content="Admin Dashboard" name="description" />
        <meta content="Mannatthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

      <!--  <link rel="shortcut icon" href="assets/images/favicon.ico">-->

        <link href="assets/css/bootstrap.min.css" rel="stylesheet" type="text/css">
        <link href="assets/css/icons.css" rel="stylesheet" type="text/css">
        <link href="assets/css/style.css?v=<?php echo time(); ?>" rel="stylesheet" type="text/css">
        <style>
            html, body, #wrapper {
                width: 100vw !important;
                max-width: 100vw !important;
                height: 100% !important;
                overflow: hidden !important;
                margin: 0 !important;
                padding: 0 !important;
                box-sizing: border-box !important;
            }
            .content-page {
                margin-left: 240px;
                width: calc(100vw - 240px);
                max-width: calc(100vw - 240px);
                height: 100vh !important;
                overflow: hidden !important;
                float: left !important;
                box-sizing: border-box !important;
                transition: all 0.3s ease;
            }
            #wrapper.enlarged .content-page {
                margin-left: 0 !important;
                width: 100vw !important;
                max-width: 100vw !important;
            }
            @media (max-width: 768px) {
                .content-page {
                    margin-left: 0 !important;
                    width: 100vw !important;
                    max-width: 100vw !important;
                }
            }
            
            /* Responsive layout for Split Screen on Laptop / Tablet */
            @media (min-width: 769px) and (max-width: 1150px) {
                .left.side-menu {
                    margin-left: -240px !important;
                    transition: all 0.3s ease;
                }
                .content-page {
                    margin-left: 0 !important;
                    width: 100vw !important;
                    max-width: 100vw !important;
                }
                /* Show sidebar and shift content when toggled (.enlarged) */
                #wrapper.enlarged .left.side-menu {
                    margin-left: 0 !important;
                    width: 240px !important;
                }
                #wrapper.enlarged .content-page {
                    margin-left: 240px !important;
                    width: calc(100vw - 240px) !important;
                    max-width: calc(100vw - 240px) !important;
                }
            }
            

            .content {
                width: 100% !important;
                height: 100% !important;
                overflow: hidden !important;
                padding: 0 !important;
                box-sizing: border-box !important;
            }
            .topbar {
                width: 100% !important;
                max-width: 100% !important;
                background-color: #242c6d !important;
                box-sizing: border-box !important;
            }
            .topbar-left, .left .topbar-left {
                height: 70px !important;
                min-height: 70px !important;
                max-height: 70px !important;
                line-height: 70px !important;
                background-color: #242c6d !important;
            }
            .navbar-custom {
                width: 100% !important;
                max-width: 100% !important;
                height: 70px !important;
                background-color: #242c6d !important;
                margin: 0 !important;
                padding: 0 20px !important;
                box-sizing: border-box !important;
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
            }
            .navbar-custom p {
                margin: 0 !important;
                line-height: 70px !important;
            }
        </style>
    </head>


    <body class="fixed-left">

        <!-- Loader dinonaktifkan agar tidak pernah menahan tampilan -->
        <div id="preloader" style="display:none !important;"><div id="status" style="display:none !important;"><div class="spinner"></div></div></div>

        <!-- Begin page -->
        <div id="wrapper">

            <!-- ========== Left Sidebar Start ========== -->
            <div class="left side-menu">
                <button type="button" class="button-menu-mobile button-menu-mobile-topbar open-left waves-effect">
                    <i class="ion-close"></i>
                </button>

                <!-- LOGO -->
                <div class="topbar-left" style="height: 70px !important; min-height: 70px !important; max-height: 70px !important; padding: 0 !important; margin: 0 !important; line-height: 70px !important; display: flex !important; align-items: center !important; justify-content: center !important; box-sizing: border-box !important;">
                    <div class="text-center" style="width: 100% !important; margin: 0 !important; padding: 0 !important;">
                        <a href="visualisasi.php" target="frame2367" class="logo" style="line-height: normal !important; margin: 0 !important; padding: 0 !important; display: block !important;">
                            <span style="color:white; font-size: 15px; font-weight: 600; display: inline-block; vertical-align: middle;">Monitoring Gangguan</span>
                        </a>
                    </div>
                </div>

                <div class="sidebar-inner niceScrollleft">

                    <div id="sidebar-menu">
                        <ul>
                            <li>
                                <a href="index.php" class="waves-effect" style="background: rgba(255,255,255,0.08); border-left: 3px solid #ffca28; margin-bottom: 5px;">
                                    <i class="mdi mdi-home"></i>
                                    <span> Portal Utama</span>
                                </a>
                            </li>
                            <li class="active">
                                <a href="visualisasi.php" target="frame2367" class="waves-effect active">
                                    <i class="mdi mdi-airplay"></i>
                                   <span> Dashboard Monitoring <!--<span class="badge badge-pill badge-primary float-right">7</span>--></span>
                                </a>
                            </li>

                         <!--   <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-layers"></i> <span> Advanced UI </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                                <ul class="list-unstyled">
                                    <li><a href="advanced-highlight.html">Highlight</a></li>
                                    <li><a href="advanced-rating.html">Rating</a></li>
                                    <li><a href="advanced-alertify.html">Alertify</a></li>
                                    <li><a href="advanced-rangeslider.html">Range Slider</a></li>
                                </ul>
                            </li>

                            <li>
                                <a href="calendar.html" class="waves-effect"><i class="mdi mdi-calendar-clock"></i><span> Calendar </span></a>
                            </li>-->

                            <li class="menu-title">Data Monitor</li>
                             <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-monitor"></i><span> Rekap</span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span> </a>
                                <ul class="list-unstyled">
                                    <li><a href="rekapharian.php" target="frame2367" class="waves-effect">Harian</a></li>
                                    <li><a href="rekapbulanan.php" target="frame2367" class="waves-effect">Bulanan</a></li>
                                    <li><a href="rekaptahunan.php" target="frame2367" class="waves-effect">Tahunan</a></li>
                                     <li><a href="rekapukurgardu.php" target="frame2367" class="waves-effect">Ukur Gardu</a></li>
                                </ul>
                            </li>
                            <?php if (is_admin()): ?>
                            <li>
                                <a href="entridata.php" target="frame2367" class="waves-effect"><i class="mdi mdi-database-plus"></i><span>Entri Data</span></a>
                            </li>
                              <li>
                                <a href="ukurgardu.php" target="frame2367" class="waves-effect"><i class="mdi mdi-database-plus"></i><span>Upload Ukur Gardu</span></a>
                            </li>
                            <li>
                                <a href="rabastebang.php" target="frame2367" class="waves-effect"><i class="mdi mdi-content-cut"></i><span>Rabas Tebang Potong</span></a>
                            </li>
                            <?php endif; ?>

                            <li class="menu-title">Kinerja</li>
                            <li>
                                <a href="dashboard_gangguan_tm.php" target="frame2367" class="waves-effect"><i class="mdi mdi-view-dashboard"></i><span> Dashboard Gangguan TM</span></a>
                            </li>
                            <?php if (is_admin()): ?>
                            <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-database-plus"></i><span> Insert</span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span> </a>
                                <ul class="list-unstyled">
                                    <li><a href="insertfco.php" target="frame2367" class="waves-effect">Insert FCO</a></li>
                                    <li><a href="insertmonitoringall.php" target="frame2367" class="waves-effect">Insert Monitoring All</a></li>
                                </ul>
                            </li>
                            <?php endif; ?>
                            <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-chart-bar"></i><span> Rekap</span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span> </a>
                                <ul class="list-unstyled">
                                    <li><a href="rekap_fco.php" target="frame2367" class="waves-effect">Rekap FCO</a></li>
                                    <li><a href="rekap_monitoring_all.php" target="frame2367" class="waves-effect">Rekap Monitoring All</a></li>
                                    <li><a href="rekap_gangguan_kodej.php" target="frame2367" class="waves-effect">Rekap Gangguan Kode J</a></li>
                                    <li><a href="rekap_gangguan_tm.php" target="frame2367" class="waves-effect">Rekap Gangguan TM</a></li>
                                </ul>
                            </li>
                          <!--  <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-bullseye"></i> <span> UI Elements </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                                <ul class="list-unstyled">
                                    <li><a href="ui-buttons.html">Buttons</a></li>
                                    <li><a href="ui-cards.html">Cards</a></li>
                                    <li><a href="ui-tabs-accordions.html">Tabs &amp; Accordions</a></li>
                                    <li><a href="ui-modals.html">Modals</a></li>
                                    <li><a href="ui-images.html">Images</a></li>
                                    <li><a href="ui-alerts.html">Alerts</a></li>
                                    <li><a href="ui-progressbars.html">Progress Bars</a></li>
                                    <li><a href="ui-dropdowns.html">Dropdowns</a></li>
                                    <li><a href="ui-lightbox.html">Lightbox</a></li>
                                    <li><a href="ui-navs.html">Navs</a></li>
                                    <li><a href="ui-pagination.html">Pagination</a></li>
                                    <li><a href="ui-popover-tooltips.html">Popover & Tooltips</a></li>
                                    <li><a href="ui-badge.html">Badge</a></li>
                                    <li><a href="ui-carousel.html">Carousel</a></li>
                                    <li><a href="ui-video.html">Video</a></li>
                                    <li><a href="ui-typography.html">Typography</a></li>
                                    <li><a href="ui-sweet-alert.html">Sweet-Alert</a></li>
                                    <li><a href="ui-grid.html">Grid</a></li>
                                </ul>
                            </li>

                            <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-clipboard-outline"></i><span> Forms </span> <span class="badge badge-pill badge-info float-right">8</span></a>
                                <ul class="list-unstyled">
                                    <li><a href="form-elements.html">Form Elements</a></li>
                                    <li><a href="form-validation.html">Form Validation</a></li>
                                    <li><a href="form-advanced.html">Form Advanced</a></li>
                                    <li><a href="form-editors.html">Form Editors</a></li>
                                    <li><a href="form-uploads.html">Form File Upload</a></li>
                                    <li><a href="form-mask.html">Form Mask</a></li>
                                    <li><a href="form-summernote.html">Summernote</a></li>
                                    <li><a href="form-xeditable.html">Form Xeditable</a></li>
                                </ul>
                            </li>

                            <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-gauge"></i><span> Charts </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                                <ul class="list-unstyled">
                                    <li><a href="charts-morris.html">Morris Chart</a></li>
                                    <li><a href="charts-chartist.html">Chartist Chart</a></li>
                                    <li><a href="charts-chartjs.html">Chartjs Chart</a></li>
                                    <li><a href="charts-flot.html">Flot Chart</a></li>
                                    <li><a href="charts-c3.html">C3 Chart</a></li>
                                    <li><a href="charts-other.html">Jquery Knob Chart</a></li>
                                </ul>
                            </li>

                            <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-cards-outline"></i> <span> Icons </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                                <ul class="list-unstyled">
                                    <li><a href="icons-material.html">Material Design</a></li>
                                    <li><a href="icons-ion.html">Ion Icons</a></li>
                                    <li><a href="icons-fontawesome.html">Font Awesome</a></li>
                                    <li><a href="icons-themify.html">Themify Icons</a></li>
                                    <li><a href="icons-dripicons.html">Dripicons</a></li>
                                    <li><a href="icons-typicons.html">Typicons Icons</a></li>
                                </ul>
                            </li>

                            <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-table"></i><span> Tables </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                                <ul class="list-unstyled">
                                    <li><a href="tables-basic.html">Basic Tables</a></li>
                                    <li><a href="tables-datatable.html">Data Table</a></li>
                                    <li><a href="tables-responsive.html">Responsive Table</a></li>
                                    <li><a href="tables-editable.html">Editable Table</a></li>
                                </ul>
                            </li>-->

                            <?php if (is_admin()): ?>
                            <li class="menu-title">Master Data</li>
                            <li>
                                <a href="masterunit.php" target="frame2367" class="waves-effect"><i class="mdi mdi-database"></i><span> Master Unit </span></a>
                            </li>
                            <li>
                                <a href="masterpenyulang.php" target="frame2367" class="waves-effect"><i class="mdi mdi-database"></i><span> Master Penyulang</span></a>
                            </li>
                            <li>
                                <a href="masterkeypoint.php" target="frame2367" class="waves-effect"><i class="mdi mdi-database"></i><span> Master Keypoint</span></a>
                            </li>
                             <li>
                                <a href="mastercuaca.php" target="frame2367" class="waves-effect"><i class="mdi mdi-database"></i><span> Master Cuaca</span></a>
                            </li>
                             <li>
                                <a href="masterjenisgangguan.php" target="frame2367" class="waves-effect"><i class="mdi mdi-database"></i><span> Master Jenis Gangguan</span></a>
                            </li>
                            <?php endif; ?>
                          <!--  <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-map-marker-multiple"></i><span> Maps </span> <span class="badge badge-pill badge-danger float-right">2</span></a>
                                <ul class="list-unstyled">
                                    <li><a href="maps-google.html"> Google Map</a></li>
                                    <li><a href="maps-vector.html"> Vector Map</a></li>
                                </ul>
                            </li>

                            <li class="has_sub">
                                <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-google-pages"></i><span> Pages </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                                <ul class="list-unstyled">
                                    <li><a href="pages-login.html">Login</a></li>
                                    <li><a href="pages-register.html">Register</a></li>
                                    <li><a href="pages-recoverpw.html">Recover Password</a></li>
                                    <li><a href="pages-lock-screen.html">Lock Screen</a></li>
                                    <li><a href="pages-blank.html">Blank Page</a></li>
                                    <li><a href="pages-404.html">Error 404</a></li>
                                    <li><a href="pages-500.html">Error 500</a></li>
                                </ul>
                            </li>-->

                        </ul>
                    </div>
                    <div class="clearfix"></div>
                </div> <!-- end sidebarinner -->
            </div>
            <!-- Left Sidebar End -->

            <!-- Start right Content here -->

            <div class="content-page">
                <!-- Start content -->
                <div class="content">

                    <!-- Top Bar Start -->
                    <div class="topbar">

                        <nav class="navbar-custom">

                            <ul class="list-inline menu-left mb-0" style="display: inline-flex; align-items: center; height: 70px;">
                                <li style="list-style: none;">
                                    <button class="button-menu-mobile open-left waves-light waves-effect">
                                        <i class="mdi mdi-menu"></i>
                                    </button>
                                </li>                                
                            </ul>

                            <ul class="list-inline float-right mb-0" style="display: inline-flex; align-items: center; height: 70px; margin: 0; padding: 0;">
                                <li class="list-inline-item dropdown notification-list" style="height: 70px; display: inline-flex; align-items: center; margin: 0;">
                                    <p style="color:#ffffff; font-weight: 600; margin: 0; padding: 0 15px;">
                                        <script type="text/javascript">
                                            function date_time(id)
                                            {
                                                date = new Date;
                                                year = date.getFullYear();
                                                month = date.getMonth();
                                                months = new Array('Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
                                                d = date.getDate();
                                                day = date.getDay();
                                                days = new Array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
                                                h = date.getHours();
                                                if(h<10) { h = "0"+h; }
                                                m = date.getMinutes();
                                                if(m<10) { m = "0"+m; }
                                                s = date.getSeconds();
                                                if(s<10) { s = "0"+s; }
                                                result = ''+days[day]+', '+d+' '+months[month]+' '+year+' '+h+':'+m+':'+s;
                                                document.getElementById(id).innerHTML = result;
                                                setTimeout('date_time("'+id+'");','1000');
                                                return true;
                                            }
                                        </script>
                                        <span id="date_time"></span>
                                        <script type="text/javascript">window.onload = date_time('date_time');</script>
                                    </p>
                                </li>
                                <li class="list-inline-item" style="height: 70px; display: inline-flex; align-items: center; margin: 0 15px 0 0;">
                                    <?php if (is_admin()): ?>
                                        <span class="badge badge-warning text-dark mr-2 px-2 py-1" style="font-size:12px;">
                                            <i class="mdi mdi-account-check mr-1"></i>Admin: <?php echo htmlspecialchars(current_admin_username()); ?>
                                        </span>
                                        <a href="logout.php" class="btn btn-sm btn-danger" style="font-weight:600;">
                                            <i class="mdi mdi-logout mr-1"></i>Logout
                                        </a>
                                    <?php else: ?>
                                        <span class="badge badge-light text-dark mr-2 px-2 py-1" style="font-size:12px;">
                                            <i class="mdi mdi-eye-outline mr-1"></i>Guest (Lihat Saja)
                                        </span>
                                        <a href="login.php" class="btn btn-sm btn-warning text-dark" style="font-weight:600;">
                                            <i class="mdi mdi-login mr-1"></i>Login Admin
                                        </a>
                                    <?php endif; ?>
                                </li>

                            </ul>

                        </nav>

                    </div>
                    <!-- Top Bar End -->

                  

                       

                     
                                
                                 <div style="width: 100%; margin: 0; padding: 20px 15px 0 15px; height: calc(100vh - 150px); box-sizing: border-box; overflow: hidden;">
                                     <iframe allowTransparency="true" frameborder="0" scrolling="auto" style="width:100%; height:100%; border:none;" name="frame2367" src='visualisasi.php'></iframe>
                                 </div>
                             </div>                            <!-- end page title end breadcrumb -->
                            

                       

                   

                </div> <!-- content -->

                <footer class="footer">
                    © 2025 PLN UP3 Ponorogo
                </footer>

            </div>
            <!-- End Right content here -->

        </div>
        <!-- END wrapper -->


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

        <!-- App js -->
        <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    var st = document.getElementById('status');
                    var pre = document.getElementById('preloader');
                    if (st) st.style.display = 'none';
                    if (pre) pre.style.display = 'none';
                }, 800);
            });
        </script>

    </body>
</html>