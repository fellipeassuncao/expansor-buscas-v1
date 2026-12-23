<?php

ini_set('max_execution_time', 300); // 5 minutos
ini_set('display_errors', 0);

try {
    require __DIR__ . '/inc/busca.php';
    [, $resposta] = executarBusca($_REQUEST['search'] ?? null, isset($_REQUEST['ChatGPT']));
} catch (\Throwable $e) {
    error_log('Expansor, tela: ' . $e->getMessage());
    $resposta = ["status" => "erro", "mensagem" => "Ocorreu um erro interno. Tente de novo mais tarde.", "termo_pesquisado" => '', "dados" => []];
}
$dados = $resposta['dados'];

// ===============================================
// 3. FUNÇÕES DE EXIBIÇÃO (Accordion)
// ===============================================

function textoComLinks(string $texto): string {
    return preg_replace('~https://[^\s<]*[^\s<.,]~', '<a href="$0" target="_blank">$0</a>', htmlspecialchars($texto));
}

function renderizarBotoesLinks(string $label, array $links) {
    if (empty($links)) return;
    echo '<p class="card-text mb-2"><small class="text-body-secondary">' . htmlspecialchars($label) . ':</small><br>';
    foreach ($links as $nome => $url) {
        echo '<a class="btn btn-primary btn-sm me-2 mt-1" href="' . htmlspecialchars($url) . '" target="_blank">' . htmlspecialchars($nome) . '</a>';
    }
    echo '</p>';
}

function renderizarCardInterno(array $dados) {
    if (isset($dados['status']) && $dados['status'] !== 'sucesso') {
        $classe = $dados['status'] === 'info' ? 'alert-light border' : 'alert-warning';
        echo '<div class="alert ' . $classe . ' mb-0"><strong>' . htmlspecialchars($dados['termo'] ?? '') . ':</strong> ' . textoComLinks($dados['mensagem'] ?? 'Erro desconhecido.') . '</div>';
        return;
    }
    if (empty($dados) || !isset($dados['termo'])) return;

    $termo = htmlspecialchars($dados['termo']);
    $cui = $dados['CUI'] ?? null;
    $definicoes = $dados['definicoes'] ?? [];
    $traducoes = $dados['traducoes'] ?? [];
    $sinonimos = $dados['sinonimos / relacionados'] ?? [];
    $consulta_traducoes = $dados['consulta_traducoes'] ?? '';
    $consulta_sinonimos = $dados['consulta_sinonimos / relacionados'] ?? '';
    $links_traducoes = $dados['links_busca_traducoes'] ?? [];
    $links_sinonimos = $dados['links_busca_sinonimos / relacionados'] ?? [];

    echo '<h5 class="card-title">' . $termo . '</h5>';
    if (!empty($cui)) {
        echo '<p class="card-text text-muted" style="font-size: 0.9em;"><strong>CUI:</strong> ' . htmlspecialchars($cui) . '</p>';
    }

    if (!empty($definicoes)) {
        echo '<h6>Definições</h6><ul>';
        foreach ($definicoes as $idioma => $definicao) {
            if ($idioma === 'Link' && filter_var($definicao, FILTER_VALIDATE_URL)) {
                echo '<li><a href="' . htmlspecialchars($definicao) . '" target="_blank">Ver artigo na Wikipédia</a></li>';
            } else {
                echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . htmlspecialchars($definicao) . '</li>';
            }
        }
        echo '</ul>';
    }

    if (!empty($traducoes)) {
        echo '<h6>Traduções</h6><ul>';
        foreach ($traducoes as $idioma => $listaTraducoes) {
            echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . htmlspecialchars(implode(', ', $listaTraducoes)) . '</li>';
        }
        echo '</ul>';
    }

    if (!empty($sinonimos)) {
        echo '<h6>Sinônimos / Relacionados</h6><ul>';
        foreach ($sinonimos as $idioma => $listaSinonimos) {
            echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . htmlspecialchars(implode(', ', $listaSinonimos)) . '</li>';
        }
        echo '</ul>';
    }
    
    if (!empty($links_traducoes) || !empty($links_sinonimos)) {
         echo '<hr>';
         if (!empty($consulta_traducoes)) {
             echo '<p class="card-text mb-1"><strong>Consulta (Traduções):</strong><br><code style="font-size: 0.85em;">' . htmlspecialchars($consulta_traducoes) . '</code></p>';
         }
         renderizarBotoesLinks('Pesquisar por Traduções', $links_traducoes);
         
         if (!empty($consulta_sinonimos)) {
             echo '<p class="card-text mt-3 mb-1"><strong>Consulta (Sinônimos / Relacionados):</strong><br><code style="font-size: 0.85em;">' . htmlspecialchars($consulta_sinonimos) . '</code></p>';
         }
         renderizarBotoesLinks('Pesquisar por Sinônimos / Relacionados', $links_sinonimos);
    }
}

/** Avisa no título quando a fonte falhou ou não achou nada. */
function etiquetaSituacao(array $dados): string {
    $situacoes = array_column(isset($dados['status']) ? [$dados] : $dados, 'status');
    if (in_array('erro', $situacoes, true)) return '<span class="badge text-bg-warning ms-2">Falhou</span>';
    if (!in_array('sucesso', $situacoes, true)) return '<span class="badge text-bg-light border ms-2">Não encontrado</span>';
    return '';
}

function renderizarItemAccordion(string $titulo, string $id, $dados, bool $aberto = false) {
    if (empty($dados)) return; 
    
    $show = $aberto ? 'show' : '';
    $collapsed = $aberto ? '' : 'collapsed';

    echo '<div class="accordion-item">';
    echo '  <h2 class="accordion-header" id="heading-' . $id . '">';
    echo '    <button class="accordion-button ' . $collapsed . '" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-' . $id . '" aria-expanded="' . ($aberto ? 'true' : 'false') . '" aria-controls="collapse-' . $id . '">';
    echo htmlspecialchars($titulo) . etiquetaSituacao($dados);
    echo '    </button>';
    echo '  </h2>';
    echo '  <div id="collapse-' . $id . '" class="accordion-collapse collapse ' . $show . '" aria-labelledby="heading-' . $id . '" data-bs-parent="#accordionResultados">';
    echo '    <div class="accordion-body">';
    
    if (isset($dados['status'])) {
        renderizarCardInterno($dados);
    } elseif (is_array($dados) && isset($dados[0])) {
        foreach ($dados as $index => $item) {
            echo '<div class="card mb-3">';
            echo '  <div class="card-body">';
            renderizarCardInterno($item);
            echo '  </div>';
            echo '</div>';
            if ($index < count($dados) - 1) {
                echo '<hr class="my-3">';
            }
        }
    }
    
    echo '    </div>'; 
    echo '  </div>'; 
    echo '</div>'; 
}

// ===============================================
// 4. ESTRUTURA HTML E EXIBIÇÃO
// ===============================================
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resultado de busca</title>
    <link rel="shortcut icon" href="inc/images/favicon.ico" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
    
    <?php include_once('inc/header.php'); ?>
    <main class="container pagina">
            
            <div class="bloco parte h-auto d-flex flex-wrap justify-content-between align-items-center gap-2">
                <?php if ($resposta['termo_pesquisado'] !== ''): ?>
                <div>Você pesquisou por <strong><?= htmlspecialchars($resposta['termo_pesquisado']) ?></strong> <span class="text-body-secondary"><?= empty($resposta['tempo_execucao']) ? '' : '(' . htmlspecialchars($resposta['tempo_execucao']) . ')' ?></span></div>
                <?php else: ?>
                <div>Busca não realizada</div>
                <?php endif; ?>
                <a href="index.php" class="btn btn-primary btn-sm">Nova busca</a>
            </div>

            <?php if ($resposta['status'] === 'erro'): ?>
                <div class="alert alert-danger" role="alert"><?= $dados ? htmlspecialchars($resposta['mensagem']) : 'Não foi possível fazer a busca. ' . htmlspecialchars($resposta['mensagem']) ?></div>
            <?php endif; ?>

            <?php if ($dados): ?>
                <div class="accordion" id="accordionResultados">
                
                <?php if (isset($dados['decs_composto'])): // --- MODO BUSCA COMPOSTA --- ?>
                    
                    <?php if (!empty($dados['chatgpt_composto'])): ?><h3 class="h4 mb-3">Resultados de IA (Composto)</h3><?php endif; ?>
                    <?php renderizarItemAccordion("IA - ChatGPT (OpenAI)", "chatgpt_composto", $dados['chatgpt_composto'] ?? null, true); ?>
                    
                    <h3 class="h4 my-3">Tesauros (Busca Exata Composta)</h3>
                    <?php renderizarItemAccordion("MeSH/UMLS (Composto)", "meshComposto", $dados['mesh_umls_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("DECS Exato (Composto)", "decsComposto", $dados['decs_composto'] ?? null); ?>
                    
                    <h3 class="h4 my-3">Busca Ampla (Composta)</h3>
                    <?php renderizarItemAccordion("Wikipedia (Composto)", "wikiComposto", $dados['wikipedia_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("DECS Busca (Palavra-chave)", "decsBuscaComposto", $dados['decs_busca_composto'] ?? null); ?>
                    
                <?php else: // --- MODO BUSCA SIMPLES --- ?>

                    <?php if (!empty($dados['chatgpt'])): ?><h3 class="h4 mb-3">Resultados de IA</h3><?php endif; ?>
                    <?php renderizarItemAccordion("IA - ChatGPT (OpenAI)", "chatgpt", $dados['chatgpt'] ?? null, true); ?>

                    <h3 class="h4 my-3">Tesauros (Busca Exata)</h3>
                    <?php renderizarItemAccordion("MeSH/UMLS Exato", "mesh", $dados['mesh_umls'] ?? null); ?>
                    <?php renderizarItemAccordion("DECS Exato", "decs", $dados['decs'] ?? null); ?>

                    <h3 class="h4 my-3">Busca Ampla</h3>
                    <?php renderizarItemAccordion("DECS Busca (Palavra-chave)", "decsBusca", $dados['decs_busca'] ?? null); ?>
                    <?php renderizarItemAccordion("Wikipedia", "wiki", $dados['wikipedia'] ?? null); ?>

                <?php endif; ?>
                
                </div>
            <?php endif; ?>

    </main>
    <?php include_once('inc/footer.php'); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
    </script>
</body>
</html>