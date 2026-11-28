// JavaScript voor de feature van menu (feestelijke menukaart). Geen inline JS in de pagina.
// Zonder JavaScript werkt alles ook: dan zijn alle formulieren gewoon zichtbaar.
(function () {
    'use strict';

    var app = document.querySelector('.menu-app');
    if (!app) {
        return;
    }
    // Vanaf nu mag de CSS formulieren verbergen (zie .menu-js in style.css)
    app.classList.add('menu-js');

    // ---------- Aanpassen: formulier onder een rij openen en sluiten ----------
    function zetBewerk(id, open) {
        var formulier = document.getElementById(id);
        var knop = app.querySelector('[data-menu-bewerk="' + id + '"]');
        if (!formulier) {
            return;
        }
        formulier.hidden = !open;
        if (knop) {
            knop.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (open) {
            var eersteVeld = formulier.querySelector('input[name="naam"]');
            if (eersteVeld) {
                eersteVeld.focus();
            }
        }
    }

    Array.prototype.forEach.call(app.querySelectorAll('[data-menu-bewerk]'), function (knop) {
        var id = knop.getAttribute('data-menu-bewerk');
        zetBewerk(id, false);
        knop.addEventListener('click', function () {
            zetBewerk(id, knop.getAttribute('aria-expanded') !== 'true');
        });
    });

    Array.prototype.forEach.call(app.querySelectorAll('[data-menu-sluit]'), function (knop) {
        knop.addEventListener('click', function () {
            var id = knop.getAttribute('data-menu-sluit');
            zetBewerk(id, false);
            var bewerkKnop = app.querySelector('[data-menu-bewerk="' + id + '"]');
            if (bewerkKnop) {
                bewerkKnop.focus();
            }
        });
    });

    // ---------- Tabbladen in het paneel "Toevoegen" ----------
    var tabs = app.querySelectorAll('[data-menu-tab]');

    function kiesTab(naam) {
        Array.prototype.forEach.call(tabs, function (tab) {
            tab.setAttribute('aria-selected', tab.getAttribute('data-menu-tab') === naam ? 'true' : 'false');
        });
        Array.prototype.forEach.call(app.querySelectorAll('[data-menu-paneel]'), function (paneel) {
            paneel.hidden = paneel.getAttribute('data-menu-paneel') !== naam;
        });
    }

    if (tabs.length > 0) {
        var gekozen = app.querySelector('[data-menu-tab][aria-selected="true"]') || tabs[0];
        kiesTab(gekozen.getAttribute('data-menu-tab'));
        Array.prototype.forEach.call(tabs, function (tab) {
            tab.addEventListener('click', function () {
                kiesTab(tab.getAttribute('data-menu-tab'));
            });
        });
    }

    // ---------- Bevestiging voor een item van de kaart verwijderd wordt ----------
    Array.prototype.forEach.call(app.querySelectorAll('form[data-menu-bevestig]'), function (formulier) {
        formulier.addEventListener('submit', function (gebeurtenis) {
            if (!window.confirm(formulier.getAttribute('data-menu-bevestig'))) {
                gebeurtenis.preventDefault();
            }
        });
    });

    // ---------- Afdrukken: de print-CSS in style.css toont enkel de kaart ----------
    var afdrukknop = document.getElementById('menu-afdrukken');
    if (afdrukknop) {
        afdrukknop.addEventListener('click', function () {
            window.print();
        });
    }
})();
