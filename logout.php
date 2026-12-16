<?php
require_once __DIR__ . '/connect.php';
logout_admin();
header('Location: monitoring.php');
exit;
