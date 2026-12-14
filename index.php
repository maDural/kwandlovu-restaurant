<?php
require_once __DIR__ . '/config/database.php';
$pageTitle = 'KwaNdlovu Restaurant | Fresh food, delivered with love';
$categories = ['All', 'Burgers', 'Pizza', 'Chicken', 'Traditional', 'Desserts', 'Drinks'];
$menu = [
 ['id'=>1,'name'=>'KwaNdlovu Classic Burger','category'=>'Burgers','description'=>'Juicy beef patty, lettuce, tomato and our signature house sauce.','price'=>89.00,'image'=>'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=900&q=85'],
 ['id'=>2,'name'=>'Double Cheese Burger','category'=>'Burgers','description'=>'Two flame-grilled beef patties layered with melted cheddar.','price'=>119.00,'image'=>'https://images.unsplash.com/photo-1553979459-d2229ba7433a?auto=format&fit=crop&w=900&q=85'],
 ['id'=>3,'name'=>'Crispy Chicken Burger','category'=>'Burgers','description'=>'Crunchy chicken fillet with slaw and creamy mayo.','price'=>85.00,'image'=>'https://images.unsplash.com/photo-1606755962773-d324e0a13086?auto=format&fit=crop&w=900&q=85'],
 ['id'=>4,'name'=>'BBQ Bacon Burger','category'=>'Burgers','description'=>'Beef patty, smoky BBQ sauce, bacon and cheddar.','price'=>115.00,'image'=>'https://images.unsplash.com/photo-1561758033-d89a9ad46330?auto=format&fit=crop&w=900&q=85'],
 ['id'=>5,'name'=>'Mushroom Swiss Burger','category'=>'Burgers','description'=>'Beef patty topped with sautéed mushrooms and Swiss cheese.','price'=>109.00,'image'=>'https://images.unsplash.com/photo-1550547660-d9450f859349?auto=format&fit=crop&w=900&q=85'],
 ['id'=>6,'name'=>'Spicy Jalapeño Burger','category'=>'Burgers','description'=>'A bold beef burger with jalapeños and spicy sauce.','price'=>99.00,'image'=>'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=900&q=85'],
 ['id'=>7,'name'=>'Classic Veggie Burger','category'=>'Burgers','description'=>'A hearty veggie patty with fresh greens and avocado.','price'=>82.00,'image'=>'https://images.unsplash.com/photo-1553979459-d2229ba7433a?auto=format&fit=crop&w=900&q=85'],
 ['id'=>8,'name'=>'Chicken & Cheese Burger','category'=>'Burgers','description'=>'Grilled chicken, melted cheese, lettuce and tomato.','price'=>95.00,'image'=>'https://images.unsplash.com/photo-1606755962773-d324e0a13086?auto=format&fit=crop&w=900&q=85'],
 ['id'=>9,'name'=>'The Big Ndlovu Burger','category'=>'Burgers','description'=>'A generous double patty burger with all the toppings.','price'=>139.00,'image'=>'https://images.unsplash.com/photo-1561758033-d89a9ad46330?auto=format&fit=crop&w=900&q=85'],
 ['id'=>10,'name'=>'Mini Slider Trio','category'=>'Burgers','description'=>'Three bite-sized beef sliders with our house dressing.','price'=>92.00,'image'=>'https://images.unsplash.com/photo-1550547660-d9450f859349?auto=format&fit=crop&w=900&q=85'],
 ['id'=>11,'name'=>'Margherita Pizza','category'=>'Pizza','description'=>'Classic tomato base, mozzarella and fresh basil.','price'=>99.00,'image'=>'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=900&q=85'],
 ['id'=>12,'name'=>'Chicken Supreme Pizza','category'=>'Pizza','description'=>'Chicken, peppers, onions, mushrooms and mozzarella.','price'=>139.00,'image'=>'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&fit=crop&w=900&q=85'],
 ['id'=>13,'name'=>'BBQ Chicken Pizza','category'=>'Pizza','description'=>'Smoky BBQ chicken with red onion and cheese.','price'=>139.00,'image'=>'https://images.unsplash.com/photo-1604382355076-af4b0eb60143?auto=format&fit=crop&w=900&q=85'],
 ['id'=>14,'name'=>'Four Cheese Pizza','category'=>'Pizza','description'=>'Mozzarella, cheddar, feta and blue cheese.','price'=>145.00,'image'=>'https://images.unsplash.com/photo-1571407970349-bc81e7e96d47?auto=format&fit=crop&w=900&q=85'],
 ['id'=>15,'name'=>'Hawaiian Pizza','category'=>'Pizza','description'=>'Ham, pineapple and melted mozzarella.','price'=>125.00,'image'=>'https://images.unsplash.com/photo-1593560708920-61dd98c46a4e?auto=format&fit=crop&w=900&q=85'],
 ['id'=>16,'name'=>'Meaty Feast Pizza','category'=>'Pizza','description'=>'Beef, chicken, sausage and extra cheese.','price'=>159.00,'image'=>'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=900&q=85'],
 ['id'=>17,'name'=>'Veggie Delight Pizza','category'=>'Pizza','description'=>'Mushrooms, peppers, olives, onion and sweetcorn.','price'=>119.00,'image'=>'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&fit=crop&w=900&q=85'],
 ['id'=>18,'name'=>'Peri-Peri Chicken Pizza','category'=>'Pizza','description'=>'Spicy peri-peri chicken, peppers and creamy drizzle.','price'=>145.00,'image'=>'https://images.unsplash.com/photo-1604382355076-af4b0eb60143?auto=format&fit=crop&w=900&q=85'],
 ['id'=>19,'name'=>'Beef & Mushroom Pizza','category'=>'Pizza','description'=>'Seasoned beef, mushrooms and mozzarella.','price'=>139.00,'image'=>'https://images.unsplash.com/photo-1571407970349-bc81e7e96d47?auto=format&fit=crop&w=900&q=85'],
 ['id'=>20,'name'=>'Ndlovu House Special Pizza','category'=>'Pizza','description'=>'A house favourite loaded with chicken, beef and vegetables.','price'=>169.00,'image'=>'https://images.unsplash.com/photo-1593560708920-61dd98c46a4e?auto=format&fit=crop&w=900&q=85'],
 ['id'=>21,'name'=>'Crispy Chicken Meal','category'=>'Chicken','description'=>'Golden fried chicken served with seasoned fries.','price'=>99.00,'image'=>'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=900&q=85'],
 ['id'=>22,'name'=>'Peri-Peri Quarter Chicken','category'=>'Chicken','description'=>'Flame-grilled quarter chicken with peri-peri glaze.','price'=>95.00,'image'=>'https://images.unsplash.com/photo-1532550907401-a500c9a57435?auto=format&fit=crop&w=900&q=85'],
 ['id'=>23,'name'=>'Chicken Wings (6)','category'=>'Chicken','description'=>'Six sticky, flavour-packed wings in your choice of sauce.','price'=>79.00,'image'=>'https://images.unsplash.com/photo-1527477396000-e27163b481c2?auto=format&fit=crop&w=900&q=85'],
 ['id'=>24,'name'=>'Grilled Chicken Breast','category'=>'Chicken','description'=>'Tender grilled chicken breast with a side salad.','price'=>105.00,'image'=>'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=900&q=85'],
 ['id'=>25,'name'=>'Chicken Strips & Chips','category'=>'Chicken','description'=>'Crispy chicken strips served with golden chips.','price'=>85.00,'image'=>'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=900&q=85'],
 ['id'=>26,'name'=>'Full Chicken Platter','category'=>'Chicken','description'=>'A whole flame-grilled chicken made for sharing.','price'=>229.00,'image'=>'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=900&q=85'],
 ['id'=>27,'name'=>'Chicken Livers & Rolls','category'=>'Chicken','description'=>'Spicy creamy chicken livers served with fresh rolls.','price'=>75.00,'image'=>'https://images.unsplash.com/photo-1532550907401-a500c9a57435?auto=format&fit=crop&w=900&q=85'],
 ['id'=>28,'name'=>'Hot & Spicy Drumsticks','category'=>'Chicken','description'=>'Five spicy, crispy drumsticks with dipping sauce.','price'=>89.00,'image'=>'https://images.unsplash.com/photo-1527477396000-e27163b481c2?auto=format&fit=crop&w=900&q=85'],
 ['id'=>29,'name'=>'Chicken Schnitzel','category'=>'Chicken','description'=>'Golden crumbed chicken with a creamy sauce.','price'=>115.00,'image'=>'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=900&q=85'],
 ['id'=>30,'name'=>'Ndlovu Chicken Combo','category'=>'Chicken','description'=>'Chicken pieces, chips and a refreshing drink.','price'=>125.00,'image'=>'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=900&q=85'],
 ['id'=>31,'name'=>'Sunday Beef & Pap','category'=>'Traditional','description'=>'Slow-cooked beef stew with pap and seasonal vegetables.','price'=>105.00,'image'=>'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=900&q=85'],
 ['id'=>32,'name'=>'Mogodu & Pap','category'=>'Traditional','description'=>'Traditional slow-cooked tripe served with pap.','price'=>95.00,'image'=>'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=900&q=85'],
 ['id'=>33,'name'=>'Ujeqe & Beef Stew','category'=>'Traditional','description'=>'Steamed bread served with rich, tender beef stew.','price'=>99.00,'image'=>'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=900&q=85'],
 ['id'=>34,'name'=>'Chicken Feet & Pap','category'=>'Traditional','description'=>'Tender, flavourful chicken feet served with pap.','price'=>65.00,'image'=>'https://images.unsplash.com/photo-1558030006-450675393462?auto=format&fit=crop&w=900&q=85'],
 ['id'=>35,'name'=>'Isigwamba','category'=>'Traditional','description'=>'Traditional leafy greens prepared with a homestyle touch.','price'=>59.00,'image'=>'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=85'],
 ['id'=>36,'name'=>'Grilled Beef & Samp','category'=>'Traditional','description'=>'Grilled beef served with creamy samp and vegetables.','price'=>115.00,'image'=>'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=900&q=85'],
 ['id'=>37,'name'=>'Umngqusho','category'=>'Traditional','description'=>'Slow-cooked samp and beans, full of comforting flavour.','price'=>69.00,'image'=>'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=900&q=85'],
 ['id'=>38,'name'=>'Beef Stew & Rice','category'=>'Traditional','description'=>'Tender beef stew served with fluffy rice.','price'=>99.00,'image'=>'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=900&q=85'],
 ['id'=>39,'name'=>'Traditional Combo Plate','category'=>'Traditional','description'=>'Pap, seasonal vegetables, beef stew and chakalaka.','price'=>125.00,'image'=>'https://images.unsplash.com/photo-1558030006-450675393462?auto=format&fit=crop&w=900&q=85'],
 ['id'=>40,'name'=>'Grilled Boerewors & Pap','category'=>'Traditional','description'=>'Juicy grilled boerewors with pap and tomato relish.','price'=>89.00,'image'=>'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=85'],
 ['id'=>41,'name'=>'Chocolate Indulgence','category'=>'Desserts','description'=>'Rich chocolate cake finished with silky chocolate drizzle.','price'=>55.00,'image'=>'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=900&q=85'],
 ['id'=>42,'name'=>'New York Cheesecake','category'=>'Desserts','description'=>'Creamy baked cheesecake on a buttery biscuit base.','price'=>59.00,'image'=>'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=900&q=85'],
 ['id'=>43,'name'=>'Malva Pudding','category'=>'Desserts','description'=>'Warm South African malva pudding with custard.','price'=>49.00,'image'=>'https://images.unsplash.com/photo-1586985289688-ca3cf47d3e6e?auto=format&fit=crop&w=900&q=85'],
 ['id'=>44,'name'=>'Chocolate Brownie','category'=>'Desserts','description'=>'Fudgy chocolate brownie served with a sweet finish.','price'=>42.00,'image'=>'https://images.unsplash.com/photo-1562376552-0d160a2f238d?auto=format&fit=crop&w=900&q=85'],
 ['id'=>45,'name'=>'Caramel Pudding','category'=>'Desserts','description'=>'Smooth caramel pudding with a golden sauce.','price'=>45.00,'image'=>'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=900&q=85'],
 ['id'=>46,'name'=>'Vanilla Ice Cream','category'=>'Desserts','description'=>'Three scoops of creamy vanilla ice cream.','price'=>39.00,'image'=>'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=900&q=85'],
 ['id'=>47,'name'=>'Oreo Milk Tart','category'=>'Desserts','description'=>'Creamy milk tart with a chocolate biscuit crumb.','price'=>49.00,'image'=>'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=900&q=85'],
 ['id'=>48,'name'=>'Red Velvet Cake','category'=>'Desserts','description'=>'Soft red velvet sponge with cream cheese icing.','price'=>58.00,'image'=>'https://images.unsplash.com/photo-1586985289688-ca3cf47d3e6e?auto=format&fit=crop&w=900&q=85'],
 ['id'=>49,'name'=>'Fruit Salad Cup','category'=>'Desserts','description'=>'Fresh seasonal fruit served chilled.','price'=>39.00,'image'=>'https://images.unsplash.com/photo-1562376552-0d160a2f238d?auto=format&fit=crop&w=900&q=85'],
 ['id'=>50,'name'=>'Waffle & Ice Cream','category'=>'Desserts','description'=>'Warm golden waffle with ice cream and syrup.','price'=>65.00,'image'=>'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=900&q=85'],
 ['id'=>51,'name'=>'Fresh Passion Cooler','category'=>'Drinks','description'=>'Refreshing chilled passion fruit drink.','price'=>32.00,'image'=>'https://images.unsplash.com/photo-1546173159-315724a31696?auto=format&fit=crop&w=900&q=85'],
 ['id'=>52,'name'=>'Classic Coca-Cola','category'=>'Drinks','description'=>'Ice-cold Coca-Cola.','price'=>25.00,'image'=>'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=900&q=85'],
 ['id'=>53,'name'=>'Sprite','category'=>'Drinks','description'=>'Crisp lemon-lime refreshment.','price'=>25.00,'image'=>'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=900&q=85'],
 ['id'=>54,'name'=>'Fanta Orange','category'=>'Drinks','description'=>'Fruity orange-flavoured soft drink.','price'=>25.00,'image'=>'https://images.unsplash.com/photo-1513558161293-cdaf765edfd4?auto=format&fit=crop&w=900&q=85'],
 ['id'=>55,'name'=>'Still Water','category'=>'Drinks','description'=>'Chilled bottled still water.','price'=>18.00,'image'=>'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=900&q=85'],
 ['id'=>56,'name'=>'Fresh Orange Juice','category'=>'Drinks','description'=>'Fresh-tasting orange juice served chilled.','price'=>35.00,'image'=>'https://images.unsplash.com/photo-1546173159-315724a31696?auto=format&fit=crop&w=900&q=85'],
 ['id'=>57,'name'=>'Strawberry Milkshake','category'=>'Drinks','description'=>'Creamy strawberry milkshake.','price'=>45.00,'image'=>'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=900&q=85'],
 ['id'=>58,'name'=>'Chocolate Milkshake','category'=>'Drinks','description'=>'Thick chocolate milkshake topped with cream.','price'=>45.00,'image'=>'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=900&q=85'],
 ['id'=>59,'name'=>'Iced Coffee','category'=>'Drinks','description'=>'Chilled coffee with milk over ice.','price'=>39.00,'image'=>'https://images.unsplash.com/photo-1513558161293-cdaf765edfd4?auto=format&fit=crop&w=900&q=85'],
 ['id'=>60,'name'=>'Homemade Lemonade','category'=>'Drinks','description'=>'Fresh lemon, a little sweetness and plenty of ice.','price'=>32.00,'image'=>'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=900&q=85'],
];
try {
  $stmt = $pdo->query("SELECT id, name, category, description, price, image FROM menu_items WHERE is_available = 1 ORDER BY is_featured DESC, category ASC, name ASC");
  $dbMenu = $stmt->fetchAll();
  if ($dbMenu) $menu = $dbMenu;
} catch (Throwable $e) { /* Database tables may not be installed yet; show starter menu. */ }
include __DIR__ . '/includes/header.php';
?>
<main>
<section class="hero" id="home">
  <div class="hero-shade"></div>
  <div class="container hero-content">
    <span class="eyebrow"><span class="eyebrow-line"></span> GOOD FOOD. GOOD MOMENTS.</span>
    <h1>Real flavour.<br><em>Made with love.</em></h1>
    <p>Discover delicious meals prepared fresh and delivered straight to your door.</p>
    <div class="hero-actions"><a class="btn btn-primary" href="#menu">Explore our menu <span>→</span></a><a class="text-link" href="#about">Discover our story <span>↗</span></a></div>
    <div class="hero-note"><span class="pulse"></span> Freshly prepared · Ready to order</div>
  </div>
  <div class="hero-stamp"><strong>100%</strong><span>FRESH<br>FLAVOUR</span></div>
</section>

<section class="category-strip">
 <div class="container category-inner">
  <div class="category-intro"><span class="eyebrow">WHAT ARE YOU CRAVING?</span><h2>Find your <em>favourite.</em></h2></div>
  <div class="category-list">
   <?php foreach ($categories as $i=>$category): ?>
    <button class="category-chip <?= $i===0?'active':'' ?>" data-category="<?= htmlspecialchars($category) ?>"><span class="category-icon"><?= ['✦','🍔','🍕','🍗','🍲','🍰','🥤'][$i] ?></span><?= htmlspecialchars($category) ?></button>
   <?php endforeach; ?>
  </div>
 </div>
</section>

<section class="section menu-section" id="menu">
 <div class="container">
  <div class="section-heading"><div><span class="eyebrow">MADE FRESH FOR YOU</span><h2>Popular <em>on the menu.</em></h2></div><a class="text-link" href="#menu" id="viewAllDishes">View all dishes <span>→</span></a></div>
  <div class="menu-grid" id="menuGrid">
   <?php foreach ($menu as $item): ?>
    <article class="food-card" data-category="<?= htmlspecialchars($item['category']) ?>">
      <div class="food-image"><img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy"><span class="food-tag">CUSTOMER FAVOURITE</span><button class="quick-add" aria-label="Add <?= htmlspecialchars($item['name']) ?> to cart" data-add="<?= (int)$item['id'] ?>">+</button></div>
      <div class="food-info"><div class="food-meta"><span><?= htmlspecialchars($item['category']) ?></span><span class="rating">★ 4.8</span></div><h3><?= htmlspecialchars($item['name']) ?></h3><p><?= htmlspecialchars($item['description']) ?></p><div class="food-bottom"><strong>R<?= number_format((float)$item['price'],2) ?></strong><button class="btn btn-small" data-add="<?= (int)$item['id'] ?>">Add to order <span>+</span></button></div></div>
      <script type="application/json" class="food-data"><?= json_encode(['id'=>(int)$item['id'],'name'=>$item['name'],'price'=>(float)$item['price'],'image'=>$item['image']], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?></script>
    </article>
   <?php endforeach; ?>
  </div>
  <p class="empty-state" id="emptyState" hidden>No meals found in this category. Please choose another category.</p>
 </div>
</section>

<section class="offer-section" id="offers"><div class="container offer-card"><div class="offer-copy"><span class="eyebrow">A LITTLE SOMETHING EXTRA</span><h2>Good food tastes<br>better <em>together.</em></h2><p>Bring your favourite people to the table. Look out for our weekly meal deals and combo specials.</p><a class="btn btn-light" href="#menu">Find your combo <span>→</span></a></div><div class="offer-art"><div class="offer-circle">MEAL<br><strong>DEALS</strong></div><span class="offer-emoji">🍔 🍟 🥤</span></div></div></section>

<section class="section steps-section"><div class="container"><div class="section-heading centered"><div><span class="eyebrow">GOOD FOOD IN A FEW CLICKS</span><h2>From us to <em>your table.</em></h2></div></div><div class="steps-grid">
 <div class="step"><span class="step-number">01</span><div class="step-icon">🍽️</div><h3>Choose your food</h3><p>Explore the menu and find something delicious.</p></div>
 <div class="step"><span class="step-number">02</span><div class="step-icon">🛍️</div><h3>Add to your order</h3><p>Build your order and review it in your basket.</p></div>
 <div class="step"><span class="step-number">03</span><div class="step-icon">🚚</div><h3>Place your order</h3><p>Enter your delivery details and pay with cash when your order arrives.</p></div>
 <div class="step"><span class="step-number">04</span><div class="step-icon">🛵</div><h3>Enjoy every bite</h3><p>We prepare your meal fresh and get it to you.</p></div>
</div></div></section>

<section class="about-section" id="about"><div class="container about-inner"><div class="about-photo"><img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=1200" alt="Warm restaurant dining atmosphere" loading="lazy"><span class="photo-caption">MADE FRESH. SERVED WITH HEART.</span></div><div class="about-copy"><span class="eyebrow">WELCOME TO KWANDLOVU</span><h2>More than a meal.<br><em>It's a feeling.</em></h2><p>We believe great food brings people together. From comforting favourites to exciting new flavours, every meal is prepared with care and served with a generous helping of hospitality.</p><a class="text-link" href="#contact">Get to know us <span>→</span></a></div></div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
