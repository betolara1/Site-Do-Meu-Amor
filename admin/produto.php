<?php
declare(strict_types=1);

/** Cadastro e edição de produto. */

require __DIR__ . '/_inicio.php';
exigir_login($auth);

use App\Admin\UploadImagem;

$repo = repositorio_produtos();
$slugOriginal = (string) ($_GET['slug'] ?? $_POST['slug_original'] ?? '');
$existente = $slugOriginal !== '' ? $repo->buscar($slugOriginal) : null;

if ($slugOriginal !== '' && !$existente) {
    flash('Produto não encontrado.', 'erro');
    redirecionar('./');
}

$editando = $existente !== null;
$dados = $existente ?? ['nome' => '', 'descricao' => '', 'preco' => '', 'imagem' => '', 'disponivel' => true];
$precoTexto = $editando ? number_format((float) $dados['preco'], 2, ',', '.') : '';
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados['nome'] = trim((string) ($_POST['nome'] ?? ''));
    $dados['descricao'] = trim((string) ($_POST['descricao'] ?? ''));
    $dados['disponivel'] = isset($_POST['disponivel']);
    $precoTexto = trim((string) ($_POST['preco'] ?? ''));
    $preco = ler_preco($precoTexto);
    $temFotoNova = ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if (!csrf_valido()) {
        $erros[] = 'A página ficou aberta muito tempo. Envie de novo.';
    }
    if ($dados['nome'] === '' || mb_strlen($dados['nome']) > 80) {
        $erros[] = 'Escreva o nome do produto (até 80 letras).';
    }
    if (mb_strlen($dados['descricao']) > 200) {
        $erros[] = 'A descrição pode ter no máximo 200 letras.';
    }
    if ($preco === null) {
        $erros[] = 'Preço inválido. Use o formato 39,90.';
    }
    if (!$editando && !$temFotoNova) {
        $erros[] = 'Escolha uma foto para o produto.';
    }

    if (!$erros && $temFotoNova) {
        try {
            $novaImagem = UploadImagem::salvar($_FILES['foto'], $dados['nome']);
        } catch (RuntimeException $falha) {
            $erros[] = $falha->getMessage();
        }
    }

    if (!$erros) {
        $imagemAntiga = $dados['imagem'];
        $dados['imagem'] = $novaImagem ?? $imagemAntiga;
        $dados['preco'] = $preco;
        $salvo = $repo->salvar($dados, $editando ? $slugOriginal : null);

        if (isset($novaImagem) && $imagemAntiga !== '' && $repo->usosDaImagem($imagemAntiga) === 0) {
            UploadImagem::apagar($imagemAntiga);
        }
        flash($editando ? '“' . $salvo['nome'] . '” foi atualizado!' : '“' . $salvo['nome'] . '” já está na lojinha!');
        redirecionar('./');
    }
}

$tituloPagina = $editando ? 'Editar produto' : 'Novo produto';
require __DIR__ . '/_topo.php';
?>
<a class="voltar" href="./">← Voltar para os produtos</a>

<section class="cartao">
    <h1 class="titulo"><?= $editando ? 'Editar produto' : 'Novo produto' ?></h1>

    <?php if ($erros): ?>
        <div class="aviso aviso--erro" role="alert">
            <?php foreach ($erros as $erro): ?><p><?= e($erro) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="formulario formulario--produto">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?php if ($editando): ?>
            <input type="hidden" name="slug_original" value="<?= e($slugOriginal) ?>">
        <?php endif; ?>

        <div class="foto-campo">
            <label class="foto-campo__area" for="foto">
                <img data-previa src="<?= $dados['imagem'] ? e(img_admin($dados['imagem'])) : '' ?>" alt=""
                     <?= $dados['imagem'] ? '' : 'hidden' ?>>
                <span class="foto-campo__dica" <?= $dados['imagem'] ? 'hidden' : '' ?>>
                    <strong>Toque para escolher a foto</strong><br>JPG, PNG ou WEBP · até 10 MB
                </span>
            </label>
            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-foto <?= $editando ? '' : 'required' ?>>
            <label for="foto" class="botao botao--secundario"><?= $editando ? 'Trocar foto' : 'Escolher foto' ?></label>
            <small>Dica: fotos quadradas ou em pé, com boa luz, ficam mais bonitas no site.</small>
        </div>

        <div class="campos">
            <label class="campo">
                <span>Nome do produto</span>
                <input type="text" name="nome" maxlength="80" value="<?= e($dados['nome']) ?>" placeholder="ex.: Cesto de crochê" required>
            </label>

            <label class="campo">
                <span>Descrição curta <small data-contador-de="descricao"></small></span>
                <textarea name="descricao" id="descricao" rows="3" maxlength="200"
                          placeholder="Uma frase sobre o produto (aparece no card)"><?= e($dados['descricao']) ?></textarea>
            </label>

            <label class="campo campo--preco">
                <span>Preço</span>
                <div class="preco">
                    <span>R$</span>
                    <input type="text" name="preco" inputmode="decimal" value="<?= e($precoTexto) ?>" placeholder="39,90" required>
                </div>
            </label>

            <label class="interruptor">
                <input type="checkbox" name="disponivel" value="1" <?= $dados['disponivel'] ? 'checked' : '' ?>>
                <span class="interruptor__trilho" aria-hidden="true"></span>
                <span>
                    <strong>À venda pelo PIX</strong><br>
                    <small>Desligado: aparece “Sob encomenda” e o botão leva ao WhatsApp.</small>
                </span>
            </label>

            <div class="formulario__botoes">
                <a class="botao botao--secundario" href="./">Cancelar</a>
                <button class="botao botao--principal" type="submit"><?= $editando ? 'Salvar alterações' : 'Cadastrar produto' ?></button>
            </div>
        </div>
    </form>
</section>
<?php require __DIR__ . '/_fim.php'; ?>
