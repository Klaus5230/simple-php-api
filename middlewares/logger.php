<?php

class Logger {
    public static function handle() {
        // php error_log() writes to the server's error log found infile C:\xampp\php\logs\php_error_log)
        error_log($_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI']);
        // also log to a custom file
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        file_put_contents(__DIR__ . '/../logs/requests.log', date('Y-m-d H:i:s') . " " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI'] . " " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n", FILE_APPEND);
      
    }
}