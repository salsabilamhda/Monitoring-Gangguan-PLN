<?php
require_once __DIR__ . '/apps_data.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <title>Portal Aplikasi Jaringan - PT PLN (Persero)</title>
    <meta content="Portal Khusus Aplikasi Jaringan PLN: Monitoring Jaringan dan SIMANTAP" name="description">
    
    <!-- Google Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="assets/css/icons.css" rel="stylesheet" type="text/css">

    <style>
        :root {
            --pln-primary: #0074b7;
            --pln-dark: #004d7c;
            --pln-yellow: #f8cf1c;
            --pln-green: #2ecc71;
            --pln-green-dark: #27ae60;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --bg-page: #f8fafc;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            --card-hover-shadow: 0 16px 28px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.06);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top Bar Container */
        .portal-topbar {
            background-color: #ffffff;
            border-bottom: 3px solid #ffca28;
            padding: 14px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .portal-brand {
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 14px;
        }

        .portal-brand:hover {
            text-decoration: none;
        }

        .brand-logo-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .pln-emblem {
            height: 44px;
            width: auto;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }

        .brand-title {
            font-size: 24px;
            font-weight: 900;
            letter-spacing: 0.8px;
            color: #1e293b;
            margin: 0;
        }

        .brand-subtitle {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.2px;
            color: #0284c7;
            margin: 0;
            text-transform: uppercase;
        }



        /* Main Container */
        .portal-main {
            flex: 1;
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
            padding: 36px 20px 50px 20px;
        }

        /* Search Section */
        .search-wrapper {
            margin-bottom: 34px;
        }

        .search-box {
            position: relative;
            background: #ffffff;
            border: 2px solid #bae6fd;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(2, 132, 199, 0.08);
            display: flex;
            align-items: center;
            padding: 6px 20px;
            transition: all 0.2s ease;
        }

        .search-box:focus-within {
            border-color: #0284c7;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15);
        }

        .search-box i.search-icon {
            font-size: 22px;
            color: #0284c7;
            margin-right: 14px;
        }

        .search-input {
            width: 100%;
            border: none;
            outline: none;
            font-size: 16px;
            font-weight: 500;
            color: #1e293b;
            padding: 10px 0;
            background: transparent;
        }

        .search-input::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .search-clear {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 20px;
            cursor: pointer;
            display: none;
            padding: 4px;
        }

        .search-clear:hover {
            color: #ef4444;
        }

        /* Applications Grid (Centered for 2 cards) */
        .apps-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 28px;
            max-width: 820px;
            margin: 0 auto;
        }

        @media (max-width: 680px) {
            .apps-grid {
                grid-template-columns: 1fr;
                max-width: 380px;
            }
            .portal-topbar {
                padding: 12px 18px;
            }
            .brand-title {
                font-size: 20px;
            }
        }

        /* Card Design */
        .app-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            text-decoration: none !important;
            color: inherit;
        }

        .app-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--card-hover-shadow);
            border-color: #0284c7;
            text-decoration: none;
        }

        .card-thumbnail-wrap {
            width: 100%;
            height: 190px;
            background: #f1f5f9;
            overflow: hidden;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid #f1f5f9;
        }

        .card-thumbnail {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .app-card:hover .card-thumbnail {
            transform: scale(1.04);
        }

        .card-body-wrap {
            padding: 16px 20px;
            text-align: center;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .app-title {
            font-size: 16px;
            font-weight: 800;
            color: #1e293b;
            margin: 0 0 4px 0;
            transition: color 0.2s ease;
        }

        .app-card:hover .app-title {
            color: #0284c7;
        }

        .app-desc {
            font-size: 12.5px;
            color: #64748b;
            margin: 0;
            line-height: 1.4;
        }

        /* No Results State */
        .no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 50px 20px;
            background: #ffffff;
            border-radius: 12px;
            border: 1px dashed #cbd5e1;
            display: none;
        }

        .no-results i {
            font-size: 44px;
            color: #94a3b8;
            margin-bottom: 10px;
        }

        /* Footer */
        .portal-footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 18px 20px;
            text-align: center;
            font-size: 13px;
            color: #64748b;
            margin-top: auto;
        }

        .portal-footer a {
            color: #0284c7;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <!-- Top Navigation Header -->
    <header class="portal-topbar">
        <a href="index.php" class="portal-brand">
            <div class="brand-logo-wrap">
                <img src="assets/images/apps/pln_logo.svg" alt="PLN Logo" class="pln-emblem">
                <div class="brand-text">
                    <h1 class="brand-title">JARINGAN</h1>
                    <span class="brand-subtitle">PORTAL APLIKASI JARINGAN</span>
                </div>
            </div>
        </a>


    </header>

    <!-- Main Content Area -->
    <main class="portal-main">

        <!-- Search Bar Section -->
        <section class="search-wrapper">
            <div class="search-box">
                <i class="mdi mdi-magnify search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Cari Aplikasi..." autocomplete="off">
                <button type="button" id="clearSearchBtn" class="search-clear" title="Hapus Pencarian">&times;</button>
            </div>
        </section>

        <!-- Applications Grid -->
        <section class="apps-grid" id="appsGrid">

            <?php foreach ($apps as $app): ?>
                <?php
                    $app_target = isset($app['target']) ? $app['target'] : '_self';
                    $app_desc   = isset($app['desc']) ? $app['desc'] : '';
                    $app_title  = isset($app['title']) ? $app['title'] : '';
                    $app_image  = isset($app['image']) ? $app['image'] : '';
                    $app_url    = isset($app['url']) ? $app['url'] : '#';
                ?>
                <a href="<?php echo htmlspecialchars($app_url); ?>" 
                   target="<?php echo htmlspecialchars($app_target); ?>" 
                   class="app-card" 
                   data-title="<?php echo htmlspecialchars(strtolower($app_title)); ?>" 
                   data-desc="<?php echo htmlspecialchars(strtolower($app_desc)); ?>"
                   title="<?php echo htmlspecialchars($app_title . ($app_desc ? ' - ' . $app_desc : '')); ?>">

                    <div class="card-thumbnail-wrap">
                        <img src="<?php echo htmlspecialchars($app_image); ?>" 
                             alt="<?php echo htmlspecialchars($app_title); ?>" 
                             class="card-thumbnail"
                             loading="lazy">
                    </div>

                    <div class="card-body-wrap">
                        <div class="app-title">
                            <?php echo htmlspecialchars($app_title); ?>
                        </div>
                        <?php if (!empty($app_desc)): ?>
                            <p class="app-desc"><?php echo htmlspecialchars($app_desc); ?></p>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>

            <!-- Empty Search State -->
            <div class="no-results" id="noResultsState">
                <i class="mdi mdi-file-search-outline"></i>
                <h5 style="font-weight: 700; color: #334155; margin-bottom: 6px;">Aplikasi Tidak Ditemukan</h5>
                <p style="color: #64748b; margin-bottom: 15px; font-size: 13.5px;">Tidak ditemukan aplikasi jaringan dengan kata kunci tersebut.</p>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnResetSearch">Reset Pencarian</button>
            </div>

        </section>

    </main>

    <!-- Footer -->
    <footer class="portal-footer">
        <div>
            Copyright &copy; <?php echo date('Y'); ?> PT PLN (Persero) - Portal Aplikasi Jaringan
        </div>
        <div style="margin-top: 4px; font-size: 12px; color: #94a3b8;">
            <a href="monitoring.php">Monitoring Jaringan</a> &bull; <a href="https://jaringanponorogo.com/simantap/login.php" target="_blank">SIMANTAP</a>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const clearSearchBtn = document.getElementById('clearSearchBtn');
            const appCards = document.querySelectorAll('.apps-grid .app-card');
            const noResultsState = document.getElementById('noResultsState');
            const btnResetSearch = document.getElementById('btnResetSearch');

            function filterApps() {
                const query = searchInput.value.trim().toLowerCase();
                let visibleCount = 0;

                if (query.length > 0) {
                    clearSearchBtn.style.display = 'block';
                } else {
                    clearSearchBtn.style.display = 'none';
                }

                appCards.forEach(function(card) {
                    const title = card.getAttribute('data-title') || '';
                    const desc = card.getAttribute('data-desc') || '';

                    const matchesQuery = query === '' || 
                                         title.includes(query) || 
                                         desc.includes(query);

                    if (matchesQuery) {
                        card.style.display = 'flex';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });

                if (visibleCount === 0) {
                    noResultsState.style.display = 'block';
                } else {
                    noResultsState.style.display = 'none';
                }
            }

            searchInput.addEventListener('input', filterApps);

            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                searchInput.focus();
                filterApps();
            });

            if (btnResetSearch) {
                btnResetSearch.addEventListener('click', function() {
                    searchInput.value = '';
                    filterApps();
                });
            }
        });
    </script>
</body>
</html>