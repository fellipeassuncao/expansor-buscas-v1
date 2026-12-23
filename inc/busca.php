<?php
// Busca usada pela tela (resultado.php) e pela API (api.php).

$autoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoload)) require_once $autoload;
require_once __DIR__ . '/functions.php';
if (is_file(__DIR__ . '/config.php')) require_once __DIR__ . '/config.php';

if (!defined('MESH_API_KEY')) define('MESH_API_KEY', '');
if (!defined('OPENAI_API_KEY')) define('OPENAI_API_KEY', '');

/**
 * Consulta todas as fontes. A falha de uma não impede as outras.
 * Devolve [código HTTP, resposta].
 */
function executarBusca($busca, bool $usarChatGPT): array
{
    $inicio = microtime(true);
    $resposta = [
        "status" => "sucesso",
        "mensagem" => "Consulta realizada com sucesso.",
        "termo_pesquisado" => is_string($busca) ? trim($busca) : '',
        "tempo_execucao" => null,
        "dados" => [],
    ];
    $recusar = fn(string $mensagem) => [400, ["status" => "erro", "mensagem" => $mensagem] + $resposta];

    if ($busca !== null && !is_string($busca)) return $recusar("O parâmetro 'search' deve ser um texto.");
    if (!preg_match('//u', (string) $busca)) return $recusar("O parâmetro 'search' deve estar em UTF-8.");
    $termos = Parser::separarTermos((string) $busca);
    if (!$termos) return $recusar("Informe ao menos um termo de busca no parâmetro 'search'.");

    $consultas = [
        'mesh_umls' => 'buscarMesh',
        'decs' => [DadosExternos::class, 'exatoDECSAPI'],
        'wikipedia' => [DadosExternos::class, 'WikipediaAPI'],
        'decs_busca' => [DadosExternos::class, 'DECSBuscaAPI'],
    ];
    if ($usarChatGPT) $consultas['chatgpt'] = 'buscarChatGPT';

    $sufixo = count($termos) > 1 ? '_composto' : '';
    $total = $falhas = 0;
    foreach ($consultas as $fonte => $consulta) {
        $resultados = [];
        foreach ($termos as $termo) {
            try {
                $resultado = $consulta($termo);
            } catch (\Throwable $e) {
                $resultado = ["status" => "erro", "termo" => $termo, "mensagem" => mensagemErro($e, $fonte)];
            }
            $total++;
            if (($resultado['status'] ?? '') === 'erro') $falhas++;
            // A busca ampla do DeCS já devolve uma lista.
            $resultados = array_merge($resultados, isset($resultado['status']) ? [$resultado] : $resultado);
        }
        $resposta['dados'][$fonte . $sufixo] = ($sufixo || $fonte === 'decs_busca') ? $resultados : $resultados[0];
    }

    $codigo = 200;
    if ($falhas === $total) {
        $codigo = 502;
        $resposta['status'] = 'erro';
        $resposta['mensagem'] = 'Nenhuma fonte respondeu. Veja a mensagem de cada uma.';
    } elseif ($falhas) {
        $resposta['mensagem'] = 'Consulta realizada, mas houve falha em ao menos uma fonte. Veja a mensagem dela.';
    }
    $resposta['tempo_execucao'] = number_format(microtime(true) - $inicio, 1, '.', '') . 's';
    return [$codigo, $resposta];
}

function buscarMesh(string $termo): array
{
    $umls = new UMLSMeSHService(MESH_API_KEY);
    $cui = $umls->buscarCUI($termo);
    return $cui
        ? ProcessaRegistros::processarMeshTermo($umls, $termo, $cui)
        : ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado no MeSH."];
}

function buscarChatGPT(string $termo): array
{
    $chave = trim((string) OPENAI_API_KEY);
    if ($chave === '') {
        throw new Exception("Chave não informada. Preencha OPENAI_API_KEY em inc/config.php. Crie a chave em https://platform.openai.com/api-keys");
    }
    if (!class_exists('OpenAI')) {
        throw new Exception("Faltam as dependências do ChatGPT. Execute composer install na pasta da ferramenta.");
    }
    $cliente = OpenAI::factory()
        ->withApiKey($chave)
        ->withHttpClient(new GuzzleHttp\Client(['connect_timeout' => 5, 'timeout' => 120]))
        ->make();
    $resultado = $cliente->chat()->create([
        'model' => 'gpt-4o-mini',
        'messages' => [
            ['role' => 'system', 'content' => 'Você é um assistente especialista...'],
            ['role' => 'user', 'content' => gerarPromptIA($termo)],
        ],
    ]);
    return processarRespostaIA((string) ($resultado->choices[0]->message->content ?? ''), $termo, "ChatGPT");
}

/**
 * Mensagem de erro para o usuário. Detalhes de erros imprevistos vão só para o log do PHP.
 */
function mensagemErro(\Throwable $e, string $fonte): string
{
    if (get_class($e) === 'Exception') return $e->getMessage(); // já escrita para o usuário
    if ($fonte === 'chatgpt') return mensagemErroChatGPT($e);
    error_log("Expansor, fonte {$fonte}: " . $e->getMessage());
    return "Ocorreu um erro inesperado nesta fonte. Tente de novo mais tarde.";
}

function gerarPromptIA(string $termo_individual): string {
    $lista_idiomas_mesh = "Inglês, Espanhol, Francês, Português, Alemão, Italiano, Holandês, Russo, Chinês, Japonês, Coreano, Tcheco, Polonês, Turco, Dinamarquês, Finlandês, Húngaro, Norueguês, Sueco, Grego, Croata, Árabe, Basco, Estoniano, Hebraico, Islandês, Letão, Lituano, Ucraniano";
    return '
        Considere o termo "' . $termo_individual . '" no contexto de um tesauro da área médica como o MeSH, focando em termos biomédicos.
        
        Retorne a resposta EXATAMENTE no seguinte formato, sem explicações extras, introduções ou marcadores que não sejam os especificados:
        
        ### Definições
        Liste em linhas separadas (usando o formato "Idioma: Definição"), as definições relevantes para os seguintes idiomas: ' . $lista_idiomas_mesh . '.
        
        ### Traduções
        Liste em linhas separadas (usando o formato "Idioma: Tradução"), as traduções do termo para os seguintes idiomas: ' . $lista_idiomas_mesh . '.
        
        ### Sinônimos / Relacionados
        Liste em linhas separadas (usando o formato "Idioma: Termo 1, Termo 2"), os sinônimos e termos relacionados (RT/ET) para os seguintes idiomas: ' . $lista_idiomas_mesh . '.

        ### Consulta por traduções
        Liste APENAS os termos da seção ### Traduções, separados por " OR ".

        ### Consulta por termos relacionados
        Liste APENAS os termos da seção ### Sinônimos / Relacionados, separados por " OR ".
    ';
}

function processarRespostaIA(string $resposta_bruta, string $termo_busca, string $ia_nome): array 
{
    $dados_ia = [
        "status" => "sucesso", "termo" => $termo_busca, "definicoes" => [], "traducoes" => [],
        "sinonimos / relacionados" => [], "consulta_traducoes" => "", "consulta_sinonimos / relacionados" => "",
        "links_busca_traducoes" => [], "links_busca_sinonimos / relacionados" => []
    ];
    if (preg_match('/### Definições\s*(.*?)\s*(### Traduções|### Sinônimos \/ Relacionados)/s', $resposta_bruta, $defMatches)) {
        $linhas_def = array_filter(explode("\n", trim($defMatches[1])));
        foreach ($linhas_def as $linha) {
            if (preg_match('/^\s*\*?\s*([\w\s]+):\s*(.+)$/i', trim($linha), $partes)) {
                $dados_ia['definicoes'][trim($partes[1])] = trim($partes[2]);
            }
        }
    }
    if (preg_match('/### Traduções\s*(.*?)\s*(### Sinônimos \/ Relacionados|### Consulta por traduções)/s', $resposta_bruta, $tradMatches)) {
        $linhas_trad = array_filter(explode("\n", trim($tradMatches[1])));
        foreach ($linhas_trad as $linha) {
            if (preg_match('/^\s*\*?\s*([\w\s]+):\s*(.+)$/i', trim($linha), $partes)) {
                $dados_ia['traducoes'][trim($partes[1])][] = trim($partes[2]); 
            }
        }
    }
    if (preg_match('/### Sinônimos \/ Relacionados\s*(.*?)\s*### Consulta por traduções/s', $resposta_bruta, $synMatches)) {
        $linhas_syn = array_filter(explode("\n", trim($synMatches[1])));
        foreach ($linhas_syn as $linha) {
            if (preg_match('/^\s*\*?\s*([\w\s()]+):\s*(.+)$/i', trim($linha), $partes)) {
                $idioma = trim($partes[1]);
                $termos_relacionados = preg_split('/(,\s*|\s+OR\s+)/i', trim($partes[2]));
                $termos_limpos = array_map('trim', $termos_relacionados);
                foreach ($termos_limpos as $t) {
                    if (!empty($t)) $dados_ia['sinonimos / relacionados'][$idioma][] = $t;
                }
            }
        }
    }
    if (preg_match('/### Consulta por traduções\s*(.*?)\s*### Consulta por termos relacionados/s', $resposta_bruta, $queryTradMatches)) {
        $termo_string = trim(preg_replace('/\s+OR\s+/', ' OR ', trim($queryTradMatches[1])), ' |OR');
        $dados_ia['consulta_traducoes'] = $termo_string;
        $dados_ia['links_busca_traducoes'] = ProcessaRegistros::gerarLinksBusca($termo_string);
    }
    if (preg_match('/### Consulta por termos relacionados\s*(.+)/s', $resposta_bruta, $querySynMatches)) {
         $termo_string = trim(preg_replace('/\s+OR\s+/', ' OR ', trim($querySynMatches[1])), ' |OR');
         $dados_ia['consulta_sinonimos / relacionados'] = $termo_string;
         $dados_ia['links_busca_sinonimos / relacionados'] = ProcessaRegistros::gerarLinksBusca($termo_string);
    }
    if (empty($dados_ia['traducoes'])) {
        throw new UnexpectedValueException('Resposta fora do formato pedido.');
    }
    return $dados_ia;
}
