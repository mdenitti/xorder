(function () {
    'use strict';

    // Vul de prijs automatisch in zodra een bestaand product uit het assortiment gekozen wordt (blijft aanpasbaar)
    var form = document.querySelector('[data-shopping-prices]');
    if (!form) return;

    var prices = {};
    try {
        prices = JSON.parse(form.getAttribute('data-shopping-prices') || '{}') || {};
    } catch (err) {
        prices = {};
    }

    var product = form.querySelector('input[name="product"]');
    var price = form.querySelector('[data-shopping-price]');
    if (!product || !price) return;

    function fill() {
        var key = product.value.trim();
        if (Object.prototype.hasOwnProperty.call(prices, key)) {
            price.value = String(prices[key]);
        }
    }

    product.addEventListener('change', fill);
    product.addEventListener('input', fill);
}());
