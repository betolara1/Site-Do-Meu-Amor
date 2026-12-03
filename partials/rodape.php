<?php
/**
 * Rodapé comum + scripts. Variável opcional: $scripts (lista de arquivos em assets/js/).
 */
$scripts = $scripts ?? [];
?>
<footer class="rodape">
    <p class="rodape__mensagem">
        <?= e(config('site.agradecimento')) ?>
        <?= icone('coracao', 'icone rodape__coracao') ?>
        <img class="rodape__traco" src="assets/img/assinatura.svg" alt="" width="120" height="45">
    </p>
    <img class="rodape__ramo" src="assets/img/ramo.svg" alt="" width="120" height="220">
    <p class="rodape__copy">© <?= date('Y') ?> <?= e(config('site.nome')) ?></p>
</footer>


<?php foreach ($scripts as $script): ?>
    <script src="<?= e(asset('js/' . $script)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
