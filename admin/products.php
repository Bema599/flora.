<?php
require_once "auth.php";

$error = "";
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY sort_order, id")->fetchAll();
$empty = [
    "id" => 0, "name" => "", "category_id" => 0, "price" => "", "sale_price" => "", "stock" => 0,
    "is_active" => 1, "is_new" => 0, "is_popular" => 0, "description" => "", "image" => null,
];
$form = $empty;
$stockSeen = 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = post("action");
    $id = post_int("id");

    if ($action === "archive" || $action === "restore") {
        $pdo->prepare($action === "archive"
            ? "UPDATE products SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL"
            : "UPDATE products SET deleted_at = NULL WHERE id = ?")->execute([$id]);
        flash($action === "archive" ? "Товар перемещён в архив." : "Товар восстановлен.");
        redirect("products.php");
    }

    if ($action === "save") {
        $stockSeen = post_int("stock_seen");
        $form = [
            "id" => $id,
            "name" => post("name"),
            "category_id" => post_int("category_id"),
            "price" => str_replace(",", ".", post("price")),
            "sale_price" => str_replace(",", ".", post("sale_price")),
            "stock" => post("stock"),
            "is_active" => isset($_POST["is_active"]) ? 1 : 0,
            "is_new" => isset($_POST["is_new"]) ? 1 : 0,
            "is_popular" => isset($_POST["is_popular"]) ? 1 : 0,
            "description" => post("description"),
            "image" => null,
        ];
        $hasSale = $form["sale_price"] !== "";
        $moneyFormat = '/^\d{1,8}(\.\d{1,2})?$/';

        if ($form["name"] === "" || mb_strlen($form["name"]) > 150) {
            $error = "Введите название товара (до 150 символов).";
        } elseif (!in_array($form["category_id"], array_map("intval", array_column($categories, "id")), true)) {
            $error = "Выберите категорию.";
        } elseif (!preg_match($moneyFormat, $form["price"]) || $form["price"] <= 0) {
            $error = "Цена должна быть больше нуля.";
        } elseif ($hasSale && (!preg_match($moneyFormat, $form["sale_price"]) || $form["sale_price"] <= 0 || (float)$form["sale_price"] >= (float)$form["price"])) {
            $error = "Цена со скидкой должна быть больше нуля и меньше обычной цены.";
        } elseif (!preg_match('/^\d{1,6}$/', $form["stock"])) {
            $error = "Количество на складе должно быть целым числом от 0.";
        } elseif (mb_strlen($form["description"]) > 5000) {
            $error = "Слишком длинное описание.";
        }

        $newImage = null;
        if ($error === "") {
            [$newImage, $error] = save_image("image", "products");
        }

        if ($error === "") {
            $values = [
                $form["category_id"], $form["name"], $form["description"], $form["price"],
                $hasSale ? $form["sale_price"] : null,
                $form["is_active"], $form["is_new"], $form["is_popular"],
            ];

            if ($id === 0) {
                $pdo->prepare("
                    INSERT INTO products (category_id, name, description, price, sale_price, is_active, is_new, is_popular, stock, image)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([...$values, (int)$form["stock"], $newImage]);
                flash("Товар успешно добавлен!");
                redirect("products.php");
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT stock, image FROM products WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            $stock = (int)$form["stock"];

            if (!$current) {
                $error = "Товар не найден.";
            } elseif ($stock === $stockSeen) {
                // Количество не меняли: продажи, прошедшие за это время, не затираем
                $stock = (int)$current["stock"];
            } elseif ((int)$current["stock"] !== $stockSeen) {
                $error = "Пока форма была открыта, остаток изменился: было $stockSeen, стало " . (int)$current["stock"] . ". Проверьте количество и сохраните ещё раз.";
                $stockSeen = $form["stock"] = (int)$current["stock"];
            }

            if ($error === "") {
                $pdo->prepare("
                    UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, sale_price = ?,
                           is_active = ?, is_new = ?, is_popular = ?, stock = ?, image = ?
                    WHERE id = ?
                ")->execute([...$values, $stock, $newImage ?? $current["image"], $id]);
                $pdo->commit();
                if ($newImage) {
                    delete_image($current["image"]);
                }
                flash("Изменения сохранены!");
                redirect("products.php");
            }
            $pdo->rollBack();
            delete_image($newImage);
            $form["image"] = $current["image"] ?? null;
        }
    }
} elseif (query("edit") !== "") {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)query("edit")]);
    $form = $stmt->fetch() ?: $empty;
    $stockSeen = (int)$form["stock"];
}

$all = $pdo->query("
    SELECT products.*, categories.name AS category_name
    FROM products JOIN categories ON products.category_id = categories.id
    ORDER BY products.created_at DESC, products.id DESC
")->fetchAll();
$lists = [
    ["Все товары", array_filter($all, fn($x) => $x["deleted_at"] === null), false],
    ["Архивированные товары", array_filter($all, fn($x) => $x["deleted_at"] !== null), true],
];

$isEdit = (int)$form["id"] > 0;
$pageTitle = "Товары";
include "../includes/admin-header.php";
?>

<details class="panel form-panel"<?= $isEdit || $error ? " open" : "" ?>>
    <summary class="button"><?= $isEdit ? "Редактирование товара" : "Добавить товар" ?></summary>

    <form method="POST" action="products.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$form["id"] ?>">
        <input type="hidden" name="stock_seen" value="<?= (int)$stockSeen ?>">

        <div class="form-grid">
            <div class="field">
                <label for="name">Название товара</label>
                <input type="text" id="name" name="name" maxlength="150" value="<?= e($form["name"]) ?>" required>
            </div>
            <div class="field">
                <label for="category_id">Категория</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Выберите категорию</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category["id"] ?>"<?= (int)$form["category_id"] === (int)$category["id"] ? " selected" : "" ?>><?= e($category["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="price">Обычная цена (сом)</label>
                <input type="number" id="price" name="price" min="0.01" max="99999999" step="0.01" value="<?= e($form["price"]) ?>" required>
            </div>
            <div class="field">
                <label for="sale_price">Цена со скидкой (если есть)</label>
                <input type="number" id="sale_price" name="sale_price" min="0.01" max="99999999" step="0.01" value="<?= e($form["sale_price"]) ?>">
            </div>
            <div class="field">
                <label for="stock">Количество на складе</label>
                <input type="number" id="stock" name="stock" min="0" max="999999" value="<?= e($form["stock"]) ?>" required>
            </div>
            <div class="field">
                <label for="image">Фотография товара</label>
                <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                <small>JPG, PNG или WEBP, до 5 МБ.<?= $isEdit ? " Не выбирайте файл, чтобы оставить прежнюю." : "" ?></small>
            </div>
            <div class="field full">
                <label for="description">Описание</label>
                <textarea id="description" name="description" maxlength="5000"><?= e($form["description"]) ?></textarea>
            </div>
            <div class="field full checks">
                <label><input type="checkbox" name="is_new"<?= $form["is_new"] ? " checked" : "" ?>> Новинка</label>
                <label><input type="checkbox" name="is_popular"<?= $form["is_popular"] ? " checked" : "" ?>> Популярный товар</label>
                <label><input type="checkbox" name="is_active"<?= $form["is_active"] ? " checked" : "" ?>> Показывать в каталоге</label>
            </div>
        </div>

        <?php if ($form["image"]): ?>
            <p class="current-image">Текущая фотография:<br>
                <img src="<?= e(image_url($form["image"])) ?>" class="product-image" alt="Текущая фотография">
            </p>
        <?php endif; ?>

        <button type="submit" class="button"><?= $isEdit ? "Сохранить изменения" : "Добавить товар" ?></button>
        <?php if ($isEdit): ?><a href="products.php" class="button secondary">Отмена</a><?php endif; ?>
    </form>
</details>

<?php foreach ($lists as [$title, $products, $archived]): ?>
    <section class="panel">
        <h2><?= $title ?> (<?= count($products) ?>)</h2>

        <?php if (!$products): ?>
            <p class="empty"><?= $archived ? "Архив пока пуст." : "Пока товаров нет." ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Фото</th><th>Название</th><th>Категория</th><th>Цена</th>
                            <th>Со скидкой</th><th>Склад</th><th>Статус</th><th>Новинка</th><th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= (int)$product["id"] ?></td>
                                <td><img src="<?= e(image_url($product["image"])) ?>" class="product-image" alt="" loading="lazy"></td>
                                <td><?= e($product["name"]) ?></td>
                                <td><?= e($product["category_name"]) ?></td>
                                <td class="nowrap"><?= money($product["price"]) ?></td>
                                <td class="nowrap"><?= $product["sale_price"] !== null ? money($product["sale_price"]) : "—" ?></td>
                                <td class="nowrap"><?= (int)$product["stock"] ?> шт.</td>
                                <td>
                                    <span class="status<?= $product["stock"] > 0 ? "" : " off" ?>"><?= $product["stock"] > 0 ? "В наличии" : "Нет в наличии" ?></span>
                                    <?php if (!$product["is_active"]): ?><br><span class="status off">Скрыт из каталога</span><?php endif; ?>
                                </td>
                                <td><?= $product["is_new"] ? "Да" : "—" ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="products.php?edit=<?= (int)$product["id"] ?>" class="button secondary">Изменить</a>
                                        <form method="POST"<?= $archived ? "" : " onsubmit=\"return confirm('Переместить товар в архив?');\"" ?>>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="<?= $archived ? "restore" : "archive" ?>">
                                            <input type="hidden" name="id" value="<?= (int)$product["id"] ?>">
                                            <button type="submit" class="button<?= $archived ? "" : " danger" ?>"><?= $archived ? "Восстановить" : "В архив" ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php include "../includes/admin-footer.php"; ?>
