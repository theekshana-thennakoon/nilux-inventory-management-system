<?php
require_once __DIR__ . '/config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilux - Inventory Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.6/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="app-wrapper">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fa-solid fa-boxes-stacked"></i>
            <div>
                <span class="text-white">Nilux</span>
                <span class="badge bg-primary ms-1" style="font-size:0.65rem;">IMS</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a class="nav-link-custom active" data-view-target="dashboard">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
            <a class="nav-link-custom" data-view-target="items">
                <i class="fa-solid fa-box-archive"></i>
                <span>Manage Items</span>
            </a>
            <a class="nav-link-custom" data-view-target="issue">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Issue Items</span>
            </a>
            <a class="nav-link-custom" data-view-target="stock">
                <i class="fa-solid fa-rotate-left"></i>
                <span>Return Items</span>
            </a>
            <a class="nav-link-custom" data-view-target="lookup">
                <i class="fa-solid fa-barcode"></i>
                <span>Barcode Lookup</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div><i class="fa-solid fa-database me-1 text-success"></i> MySQL Connected</div>
            <small class="text-muted">nilux_inventory (1 Qty / Item)</small>
        </div>
    </aside>

    <!-- Main Content Container -->
    <div class="main-content">
        <!-- Top Navbar -->
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-2">
                <div class="d-lg-none d-flex align-items-center gap-2 fw-bold text-dark">
                    <i class="fa-solid fa-boxes-stacked text-primary"></i>
                    <span>Nilux <span class="badge bg-primary" style="font-size:0.65rem;">IMS</span></span>
                </div>
                <h5 class="mb-0 fw-bold d-none d-lg-block text-secondary">Inventory Management System</h5>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-primary" onclick="openAddItemModal()">
                    <i class="fa-solid fa-plus me-1"></i> Add New Item
                </button>
            </div>
        </header>

        <!-- Main Body Content -->
        <main class="content-body">

            <!-- 1. DASHBOARD VIEW -->
            <section class="view-section active" id="view-dashboard">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">Dashboard Overview</h4>
                        <p class="text-muted mb-0">Track items, active event deployments, and available inventory.</p>
                    </div>
                    <button class="btn btn-outline-primary btn-sm" onclick="loadDashboardStats()">
                        <i class="fa-solid fa-rotate-right me-1"></i> Refresh
                    </button>
                </div>

                <!-- Stats Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-title">Total Registered Items</div>
                                <div class="stat-value" id="statTotalItems">0</div>
                            </div>
                            <div class="stat-icon bg-primary-subtle text-primary">
                                <i class="fa-solid fa-box"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-title">Available in Stock</div>
                                <div class="stat-value text-success" id="statTotalStock">0</div>
                            </div>
                            <div class="stat-icon bg-success-subtle text-success">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-title">Currently Issued</div>
                                <div class="stat-value text-warning" id="statIssuedCount">0</div>
                            </div>
                            <div class="stat-icon bg-warning-subtle text-warning">
                                <i class="fa-solid fa-truck-ramp-box"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-title">Total Event Deployments</div>
                                <div class="stat-value text-info" id="statTotalEvents">0</div>
                            </div>
                            <div class="stat-icon bg-info-subtle text-info">
                                <i class="fa-solid fa-calendar-days"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Action Banners -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card p-3 border-0 shadow-sm bg-white rounded-3 h-100 d-flex flex-row align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1">Add New Item</h6>
                                <p class="text-muted small mb-2">Register item & enter or generate barcode</p>
                                <button class="btn btn-sm btn-primary" onclick="openAddItemModal()">Add Item</button>
                            </div>
                            <i class="fa-solid fa-cart-plus text-primary fs-1 opacity-25"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-3 border-0 shadow-sm bg-white rounded-3 h-100 d-flex flex-row align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1">Issue to Event</h6>
                                <p class="text-muted small mb-2">Deploy available item for an event</p>
                                <button class="btn btn-sm btn-warning" onclick="switchView('issue')">Issue Item</button>
                            </div>
                            <i class="fa-solid fa-arrow-up-right-from-square text-warning fs-1 opacity-25"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-3 border-0 shadow-sm bg-white rounded-3 h-100 d-flex flex-row align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1">Return Items</h6>
                                <p class="text-muted small mb-2">Check in items returning from events</p>
                                <button class="btn btn-sm btn-success" onclick="switchView('stock')">Return Items Now</button>
                            </div>
                            <i class="fa-solid fa-rotate-left text-success fs-1 opacity-25"></i>
                        </div>
                    </div>
                </div>

                <!-- Two-Column Tables: Currently Issued Items & Recent Event Deployments -->
                <div class="row g-4">
                    <!-- Currently Issued Items (Pending Return) -->
                    <div class="col-lg-6">
                        <div class="card-custom h-100">
                            <div class="card-custom-header">
                                <h5><i class="fa-solid fa-clock text-warning"></i> Currently Issued Items (Pending Return)</h5>
                                <button class="btn btn-sm btn-link text-decoration-none" onclick="switchView('stock')">Restock Screen</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-custom">
                                    <thead>
                                        <tr>
                                            <th>Item Name</th>
                                            <th>Brand</th>
                                            <th>Barcode</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dashboardIssuedTable">
                                        <!-- Loaded by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Event Issues -->
                    <div class="col-lg-6">
                        <div class="card-custom h-100">
                            <div class="card-custom-header">
                                <h5><i class="fa-solid fa-clock-rotate-left text-primary"></i> Recent Event Deployments</h5>
                                <button class="btn btn-sm btn-link text-decoration-none" onclick="switchView('issue')">View All</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-custom">
                                    <thead>
                                        <tr>
                                            <th>Event</th>
                                            <th>Date</th>
                                            <th>Item (Brand)</th>
                                            <th>Barcode</th>
                                            <th>Issued To</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dashboardRecentIssuesTable">
                                        <!-- Loaded by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. MANAGE ITEMS VIEW -->
            <section class="view-section" id="view-items">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">Manage Items</h4>
                        <p class="text-muted mb-0">Register items (each item has 1 qty), edit details, input or scan barcodes, and print barcode labels.</p>
                    </div>
                    <button class="btn btn-primary" onclick="openAddItemModal()">
                        <i class="fa-solid fa-plus me-1"></i> Add New Item
                    </button>
                </div>

                <div class="card-custom">
                    <div class="card-custom-header">
                        <div class="input-group" style="max-width: 380px;">
                            <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" class="form-control border-start-0" id="itemSearchInput" placeholder="Search by name, brand, barcode...">
                        </div>
                        <div class="text-muted small">
                            <i class="fa-solid fa-info-circle text-primary me-1"></i> Each item is tracked individually (Quantity: 1).
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>#ID</th>
                                    <th>Item Details</th>
                                    <th>Brand</th>
                                    <th>Barcode</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="itemsTableBody">
                                <!-- Loaded by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- 3. ISSUE ITEMS VIEW (Event, date, Item) -->
            <section class="view-section" id="view-issue">
                <div class="mb-3">
                    <h4 class="fw-bold mb-1">Issue Items</h4>
                    <p class="text-muted mb-0">Deploy an available item (1 unit) to an event with date and recipient details.</p>
                </div>

                <div class="row g-4 mb-4">
                    <!-- Issue Form -->
                    <div class="col-lg-7">
                        <div class="card-custom">
                            <div class="card-custom-header">
                                <h5><i class="fa-solid fa-calendar-check text-primary"></i> Issue Item to Event</h5>
                            </div>
                            <div class="card-custom-body">
                                <form id="issueItemForm">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Event Name <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fa-solid fa-calendar-days text-muted"></i></span>
                                                <input type="text" class="form-control" id="issueEventName" placeholder="e.g. Annual Gala, Live Concert" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Issue Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="issueDate" value="<?php echo date('Y-m-d'); ?>" required>
                                        </div>
                                        <!-- Scan Barcode Option -->
                                        <div class="col-md-12">
                                            <label class="form-label fw-semibold d-flex justify-content-between align-items-center">
                                                <span><i class="fa-solid fa-barcode text-primary me-1"></i> Scan Item Barcode</span>
                                                <span class="badge bg-light text-primary border"><i class="fa-solid fa-qrcode me-1"></i>Barcode Scanner Ready</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white"><i class="fa-solid fa-barcode text-primary"></i></span>
                                                <input type="text" class="form-control" id="issueBarcodeScanInput" placeholder="Scan barcode or type code & press Enter">
                                                <button class="btn btn-primary" type="button" id="btnOpenIssueCamera" title="Scan with Camera">
                                                    <i class="fa-solid fa-camera me-1"></i> Camera
                                                </button>
                                                <button class="btn btn-outline-primary" type="button" id="btnIssueScanLookup">
                                                    <i class="fa-solid fa-magnifying-glass"></i>
                                                </button>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-1 flex-wrap gap-2">
                                                <div class="form-text mb-0">Hardware scanners will auto-select on scan.</div>
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" id="instantIssueOnScan">
                                                    <label class="form-check-label small text-dark fw-semibold" for="instantIssueOnScan">
                                                        Auto-issue immediately on scan
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <div class="d-flex align-items-center my-1">
                                                <hr class="flex-grow-1 my-0 text-muted opacity-25">
                                                <span class="px-2 small text-muted text-uppercase fw-bold" style="font-size:0.75rem;">OR SELECT MANUALLY</span>
                                                <hr class="flex-grow-1 my-0 text-muted opacity-25">
                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <label class="form-label fw-semibold">Select Available Item <span class="text-danger">*</span></label>
                                            <select class="form-select" id="issueItemSelect">
                                                <option value="">-- Choose an Available Item to Add --</option>
                                            </select>
                                            <div class="form-text">Scan barcodes or select items from the list to add multiple items for this event.</div>
                                        </div>
                                        <div class="col-md-12" id="issueQueueContainer" style="display:none;">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="fw-semibold small text-dark">
                                                    <i class="fa-solid fa-layer-group text-primary me-1"></i>
                                                    Items to Issue (<span id="issueQueueCount">0</span>)
                                                </span>
                                                <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" id="btnClearIssueQueue">
                                                    Clear All
                                                </button>
                                            </div>
                                            <div id="issueQueueList" class="list-group list-group-flush border rounded-3" style="max-height: 220px; overflow-y: auto;"></div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Issued To / Handled By</label>
                                            <input type="text" class="form-control" id="issueIssuedTo" placeholder="e.g. John Doe, Stage Crew">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Notes / Purpose</label>
                                            <input type="text" class="form-control" id="issueNotes" placeholder="Optional notes...">
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary px-4" id="btnSubmitIssue">
                                                <i class="fa-solid fa-check me-1"></i> Confirm Issue Item
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Item Stock Preview Card -->
                    <div class="col-lg-5">
                        <div class="card-custom h-100" id="issueItemInfoCard" style="display:none;">
                            <div class="card-custom-header bg-light">
                                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-circle-info text-info me-1"></i> Selected Item Status</h6>
                            </div>
                            <div class="card-custom-body text-center">
                                <h5 class="fw-bold mb-1 text-start" id="issueInfoName">-</h5>
                                <p class="text-muted mb-2 text-start">Brand: <span class="badge bg-secondary" id="issueInfoBrand">-</span></p>
                                
                                <div class="mb-2 text-start">
                                    <span class="barcode-pill" id="issueInfoBarcode">-</span>
                                </div>

                                <div class="p-2 border rounded bg-white my-3 d-inline-block">
                                    <svg id="issueItemBarcodeSvg"></svg>
                                </div>

                                <div class="p-3 bg-light rounded-3 mb-3 text-center">
                                    <div class="small text-muted text-uppercase fw-bold">Stock Status</div>
                                    <div class="fs-5 fw-bold" id="issueInfoStock">-</div>
                                </div>

                                <div id="issueStockAlert"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Issued Items History -->
                <div class="card-custom">
                    <div class="card-custom-header">
                        <h5><i class="fa-solid fa-list-check text-primary"></i> Event Deployment Log</h5>
                        <div class="d-flex gap-2 flex-wrap">
                            <input type="text" class="form-control form-control-sm" id="issueFilterEvent" placeholder="Filter by event..." style="max-width:180px;">
                            <input type="date" class="form-control form-control-sm" id="issueFilterDate" style="max-width:150px;">
                            <button class="btn btn-sm btn-outline-secondary" id="btnResetIssueFilter">Reset</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Event Name</th>
                                    <th>Date</th>
                                    <th>Item Details</th>
                                    <th>Barcode</th>
                                    <th>Quantity</th>
                                    <th>Issued To</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody id="issueHistoryTableBody">
                                <!-- Loaded by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- 4. RETURN ITEMS (EVENT EQUIPMENT CHECK-IN / RESTOCK) VIEW -->
            <section class="view-section" id="view-stock">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">Return Items (Check-In)</h4>
                        <p class="text-muted mb-0">Select an event to view all its deployed equipment and check them back into inventory one by one.</p>
                    </div>
                    <button class="btn btn-outline-primary btn-sm" onclick="loadRestockEvents()">
                        <i class="fa-solid fa-arrows-rotate me-1"></i> Refresh Events
                    </button>
                </div>

                <!-- Event Selector Card -->
                <div class="card-custom mb-4">
                    <div class="card-custom-body p-4">
                        <div class="row align-items-center g-3">
                            <div class="col-md-7">
                                <label class="form-label fw-bold fs-6">Select Event to Return Items From</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-white"><i class="fa-solid fa-calendar-check text-primary"></i></span>
                                    <select class="form-select" id="restockEventSelect">
                                        <option value="">-- Choose an Event --</option>
                                    </select>
                                </div>
                                <div class="form-text">Choose the event that has items returning from it.</div>
                            </div>
                            <div class="col-md-5">
                                <div class="p-3 bg-light rounded-3 text-center border" id="eventStatsBanner" style="display:none;">
                                    <div class="d-flex justify-content-around text-center mb-2">
                                        <div>
                                            <div class="text-muted small">Total Issued</div>
                                            <strong class="fs-5 text-dark" id="eventStatTotal">0</strong>
                                        </div>
                                        <div>
                                            <div class="text-warning small">Pending Return</div>
                                            <strong class="fs-5 text-warning" id="eventStatPending">0</strong>
                                        </div>
                                        <div>
                                            <div class="text-success small">Returned</div>
                                            <strong class="fs-5 text-success" id="eventStatReturned">0</strong>
                                        </div>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-success" id="eventProgressBar" style="width: 0%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Event Items Table (Restock One by One) -->
                <div class="card-custom mb-4" id="eventItemsCard" style="display:none;">
                    <div class="card-custom-header">
                        <h5 id="eventItemsCardHeader"><i class="fa-solid fa-boxes-packing text-primary"></i> Event Items (Return One by One)</h5>
                        
                        <!-- Quick Barcode Scan & Return Note for this Event -->
                        <div class="d-flex gap-2 flex-wrap">
                            <input type="text" class="form-control form-control-sm" id="eventReturnNoteInput" placeholder="Optional return note..." style="max-width: 200px;">
                            <div class="input-group input-group-sm" style="max-width: 280px;">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-barcode text-primary"></i></span>
                                <input type="text" class="form-control" id="eventBarcodeScanInput" placeholder="Scan barcode to quick return...">
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Item Details</th>
                                    <th>Brand</th>
                                    <th>Barcode</th>
                                    <th>Issue Info</th>
                                    <th>Current Status</th>
                                    <th>Action (Return One by One)</th>
                                </tr>
                            </thead>
                            <tbody id="eventItemsTableBody">
                                <!-- Loaded by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Prompt when no event selected -->
                <div class="card-custom p-5 text-center text-muted" id="eventPlaceholderCard">
                    <i class="fa-solid fa-hand-pointer fa-3x mb-3 text-secondary opacity-50"></i>
                    <h5 class="fw-bold">No Event Selected</h5>
                    <p class="mb-0">Please select an event above to view its issued items and check them back into stock one by one.</p>
                </div>

                <!-- Stock Replenishment History -->
                <div class="card-custom">
                    <div class="card-custom-header">
                        <h5><i class="fa-solid fa-clock-rotate-left text-primary"></i> Equipment Check-In / Return Log</h5>
                        <button class="btn btn-sm btn-outline-secondary" onclick="loadStockHistory()">
                            <i class="fa-solid fa-rotate-right me-1"></i> Refresh Log
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Item Details</th>
                                    <th>Barcode</th>
                                    <th>Type</th>
                                    <th>Quantity</th>
                                    <th>Stock Level Change</th>
                                    <th>Reference Note</th>
                                </tr>
                            </thead>
                            <tbody id="stockHistoryTableBody">
                                <!-- Loaded by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- 5. BARCODE LOOKUP VIEW -->
            <section class="view-section" id="view-lookup">
                <div class="mb-3">
                    <h4 class="fw-bold mb-1">Barcode Lookup & Scanner</h4>
                    <p class="text-muted mb-0">Scan barcode with a barcode scanner gun or enter manually to check status, print label, restock, or issue.</p>
                </div>

                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="card-custom">
                            <div class="card-custom-body p-4">
                                <form id="barcodeLookupForm">
                                    <label class="form-label fw-bold fs-5">Scan or Enter Barcode</label>
                                    <div class="input-group input-group-lg mb-3">
                                        <span class="input-group-text bg-white"><i class="fa-solid fa-barcode text-primary"></i></span>
                                        <input type="text" class="form-control" id="barcodeSearchInput" placeholder="Scan or type barcode (e.g. NLX...)" autofocus required>
                                        <button class="btn btn-primary px-4" type="submit">
                                            <i class="fa-solid fa-search me-1"></i> Search
                                        </button>
                                    </div>
                                    <div class="text-muted small">
                                        <i class="fa-solid fa-circle-info me-1"></i> USB Barcode scanners with automatic Enter key will search immediately upon scan.
                                    </div>
                                </form>

                                <div class="mt-4" id="barcodeSearchResult">
                                    <!-- Search result shows here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODALS -->
<!-- ============================================================== -->

<!-- 1. Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-cart-plus text-primary me-2"></i>Add New Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addItemForm">
                <div class="modal-body">
                    <div class="alert alert-info py-2 small d-flex align-items-center mb-3">
                        <i class="fa-solid fa-circle-info fs-5 me-2"></i>
                        <div>Every item registered has <strong>1 quantity</strong> (tracked individually by barcode). You can enter the barcode manually or click <em>Auto-Generate</em>.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Item Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addItemName" placeholder="e.g. Wireless Handheld Mic #1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Brand <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addBrand" placeholder="e.g. Shure, Sennheiser, Sony" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Barcode Value <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-barcode text-primary"></i></span>
                                <input type="text" class="form-control fw-bold font-monospace" id="addBarcode" placeholder="Enter barcode manually or click Auto-Generate" required>
                                <button class="btn btn-outline-primary" type="button" id="btnRegenBarcode" title="Generate New Barcode">
                                    <i class="fa-solid fa-arrows-rotate me-1"></i> Auto-Generate
                                </button>
                            </div>
                            <div class="form-text">You can type any existing code manually or let the system generate one.</div>
                        </div>
                        <div class="col-12">
                            <div class="p-3 bg-light rounded text-center">
                                <small class="text-muted d-block mb-1">Live Barcode Preview</small>
                                <svg id="addBarcodePreviewSvg"></svg>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Description / Serial No. / Notes (Optional)</label>
                            <textarea class="form-control" id="addDescription" rows="2" placeholder="Serial number, specifications, storage rack, etc."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-check me-1"></i> Save Item (1 Qty)</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Edit Item Modal -->
<div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Item Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editItemForm">
                <input type="hidden" id="editItemId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Barcode (Can be edited manually)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-barcode text-primary"></i></span>
                            <input type="text" class="form-control font-monospace fw-bold" id="editBarcode" required>
                        </div>
                        <div class="form-text">Edit or scan a new barcode for this item.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Item Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editItemName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Brand <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editBrand" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" id="editDescription" rows="2"></textarea>
                    </div>
                    <div class="p-2 bg-light rounded text-center">
                        <svg id="editBarcodePreviewSvg"></svg>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">Update Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Restock Confirmation Modal -->
<div class="modal fade" id="restockItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-success"><i class="fa-solid fa-boxes-packing me-2"></i>Restock Item to Inventory</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="modalRestockForm">
                <input type="hidden" id="modalRestockIssueId">
                <div class="modal-body">
                    <div class="p-3 bg-light rounded mb-3">
                        <div class="fw-bold fs-5 text-dark" id="modalRestockItemName">-</div>
                        <div class="text-muted small">Brand: <span id="modalRestockBrand" class="fw-bold">-</span></div>
                        <div class="mt-1"><span class="barcode-pill" id="modalRestockBarcode">-</span></div>
                        <div class="small text-muted mt-2">Returning from event: <strong id="modalRestockEvent">-</strong></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Condition / Return Reference Note</label>
                        <input type="text" class="form-control" id="modalRestockNote" value="Returned in good condition">
                    </div>
                    <div class="alert alert-success py-2 mb-0 small">
                        <i class="fa-solid fa-circle-check me-1"></i> Confirming will set item stock to <strong>1</strong> (Available).
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="fa-solid fa-check me-1"></i> Confirm Restock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Barcode View & Print Label Modal -->
<div class="modal fade" id="barcodeViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-barcode text-primary me-2"></i>Item Barcode Label</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <!-- Printable Label Container -->
                <div class="barcode-label-card" id="printableLabel">
                    <div class="small fw-bold text-primary text-uppercase mb-1 tracking-wider">Nilux Inventory</div>
                    <div class="barcode-label-brand" id="barcodeLabelBrand">Brand</div>
                    <div class="barcode-label-title" id="barcodeLabelItemName">Item Name</div>
                    
                    <div class="barcode-svg-container">
                        <svg id="barcodeModalSvg"></svg>
                    </div>

                    <div class="d-flex justify-content-between text-muted small mt-2 px-3 border-top pt-2">
                        <span>Code: <strong id="barcodeLabelCode"></strong></span>
                        <span id="barcodeLabelStock">1 unit</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary" onclick="downloadBarcodeImage()">
                    <i class="fa-solid fa-download me-1"></i> Download PNG
                </button>
                <div>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printBarcodeLabel()">
                        <i class="fa-solid fa-print me-1"></i> Print Label
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4. Camera Barcode Scanner Modal -->
<div class="modal fade" id="cameraScannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-camera text-primary me-2"></i>Scan Barcode with Camera</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div id="cameraScannerReader" style="width: 100%; border-radius: 8px; overflow: hidden;"></div>
                <div id="cameraScannerStatus" class="small text-muted mt-2">Starting camera...</div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-primary" id="btnSwitchCamera">
                    <i class="fa-solid fa-camera-rotate me-1"></i> Switch Camera
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.6/dist/sweetalert2.all.min.js"></script>
<!-- JsBarcode (Bundled local script) -->
<script src="assets/js/jsbarcode.all.min.js"></script>
<!-- Html5-QRCode Camera Scanner (Bundled local script) -->
<script src="assets/js/html5-qrcode.min.js"></script>
<!-- App Logic -->
<script src="assets/js/app.js"></script>

</body>
</html>
