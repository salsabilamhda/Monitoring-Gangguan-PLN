<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connect.php';

/**
 * Pastikan tabel data_fco tersedia di database.
 */
function ensure_data_fco_table() {
    $sql = "CREATE TABLE IF NOT EXISTS `data_fco` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `kode_j_apkt` VARCHAR(100) DEFAULT NULL,
        `tanggal` DATE NOT NULL,
        `up3` VARCHAR(100) NOT NULL,
        `penyulang` VARCHAR(100) NOT NULL,
        `fco_branch_trafo` VARCHAR(150) NOT NULL,
        `jam_gangguan` TIME DEFAULT NULL,
        `jam_normal` TIME DEFAULT NULL,
        `lama_gguan` VARCHAR(50) DEFAULT NULL,
        `status_kode_j` VARCHAR(100) DEFAULT NULL,
        `jumlah_pelanggan` INT(11) NOT NULL DEFAULT 0,
        `keterangan_penyebab` TEXT DEFAULT NULL,
        `tanggal_entry_kode_j` DATE DEFAULT NULL,
        `keterangan` TEXT DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_tanggal` (`tanggal`),
        KEY `idx_up3` (`up3`),
        KEY `idx_penyulang` (`penyulang`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    return mysql_query($sql);
}

/**
 * Hitung durasi gangguan (HH:MM:SS) dari jam gangguan dan jam normal.
 */
function hitung_lama_gguan($jam_gangguan, $jam_normal) {
    if ($jam_gangguan === '' || $jam_normal === '') {
        return '';
    }
    $t1 = strtotime('1970-01-01 ' . $jam_gangguan);
    $t2 = strtotime('1970-01-01 ' . $jam_normal);
    if ($t1 === false || $t2 === false) {
        return '';
    }
    $diff = $t2 - $t1;
    if ($diff < 0) {
        $diff += 86400; // Melewati tengah malam
    }
    $hours = floor($diff / 3600);
    $minutes = floor(($diff % 3600) / 60);
    $seconds = $diff % 60;
    return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
}

/**
 * Ambil dan sanitasi payload form FCO dari POST.
 */
function parse_fco_post_payload() {
    $kode_j_apkt = isset($_POST['kode_j_apkt']) ? trim($_POST['kode_j_apkt']) : '';
    $tanggal = isset($_POST['tanggal']) ? trim($_POST['tanggal']) : '';
    $up3 = isset($_POST['up3']) ? trim($_POST['up3']) : '';
    $penyulang = isset($_POST['penyulang']) ? trim($_POST['penyulang']) : '';
    $fco_branch_trafo = isset($_POST['fco_branch_trafo']) ? trim($_POST['fco_branch_trafo']) : '';
    $jam_gangguan = isset($_POST['jam_gangguan']) ? trim($_POST['jam_gangguan']) : '';
    $jam_normal = isset($_POST['jam_normal']) ? trim($_POST['jam_normal']) : '';
    $lama_gguan = isset($_POST['lama_gguan']) ? trim($_POST['lama_gguan']) : '';
    $status_kode_j = isset($_POST['status_kode_j']) ? trim($_POST['status_kode_j']) : '';
    $jumlah_pelanggan = isset($_POST['jumlah_pelanggan']) && $_POST['jumlah_pelanggan'] !== '' ? max(0, (int)$_POST['jumlah_pelanggan']) : 0;
    $keterangan_penyebab = isset($_POST['keterangan_penyebab']) ? trim($_POST['keterangan_penyebab']) : '';
    $tanggal_entry_kode_j = isset($_POST['tanggal_entry_kode_j']) ? trim($_POST['tanggal_entry_kode_j']) : '';
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

    if ($lama_gguan === '' && $jam_gangguan !== '' && $jam_normal !== '') {
        $lama_gguan = hitung_lama_gguan($jam_gangguan, $jam_normal);
    }
    if ($status_kode_j === '') {
        $status_kode_j = ($kode_j_apkt !== '') ? 'KODE J APKT' : 'BELUM ADA KODE J';
    }

    return [
        'kode_j_apkt' => $kode_j_apkt,
        'tanggal' => $tanggal,
        'up3' => $up3,
        'penyulang' => $penyulang,
        'fco_branch_trafo' => $fco_branch_trafo,
        'jam_gangguan' => $jam_gangguan,
        'jam_normal' => $jam_normal,
        'lama_gguan' => $lama_gguan,
        'status_kode_j' => $status_kode_j,
        'jumlah_pelanggan' => $jumlah_pelanggan,
        'keterangan_penyebab' => $keterangan_penyebab,
        'tanggal_entry_kode_j' => $tanggal_entry_kode_j,
        'keterangan' => $keterangan,
    ];
}

function sql_nullable_str($val) {
    if ($val === '' || $val === null) {
        return 'NULL';
    }
    return "'" . mysql_real_escape_string($val) . "'";
}

function send_fco_response($success, $message, $redirect_url = 'insertfco.php', $is_ajax = false, $extra = []) {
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

ensure_data_fco_table();

if (isset($_SERVER['SCRIPT_FILENAME']) && basename($_SERVER['SCRIPT_FILENAME']) === 'proses_fco.php') {
    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
    $redirect = !empty($_REQUEST['redirect']) ? $_REQUEST['redirect'] : 'insertfco.php';

    if ($action === 'get') {
        header('Content-Type: application/json; charset=utf-8');
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
            exit;
        }
        $q = mysql_query("SELECT * FROM data_fco WHERE id = $id LIMIT 1");
        if ($q && mysql_num_rows($q) > 0) {
            echo json_encode(['success' => true, 'data' => mysql_fetch_assoc($q)]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data FCO tidak ditemukan']);
        }
        exit;
    }

    if ($action === 'add' || $action === 'edit') {
        $d = parse_fco_post_payload();
        if ($d['tanggal'] === '' || $d['up3'] === '' || $d['penyulang'] === '' || $d['fco_branch_trafo'] === '') {
            send_fco_response(false, 'Kolom TANGGAL, UP3, PENYULANG, dan FCO (BRANCH/ TRAFO) wajib diisi.', $redirect, $is_ajax);
        }

        $kode_j_sql = sql_nullable_str($d['kode_j_apkt']);
        $tanggal_sql = "'" . mysql_real_escape_string($d['tanggal']) . "'";
        $up3_sql = "'" . mysql_real_escape_string($d['up3']) . "'";
        $penyulang_sql = "'" . mysql_real_escape_string($d['penyulang']) . "'";
        $fco_sql = "'" . mysql_real_escape_string($d['fco_branch_trafo']) . "'";
        $jam_gg_sql = sql_nullable_str($d['jam_gangguan']);
        $jam_norm_sql = sql_nullable_str($d['jam_normal']);
        $lama_sql = sql_nullable_str($d['lama_gguan']);
        $status_sql = sql_nullable_str($d['status_kode_j']);
        $jml_pel = (int)$d['jumlah_pelanggan'];
        $penyebab_sql = sql_nullable_str($d['keterangan_penyebab']);
        $tgl_entry_sql = sql_nullable_str($d['tanggal_entry_kode_j']);
        $ket_sql = sql_nullable_str($d['keterangan']);

        if ($action === 'add') {
            $sql = "INSERT INTO data_fco (
                        kode_j_apkt, tanggal, up3, penyulang, fco_branch_trafo,
                        jam_gangguan, jam_normal, lama_gguan, status_kode_j,
                        jumlah_pelanggan, keterangan_penyebab, tanggal_entry_kode_j, keterangan
                    ) VALUES (
                        $kode_j_sql, $tanggal_sql, $up3_sql, $penyulang_sql, $fco_sql,
                        $jam_gg_sql, $jam_norm_sql, $lama_sql, $status_sql,
                        $jml_pel, $penyebab_sql, $tgl_entry_sql, $ket_sql
                    )";
            if (mysql_query($sql)) {
                send_fco_response(true, 'Data FCO berhasil disimpan!', $redirect, $is_ajax, ['insert_id' => mysql_insert_id()]);
            }
            send_fco_response(false, 'Gagal menyimpan data FCO: ' . mysql_error(), $redirect, $is_ajax);
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            send_fco_response(false, 'ID data tidak valid.', $redirect, $is_ajax);
        }

        $sql = "UPDATE data_fco SET
                    kode_j_apkt = $kode_j_sql,
                    tanggal = $tanggal_sql,
                    up3 = $up3_sql,
                    penyulang = $penyulang_sql,
                    fco_branch_trafo = $fco_sql,
                    jam_gangguan = $jam_gg_sql,
                    jam_normal = $jam_norm_sql,
                    lama_gguan = $lama_sql,
                    status_kode_j = $status_sql,
                    jumlah_pelanggan = $jml_pel,
                    keterangan_penyebab = $penyebab_sql,
                    tanggal_entry_kode_j = $tgl_entry_sql,
                    keterangan = $ket_sql
                WHERE id = $id";
        if (mysql_query($sql)) {
            send_fco_response(true, 'Data FCO berhasil diperbarui!', $redirect, $is_ajax);
        }
        send_fco_response(false, 'Gagal memperbarui data FCO: ' . mysql_error(), $redirect, $is_ajax);
    }

    if ($action === 'delete') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            send_fco_response(false, 'Metode penghapusan harus POST.', $redirect, $is_ajax);
        }
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            send_fco_response(false, 'ID data tidak valid.', $redirect, $is_ajax);
        }
        if (mysql_query("DELETE FROM data_fco WHERE id = $id")) {
            send_fco_response(true, 'Data FCO berhasil dihapus!', $redirect, $is_ajax);
        }
        send_fco_response(false, 'Gagal menghapus data FCO: ' . mysql_error(), $redirect, $is_ajax);
    }

    send_fco_response(false, 'Aksi tidak dikenal.', $redirect, $is_ajax);
}
