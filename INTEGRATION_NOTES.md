# Member 6 – Checkout & Payment: integration notes

## New files (copy to the project root, keeping folders)
- checkout.php, place_order.php, receipt.php, order_history.php
- checkout_lib.php, member_guard.php, checkout_layout.php, mailer.php
- css/checkout.css
- api/checkout_preview.php   (the Fetch/AJAX endpoint)
- api/products.php           (STAND-IN: skip if Khairunnisa/Wayu already have one)

Needs a root-level `db.php` (login.php already requires it; the repo only shows admin/db.php – copy it to the root if missing).

## 3 small edits in other members' files (tell them!)

### 1. js/script.js – handleCheckoutClick()
The storefront is a static index.html, so isAuthenticatedSession() is always false and logged-in
members get sent to login. Let checkout.php do the login check instead.
Replace everything from `if (!isAuthenticatedSession()) {` to the end of the function with:

    window.location.href = CHECKOUT_PAGE_URL;   // checkout.php redirects public users to login

Also change the text `Demo storefront · checkout is not connected yet` in index.html to something like `Secure demo checkout`.

### 2. login.php – go back to checkout after login
In the form add (below csrf_field):
    <input type="hidden" name="redirect" value="<?= e($_GET['redirect'] ?? $_POST['redirect'] ?? '') ?>">
and replace `header('Location: index.html');` (member branch) with:
    $next = $_POST['redirect'] ?? '';
    header('Location: ' . (in_array($next, ['checkout.php', 'order_history.php'], true) ? $next : 'index.html'));

### 3. index.html – link to order history
Inside .header-actions add:
    <a class="header-note" href="order_history.php">My orders</a>

## Business rules added (server-side) – list them in the report
1. Quantity must be 1 up to available stock (re-checked at checkout, rows locked FOR UPDATE)
2. Max 10 units of one product per order
3. Max 20 different products per order
4. Only products with availability = 'available' can be bought
5. Delivery fee RM10, free when subtotal is over RM250 (calculated on the server)
6. Cash on delivery only for orders up to RM500
7. Only active Customer accounts (role 1) can check out; admin/staff are blocked
(Add the 2 rules the lecturer assigns on top.)

## Suggested test cases for Ben's report
| ID | Category | Test |
|----|----------|------|
| F3 | Functional | Public user clicks checkout -> redirected to login.php |
| F4 | Functional | Pay with 4242 4242 4242 4242 -> order "Confirmed", stock reduced, receipt shown, email file in mail_outbox/ |
| T1 | Transaction | Two browsers, product with stock 1: both pay -> one succeeds, the other gets "just sold out"; stock never below 0 |
| T2 | Transaction | Pay with 4000 0000 0000 0002 -> declined; no order row, no order_items, stock unchanged |
| B1 | Boundary | Quantity 11 of one product -> rejected; quantity = stock -> accepted; quantity stock+1 -> rejected |
| B2 | Boundary | COD with total above RM500 -> rejected |
| S1 | Security | Open receipt.php?order=<another member's id> -> "Receipt not found" |
| S2 | Security | POST place_order.php without csrf_token -> rejected |
| S3 | Security | Change price in the browser/devtools -> order still uses database price |
| E1 | Error | Stop MySQL / force an SQL error -> friendly message, no stack trace |
| E2 | Error | Admin changes stock to 0 while product is in the bag -> checkout blocked with a clear message |
