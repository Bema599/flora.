<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$userId = (int)$user["id"];
$items = cart_items($pdo, $userId);

if (!$items || array_filter($items, "cart_item_problem")) {
    redirect("cart.php");
}

$hasSavedCard = !empty($user["card_last4"]);
$savedCardLabel = $user["card_brand"] . " **** " . $user["card_last4"];
$savedCardValid = $hasSavedCard && preg_match('/^(\d{2})\/(\d{4})$/', (string)$user["card_expiry"], $m) && $m[2] . $m[1] >= date("Ym");

$minDate = delivery_slots(date("Y-m-d")) ? date("Y-m-d") : date("Y-m-d", strtotime("+1 day"));
$maxDate = date("Y-m-d", strtotime("+" . DELIVERY_MAX_DAYS . " days"));

$error = "";
$data = [
    "customer_name" => full_name($user),
    "phone" => $user["phone"],
    "email" => $user["email"],
    "delivery_address" => $user["address"] ?? "",
    "delivery_date" => $minDate,
    "delivery_time" => "",
    "comment" => "",
    "payment_method" => "cash",
    "card_label" => null,
];
$cardChoice = $savedCardValid ? "saved" : "new";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach (["customer_name", "phone", "email", "delivery_address", "delivery_date", "delivery_time", "comment", "payment_method"] as $field) {
        $data[$field] = post($field);
    }
    $cardChoice = post("card_choice") === "saved" && $savedCardValid ? "saved" : "new";

    $date = DateTime::createFromFormat("!Y-m-d", $data["delivery_date"]);
    $dateValid = $date && $date->format("Y-m-d") === $data["delivery_date"];
    $newCard = null;

    if ($data["customer_name"] === "" || $data["phone"] === "" || $data["delivery_address"] === "") {
        $error = "Заполните все обязательные поля.";
    } elseif (mb_strlen($data["customer_name"]) > 150 || mb_strlen($data["delivery_address"]) > 255 || mb_strlen($data["comment"]) > 1000) {
        $error = "Слишком длинный текст в имени, адресе или комментарии.";
    } elseif (!valid_phone($data["phone"])) {
        $error = "Введите правильный номер телефона, например +996 555 123 456.";
    } elseif ($data["email"] !== "" && (!filter_var($data["email"], FILTER_VALIDATE_EMAIL) || strlen($data["email"]) > 150)) {
        $error = "Введите правильный email или оставьте поле пустым.";
    } elseif (!$dateValid || $data["delivery_date"] < date("Y-m-d") || $data["delivery_date"] > $maxDate) {
        $error = "Выберите правильную дату доставки.";
    } elseif (!in_array($data["delivery_time"], delivery_slots($data["delivery_date"]), true)) {
        $error = "Выберите доступное время доставки.";
    } elseif (!in_array($data["payment_method"], ["cash", "card"], true)) {
        $error = "Выберите способ оплаты.";
    } elseif ($data["payment_method"] === "card" && $cardChoice === "saved") {
        $data["card_label"] = $savedCardLabel;
    } elseif ($data["payment_method"] === "card") {
        [$newCard, $error] = read_card();
        $data["card_label"] = $newCard["brand"] . " **** " . $newCard["last4"];
    }

    if ($error === "") {
        try {
            $orderId = create_order($pdo, $userId, $data, (float)post("expected_total"));

            if ($newCard && post("save_card") === "1") {
                $pdo->prepare("UPDATE users SET card_holder = ?, card_brand = ?, card_last4 = ?, card_expiry = ? WHERE id = ?")
                    ->execute([$newCard["holder"], $newCard["brand"], $newCard["last4"], $newCard["expiry"], $userId]);
            }

            flash("Заказ №$orderId успешно оформлен! Спасибо ♡");
            redirect("order-history.php");
        } catch (ShopException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log("Flora order: " . $e->getMessage());
            $error = "Не удалось оформить заказ. Попробуйте ещё раз.";
        }

        // Пока форма заполнялась, корзина или цены могли измениться
        $items = cart_items($pdo, $userId);
        if (!$items || array_filter($items, "cart_item_problem")) {
            flash($error, "error");
            redirect("cart.php");
        }
    }
}

$itemsTotal = cart_total($items);
$total = $itemsTotal + DELIVERY_PRICE;

$pageTitle = "Оформление заказа";
$pageCss = ["order"];
include "../includes/guest-header.php";
?>

<main class="container">

    <a href="cart.php" class="back">← Вернуться в корзину</a>
    <h1>Оформление заказа ♡</h1>

    <div class="order-box">

        <div class="panel">
            <h2>Ваш заказ</h2>
            <?php foreach ($items as $item): ?>
                <div class="item">
                    <span><?= e($item["name"]) ?> × <?= (int)$item["quantity"] ?></span>
                    <strong><?= money(product_price($item) * $item["quantity"]) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="item">
                <span>Доставка</span>
                <strong><?= DELIVERY_PRICE > 0 ? money(DELIVERY_PRICE) : "бесплатно" ?></strong>
            </div>
            <div class="total">Итого: <?= money($total) ?></div>
        </div>

        <div class="panel">
            <?php if ($error !== ""): ?>
                <p class="error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="POST" id="orderForm">
                <?= csrf_field() ?>
                <input type="hidden" name="expected_total" value="<?= number_format($total, 2, ".", "") ?>">

                <h2>Получатель</h2>
                <label>ФИО получателя
                    <input type="text" name="customer_name" value="<?= e($data["customer_name"]) ?>" maxlength="150" required>
                </label>
                <label>Номер телефона
                    <input type="tel" name="phone" value="<?= e($data["phone"]) ?>" maxlength="20" required>
                </label>
                <label>Электронная почта (необязательно)
                    <input type="email" name="email" value="<?= e($data["email"]) ?>" maxlength="150">
                </label>

                <h2>Доставка</h2>
                <label>Адрес доставки
                    <input type="text" name="delivery_address" value="<?= e($data["delivery_address"]) ?>" maxlength="255" required>
                </label>
                <div class="two-columns">
                    <label>Дата
                        <input type="date" name="delivery_date" id="deliveryDate" value="<?= e($data["delivery_date"]) ?>"
                               min="<?= $minDate ?>" max="<?= $maxDate ?>" required>
                    </label>
                    <label>Время
                        <select name="delivery_time" id="deliveryTime" required>
                            <option value="">Выберите время</option>
                            <?php foreach (DELIVERY_SLOTS as $slot): ?>
                                <option value="<?= $slot ?>"<?= $data["delivery_time"] === $slot ? " selected" : "" ?>><?= $slot ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <label>Комментарий (необязательно)
                    <textarea name="comment" maxlength="1000"><?= e($data["comment"]) ?></textarea>
                </label>

                <div class="payment-title">Выберите способ оплаты</div>

                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cash"<?= $data["payment_method"] === "cash" ? " checked" : "" ?>>
                    <span class="payment-icon">💵</span>
                    <span><strong>Наличными курьеру</strong><small>Оплата при получении заказа</small></span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="card"<?= $data["payment_method"] === "card" ? " checked" : "" ?>>
                    <span class="payment-icon">💳</span>
                    <span><strong>Банковской картой</strong><small>Демонстрационный режим, деньги не списываются</small></span>
                </label>

                <fieldset class="card-info show" id="cardInfo">
                    <?php if ($savedCardValid): ?>
                        <label class="card-choice">
                            <input type="radio" name="card_choice" value="saved"<?= $cardChoice === "saved" ? " checked" : "" ?>>
                            <?= e($savedCardLabel) ?>
                        </label>
                        <label class="card-choice">
                            <input type="radio" name="card_choice" value="new"<?= $cardChoice === "new" ? " checked" : "" ?>>
                            Другая карта
                        </label>
                    <?php else: ?>
                        <input type="hidden" name="card_choice" value="new">
                    <?php endif; ?>

                    <fieldset id="newCard">
                        <?php include "../includes/card-fields.php"; ?>
                        <label class="card-choice">
                            <input type="checkbox" name="save_card" value="1"> Сохранить карту в профиле
                        </label>
                        <p>Полный номер карты не отправляется на сайт и не сохраняется: только последние 4 цифры. CVV вводить не нужно.</p>
                    </fieldset>
                </fieldset>

                <button type="submit">Подтвердить заказ ♡</button>
            </form>
        </div>

    </div>
</main>

<script src="../js/card.js"></script>
<script>
    const form = document.getElementById("orderForm");
    const cardInfo = document.getElementById("cardInfo");
    const newCard = document.getElementById("newCard");
    const dateInput = document.getElementById("deliveryDate");
    const timeSelect = document.getElementById("deliveryTime");
    const today = <?= json_encode(date("Y-m-d")) ?>;
    const todaySlots = <?= json_encode(delivery_slots(date("Y-m-d")), JSON_UNESCAPED_UNICODE) ?>;

    // Отключённые поля браузер не проверяет и не отправляет
    function updatePayment() {
        const byCard = form.elements.payment_method.value === "card";
        const isNew = form.elements.card_choice.value === "new";
        cardInfo.classList.toggle("show", byCard);
        cardInfo.disabled = !byCard;
        newCard.hidden = !isNew;
        newCard.disabled = !isNew;
    }

    function updateSlots() {
        for (const option of timeSelect.options) {
            const closed = option.value !== "" && dateInput.value === today && !todaySlots.includes(option.value);
            option.disabled = option.hidden = closed;
            if (closed && option.selected) timeSelect.value = "";
        }
    }

    form.addEventListener("change", updatePayment);
    dateInput.addEventListener("change", updateSlots);
    form.addEventListener("submit", () => form.querySelector("button[type=submit]").disabled = true);
    updatePayment();
    updateSlots();
</script>

<?php include "../includes/guest-footer.php"; ?>
