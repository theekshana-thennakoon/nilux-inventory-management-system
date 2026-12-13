<?php
/**
 * Items API
 * CRUD & Barcode generation for Inventory Items
 * Model: Each item is an individual unit (Quantity = 1)
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

// Helper function to generate a unique barcode
function generateUniqueBarcode($pdo) {
    do {
        // Format: NLX-YYMMDD-XXXX (4 random digits)
        $datePart = date('ymd');
        $randPart = str_pad(mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $barcode = 'NLX' . $datePart . $randPart;

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE barcode = ?");
        $stmt->execute([$barcode]);
        $exists = $stmt->fetchColumn() > 0;
    } while ($exists);

    return $barcode;
}

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'list') {
            $search = trim($_GET['search'] ?? '');
            if ($search !== '') {
                $stmt = $pdo->prepare("
                    SELECT * FROM items 
                    WHERE item_name LIKE ? OR brand LIKE ? OR barcode LIKE ?
                    ORDER BY id DESC
                ");
                $param = "%{$search}%";
                $stmt->execute([$param, $param, $param]);
            } else {
                $stmt = $pdo->query("SELECT * FROM items ORDER BY id DESC");
            }
            $items = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $items]);
            exit;
        }

        if ($action === 'get') {
            $id = intval($_GET['id'] ?? 0);
            $barcode = trim($_GET['barcode'] ?? '');

            if ($id > 0) {
                $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
                $stmt->execute([$id]);
            } elseif ($barcode !== '') {
                $stmt = $pdo->prepare("SELECT * FROM items WHERE barcode = ?");
                $stmt->execute([$barcode]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Item ID or Barcode required.']);
                exit;
            }

            $item = $stmt->fetch();
            if ($item) {
                echo json_encode(['success' => true, 'data' => $item]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Item not found.']);
            }
            exit;
        }

        if ($action === 'generate_barcode') {
            $code = generateUniqueBarcode($pdo);
            echo json_encode(['success' => true, 'barcode' => $code]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $action = $data['action'] ?? '';

        if ($action === 'add') {
            $item_name = trim($data['item_name'] ?? '');
            $brand = trim($data['brand'] ?? '');
            $description = trim($data['description'] ?? '');
            $custom_barcode = trim($data['barcode'] ?? '');

            if ($item_name === '' || $brand === '') {
                echo json_encode(['success' => false, 'message' => 'Item name and Brand are required.']);
                exit;
            }

            // All items have strictly 1 quantity
            $quantity = 1;

            // Barcode can be entered manually or generated automatically
            if ($custom_barcode !== '') {
                $check = $pdo->prepare("SELECT id FROM items WHERE barcode = ?");
                $check->execute([$custom_barcode]);
                if ($check->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'This barcode is already assigned to another item. Please enter a unique barcode.']);
                    exit;
                }
                $barcode = $custom_barcode;
            } else {
                $barcode = generateUniqueBarcode($pdo);
            }

            $pdo->beginTransaction();

            $insertStmt = $pdo->prepare("
                INSERT INTO items (item_name, brand, barcode, quantity, description) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([$item_name, $brand, $barcode, $quantity, $description]);
            $itemId = $pdo->lastInsertId();

            // Log opening stock transaction (1 unit)
            $stockStmt = $pdo->prepare("
                INSERT INTO stock_transactions (item_id, type, quantity, previous_stock, new_stock, reference_note) 
                VALUES (?, 'INITIAL', 1, 0, 1, 'Initial registration (1 unit)')
            ");
            $stockStmt->execute([$itemId]);

            $pdo->commit();

            // Fetch newly created item
            $fetchStmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
            $fetchStmt->execute([$itemId]);
            $newItem = $fetchStmt->fetch();

            echo json_encode([
                'success' => true,
                'message' => 'Item registered successfully (Qty: 1) with barcode assigned.',
                'data' => $newItem
            ]);
            exit;
        }

        if ($action === 'update') {
            $id = intval($data['id'] ?? 0);
            $item_name = trim($data['item_name'] ?? '');
            $brand = trim($data['brand'] ?? '');
            $description = trim($data['description'] ?? '');
            $barcode = trim($data['barcode'] ?? '');

            if ($id <= 0 || $item_name === '' || $brand === '') {
                echo json_encode(['success' => false, 'message' => 'Valid ID, Item name, and Brand are required.']);
                exit;
            }

            // If barcode was updated, check uniqueness against other items
            if ($barcode !== '') {
                $check = $pdo->prepare("SELECT id FROM items WHERE barcode = ? AND id != ?");
                $check->execute([$barcode, $id]);
                if ($check->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Another item already has this barcode.']);
                    exit;
                }
            } else {
                // Keep existing barcode if empty
                $cur = $pdo->prepare("SELECT barcode FROM items WHERE id = ?");
                $cur->execute([$id]);
                $barcode = $cur->fetchColumn();
            }

            $updateStmt = $pdo->prepare("
                UPDATE items 
                SET item_name = ?, brand = ?, description = ?, barcode = ? 
                WHERE id = ?
            ");
            $updateStmt->execute([$item_name, $brand, $description, $barcode, $id]);

            echo json_encode(['success' => true, 'message' => 'Item updated successfully.']);
            exit;
        }

        if ($action === 'delete') {
            $id = intval($data['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid item ID.']);
                exit;
            }

            $delStmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
            $delStmt->execute([$id]);

            echo json_encode(['success' => true, 'message' => 'Item and associated records deleted successfully.']);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
