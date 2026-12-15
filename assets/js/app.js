document.addEventListener('DOMContentLoaded', () => {
    const cart = new Map();

    const cartDrawer = document.getElementById('cartDrawer');
    const cartOverlay = document.getElementById('cartOverlay');
    const cartItems = document.getElementById('cartItems');
    const cartCount = document.getElementById('cartCount');
    const cartSubtotal = document.getElementById('cartSubtotal');
    const checkoutButton = document.getElementById('checkoutButton');
    const checkoutModal = document.getElementById('checkoutModal');
    const checkoutForm = document.getElementById('checkoutForm');
    const checkoutMessage = document.getElementById('checkoutMessage');
    const paymentMethodSelect = document.getElementById('paymentMethod');
    const onlinePaymentNote = document.getElementById('onlinePaymentNote');
    const cashPaymentNote = document.getElementById('cashPaymentNote');

    const money = n => 'R' + Number(n).toFixed(2);

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[c]));
    }

    function lockScroll(lock) {
        document.body.classList.toggle('modal-open', lock);
    }

    function saveCart() {
        try {
            localStorage.setItem('kwandlovu_cart', JSON.stringify([...cart.values()]));
        } catch (error) {
            console.warn('Could not save cart:', error);
        }
    }

    function loadCart() {
        try {
            const saved = JSON.parse(localStorage.getItem('kwandlovu_cart') || '[]');

            saved.forEach(item => {
                if (item.id && item.name && Number(item.price) >= 0) {
                    cart.set(Number(item.id), {
                        ...item,
                        id: Number(item.id),
                        price: Number(item.price),
                        qty: Math.max(1, Number(item.qty) || 1)
                    });
                }
            });
        } catch (error) {
            console.warn('Could not restore cart:', error);
        }
    }

    function openCart() {
        cartDrawer.classList.add('show');
        cartOverlay.classList.add('show');
    }

    function closeCart() {
        cartDrawer.classList.remove('show');
        cartOverlay.classList.remove('show');
    }

    function readProduct(button) {
        const card = button.closest('.food-card');
        if (!card) return null;
        const data = card.querySelector('.food-data');
        if (!data) return null;
        try {
            return JSON.parse(data.textContent);
        } catch (error) {
            console.error('Invalid food information:', error);
            return null;
        }
    }

    function addProduct(product) {
        if (!product) return;
        const id = Number(product.id);
        if (!id || !product.name || !Number.isFinite(Number(product.price))) {
            console.error('Invalid product information:', product);
            return;
        }

        if (cart.has(id)) {
            cart.get(id).qty++;
        } else {
            cart.set(id, {
                ...product,
                id,
                price: Number(product.price),
                qty: 1
            });
        }

        renderCart();
        openCart();
    }

    function renderCart() {
        let count = 0;
        let total = 0;

        cart.forEach(item => {
            count += item.qty;
            total += item.qty * item.price;
        });

        cartCount.textContent = count;
        cartSubtotal.textContent = money(total);
        checkoutButton.disabled = count === 0;

        if (count === 0) {
            cartItems.innerHTML =
                '<p class="cart-empty">Your basket is waiting for something delicious.</p>';
            saveCart();
            return;
        }

        cartItems.innerHTML = '';

        cart.forEach(item => {
            const row = document.createElement('div');
            row.className = 'cart-row';

            row.innerHTML = `
                <img src="${escapeHtml(item.image || '')}" alt="">
                <div>
                    <h4>${escapeHtml(item.name)}</h4>
                    <p>${money(item.price)} each</p>

                    <div class="qty-control">
                        <button type="button" data-qty="-1" data-id="${item.id}">−</button>
                        <span>${item.qty}</span>
                        <button type="button" data-qty="1" data-id="${item.id}">+</button>
                    </div>
                </div>

                <button type="button" class="remove-item" data-remove="${item.id}">
                    Remove
                </button>
            `;

            cartItems.appendChild(row);
        });

        saveCart();
    }

    // Open and close cart
    const openCartBtn = document.getElementById('openCart');
    if (openCartBtn) openCartBtn.addEventListener('click', openCart);
    const closeCartBtn = document.getElementById('closeCart');
    if (closeCartBtn) closeCartBtn.addEventListener('click', closeCart);
    if (cartOverlay) cartOverlay.addEventListener('click', closeCart);

    // Mobile navigation
    const mobileMenuBtn = document.getElementById('mobileMenu');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => {
            document.getElementById('mainNav').classList.toggle('open');
        });
    }

    document.querySelectorAll('#mainNav a').forEach(link => {
        link.addEventListener('click', () => {
            document.getElementById('mainNav').classList.remove('open');
        });
    });

    // Add food to cart
    document.querySelectorAll('[data-add]').forEach(button => {
        button.addEventListener('click', () => {
            addProduct(readProduct(button));
        });
    });

    // Cart quantity and remove buttons
    cartItems.addEventListener('click', event => {
        const quantityButton = event.target.closest('[data-qty]');
        const removeButton = event.target.closest('[data-remove]');

        if (quantityButton) {
            const id = Number(quantityButton.dataset.id);
            const item = cart.get(id);
            if (!item) return;

            item.qty += Number(quantityButton.dataset.qty);
            if (item.qty <= 0) {
                cart.delete(id);
            }

            renderCart();
        }

        if (removeButton) {
            cart.delete(Number(removeButton.dataset.remove));
            renderCart();
        }
    });

    // Category filtering
    document.querySelectorAll('.category-chip').forEach(button => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.category-chip').forEach(b => {
                b.classList.remove('active');
            });

            button.classList.add('active');

            const category = button.dataset.category;
            let shown = 0;

            document.querySelectorAll('.food-card').forEach(card => {
                const match = category === 'All' ||
                    card.dataset.category === category;
                card.hidden = !match;
                if (match) shown++;
            });

            const emptyState = document.getElementById('emptyState');
            if (emptyState) emptyState.hidden = shown !== 0;
        });
    });

    // View all dishes
    const viewAllDishes = document.getElementById('viewAllDishes');
    if (viewAllDishes) {
        viewAllDishes.addEventListener('click', () => {
            document.querySelectorAll('.category-chip').forEach((button, index) => {
                button.classList.toggle('active', index === 0);
            });

            document.querySelectorAll('.food-card').forEach(card => {
                card.hidden = false;
            });

            const emptyState = document.getElementById('emptyState');
            if (emptyState) emptyState.hidden = true;
        });
    }

    // Payment method toggle
    function updatePaymentUI() {
        if (!paymentMethodSelect) return;
        const isOnline = paymentMethodSelect.value === 'online';
        if (onlinePaymentNote) onlinePaymentNote.style.display = isOnline ? 'block' : 'none';
        if (cashPaymentNote) cashPaymentNote.style.display = isOnline ? 'none' : 'block';

        const submitButton = checkoutForm.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.innerHTML = isOnline
                ? 'Pay now &amp; place order <span>→</span>'
                : 'Place order <span>→</span>';
        }
    }

    if (paymentMethodSelect) {
        paymentMethodSelect.addEventListener('change', updatePaymentUI);
        updatePaymentUI();
    }

    // Checkout
    checkoutButton.addEventListener('click', () => {
        closeCart();
        checkoutModal.classList.add('show');
        lockScroll(true);
    });

    document.getElementById('closeCheckout').addEventListener('click', () => {
        checkoutModal.classList.remove('show');
        lockScroll(false);
    });

    checkoutModal.addEventListener('click', event => {
        if (event.target === checkoutModal) {
            checkoutModal.classList.remove('show');
            lockScroll(false);
        }
    });

    // Submit order
    checkoutForm.addEventListener('submit', async event => {
        event.preventDefault();

        if (cart.size === 0) {
            checkoutMessage.textContent = 'Your cart is empty.';
            return;
        }

        const submitButton = checkoutForm.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        checkoutMessage.textContent = 'Submitting your order...';

        const payload = Object.fromEntries(new FormData(checkoutForm).entries());
        payload.items = Array.from(cart.values()).map(item => ({
            id: item.id,
            qty: item.qty
        }));

        try {
            const response = await fetch('api/place_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            let data;
            try {
                data = await response.json();
            } catch (parseError) {
                throw new Error('The server returned an invalid response. Check your PHP error log and database connection.');
            }

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Could not place your order.');
            }

            // Online payment redirect
            if (data.payment_method === 'online' && data.redirect_url) {
                checkoutMessage.textContent = data.message || 'Redirecting to secure payment...';
                cart.clear();
                renderCart();
                window.location.href = data.redirect_url;
                return;
            }

            // Cash on delivery success
            checkoutMessage.textContent =
                `Thank you! Your order number is #${data.order_id}. Please pay cash on delivery.`;

            cart.clear();
            renderCart();
            checkoutForm.reset();
            if (paymentMethodSelect) updatePaymentUI();

        } catch (error) {
            console.error('Order submission error:', error);
            checkoutMessage.textContent =
                error.message || 'Unable to place your order. Please try again.';
        } finally {
            submitButton.disabled = false;
        }
    });

    // Restore saved cart
    loadCart();
    renderCart();
});