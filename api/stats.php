<?php
/**
 * Inventory Analytics & Dashboard Statistics API
 * (1-Unit Per Item Model)
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

try {
    // 1. Total items count
    $totalItems = (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();

    // 2. In Stock count (qty = 1)
    $inStockCount = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE quantity = 1")->fetchColumn();

    // 3. Currently Issued / Out of Stock count (qty = 0)
    $issuedCount = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE quantity = 0")->fetchColumn();

    // 4. Total issue events count & total historical issue logs
    $totalHistoricalIssues = (int)$pdo->query("SELECT COUNT(*) FROM issued_items")->fetchColumn();
    $totalIssueEvents = (int)$pdo->query("SELECT COUNT(DISTINCT event_name) FROM issued_items")->fetchColumn();

    // 5. Recent restocks (last 5)
    $recentRestocks = $pdo->query("
        SELECT st.*, i.item_name, i.brand, i.barcode 
        FROM stock_transactions st
        JOIN items i ON st.item_id = i.id
        ORDER BY st.id DESC
        LIMIT 5
    ")->fetchAll();

    // 6. Recent issues (last 5)
    $recentIssues = $pdo->query("
        SELECT ii.*, i.item_name, i.brand, i.barcode 
        FROM issued_items ii
        JOIN items i ON ii.item_id = i.id
        ORDER BY ii.id DESC
        LIMIT 5
    ")->fetchAll();

    // 7. Currently issued items list with event information
    $currentlyIssuedItems = $pdo->query("
        SELECT ii.id AS issue_id, ii.event_name, ii.issue_date, ii.issued_to, i.id AS item_id, i.item_name, i.brand, i.barcode, i.quantity 
        FROM issued_items ii
        JOIN items i ON ii.item_id = i.id
        WHERE ii.status = 'ISSUED'
        ORDER BY ii.id DESC 
        LIMIT 10
    ")->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => [
            'total_items' => $totalItems,
            'total_stock' => $inStockCount,
            'currently_issued' => $issuedCount,
            'total_issues_count' => $totalHistoricalIssues,
            'total_events' => $totalIssueEvents,
            'recent_restocks' => $recentRestocks,
            'recent_issues' => $recentIssues,
            'issued_items_list' => $currentlyIssuedItems
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
