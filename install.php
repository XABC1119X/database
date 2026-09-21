<?php


require_once __DIR__ . '/core/Database.php';

$config = require __DIR__ . '/config/database.php';

try {
    DatabaseInitializer::install();
    Database::connect();
    
} catch (Throwable $e) {
    http_response_code(500);
   
}
