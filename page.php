<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/function.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_data = [];
$featured_products = [];
$unread_notifications = 0;
$cart_count = 0;

try {
    $user_stmt = $conn->prepare("SELECT * FROM user WHERE user_id = ?");
    $user_stmt->bind_param("i", $user_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();

    if ($user_result->num_rows === 1) {
        $user_data = $user_result->fetch_assoc();
    } else {
        session_destroy();
        header('Location: login.html');
        exit();
    }
    $user_stmt->close();


    $notif_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $notif_stmt->bind_param("i", $user_id);
    $notif_stmt->execute();
    $notif_stmt->bind_result($unread_notifications);
    $notif_stmt->fetch();
    $notif_stmt->close();


    $cart_stmt = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
    $cart_stmt->bind_param("i", $user_id);
    $cart_stmt->execute();
    $cart_stmt->bind_result($cart_count);
    $cart_stmt->fetch();
    $cart_stmt->close();


    $product_stmt = $conn->prepare("SELECT * FROM product WHERE product_featured = 1 LIMIT 8");
    $product_stmt->execute();
    $product_result = $product_stmt->get_result();

    while ($row = $product_result->fetch_assoc()) {
        $featured_products[] = $row;
    }
    $product_stmt->close();

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    die("حدث خطأ في جلب البيانات. الرجاء المحاولة لاحقاً.");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Golden Fry Oil - Welcome <?php echo htmlspecialchars($user_data['user_name'] ?? 'Customer'); ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<!--Header /NavBar-->   
<header>
    <nav class="navbar section-content">
        <a href="#" class="nav-logo">
            <h2 class="logo-text"> 🌽Golden Fry Oil</h2>
        </a>
        <ul class="nav-menu">
            <button id="menu-close-button" class="fas fa-times"></button>
            <li class="nav-item"><a href="#" class="nav-link">Home</a></li>
            <li class="nav-item"><a href="#about" class="nav-link">About</a></li>
            <li class="nav-item"><a href="#menu" class="nav-link">Menu</a></li>
            <li class="nav-item"><a href="#testimonials" class="nav-link">Testimonials</a></li>
            <li class="nav-item"><a href="#gallery" class="nav-link">Gallery</a></li>
        </ul>   
        <div class="nav-icons">

            <a href="notifications.php" class="icon-link">
              <i class="fas fa-bell"></i>
              <?php if ($unread_notifications > 0): ?>
                <span class="cart-count"><?= $unread_notifications ?></span>
              <?php endif; ?>
            </a>

            <div class="user-container">
                <a href="#" class="icon-link" onclick="toggleDropdown(event)">
                    <i class="fas fa-user"></i>
                </a>
                <div class="user-dropdown" id="userDropdown">
                    <p><strong>Username:</strong> <?= htmlspecialchars($user_data['user_name']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($user_data['user_email']) ?></p>
                    <button onclick="logout()">LOG OUT</button>
                </div>
            </div>
        </div>
        <button id="menu-open-button" class="fas fa-bars"></button>
    </nav>
</header>

<main>
    <!--Hero section-->
    <section class="hero-section">
        <div class="section-content">
            <div class="hero-details">
                <h2 class="title">Golden Fry Oil - The Essence of Pure Cooking</h2>
                <h3 class="subtitle">Pure Goodness in Every Drop-Naturally Golden, Exceptionally Healthy.</h3>
                <p class="description">Elevate your cooking with Golden Fry Oil — naturally golden, heart-healthy, and full of flavor. Perfect for every kitchen.</p>

                <div class="buttons">
                    <a href="orderlist.html" class="button order-now">Order Now</a>
                    <a href="contactus.php" class="button Contact-us">Contact Us</a>
                </div>
            </div>
            <div class="hero-image-wrapper">
                <img src="images/Blended-oil.png" alt="Hero" class="hero-image">
            </div>
        </div>
    </section>

    <!--About section-->
    <section class="about-section" id="about">
        <div class="section-content">
            <div class="about-image-wrapper">
                <img src="images/about-img.png" alt="About" class="about-image">
            </div>
            <div class="about-details">
                <h2 class="section-title">About Us</h2>
                <p class="text"> At Golden Fry Oil, we are dedicated to providing the highest quality, natural oils sourced from the finest sunflower seeds, olives, corn, canola, and soybeans. Our cold-pressed oils are pure, healthy, and perfect for any meal. With a commitment to sustainability and excellence, we bring you the golden touch for all your cooking needs — naturally delicious, always healthy.</p>
            </div>
            <div class="social-link-list">
                <a href="#" class="social-link"><i class="fa-brands fa-facebook"></i></a>
                <a href="#" class="social-link"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" class="social-link"><i class="fa-brands fa-x-twitter"></i></a>
            </div>
        </div>
    </section>

    <!--Menu section-->
    <section class="menu-section" id="menu">
        <h2 class="section-title">Our Menu</h2>
        <div class="section-content">
            <ul class="menu-list">
                <li class="menu-item">
                    <img src="https://static.vecteezy.com/system/resources/previews/031/407/035/non_2x/rural-corn-oil-packaging-generative-ai-photo.jpg" alt="Corn Oil Smuf" class="menu-image">
                <h3 class="name">Corn Oil Smuf</h3>
                <p class="text">
                    Corn oil is a light, versatile cooking oil with a neutral flavor that makes it ideal for a wide range of dishes. It has a high smoke point, making it perfect for frying, baking, and sautéing. Rich in heart-healthy polyunsaturated fats, corn oil supports a balanced diet while allowing the natural flavors of your ingredients to shine.
                </p>
                </li>
                <li class="menu-item">
                    <img src="https://2.wlimg.com/product_images/bc-full/2024/2/10675399/black-sesame-oil-1708580608-7305355.jpg" alt="Black Sesame Oil" class="menu-image">
                <h3 class="name">Black Sesame Oil</h3>
                <p class="text">
                    Black sesame oil is a rich, aromatic oil known for its deep, nutty flavor and bold aroma. Packed with antioxidants and essential nutrients, it not only enhances the taste of your dishes but also offers health benefits. Commonly used in Asian cuisine, it's perfect for stir-frying, drizzling over noodles, or adding depth to salad dressings and marinades.
                </p>
                </li>
                <li class="menu-item">
                    <img src="https://wordpresscmsprodstor.blob.core.windows.net/wp-cms/2021/12/19.webp" alt="Peanut Oil" class="menu-image">
                <h3 class="name">Peanut Oil</h3>
                <p class="text">
                    Peanut oil is a flavorful, high-smoke-point oil that's ideal for frying and deep-frying due to its stability at high temperatures. It has a mild, nutty taste that enhances dishes without overpowering them. Naturally rich in vitamin E and healthy fats, peanut oil is a popular choice in Asian and Southern cuisines for its crisp texture and delicious flavor.
                </p>
                </li>
                <li class="menu-item">
                    <img src="https://www.healthshots.com/healthshots/en/uploads/2024/07/08154320/olive-oil.jpg" alt="Olive Oil" class="menu-image">
                <h3 class="name">Olive Oil</h3>
                <p class="text">
                    Olive oil is a staple of healthy cooking, known for its smooth texture and rich, fruity flavor. Cold-pressed from fresh olives, it's packed with antioxidants and heart-friendly monounsaturated fats. Perfect for drizzling, sautéing, or as a base for dressings and marinades, olive oil brings both flavor and nutrition to every dish.
                </p>
                </li>
                <li class="menu-item">
                    <img src="https://assets.iflscience.com/assets/articleNo/71323/aImg/71678/canola-oil-o.webp" alt="Canola Oil" class="menu-image">
                <h3 class="name">Canola Oil</h3>
                <p class="text">
                    Canola oil is a light, neutral-flavored oil that's ideal for everyday cooking. With a high smoke point and smooth texture, it works well for frying, baking, and sautéing. Low in saturated fat and rich in heart-healthy omega-3s, canola oil is a versatile and healthy choice for balanced, flavorful meals.
                </p>
                </li>
                <li class="menu-item">
                    <img src="https://www.ariyancorp.com/wp-content/uploads/2021/02/Crude-Degummed-Soybean-Oil.jpg" alt="Soybean Oil" class="menu-image">
                <h3 class="name">Soybean Oil</h3>
                <p class="text">
                    Soybean oil is a versatile and widely used cooking oil with a mild flavor and high smoke point, making it perfect for frying, roasting, and baking. It's rich in omega-3 fatty acids and vitamin E, promoting heart health and overall wellness. Ideal for both home and commercial kitchens, soybean oil blends seamlessly into a variety of dishes without overpowering their natural taste.
                </p>
                </li>
                
            </ul>
        </div>
    </section>

    <!--Testimonials section-->
    <section class="testimonials-section" id="testimonials">
        <h2 class="section-title">Testimonials</h2>
        <div class="section-content">
            <div class="slider-container swiper">
                <div class="slider-wrapper">
                    <ul class="testimonials-list swiper-wrapper">
                        <li class="testimonial swiper-slide">
                            <img src="https://wac-cdn.atlassian.com/dam/jcr:ba03a215-2f45-40f5-8540-b2015223c918/Max-R_Headshot%20(1).jpg?cdnVersion=2656" alt="User" class="user-image">
                            <h3 class="name">James Wilson</h3>
                            <i class="feedback"> "I love how light and healthy the oils are. Especially the olive oil — it's rich, pure, and perfect for my salads and pasta dishes."</i>
                        <li class="testimonial swiper-slide">
                            <img src="https://dwpdigital.blog.gov.uk/wp-content/uploads/sites/197/2016/07/P1090594-1.jpeg" alt="User" class="user-image">
                            <h3 class="name">Sarah Johnson</h3>
                            <i class="feedback">"Golden Fry Oil has completely transformed my cooking. The flavors are clean, natural, and my meals taste so much better!"</i>
                        <li class="testimonial swiper-slide">
                            <img src="https://plus.unsplash.com/premium_photo-1683121366070-5ceb7e007a97?fm=jpg&q=60&w=3000&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NXx8dXNlcnxlbnwwfHwwfHx8MA%3D%3D" alt="User" class="user-image">
                            <h3 class="name">Michael Brown</h3>
                            <i class="feedback">" As a chef, quality matters. Golden Fry's peanut and sesame oils bring out amazing flavors in my Asian recipes."</i>
                        <li class="testimonial swiper-slide">
                            <img src="https://media.licdn.com/dms/image/v2/C4D03AQEeEyYzNtDq7g/profile-displayphoto-shrink_400_400/profile-displayphoto-shrink_400_400/0/1524234561685?e=2147483647&v=beta&t=uHzeaBv3V2z6Tp6wvhzGABlTs9HR-SP-tEX1UbYNn4Q" alt="User" class="user-image">
                            <h3 class="name">Anthony Thompson</h3>
                            <i class="feedback">"Their corn oil is perfect for deep frying — crispy results every time and it doesn't overpower the food."</i>
                        <li class="testimonial swiper-slide">
                            <img src="https://media.licdn.com/dms/image/v2/D4E03AQFPm5Y10Xd_6A/profile-displayphoto-shrink_400_400/profile-displayphoto-shrink_400_400/0/1685206439506?e=2147483647&v=beta&t=ZWMkucZpawhQhwxiOA3TnQJ0PUUVweOCwhk2gD3FFo8" alt="User" class="user-image">
                            <h3 class="name">Emily Harris</h3>
                            <i class="feedback">"I'm impressed by their commitment to natural, preservative-free oils. It feels good to cook healthy for my family."</i>
                        </li>
                    </ul>
                    <div class="swiper-pagination"></div>
                    <div class="swiper-slider-button swiper-button-prev"></div>
                    <div class="swiper-slider-button swiper-button-next"></div>
                </div>
            </div>
        </div>
    </section>

    <!--Gallery section-->
    <section class="gallery-section" id="gallery">
        <h2 class="section-title">Gallery</h2>
        <div class="section-content">
            <ul class="gallery-list">
                <li class="gallery-item">
                    <img src="https://cdn.pixabay.com/photo/2016/08/15/20/29/olive-oil-1596417_640.jpg" alt="Gallery" class="gallery-image">
                </li>
                <li class="gallery-item">
                    <img src="https://cdn.pixabay.com/photo/2017/07/16/22/22/bath-oil-2510783_640.jpg" alt="Gallery" class="gallery-image">
                </li>
                <li class="gallery-item">
                    <img src="https://media.istockphoto.com/id/509038636/photo/corn-oil-in-the-bottle.jpg?s=612x612&w=0&k=20&c=28Mf6EII1mMFnqeScXMzjIOhPGbUP-iwWgkNO80OQBQ=" alt="Gallery" class="gallery-image">
                </li>
                <li class="gallery-item">
                    <img src="https://media.istockphoto.com/id/1668538743/photo/bottle-of-organic-coconut-cooking-oil-leaf-and-fresh-fruits-on-white-wooden-table-closeup.jpg?s=612x612&w=0&k=20&c=aAJciS7ScjqXpQhjv3ep0cM7brhEyxbgqWDzYfYJR98=" alt="Gallery" class="gallery-image">
                </li>
                <li class="gallery-item">
                    <img src="https://media.istockphoto.com/id/1874961234/photo/olive-oil-in-a-bottle-on-a-white-texture-background-oil-bottle-with-branches-and-fruits-of.jpg?s=612x612&w=0&k=20&c=Mi7KDjagz4Qg0MOwpod6ti6m5AKfvrt78Ode-hPeYlE=" alt="Gallery" class="gallery-image">
                </li>
                <li class="gallery-item">
                    <img src="https://media.istockphoto.com/id/164654230/photo/extra-virgin-olive-oil.jpg?s=612x612&w=0&k=20&c=n_ZV8Br5Gi8m682RvJEe91_3XkJhgpZu9zbCh5FVzAw=" alt="Gallery" class="gallery-image">
                </li>
            </ul>
        </div>
    </section>


    <!--Footer section-->
    <footer class="footer-section">
        <div class="section-content">
            <p class="copyright-text">© 2025 Golden Fry Oil</p>
            <div class="social-link-list">
                <div class="social-link-list">
                    <a href="#" class="social-link"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" class="social-link"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fa-brands fa-x-twitter"></i></a>
                </div>
            </div>
            <p class="policy-text">
                <a href="#" class="policy-link">Privacy policy</a>
                <span class="separator">|</span>
                <a href="#" class="policy-link">Refund policy</a>
                </a>
            </p>
        </div>
    </footer>


</main>


<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>