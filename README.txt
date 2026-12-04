FARMLINK: IMAGE PROCESSING AND AI-POWERED SABA MARKETPLACE

STACK: PHP 8+, MySQL/MariaDB, HTML, CSS.

INSTALLATION (XAMPP):
1. Extract this folder to C:\xampp\htdocs\FarmLink_Prototype_System
2. Start Apache and MySQL.
3. Open http://localhost/phpmyadmin and import database.sql.
4. Check config/database.php (default XAMPP root user, blank password).
5. Open http://localhost/FarmLink_Prototype_System/
6. Register as Farmer or Buyer. To create an admin, run:
   UPDATE users SET role='admin' WHERE email='your-email@example.com';

CONCEPT-BASED MODULES:
- Farmer Saba Banana Inventory: add/edit available Saba banana batches, quantities, units, and prices.
- Buyer Marketplace: browse Saba banana batches and add to cart / submit reservations.
- Reservations: buyer request, farmer approve/reject, notifications to the other party.
- Surplus Board: farmers post excess/unsold batches; buyer accounts receive in-app notifications.
- Orders and Reports: existing order/checkout workflow and reports.
- Maturity Scan: upload and store Saba banana photos; scan history and farmer correction workflow.
- Farmer Dashboard: stock, pending reservations, active surplus, completed orders, reservation table, inventory, surplus table, and maturity estimate table.

IMPORTANT AI STATUS:
The concept document proposes image-quality checking, resizing, noise reduction, color normalization, background segmentation, CNN multi-banana detection, and Unripe/Semi-ripe/Ripe classification. This PHP/MySQL package stores uploaded photos and scan records, but does NOT contain a trained CNN, labeled dataset, image preprocessing pipeline, or model inference API. It deliberately shows Pending Model rather than fabricating AI predictions. Connect a separately trained model/service to maturity_scans and maturity_detections to activate automatic estimates and confidence values. Model output is advisory and must be reviewable by farmers.

DATABASE TABLES:
users, products, orders, order_items, reservations, surplus_listings, notifications, maturity_scans, maturity_detections.

SECURITY NOTES:
Use HTTPS in deployment, set a strong database password, restrict upload size/type, validate model outputs, and add CSRF protection before public production use.
