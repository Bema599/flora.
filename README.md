# Flora — интернет-магазин цветов

PHP + MySQL/MariaDB, без сторонних библиотек. Клиентская часть — `guest/`, панель администратора — `admin/`.


## Вход

- Клиент: «Зарегистрироваться» на стартовой странице.
- Администратор: «Войти как администратор», учётная запись `admin@flora.com` из дампа, пароль прежний.

## Как считается склад

- Корзина остаток не меняет.
- Оформление заказа списывает товар в одной транзакции с созданием заказа (`create_order` в `includes/orders.php`).
- Отмена возвращает товар один раз: это отслеживает поле `orders.stock_deducted`.
- Возобновление отменённого заказа снова списывает товар, а если его не хватает — не выполняется.
- У заказов, созданных до обновления, остаток не списывался, поэтому их отмена склад не меняет.
- После подтверждения получения клиентом статус заказа больше не меняется.


## Структура

```
index.php            выбор роли
config/              database.php — подключение, shop.php — настройки магазина
database/            migration.sql — обновление базы
includes/            init.php — загрузка, functions.php — общие функции,
                     orders.php — заказы и склад, шапки, подвалы, карточки
guest/               home, catalog, details, cart, order, order-history,
                     review, news, profile, contacts, login, register, logout
admin/               index, products, orders, users, reviews, news, login, logout
css/                 style.css, shop.css, auth.css, admin.css, pages/
js/card.js           поля карты (полный номер не отправляется на сервер)
uploads/             products, reviews, news
```

