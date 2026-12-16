<?php
require_once __DIR__ . '/connect.php';

if (is_admin()) {
    header('Location: monitoring.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    if (login_admin($username, $password)) {
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><script>window.top.location.href = "monitoring.php";</script></body></html>';
        exit;
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <title>Login Admin - Monitoring Gangguan PLN</title>
  <link rel="shortcut icon" href="assets/images/favicon.ico">
  <link href="assets/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="assets/css/icons.css" rel="stylesheet" type="text/css">
  <link href="assets/css/style.css" rel="stylesheet" type="text/css">
  <style>
    body {
      background: linear-gradient(135deg, #242c6d 0%, #004d7c 100%) !important;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      border-radius: 14px;
      border: none;
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25);
    }
    .btn-pln {
      background-color: #242c6d;
      border-color: #242c6d;
      color: #fff;
      font-weight: 600;
    }
    .btn-pln:hover {
      background-color: #1b2256;
      border-color: #1b2256;
      color: #fff;
    }
  </style>
</head>
<body>
  <div class="card login-card">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <h4 class="font-weight-bold mb-1" style="color:#242c6d;">Login Admin</h4>
        <p class="text-muted small mb-0">Monitoring Gangguan PLN UP3 Ponorogo</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small" role="alert">
          <i class="mdi mdi-alert-circle-outline mr-1"></i><?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <div class="form-group mb-3">
          <label for="username" class="font-weight-bold small text-secondary">Username</label>
          <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username admin" required autofocus>
        </div>
        <div class="form-group mb-4">
          <label for="password" class="font-weight-bold small text-secondary">Password</label>
          <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-pln btn-lg btn-block mb-3">
          <i class="mdi mdi-login mr-1"></i> Masuk sebagai Admin
        </button>
      </form>

      <div class="text-center pt-2 border-top">
        <a href="monitoring.php" target="_top" class="text-secondary small">
          <i class="mdi mdi-eye-outline mr-1"></i> Lanjutkan sebagai Guest (Hanya Lihat)
        </a>
      </div>
    </div>
  </div>
</body>
</html>
