<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$pageTitle = "Контакты";
$pageCss = ["contacts"];
include "../includes/guest-header.php";
?>

<main>
    <section class="contacts-section">

        <div class="contacts-heading">
            <h1>Контакты</h1>
        </div>

        <div class="contacts-container">

            <div class="contacts-grid">

                <!-- Телефон -->
                <div class="contact-card">
                    <div class="contact-icon">☎</div>

                    <div class="contact-info">
                        <h2>Телефон</h2>

                        <a href="tel:+996553417878">
                            +996 553 417 878
                        </a>
                    </div>
                </div>

                <!-- Instagram -->
                <div class="contact-card">
                    <div class="contact-icon">♡</div>

                    <div class="contact-info">
                        <h2>Instagram</h2>

                        <a href="https://www.instagram.com/flora.kg/"
                           target="_blank"
                           rel="noopener noreferrer">
                            @flora.kg
                        </a>
                    </div>
                </div>

                <!-- Адрес -->
                <div class="contact-card">
                    <div class="contact-icon">⌖</div>

                    <div class="contact-info">
                        <h2>Наш адрес</h2>

                        <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode("Бишкек, проспект Чынгыза Айтматова, 4") ?>"
                           target="_blank"
                           rel="noopener noreferrer">
                            Кыргызстан, г. Бишкек,<br>
                            проспект Чынгыза Айтматова, 4
                        </a>
                    </div>
                </div>

                <!-- График -->
                <div class="contact-card">
                    <div class="contact-icon">◷</div>

                    <div class="contact-info">
                        <h2>График работы</h2>

                        <p>Ежедневно: 10:00 – 01:00</p>
                    </div>
                </div>

            </div>

        </div>

    </section>
</main>

<?php include "../includes/guest-footer.php"; ?>
