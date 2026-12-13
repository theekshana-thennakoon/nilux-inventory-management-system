<?php
/**
 * Stock Management API
 * Restock Issued Items by Event (One by One) & Stock Transaction Logs
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'history';

        // 1. Get list of events with issued items and pending counts
        if ($action === 'events') {
            $stmt = $pdo->query("
                SELECT 
                    event_name,
                    MAX(issue_date) AS latest_issue_date,
                    COUNT(*) AS total_items,
                    SUM(CASE WHEN status = 'ISSUED' THEN 1 ELSE 0 END) AS pending_count,
                    SUM(CASE WHEN status = 'RETURNED' THEN 1 ELSE 0 END) AS returned_count
                FROM issued_items
                GROUP BY event_name
                ORDER BY pending_count DESC, latest_issue_date DESC
            ");
            $events = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $events]);
            exit;
        }

        // 2. Get items issued for a specific event
        if ($action === 'event_items') {
            $event = trim($_GET['event'] ?? '');
            if ($event === '') {
                echo json_encode(['success' => false, 'message' => 'Event name is required.']);
                exit;
            }

            $stmt = $pdo->prepare("
                SELECT 
                    ii.id AS issue_id,
                    ii.item_id,
                    ii.event_name,
                    ii.issue_date,
                    ii.quantity,
                    ii.issued_to,
                    ii.notes,
                    ii.status,
                    ii.returned_at,
                    ii.return_note,
                    ii.created_at AS issued_at,
                    i.item_name,
                    i.brand,
                    i.barcode,
                    i.quantity AS current_stock
                FROM issued_items ii
                JOIN items i ON ii.item_id = i.id
                WHERE ii.event_name = ?
                ORDER BY ii.status ASC, ii.id DESC
            ");
            $stmt->execute([$event]);
            $items = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $items]);
            exit;
        }

        // 3. Stock transaction history
        if ($action === 'history') {
            $limit = intval($_GET['limit'] ?? 100);
            $limit = max(1, min(500, $limit));

            $stmt = $pdo->query("
                SELECT st.*, i.item_name, i.brand, i.barcode 
                FROM stock_transactions st
                JOIN items i ON st.item_id = i.id
                ORDER BY st.id DESC
                LIMIT {$limit}
            ");

            $transactions = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $transactions]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $action = $data['action'] ?? '';

        // Restock / Return a specific issued item from an event (One by One)
        if ($action === 'restock_item') {
            $issueId = intval($data['issue_id'] ?? 0);
            $barcode = trim($data['barcode'] ?? '');
            $eventName = trim($data['event_name'] ?? '');
            $returnNote = trim($data['return_note'] ?? 'Restocked into inventory in good condition');

            $pdo->beginTransaction();

            // Locate issued item record
            if ($issueId > 0) {
                $stmt = $pdo->prepare("
                    SELECT ii.*, i.item_name, i.brand, i.barcode, i.quantity AS current_stock 
                    FROM issued_items ii
                    JOIN items i ON ii.item_id = i.id
                    WHERE ii.id = ? FOR UPDATE
                ");
                $stmt->execute([$issueId]);
            } elseif ($barcode !== '' && $eventName !== '') {
                $stmt = $pdo->prepare("
                    SELECT ii.*, i.item_name, i.brand, i.barcode, i.quantity AS current_stock 
                    FROM issued_items ii
                    JOIN items i ON ii.item_id = i.id
                    WHERE i.barcode = ? AND ii.event_name = ? AND ii.status = 'ISSUED'
                    ORDER BY ii.id DESC LIMIT 1 FOR UPDATE
                ");
                $stmt->execute([$barcode, $eventName]);
            } elseif ($barcode !== '') {
                // If only barcode is provided, find latest active issue for this barcode
                $stmt = $pdo->prepare("
                    SELECT ii.*, i.item_name, i.brand, i.barcode, i.quantity AS current_stock 
                    FROM issued_items ii
                    JOIN items i ON ii.item_id = i.id
                    WHERE i.barcode = ? AND ii.status = 'ISSUED'
                    ORDER BY ii.id DESC LIMIT 1 FOR UPDATE
                ");
                $stmt->execute([$barcode]);
            } else {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Please provide an Issue ID or Barcode.']);
                exit;
            }

            $issueRecord = $stmt->fetch();
            if (!$issueRecord) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'No active issued record found for this item/event.']);
                exit;
            }

            if ($issueRecord['status'] === 'RETURNED') {
                $pdo->rollBack();
                echo json_encode([
                    'success' => false, 
                    'message' => "Item '{$issueRecord['item_name']}' is already marked as returned / restocked."
                ]);
                exit;
            }

            $itemId = $issueRecord['item_id'];
            $evName = $issueRecord['event_name'];
            $now = date('Y-m-d H:i:s');

            // 1. Update issued_items status
            $updateIssue = $pdo->prepare("
                UPDATE issued_items 
                SET status = 'RETURNED', returned_at = ?, return_note = ? 
                WHERE id = ?
            ");
            $updateIssue->execute([$now, $returnNote, $issueRecord['id']]);

            // 2. Update item quantity back to 1
            $updateItem = $pdo->prepare("UPDATE items SET quantity = 1 WHERE id = ?");
            $updateItem->execute([$itemId]);

            // 3. Log stock restock transaction
            $logNote = "Restocked from Event '{$evName}'" . ($returnNote ? ": {$returnNote}" : "");
            $logStmt = $pdo->prepare("
                INSERT INTO stock_transactions (item_id, type, quantity, previous_stock, new_stock, reference_note) 
                VALUES (?, 'RESTOCK', 1, 0, 1, ?)
            ");
            $logStmt->execute([$itemId, $logNote]);

            $pdo->commit();

            // Check if there are remaining pending items for this event
            $checkPending = $pdo->prepare("
                SELECT COUNT(*) FROM issued_items 
                WHERE event_name = ? AND status = 'ISSUED'
            ");
            $checkPending->execute([$evName]);
            $remainingPending = (int)$checkPending->fetchColumn();

            echo json_encode([
                'success' => true,
                'message' => "Successfully restocked '{$issueRecord['item_name']}' ({$issueRecord['brand']}) back to inventory.",
                'data' => [
                    'issue_id' => $issueRecord['id'],
                    'item_id' => $itemId,
                    'item_name' => $issueRecord['item_name'],
                    'brand' => $issueRecord['brand'],
                    'barcode' => $issueRecord['barcode'],
                    'event_name' => $evName,
                    'returned_at' => $now,
                    'remaining_pending_for_event' => $remainingPending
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
