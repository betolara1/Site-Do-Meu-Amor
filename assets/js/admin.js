/* Painel — confirmação de exclusão, prévia da foto e contador da descrição */
(function () {
    'use strict';

    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            if (!window.confirm(form.getAttribute('data-confirmar'))) evento.preventDefault();
        });
    });

    var campoFoto = document.querySelector('[data-foto]');
    var previa = document.querySelector('[data-previa]');
    if (campoFoto && previa) {
        campoFoto.addEventListener('change', function () {
            var arquivo = campoFoto.files && campoFoto.files[0];
            if (!arquivo) return;
            if (arquivo.size > 10 * 1024 * 1024) {
                alert('Essa foto tem mais de 10 MB. Escolha uma menor.');
                campoFoto.value = '';
                return;
            }
            previa.src = URL.createObjectURL(arquivo);
            previa.hidden = false;
            var dica = document.querySelector('.foto-campo__dica');
            if (dica) dica.hidden = true;
        });
    }

    document.querySelectorAll('[data-contador-de]').forEach(function (contador) {
        var campo = document.getElementById(contador.getAttribute('data-contador-de'));
        if (!campo) return;
        var atualizar = function () { contador.textContent = '(' + campo.value.length + '/' + campo.maxLength + ')'; };
        campo.addEventListener('input', atualizar);
        atualizar();
    });

    // evita envio duplo (clique duas vezes no botão)
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            if (evento.defaultPrevented) return;
            var botao = form.querySelector('button[type=submit]:not([name])');
            if (botao) setTimeout(function () { botao.disabled = true; }, 0);
        });
    });
})();
