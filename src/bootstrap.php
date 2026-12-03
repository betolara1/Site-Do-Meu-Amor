<?php
declare(strict_types=1);

/**
 * Ponto de partida de todas as páginas: define caminhos, carrega
 * autoload das classes (namespace App\ → src/) e as funções auxiliares.
 */

define('BASE_PATH', dirname(__DIR__));

date_default_timezone_set('America/Sao_Paulo');

spl_autoload_register(static function (string $classe): void {
    $prefixo = 'App\\';
    if (strncmp($classe, $prefixo, strlen($prefixo)) !== 0) {
        return;
    }
    $relativo = str_replace('\\', DIRECTORY_SEPARATOR, substr($classe, strlen($prefixo)));
    $arquivo  = BASE_PATH . '/src/' . $relativo . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

require BASE_PATH . '/src/helpers.php';
