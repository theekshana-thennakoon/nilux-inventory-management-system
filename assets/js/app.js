/**
 * Nilux Inventory Management System
 * Core Client Application Logic
 * Features:
 * - 1-Unit Per Item Model (Serialized tracking)
 * - Manual & Auto-generated Barcodes
 * - Add to Stock: Restock Issued Items by Event (One by One)
 */

document.addEventListener('DOMContentLoaded', () => {
    initApp();
});

// App State
const state = {
    currentView: 'dashboard',
    items: [],
    issueHistory: [],
    stockHistory: [],
    restockEvents: [],
    selectedEventName: '',
    selectedEventItems: [],
    selectedItemForIssue: null,
    issueQueue: []
};

function initApp() {
    setupNavigation();
    setupMobileSidebar();
    setupEventListeners();
    
    // Load initial view
    switchView('dashboard');
    loadItems();
}

// Navigation & View Switching
function setupNavigation() {
    document.querySelectorAll('[data-view-target]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const target = link.getAttribute('data-view-target');
            switchView(target);
            closeMobileSidebar();
        });
    });
}

function switchView(viewName) {
    state.currentView = viewName;
    
    // Update nav links
    document.querySelectorAll('.nav-link-custom').forEach(l => {
        if (l.getAttribute('data-view-target') === viewName) {
            l.classList.add('active');
        } else {
            l.classList.remove('active');
        }
    });
    
    // Show active section
    document.querySelectorAll('.view-section').forEach(sec => {
        sec.classList.remove('active');
    });
    
    const activeSection = document.getElementById(`view-${viewName}`);
    if (activeSection) {
        activeSection.classList.add('active');
    }
    
    // Refresh view specific data
    if (viewName === 'dashboard') {
        loadDashboardStats();
    } else if (viewName === 'items') {
        loadItems();
    } else if (viewName === 'issue') {
        populateItemSelects();
        loadIssueHistory();
    } else if (viewName === 'stock') {
        loadRestockEvents(state.selectedEventName);
        loadStockHistory();
    }
}

// Mobile sidebar toggle
function setupMobileSidebar() {
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (toggleBtn && sidebar && overlay) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
        
        overlay.addEventListener('click', () => {
            closeMobileSidebar();
        });
    }
}

function closeMobileSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('show');
    if (overlay) overlay.classList.remove('show');
}

// Global Event Listeners
function setupEventListeners() {
    // Add Item Form
    const addItemForm = document.getElementById('addItemForm');
    if (addItemForm) {
        addItemForm.addEventListener('submit', handleAddItem);
    }
    
    // Manual Barcode Input in Add Item Modal
    const addBarcodeInput = document.getElementById('addBarcode');
    if (addBarcodeInput) {
        addBarcodeInput.addEventListener('input', (e) => {
            const val = e.target.value.trim();
            if (val.length > 0) {
                renderJsBarcode('#addBarcodePreviewSvg', val, val);
            }
        });
    }
    
    // Auto-Generate Barcode Button in Add Item Modal
    const regenBarcodeBtn = document.getElementById('btnRegenBarcode');
    if (regenBarcodeBtn) {
        regenBarcodeBtn.addEventListener('click', generateNewBarcodePreview);
    }
    
    // Edit Item Form
    const editItemForm = document.getElementById('editItemForm');
    if (editItemForm) {
        editItemForm.addEventListener('submit', handleEditItem);
    }

    // Manual Barcode Input in Edit Item Modal
    const editBarcodeInput = document.getElementById('editBarcode');
    if (editBarcodeInput) {
        editBarcodeInput.addEventListener('input', (e) => {
            const val = e.target.value.trim();
            if (val.length > 0) {
                renderJsBarcode('#editBarcodePreviewSvg', val, val);
            }
        });
    }
    
    // Search Items input
    const itemSearchInput = document.getElementById('itemSearchInput');
    if (itemSearchInput) {
        itemSearchInput.addEventListener('input', debounce((e) => {
            loadItems(e.target.value.trim());
        }, 300));
    }
    
    // Issue Item Form
    const issueItemForm = document.getElementById('issueItemForm');
    if (issueItemForm) {
        issueItemForm.addEventListener('submit', handleIssueItem);
    }
    
    // Issue Item select change
    const issueItemSelect = document.getElementById('issueItemSelect');
    if (issueItemSelect) {
        issueItemSelect.addEventListener('change', (e) => {
            const val = e.target.value;
            if (val) {
                const item = state.items.find(i => i.id == val);
                if (item) {
                    addItemToIssueQueue(item);
                    onIssueItemSelected(item.id);
                }
                e.target.value = '';
            }
        });
    }

    // Issue: Barcode scan input (Enter key)
    const issueBarcodeScanInput = document.getElementById('issueBarcodeScanInput');
    if (issueBarcodeScanInput) {
        issueBarcodeScanInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const code = issueBarcodeScanInput.value.trim();
                if (code) {
                    handleIssueBarcodeScan(code);
                }
            }
        });
    }

    // Issue: Scan button click
    const btnIssueScanLookup = document.getElementById('btnIssueScanLookup');
    if (btnIssueScanLookup) {
        btnIssueScanLookup.addEventListener('click', () => {
            const code = document.getElementById('issueBarcodeScanInput').value.trim();
            if (code) {
                handleIssueBarcodeScan(code);
            } else {
                showToast('Please scan or enter a barcode.', 'warning');
            }
        });
    }

    // Issue: Open Camera Scanner button
    const btnOpenIssueCamera = document.getElementById('btnOpenIssueCamera');
    if (btnOpenIssueCamera) {
        btnOpenIssueCamera.addEventListener('click', openIssueCameraScanner);
    }

    // Stop camera when modal is closed
    const cameraModalEl = document.getElementById('cameraScannerModal');
    if (cameraModalEl) {
        cameraModalEl.addEventListener('hidden.bs.modal', stopCameraScanner);
    }

    // Switch Front/Back Camera button
    const btnSwitchCamera = document.getElementById('btnSwitchCamera');
    if (btnSwitchCamera) {
        btnSwitchCamera.addEventListener('click', switchCameraFacingMode);
    }

    // Clear issue queue button
    const btnClearIssueQueue = document.getElementById('btnClearIssueQueue');
    if (btnClearIssueQueue) {
        btnClearIssueQueue.addEventListener('click', () => {
            state.issueQueue = [];
            renderIssueQueue();
            document.getElementById('issueItemInfoCard').style.display = 'none';
        });
    }
    
    // Add to Stock: Event Selection Change
    const restockEventSelect = document.getElementById('restockEventSelect');
    if (restockEventSelect) {
        restockEventSelect.addEventListener('change', (e) => {
            const eventName = e.target.value;
            state.selectedEventName = eventName;
            if (eventName) {
                loadEventItems(eventName);
            } else {
                document.getElementById('eventItemsCard').style.display = 'none';
                document.getElementById('eventStatsBanner').style.display = 'none';
                document.getElementById('eventPlaceholderCard').style.display = 'block';
            }
        });
    }

    // Add to Stock: Quick Barcode Scan for selected event
    const eventBarcodeScanInput = document.getElementById('eventBarcodeScanInput');
    if (eventBarcodeScanInput) {
        eventBarcodeScanInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const code = eventBarcodeScanInput.value.trim();
                if (code) {
                    handleQuickBarcodeRestock(code);
                }
            }
        });
    }

    // Restock Modal Form submission
    const modalRestockForm = document.getElementById('modalRestockForm');
    if (modalRestockForm) {
        modalRestockForm.addEventListener('submit', handleModalRestockSubmit);
    }
    
    // Issue filter
    const issueFilterEvent = document.getElementById('issueFilterEvent');
    const issueFilterDate = document.getElementById('issueFilterDate');
    const btnResetIssueFilter = document.getElementById('btnResetIssueFilter');
    
    if (issueFilterEvent) {
        issueFilterEvent.addEventListener('input', debounce(() => {
            loadIssueHistory(issueFilterEvent.value.trim(), issueFilterDate.value);
        }, 300));
    }
    if (issueFilterDate) {
        issueFilterDate.addEventListener('change', () => {
            loadIssueHistory(issueFilterEvent.value.trim(), issueFilterDate.value);
        });
    }
    if (btnResetIssueFilter) {
        btnResetIssueFilter.addEventListener('click', () => {
            issueFilterEvent.value = '';
            issueFilterDate.value = '';
            loadIssueHistory();
        });
    }
    
    // Barcode Lookup Form
    const barcodeLookupForm = document.getElementById('barcodeLookupForm');
    if (barcodeLookupForm) {
        barcodeLookupForm.addEventListener('submit', handleBarcodeLookup);
    }
}

// API Utilities
async function fetchAPI(url, options = {}) {
    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (err) {
        console.error('API Error:', err);
        return { success: false, message: 'Network connection or server error.' };
    }
}

// -------------------------------------------------------------
// DASHBOARD
// -------------------------------------------------------------
async function loadDashboardStats() {
    const res = await fetchAPI('api/stats.php');
    if (!res.success) return;
    
    const d = res.data;
    document.getElementById('statTotalItems').textContent = d.total_items.toLocaleString();
    document.getElementById('statTotalStock').textContent = d.total_stock.toLocaleString();
    document.getElementById('statIssuedCount').textContent = d.currently_issued.toLocaleString();
    document.getElementById('statTotalEvents').textContent = d.total_events.toLocaleString();
    
    // Render Currently Issued Items Table (Pending Return from Events)
    const issuedTbody = document.getElementById('dashboardIssuedTable');
    if (issuedTbody) {
        if (!d.issued_items_list || d.issued_items_list.length === 0) {
            issuedTbody.innerHTML = `<tr><td colspan="5" class="text-center text-success py-3"><i class="fa-solid fa-circle-check me-1"></i> All items are currently in stock! None are out.</td></tr>`;
        } else {
            issuedTbody.innerHTML = d.issued_items_list.map(item => `
                <tr>
                    <td>
                        <strong>${escapeHtml(item.item_name)}</strong>
                        <div class="small text-primary"><i class="fa-solid fa-calendar-check me-1"></i>${escapeHtml(item.event_name)}</div>
                    </td>
                    <td>${escapeHtml(item.brand)}</td>
                    <td><span class="barcode-pill">${escapeHtml(item.barcode)}</span></td>
                    <td><span class="badge-stock badge-stock-out"><i class="fa-solid fa-truck-ramp-box"></i> Out (0)</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-success" onclick="goToEventRestock('${escapeQuotes(item.event_name)}')">
                            <i class="fa-solid fa-boxes-packing me-1"></i> Restock from Event
                        </button>
                    </td>
                </tr>
            `).join('');
        }
    }
    
    // Render Recent Event Issues Table
    const recentIssuesTbody = document.getElementById('dashboardRecentIssuesTable');
    if (recentIssuesTbody) {
        if (!d.recent_issues || d.recent_issues.length === 0) {
            recentIssuesTbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-3">No event issues recorded yet.</td></tr>`;
        } else {
            recentIssuesTbody.innerHTML = d.recent_issues.map(iss => `
                <tr>
                    <td><strong>${escapeHtml(iss.event_name)}</strong></td>
                    <td>${escapeHtml(iss.issue_date)}</td>
                    <td>${escapeHtml(iss.item_name)} <small class="text-muted">(${escapeHtml(iss.brand)})</small></td>
                    <td><span class="barcode-pill">${escapeHtml(iss.barcode)}</span></td>
                    <td><small class="text-muted">${escapeHtml(iss.issued_to || '-')}</small></td>
                </tr>
            `).join('');
        }
    }
}

// -------------------------------------------------------------
// ITEMS MANAGEMENT
// -------------------------------------------------------------
async function loadItems(search = '') {
    const url = search ? `api/items.php?action=list&search=${encodeURIComponent(search)}` : 'api/items.php?action=list';
    const res = await fetchAPI(url);
    if (!res.success) return;
    
    state.items = res.data;
    renderItemsTable(state.items);
    populateItemSelects();
}

function renderItemsTable(items) {
    const tbody = document.getElementById('itemsTableBody');
    if (!tbody) return;
    
    if (items.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-4 text-muted">
                    <i class="fa-solid fa-box-open fa-2x mb-2 d-block"></i>
                    No items found. Click "Add New Item" to register one.
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = items.map(item => `
        <tr>
            <td class="text-muted fw-bold">#${item.id}</td>
            <td>
                <div class="fw-bold text-dark">${escapeHtml(item.item_name)}</div>
                ${item.description ? `<small class="text-muted text-truncate d-inline-block" style="max-width: 200px;">${escapeHtml(item.description)}</small>` : ''}
            </td>
            <td><span class="badge bg-light text-dark border">${escapeHtml(item.brand)}</span></td>
            <td>
                <span class="barcode-pill" style="cursor:pointer;" onclick="showBarcodeModal(${item.id})" title="Click to view & print barcode">
                    <i class="fa-solid fa-barcode text-primary"></i> ${escapeHtml(item.barcode)}
                </span>
            </td>
            <td>${getStockBadge(item.quantity)}</td>
            <td>
                <div class="d-flex gap-1">
                    <button class="btn btn-action-icon btn-outline-primary" title="View & Print Barcode Label" onclick="showBarcodeModal(${item.id})">
                        <i class="fa-solid fa-barcode"></i>
                    </button>
                    ${item.quantity == 0 ? `
                        <button class="btn btn-action-icon btn-success" title="Restock / Return from Event" onclick="switchView('stock')">
                            <i class="fa-solid fa-circle-arrow-down"></i>
                        </button>
                    ` : `
                        <button class="btn btn-action-icon btn-outline-warning" title="Issue for Event" onclick="quickIssueItem(${item.id})">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </button>
                    `}
                    <button class="btn btn-action-icon btn-outline-secondary" title="Edit Item & Barcode" onclick="openEditItemModal(${item.id})">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <button class="btn btn-action-icon btn-outline-danger" title="Delete Item" onclick="confirmDeleteItem(${item.id}, '${escapeQuotes(item.item_name)}')">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Open Add Item Modal
async function openAddItemModal() {
    const form = document.getElementById('addItemForm');
    if (form) form.reset();
    
    // Auto-generate initial barcode preview
    await generateNewBarcodePreview();
    
    const modalEl = document.getElementById('addItemModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

async function generateNewBarcodePreview() {
    const res = await fetchAPI('api/items.php?action=generate_barcode');
    if (res.success) {
        const barcodeInput = document.getElementById('addBarcode');
        if (barcodeInput) {
            barcodeInput.value = res.barcode;
            renderJsBarcode('#addBarcodePreviewSvg', res.barcode, 'Preview Barcode');
        }
    }
}

// Handle Add Item (Manual or Auto Barcode, strictly 1 Qty)
async function handleAddItem(e) {
    e.preventDefault();
    const itemName = document.getElementById('addItemName').value.trim();
    const brand = document.getElementById('addBrand').value.trim();
    const barcode = document.getElementById('addBarcode').value.trim();
    const description = document.getElementById('addDescription').value.trim();
    
    if (!itemName || !brand) {
        showToast('Item Name and Brand are required.', 'warning');
        return;
    }
    if (!barcode) {
        showToast('Please enter a barcode or click Auto-Generate.', 'warning');
        return;
    }
    
    const res = await fetchAPI('api/items.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'add',
            item_name: itemName,
            brand: brand,
            barcode: barcode,
            description: description
        })
    });
    
    if (res.success) {
        showToast('Item registered successfully with 1 quantity!', 'success');
        const modalEl = document.getElementById('addItemModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        
        await loadItems();
        
        if (res.data && res.data.id) {
            showBarcodeModal(res.data.id);
        }
    } else {
        showToast(res.message || 'Failed to add item.', 'error');
    }
}

// Open Edit Item Modal
function openEditItemModal(id) {
    const item = state.items.find(i => i.id == id);
    if (!item) return;
    
    document.getElementById('editItemId').value = item.id;
    document.getElementById('editItemName').value = item.item_name;
    document.getElementById('editBrand').value = item.brand;
    document.getElementById('editBarcode').value = item.barcode;
    document.getElementById('editDescription').value = item.description || '';
    
    renderJsBarcode('#editBarcodePreviewSvg', item.barcode, item.item_name);
    
    const modalEl = document.getElementById('editItemModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

// Handle Edit Item
async function handleEditItem(e) {
    e.preventDefault();
    const id = document.getElementById('editItemId').value;
    const itemName = document.getElementById('editItemName').value.trim();
    const brand = document.getElementById('editBrand').value.trim();
    const barcode = document.getElementById('editBarcode').value.trim();
    const description = document.getElementById('editDescription').value.trim();
    
    if (!itemName || !brand || !barcode) {
        showToast('Item Name, Brand, and Barcode are required.', 'warning');
        return;
    }
    
    const res = await fetchAPI('api/items.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'update',
            id: id,
            item_name: itemName,
            brand: brand,
            barcode: barcode,
            description: description
        })
    });
    
    if (res.success) {
        showToast('Item details updated successfully!', 'success');
        const modalEl = document.getElementById('editItemModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        loadItems();
    } else {
        showToast(res.message || 'Failed to update item.', 'error');
    }
}

// Delete Item
async function confirmDeleteItem(id, itemName) {
    if (typeof Swal !== 'undefined') {
        const result = await Swal.fire({
            title: 'Delete Item?',
            text: `Are you sure you want to delete "${itemName}"? This will also remove its stock and event history.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel'
        });
        if (!result.isConfirmed) return;
    } else {
        if (!confirm(`Are you sure you want to delete "${itemName}"?`)) return;
    }
    
    const res = await fetchAPI('api/items.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'delete',
            id: id
        })
    });
    
    if (res.success) {
        showToast('Item deleted successfully.', 'success');
        loadItems();
    } else {
        showToast(res.message || 'Failed to delete item.', 'error');
    }
}

// -------------------------------------------------------------
// BARCODE DISPLAY & PRINTING
// -------------------------------------------------------------
function showBarcodeModal(id) {
    const item = state.items.find(i => i.id == id);
    if (!item) return;
    
    document.getElementById('barcodeLabelItemName').textContent = item.item_name;
    document.getElementById('barcodeLabelBrand').textContent = item.brand;
    document.getElementById('barcodeLabelCode').textContent = item.barcode;
    document.getElementById('barcodeLabelStock').textContent = item.quantity > 0 ? '1 unit (In Stock)' : 'Currently Issued';
    
    renderJsBarcode('#barcodeModalSvg', item.barcode, item.item_name);
    
    const modalEl = document.getElementById('barcodeViewModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

function renderJsBarcode(selector, code, text) {
    if (typeof JsBarcode === 'undefined') {
        console.warn('JsBarcode library not loaded yet.');
        return;
    }
    try {
        JsBarcode(selector, code, {
            format: "CODE128",
            lineColor: "#1e293b",
            width: 2,
            height: 55,
            displayValue: true,
            fontSize: 14,
            font: "monospace",
            textMargin: 4,
            background: "#ffffff"
        });
    } catch (e) {
        console.error('Barcode render error:', e);
    }
}

function printBarcodeLabel() {
    window.print();
}

function downloadBarcodeImage() {
    const svg = document.getElementById('barcodeModalSvg');
    if (!svg) return;
    
    const svgData = new XMLSerializer().serializeToString(svg);
    const svgBlob = new Blob([svgData], { type: "image/svg+xml;charset=utf-8" });
    const url = URL.createObjectURL(svgBlob);
    
    const img = new Image();
    img.onload = () => {
        const canvas = document.createElement("canvas");
        canvas.width = img.width + 40;
        canvas.height = img.height + 40;
        const ctx = canvas.getContext("2d");
        ctx.fillStyle = "#ffffff";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 20, 20);
        
        const pngUrl = canvas.toDataURL("image/png");
        const downloadLink = document.createElement("a");
        downloadLink.href = pngUrl;
        downloadLink.download = `Barcode_${document.getElementById('barcodeLabelCode').textContent}.png`;
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    };
    img.src = url;
}

// -------------------------------------------------------------
// ISSUE ITEMS (Event, date, Item)
// -------------------------------------------------------------
function populateItemSelects() {
    const issueSelect = document.getElementById('issueItemSelect');
    
    if (issueSelect) {
        issueSelect.innerHTML = '<option value="">-- Choose an Available Item --</option>' + 
            state.items.map(item => {
                const isAvailable = item.quantity > 0;
                return `
                    <option value="${item.id}" ${!isAvailable ? 'disabled' : ''}>
                        ${escapeHtml(item.item_name)} (${escapeHtml(item.brand)}) - [Barcode: ${item.barcode}] ${isAvailable ? '✔ Available (1)' : '✖ Currently Issued' }
                    </option>
                `;
            }).join('');
    }
}

function onIssueItemSelected(itemId) {
    const infoCard = document.getElementById('issueItemInfoCard');
    if (!itemId) {
        infoCard.style.display = 'none';
        state.selectedItemForIssue = null;
        return;
    }
    
    const item = state.items.find(i => i.id == itemId);
    if (!item) return;
    
    state.selectedItemForIssue = item;
    infoCard.style.display = 'block';
    document.getElementById('issueInfoName').textContent = item.item_name;
    document.getElementById('issueInfoBrand').textContent = item.brand;
    document.getElementById('issueInfoBarcode').textContent = item.barcode;
    
    // Render barcode in preview card
    renderJsBarcode('#issueItemBarcodeSvg', item.barcode, item.item_name);

    const stockEl = document.getElementById('issueInfoStock');
    const alertEl = document.getElementById('issueStockAlert');
    const btnSubmit = document.getElementById('btnSubmitIssue');
    
    if (item.quantity > 0) {
        stockEl.innerHTML = `<span class="text-success"><i class="fa-solid fa-circle-check"></i> Available in Stock (1 unit)</span>`;
        alertEl.innerHTML = '';
        btnSubmit.disabled = false;
    } else {
        stockEl.innerHTML = `<span class="text-danger"><i class="fa-solid fa-circle-xmark"></i> Currently Issued / Out</span>`;
        alertEl.innerHTML = `
            <div class="alert alert-danger py-2 mb-0">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> This item is currently deployed to another event. You must return it to stock before issuing it again.
            </div>
        `;
        btnSubmit.disabled = true;
    }
}

// Barcode Scan Handler in Issue Page
async function handleIssueBarcodeScan(barcode) {
    if (!barcode) return;

    // Check cached items first
    let item = state.items.find(i => i.barcode.toLowerCase() === barcode.toLowerCase());
    
    // Fallback lookup via API
    if (!item) {
        const res = await fetchAPI(`api/items.php?action=get&barcode=${encodeURIComponent(barcode)}`);
        if (res.success && res.data) {
            item = res.data;
        }
    }

    if (!item) {
        showToast(`No item found matching barcode "${barcode}".`, 'error');
        const input = document.getElementById('issueBarcodeScanInput');
        if (input) input.select();
        return;
    }

    const instantIssue = document.getElementById('instantIssueOnScan')?.checked;

    if (instantIssue) {
        const eventName = document.getElementById('issueEventName').value.trim();
        const issueDate = document.getElementById('issueDate').value || new Date().toISOString().split('T')[0];
        const issuedTo = document.getElementById('issueIssuedTo').value.trim();
        const notes = document.getElementById('issueNotes').value.trim();

        if (!eventName) {
            showToast('Please enter an Event Name before auto-issuing on scan.', 'warning');
            document.getElementById('issueEventName').focus();
            selectItemInIssueForm(item);
            return;
        }

        if (item.quantity <= 0) {
            showToast(`Item "${item.item_name}" is currently issued and out of stock!`, 'error');
            selectItemInIssueForm(item);
            return;
        }

        const res = await fetchAPI('api/issue.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'issue',
                item_id: item.id,
                barcode: item.barcode,
                event_name: eventName,
                issue_date: issueDate,
                issued_to: issuedTo,
                notes: notes
            })
        });

        if (res.success) {
            showToast(`Issued "${item.item_name}" (${item.brand}) for "${eventName}"!`, 'success');
            const scanInput = document.getElementById('issueBarcodeScanInput');
            if (scanInput) {
                scanInput.value = '';
                scanInput.focus();
            }
            // Clear manual dropdown
            const issueSelect = document.getElementById('issueItemSelect');
            if (issueSelect) issueSelect.value = '';
            document.getElementById('issueItemInfoCard').style.display = 'none';

            await loadItems();
            loadIssueHistory();
        } else {
            showToast(res.message || 'Failed to issue item.', 'error');
        }
    } else {
        // Normal mode: add item to issue queue and show preview
        if (item.quantity <= 0) {
            showToast(`Item "${item.item_name}" is currently issued and out of stock!`, 'error');
            onIssueItemSelected(item.id);
            return;
        }
        addItemToIssueQueue(item);
        onIssueItemSelected(item.id);
        const scanInput = document.getElementById('issueBarcodeScanInput');
        if (scanInput) {
            scanInput.value = '';
            scanInput.focus();
        }
    }
}

function selectItemInIssueForm(item) {
    const select = document.getElementById('issueItemSelect');
    if (select) {
        select.value = item.id;
    }
    onIssueItemSelected(item.id);
}

function addItemToIssueQueue(item) {
    if (!item || item.quantity <= 0) return;
    if (state.issueQueue.some(i => i.id == item.id)) {
        showToast(`"${item.item_name}" is already in the issue list.`, 'warning');
        return;
    }
    state.issueQueue.push(item);
    renderIssueQueue();
    showToast(`Added "${item.item_name}" to issue list (${state.issueQueue.length} selected).`, 'success');
}

function removeFromIssueQueue(itemId) {
    state.issueQueue = state.issueQueue.filter(i => i.id != itemId);
    renderIssueQueue();
}

function renderIssueQueue() {
    const container = document.getElementById('issueQueueContainer');
    const listEl = document.getElementById('issueQueueList');
    const countEl = document.getElementById('issueQueueCount');
    const btnSubmit = document.getElementById('btnSubmitIssue');

    if (!container || !listEl) return;

    const count = state.issueQueue.length;
    if (countEl) countEl.textContent = count;

    if (count === 0) {
        container.style.display = 'none';
        listEl.innerHTML = '';
        if (btnSubmit) {
            btnSubmit.innerHTML = '<i class="fa-solid fa-check me-1"></i> Confirm Issue Item';
        }
        return;
    }

    container.style.display = 'block';
    if (btnSubmit) {
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = `<i class="fa-solid fa-check me-1"></i> Confirm Issue (${count} ${count === 1 ? 'Item' : 'Items'})`;
    }

    listEl.innerHTML = state.issueQueue.map(item => `
        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
            <div>
                <div class="fw-semibold small text-dark">${escapeHtml(item.item_name)} <span class="text-muted">(${escapeHtml(item.brand)})</span></div>
                <span class="barcode-pill" style="font-size:0.75rem;">${escapeHtml(item.barcode)}</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeFromIssueQueue(${item.id})" title="Remove">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    `).join('');
}

// -------------------------------------------------------------
// CAMERA BARCODE SCANNER (Mobile & Laptop)
// -------------------------------------------------------------
let html5QrScanner = null;
let currentCameraFacing = 'environment';

async function startCameraWithFacing(facingMode) {
    const modalEl = document.getElementById('cameraScannerModal');
    const statusEl = document.getElementById('cameraScannerStatus');
    await stopCameraScanner();

    if (statusEl) {
        statusEl.textContent = facingMode === 'environment' ? 'Starting back camera...' : 'Starting front camera...';
    }

    const formats = (typeof Html5QrcodeSupportedFormats !== 'undefined') ? [
        Html5QrcodeSupportedFormats.CODE_128,
        Html5QrcodeSupportedFormats.CODE_39,
        Html5QrcodeSupportedFormats.EAN_13,
        Html5QrcodeSupportedFormats.EAN_8,
        Html5QrcodeSupportedFormats.UPC_A,
        Html5QrcodeSupportedFormats.QR_CODE
    ] : undefined;

    html5QrScanner = new Html5Qrcode('cameraScannerReader', {
        formatsToSupport: formats,
        experimentalFeatures: {
            useBarCodeDetectorIfSupported: true
        },
        verbose: false
    });

    const config = {
        fps: 15,
        qrbox: (viewfinderWidth, viewfinderHeight) => ({
            width: Math.min(viewfinderWidth - 20, Math.floor(viewfinderWidth * 0.85)),
            height: Math.min(viewfinderHeight - 20, Math.floor(viewfinderHeight * 0.55))
        }),
        videoConstraints: {
            width: { ideal: 1280 },
            height: { ideal: 720 }
        }
    };

    const onScanSuccess = async (decodedText) => {
        await stopCameraScanner();
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        const input = document.getElementById('issueBarcodeScanInput');
        if (input) input.value = decodedText;
        handleIssueBarcodeScan(decodedText);
    };

    try {
        await html5QrScanner.start({ facingMode: facingMode }, config, onScanSuccess, () => {});
        currentCameraFacing = facingMode;
    } catch (err) {
        const fallback = facingMode === 'environment' ? 'user' : 'environment';
        try {
            await html5QrScanner.start({ facingMode: fallback }, config, onScanSuccess, () => {});
            currentCameraFacing = fallback;
        } catch (fallbackErr) {
            const cameras = await Html5Qrcode.getCameras();
            if (!cameras || cameras.length === 0) {
                throw new Error('No camera found on this device.');
            }
            await html5QrScanner.start(cameras[0].id, config, onScanSuccess, () => {});
        }
    }

    if (statusEl) {
        statusEl.textContent = `Point ${currentCameraFacing === 'environment' ? 'back' : 'front'} camera at the barcode...`;
    }
}

async function switchCameraFacingMode() {
    const nextFacing = currentCameraFacing === 'environment' ? 'user' : 'environment';
    const statusEl = document.getElementById('cameraScannerStatus');
    try {
        await startCameraWithFacing(nextFacing);
    } catch (err) {
        console.error('Switch camera error:', err);
        if (statusEl) {
            statusEl.innerHTML = `<span class="text-danger">Unable to switch camera: ${escapeHtml(err.message || err)}</span>`;
        }
    }
}

async function openIssueCameraScanner() {
    if (typeof Html5Qrcode === 'undefined') {
        showToast('Camera scanner library not loaded.', 'error');
        return;
    }

    const modalEl = document.getElementById('cameraScannerModal');
    const statusEl = document.getElementById('cameraScannerStatus');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        modal.show();
        if (statusEl) {
            statusEl.innerHTML = '<span class="text-danger">Camera API is unavailable. Please open this site via <strong>https://</strong> or <strong>http://localhost</strong>.</span>';
        }
        return;
    }

    if (statusEl) statusEl.textContent = 'Requesting camera permission...';

    // Wait until modal is fully visible so #cameraScannerReader has non-zero dimensions
    const startAfterShown = async () => {
        modalEl.removeEventListener('shown.bs.modal', startAfterShown);
        try {
            await startCameraWithFacing(currentCameraFacing);
        } catch (err) {
            console.error('Camera error:', err);
            if (statusEl) {
                statusEl.innerHTML = `<span class="text-danger">Unable to open camera: ${escapeHtml(err.message || err)}</span>`;
            }
        }
    };

    modalEl.addEventListener('shown.bs.modal', startAfterShown);
    modal.show();
}

async function stopCameraScanner() {
    if (html5QrScanner) {
        try {
            if (html5QrScanner.isScanning) {
                await html5QrScanner.stop();
            }
            html5QrScanner.clear();
        } catch (e) {
            console.warn('Error stopping camera:', e);
        }
        html5QrScanner = null;
    }
}

async function handleIssueItem(e) {
    e.preventDefault();

    if (state.issueQueue.length === 0) {
        const barcodeInput = document.getElementById('issueBarcodeScanInput')?.value.trim();
        if (barcodeInput) {
            const item = state.items.find(i => i.barcode.toLowerCase() === barcodeInput.toLowerCase());
            if (item && item.quantity > 0) {
                addItemToIssueQueue(item);
            }
        }
    }

    const eventName = document.getElementById('issueEventName').value.trim();
    const issueDate = document.getElementById('issueDate').value;
    const issuedTo = document.getElementById('issueIssuedTo').value.trim();
    const notes = document.getElementById('issueNotes').value.trim();

    if (state.issueQueue.length === 0) {
        showToast('Please scan or select at least one available item.', 'warning');
        return;
    }
    if (!eventName) {
        showToast('Event name is required.', 'warning');
        return;
    }

    const res = await fetchAPI('api/issue.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'bulk_issue',
            item_ids: state.issueQueue.map(i => i.id),
            event_name: eventName,
            issue_date: issueDate,
            issued_to: issuedTo,
            notes: notes
        })
    });

    if (res.success) {
        showToast(res.message, 'success');
        const prevEvent = eventName;
        document.getElementById('issueItemForm').reset();
        document.getElementById('issueEventName').value = prevEvent;
        document.getElementById('issueDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('issueItemInfoCard').style.display = 'none';
        state.selectedItemForIssue = null;
        state.issueQueue = [];
        renderIssueQueue();

        const scanInput = document.getElementById('issueBarcodeScanInput');
        if (scanInput) {
            scanInput.value = '';
            scanInput.focus();
        }

        await loadItems();
        loadIssueHistory();
    } else {
        showToast(res.message || 'Failed to issue items.', 'error');
    }
}

async function loadIssueHistory(event = '', date = '') {
    let url = 'api/issue.php?action=history';
    if (event) url += `&event=${encodeURIComponent(event)}`;
    if (date) url += `&date=${encodeURIComponent(date)}`;
    
    const res = await fetchAPI(url);
    if (!res.success) return;
    
    state.issueHistory = res.data;
    renderIssueHistoryTable(state.issueHistory);
}

function renderIssueHistoryTable(records) {
    const tbody = document.getElementById('issueHistoryTableBody');
    if (!tbody) return;
    
    if (records.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">No event deployment records found.</td></tr>`;
        return;
    }
    
    tbody.innerHTML = records.map(r => `
        <tr>
            <td class="fw-bold text-primary">${escapeHtml(r.event_name)}</td>
            <td><i class="fa-regular fa-calendar me-1 text-muted"></i> ${escapeHtml(r.issue_date)}</td>
            <td>
                <strong>${escapeHtml(r.item_name)}</strong>
                <div class="text-muted small">${escapeHtml(r.brand)}</div>
            </td>
            <td><span class="barcode-pill">${escapeHtml(r.barcode)}</span></td>
            <td>
                ${r.status === 'RETURNED' 
                    ? '<span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Restocked</span>' 
                    : '<span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> Out / Issued</span>'}
            </td>
            <td>${escapeHtml(r.issued_to || '-')}</td>
            <td><small class="text-muted">${escapeHtml(r.notes || '-')}</small></td>
        </tr>
    `).join('');
}

function quickIssueItem(itemId) {
    switchView('issue');
    setTimeout(() => {
        const select = document.getElementById('issueItemSelect');
        if (select) {
            select.value = itemId;
            onIssueItemSelected(itemId);
        }
    }, 150);
}

// -------------------------------------------------------------
// ADD TO STOCK: RESTOCK ISSUED ITEMS BY EVENT (ONE BY ONE)
// -------------------------------------------------------------

async function loadRestockEvents(preSelectEvent = '') {
    const res = await fetchAPI('api/stock.php?action=events');
    if (!res.success) return;
    
    state.restockEvents = res.data;
    const select = document.getElementById('restockEventSelect');
    if (!select) return;
    
    if (state.restockEvents.length === 0) {
        select.innerHTML = '<option value="">-- No Events with Issued Items Found --</option>';
        document.getElementById('eventItemsCard').style.display = 'none';
        document.getElementById('eventStatsBanner').style.display = 'none';
        document.getElementById('eventPlaceholderCard').style.display = 'block';
        return;
    }
    
    select.innerHTML = '<option value="">-- Choose an Event to Restock Items --</option>' + 
        state.restockEvents.map(ev => {
            const isPending = parseInt(ev.pending_count) > 0;
            const label = isPending 
                ? `⚡ ${escapeHtml(ev.event_name)} (${ev.pending_count} pending return)` 
                : `✔ ${escapeHtml(ev.event_name)} (All ${ev.total_items} items restocked)`;
            return `<option value="${escapeHtml(ev.event_name)}" ${isPending ? 'class="fw-bold"' : ''}>${label}</option>`;
        }).join('');
        
    // If preSelectEvent requested or already active
    if (preSelectEvent) {
        select.value = preSelectEvent;
        state.selectedEventName = preSelectEvent;
        loadEventItems(preSelectEvent);
    } else if (state.selectedEventName) {
        select.value = state.selectedEventName;
        loadEventItems(state.selectedEventName);
    }
}

async function loadEventItems(eventName) {
    if (!eventName) return;
    
    const res = await fetchAPI(`api/stock.php?action=event_items&event=${encodeURIComponent(eventName)}`);
    if (!res.success) return;
    
    state.selectedEventItems = res.data;
    state.selectedEventName = eventName;
    
    // Show cards
    document.getElementById('eventPlaceholderCard').style.display = 'none';
    document.getElementById('eventItemsCard').style.display = 'block';
    document.getElementById('eventStatsBanner').style.display = 'block';
    
    // Update Header
    document.getElementById('eventItemsCardHeader').innerHTML = `
        <i class="fa-solid fa-calendar-check text-primary me-2"></i>Items for Event: <strong>${escapeHtml(eventName)}</strong>
    `;
    
    // Calculate statistics
    const total = state.selectedEventItems.length;
    const pending = state.selectedEventItems.filter(i => i.status === 'ISSUED').length;
    const returned = total - pending;
    const pct = total > 0 ? Math.round((returned / total) * 100) : 0;
    
    document.getElementById('eventStatTotal').textContent = total;
    document.getElementById('eventStatPending').textContent = pending;
    document.getElementById('eventStatReturned').textContent = returned;
    document.getElementById('eventProgressBar').style.width = `${pct}%`;
    
    renderEventItemsTable(state.selectedEventItems);
}

function renderEventItemsTable(items) {
    const tbody = document.getElementById('eventItemsTableBody');
    if (!tbody) return;
    
    if (items.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">No items found for this event.</td></tr>`;
        return;
    }
    
    tbody.innerHTML = items.map((item, idx) => {
        const isIssued = item.status === 'ISSUED';
        return `
            <tr class="${isIssued ? '' : 'table-light opacity-75'}">
                <td class="text-muted fw-bold">${idx + 1}</td>
                <td>
                    <div class="fw-bold text-dark">${escapeHtml(item.item_name)}</div>
                    ${item.description ? `<small class="text-muted">${escapeHtml(item.description)}</small>` : ''}
                </td>
                <td><span class="badge bg-light text-dark border">${escapeHtml(item.brand)}</span></td>
                <td>
                    <span class="barcode-pill" style="cursor:pointer;" onclick="showBarcodeModal(${item.item_id})" title="Click to view & print barcode">
                        <i class="fa-solid fa-barcode text-primary"></i> ${escapeHtml(item.barcode)}
                    </span>
                </td>
                <td>
                    <div class="small"><i class="fa-regular fa-calendar me-1 text-muted"></i>${escapeHtml(item.issue_date)}</div>
                    <div class="small text-muted"><i class="fa-solid fa-user me-1"></i>${escapeHtml(item.issued_to || '-')}</div>
                </td>
                <td>
                    ${isIssued ? `
                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> Pending Return</span>
                    ` : `
                        <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Restocked</span>
                        <div class="small text-muted mt-1" style="font-size:0.75rem;">${escapeHtml(item.returned_at || '')}</div>
                        ${item.return_note ? `<div class="small text-dark fst-italic mt-1" style="font-size:0.75rem;"><i class="fa-regular fa-note-sticky me-1 text-muted"></i>${escapeHtml(item.return_note)}</div>` : ''}
                    `}
                </td>
                <td>
                    ${isIssued ? `
                        <button class="btn btn-sm btn-success px-3" onclick="openRestockModal(${item.issue_id})">
                            <i class="fa-solid fa-rotate-left me-1"></i> Return Item
                        </button>
                    ` : `
                        <span class="text-success small fw-bold"><i class="fa-solid fa-check-double me-1"></i> In Stock</span>
                    `}
                </td>
            </tr>
        `;
    }).join('');
}

// Open Restock Modal for specific item
function openRestockModal(issueId) {
    const item = state.selectedEventItems.find(i => i.issue_id == issueId);
    if (!item) return;
    
    document.getElementById('modalRestockIssueId').value = item.issue_id;
    document.getElementById('modalRestockItemName').textContent = item.item_name;
    document.getElementById('modalRestockBrand').textContent = item.brand;
    document.getElementById('modalRestockBarcode').textContent = item.barcode;
    document.getElementById('modalRestockEvent').textContent = item.event_name;
    document.getElementById('modalRestockNote').value = 'Returned in good condition';
    
    const modalEl = document.getElementById('restockItemModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

// Handle Modal Restock Submission (Restock One by One)
async function handleModalRestockSubmit(e) {
    e.preventDefault();
    const issueId = document.getElementById('modalRestockIssueId').value;
    const note = document.getElementById('modalRestockNote').value.trim();
    
    const res = await fetchAPI('api/stock.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'restock_item',
            issue_id: issueId,
            return_note: note
        })
    });
    
    if (res.success) {
        showToast(res.message, 'success');
        const modalEl = document.getElementById('restockItemModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        
        // Reload event items, restock events list, and global items
        await loadEventItems(state.selectedEventName);
        loadRestockEvents(state.selectedEventName);
        loadItems();
        loadStockHistory();
        
        // If event is fully returned
        if (res.data && res.data.remaining_pending_for_event === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Event Fully Returned! 🎉',
                    text: `All items for event "${state.selectedEventName}" have been returned and checked back into inventory!`,
                    icon: 'success',
                    confirmButtonColor: '#10b981'
                });
            }
        }
    } else {
        showToast(res.message || 'Failed to restock item.', 'error');
    }
}

// Quick Barcode Restock within selected event
async function handleQuickBarcodeRestock(barcode) {
    if (!state.selectedEventName) {
        showToast('Please select an event first before scanning items to restock.', 'warning');
        return;
    }

    const customNote = document.getElementById('eventReturnNoteInput')?.value.trim();
    const returnNote = customNote || 'Quick scanned barcode return';

    const res = await fetchAPI('api/stock.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'restock_item',
            barcode: barcode,
            event_name: state.selectedEventName,
            return_note: returnNote
        })
    });
    
    const scanInput = document.getElementById('eventBarcodeScanInput');
    if (scanInput) {
        scanInput.value = '';
        scanInput.focus();
    }
    
    if (res.success) {
        showToast(res.message, 'success');
        await loadEventItems(state.selectedEventName);
        loadRestockEvents(state.selectedEventName);
        loadItems();
        loadStockHistory();
        
        if (res.data && res.data.remaining_pending_for_event === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Event Fully Returned! 🎉',
                    text: `All items for event "${state.selectedEventName}" have been returned and checked back into inventory!`,
                    icon: 'success',
                    confirmButtonColor: '#10b981'
                });
            }
        }
    } else {
        showToast(res.message || 'Item not found in this event or already restocked.', 'error');
    }
}

// Navigate from Dashboard directly to an event's restock screen
function goToEventRestock(eventName) {
    state.selectedEventName = eventName;
    switchView('stock');
}

async function loadStockHistory() {
    const res = await fetchAPI('api/stock.php?action=history');
    if (!res.success) return;
    
    state.stockHistory = res.data;
    renderStockHistoryTable(state.stockHistory);
}

function renderStockHistoryTable(records) {
    const tbody = document.getElementById('stockHistoryTableBody');
    if (!tbody) return;
    
    if (records.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">No stock inbound transactions logged yet.</td></tr>`;
        return;
    }
    
    tbody.innerHTML = records.map(r => `
        <tr>
            <td class="text-muted"><small>${escapeHtml(r.created_at)}</small></td>
            <td>
                <strong>${escapeHtml(r.item_name)}</strong>
                <div class="text-muted small">${escapeHtml(r.brand)}</div>
            </td>
            <td><span class="barcode-pill">${escapeHtml(r.barcode)}</span></td>
            <td><span class="badge ${r.type === 'INITIAL' ? 'bg-secondary' : 'bg-success'}">${r.type}</span></td>
            <td><span class="badge bg-success fs-6">+1 unit</span></td>
            <td>
                <span class="text-muted">${r.previous_stock}</span>
                <i class="fa-solid fa-arrow-right mx-1 text-muted" style="font-size:0.75rem;"></i>
                <strong class="text-success">${r.new_stock}</strong>
            </td>
            <td><small class="text-muted">${escapeHtml(r.reference_note || '-')}</small></td>
        </tr>
    `).join('');
}

// -------------------------------------------------------------
// BARCODE LOOKUP / SCANNER
// -------------------------------------------------------------
async function handleBarcodeLookup(e) {
    e.preventDefault();
    const barcode = document.getElementById('barcodeSearchInput').value.trim();
    if (!barcode) return;
    
    const res = await fetchAPI(`api/items.php?action=get&barcode=${encodeURIComponent(barcode)}`);
    const resultBox = document.getElementById('barcodeSearchResult');
    
    if (res.success && res.data) {
        const item = res.data;
        const isAvailable = item.quantity > 0;
        
        resultBox.innerHTML = `
            <div class="card border-primary">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="fa-solid fa-check-circle me-1"></i> Item Found</span>
                    <span class="badge bg-light text-primary">${item.barcode}</span>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <h4 class="fw-bold mb-1">${escapeHtml(item.item_name)}</h4>
                            <p class="text-muted mb-2">Brand: <strong>${escapeHtml(item.brand)}</strong></p>
                            ${item.description ? `<p class="small text-muted mb-3">${escapeHtml(item.description)}</p>` : ''}
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div>Status:</div>
                                ${getStockBadge(item.quantity)}
                            </div>
                        </div>
                        <div class="col-md-5 text-center mt-3 mt-md-0">
                            <div class="p-2 border rounded bg-white d-inline-block">
                                <svg id="lookupBarcodeSvg"></svg>
                            </div>
                            <div class="mt-3 d-flex justify-content-center gap-2 flex-wrap">
                                <button class="btn btn-sm btn-outline-primary" onclick="showBarcodeModal(${item.id})">
                                    <i class="fa-solid fa-print me-1"></i> Print Label
                                </button>
                                ${!isAvailable ? `
                                    <button class="btn btn-sm btn-success" onclick="switchView('stock')">
                                        <i class="fa-solid fa-circle-arrow-down me-1"></i> Restock from Event
                                    </button>
                                ` : `
                                    <button class="btn btn-sm btn-warning" onclick="quickIssueItem(${item.id})">
                                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Issue for Event
                                    </button>
                                `}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        renderJsBarcode('#lookupBarcodeSvg', item.barcode, item.item_name);
    } else {
        resultBox.innerHTML = `
            <div class="alert alert-warning py-3">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                No item found with barcode "<strong>${escapeHtml(barcode)}</strong>".
            </div>
        `;
    }
}

// -------------------------------------------------------------
// HELPER UTILITIES
// -------------------------------------------------------------
function getStockBadge(qty) {
    if (qty > 0) {
        return `<span class="badge-stock badge-stock-in"><i class="fa-solid fa-check"></i> Available (1)</span>`;
    } else {
        return `<span class="badge-stock badge-stock-out"><i class="fa-solid fa-truck-ramp-box"></i> Issued (0)</span>`;
    }
}

function showToast(message, type = 'info') {
    if (typeof Swal !== 'undefined') {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        Toast.fire({
            icon: type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'success'),
            title: message
        });
    } else {
        alert(message);
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function escapeQuotes(str) {
    if (!str) return '';
    return String(str).replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}
