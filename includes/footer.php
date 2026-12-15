<footer class="site-footer" id="contact">
  <div class="container footer-grid">

    <div class="footer-brand">
      <a class="brand brand-light" href="#home">
        <span class="brand-mark">K</span>
        <span>KWANDLOVU<small>RESTAURANT</small></span>
      </a>
      <p>Good food, warm moments and flavours worth coming back for.</p>
          
    </div>

    <div>
      <h4>Explore</h4>
      <a href="#home">Home</a>
      <a href="#menu">Our menu</a>
      <a href="#offers">Special offers</a>
      <a href="#about">Our story</a>
    </div>

    <div>
      <h4>Need help?</h4>
      <a href="pages/register.php">Create account</a>
      <a href="#contact">Contact us</a>
      <a href="#contact">Delivery information</a>
      <a href="#contact">FAQs</a>
    </div>

    <div>
      <h4>Get in touch</h4>
      <p>We'd love to hear from you.</p>
      <a href="tel:+27722021793">+27 72 202 1793</a>
      <a href="mailto:mthethelelin77@gmail.com">mthethelelin77@gmail.com</a>
      <p>South Africa</p>
    </div>

  </div>

  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> KwaNdlovu Restaurant. All rights reserved.</span>
    <span>Designed by Ma_Dural</span>
    <span>Fresh food. Good people. Great moments.</span>
  </div>
</footer>

<!-- Shopping Cart Overlay -->
<div class="cart-overlay" id="cartOverlay"></div>

<!-- Shopping Cart Drawer -->
<aside class="cart-drawer" id="cartDrawer" aria-label="Shopping cart">
  <div class="drawer-head">
    <div>
      <span class="eyebrow">YOUR SELECTION</span>
      <h2>My order</h2>
    </div>
    <button type="button" class="close-button" id="closeCart" aria-label="Close cart">×</button>
  </div>

  <div class="cart-items" id="cartItems">
    <p class="cart-empty">Your basket is waiting for something delicious.</p>
  </div>

  <div class="cart-footer">
    <div class="subtotal">
      <span>Subtotal</span>
      <strong id="cartSubtotal">R0.00</strong>
    </div>
    <button type="button" class="btn btn-primary btn-block" id="checkoutButton" disabled>
      Continue to checkout <span>→</span>
    </button>
    <small>Delivery fee, if applicable, is confirmed at checkout.</small>
  </div>
</aside>

<!-- Checkout Modal -->
<div class="checkout-modal" id="checkoutModal" role="dialog" aria-modal="true" aria-labelledby="checkoutTitle">
  <div class="checkout-box">

    <button type="button" class="close-button modal-close" id="closeCheckout" aria-label="Close checkout">×</button>

    <span class="eyebrow">ALMOST THERE</span>
    <h2 id="checkoutTitle">Complete your <em>order.</em></h2>

    <form id="checkoutForm">
      <label>
        Full name
        <input name="customer_name" type="text" required placeholder="Enter your full name">
      </label>

      <label>
        Phone number
        <input name="phone" type="tel" required placeholder="Enter your phone number">
      </label>

      <label>
        Email address
        <input name="email" type="email" placeholder="Enter your email address">
      </label>

      <input type="hidden" name="order_type" value="delivery">

      <label>
        Payment method
        <select name="payment_method" id="paymentMethod">
          <option value="cash">Cash on delivery</option>
          <option value="online">Pay online now (secure)</option>
        </select>
      </label>

      <div id="onlinePaymentNote" class="payment-information" style="display:none;">
        <strong>Secure payment</strong>
        <p>You will be redirected to our payment partner to complete your purchase before your order is confirmed.</p>
      </div>

      <label>
        Delivery address
        <textarea name="address" rows="2" placeholder="Enter your full delivery address" required></textarea>
      </label>

      <label>
        Notes for the kitchen
        <textarea name="notes" rows="2" placeholder="Any special instructions?"></textarea>
      </label>

      <div class="payment-information" id="cashPaymentNote">
        <strong>Payment: Cash on delivery</strong>
        <p>You will pay when your food is delivered.</p>
      </div>

      <p class="form-message" id="checkoutMessage" role="status" aria-live="polite"></p>

      <button type="submit" class="btn btn-primary btn-block">
        Place order <span>→</span>
      </button>
    </form>

  </div>
</div>

<script src="assets/js/app.js" defer></script>
</body>
</html>