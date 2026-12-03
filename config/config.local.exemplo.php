<?php
/**
 * Copie este arquivo para config.local.php e coloque aqui os dados sensíveis.
 * Ele sobrescreve config.php e fica fora do Git (.gitignore).
 */
return [
    'whatsapp' => [
        'numero' => '5551999998888',
    ],
    'pagamento' => [
        'pix_estatico' => [
            'chave'  => 'seu-email@exemplo.com',
            'cidade' => 'Sua Cidade',
        ],
    ],
];
