<?php
require_once "auth.php";

$error = "";
$empty = ["id" => 0, "title" => "", "text" => "", "image" => null, "is_published" => 1];
$form = $empty;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = post("action");
    $id = post_int("id");

    if ($action === "delete" || $action === "restore") {
        $pdo->prepare("UPDATE news SET deleted_at = " . ($action === "delete" ? "NOW()" : "NULL") . " WHERE id = ?")->execute([$id]);
        flash($action === "delete" ? "Новость перемещена в архив." : "Новость восстановлена.");
        redirect("news.php");
    }

    if ($action === "save") {
        $current = null;
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
            $stmt->execute([$id]);
            $current = $stmt->fetch();
        }
        $form = [
            "id" => $id, "title" => post("title"), "text" => post("text"),
            "image" => $current["image"] ?? null, "is_published" => isset($_POST["is_published"]) ? 1 : 0,
        ];

        if ($id && !$current) {
            $error = "Новость не найдена.";
        } elseif ($form["title"] === "" || mb_strlen($form["title"]) > 150) {
            $error = "Введите заголовок (до 150 символов).";
        } elseif ($form["text"] === "" || mb_strlen($form["text"]) > 10000) {
            $error = "Введите текст новости (до 10 000 символов).";
        } else {
            [$image, $error] = save_image("image", "news");
        }

        if ($error === "") {
            $values = [$form["title"], $form["text"], $image ?? $form["image"], $form["is_published"]];
            if ($id) {
                $pdo->prepare("UPDATE news SET title = ?, text = ?, image = ?, is_published = ? WHERE id = ?")->execute([...$values, $id]);
                if ($image) {
                    delete_image($form["image"]);
                }
            } else {
                $pdo->prepare("INSERT INTO news (title, text, image, is_published) VALUES (?, ?, ?, ?)")->execute($values);
            }
            flash("Новость сохранена!");
            redirect("news.php");
        }
    }
} elseif (query("edit") !== "") {
    $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->execute([(int)query("edit")]);
    $form = $stmt->fetch() ?: $empty;
}

$all = $pdo->query("SELECT * FROM news ORDER BY created_at DESC, id DESC")->fetchAll();
$lists = [
    ["Все новости", array_filter($all, fn($n) => $n["deleted_at"] === null), false],
    ["Архив новостей", array_filter($all, fn($n) => $n["deleted_at"] !== null), true],
];

$isEdit = (int)$form["id"] > 0;
$pageTitle = "Новости";
include "../includes/admin-header.php";
?>

<p class="subtitle">Три последние опубликованные новости видны на главной странице магазина.</p>

<details class="panel form-panel"<?= $isEdit || $error ? " open" : "" ?>>
    <summary class="button"><?= $isEdit ? "Редактирование новости" : "Добавить новость" ?></summary>
    <form method="POST" action="news.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$form["id"] ?>">
        <div class="field">
            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" maxlength="150" value="<?= e($form["title"]) ?>" required>
        </div>
        <div class="field">
            <label for="text">Текст</label>
            <textarea id="text" name="text" maxlength="10000" required><?= e($form["text"]) ?></textarea>
        </div>
        <div class="field">
            <label for="image">Фотография (необязательно)</label>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
        </div>
        <div class="field checks">
            <label><input type="checkbox" name="is_published"<?= $form["is_published"] ? " checked" : "" ?>> Опубликовать</label>
        </div>
        <button type="submit" class="button">Сохранить</button>
        <?php if ($isEdit): ?><a href="news.php" class="button secondary">Отмена</a><?php endif; ?>
    </form>
</details>

<?php foreach ($lists as [$title, $news, $deleted]): ?>
    <section class="panel">
        <h2><?= $title ?> (<?= count($news) ?>)</h2>
        <?php if (!$news): ?><p class="empty">Здесь пока пусто.</p><?php endif; ?>
        <?php foreach ($news as $item): ?>
            <article class="record">
                <?php if ($item["image"]): ?><img src="<?= e(image_url($item["image"])) ?>" alt="" loading="lazy"><?php endif; ?>
                <div class="record-body">
                    <strong><?= e($item["title"]) ?></strong>
                    <small><?= date("d.m.Y H:i", strtotime($item["created_at"])) ?></small>
                    <p><?= e(mb_strimwidth($item["text"], 0, 200, "…")) ?></p>
                    <span class="status<?= $item["is_published"] && !$deleted ? "" : " off" ?>"><?= $deleted ? "В архиве" : ($item["is_published"] ? "Опубликована" : "Скрыта") ?></span>
                </div>
                <form method="POST" class="record-actions">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$item["id"] ?>">
                    <?php if (!$deleted): ?><a href="news.php?edit=<?= (int)$item["id"] ?>" class="button secondary small">Изменить</a><?php endif; ?>
                    <button name="action" value="<?= $deleted ? "restore" : "delete" ?>" class="button small<?= $deleted ? "" : " danger" ?>"><?= $deleted ? "Восстановить" : "В архив" ?></button>
                </form>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>

<?php include "../includes/admin-footer.php"; ?>
