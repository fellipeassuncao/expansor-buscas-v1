<?php $paginaAtual = basename($_SERVER['SCRIPT_NAME']); ?>
<header class="barra">
    <div class="container d-flex justify-content-between align-items-center">
        <?php if ($paginaAtual !== 'index.php'): ?>
        <a href="index.php"><img src="inc/images/expansor.png" alt="Expansor de Buscas" height="44"></a>
        <?php endif; ?>
        <nav class="d-inline-flex ms-auto">
            <?php foreach (['index.php' => 'Início', 'sobre.php' => 'Sobre'] as $link => $nome): ?>
            <a href="<?= $link ?>" class="nav-link"<?= $link === $paginaAtual ? ' aria-current="page"' : '' ?>><?= $nome ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
