<?php
session_start();
require_once __DIR__ . '/bootstrap.php';

(new AuthService())->logout();
header('Location: index.php');
exit();
