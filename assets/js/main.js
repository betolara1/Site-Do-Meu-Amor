/* Alice Lara — interações da página de compra */
(function () {
    'use strict';

    // QR Code do PIX (desenhado no navegador a partir do "copia e cola")
    document.querySelectorAll('[data-pix-qrcode]').forEach(function (el) {
        if (el.querySelector('img') || typeof qrcode !== 'function') return;
        var qr = qrcode(0, 'M');
        qr.addData(el.getAttribute('data-pix-qrcode'));
        qr.make();
        el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    });

    // Botão "Copiar código"
    document.querySelectorAll('[data-copiar]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var alvo = document.querySelector(botao.getAttribute('data-copiar'));
            if (!alvo) return;
            var texto = alvo.value || alvo.textContent;
            var rotulo = botao.querySelector('span') || botao;
            var original = rotulo.textContent;

            function copiado() {
                rotulo.textContent = 'Código copiado!';
                botao.classList.add('copiado');
                setTimeout(function () {
                    rotulo.textContent = original;
                    botao.classList.remove('copiado');
                }, 2500);
            }
            function alternativo() {
                alvo.focus();
                alvo.select();
                try { if (document.execCommand('copy')) copiado(); } catch (e) { /* seleção fica visível */ }
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(texto).then(copiado, alternativo);
            } else {
                alternativo();
            }
        });
    });

    // Seletor de quantidade + total
    var moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    document.querySelectorAll('[data-seletor]').forEach(function (seletor) {
        var campo = seletor.querySelector('input');
        var total = document.querySelector('[data-total]');
        var preco = parseInt(campo.getAttribute('data-preco-centavos'), 10) || 0;
        var min = parseInt(campo.min, 10) || 1;
        var max = parseInt(campo.max, 10) || 10;

        function atualizar(valor) {
            var qtd = Math.min(max, Math.max(min, parseInt(valor, 10) || min));
            campo.value = qtd;
            if (total) total.textContent = moeda.format((preco * qtd) / 100);
        }

        seletor.querySelector('[data-diminuir]').addEventListener('click', function () { atualizar(+campo.value - 1); });
        seletor.querySelector('[data-aumentar]').addEventListener('click', function () { atualizar(+campo.value + 1); });
        campo.addEventListener('change', function () { atualizar(campo.value); });
    });
})();
