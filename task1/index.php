<?php
// index.php (The API Router)
header("Content-Type: application/json");

require 'config.php';

// Select database
try {
    $pdo->exec("USE `$dbName`");
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database not setup. Run setup.php first."]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Router Sederhana
if ($method === 'POST' && strpos($uri, '/api/orders') !== false) {
    handleCreateOrder($pdo);
} else {
    http_response_code(404);
    echo json_encode(["error" => "Endpoint not found"]);
}

function handleCreateOrder($pdo) {
    // Mengambil input JSON
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['items']) || !is_array($input['items']) || count($input['items']) === 0) {
        http_response_code(400);
        echo json_encode(["error" => "Order must contain at least one Order Item."]);
        return;
    }

    try {
        // PESSIMISTIC LOCKING: Start transaction untuk mencegah Race Condition
        $pdo->beginTransaction();

        $totalPrice = 0;
        $orderItemsData = [];

        // SELECT ... FOR UPDATE akan mengunci row produk tersebut selama transaksi berjalan.
        // Jika ada ratusan request bersamaan, database akan mengantrekannya satu per satu secara aman.
        $stmt = $pdo->prepare("SELECT id, name, price, quantity FROM products WHERE id = ? FOR UPDATE");

        foreach ($input['items'] as $item) {
            if (!isset($item['product_id']) || !isset($item['quantity']) || $item['quantity'] <= 0) {
                throw new Exception("Invalid item data.", 400);
            }

            $stmt->execute([$item['product_id']]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception("Product ID {$item['product_id']} not found.", 404);
            }

            // TECHNICAL REQUIREMENT 3: Prevent negative inventory
            if ($product['quantity'] < $item['quantity']) {
                throw new Exception("Insufficient stock for product '{$product['name']}'. Available: {$product['quantity']}.", 400);
            }

            $itemPrice = $product['price'];
            $totalPrice += ($itemPrice * $item['quantity']);

            $orderItemsData[] = [
                'product_id' => $product['id'],
                'quantity' => $item['quantity'],
                'price' => $itemPrice
            ];
            
            // Kurangi stok inventori
            $updateStmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
            $updateStmt->execute([$item['quantity'], $product['id']]);
        }

        // Insert tabel Orders
        $insertOrderStmt = $pdo->prepare("INSERT INTO orders (total_price, status) VALUES (?, 'success')");
        $insertOrderStmt->execute([$totalPrice]);
        $orderId = $pdo->lastInsertId();

        // Insert tabel Order Items
        $insertItemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($orderItemsData as $itemData) {
            $insertItemStmt->execute([$orderId, $itemData['product_id'], $itemData['quantity'], $itemData['price']]);
        }

        // Commit transaksi - lock row dilepaskan, request berikutnya baru boleh dieksekusi oleh MySQL
        $pdo->commit();

        http_response_code(201);
        echo json_encode([
            "message" => "Order created successfully",
            "order_id" => $orderId
        ]);

    } catch (Exception $e) {
        // Rollback semua perubahan database jika terjadi error atau stok tidak cukup
        $pdo->rollBack();
        
        $code = $e->getCode();
        if ($code < 100 || $code > 599) $code = 500;
        
        http_response_code($code);
        echo json_encode(["error" => $e->getMessage()]);
    }
}
