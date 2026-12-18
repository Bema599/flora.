
<img width="1862" height="908" alt="изображение" src="https://github.com/user-attachments/assets/2fa3f6ea-7560-4b8b-aa3b-85c5a86d6abd" />


# Flora — интернет-магазин цветов

PHP + MySQL/MariaDB, без сторонних библиотек. Клиентская часть — `guest/`, панель администратора — `admin/`.


## Вход

- Клиент: «Зарегистрироваться» на стартовой странице.
- Администратор: «Войти как администратор», учётная запись `admin@flora.com` из дампа, пароль прежний.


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

