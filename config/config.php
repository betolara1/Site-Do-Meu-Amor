<?php
/**
 * Configurações do site Alice Lara.
 * Tudo o que muda com frequência (textos, links, WhatsApp, PIX) fica aqui.
 * Os produtos ficam em config/produtos.php.
 */

return [

    'site' => [
        'nome'          => 'Alice Lara',
        'slogan'        => ['Leveza na rotina', 'Criatividade nos detalhes'],
        'boas_vindas'   => 'Oi! Seja bem-vindo(a)!',
        'apresentacao'  => 'Aqui você encontra um pouquinho da minha vida, meu trabalho e tudo o que compartilho por aqui',
        'agradecimento' => 'Obrigada por estar aqui!',

        // Endereço público do site (usado nas prévias de link do WhatsApp/Instagram)
        'url'           => 'https://alicelara.com.br',
        'descricao_seo' => 'Alice Lara — leveza na rotina e criatividade nos detalhes. Conheça meus produtos feitos à mão e compre via PIX.',
    ],

    // Links das redes. Deixe vazio ('') para esconder o botão.
    'redes' => [
        'instagram' => 'https://www.instagram.com/SEU_USUARIO',
        'tiktok'    => 'https://www.tiktok.com/@SEU_USUARIO',
        'youtube'   => 'https://www.youtube.com/@SEU_CANAL',
    ],

    'whatsapp' => [
        // Só números: 55 + DDD + número. Ex.: 5551999998888
        'numero'          => '5500000000000',
        'mensagem_padrao' => 'Olá, Alice! Vim pelo site e queria tirar uma dúvida 😊',
    ],

    'loja' => [
        'quantidade_maxima'  => 10,
        // Aparece na tela de compra, abaixo do botão de gerar o PIX
        'observacao_compra'  => 'Entrega ou retirada são combinadas pelo WhatsApp depois do pagamento.',
    ],

    'pagamento' => [
        /*
         * Qual forma de pagamento usar:
         *  - 'pix_estatico' → PIX direto na sua chave (QR Code + copia e cola),
         *                     sem intermediário; a cliente envia o comprovante no WhatsApp.
         *  - futuramente 'mercado_pago' ou 'stripe' (ver README.md → "Trocar o PIX por um gateway").
         */
        'gateway' => 'pix_estatico',

        'pix_estatico' => [
            // Chave PIX. Formatos aceitos:
            //   CPF/CNPJ só números, e-mail, celular no formato +5551999998888 ou chave aleatória.
            'chave'     => '',
            // Nome de quem recebe (até 25 letras, sem acento) e cidade (até 15 letras).
            'recebedor' => 'Alice Lara',
            'cidade'    => '',
        ],
    ],
];
