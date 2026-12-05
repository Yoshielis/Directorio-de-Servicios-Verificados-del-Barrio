<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();
$_SESSION = [];
session_destroy();
header('Location: ' . u('index.php'));
exit;
