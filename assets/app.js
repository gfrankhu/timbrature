/* Timbrature — piccoli comportamenti dell'interfaccia (nessuna dipendenza). */
(function () {
    'use strict';

    // Conferma prima di azioni distruttive: <form data-conferma="Testo?">
    document.addEventListener('submit', function (ev) {
        var msg = ev.target.getAttribute('data-conferma');
        if (msg && !window.confirm(msg)) {
            ev.preventDefault();
        }
    });

    // Copia negli appunti: <button data-copia="#idElemento">
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-copia]');
        if (!btn) return;
        var el = document.querySelector(btn.getAttribute('data-copia'));
        if (!el) return;
        var testo = el.value !== undefined ? el.value : el.textContent;
        navigator.clipboard.writeText(testo.trim()).then(function () {
            var orig = btn.textContent;
            btn.textContent = 'Copiato ✓';
            setTimeout(function () { btn.textContent = orig; }, 2000);
        });
    });

    // Stampa: <button data-stampa>
    document.addEventListener('click', function (ev) {
        if (ev.target.closest('[data-stampa]')) window.print();
    });

    // Mostra/nasconde il campo ore quando "giornata intera" è selezionato.
    document.addEventListener('change', function (ev) {
        if (ev.target.matches('[data-giornata-intera]')) {
            var campo = document.querySelector(ev.target.getAttribute('data-giornata-intera'));
            if (campo) campo.disabled = ev.target.checked;
        }
    });
})();

/* QR code generati nel browser: <img data-qr="testo da codificare" alt="..."> */
(function () {
    'use strict';
    if (typeof qrcode !== 'function') return;
    document.querySelectorAll('img[data-qr]').forEach(function (img) {
        var qr = qrcode(0, 'M');
        qr.addData(img.getAttribute('data-qr'));
        qr.make();
        img.src = qr.createDataURL(8, 4);
        img.classList.add('qr');
    });
})();
