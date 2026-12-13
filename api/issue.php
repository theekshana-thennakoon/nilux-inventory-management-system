<?php
/**
 * Item Issue API
 * Issue items for events (Each item has 1 qty)
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'history';

        if ($action === 'history') {
            $event = trim($_GET['event'] ?? '');
            $date = trim($_GET['date'] ?? '');
            $itemId = intval($_GET['item_id'] ?? 0);
            $limit = intval($_GET['limit'] ?? 100);
            $limit = max(1, min(500, $limit));

            $conditions = [];
            $params = [];

            if ($event !== '') {
                $conditions[] = "ii.event_name LIKE ?";
                $params[] = "%{$event}%";
            }
            if ($date !== '') {
                $conditions[] = "ii.issue_date = ?";
                $params[] = $date;
            }
            if ($itemId > 0) {
                $conditions[] = "ii.item_id = ?";
                $params[] = $itemId;
            }

            $whereSql = count($conditions) > 0 ? "WHERE " . implode(" AND ", $conditions) : "";

            $sql = "
                SELECT ii.*, i.item_name, i.brand, i.barcode, i.quantity AS remaining_stock
                FROM issued_items ii
                JOIN items i ON ii.item_id = i.id
                {$whereSql}
                ORDER BY ii.id DESC
                LIMIT {$limit}
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $records]);
            exit;
        }

        if ($action === 'bulk_issue') {
            $itemIds = $data['item_ids'] ?? [];
            $eventName = trim($data['event_name'] ?? '');
            $issueDate = trim($data['issue_date'] ?? date('Y-m-d'));
            $issuedTo = trim($data['issued_to'] ?? '');
            $notes = trim($data['notes'] ?? '');

            if ($eventName === '') {
                echo json_encode(['success' => false, 'message' => 'Event name is required.']);
                exit;
            }
            if (!is_array($itemIds) || count($itemIds) === 0) {
                echo json_encode(['success' => false, 'message' => 'Please select or scan at least one item to issue.']);
                exit;
            }
            if ($issueDate === '') {
                $issueDate = date('Y-m-d');
            }

            $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $itemIds), fn($id) => $id > 0)));
            if (count($uniqueIds) === 0) {
                echo json_encode(['success' => false, 'message' => 'No valid items provided.']);
                exit;
            }

            $pdo->beginTransaction();

            $selectStmt = $pdo->prepare("SELECT id, item_name, brand, barcode, quantity FROM items WHERE id = ? FOR UPDATE");
            $updateStmt = $pdo->prepare("UPDATE items SET quantity = 0 WHERE id = ?");
            $issueStmt = $pdo->prepare("
                INSERT INTO issued_items (item_id, event_name, issue_date, quantity, issued_to, notes, status) 
                VALUES (?, ?, ?, 1, ?, ?, 'ISSUED')
            ");

            $issuedList = [];
            foreach ($uniqueIds as $id) {
                $selectStmt->execute([$id]);
                $item = $selectStmt->fetch();
                if (!$item) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => "Item ID #{$id} not found."]);
                    exit;
                }
                if (intval($item['quantity']) <= 0) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => "Item '{$item['item_name']}' ({$item['barcode']}) is already issued and out of stock."]);
                    exit;
                }

                $updateStmt->execute([$id]);
                $issueStmt->execute([$id, $eventName, $issueDate, $issuedTo, $notes]);
                $issuedList[] = $item['item_name'];
            }

            $pdo->commit();
            $count = count($issuedList);

            echo json_encode([
                'success' => true,
                'message' => "Successfully issued {$count} item(s) for event '{$eventName}'.",
                'data' => [
                    'count' => $count,
                    'event_name' => $eventName,
                    'items' => $issuedList
                ]
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $action = $data['action'] ?? '';

        if ($action === 'issue') {
            $itemId = intval($data['item_id'] ?? 0);
            $barcode = trim($data['barcode'] ?? '');
            $eventName = trim($data['event_name'] ?? '');
            $issueDate = trim($data['issue_date'] ?? date('Y-m-d'));
            $issuedTo = trim($data['issued_to'] ?? '');
            $notes = trim($data['notes'] ?? '');

            if ($eventName === '') {
                echo json_encode(['success' => false, 'message' => 'Event name is required.']);
                exit;
            }

            if ($issueDate === '') {
                $issueDate = date('Y-m-d');
            }

            // Each item has quantity = 1
            $quantity = 1;

            $pdo->beginTransaction();

            // Find item by ID or Barcode
            if ($itemId > 0) {
                $itemStmt = $pdo->prepare("SELECT id, item_name, brand, barcode, quantity FROM items WHERE id = ? FOR UPDATE");
                $itemStmt->execute([$itemId]);
            } elseif ($barcode !== '') {
                $itemStmt = $pdo->prepare("SELECT id, item_name, brand, barcode, quantity FROM items WHERE barcode = ? FOR UPDATE");
                $itemStmt->execute([$barcode]);
            } else {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Please select an item to issue.']);
                exit;
            }

            $item = $itemStmt->fetch();
            if (!$item) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Item not found in inventory.']);
                exit;
            }

            $currentStock = intval($item['quantity']);

            // Validate stock availability (must be 1)
            if ($currentStock <= 0) {
                $pdo->rollBack();
                echo json_encode([
                    'success' => false, 
                    'message' => "Item '{$item['item_name']}' is currently issued and out of stock. Add it back to stock before re-issuing."
                ]);
                exit;
            }

            $newStock = 0; // Item is now checked out / issued

            // Deduct stock from items table
            $updateStmt = $pdo->prepare("UPDATE items SET quantity = ? WHERE id = ?");
            $updateStmt->execute([$newStock, $item['id']]);

            // Insert into issued_items
            $issueStmt = $pdo->prepare("
                INSERT INTO issued_items (item_id, event_name, issue_date, quantity, issued_to, notes, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'ISSUED')
            ");
            $issueStmt->execute([$item['id'], $eventName, $issueDate, $quantity, $issuedTo, $notes]);
            $issueId = $pdo->lastInsertId();

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => "Successfully issued '{$item['item_name']}' ({$item['brand']}) for event '{$eventName}'.",
                'data' => [
                    'issue_id' => $issueId,
                    'item_id' => $item['id'],
                    'item_name' => $item['item_name'],
                    'brand' => $item['brand'],
                    'event_name' => $eventName,
                    'issue_date' => $issueDate,
                    'quantity_issued' => 1,
                    'remaining_stock' => 0
                ]
            ]);
            exit;
        }

        if ($action === 'bulk_issue') {
            $itemIds = $data['item_ids'] ?? [];
            $eventName = trim($data['event_name'] ?? '');
            $issueDate = trim($data['issue_date'] ?? date('Y-m-d'));
            $issuedTo = trim($data['issued_to'] ?? '');
            $notes = trim($data['notes'] ?? '');

            if ($eventName === '') {
                echo json_encode(['success' => false, 'message' => 'Event name is required.']);
                exit;
            }
            if (!is_array($itemIds) || count($itemIds) === 0) {
                echo json_encode(['success' => false, 'message' => 'Please select or scan at least one item to issue.']);
                exit;
            }
            if ($issueDate === '') {
                $issueDate = date('Y-m-d');
            }

            $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $itemIds), fn($id) => $id > 0)));
            if (count($uniqueIds) === 0) {
                echo json_encode(['success' => false, 'message' => 'No valid items provided.']);
                exit;
            }

            $pdo->beginTransaction();

            $selectStmt = $pdo->prepare("SELECT id, item_name, brand, barcode, quantity FROM items WHERE id = ? FOR UPDATE");
            $updateStmt = $pdo->prepare("UPDATE items SET quantity = 0 WHERE id = ?");
            $issueStmt = $pdo->prepare("
                INSERT INTO issued_items (item_id, event_name, issue_date, quantity, issued_to, notes, status) 
                VALUES (?, ?, ?, 1, ?, ?, 'ISSUED')
            ");

            $issuedList = [];
            foreach ($uniqueIds as $id) {
                $selectStmt->execute([$id]);
                $item = $selectStmt->fetch();
                if (!$item) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => "Item ID #{$id} not found."]);
                    exit;
                }
                if (intval($item['quantity']) <= 0) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => "Item '{$item['item_name']}' ({$item['barcode']}) is already issued and out of stock."]);
                    exit;
                }

                $updateStmt->execute([$id]);
                $issueStmt->execute([$id, $eventName, $issueDate, $issuedTo, $notes]);
                $issuedList[] = $item['item_name'];
            }

            $pdo->commit();
            $count = count($issuedList);

            echo json_encode([
                'success' => true,
                'message' => "Successfully issued {$count} item(s) for event '{$eventName}'.",
                'data' => [
                    'count' => $count,
                    'event_name' => $eventName,
                    'items' => $issuedList
                ]
            ]);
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
