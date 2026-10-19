<?php
/**
 * Web SIGAP Jaringan PLN
 * Portal Akses SIGAP (Sistem Informasi Gangguan & Penanganan Terpadu)
 */

$sigap_url = 'http://10.14.152.88/sigap/'; // URL default SIGAP lokal, dapat disesuaikan
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web SIGAP Jaringan - PT PLN (Persero)</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="assets/css/icons.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pln-blue: #0074b7;
            --pln-dark: #004d7c;
            --pln-yellow: #f8cf1c;
            --pln-red: #d32f2f;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 0;
            color: #1e293b;
        }
        .sigap-header {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: white;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .brand-box {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .btn-back {
            background: rgba(255,255,255,0.15);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-back:hover {
            background: white;
            color: #0284c7;
            text-decoration: none;
        }
        .container-box {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .sigap-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            text-align: center;
            padding: 40px 30px;
        }
        .badge-live {
            background: #dcfce7;
            color: #166534;
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-live::before {
            content: '';
            width: 8px;
            height: 8px;
            background: #22c55e;
            border-radius: 50%;
            display: inline-block;
        }
    </style>
</head>
<body>

    <header class="sigap-header">
        <div class="brand-box">
            <img src="assets/images/apps/pln_logo.svg" alt="PLN Logo" style="height: 38px;">
            <div>
                <h4 style="margin: 0; font-weight: 800; font-size: 18px; letter-spacing: 0.5px;">WEB SIGAP JARINGAN</h4>
                <p style="margin: 0; font-size: 12px; opacity: 0.85;">Sistem Informasi Gangguan &amp; Penanganan Terpadu</p>
            </div>
        </div>
        <div>
            <a href="index.php" class="btn-back">
                <i class="mdi mdi-arrow-left"></i> Kembali ke Portal Utama
            </a>
        </div>
    </header>

    <div class="container-box">
        <div class="sigap-card">
            <span class="badge-live">Sistem Terintegrasi Jaringan PLN</span>
            <div style="margin: 25px 0 15px 0;">
                <img src="assets/images/apps/sigap.svg" alt="Preview Sigap" style="max-width: 380px; width: 100%; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
            </div>
            <h2 style="font-weight: 800; color: #0f172a; margin-bottom: 8px;">Akses Aplikasi Web SIGAP</h2>
            <p style="color: #64748b; max-width: 600px; margin: 0 auto 25px auto; font-size: 14.5px; line-height: 1.6;">
                Web SIGAP digunakan oleh petugas regu pelayanan teknik dan dispatcher untuk pelaporan, dispatch regu penanganan, dan verifikasi status pemulihan sistem jaringan secara real-time.
            </p>

            <div style="display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">
                <a href="<?php echo htmlspecialchars($sigap_url); ?>" target="_blank" class="btn btn-primary" style="background: #0284c7; border: none; padding: 12px 28px; border-radius: 10px; font-weight: 700; font-size: 15px; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);">
                    <i class="mdi mdi-open-in-new"></i> Buka Web SIGAP Lokal
                </a>
                <a href="monitoring.php" class="btn btn-outline-secondary" style="padding: 12px 24px; border-radius: 10px; font-weight: 600; font-size: 15px;">
                    <i class="mdi mdi-monitor-dashboard"></i> Buka Web Monitoring
                </a>
            </div>

            <div style="margin-top: 35px; padding-top: 25px; border-top: 1px solid #f1f5f9; font-size: 13px; color: #94a3b8;">
                <p style="margin: 0;">Target URL Server Lokal: <code style="background: #f1f5f9; color: #0284c7; padding: 3px 8px; border-radius: 4px;"><?php echo htmlspecialchars($sigap_url); ?></code></p>
                <p style="margin: 5px 0 0 0;">Jika alamat IP server SIGAP berbeda pada jaringan Anda, URL dapat diperbarui di pengaturan portal.</p>
            </div>
        </div>
    </div>

</body>
</html>
