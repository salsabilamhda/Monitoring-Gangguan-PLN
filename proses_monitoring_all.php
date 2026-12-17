<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connect.php';

/**
 * Pastikan tabel data_monitoring_all tersedia dan memiliki seluruh kolom
 * sesuai format sheet "Monitoring ALL APKT" di Excel.
 */
function ensure_data_monitoring_all_table() {
    $sql = "CREATE TABLE IF NOT EXISTS `data_monitoring_all` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `no_lapor` VARCHAR(50) NOT NULL,
        `prioritas` VARCHAR(50) DEFAULT NULL,
        `up3` VARCHAR(150) DEFAULT NULL,
        `ulp` VARCHAR(150) DEFAULT NULL,
        `perkiraan_area_padam` TEXT DEFAULT NULL,
        `estimasi_padam` VARCHAR(100) DEFAULT NULL,
        `titik_gangguan` TEXT DEFAULT NULL,
        `no_tiang` VARCHAR(150) DEFAULT NULL,
        `nama_aset` TEXT DEFAULT NULL,
        `tanggal_lapor` DATETIME DEFAULT NULL,
        `tanggal_padam` DATETIME NOT NULL,
        `tanggal_nyala` DATETIME DEFAULT NULL,
        `status` VARCHAR(100) DEFAULT NULL,
        `durasi` VARCHAR(50) DEFAULT NULL,
        `jml_plgn` INT(11) DEFAULT NULL,
        `jml_x_plgn_padam` VARCHAR(50) DEFAULT NULL,
        `jml_plgn_termarking` INT(11) DEFAULT NULL,
        `ampere` VARCHAR(50) DEFAULT NULL,
        `weather` VARCHAR(100) DEFAULT NULL,
        `posko` VARCHAR(150) DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_no_lapor` (`no_lapor`),
        KEY `idx_tanggal_padam` (`tanggal_padam`),
        KEY `idx_ulp` (`ulp`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $res = mysql_query($sql);

    // Migrasi otomatis jika tabel lama sudah ada dengan skema sebelumnya
    $existing_cols = [];
    $qc = @mysql_query("SHOW COLUMNS FROM `data_monitoring_all`");
    if ($qc) {
        while ($rc = mysql_fetch_assoc($qc)) {
            $existing_cols[$rc['Field']] = true;
        }
    }

    $needed_cols = [
        'up3' => "VARCHAR(150) DEFAULT NULL AFTER `prioritas`",
        'ulp' => "VARCHAR(150) DEFAULT NULL AFTER `up3`",
        'perkiraan_area_padam' => "TEXT DEFAULT NULL AFTER `ulp`",
        'estimasi_padam' => "VARCHAR(100) DEFAULT NULL AFTER `perkiraan_area_padam`",
        'titik_gangguan' => "TEXT DEFAULT NULL AFTER `estimasi_padam`",
        'no_tiang' => "VARCHAR(150) DEFAULT NULL AFTER `titik_gangguan`",
        'nama_aset' => "TEXT DEFAULT NULL AFTER `no_tiang`",
        'jml_plgn' => "INT(11) DEFAULT NULL AFTER `durasi`",
        'jml_x_plgn_padam' => "VARCHAR(50) DEFAULT NULL AFTER `jml_plgn`",
        'ampere' => "VARCHAR(50) DEFAULT NULL AFTER `jml_plgn_termarking`",
        'weather' => "VARCHAR(100) DEFAULT NULL AFTER `ampere`",
        'posko' => "VARCHAR(150) DEFAULT NULL AFTER `weather`"
    ];

    foreach ($needed_cols as $col => $def) {
        if (!isset($existing_cols[$col])) {
            @mysql_query("ALTER TABLE `data_monitoring_all` ADD COLUMN `$col` $def");
        }
    }

    // Pastikan tanggal_lapor boleh NULL (karena di Excel Tgl Gangguan yang utama)
    @mysql_query("ALTER TABLE `data_monitoring_all` MODIFY COLUMN `tanggal_lapor` DATETIME DEFAULT NULL");

    return $res;
}

/**
 * Normalisasi input datetime-local (YYYY-MM-DDTHH:MM[:SS]) atau DD/MM/YYYY HH:MM:SS ke MySQL YYYY-MM-DD HH:MM:SS.
 */
function normalize_datetime_input($val) {
    $val = trim((string)$val);
    if ($val === '') {
        return '';
    }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})\s+(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$/', $val, $m)) {
        $sec = isset($m[6]) && $m[6] !== '' ? (int)$m[6] : 0;
        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', (int)$m[3], (int)$m[2], (int)$m[1], (int)$m[4], (int)$m[5], $sec);
    }
    $val = str_replace('T', ' ', $val);
    $ts = strtotime($val);
    if ($ts === false) {
        return '';
    }
    return date('Y-m-d H:i:s', $ts);
}

/**
 * Hitung durasi format "D - HH:MM:SS" dari Tgl Gangguan ke Tanggal Nyala.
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
    $no_gangguan_tm = isset($_POST['no_gangguan_tm']) ? trim($_POST['no_gangguan_tm']) : (isset($_POST['no_lapor']) ? trim($_POST['no_lapor']) : '');
    $prioritas = isset($_POST['prioritas']) ? trim($_POST['prioritas']) : '';
    $up3 = isset($_POST['up3']) ? trim($_POST['up3']) : '';
    $ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : (isset($_POST['posko']) ? trim($_POST['posko']) : '');
    $perkiraan_area_padam = isset($_POST['perkiraan_area_padam']) ? trim($_POST['perkiraan_area_padam']) : '';
    $estimasi_padam = isset($_POST['estimasi_padam']) ? trim($_POST['estimasi_padam']) : '';
    $titik_gangguan = isset($_POST['titik_gangguan']) ? trim($_POST['titik_gangguan']) : '';
    $no_tiang = isset($_POST['no_tiang']) ? trim($_POST['no_tiang']) : '';
    $nama_aset = isset($_POST['nama_aset']) ? trim($_POST['nama_aset']) : '';

    $tgl_catat = normalize_datetime_input(isset($_POST['tgl_catat']) ? $_POST['tgl_catat'] : (isset($_POST['tanggal_lapor']) ? $_POST['tanggal_lapor'] : ''));
    $tgl_gangguan = normalize_datetime_input(isset($_POST['tgl_gangguan']) ? $_POST['tgl_gangguan'] : (isset($_POST['tanggal_padam']) ? $_POST['tanggal_padam'] : ''));
    $tanggal_nyala = normalize_datetime_input(isset($_POST['tanggal_nyala']) ? $_POST['tanggal_nyala'] : '');

    // Fallback jika hanya salah satu terisi
    if ($tgl_gangguan === '' && $tgl_catat !== '') {
        $tgl_gangguan = $tgl_catat;
    }
    if ($tgl_catat === '' && $tgl_gangguan !== '') {
        $tgl_catat = $tgl_gangguan;
    }

    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    $durasi = isset($_POST['durasi']) ? trim($_POST['durasi']) : '';

    $jml_plgn_raw = isset($_POST['jml_plgn']) ? trim($_POST['jml_plgn']) : '';
    $jml_plgn = ($jml_plgn_raw !== '') ? max(0, (int)str_replace([',', '.'], '', $jml_plgn_raw)) : null;

    $jml_x_plgn_padam = isset($_POST['jml_x_plgn_padam']) ? trim($_POST['jml_x_plgn_padam']) : '';

    $jml_tm_raw = isset($_POST['jml_plgn_termarking']) ? trim($_POST['jml_plgn_termarking']) : '';
    $jml_plgn_termarking = ($jml_tm_raw !== '') ? max(0, (int)$jml_tm_raw) : null;

    $ampere = isset($_POST['ampere']) ? trim($_POST['ampere']) : '';
    $weather = isset($_POST['weather']) ? trim($_POST['weather']) : '';

    if ($durasi === '' && $tanggal_nyala !== '' && $tgl_gangguan !== '') {
        $durasi = hitung_durasi_monitoring_all($tgl_gangguan, $tanggal_nyala);
    }

    return [
        'no_lapor' => $no_gangguan_tm,
        'prioritas' => $prioritas,
        'up3' => $up3,
        'ulp' => $ulp,
        'posko' => $ulp,
        'perkiraan_area_padam' => $perkiraan_area_padam,
        'estimasi_padam' => $estimasi_padam,
        'titik_gangguan' => $titik_gangguan,
        'no_tiang' => $no_tiang,
        'nama_aset' => $nama_aset,
        'tanggal_lapor' => $tgl_catat,
        'tanggal_padam' => $tgl_gangguan,
        'tanggal_nyala' => $tanggal_nyala,
        'status' => $status,
        'durasi' => $durasi,
        'jml_plgn' => $jml_plgn,
        'jml_x_plgn_padam' => $jml_x_plgn_padam,
        'jml_plgn_termarking' => $jml_plgn_termarking,
        'ampere' => $ampere,
        'weather' => $weather,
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
    require_admin_action($is_ajax || $action === 'get' || $action === 'import_excel');
    $redirect = !empty($_REQUEST['redirect']) ? $_REQUEST['redirect'] : 'insertmonitoringall.php';

    if ($action === 'import_excel') {
        header('Content-Type: application/json; charset=utf-8');
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload) || empty($payload['rows']) || !is_array($payload['rows'])) {
            echo json_encode(['success' => false, 'message' => 'Data Excel kosong atau format JSON tidak valid.']);
            exit;
        }
        $mode = (isset($payload['mode']) && $payload['mode'] === 'replace') ? 'replace' : 'skip';
        $rows = $payload['rows'];

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        foreach ($rows as $idx => $r) {
            if (!is_array($r)) continue;
            $no_lapor = trim((string)((isset($r['no_gangguan_tm']) ? $r['no_gangguan_tm'] : (isset($r['no_lapor']) ? $r['no_lapor'] : ''))));
            $tgl_catat = normalize_datetime_input((isset($r['tgl_catat']) ? $r['tgl_catat'] : (isset($r['tanggal_lapor']) ? $r['tanggal_lapor'] : '')));
            $tgl_ggn = normalize_datetime_input((isset($r['tgl_gangguan']) ? $r['tgl_gangguan'] : (isset($r['tanggal_padam']) ? $r['tanggal_padam'] : '')));
            $tgl_nyala = normalize_datetime_input((isset($r['tanggal_nyala']) ? $r['tanggal_nyala'] : ''));

            if ($tgl_ggn === '' && $tgl_catat !== '') $tgl_ggn = $tgl_catat;
            if ($tgl_catat === '' && $tgl_ggn !== '') $tgl_catat = $tgl_ggn;

            if ($no_lapor === '' || $tgl_ggn === '') {
                $skipped++;
                continue;
            }

            $prioritas = trim((string)((isset($r['prioritas']) ? $r['prioritas'] : '')));
            $up3 = trim((string)((isset($r['up3']) ? $r['up3'] : '')));
            $ulp = trim((string)((isset($r['ulp']) ? $r['ulp'] : (isset($r['posko']) ? $r['posko'] : ''))));
            $area = trim((string)((isset($r['perkiraan_area_padam']) ? $r['perkiraan_area_padam'] : '')));
            $estimasi = trim((string)((isset($r['estimasi_padam']) ? $r['estimasi_padam'] : '')));
            $titik = trim((string)((isset($r['titik_gangguan']) ? $r['titik_gangguan'] : '')));
            $tiang = trim((string)((isset($r['no_tiang']) ? $r['no_tiang'] : '')));
            $aset = trim((string)((isset($r['nama_aset']) ? $r['nama_aset'] : '')));
            $status = trim((string)((isset($r['status']) ? $r['status'] : '')));
            $durasi = trim((string)((isset($r['durasi']) ? $r['durasi'] : '')));
            if ($durasi === '' && $tgl_nyala !== '' && $tgl_ggn !== '') {
                $durasi = hitung_durasi_monitoring_all($tgl_ggn, $tgl_nyala);
            }

            $jml_plgn_raw = trim((string)((isset($r['jml_plgn']) ? $r['jml_plgn'] : '')));
            $jml_plgn_sql = ($jml_plgn_raw !== '' && is_numeric(str_replace([',', '.'], '', $jml_plgn_raw)))
                ? (int)str_replace([',', '.'], '', $jml_plgn_raw) : 'NULL';
            $jml_x = trim((string)((isset($r['jml_x_plgn_padam']) ? $r['jml_x_plgn_padam'] : '')));
            $jml_tm_raw = trim((string)((isset($r['jml_plgn_termarking']) ? $r['jml_plgn_termarking'] : '')));
            $jml_tm_sql = ($jml_tm_raw !== '' && is_numeric($jml_tm_raw)) ? max(0, (int)$jml_tm_raw) : 'NULL';
            $ampere = trim((string)((isset($r['ampere']) ? $r['ampere'] : '')));
            $weather = trim((string)((isset($r['weather']) ? $r['weather'] : '')));

            $no_lapor_sql = "'" . mysql_real_escape_string($no_lapor) . "'";
            $prioritas_sql = sql_nullable_val($prioritas);
            $up3_sql = sql_nullable_val($up3);
            $ulp_sql = sql_nullable_val($ulp);
            $posko_sql = sql_nullable_val($ulp);
            $area_sql = sql_nullable_val($area);
            $estimasi_sql = sql_nullable_val($estimasi);
            $titik_sql = sql_nullable_val($titik);
            $tiang_sql = sql_nullable_val($tiang);
            $aset_sql = sql_nullable_val($aset);
            $tgl_catat_sql = sql_nullable_val($tgl_catat);
            $tgl_ggn_sql = "'" . mysql_real_escape_string($tgl_ggn) . "'";
            $tgl_nyala_sql = sql_nullable_val($tgl_nyala);
            $status_sql = sql_nullable_val($status);
            $durasi_sql = sql_nullable_val($durasi);
            $jml_x_sql = sql_nullable_val($jml_x);
            $ampere_sql = sql_nullable_val($ampere);
            $weather_sql = sql_nullable_val($weather);

            // Cek duplikat berdasarkan No. Gangguan TM
            $q_chk = @mysql_query("SELECT id FROM data_monitoring_all WHERE no_lapor = $no_lapor_sql LIMIT 1");
            $existing_id = ($q_chk && mysql_num_rows($q_chk) > 0) ? (int)mysql_fetch_assoc($q_chk)['id'] : 0;

            if ($existing_id > 0) {
                if ($mode === 'replace') {
                    $sql_upd = "UPDATE data_monitoring_all SET
                        prioritas = $prioritas_sql, up3 = $up3_sql, ulp = $ulp_sql, posko = $posko_sql,
                        perkiraan_area_padam = $area_sql, estimasi_padam = $estimasi_sql,
                        titik_gangguan = $titik_sql, no_tiang = $tiang_sql, nama_aset = $aset_sql,
                        tanggal_lapor = $tgl_catat_sql, tanggal_padam = $tgl_ggn_sql, tanggal_nyala = $tgl_nyala_sql,
                        status = $status_sql, durasi = $durasi_sql,
                        jml_plgn = $jml_plgn_sql, jml_x_plgn_padam = $jml_x_sql,
                        jml_plgn_termarking = $jml_tm_sql, ampere = $ampere_sql, weather = $weather_sql
                        WHERE id = $existing_id";
                    if (mysql_query($sql_upd)) {
                        $updated++;
                    } else {
                        $failed++;
                        if (count($errors) < 5) $errors[] = "Baris " . ($idx + 1) . " ($no_lapor): " . mysql_error();
                    }
                } else {
                    $skipped++;
                }
            } else {
                $sql_ins = "INSERT INTO data_monitoring_all (
                    no_lapor, prioritas, up3, ulp, posko,
                    perkiraan_area_padam, estimasi_padam, titik_gangguan, no_tiang, nama_aset,
                    tanggal_lapor, tanggal_padam, tanggal_nyala, status, durasi,
                    jml_plgn, jml_x_plgn_padam, jml_plgn_termarking, ampere, weather
                ) VALUES (
                    $no_lapor_sql, $prioritas_sql, $up3_sql, $ulp_sql, $posko_sql,
                    $area_sql, $estimasi_sql, $titik_sql, $tiang_sql, $aset_sql,
                    $tgl_catat_sql, $tgl_ggn_sql, $tgl_nyala_sql, $status_sql, $durasi_sql,
                    $jml_plgn_sql, $jml_x_sql, $jml_tm_sql, $ampere_sql, $weather_sql
                )";
                if (mysql_query($sql_ins)) {
                    $inserted++;
                } else {
                    $failed++;
                    if (count($errors) < 5) $errors[] = "Baris " . ($idx + 1) . " ($no_lapor): " . mysql_error();
                }
            }
        }

        echo json_encode([
            'success' => true,
            'message' => "Import selesai: $inserted ditambah, $updated diperbarui, $skipped dilewati, $failed gagal.",
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'errors' => $errors
        ]);
        exit;
    }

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
        if ($d['no_lapor'] === '' || $d['tanggal_padam'] === '') {
            send_monitoring_all_response(false, 'Kolom No. Gangguan TM dan Tgl Gangguan wajib diisi.', $redirect, $is_ajax);
        }

        $no_lapor_sql = "'" . mysql_real_escape_string($d['no_lapor']) . "'";
        $prioritas_sql = sql_nullable_val($d['prioritas']);
        $up3_sql = sql_nullable_val($d['up3']);
        $ulp_sql = sql_nullable_val($d['ulp']);
        $posko_sql = sql_nullable_val($d['posko']);
        $area_sql = sql_nullable_val($d['perkiraan_area_padam']);
        $estimasi_sql = sql_nullable_val($d['estimasi_padam']);
        $titik_sql = sql_nullable_val($d['titik_gangguan']);
        $tiang_sql = sql_nullable_val($d['no_tiang']);
        $aset_sql = sql_nullable_val($d['nama_aset']);
        $tgl_catat_sql = sql_nullable_val($d['tanggal_lapor']);
        $tgl_ggn_sql = "'" . mysql_real_escape_string($d['tanggal_padam']) . "'";
        $tgl_nyala_sql = sql_nullable_val($d['tanggal_nyala']);
        $status_sql = sql_nullable_val($d['status']);
        $durasi_sql = sql_nullable_val($d['durasi']);
        $jml_plgn_sql = ($d['jml_plgn'] === null) ? 'NULL' : (int)$d['jml_plgn'];
        $jml_x_sql = sql_nullable_val($d['jml_x_plgn_padam']);
        $jml_tm_sql = ($d['jml_plgn_termarking'] === null) ? 'NULL' : (int)$d['jml_plgn_termarking'];
        $ampere_sql = sql_nullable_val($d['ampere']);
        $weather_sql = sql_nullable_val($d['weather']);

        if ($action === 'add') {
            $sql = "INSERT INTO data_monitoring_all (
                        no_lapor, prioritas, up3, ulp, posko,
                        perkiraan_area_padam, estimasi_padam, titik_gangguan, no_tiang, nama_aset,
                        tanggal_lapor, tanggal_padam, tanggal_nyala, status, durasi,
                        jml_plgn, jml_x_plgn_padam, jml_plgn_termarking, ampere, weather
                    ) VALUES (
                        $no_lapor_sql, $prioritas_sql, $up3_sql, $ulp_sql, $posko_sql,
                        $area_sql, $estimasi_sql, $titik_sql, $tiang_sql, $aset_sql,
                        $tgl_catat_sql, $tgl_ggn_sql, $tgl_nyala_sql, $status_sql, $durasi_sql,
                        $jml_plgn_sql, $jml_x_sql, $jml_tm_sql, $ampere_sql, $weather_sql
                    )";
            if (mysql_query($sql)) {
                send_monitoring_all_response(true, 'Data Monitoring ALL APKT berhasil disimpan!', $redirect, $is_ajax, ['insert_id' => mysql_insert_id()]);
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
                    up3 = $up3_sql,
                    ulp = $ulp_sql,
                    posko = $posko_sql,
                    perkiraan_area_padam = $area_sql,
                    estimasi_padam = $estimasi_sql,
                    titik_gangguan = $titik_sql,
                    no_tiang = $tiang_sql,
                    nama_aset = $aset_sql,
                    tanggal_lapor = $tgl_catat_sql,
                    tanggal_padam = $tgl_ggn_sql,
                    tanggal_nyala = $tgl_nyala_sql,
                    status = $status_sql,
                    durasi = $durasi_sql,
                    jml_plgn = $jml_plgn_sql,
                    jml_x_plgn_padam = $jml_x_sql,
                    jml_plgn_termarking = $jml_tm_sql,
                    ampere = $ampere_sql,
                    weather = $weather_sql
                WHERE id = $id";
        if (mysql_query($sql)) {
            send_monitoring_all_response(true, 'Data Monitoring ALL APKT berhasil diperbarui!', $redirect, $is_ajax);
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
            send_monitoring_all_response(true, 'Data Monitoring ALL APKT berhasil dihapus!', $redirect, $is_ajax);
        }
        send_monitoring_all_response(false, 'Gagal menghapus data: ' . mysql_error(), $redirect, $is_ajax);
    }

    send_monitoring_all_response(false, 'Aksi tidak dikenal.', $redirect, $is_ajax);
}
