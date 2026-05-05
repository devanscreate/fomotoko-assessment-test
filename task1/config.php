<?php
// config.php
$dbHost = 'sql200.infinityfree.com';
$dbUser = 'if0_41835716';
$dbPass = 'd3vanr3giana';
$dbName = 'if0_41835716_db_fomotoko';

// Mengkoneksikan langsung ke nama database
try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(json_encode(["error" => "Database connection failed: " . $e->getMessage()]));
}
