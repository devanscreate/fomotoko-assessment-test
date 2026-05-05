<?php
// test_race_condition.php
// Script ini digunakan untuk mensimulasikan ribuan klik/pembelian bersamaan (Race Condition) di Flash Sale.

echo "Starting Race Condition Test...\n";

// URL Endpoint API (Sesuaikan dengan path XAMPP jika berbeda)
$apiUrl = 'http://localhost/assessment_test/task1/index.php/api/orders';

// Reset database sebelum mulai test
require 'config.php';
$pdo->exec("USE `$dbName`");
$pdo->exec("UPDATE products SET quantity = 5 WHERE id = 1"); // Set stok hanya 5
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("TRUNCATE TABLE order_items");
$pdo->exec("TRUNCATE TABLE orders");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "Database reset: Product ID 1 now has exactly 5 quantity.\n";
echo "Simulating 50 CONCURRENT requests to buy 1 item each...\n";

// Menggunakan curl_multi untuk menembak API secara PARALEL/BERSAMAAN (Mensimulasikan Race Condition)
$mh = curl_multi_init();
$chArray = [];

$totalRequests = 50;

$payload = json_encode([
    "items" => [
        [
            "product_id" => 1,
            "quantity" => 1
        ]
    ]
]);

for ($i = 0; $i < $totalRequests; $i++) {
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload)
    ]);
    
    curl_multi_add_handle($mh, $ch);
    $chArray[$i] = $ch;
}

// Eksekusi semua request secara asinkronus di waktu yang sama
$running = null;
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh);
} while ($running > 0);

// Menganalisa hasil
$successCount = 0;
$failCount = 0;
$errors = [];

for ($i = 0; $i < $totalRequests; $i++) {
    $response = curl_multi_getcontent($chArray[$i]);
    $httpCode = curl_getinfo($chArray[$i], CURLINFO_HTTP_CODE);
    
    if ($httpCode === 201) {
        $successCount++;
    } else {
        $failCount++;
        $decoded = json_decode($response, true);
        $errMsg = $decoded['error'] ?? 'Unknown error';
        if (!isset($errors[$errMsg])) {
            $errors[$errMsg] = 0;
        }
        $errors[$errMsg]++;
    }
    curl_multi_remove_handle($mh, $chArray[$i]);
}

curl_multi_close($mh);

echo "\n--- Test Results ---\n";
echo "Total requests sent : $totalRequests\n";
echo "Successful orders   : $successCount\n";
echo "Failed orders       : $failCount\n";

if (!empty($errors)) {
    echo "\nFailure reasons:\n";
    foreach ($errors as $msg => $count) {
        echo "- $msg ($count times)\n";
    }
}

// Memastikan stok tidak menjadi negatif (minus) di database
$stmt = $pdo->query("SELECT quantity FROM products WHERE id = 1");
$finalQty = $stmt->fetchColumn();

echo "\nFinal Product Quantity in Database: $finalQty\n";

if ($finalQty >= 0 && $successCount == 5 && $finalQty == 0) {
    echo "\n[SUCCESS] RACE CONDITION HANDLED SUCCESSFULLY!\n";
    echo "Sistem berhasil mencegah stok negatif meskipun diserang 50 request bersamaan.\n";
} else {
    echo "\n[FAILED] Race condition occurred or unexpected results.\n";
}
