<?php
require_once "auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $archive = post("action") === "archive";
    // Администраторов архивировать нельзя
    $pdo->prepare("UPDATE users SET deleted_at = " . ($archive ? "NOW()" : "NULL") . " WHERE id = ? AND role = 'guest'")
        ->execute([post_int("user_id")]);
    flash($archive ? "Пользователь перемещён в архив. Его заказы сохранены." : "Пользователь восстановлен!");
    redirect("users.php");
}

// Карточка одного клиента
$client = null;
if (query("id") !== "") {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'guest'");
    $stmt->execute([(int)query("id")]);
    $client = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC");
    $stmt->execute([(int)query("id")]);
    $clientOrders = $stmt->fetchAll();
}

$search = mb_substr(query("q"), 0, 100);
$where = "role = 'guest'";
$params = [];
if ($search !== "") {
    $where .= " AND CONCAT_WS(' ', last_name, first_name, middle_name, first_name, last_name, phone, email) LIKE ?";
    $params[] = "%" . addcslashes($search, "%_\\") . "%";
}
$stmt = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC, id DESC");
$stmt->execute($params);
$all = $stmt->fetchAll();

$lists = [
    ["Активные пользователи", array_filter($all, fn($u) => $u["deleted_at"] === null), false],
    ["Архив пользователей", array_filter($all, fn($u) => $u["deleted_at"] !== null), true],
];

$pageTitle = "Пользователи";
include "../includes/admin-header.php";
?>

<?php if ($client): ?>
    <section class="panel">
        <h2><?= e(full_name($client)) ?></h2>
        <dl class="client-info">
            <dt>ID</dt><dd><?= (int)$client["id"] ?></dd>
            <dt>Телефон</dt><dd><?= e($client["phone"]) ?></dd>
            <dt>Email</dt><dd><?= e($client["email"]) ?></dd>
            <dt>Адрес</dt><dd><?= e($client["address"] ?: "Не указан") ?></dd>
            <dt>Регистрация</dt><dd><?= date("d.m.Y H:i", strtotime($client["created_at"])) ?></dd>
            <dt>Статус</dt><dd><?= $client["deleted_at"] ? "В архиве" : "Активен" ?></dd>
        </dl>
        <h3>Заказы (<?= count($clientOrders) ?>)</h3>
        <?php foreach ($clientOrders as $order): ?>
            <p class="client-order">
                №<?= (int)$order["id"] ?> от <?= date("d.m.Y", strtotime($order["created_at"])) ?> —
                <?= money($order["total_price"]) ?>, <?= mb_strtolower(ORDER_STAGES[order_stage($order["status"])]) ?>
            </p>
        <?php endforeach; ?>
        <br><a href="users.php" class="button secondary">Закрыть</a>
    </section>
<?php endif; ?>

<form method="GET" class="search-form">
    <input type="search" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="ФИО, телефон или email" aria-label="Поиск пользователя">
    <button type="submit" class="button">Найти</button>
    <?php if ($search !== ""): ?><a href="users.php" class="button secondary">Сбросить</a><?php endif; ?>
</form>

<?php foreach ($lists as [$title, $users, $archived]): ?>
    <section class="panel">
        <h2><?= $title ?> (<?= count($users) ?>)</h2>
        <?php if (!$users): ?>
            <p class="empty"><?= $search !== "" ? "Никого не найдено." : "Здесь пока никого нет." ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>ID</th><th>ФИО</th><th>Телефон</th><th>Email</th><th>Регистрация</th><th>Статус</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($users as $row): ?>
                            <tr>
                                <td><?= (int)$row["id"] ?></td>
                                <td><?= e(full_name($row)) ?></td>
                                <td><?= e($row["phone"]) ?></td>
                                <td><?= e($row["email"]) ?></td>
                                <td><?= date("d.m.Y", strtotime($row["created_at"])) ?></td>
                                <td><span class="status<?= $archived ? " off" : "" ?>"><?= $archived ? "В архиве" : "Активен" ?></span></td>
                                <td>
                                    <div class="actions">
                                        <a href="users.php?id=<?= (int)$row["id"] ?>" class="button secondary">Подробнее</a>
                                        <form method="POST"<?= $archived ? "" : " onsubmit=\"return confirm('Переместить пользователя в архив?');\"" ?>>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="<?= $archived ? "restore" : "archive" ?>">
                                            <input type="hidden" name="user_id" value="<?= (int)$row["id"] ?>">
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
