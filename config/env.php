<?php

function loadEnv($path) {
    
    if (!file_exists($path)) return;

    // This line reads a file and turns it into an array of lines (ignoring empty lines and lines that start with #). Each line is expected to be in the format KEY=VALUE. The function then splits each line into a key and value, trims any whitespace, and stores them in the $_ENV superglobal array as well as using putenv() to set them as environment variables for the current process. This allows you to access these variables using getenv() or through the $_ENV array elsewhere in your application.
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
   
    foreach ($lines as $line) {

        if (strpos($line, '=') === false) continue;
        if (str_starts_with(trim($line), '#')) continue;

        [$key, $value] = explode('=', $line, 2);

        $_ENV[trim($key)] = trim($value);
        putenv(trim($key) . '=' . trim($value));
       
    }
}