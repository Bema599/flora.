// Номер карты остаётся в браузере: у поля нет name, на сервер уходят только последние 4 цифры.
document.querySelectorAll("[data-card-form]").forEach(function (box) {
    const number = box.querySelector("[data-card-number]");
    const last4 = box.querySelector("[name=card_last4]");
    const brand = box.querySelector("[name=card_brand]");
    const expiry = box.querySelector("[name=card_expiry]");

    number.addEventListener("input", function () {
        const digits = number.value.replace(/\D/g, "").slice(0, 19);
        number.value = digits.replace(/(.{4})(?=.)/g, "$1 ");
        last4.value = digits.length >= 12 ? digits.slice(-4) : "";
        number.setCustomValidity(last4.value ? "" : "Введите номер карты полностью");

        if (/^9417/.test(digits)) brand.value = "Элкарт";
        else if (/^4/.test(digits)) brand.value = "Visa";
        else if (/^(5[1-5]|2[2-7])/.test(digits)) brand.value = "Mastercard";
    });

    expiry.addEventListener("input", function () {
        const digits = expiry.value.replace(/\D/g, "").slice(0, 6);
        expiry.value = digits.length > 2 ? digits.slice(0, 2) + "/" + digits.slice(2) : digits;
    });
});
