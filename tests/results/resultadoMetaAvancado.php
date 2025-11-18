<?php

ini_set("default_socket_timeout", 24000);

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/inc/functions.php';

use ModelflowAi\Ollama\Ollama;

// Create a client instance
$client = Ollama::client();

// Use the client
$chat = $client->chat();
// $completion = $client->completion();
// $embeddings = $client->embeddings();

?>

<!doctype html>
<html lang="pt-BR"> <!-- Alterado para português do Brasil -->

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resultado de busca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>

<body>
    <?php include_once('inc/header.php'); ?>
    <div class="container">
        <main>
            <h3>Analisador de artigos usando Inteligência Artificial (Llama 3.1)</h3>
            <div class="card mb-3">
                <div class="card-body">


                    <p><b>Resumo:</b>
                        <?php

                        // Example usage of chat
                        $chatResponse = $chat->create([
                            'model' => 'llama3.1',
                            'messages' => [['role' => 'user', 'content' => 'Responda em Português sobre o que é o texto?:  ' . $_REQUEST['userInput'] . '']],
                        ]);
                        echo $chatResponse->message->content . \PHP_EOL;
                        ?>
                    </p>
                    <h5>Palavras chaves:</h5>
                    <?php
                    // Example usage of chat
                    $chatResponse2 = $chat->create([
                        'model' => 'llama3.1',
                        'messages' => [['role' => 'user', 'content' => 'Liste as 3 principais palavras chave. Responda em Português:' . $_REQUEST['userInput'] . '. Não é preciso incluir uma definição']],
                    ]);
                    echo $chatResponse2->message->content . \PHP_EOL;

                    ?>
                    <br /><br />
                    
                    <?php
                    // Example usage of chat
                    $chatResponse3 = $chat->create([
                        'model' => 'llama3.1',
                        'messages' => [['role' => 'user', 'content' => 'Liste as 3 principais palavras chave. ' . $_REQUEST['userInput'] . ' em uma lista separada por |, sem incluir o idioma, somente a lista dos resultados. Não é preciso incluir uma definição. Responda somente a lista']],
                    ]);
                    $traducoes = explode('|', $chatResponse3->message->content);
                    echo 'Pesquisar nas seguintes fontes por idioma: ';
                    echo '<a href="https://search.scielo.org/?q=' . implode(" OR ", $traducoes) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> - ';
                    echo '<a href="https://pubmed.ncbi.nlm.nih.gov/?term=' . implode(' OR ', $traducoes) . '" target="_blank">Pubmed</a> - ';
                    echo '<a href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . implode(' OR ', $traducoes) . '" target="_blank">Scopus</a> - ';
                    echo '<a href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=&quot;' . implode('&quot; OR &quot;', $traducoes) . '&quot;" target="_blank">BVS (Biblioteca Virtual em Saúde)</a>';
                    ?>
                    
                    <h5>Classificação por tópicos:</h5>
                    <?php
                    // Classificação por tópicos
                    $chatResponseTopics = $chat->create([
                        'model' => 'llama3.1',
                        'messages' => [
                            ['role' => 'user', 'content' => 'Classifique o seguinte texto em tópicos principais: ' . $_REQUEST['userInput'] . '. Responda apenas com os tópicos separados por vírgulas.']
                        ],
                    ]);
                    $topics = explode(',', $chatResponseTopics->message->content);
                    echo implode(", ", $topics) . "<br>";
                    ?>
                    
                    <h5>Avaliação da qualidade (clareza, originalidade e relevancia):</h5>
                    <p>Escala liquert de 0 a 10, sendo 0 para menor classificação e 10 para maior classificação</p>
                    <?php
                    // Avaliação da qualidade
                    $chatResponseQuality = $chat->create([
                        'model' => 'llama3.1',
                        'messages' => [
                            ['role' => 'user', 'content' => 'Avalie a qualidade do seguinte texto com base nos critérios de clareza, originalidade e relevância. Atribua uma nota de 0 a 10 para cada critério e justifique brevemente: ' . $_REQUEST['userInput']]
                        ],
                    ]);
                    $qualityEvaluation = $chatResponseQuality->message->content;
                    echo nl2br($qualityEvaluation) . "<br>";
                    ?>
                    
                    <h5>Identificação de lacunas e oportunidades:</h5>
                    <?php
                    // Identificação de lacunas e oportunidades
                    $chatResponseGaps = $chat->create([
                        'model' => 'llama3.1',
                        'messages' => [
                            ['role' => 'user', 'content' => 'Identifique lacunas no seguinte texto e sugira oportunidades de pesquisa futura: ' . $_REQUEST['userInput']]
                        ],
                    ]);
                    $gapsAndOpportunities = $chatResponseGaps->message->content;
                    echo nl2br($gapsAndOpportunities) . "<br>";
                    ?>
                    
                </div>
            </div>


        </main>
        <?php include_once('inc/footer.php'); ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
    </script>
</body>

</html>