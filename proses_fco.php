<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connect.php';

/**
 * Pastikan tabel data_fco tersedia dan memiliki seluruh kolom sesuai sheet "jurnal FCO" di Excel.
 */
function ensure_data_fco_table() {
    $sql = "CREATE TABLE IF NOT EXISTS `data_fco` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `kode_j_apkt` VARCHAR(100) DEFAULT NULL,
        `tanggal` DATE NOT NULL,
        `up3` VARCHAR(100) NOT NULL,
        `ulp` VARCHAR(100) NOT NULL DEFAULT '',
        `penyulang` VARCHAR(100) NOT NULL,
        `fco_branch_trafo` VARCHAR(200) DEFAULT NULL,
        `jam_gangguan` TIME DEFAULT NULL,
        `jam_normal` TIME DEFAULT NULL,
        `lama_gguan` VARCHAR(50) DEFAULT NULL,
        `status_kode_j` VARCHAR(100) DEFAULT NULL,
        `jumlah_pelanggan` INT(11) DEFAULT NULL,
        `keterangan_penyebab` TEXT DEFAULT NULL,
        `tanggal_entry_kode_j` VARCHAR(50) DEFAULT NULL,
        `keterangan` TEXT DEFAULT NULL,
        `switching` VARCHAR(50) DEFAULT 'CO Trafo',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_tanggal` (`tanggal`),
        KEY `idx_up3` (`up3`),
        KEY `idx_ulp` (`ulp`),
        KEY `idx_penyulang` (`penyulang`),
        KEY `idx_kode_j` (`kode_j_apkt`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $res = mysql_query($sql);

    // Migrasi otomatis jika tabel lama sudah ada
    $existing_cols = [];
    $qc = @mysql_query("SHOW COLUMNS FROM `data_fco`");
    if ($qc) {
        while ($rc = mysql_fetch_assoc($qc)) {
            $existing_cols[$rc['Field']] = true;
        }
    }

    if (!isset($existing_cols['ulp'])) {
        @mysql_query("ALTER TABLE `data_fco` ADD COLUMN `ulp` VARCHAR(100) NOT NULL DEFAULT '' AFTER `up3`");
        @mysql_query("ALTER TABLE `data_fco` ADD KEY `idx_ulp` (`ulp`)");
    }
    if (!isset($existing_cols['switching'])) {
        @mysql_query("ALTER TABLE `data_fco` ADD COLUMN `switching` VARCHAR(50) DEFAULT 'CO Trafo' AFTER `keterangan`");
    }
    // Pastikan fco_branch_trafo boleh kosong & tanggal_entry_kode_j bisa simpan tanggal / kode
    @mysql_query("ALTER TABLE `data_fco` MODIFY COLUMN `fco_branch_trafo` VARCHAR(200) DEFAULT NULL");
    @mysql_query("ALTER TABLE `data_fco` MODIFY COLUMN `tanggal_entry_kode_j` VARCHAR(50) DEFAULT NULL");
    @mysql_query("ALTER TABLE `data_fco` MODIFY COLUMN `jumlah_pelanggan` INT(11) DEFAULT NULL");

    return $res;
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
 * Deteksi otomatis jenis switching (CO Trafo / CO Jaringan) jika tidak diisi manual.
 */
function infer_fco_switching($fco_text) {
    $u = strtoupper(trim((string)$fco_text));
    if (strpos($u, 'JARINGAN') !== false || strpos($u, 'BRANCH') !== false) {
        return 'CO Jaringan';
    }
    return 'CO Trafo';
}

/**
 * Ambil dan sanitasi payload form FCO dari POST.
 */
function parse_fco_post_payload() {
    $kode_j_apkt = isset($_POST['kode_j_apkt']) ? trim($_POST['kode_j_apkt']) : '';
    $tanggal = isset($_POST['tanggal']) ? trim($_POST['tanggal']) : '';
    $up3 = isset($_POST['up3']) ? trim($_POST['up3']) : '';
    $ulp = isset($_POST['ulp']) ? trim($_POST['ulp']) : '';
    $penyulang = isset($_POST['penyulang']) ? trim($_POST['penyulang']) : '';
    $fco_branch_trafo = isset($_POST['fco_branch_trafo']) ? trim($_POST['fco_branch_trafo']) : '';
    $jam_gangguan = isset($_POST['jam_gangguan']) ? trim($_POST['jam_gangguan']) : '';
    $jam_normal = isset($_POST['jam_normal']) ? trim($_POST['jam_normal']) : '';
    $lama_gguan = isset($_POST['lama_gguan']) ? trim($_POST['lama_gguan']) : '';
    $status_kode_j = isset($_POST['status_kode_j']) ? trim($_POST['status_kode_j']) : '';
    $jml_raw = isset($_POST['jumlah_pelanggan']) ? trim($_POST['jumlah_pelanggan']) : '';
    $jumlah_pelanggan = ($jml_raw !== '') ? max(0, (int)$jml_raw) : null;
    $keterangan_penyebab = isset($_POST['keterangan_penyebab']) ? trim($_POST['keterangan_penyebab']) : '';
    $tanggal_entry_kode_j = isset($_POST['tanggal_entry_kode_j']) ? trim($_POST['tanggal_entry_kode_j']) : '';
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';
    $switching = isset($_POST['switching']) ? trim($_POST['switching']) : '';

    if ($lama_gguan === '' && $jam_gangguan !== '' && $jam_normal !== '') {
        $lama_gguan = hitung_lama_gguan($jam_gangguan, $jam_normal);
    }
    if ($status_kode_j === '') {
        $status_kode_j = ($kode_j_apkt !== '') ? $kode_j_apkt : 'BELUM ADA KODE J';
    }
    if ($switching === '') {
        $switching = infer_fco_switching($fco_branch_trafo);
    }

    return [
        'kode_j_apkt' => $kode_j_apkt,
        'tanggal' => $tanggal,
        'up3' => $up3,
        'ulp' => $ulp,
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
        'switching' => $switching,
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

/**
 * Normalisasi tanggal dari Excel (M/D/YY, YYYY-MM-DD, DD/MM/YYYY, atau serial number) ke YYYY-MM-DD.
 */
function normalize_fco_date_input($val) {
    $val = trim((string)$val);
    if ($val === '') return '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
        return $val;
    }
    if (is_numeric($val) && (float)$val > 20000) {
        $unix = ((float)$val - 25569) * 86400;
        return gmdate('Y-m-d', (int)round($unix));
    }
    // Format M/D/YY atau M/D/YYYY (default SheetJS raw:false) atau DD/MM/YYYY
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2,4})$/', $val, $m)) {
        $p1 = (int)$m[1];
        $p2 = (int)$m[2];
        $yr = (int)$m[3];
        if ($yr < 100) $yr += 2000;
        if ($p1 > 12 && $p2 <= 12) {
            return sprintf('%04d-%02d-%02d', $yr, $p2, $p1);
        }
        return sprintf('%04d-%02d-%02d', $yr, $p1, $p2);
    }
    $ts = strtotime($val);
    return ($ts !== false) ? date('Y-m-d', $ts) : '';
}

/**
 * Normalisasi jam (H:MM atau HH:MM:SS) ke HH:MM:SS.
 */
function normalize_fco_time_input($val) {
    $val = trim((string)$val);
    if ($val === '') return '';
    if (preg_match('/^(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$/', $val, $m)) {
        $sec = isset($m[3]) && $m[3] !== '' ? (int)$m[3] : 0;
        return sprintf('%02d:%02d:%02d', (int)$m[1], (int)$m[2], $sec);
    }
    return '';
}

ensure_data_fco_table();

if (isset($_SERVER['SCRIPT_FILENAME']) && basename($_SERVER['SCRIPT_FILENAME']) === 'proses_fco.php') {
    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
    require_admin_action($is_ajax || $action === 'get' || $action === 'import_excel');
    $redirect = !empty($_REQUEST['redirect']) ? $_REQUEST['redirect'] : 'insertfco.php';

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
            $kode_j = trim((string)((isset($r['kode_j_apkt']) ? $r['kode_j_apkt'] : '')));
            $tanggal = normalize_fco_date_input((isset($r['tanggal']) ? $r['tanggal'] : ''));
            $up3 = trim((string)((isset($r['up3']) ? $r['up3'] : '')));
            $ulp = trim((string)((isset($r['ulp']) ? $r['ulp'] : '')));
            $penyulang = trim((string)((isset($r['penyulang']) ? $r['penyulang'] : '')));
            $fco = trim((string)((isset($r['fco_branch_trafo']) ? $r['fco_branch_trafo'] : '')));

            if ($tanggal === '' || $up3 === '' || $ulp === '' || $penyulang === '') {
                $skipped++;
                continue;
            }

            $jam_gg = normalize_fco_time_input((isset($r['jam_gangguan']) ? $r['jam_gangguan'] : ''));
            $jam_norm = normalize_fco_time_input((isset($r['jam_normal']) ? $r['jam_normal'] : ''));
            $lama = normalize_fco_time_input((isset($r['lama_gguan']) ? $r['lama_gguan'] : ''));
            if ($lama === '' && $jam_gg !== '' && $jam_norm !== '') {
                $lama = hitung_lama_gguan($jam_gg, $jam_norm);
            }
            $status_kode_j = trim((string)((isset($r['status_kode_j']) ? $r['status_kode_j'] : '')));
            if ($status_kode_j === '') {
                $status_kode_j = ($kode_j !== '') ? $kode_j : 'BELUM ADA KODE J';
            }
            $jml_raw = trim((string)((isset($r['jumlah_pelanggan']) ? $r['jumlah_pelanggan'] : '')));
            $jml_pel_sql = ($jml_raw !== '' && is_numeric($jml_raw)) ? max(0, (int)$jml_raw) : 'NULL';
            $penyebab = trim((string)((isset($r['keterangan_penyebab']) ? $r['keterangan_penyebab'] : '')));
            $tgl_entry = trim((string)((isset($r['tanggal_entry_kode_j']) ? $r['tanggal_entry_kode_j'] : '')));
            $ket = trim((string)((isset($r['keterangan']) ? $r['keterangan'] : '')));
            $switching = trim((string)((isset($r['switching']) ? $r['switching'] : '')));
            if ($switching === '') {
                $switching = infer_fco_switching($fco);
            }

            $kode_j_sql = sql_nullable_str($kode_j);
            $tanggal_sql = "'" . mysql_real_escape_string($tanggal) . "'";
            $up3_sql = "'" . mysql_real_escape_string($up3) . "'";
            $ulp_sql = "'" . mysql_real_escape_string($ulp) . "'";
            $penyulang_sql = "'" . mysql_real_escape_string($penyulang) . "'";
            $fco_sql = sql_nullable_str($fco);
            $jam_gg_sql = sql_nullable_str($jam_gg);
            $jam_norm_sql = sql_nullable_str($jam_norm);
            $lama_sql = sql_nullable_str($lama);
            $status_sql = sql_nullable_str($status_kode_j);
            $penyebab_sql = sql_nullable_str($penyebab);
            $tgl_entry_sql = sql_nullable_str($tgl_entry);
            $ket_sql = sql_nullable_str($ket);
            $switching_sql = sql_nullable_str($switching);

            // Cek duplikat berdasarkan Kode J APKT (jika ada), atau kombinasi tanggal+ulp+penyulang+fco+jam_gangguan
            $existing_id = 0;
            if ($kode_j !== '') {
                $q_chk = @mysql_query("SELECT id FROM data_fco WHERE kode_j_apkt = $kode_j_sql LIMIT 1");
                if ($q_chk && mysql_num_rows($q_chk) > 0) {
                    $existing_id = (int)mysql_fetch_assoc($q_chk)['id'];
                }
            } else {
                $jam_cond = ($jam_gg !== '') ? "jam_gangguan = $jam_gg_sql" : "jam_gangguan IS NULL";
                $q_chk = @mysql_query("SELECT id FROM data_fco WHERE tanggal = $tanggal_sql AND ulp = $ulp_sql AND penyulang = $penyulang_sql AND fco_branch_trafo = $fco_sql AND $jam_cond LIMIT 1");
                if ($q_chk && mysql_num_rows($q_chk) > 0) {
                    $existing_id = (int)mysql_fetch_assoc($q_chk)['id'];
                }
            }

            if ($existing_id > 0) {
                if ($mode === 'replace') {
                    $sql_upd = "UPDATE data_fco SET
                        kode_j_apkt = $kode_j_sql, tanggal = $tanggal_sql, up3 = $up3_sql, ulp = $ulp_sql,
                        penyulang = $penyulang_sql, fco_branch_trafo = $fco_sql,
                        jam_gangguan = $jam_gg_sql, jam_normal = $jam_norm_sql, lama_gguan = $lama_sql,
                        status_kode_j = $status_sql, jumlah_pelanggan = $jml_pel_sql,
                        keterangan_penyebab = $penyebab_sql, tanggal_entry_kode_j = $tgl_entry_sql,
                        keterangan = $ket_sql, switching = $switching_sql
                        WHERE id = $existing_id";
                    if (mysql_query($sql_upd)) {
                        $updated++;
                    } else {
                        $failed++;
                        if (count($errors) < 5) $errors[] = "Baris " . ($idx + 1) . ": " . mysql_error();
                    }
                } else {
                    $skipped++;
                }
            } else {
                $sql_ins = "INSERT INTO data_fco (
                    kode_j_apkt, tanggal, up3, ulp, penyulang, fco_branch_trafo,
                    jam_gangguan, jam_normal, lama_gguan, status_kode_j,
                    jumlah_pelanggan, keterangan_penyebab, tanggal_entry_kode_j, keterangan, switching
                ) VALUES (
                    $kode_j_sql, $tanggal_sql, $up3_sql, $ulp_sql, $penyulang_sql, $fco_sql,
                    $jam_gg_sql, $jam_norm_sql, $lama_sql, $status_sql,
                    $jml_pel_sql, $penyebab_sql, $tgl_entry_sql, $ket_sql, $switching_sql
                )";
                if (mysql_query($sql_ins)) {
                    $inserted++;
                } else {
                    $failed++;
                    if (count($errors) < 5) $errors[] = "Baris " . ($idx + 1) . ": " . mysql_error();
                }
            }
        }

        echo json_encode([
            'success' => true,
            'message' => "Import FCO selesai: $inserted ditambah, $updated diperbarui, $skipped dilewati, $failed gagal.",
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
        if ($d['tanggal'] === '' || $d['up3'] === '' || $d['ulp'] === '' || $d['penyulang'] === '') {
            send_fco_response(false, 'Kolom TANGGAL, UP3, ULP, dan PENYULANG wajib diisi.', $redirect, $is_ajax);
        }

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

        if ($action === 'add') {
            $sql = "INSERT INTO data_fco (
                        kode_j_apkt, tanggal, up3, ulp, penyulang, fco_branch_trafo,
                        jam_gangguan, jam_normal, lama_gguan, status_kode_j,
                        jumlah_pelanggan, keterangan_penyebab, tanggal_entry_kode_j, keterangan, switching
                    ) VALUES (
                        $kode_j_sql, $tanggal_sql, $up3_sql, $ulp_sql, $penyulang_sql, $fco_sql,
                        $jam_gg_sql, $jam_norm_sql, $lama_sql, $status_sql,
                        $jml_pel_sql, $penyebab_sql, $tgl_entry_sql, $ket_sql, $switching_sql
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
