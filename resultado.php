<?php

ini_set('max_execution_time', 300); // 5 minutos
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Requerimentos
require_once __DIR__ . '/inc/functions.php'; // (Necessário apenas para o Parser)

$resultParserExists = Parser::parserQueryExists($_REQUEST);

// ===============================================
// 1. FUNÇÃO AUXILIAR PARA CONSUMIR A API
// ===============================================
function consumirApiLocal(array $request_data): array {
    $query_params = http_build_query($request_data);
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = dirname($_SERVER['PHP_SELF'] ?? '');
    $path = rtrim($path, '/');
    $api_url = "http://{$host}{$path}/api.php?{$query_params}";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 290); // 10 segundos a menos que o max_execution_time
    
    $json_data = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($json_data === FALSE || !empty($error)) {
        return ["status" => "erro", "mensagem" => "Falha ao conectar à API local ({$api_url}). Erro cURL: " . $error];
    }
    
    $data = json_decode($json_data, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ["status" => "erro", "mensagem" => "Erro ao decodificar JSON da API: " . json_last_error_msg() . " | Resposta: " . substr($json_data, 0, 200)];
    }
    return $data;
}

// ===============================================
// 2. CONSUMO DA API E PREPARAÇÃO
// ===============================================
$dados_api = [];
if ($resultParserExists) {
    $dados_api = consumirApiLocal($_REQUEST);
    if (isset($dados_api['status']) && $dados_api['status'] === 'erro') {
        $erro_api = $dados_api['mensagem'];
    } else {
        $erro_api = null;
    }
} else {
    $erro_api = "Nenhum termo de busca informado.";
}

$termo_pesquisado = $dados_api['termo_pesquisado'] ?? $_REQUEST['search'] ?? '';
$tempo_execucao = $dados_api['tempo_execucao'] ?? 'N/A';
$dados = $dados_api['dados'] ?? [];

$termos_separados = Parser::parserQuery($_REQUEST);
$is_busca_composta = count($termos_separados) > 1;


// ===============================================
// 3. FUNÇÕES DE EXIBIÇÃO (Accordion)
// ===============================================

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
        echo '<div class="alert alert-warning mb-0"><strong>Termo:</strong> ' . htmlspecialchars($dados['termo'] ?? 'N/A') . '<br><strong>Mensagem:</strong> ' . htmlspecialchars($dados['mensagem'] ?? 'Erro desconhecido.') . '</div>';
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
            } elseif (strlen($idioma) < 4) { // Assume que é uma descrição do Wikidata (ex: 'en', 'pt')
                echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . htmlspecialchars($definicao) . '</li>';
            } else {
                if (strip_tags($definicao) !== $definicao) {
                    echo '<li>' . $definicao . '</li>'; 
                } else {
                    echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . htmlspecialchars($definicao) . '</li>';
                }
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

function renderizarItemAccordion(string $titulo, string $id, $dados, bool $aberto = false) {
    if (empty($dados)) return; 
    
    $show = $aberto ? 'show' : '';
    $collapsed = $aberto ? '' : 'collapsed';

    echo '<div class="accordion-item">';
    echo '  <h2 class="accordion-header" id="heading-' . $id . '">';
    echo '    <button class="accordion-button ' . $collapsed . '" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-' . $id . '" aria-expanded="' . ($aberto ? 'true' : 'false') . '" aria-controls="collapse-' . $id . '">';
    echo htmlspecialchars($titulo);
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
    
    <?php include_once('inc/header_secondary.php'); ?>
    <div class="container my-4">
        <main>         
            
            <?php if ($resultParserExists): ?>

            <div class="alert alert-info" role="alert">
                Você pesquisou por: <strong><?= htmlspecialchars($termo_pesquisado) ?></strong>
                <span class="float-end">Tempo de execução da API: <?= $tempo_execucao ?>s</span>
            </div>
            
            <?php if ($erro_api): ?>
                <div class="alert alert-danger" role="alert">
                    <strong>Erro Fatal:</strong> <?= htmlspecialchars($erro_api) ?>
                </div>
            <?php else: ?>

                <div class="accordion" id="accordionResultados">
                
                <?php if ($is_busca_composta): // --- MODO BUSCA COMPOSTA --- ?>
                    
                    <h3 class="h4 mb-3">Resultados de IA (Composto)</h3>
                    <?php renderizarItemAccordion("IA - ChatGPT (OpenAI)", "chatgpt_composto", $dados['chatgpt_composto'] ?? null, true); ?>
                    <?php renderizarItemAccordion("IA - Grok (x.ai)", "grok_composto", $dados['grok_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("IA - Mistral (Local)", "mistral_composto", $dados['mistral_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("IA - Llama (Local)", "llama_composto", $dados['llama_composto'] ?? null); ?>
                    
                    <h3 class="h4 my-3">Tesauros (Busca Exata Composta)</h3>
                    <?php renderizarItemAccordion("MeSH/UMLS (Composto)", "meshComposto", $dados['mesh_umls_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("DECS Exato (Composto)", "decsComposto", $dados['decs_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("AGROVOC (Composto)", "agrovocComposto", $dados['agrovoc_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("Tesauro da UNESCO (Composto)", "unescoComposto", $dados['unesco_composto'] ?? null); ?>
                    
                    <h3 class="h4 my-3">Fontes de Descoberta (Composto)</h3>
                    <?php renderizarItemAccordion("Wikidata (Composto)", "wikidataComposto", $dados['wikidata_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("Wikipedia (Composto)", "wikiComposto", $dados['wikipedia_composto'] ?? null); ?>
                    <?php renderizarItemAccordion("DECS Busca (Palavra-chave)", "decsBuscaComposto", $dados['decs_busca_composto'] ?? null); // <-- ADICIONADO ?>
                    
                <?php else: // --- MODO BUSCA SIMPLES --- ?>

                    <h3 class="h4 mb-3">Resultados de IA</h3>
                    <?php renderizarItemAccordion("IA - ChatGPT (OpenAI)", "chatgpt", $dados['chatgpt'] ?? null, true); ?>
                    <?php renderizarItemAccordion("IA - Grok (x.ai)", "grok", $dados['grok'] ?? null); ?>
                    <?php renderizarItemAccordion("IA - Mistral (Local)", "mistral", $dados['mistral'] ?? null); ?>
                    <?php renderizarItemAccordion("IA - Llama (Local)", "llama", $dados['llama'] ?? null); ?>

                    <h3 class="h4 my-3">Tesauros (Busca Exata)</h3>
                    <?php renderizarItemAccordion("MeSH/UMLS Exato", "mesh", $dados['mesh_umls'] ?? null); ?>
                    <?php renderizarItemAccordion("DECS Exato", "decs", $dados['decs'] ?? null); ?>
                    <?php renderizarItemAccordion("AGROVOC", "agrovoc", $dados['agrovoc'] ?? null); ?>
                    <?php renderizarItemAccordion("Tesauro da UNESCO", "unesco", $dados['unesco'] ?? null); ?>

                    <h3 class="h4 my-3">Fontes de Descoberta (Busca Ampla)</h3>
                    <?php renderizarItemAccordion("Wikidata (Desambiguador)", "wikidata", $dados['wikidata'] ?? null); ?>
                    <?php renderizarItemAccordion("DECS Busca (Palavra-chave)", "decsBusca", $dados['decs_busca'] ?? null); ?>
                    <?php renderizarItemAccordion("Wikipedia", "wiki", $dados['wikipedia'] ?? null); ?>

                <?php endif; ?>
                
                </div> <?php 
                $erros_processamento = array_filter($dados, function($key) {
                    return strpos($key, '_processamento') !== false;
                }, ARRAY_FILTER_USE_KEY);
                
                if (!empty($erros_processamento)):
                ?>
                <h4 class="mt-4">Erros de Processamento</h4>
                <div class="alert alert-danger">
                    <ul>
                    <?php foreach ($erros_processamento as $key => $erro): ?>
                        <li><strong><?= htmlspecialchars(str_replace('_processamento', '', $key)) ?>:</strong> <?= htmlspecialchars($erro['mensagem'] ?? 'Erro desconhecido') ?></li>
                    <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

            <?php endif; ?>

            <?php else: ?>

            <div class="alert alert-warning" role="alert">
                <h4 class="alert-heading">Não foi informado nenhum termo de busca</h4>
                <p>Você pode refazer sua busca usando o formulário <a href="index.php">na página inicial</a>.</p>
                <hr>
                <a href="index.php" class="btn btn-primary">Voltar ao Início</a>
            </div>

            <?php endif; ?>

        </main>
        <?php include_once('inc/footer.php'); ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
    </script>
</body>
</html>