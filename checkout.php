<?php
// checkout.php - checkout page: delivery details, payment method, live order summary (AJAX).
require_once __DIR__ . '/member_guard.php';
require_once __DIR__ . '/checkout_layout.php';

$user = require_member($pdo, 'checkout.php');

$flashError = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);

page_head('Checkout');
?>
<h1>Checkout</h1>
<?php if ($flashError): ?><div class="alert err" role="alert"><?= e($flashError) ?></div><?php endif; ?>

<form id="checkout-form" method="POST" action="place_order.php" novalidate>
  <?php csrf_field(); ?>
  <input type="hidden" name="cart_json" id="cart_json" value="[]">
  <div class="ck-grid">
    <div>
      <section class="card">
        <h2>Delivery details</h2>
        <label for="delivery_name">Full name</label>
        <input id="delivery_name" name="delivery_name" maxlength="100" value="<?= e($user['full_name']) ?>">
        <div class="field-err" id="err-delivery_name"></div>

        <label for="delivery_contact">Contact number</label>
        <input id="delivery_contact" name="delivery_contact" maxlength="13" placeholder="0128765432" value="<?= e($user['contact_number']) ?>">
        <div class="field-err" id="err-delivery_contact"></div>

        <label for="delivery_address">Delivery address (include postcode and city)</label>
        <textarea id="delivery_address" name="delivery_address" rows="3" maxlength="200"><?= e($user['delivery_address']) ?></textarea>
        <div class="field-err" id="err-delivery_address"></div>
      </section>

      <section class="card">
        <h2>Payment (demo)</h2>
        <label class="pay-opt"><input type="radio" name="payment_method" value="demo_card" checked> Credit / debit card</label>
        <label class="pay-opt"><input type="radio" name="payment_method" value="online_banking"> Online banking</label>
        <label class="pay-opt"><input type="radio" name="payment_method" value="cash_on_delivery"> Cash on delivery (orders up to RM500)</label>

        <div id="box-demo_card">
          <label for="card_number">Card number</label>
          <input id="card_number" name="card_number" inputmode="numeric" autocomplete="off" placeholder="4242 4242 4242 4242">
          <div class="field-err" id="err-card_number"></div>
          <div class="row2">
            <div><label for="card_expiry">Expiry (MM/YY)</label><input id="card_expiry" name="card_expiry" placeholder="08/28" autocomplete="off"><div class="field-err" id="err-card_expiry"></div></div>
            <div><label for="card_cvv">CVV</label><input id="card_cvv" name="card_cvv" inputmode="numeric" maxlength="3" autocomplete="off"><div class="field-err" id="err-card_cvv"></div></div>
          </div>
          <p class="muted">Demo only: use 4242 4242 4242 4242 to pay. 4000 0000 0000 0002 is always declined. Card details are never stored.</p>
        </div>
        <div id="box-online_banking" hidden>
          <label for="bank">Choose bank</label>
          <select id="bank" name="bank">
            <option value="">Select a bank</option><option>Maybank2u</option><option>CIMB Clicks</option>
            <option>Public Bank</option><option>RHB Now</option><option>Bank Islam</option>
          </select>
          <div class="field-err" id="err-bank"></div>
        </div>
        <div id="box-cash_on_delivery" hidden><p class="muted">Pay the courier when your order arrives. The order stays "Pending Payment" until the admin confirms it.</p></div>
      </section>
    </div>

    <aside>
      <section class="card" aria-live="polite">
        <h2>Order summary</h2>
        <div id="summary-msg" class="muted">Loading your bag…</div>
        <table id="summary-table" hidden>
          <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
          <tbody id="summary-body"></tbody>
        </table>
        <table class="totals" id="totals" hidden>
          <tr><td>Subtotal</td><td class="num" id="t-sub"></td></tr>
          <tr><td>Delivery <span class="muted">(free over RM250)</span></td><td class="num" id="t-del"></td></tr>
          <tr class="grand"><td>Total</td><td class="num" id="t-total"></td></tr>
        </table>
        <div id="summary-problems" class="alert err" hidden role="alert"></div>
        <button class="btn" id="pay-btn" type="submit" disabled style="width:100%;margin-top:1rem">Place order</button>
        <p class="muted"><a href="index.html">← Back to shop</a></p>
      </section>
    </aside>
  </div>
</form>

<script>
(function () {
  'use strict';
  var CSRF = <?= json_encode($_SESSION['csrf_token']) ?>;
  var form = document.getElementById('checkout-form');
  var payBtn = document.getElementById('pay-btn');
  var cart = [];
  try { cart = JSON.parse(localStorage.getItem('BorneoKraf-cart') || '[]'); } catch (e) { cart = []; }
  document.getElementById('cart_json').value = JSON.stringify(cart);

  function rm(cents) { return 'RM' + (cents / 100).toFixed(2); }
  function cell(tr, text, cls) { var td = document.createElement('td'); td.textContent = text; if (cls) td.className = cls; tr.appendChild(td); }

  // --- AJAX: ask the server to price the bag (prices/stock always come from the database) ---
  fetch('api/checkout_preview.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
    body: JSON.stringify({ items: cart })
  }).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; }); })
    .then(function (data) {
      var msg = document.getElementById('summary-msg');
      if (!data.ok) {
        msg.textContent = data.message || 'Could not load your bag.';
        if (!cart.length) msg.innerHTML = 'Your bag is empty. <a href="index.html">Go shopping</a>.';
        return;
      }
      msg.hidden = true;
      var body = document.getElementById('summary-body');
      data.lines.forEach(function (l) {
        var tr = document.createElement('tr');
        cell(tr, l.name); cell(tr, String(l.qty), 'num'); cell(tr, rm(l.line_cents), 'num');
        body.appendChild(tr);
      });
      document.getElementById('summary-table').hidden = false;
      document.getElementById('totals').hidden = false;
      document.getElementById('t-sub').textContent = rm(data.subtotal_cents);
      document.getElementById('t-del').textContent = data.delivery_cents ? rm(data.delivery_cents) : 'Free';
      document.getElementById('t-total').textContent = rm(data.total_cents);
      if (data.problems.length) {
        var box = document.getElementById('summary-problems');
        box.textContent = data.problems.join(' ') + ' Please update your bag.';
        box.hidden = false;
      } else if (data.lines.length) {
        payBtn.disabled = false;
      }
    }).catch(function () {
      document.getElementById('summary-msg').textContent = 'Could not reach the server. Please try again.';
    });

  // --- payment method boxes ---
  function showBox() {
    var m = form.querySelector('input[name="payment_method"]:checked').value;
    ['demo_card', 'online_banking', 'cash_on_delivery'].forEach(function (k) {
      document.getElementById('box-' + k).hidden = (k !== m);
    });
  }
  form.querySelectorAll('input[name="payment_method"]').forEach(function (r) { r.addEventListener('change', showBox); });

  // --- client-side validation (the server checks everything again) ---
  function luhn(d) { var s = 0, alt = false; for (var i = d.length - 1; i >= 0; i--) { var n = +d[i]; if (alt) { n *= 2; if (n > 9) n -= 9; } s += n; alt = !alt; } return s % 10 === 0; }
  function setErr(id, m) { document.getElementById('err-' + id).textContent = m || ''; return !m; }

  form.addEventListener('submit', function (ev) {
    var ok = true;
    var name = form.delivery_name.value.trim();
    ok = setErr('delivery_name', /^[\p{L} .@\/'-]{3,100}$/u.test(name) ? '' : 'Name must be 3–100 characters: letters, spaces and \' - . @ / only.') && ok;
    var contact = form.delivery_contact.value.replace(/[\s-]/g, '');
    ok = setErr('delivery_contact', /^(?:0|\+60)1\d{8,9}$/.test(contact) ? '' : 'Enter a Malaysian mobile number, e.g. 0128765432.') && ok;
    var addr = form.delivery_address.value.trim();
    ok = setErr('delivery_address', (addr.length >= 10 && addr.length <= 200 && /\b\d{5}\s+[A-Za-z]/.test(addr)) ? '' : 'Address must be 10–200 characters and include a 5-digit postcode followed by the city.') && ok;

    var m = form.querySelector('input[name="payment_method"]:checked').value;
    if (m === 'demo_card') {
      var pan = form.card_number.value.replace(/\D/g, '');
      ok = setErr('card_number', (pan.length === 16 && luhn(pan)) ? '' : 'Enter a valid 16-digit card number.') && ok;
      var ex = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(form.card_expiry.value.trim());
      var exOk = false;
      if (ex) { var end = new Date(2000 + (+ex[2]), +ex[1], 1); exOk = end > new Date(); }
      ok = setErr('card_expiry', exOk ? '' : 'Use MM/YY and a future date.') && ok;
      ok = setErr('card_cvv', /^\d{3}$/.test(form.card_cvv.value) ? '' : '3 digits.') && ok;
    } else if (m === 'online_banking') {
      ok = setErr('bank', form.bank.value ? '' : 'Please choose a bank.') && ok;
    }
    if (!ok) { ev.preventDefault(); return; }
    payBtn.disabled = true;               // stop double-clicks
    payBtn.textContent = 'Processing…';
  });
})();
</script>
<?php page_foot();
