<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connect.php';

/**
 * Pastikan tabel data_monitoring_all tersedia di database.
 */
function ensure_data_monitoring_all_table() {
    $sql = "CREATE TABLE IF NOT EXISTS `data_monitoring_all` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `no_lapor` VARCHAR(50) NOT NULL,
        `prioritas` VARCHAR(50) DEFAULT NULL,
        `sumber_media` VARCHAR(100) DEFAULT NULL,
        `tipe_laporan` VARCHAR(150) DEFAULT NULL,
        `klasifikasi` VARCHAR(150) DEFAULT NULL,
        `nama` VARCHAR(150) DEFAULT NULL,
        `status` VARCHAR(100) DEFAULT NULL,
        `alamat_pelapor` TEXT DEFAULT NULL,
        `lokasi` TEXT DEFAULT NULL,
        `posko` VARCHAR(150) DEFAULT NULL,
        `no_telepon` VARCHAR(50) DEFAULT NULL,
        `deskripsi` TEXT DEFAULT NULL,
        `penyebab` VARCHAR(200) DEFAULT NULL,
        `tanggal_lapor` DATETIME NOT NULL,
        `tanggal_padam` DATETIME DEFAULT NULL,
        `tanggal_nyala` DATETIME DEFAULT NULL,
        `jml_plgn_termarking` INT(11) DEFAULT NULL,
        `lapor` VARCHAR(50) DEFAULT NULL,
        `keterangan` TEXT DEFAULT NULL,
        `durasi` VARCHAR(50) DEFAULT NULL,
        `jarak_m` VARCHAR(50) DEFAULT NULL,
        `waktu_konfirmasi` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_no_lapor` (`no_lapor`),
        KEY `idx_tanggal_lapor` (`tanggal_lapor`),
        KEY `idx_posko` (`posko`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    return mysql_query($sql);
}

/**
 * Normalisasi input datetime-local (YYYY-MM-DDTHH:MM[:SS]) ke format MySQL YYYY-MM-DD HH:MM:SS.
 */
function normalize_datetime_input($val) {
    $val = trim((string)$val);
    if ($val === '') {
        return '';
    }
    $val = str_replace('T', ' ', $val);
    $ts = strtotime($val);
    if ($ts === false) {
        return '';
    }
    return date('Y-m-d H:i:s', $ts);
}

/**
 * Hitung durasi format "D - HH:MM:SS" dari tanggal padam (atau lapor) ke tanggal nyala.
 */
function hitung_durasi_monitoring_all($awal, $akhir) {
    if ($awal === '' || $akhir === '') {
        return '';
    }
    $t1 = strtotime($awal);
    $t2 = strtotime($akhir);
    if ($t1 === false || $t2 === false || $t2 < $t1) {
        return '';
    }
    $diff = $t2 - $t1;
    $days = floor($diff / 86400);
    $rem = $diff % 86400;
    $hours = floor($rem / 3600);
    $minutes = floor(($rem % 3600) / 60);
    $seconds = $rem % 60;
    return sprintf('%d - %02d:%02d:%02d', $days, $hours, $minutes, $seconds);
}

function sql_nullable_val($val) {
    if ($val === '' || $val === null) {
        return 'NULL';
    }
    return "'" . mysql_real_escape_string($val) . "'";
}

function parse_monitoring_all_post() {
    $no_lapor = isset($_POST['no_lapor']) ? trim($_POST['no_lapor']) : '';
    $prioritas = isset($_POST['prioritas']) ? trim($_POST['prioritas']) : '';
    $sumber_media = isset($_POST['sumber_media']) ? trim($_POST['sumber_media']) : '';
    $tipe_laporan = isset($_POST['tipe_laporan']) ? trim($_POST['tipe_laporan']) : '';
    $klasifikasi = isset($_POST['klasifikasi']) ? trim($_POST['klasifikasi']) : '';
    $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    $alamat_pelapor = isset($_POST['alamat_pelapor']) ? trim($_POST['alamat_pelapor']) : '';
    $lokasi = isset($_POST['lokasi']) ? trim($_POST['lokasi']) : '';
    $posko = isset($_POST['posko']) ? trim($_POST['posko']) : '';
    $no_telepon = isset($_POST['no_telepon']) ? trim($_POST['no_telepon']) : '';
    $deskripsi = isset($_POST['deskripsi']) ? trim($_POST['deskripsi']) : '';
    $penyebab = isset($_POST['penyebab']) ? trim($_POST['penyebab']) : '';
    $tanggal_lapor = normalize_datetime_input(isset($_POST['tanggal_lapor']) ? $_POST['tanggal_lapor'] : '');
    $tanggal_padam = normalize_datetime_input(isset($_POST['tanggal_padam']) ? $_POST['tanggal_padam'] : '');
    $tanggal_nyala = normalize_datetime_input(isset($_POST['tanggal_nyala']) ? $_POST['tanggal_nyala'] : '');
    $jml_raw = isset($_POST['jml_plgn_termarking']) ? trim($_POST['jml_plgn_termarking']) : '';
    $jml_plgn_termarking = ($jml_raw !== '') ? max(0, (int)$jml_raw) : null;
    $lapor = isset($_POST['lapor']) ? trim($_POST['lapor']) : '';
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';
    $durasi = isset($_POST['durasi']) ? trim($_POST['durasi']) : '';
    $jarak_m = isset($_POST['jarak_m']) ? trim($_POST['jarak_m']) : '';
    $waktu_konfirmasi = normalize_datetime_input(isset($_POST['waktu_konfirmasi']) ? $_POST['waktu_konfirmasi'] : '');

    if ($durasi === '' && $tanggal_nyala !== '') {
        $awal = $tanggal_padam !== '' ? $tanggal_padam : $tanggal_lapor;
        $durasi = hitung_durasi_monitoring_all($awal, $tanggal_nyala);
    }

    return [
        'no_lapor' => $no_lapor,
        'prioritas' => $prioritas,
        'sumber_media' => $sumber_media,
        'tipe_laporan' => $tipe_laporan,
        'klasifikasi' => $klasifikasi,
        'nama' => $nama,
        'status' => $status,
        'alamat_pelapor' => $alamat_pelapor,
        'lokasi' => $lokasi,
        'posko' => $posko,
        'no_telepon' => $no_telepon,
        'deskripsi' => $deskripsi,
        'penyebab' => $penyebab,
        'tanggal_lapor' => $tanggal_lapor,
        'tanggal_padam' => $tanggal_padam,
        'tanggal_nyala' => $tanggal_nyala,
        'jml_plgn_termarking' => $jml_plgn_termarking,
        'lapor' => $lapor,
        'keterangan' => $keterangan,
        'durasi' => $durasi,
        'jarak_m' => $jarak_m,
        'waktu_konfirmasi' => $waktu_konfirmasi,
    ];
}

function send_monitoring_all_response($success, $message, $redirect_url = 'insertmonitoringall.php', $is_ajax = false, $extra = []) {
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge([
            'success' => $success,
            'message' => $message
        ], $extra));
        exit;
    }
    $_SESSION['flash_msg'] = [
        'type' => $success ? 'success' : 'error',
        'text' => $message
    ];
    header('Location: ' . $redirect_url);
    exit;
}

ensure_data_monitoring_all_table();

if (isset($_SERVER['SCRIPT_FILENAME']) && basename($_SERVER['SCRIPT_FILENAME']) === 'proses_monitoring_all.php') {
    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
    $redirect = !empty($_REQUEST['redirect']) ? $_REQUEST['redirect'] : 'insertmonitoringall.php';

    if ($action === 'get') {
        header('Content-Type: application/json; charset=utf-8');
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
            exit;
        }
        $q = mysql_query("SELECT * FROM data_monitoring_all WHERE id = $id LIMIT 1");
        if ($q && mysql_num_rows($q) > 0) {
            echo json_encode(['success' => true, 'data' => mysql_fetch_assoc($q)]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
        }
        exit;
    }

    if ($action === 'add' || $action === 'edit') {
        $d = parse_monitoring_all_post();
        if ($d['no_lapor'] === '' || $d['tanggal_lapor'] === '') {
            send_monitoring_all_response(false, 'Kolom No. Lapor dan Tanggal Lapor wajib diisi.', $redirect, $is_ajax);
        }

        $no_lapor_sql = "'" . mysql_real_escape_string($d['no_lapor']) . "'";
        $prioritas_sql = sql_nullable_val($d['prioritas']);
        $sumber_sql = sql_nullable_val($d['sumber_media']);
        $tipe_sql = sql_nullable_val($d['tipe_laporan']);
        $klasifikasi_sql = sql_nullable_val($d['klasifikasi']);
        $nama_sql = sql_nullable_val($d['nama']);
        $status_sql = sql_nullable_val($d['status']);
        $alamat_sql = sql_nullable_val($d['alamat_pelapor']);
        $lokasi_sql = sql_nullable_val($d['lokasi']);
        $posko_sql = sql_nullable_val($d['posko']);
        $telp_sql = sql_nullable_val($d['no_telepon']);
        $deskripsi_sql = sql_nullable_val($d['deskripsi']);
        $penyebab_sql = sql_nullable_val($d['penyebab']);
        $tgl_lapor_sql = "'" . mysql_real_escape_string($d['tanggal_lapor']) . "'";
        $tgl_padam_sql = sql_nullable_val($d['tanggal_padam']);
        $tgl_nyala_sql = sql_nullable_val($d['tanggal_nyala']);
        $jml_sql = ($d['jml_plgn_termarking'] === null) ? 'NULL' : (int)$d['jml_plgn_termarking'];
        $lapor_sql = sql_nullable_val($d['lapor']);
        $ket_sql = sql_nullable_val($d['keterangan']);
        $durasi_sql = sql_nullable_val($d['durasi']);
        $jarak_sql = sql_nullable_val($d['jarak_m']);
        $waktu_konf_sql = sql_nullable_val($d['waktu_konfirmasi']);

        if ($action === 'add') {
            $sql = "INSERT INTO data_monitoring_all (
                        no_lapor, prioritas, sumber_media, tipe_laporan, klasifikasi, nama, status,
                        alamat_pelapor, lokasi, posko, no_telepon, deskripsi, penyebab,
                        tanggal_lapor, tanggal_padam, tanggal_nyala, jml_plgn_termarking, lapor,
                        keterangan, durasi, jarak_m, waktu_konfirmasi
                    ) VALUES (
                        $no_lapor_sql, $prioritas_sql, $sumber_sql, $tipe_sql, $klasifikasi_sql, $nama_sql, $status_sql,
                        $alamat_sql, $lokasi_sql, $posko_sql, $telp_sql, $deskripsi_sql, $penyebab_sql,
                        $tgl_lapor_sql, $tgl_padam_sql, $tgl_nyala_sql, $jml_sql, $lapor_sql,
                        $ket_sql, $durasi_sql, $jarak_sql, $waktu_konf_sql
                    )";
            if (mysql_query($sql)) {
                send_monitoring_all_response(true, 'Data Monitoring All berhasil disimpan!', $redirect, $is_ajax, ['insert_id' => mysql_insert_id()]);
            }
            send_monitoring_all_response(false, 'Gagal menyimpan data: ' . mysql_error(), $redirect, $is_ajax);
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            send_monitoring_all_response(false, 'ID data tidak valid.', $redirect, $is_ajax);
        }

        $sql = "UPDATE data_monitoring_all SET
                    no_lapor = $no_lapor_sql,
                    prioritas = $prioritas_sql,
                    sumber_media = $sumber_sql,
                    tipe_laporan = $tipe_sql,
                    klasifikasi = $klasifikasi_sql,
                    nama = $nama_sql,
                    status = $status_sql,
                    alamat_pelapor = $alamat_sql,
                    lokasi = $lokasi_sql,
                    posko = $posko_sql,
                    no_telepon = $telp_sql,
                    deskripsi = $deskripsi_sql,
                    penyebab = $penyebab_sql,
                    tanggal_lapor = $tgl_lapor_sql,
                    tanggal_padam = $tgl_padam_sql,
                    tanggal_nyala = $tgl_nyala_sql,
                    jml_plgn_termarking = $jml_sql,
                    lapor = $lapor_sql,
                    keterangan = $ket_sql,
                    durasi = $durasi_sql,
                    jarak_m = $jarak_sql,
                    waktu_konfirmasi = $waktu_konf_sql
                WHERE id = $id";
        if (mysql_query($sql)) {
            send_monitoring_all_response(true, 'Data Monitoring All berhasil diperbarui!', $redirect, $is_ajax);
        }
        send_monitoring_all_response(false, 'Gagal memperbarui data: ' . mysql_error(), $redirect, $is_ajax);
    }

    if ($action === 'delete') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            send_monitoring_all_response(false, 'Metode penghapusan harus POST.', $redirect, $is_ajax);
        }
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            send_monitoring_all_response(false, 'ID data tidak valid.', $redirect, $is_ajax);
        }
        if (mysql_query("DELETE FROM data_monitoring_all WHERE id = $id")) {
            send_monitoring_all_response(true, 'Data Monitoring All berhasil dihapus!', $redirect, $is_ajax);
        }
        send_monitoring_all_response(false, 'Gagal menghapus data: ' . mysql_error(), $redirect, $is_ajax);
    }

    send_monitoring_all_response(false, 'Aksi tidak dikenal.', $redirect, $is_ajax);
}
