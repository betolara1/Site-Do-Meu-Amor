<?php
declare(strict_types=1);

/** Ações rápidas da lista: excluir, mover e marcar disponível/sob encomenda. */

require __DIR__ . '/_inicio.php';
exigir_login($auth);

use App\Admin\UploadImagem;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
    flash('A página ficou aberta muito tempo. Tente de novo.', 'erro');
    redirecionar('./');
}

$repo = repositorio_produtos();
$slug = (string) ($_POST['slug'] ?? '');
$produto = $repo->buscar($slug);

if (!$produto) {
    flash('Produto não encontrado.', 'erro');
    redirecionar('./');
}

switch ((string) ($_POST['acao'] ?? '')) {
    case 'excluir':
        $repo->excluir($slug);
        if ($repo->usosDaImagem($produto['imagem']) === 0) {
            UploadImagem::apagar($produto['imagem']);
        }
        flash('“' . $produto['nome'] . '” foi excluído.');
        break;
    case 'subir':
        $repo->mover($slug, -1);
        break;
    case 'descer':
        $repo->mover($slug, 1);
        break;
    case 'disponivel':
        $repo->alternarDisponivel($slug);
        flash(($produto['disponivel'] ?? true)
            ? '“' . $produto['nome'] . '” agora aparece como sob encomenda.'
            : '“' . $produto['nome'] . '” voltou a ser vendido pelo PIX.');
        break;
}

redirecionar('./');
