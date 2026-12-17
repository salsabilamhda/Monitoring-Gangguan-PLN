<?php
function isKodeJGangguan($kodegangguan) {
    $trimmed = trim((string)$kodegangguan);
    return $trimmed !== '' && stripos($trimmed, 'J') === 0;
}

function ensureRekapKodeJTable() {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $checkTable = @mysql_query("SHOW TABLES LIKE 'rekap_gangguan_kode_j'");
    $tableExists = $checkTable && mysql_num_rows($checkTable) > 0;

    if (!$tableExists) {
        $created = @mysql_query("CREATE TABLE IF NOT EXISTS `rekap_gangguan_kode_j` LIKE `datagangguan`");
        if ($created) {
            @mysql_query("INSERT INTO `rekap_gangguan_kode_j` (
                tglgangguan, kat_gangguan, unit, penyulang, keypointid, kategorigangguan,
                tglmasuk, relay, fasa, kv0, inetral, ir, ies, it, cuacakode, jeniskode,
                hasiltemuan, foto1, foto2, latlokasi, longlokasi, hitung, kodegangguan
            )
            SELECT
                tglgangguan, kat_gangguan, unit, penyulang, keypointid, kategorigangguan,
                tglmasuk, relay, fasa, kv0, inetral, ir, ies, it, cuacakode, jeniskode,
                hasiltemuan, foto1, foto2, latlokasi, longlokasi, hitung, kodegangguan
            FROM `datagangguan`
            WHERE UPPER(LEFT(TRIM(kodegangguan), 1)) = 'J'");
        }
    }
}

function getRekapKodeJViewSubquery() {
    return "(SELECT 
        a.kodegangguan, a.idgangguan, a.tglgangguan, a.kat_gangguan, a.unit, a.penyulang,
        a.keypointid, a.kategorigangguan, a.tglmasuk, a.relay, a.fasa, a.kv0, a.inetral,
        a.ir, a.ies, a.it, a.cuacakode, a.jeniskode, a.hasiltemuan, a.foto1, a.foto2,
        a.latlokasi, a.longlokasi, a.hitung,
        COALESCE(b.uraian, '') AS uraian,
        COALESCE(c.uraianpenyul, '') AS uraianpenyul,
        TIMESTAMPDIFF(MINUTE, a.tglgangguan, a.tglmasuk) AS selisih_menit,
        COALESCE(d.keterangan, '') AS keterangan,
        COALESCE(e.uraiancuaca, '') AS uraiancuaca,
        COALESCE(f.uraianjenisgangguan, '') AS uraianjenisgangguan
    FROM rekap_gangguan_kode_j a
    LEFT JOIN kodeunit b ON a.unit = b.kodeunit
    LEFT JOIN kodepenyulang c ON a.penyulang = c.kodepenyul
    LEFT JOIN kodekeypoint d ON a.keypointid = d.idkeypoint
    LEFT JOIN kodecuaca e ON a.cuacakode = e.idcuaca
    LEFT JOIN kodejenisgangguan f ON a.jeniskode = f.idjenisgangguan
    WHERE UPPER(LEFT(TRIM(a.kodegangguan), 1)) = 'J') AS v_rekap_kodej";
}

function safeUnlinkUploadIfUnused($filename, $otherTable) {
    if (empty($filename)) {
        return;
    }
    $path = "uploads/" . $filename;
    if (!file_exists($path)) {
        return;
    }
    $checkTable = @mysql_query("SHOW TABLES LIKE '$otherTable'");
    if ($checkTable && mysql_num_rows($checkTable) > 0) {
        $esc = mysql_real_escape_string($filename);
        $q = @mysql_query("SELECT COUNT(*) FROM `$otherTable` WHERE foto1 = '$esc' OR foto2 = '$esc'");
        if ($q) {
            $row = mysql_fetch_row($q);
            if ($row && intval($row[0]) > 0) {
                return; // Still referenced by the other table, do not delete file from disk
            }
        }
    }
    @unlink($path);
}

function upsertRekapKodeJFromImport($dup_where, $fields, $duplicate_mode = 'replace') {
    if (!isKodeJGangguan((isset($fields['kodegangguan']) ? $fields['kodegangguan'] : ''))) {
        return;
    }
    ensureRekapKodeJTable();

    $checkKj = @mysql_query("SELECT idgangguan, foto1, foto2, latlokasi, longlokasi FROM rekap_gangguan_kode_j WHERE $dup_where LIMIT 1");
    if ($checkKj && mysql_num_rows($checkKj) > 0) {
        if ($duplicate_mode === 'skip') {
            return;
        }
        $existingKj = mysql_fetch_assoc($checkKj);
        $kjId = intval($existingKj['idgangguan']);
        $finalFoto1 = !empty($fields['foto1']) ? $fields['foto1'] : $existingKj['foto1'];
        $finalFoto2 = !empty($fields['foto2']) ? $fields['foto2'] : $existingKj['foto2'];
        $finalLat = ($fields['latlokasi'] !== '') ? $fields['latlokasi'] : $existingKj['latlokasi'];
        $finalLong = ($fields['longlokasi'] !== '') ? $fields['longlokasi'] : $existingKj['longlokasi'];

        $updateKj = "UPDATE rekap_gangguan_kode_j SET
            tglgangguan = '{$fields['tglgangguan']}',
            kat_gangguan = '{$fields['kat_gangguan']}',
            unit = '{$fields['unit']}',
            penyulang = '{$fields['penyulang']}',
            keypointid = '{$fields['keypointid']}',
            kategorigangguan = '{$fields['kategorigangguan']}',
            tglmasuk = '{$fields['tglmasuk']}',
            relay = '{$fields['relay']}',
            fasa = '{$fields['fasa']}',
            kv0 = '{$fields['kv0']}',
            inetral = '{$fields['inetral']}',
            ir = '{$fields['ir']}',
            ies = '{$fields['ies']}',
            it = '{$fields['it']}',
            cuacakode = '{$fields['cuacakode']}',
            jeniskode = '{$fields['jeniskode']}',
            hasiltemuan = '{$fields['hasiltemuan']}',
            foto1 = '$finalFoto1',
            foto2 = '$finalFoto2',
            latlokasi = '$finalLat',
            longlokasi = '$finalLong',
            kodegangguan = '{$fields['kodegangguan']}'
            WHERE idgangguan = $kjId";
        @mysql_query($updateKj);
    } else {
        $insertKj = "INSERT INTO rekap_gangguan_kode_j (
            tglgangguan, kat_gangguan, unit, penyulang, keypointid, kategorigangguan,
            tglmasuk, relay, fasa, kv0, inetral, ir, ies, it, cuacakode, jeniskode,
            hasiltemuan, foto1, foto2, latlokasi, longlokasi, kodegangguan
        ) VALUES (
            '{$fields['tglgangguan']}', '{$fields['kat_gangguan']}', '{$fields['unit']}', '{$fields['penyulang']}', '{$fields['keypointid']}', '{$fields['kategorigangguan']}',
            '{$fields['tglmasuk']}', '{$fields['relay']}', '{$fields['fasa']}', '{$fields['kv0']}', '{$fields['inetral']}', '{$fields['ir']}', '{$fields['ies']}', '{$fields['it']}',
            '{$fields['cuacakode']}', '{$fields['jeniskode']}', '{$fields['hasiltemuan']}', '{$fields['foto1']}', '{$fields['foto2']}', '{$fields['latlokasi']}', '{$fields['longlokasi']}', '{$fields['kodegangguan']}'
        )";
        @mysql_query($insertKj);
    }
}
?>
