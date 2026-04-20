<?php

class Database {
    private static $conn = null;

    public static function connect() {
        // echo getenv('DB_HOST'); // outputs: localhost
        // if (self::$conn === null) {
        //     $dsn = "mysql:host=localhost;dbname=company_db;charset=utf8mb4";
        //     $username = "root";
        //     $password = "";

        //     try {
        //         self::$conn = new PDO($dsn, $username, $password);
        //         self::$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        //         // echo "<span style='color:green;'>Connection Established </span><br>";   
        //     } catch (PDOException $e) {
        //         die("DB Connection failed: " . $e->getMessage());
        //     }
        // }
  if (self::$conn === null) {
// use environment variables defined in .env file in config dir and loaded by env.php in index.php
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $db   = $_ENV['DB_NAME'] ?? '';
            $user = $_ENV['DB_USER'] ?? '';
            $pass = $_ENV['DB_PASS'] ?? '';

            $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

            try {
                self::$conn = new PDO($dsn, $user, $pass);
                self::$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            } catch (PDOException $e) {
                die("DB Connection failed: " . $e->getMessage());
            }
        }


        return self::$conn;
    }
}

