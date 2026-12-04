<?php
/**
 * Catálogo INICIAL de produtos.
 *
 * >>> Depois do primeiro acesso ao site, os produtos passam a ser gerenciados
 * >>> pelo painel (/admin) e ficam salvos em storage/produtos.json.
 * >>> Alterar este arquivo depois disso não muda mais o site.
 *
 * Para adicionar um produto, copie um bloco [ ... ] e ajuste:
 *  - slug:       identificador único, sem espaços nem acentos (vai na URL)
 *  - nome:       nome exibido no card
 *  - descricao:  frase curta (até ~120 caracteres fica melhor no card)
 *  - preco:      em reais, com ponto decimal (ex.: 39.90)
 *  - imagem:     caminho da foto dentro de assets/img/produtos/ (ideal: quadrada ou 9:10, 800px)
 *  - disponivel: false mostra "Sob encomenda" e troca o botão de PIX pelo WhatsApp
 *
 * ATENÇÃO: preços e descrições abaixo são de exemplo — troque pelos reais.
 */

return [
    [
        'slug'       => 'jogo-americano-croche',
        'nome'       => 'Jogo Americano em Crochê',
        'descricao'  => 'Feito à mão, ponto a ponto, para deixar a mesa mais aconchegante.',
        'preco'      => 45.00,
        'imagem'     => 'assets/img/produtos/jogo-americano-croche.jpg',
        'disponivel' => true,
    ],
    [
        'slug'       => 'ecobag-personalizada',
        'nome'       => 'Ecobag Personalizada',
        'descricao'  => 'Bolsa de algodão com estampa pintada à mão. Leve e cabe tudo.',
        'preco'      => 39.90,
        'imagem'     => 'assets/img/produtos/ecobag-personalizada.jpg',
        'disponivel' => true,
    ],
    [
        'slug'       => 'scrunchie-tecido',
        'nome'       => 'Scrunchie de Tecido',
        'descricao'  => 'Prende o cabelo sem marcar e ainda deixa o look mais delicado.',
        'preco'      => 15.00,
        'imagem'     => 'assets/img/produtos/scrunchie-tecido.jpg',
        'disponivel' => true,
    ],
    [
        'slug'       => 'cesto-organizacional',
        'nome'       => 'Cesto Organizacional',
        'descricao'  => 'Cesto de fio de malha para organizar a casa com charme.',
        'preco'      => 59.90,
        'imagem'     => 'assets/img/produtos/cesto-organizacional.jpg',
        'disponivel' => true,
    ],
];
