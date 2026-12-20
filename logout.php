<?php
require __DIR__ . '/includes/bootstrap.php';
if (hash_equals($_SESSION['csrf'] ?? '', (string)($_GET['t'] ?? ''))) auth_logout();
header('Location: index.php');