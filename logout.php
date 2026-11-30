<?php
declare(strict_types=1);
require __DIR__ . '/src/Auth.php';
Auth::iniciar();
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
