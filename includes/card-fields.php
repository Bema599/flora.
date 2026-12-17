<?php // Поля карты. Полный номер и CVV на сервер не отправляются, см. js/card.js ?>
<div class="card-fields" data-card-form>
    <label>Имя владельца карты
        <input type="text" name="card_holder" placeholder="IVAN IVANOV" maxlength="150" autocomplete="off" required>
    </label>
    <label>Номер карты
        <input type="text" data-card-number placeholder="0000 0000 0000 0000" inputmode="numeric" maxlength="23" autocomplete="off" required>
    </label>
    <input type="hidden" name="card_last4">
    <label>Платёжная система
        <select name="card_brand" required>
            <option value="">Выберите карту</option>
            <?php foreach (CARD_BRANDS as $brand): ?>
                <option value="<?= $brand ?>"><?= $brand ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Срок действия
        <input type="text" name="card_expiry" placeholder="ММ/ГГГГ" inputmode="numeric" maxlength="7" autocomplete="off" required>
    </label>
</div>
