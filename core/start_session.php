<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/MysqlSessions.php';

function sessionUnavailable(Throwable $error): never
{
    error_log('Campus session failed: ' . get_class($error));
    http_response_code(503);
    header('Cache-Control: no-store');
    exit('Session unavailable');
}

try {
    $mode = getenv('CAMPUS_SESSION_STORE') ?: 'local';
    if (!in_array($mode, ['local', 'mysql'], true)) {
        throw new RuntimeException('Unknown session store');
    }
    $options = [
        'use_strict_mode' => 1, 'use_only_cookies' => 1,
        'cookie_httponly' => 1, 'cookie_samesite' => 'Lax', 'cookie_path' => '/',
    ];
    if ($mode === 'mysql') {
        session_name('CAMPUSSID');
        $options['cookie_secure'] = getenv('CAMPUS_COOKIE_SECURE') === '0' ? 0 : 1;
        $options['gc_probability'] = 1;
        $options['gc_divisor'] = 100;
        $options['gc_maxlifetime'] = 1800;
        if (!session_set_save_handler(new MysqlSessions(Database::connect()), true)) {
            throw new RuntimeException('Cannot set handler');
        }
    }
    if (!session_start($options)) throw new RuntimeException('Session start failed');
    // Only authentication endpoints modify the session. Polling must not hold a lock.
    if (!defined('CAMPUS_AUTH_WRITE') && !session_write_close()) {
        throw new RuntimeException('Cannot close session');
    }
} catch (Throwable $e) {
    sessionUnavailable($e);
}
