<?php
define('CAMPUS_AUTH_WRITE', true);
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

(new AuthService())->logout();
header('Location: index.php');
exit();
