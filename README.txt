CAR RENTAL HYBRID — XAMPP
Copy the car_rental_hybrid folder into XAMPP htdocs (macOS: /Applications/XAMPP/xamppfiles/htdocs).
Start Apache and MySQL, import database.sql once in phpMyAdmin, then open http://localhost/car_rental_hybrid/.
Database: car_rental_hybrid. Existing databases are not modified. If reinstalling, back up the hybrid database first; the SQL is intended for a fresh database.
Customer: demo1@example.com / demo12345. Staff: admin / demo-admin-2026.
Bootstrap and Bootstrap Icons load from CDN; internet needed for full styling. No custom JavaScript.
Rental dates are half-open: return date is not a reserved day. Rented cars are blocked until returned, even for future dates. Payments use actual rental days, minimum one day. Receipts are printable HTML.
TEST ON XAMPP (not yet integration-tested):
1. Search with negative price/year, past dates, reversed dates; expect rejection. Try valid dates and filters.
2. Search today to tomorrow: car 10 rented and car 11 out of service must not appear; car 5 already booked must not appear.
3. Reserve car 7 today to tomorrow, review and confirm. Log in as demo2 and attempt same dates; expect rejection. Cancel as owner and retry; expect success.
4. Staff: pick up a valid reservation, reject duplicate pickup, return, record payment, reject duplicate payment. Verify receipt as owner; other customers must not access it.
5. Register and edit a car; verify prefilled fields, reject negative price and duplicate plate. Update status and check historical report.
6. Generate all four reports; compare payment total and reservation details against database tables.
7. Test simultaneous reservations from two browser sessions; only one overlapping booking should succeed.
PHP syntax and seven standalone validation cases passed in development. MySQL integration and browser rendering remain unverified.
