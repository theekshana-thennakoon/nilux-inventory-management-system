# Nilux Inventory Management System

A web-based Inventory Management System built using **HTML5, CSS3, JavaScript (ES6+), PHP (PDO)**, and **MySQL**.

---

## 🌟 Key Updates & Features

1. **Serialized / Individual Asset Model (1 Quantity per Item)**:
   - Every registered item is a single, distinct physical unit (Quantity = 1).
   - **`Available (1)`**: The item is in storage and ready for deployment.
   - **`Issued (0)`**: The item is out at an active event.
   - Prevents double-issuing while an item is deployed.

2. **Return Items: Check In Issued Items by Event (One by One)**:
   - **Select Event**: The **Return Items** screen displays all events that have deployed equipment with pending return counts.
   - **Event Equipment Overview**: Shows total items issued for the event, items pending return, and items already returned, with a visual progress bar.
   - **Return One by One**:
     - Each item deployed for that event has its own **"Return Item"** button.
     - Clicking it prompts for an optional condition note (e.g. "Returned in good condition") and checks that single unit back into stock.
     - The item row updates to **`Restocked`** with a green checkmark and timestamp, and the item's stock is restored back to **1**.
   - **Quick Barcode Check-In**: A barcode input box on the event return screen allows scanning/typing barcodes to check in returning items one by one.
   - When all items for an event are returned, an alert announces the event is **Fully Returned**.

3. **Manual or Auto Barcode Entry**:
   - Type or scan any barcode/serial number manually into the **Add Item** or **Edit Item** form.
   - Or click **Auto-Generate** to let the system generate a unique barcode (`NLX...`).
   - Real-time SVG barcode preview updates as you type each character.

4. **Issue Items for Events (Scan Barcode or Select Manually)**:
   - **Barcode Scanning Support**: In the **Issue Items** page, a dedicated **Scan Barcode** input allows scanning any item's barcode using a USB barcode scanner or entering the code manually.
   - **Instant Issue on Scan Mode**: Enable the *"Auto-issue immediately on scan"* toggle to instantly issue items as they are scanned (ideal for quickly packing multiple pieces of equipment for an event).
   - **Manual Dropdown Fallback**: You can also select available items from the dropdown list.
   - Deploys the item (1 unit) to an **Event**, specifying **Date**, **Recipient**, and **Notes**, and locks its status to **`Issued (0)`**.

5. **Manage Items & Barcode Printing**:
   - CRUD catalog with real-time search by Name, Brand, or Barcode.
   - View, download as PNG, and print labels with Item Name, Brand, and Code 128 barcode.

---

## 📁 Project Structure

```
c:\xampp\htdocs\nilux\
├── assets/
│   ├── css/
│   │   └── style.css          # Styling & printable barcode CSS
│   └── js/
│       ├── app.js             # Client SPA logic & event restock handler
│       └── jsbarcode.all.min.js # Local offline barcode generator
├── config/
│   └── db.php                 # MySQL PDO connection & auto-table installer
├── api/
│   ├── items.php              # Items CRUD & manual/auto barcode API
│   ├── stock.php              # Event-based restock & transaction log API
│   ├── issue.php              # Event deployment & stock deduction API
│   └── stats.php              # Real-time statistics API
├── database.sql               # MySQL Schema & tables export
├── index.php                  # Main Application Dashboard & User Interface
└── README.md                  # System Documentation
```

---

## 🚀 How to Run

1. Open **XAMPP Control Panel** and ensure **Apache** and **MySQL** are running.
2. Open your web browser and navigate to:
   ```
   http://localhost/nilux/
   ```
