<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connect.php';

header('Content-Type: text/html; charset=utf-8');

$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
require_admin_action($is_ajax || $action === 'get');

function send_response($success, $message, $redirect_url = 'visualisasi.php', $is_ajax = false, $extra = []) {
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge([
            'success' => $success,
            'message' => $message
        ], $extra));
        exit;
    } else {
        $_SESSION['flash_msg'] = [
            'type' => $success ? 'success' : 'error',
            'text' => $message
        ];
        header("Location: " . $redirect_url);
        exit;
    }
}

// 1. GET DATA BY ID (FOR EDIT MODAL)
if ($action === 'get') {
    header('Content-Type: application/json; charset=utf-8');
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
        exit;
    }
    $q = mysql_query("SELECT * FROM data_rabas_tebang WHERE id = $id LIMIT 1");
    if ($q && mysql_num_rows($q) > 0) {
        $row = mysql_fetch_assoc($q);
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
    }
    exit;
}

// 2. INSERT / TAMBAH DATA
if ($action === 'add') {
    $redirect = !empty($_POST['redirect']) ? $_POST['redirect'] : 'visualisasi.php';
    
    $tanggal = isset($_POST['tanggal']) ? trim($_POST['tanggal']) : '';
    $ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : '';
    $penyulang_rabas = isset($_POST['penyulang_rabas']) ? trim($_POST['penyulang_rabas']) : '';
    $vol_rabas = isset($_POST['vol_rabas']) ? (int)$_POST['vol_rabas'] : 0;
    $penyulang_tebang = isset($_POST['penyulang_tebang']) ? trim($_POST['penyulang_tebang']) : '';
    $vol_tebang = isset($_POST['vol_tebang']) ? (int)$_POST['vol_tebang'] : 0;
    $penyulang_potong = isset($_POST['penyulang_potong']) ? trim($_POST['penyulang_potong']) : '';
    $vol_potong = isset($_POST['vol_potong']) ? (int)$_POST['vol_potong'] : 0;
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

    // Auto-extract jika volume tidak sengaja diketik di kolom penyulang (contoh: "COKROKEMBANG5" atau "COKROKEMBANG 5")
    if ($vol_rabas == 0 && preg_match('/^(.*?)\s*(\d+)$/', $penyulang_rabas, $m_rabas)) {
        $penyulang_rabas = trim($m_rabas[1]);
        $vol_rabas = (int)$m_rabas[2];
    }
    if ($vol_tebang == 0 && preg_match('/^(.*?)\s*(\d+)$/', $penyulang_tebang, $m_tebang)) {
        $penyulang_tebang = trim($m_tebang[1]);
        $vol_tebang = (int)$m_tebang[2];
    }
    if ($vol_potong == 0 && preg_match('/^(.*?)\s*(\d+)$/', $penyulang_potong, $m_potong)) {
        $penyulang_potong = trim($m_potong[1]);
        $vol_potong = (int)$m_potong[2];
    }

    if (empty($tanggal) || empty($ulp)) {
        send_response(false, 'Tanggal dan ULP wajib diisi.', $redirect, $is_ajax);
    }

    $tanggal_clean = mysql_real_escape_string($tanggal);
    $ulp_clean = mysql_real_escape_string($ulp);
    $rabas_clean = mysql_real_escape_string($penyulang_rabas);
    $tebang_clean = mysql_real_escape_string($penyulang_tebang);
    $potong_clean = mysql_real_escape_string($penyulang_potong);
    $ket_clean = mysql_real_escape_string($keterangan);
    $vol_rabas = (int)$vol_rabas;
    $vol_tebang = (int)$vol_tebang;
    $vol_potong = (int)$vol_potong;

    $sql = "INSERT INTO data_rabas_tebang 
            (tanggal, ulp, penyulang_rabas, vol_rabas, penyulang_tebang, vol_tebang, penyulang_potong, vol_potong, keterangan)
            VALUES 
            ('$tanggal_clean', '$ulp_clean', '$rabas_clean', $vol_rabas, '$tebang_clean', $vol_tebang, '$potong_clean', $vol_potong, '$ket_clean')";

    if (mysql_query($sql)) {
        send_response(true, 'Data Rabas, Tebang, dan Potong berhasil disimpan!', $redirect, $is_ajax, ['insert_id' => mysql_insert_id()]);
    } else {
        send_response(false, 'Gagal menyimpan data: ' . mysql_error(), $redirect, $is_ajax);
    }
}

// 3. UPDATE / EDIT DATA
if ($action === 'edit') {
    $redirect = !empty($_POST['redirect']) ? $_POST['redirect'] : 'visualisasi.php';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        send_response(false, 'ID data tidak valid.', $redirect, $is_ajax);
    }

    $tanggal = isset($_POST['tanggal']) ? trim($_POST['tanggal']) : '';
    $ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : '';
    $penyulang_rabas = isset($_POST['penyulang_rabas']) ? trim($_POST['penyulang_rabas']) : '';
    $vol_rabas = isset($_POST['vol_rabas']) ? (int)$_POST['vol_rabas'] : 0;
    $penyulang_tebang = isset($_POST['penyulang_tebang']) ? trim($_POST['penyulang_tebang']) : '';
    $vol_tebang = isset($_POST['vol_tebang']) ? (int)$_POST['vol_tebang'] : 0;
    $penyulang_potong = isset($_POST['penyulang_potong']) ? trim($_POST['penyulang_potong']) : '';
    $vol_potong = isset($_POST['vol_potong']) ? (int)$_POST['vol_potong'] : 0;
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

    // Auto-extract jika volume tidak sengaja diketik di kolom penyulang
    if ($vol_rabas == 0 && preg_match('/^(.*?)\s*(\d+)$/', $penyulang_rabas, $m_rabas)) {
        $penyulang_rabas = trim($m_rabas[1]);
        $vol_rabas = (int)$m_rabas[2];
    }
    if ($vol_tebang == 0 && preg_match('/^(.*?)\s*(\d+)$/', $penyulang_tebang, $m_tebang)) {
        $penyulang_tebang = trim($m_tebang[1]);
        $vol_tebang = (int)$m_tebang[2];
    }
    if ($vol_potong == 0 && preg_match('/^(.*?)\s*(\d+)$/', $penyulang_potong, $m_potong)) {
        $penyulang_potong = trim($m_potong[1]);
        $vol_potong = (int)$m_potong[2];
    }

    if (empty($tanggal) || empty($ulp)) {
        send_response(false, 'Tanggal dan ULP wajib diisi.', $redirect, $is_ajax);
    }

    $tanggal_clean = mysql_real_escape_string($tanggal);
    $ulp_clean = mysql_real_escape_string($ulp);
    $rabas_clean = mysql_real_escape_string($penyulang_rabas);
    $tebang_clean = mysql_real_escape_string($penyulang_tebang);
    $potong_clean = mysql_real_escape_string($penyulang_potong);
    $ket_clean = mysql_real_escape_string($keterangan);
    $vol_rabas = (int)$vol_rabas;
    $vol_tebang = (int)$vol_tebang;
    $vol_potong = (int)$vol_potong;

    $sql = "UPDATE data_rabas_tebang SET 
            tanggal = '$tanggal_clean',
            ulp = '$ulp_clean',
            penyulang_rabas = '$rabas_clean',
            vol_rabas = $vol_rabas,
            penyulang_tebang = '$tebang_clean',
            vol_tebang = $vol_tebang,
            penyulang_potong = '$potong_clean',
            vol_potong = $vol_potong,
            keterangan = '$ket_clean'
            WHERE id = $id";

    if (mysql_query($sql)) {
        send_response(true, 'Data berhasil diperbarui!', $redirect, $is_ajax);
    } else {
        send_response(false, 'Gagal memperbarui data: ' . mysql_error(), $redirect, $is_ajax);
    }
}

// 4. DELETE / HAPUS DATA
if ($action === 'delete') {
    $redirect = !empty($_REQUEST['redirect']) ? $_REQUEST['redirect'] : 'visualisasi.php';
    $id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;

    if ($id <= 0) {
        send_response(false, 'ID data tidak valid.', $redirect, $is_ajax);
    }

    $sql = "DELETE FROM data_rabas_tebang WHERE id = $id";
    if (mysql_query($sql)) {
        send_response(true, 'Data berhasil dihapus!', $redirect, $is_ajax);
    } else {
        send_response(false, 'Gagal menghapus data: ' . mysql_error(), $redirect, $is_ajax);
    }
}

send_response(false, 'Aksi tidak dikenal.', 'visualisasi.php', $is_ajax);
