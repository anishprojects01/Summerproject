<?php
require_once __DIR__ . '/../includes/db.php';

try {
    echo "Starting Database Seeding...\n";

    // Disable foreign key checks to allow truncation
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // 1. Truncate Tables
    $tables = ['supplies', 'invoices', 'tenders', 'products', 'suppliers', 'clients', 'activity_logs', 'tender_items'];
    foreach ($tables as $table) {
        $pdo->exec("TRUNCATE TABLE $table");
        echo "Truncated $table.\n";
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // 2. Insert Clients
    $sql_clients = "INSERT INTO clients (id, name, address, phone, vat_number) VALUES
    (1, 'Nepal Army HQ (Kitchen)', 'Bhadrakali, Kathmandu', '9851000000', '600100100'),
    (2, 'Hotel Yak & Yeti', 'Durbar Marg, Kathmandu', '01-4220000', '600200200'),
    (3, 'Norvic International Hospital', 'Thapathali, Kathmandu', '01-5900000', '600300300'),
    (4, 'Bhatbhateni Supermarket', 'Baluwatar, Kathmandu', '9801111222', '600400400'),
    (5, 'World Food Programme (WFP)', 'Lalitpur', '01-5555555', '600500500')";
    $pdo->exec($sql_clients);
    echo "Inserted Clients.\n";

    // 3. Insert Suppliers
    $sql_suppliers = "INSERT INTO suppliers (id, name, contact_person, phone, email, address) VALUES
    (1, 'Green Valley Bio-Farms', 'Ram Bahadur', '9851011222', 'ram@greenvalley.com', 'Dhading'),
    (2, 'Himalayan Cold Storage Pvt Ltd', 'Sita Sharma', '9841555666', 'sita@himalayan.com', 'Kalimati Market'),
    (3, 'Fresh Plains Agro Group', 'Hari Krishna', '9801234567', 'hari@freshplains.com', 'Chitwan'),
    (4, 'Everest Spices & Grains', 'Gopal Das', '9841000000', 'gopal@everest.com', 'Birgunj')";
    $pdo->exec($sql_suppliers);
    echo "Inserted Suppliers.\n";

    // 4. Insert Products (60 Items)
    $sql_products = "INSERT INTO products (id, name, unit, rate, default_cost_price) VALUES
    (1, 'Jeera Masino Rice', 'bag', 2100.00, 1850.00),
    (2, 'Mussorie Dal', 'kg', 180.00, 150.00),
    (3, 'Sunflower Oil (1L)', 'pouch', 250.00, 220.00),
    (4, 'Sugar (Refined)', 'kg', 110.00, 95.00),
    (5, 'Potatoes (Red)', 'kg', 52.00, 42.00),
    (6, 'Onions (Nashik)', 'kg', 78.00, 65.00),
    (7, 'Ginger (Local)', 'kg', 150.00, 120.00),
    (8, 'Garlic (Chinese)', 'kg', 200.00, 160.00),
    (9, 'Apples (Mustang)', 'kg', 350.00, 280.00),
    (10, 'Bananas (Chitwan)', 'dozen', 120.00, 90.00),
    (11, 'Mustard Oil (Toriko Tel)', 'liter', 280.00, 240.00),
    (12, 'Soybean Oil', 'liter', 210.00, 190.00),
    (13, 'Ghee (Pure Cow)', 'kg', 1200.00, 1000.00),
    (14, 'Butter (Amul)', 'packet', 550.00, 480.00),
    (15, 'Cheese (Yak)', 'kg', 1500.00, 1200.00),
    (16, 'Paneer (Fresh)', 'kg', 850.00, 700.00),
    (17, 'Chickpeas (Chana)', 'kg', 140.00, 110.00),
    (18, 'Kidney Beans (Rajma)', 'kg', 180.00, 140.00),
    (19, 'Black Gram (Kalo Dal)', 'kg', 160.00, 130.00),
    (20, 'Green Gram (Moong)', 'kg', 190.00, 150.00),
    (21, 'Beaten Rice (Chiura)', 'kg', 90.00, 70.00),
    (22, 'Flour (Atta - 5kg)', 'bag', 450.00, 380.00),
    (23, 'Maida (Refined Flour)', 'kg', 60.00, 45.00),
    (24, 'Semolina (Suji)', 'kg', 70.00, 50.00),
    (25, 'Salt (Aayo Nun)', 'packet', 25.00, 20.00),
    (26, 'Turmeric Powder (Besar)', 'kg', 300.00, 250.00),
    (27, 'Cumin Seeds (Jeera)', 'kg', 450.00, 380.00),
    (28, 'Coriander Powder', 'kg', 280.00, 220.00),
    (29, 'Red Chili Powder', 'kg', 400.00, 320.00),
    (30, 'Garam Masala', 'packet', 150.00, 110.00),
    (31, 'Cardamom (Alaichi)', 'kg', 2500.00, 2100.00),
    (32, 'Cloves (Lwang)', 'kg', 1800.00, 1500.00),
    (33, 'Tea Leaves (Tokla)', 'packet', 350.00, 280.00),
    (34, 'Coffee (Nescafe)', 'jar', 900.00, 750.00),
    (35, 'Green Peas (Frozen)', 'packet', 220.00, 180.00),
    (36, 'Sweet Corn (Frozen)', 'packet', 250.00, 200.00),
    (37, 'French Fries (Frozen)', 'packet', 380.00, 300.00),
    (38, 'Tomato Ketchup (5kg)', 'can', 1200.00, 950.00),
    (39, 'Soy Sauce', 'bottle', 150.00, 110.00),
    (40, 'Vinegar', 'bottle', 120.00, 80.00),
    (41, 'Chilli Sauce', 'bottle', 160.00, 120.00),
    (42, 'Dishwash Liquid (5L)', 'can', 850.00, 650.00),
    (43, 'Floor Cleaner (Phenyl)', 'can', 400.00, 300.00),
    (44, 'Hand Wash (Refill)', 'packet', 200.00, 150.00),
    (45, 'Toilet Paper (Rolls)', 'pack', 350.00, 280.00),
    (46, 'Paper Napkins', 'packet', 80.00, 50.00),
    (47, 'Aluminium Foil', 'roll', 450.00, 350.00),
    (48, 'Cling Wrap', 'roll', 300.00, 220.00),
    (49, 'Garbage Bags (Large)', 'roll', 250.00, 180.00),
    (50, 'Broom (Soft)', 'piece', 180.00, 120.00),
    (51, 'Mop (Cotton)', 'piece', 350.00, 250.00),
    (52, 'Cabbage (Local)', 'kg', 30.00, 15.00),
    (53, 'Spinach (Saag)', 'bunch', 25.00, 10.00),
    (54, 'Mushrooms (Button)', 'packet', 180.00, 140.00),
    (55, 'Cucumber (Local)', 'kg', 45.00, 30.00),
    (56, 'Lemon (Nibhu)', 'piece', 10.00, 5.00),
    (57, 'Green Chili (Fresh)', 'kg', 120.00, 80.00),
    (58, 'Coriander Leaves', 'bunch', 20.00, 5.00),
    (59, 'Mint Leaves (Pudina)', 'bunch', 30.00, 10.00),
    (60, 'Pumpkin (Pharsi)', 'kg', 40.00, 20.00)";
    $pdo->exec($sql_products);
    echo "Inserted Products.\n";

    // 5. Insert Tenders
    $sql_tenders = "INSERT INTO tenders (id, title, client_id, opening_date, closing_date, status) VALUES
    (1, 'Q1 Bulk Rice Supply - Nepal Army', 1, '2024-01-01', '2024-03-31', 'Won'),
    (2, 'Organic Veg Supply - Yak & Yeti', 2, '2024-02-01', '2024-12-31', 'Lost'),
    (3, 'Emergency Relief Packs - WFP', 5, '2024-03-01', '2024-04-01', 'Pending'),
    (4, 'Hospital Canteen Annual Supply', 3, '2024-01-01', '2024-12-31', 'Won')";
    $pdo->exec($sql_tenders);
    echo "Inserted Tenders.\n";

    // Insert Tender Items
    $pdo->exec("INSERT INTO tender_items (tender_id, product_id, supplier_id, supplier_cost, margin_percent, margin_amount, final_bid_price) VALUES 
        (1, 1, 4, 1850.00, 13.51, 250.00, 2100.00)");

    $pdo->exec("INSERT INTO tender_items (tender_id, product_id, supplier_id, supplier_cost, margin_percent, margin_amount, final_bid_price) VALUES 
        (4, 9, 1, 280.00, 25.00, 70.00, 350.00)");

    // 6. Insert Supply Entries
    $sql_supplies = "INSERT INTO supplies (id, supply_date, firm_id, product_id, quantity, cost_price, rate, amount, created_by) VALUES
    (1, '2026-02-01', 3, 9, 50, 200.00, 350.00, 17500.00, 1),
    (2, '2026-02-02', 1, 5, 2000, 38.00, 42.00, 84000.00, 2),
    (3, '2026-02-02', 1, 6, 1500, 60.00, 65.00, 97500.00, 2),
    (4, '2026-02-03', 4, 5, 500, 40.00, 38.00, 19000.00, 2),
    (5, '2026-02-04', 3, 3, 100, 220.00, 250.00, 25000.00, 1),
    (6, '2026-02-05', 1, 1, 50, 1850.00, 2100.00, 105000.00, 2)";

    $pdo->exec("INSERT INTO users (id, username, password, role, full_name) VALUES (1, 'admin', 'admin', 'admin', 'Admin User'), (2, 'staff', 'staff', 'staff', 'Staff User') ON DUPLICATE KEY UPDATE id=id");

    $pdo->exec($sql_supplies);
    echo "Inserted Supplies.\n";

    // 7. Insert Activity Logs
    $sql_logs = "INSERT INTO activity_logs (id, user_id, action_type, target_entity, details, created_at) VALUES
    (1, 2, 'LOGIN', 'System', 'User logged in', '2026-02-01 08:30:00'),
    (2, 1, 'UPDATE', 'Tender', 'Updated Tender Status #2 to Lost', '2026-02-01 09:15:00'),
    (3, 2, 'CREATE', 'Supply', 'Added supply #2 (2000kg Potato)', '2026-02-02 10:00:00'),
    (4, NULL, 'LOGIN_FAILED', 'System', 'Incorrect password attempt', '2026-02-03 08:00:00'),
    (5, 1, 'DELETE', 'Supplier', 'Removed old supplier record', '2026-02-04 14:00:00')";
    $pdo->exec($sql_logs);
    echo "Inserted Activity Logs.\n";

    echo "Seeding Completed Successfully.\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage() . "\n");
}
?>