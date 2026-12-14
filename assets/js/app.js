const cart = new Map();
const cartDrawer = document.getElementById('cartDrawer');
const cartOverlay = document.getElementById('cartOverlay');
const cartItems = document.getElementById('cartItems');
const cartCount = document.getElementById('cartCount');
const cartSubtotal = document.getElementById('cartSubtotal');
const checkoutButton = document.getElementById('checkoutButton');
const checkoutModal = document.getElementById('checkoutModal');
const money = n => 'R' + Number(n).toFixed(2);

function openCart(){cartDrawer.classList.add('show');cartOverlay.classList.add('show')}
function closeCart(){cartDrawer.classList.remove('show');cartOverlay.classList.remove('show')}
document.getElementById('openCart').addEventListener('click',openCart);
document.getElementById('closeCart').addEventListener('click',closeCart);
cartOverlay.addEventListener('click',closeCart);
document.getElementById('mobileMenu').addEventListener('click',()=>document.getElementById('mainNav').classList.toggle('open'));
document.querySelectorAll('#mainNav a').forEach(a=>a.addEventListener('click',()=>document.getElementById('mainNav').classList.remove('open')));

function readProduct(button){
 const card=button.closest('.food-card');
 if(!card)return null;
 try{return JSON.parse(card.querySelector('.food-data').textContent)}catch(e){return null}
}
function addProduct(product){if(!product)return;const id=Number(product.id);if(cart.has(id))cart.get(id).qty++;else cart.set(id,{...product,qty:1});renderCart();openCart()}
document.querySelectorAll('[data-add]').forEach(button=>button.addEventListener('click',()=>addProduct(readProduct(button))));

function renderCart(){
 let count=0,total=0;cart.forEach(item=>{count+=item.qty;total+=item.qty*item.price});
 cartCount.textContent=count;cartSubtotal.textContent=money(total);checkoutButton.disabled=count===0;
 if(!count){cartItems.innerHTML='<p class="cart-empty">Your basket is waiting for something delicious.</p>';return}
 cartItems.innerHTML='';
 cart.forEach(item=>{
  const row=document.createElement('div');row.className='cart-row';
  row.innerHTML=`<img src="${escapeHtml(item.image)}" alt=""><div><h4>${escapeHtml(item.name)}</h4><p>${money(item.price)} each</p><div class="qty-control"><button data-qty="-1" data-id="${item.id}">−</button><span>${item.qty}</span><button data-qty="1" data-id="${item.id}">+</button></div></div><button class="remove-item" data-remove="${item.id}">Remove</button>`;
  cartItems.appendChild(row);
 });
 cartItems.querySelectorAll('[data-qty]').forEach(b=>b.addEventListener('click',()=>{const item=cart.get(Number(b.dataset.id));if(!item)return;item.qty+=Number(b.dataset.qty);if(item.qty<1)cart.delete(item.id);renderCart()}));
 cartItems.querySelectorAll('[data-remove]').forEach(b=>b.addEventListener('click',()=>{cart.delete(Number(b.dataset.remove));renderCart()}));
}
function escapeHtml(value){return String(value).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))}

document.querySelectorAll('.category-chip').forEach(button=>button.addEventListener('click',()=>{
 document.querySelectorAll('.category-chip').forEach(b=>b.classList.remove('active'));button.classList.add('active');
 const category=button.dataset.category;let shown=0;
 document.querySelectorAll('.food-card').forEach(card=>{const match=category==='All'||card.dataset.category===category;card.hidden=!match;if(match)shown++});
 document.getElementById('emptyState').hidden=shown!==0;
}));
const viewAllDishes=document.getElementById('viewAllDishes');
if(viewAllDishes){
 viewAllDishes.addEventListener('click',()=>{
  document.querySelectorAll('.category-chip').forEach((button,index)=>button.classList.toggle('active',index===0));
  document.querySelectorAll('.food-card').forEach(card=>{card.hidden=false});
  document.getElementById('emptyState').hidden=true;
 });
}
checkoutButton.addEventListener('click',()=>{closeCart();checkoutModal.classList.add('show')});
document.getElementById('closeCheckout').addEventListener('click',()=>checkoutModal.classList.remove('show'));
checkoutModal.addEventListener('click',e=>{if(e.target===checkoutModal)checkoutModal.classList.remove('show')});
const checkoutForm=document.getElementById('checkoutForm');
checkoutForm.addEventListener('submit',async e=>{
 e.preventDefault();
 const form=e.currentTarget;
 const message=document.getElementById('checkoutMessage');
 const submitButton=form.querySelector('button[type="submit"]');
 message.textContent='Submitting your order...';
 submitButton.disabled=true;
 const payload=Object.fromEntries(new FormData(form).entries());
 payload.items=Array.from(cart.values()).map(({id,qty})=>({id,qty}));
 try{
  const response=await fetch('api/place_order.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
  let data;
  try{data=await response.json()}catch(parseError){throw new Error('The server returned an invalid response. Check your PHP error log and database connection.')}
  if(!response.ok)throw new Error(data.message||'Could not place order.');
  message.textContent=`Thank you! Your order number is #${data.order_id}. Please pay cash on delivery. We will contact you shortly.`;
  cart.clear();renderCart();form.reset();
 }catch(error){message.textContent=error.message||'Unable to place your order. Please try again.'}
 finally{submitButton.disabled=false}
});
