<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
Auth::iniciar();
$_SESSION = [];
session_destroy();
header('Location: ' . u('index.php'));
exit;
