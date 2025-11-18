<?php
// ===============================================
// 1. CONFIGURAÇÃO DA API E HEADERS
// ===============================================

ini_set('max_execution_time', 300); // 5 minutos
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *"); 

$status_code = 200;
$resposta_api = [
    "status" => "sucesso",
    "mensagem" => "Consulta realizada com sucesso.",
    "termo_pesquisado" => null,
    "tempo_execucao" => null,
    "dados" => []
];

// ===============================================
// 2. INCLUDES E AUTOLOADS
// ===============================================

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/inc/functions.php'; 
require('inc/config.php'); 

if (!defined('MESH_API_KEY')) define('MESH_API_KEY', '');
if (!defined('OPENAI_API_KEY')) define('OPENAI_API_KEY', '');
if (!defined('GROK_API_KEY')) define('GROK_API_KEY', '');

// ===============================================
// 3. COLETA E VALIDAÇÃO
// ===============================================

$termo_busca = isset($_REQUEST['search']) ? trim($_REQUEST['search']) : '';
// O padrão agora é 'Multidisciplinar' se nenhuma área for especificada.
$area_busca = isset($_REQUEST['area']) ? $_REQUEST['area'] : 'Multidisciplinar'; 

$usar_chatgpt = isset($_REQUEST['ChatGPT']);
$usar_grok = isset($_REQUEST['Grok']); 
$usar_llama = isset($_REQUEST['Llama']);
$usar_mistral = isset($_REQUEST['Mistral']);

$resposta_api['termo_pesquisado'] = $termo_busca;

if (empty($termo_busca)) {
    $status_code = 400;
    $resposta_api['status'] = "erro";
    $resposta_api['mensagem'] = "O parâmetro 'search' é obrigatório e não pode estar vazio.";
    http_response_code($status_code);
    echo json_encode($resposta_api, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ===============================================
// 4. FUNÇÕES AUXILIARES DE IA E MESH
// ===============================================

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
    return $dados_ia;
}

function chamarAPILocal(string $modelo, string $prompt): array
{
    $LOCAL_API_URL = "http://localhost:11434/api/chat"; 
    $payload = [ "model" => $modelo, "stream" => false, "messages" => [
            ["role" => "system", "content" => "Você é um assistente especialista em tesauros..."],
            ["role" => "user", "content" => $prompt]
    ]];
    $jsonPayload = json_encode($payload);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $LOCAL_API_URL, CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonPayload, CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_TIMEOUT => 60
    ]);
    $response = curl_exec($ch); $error = curl_error($ch); curl_close($ch);
    if ($error) throw new Exception("Erro cURL à API Local: " . $error);
    $result = json_decode($response, true);
    $resposta_bruta = $result['message']['content'] ?? null;
    if ($resposta_bruta === null) {
        $api_erro = $result['error'] ?? $response;
        if(is_array($api_erro)) $api_erro = json_encode($api_erro);
        throw new Exception("API Local não retornou resposta: " . $api_erro);
    }
    return ["bruta" => $resposta_bruta];
}

function processarMeshTermo(UMLSMeSHService $umls, string $termo, string $cui): array {
    return ProcessaRegistros::processarMeshTermo($umls, $termo, $cui);
}

// ===============================================
// 5. FLUXO DE PROCESSAMENTO
// ===============================================

$tempo_inicio = microtime(true);
$termos_separados = Parser::parserQuery(['search' => $termo_busca]);
$is_busca_composta = count($termos_separados) > 1;

if ($is_busca_composta) {
    
    $dados_mesh_composto = []; $dados_decs_composto = []; $dados_unesco_composto = [];
    $dados_agrovoc_composto = []; $dados_wiki_composto = []; $dados_wikidata_composto = [];
    $dados_decs_busca_composto = []; 
    $dados_chatgpt_composto = []; $dados_grok_composto = [];
    $dados_mistral_composto = []; $dados_llama_composto = [];

    foreach ($termos_separados as $termo_individual) {
        $termo_individual = trim($termo_individual);
        if (empty($termo_individual)) continue;
        
        $prompt_ia = gerarPromptIA($termo_individual);

        // --- MESH COMPOSTO ---
        if ($area_busca == 'Medicina' || $area_busca == 'Multidisciplinar') {
            try {
                $umls = new UMLSMeSHService(MESH_API_KEY);
                $cui = $umls->buscarCUI($termo_individual);
                if ($cui) {
                    $dados_mesh_composto[] = processarMeshTermo($umls, $termo_individual, $cui);
                } else {
                    $dados_mesh_composto[] = ["status" => "info", "termo" => $termo_individual, "CUI" => null, "mensagem" => "Termo não encontrado no UMLS/MeSH."];
                }
            } catch (\Exception $e) { $resposta_api['dados']['mesh_processamento'] = ["status" => "erro_mesh", "mensagem" => $e->getMessage()]; }
        }
        
        // --- DECS EXATO COMPOSTO ---
        if ($area_busca == 'Medicina' || $area_busca == 'Multidisciplinar') {
            try { $dados_decs_composto[] = DadosExternos::exatoDECSAPI($termo_individual); } 
            catch (\Exception $e) { $resposta_api['dados']['decs_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
        }
        // --- AGROVOC COMPOSTO ---
        if ($area_busca == 'Agricultura' || $area_busca == 'Multidisciplinar') {
            try { $dados_agrovoc_composto[] = DadosExternos::AGROVOC($termo_individual); } 
            catch (\Exception $e) { $resposta_api['dados']['agrovoc_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
        }
        // --- UNESCO COMPOSTO ---
        if ($area_busca == 'Humanas' || $area_busca == 'Multidisciplinar') {
            try { $dados_unesco_composto[] = DadosExternos::UnescoAPI($termo_individual); } 
            catch (\Exception $e) { $resposta_api['dados']['unesco_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
        }
        // --- WIKIPEDIA COMPOSTO ---
        try { $dados_wiki_composto[] = DadosExternos::WikipediaAPI($termo_individual); } 
        catch (\Exception $e) { $resposta_api['dados']['wikipedia_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
        
        // --- WIKIDATA COMPOSTO ---
        try { $dados_wikidata_composto[] = DadosExternos::WikidataAPI($termo_individual); }
        catch (\Exception $e) { $resposta_api['dados']['wikidata_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }

        // --- DECS BUSCA AMPLA (COMPOSTO) ---
        try { 
            $dados_decs_busca_composto = array_merge($dados_decs_busca_composto, DadosExternos::DECSBuscaAPI($termo_individual)); 
        } 
        catch (\Exception $e) { $resposta_api['dados']['decs_busca_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
        
        // --- IAs ---
        if ($usar_chatgpt) {
             if (!defined('OPENAI_API_KEY') || empty(OPENAI_API_KEY)) { $dados_chatgpt_composto[] = ["status" => "erro", "termo" => $termo_individual, "mensagem" => "Chave OPENAI_API_KEY não definida."]; } else {
                try {
                    $client = OpenAI::client(OPENAI_API_KEY);
                    $result = $client->chat()->create(['model' => 'gpt-4o-mini', 'messages' => [['role' => 'system', 'content' => 'Você é um assistente especialista...'],['role' => 'user', 'content' => $prompt_ia]]]);
                    $dados_chatgpt_composto[] = processarRespostaIA($result->choices[0]->message->content, $termo_individual, "ChatGPT");
                } catch (\Exception $e) { $dados_chatgpt_composto[] = ["status" => "erro", "termo" => $termo_individual, "mensagem" => $e->getMessage()]; }
            }
        }
        if ($usar_grok) {
             if (!defined('GROK_API_KEY') || empty(GROK_API_KEY)) { $dados_grok_composto[] = ["status" => "erro", "termo" => $termo_individual, "mensagem" => "Chave GROK_API_KEY não definida."]; } else {
                try {
                    $payload = ["messages" => [["role" => "system", "content" => "Você é um assistente especialista..."],["role" => "user", "content" => $prompt_ia]], "model" => "grok-4-latest", "stream" => false, "temperature" => 0];
                    $jsonPayload = json_encode($payload);
                    $headers = ["Content-Type: application/json", "Authorization: Bearer " . GROK_API_KEY, "Content-Length: " . strlen($jsonPayload)];
                    $ch = curl_init(); curl_setopt_array($ch, [CURLOPT_URL => "https://api.x.ai/v1/chat/completions", CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $jsonPayload, CURLOPT_HTTPHEADER => $headers, CURLOPT_SSL_VERIFYPEER => false]);
                    $response = curl_exec($ch); $error = curl_error($ch); curl_close($ch);
                    if ($error) throw new Exception("Erro cURL: " . $error);
                    $result = json_decode($response, true);
                    $resposta_bruta = $result['choices'][0]['message']['content'] ?? null;
                    if ($resposta_bruta === null) throw new Exception($result['error']['message'] ?? $response);
                    $dados_grok_composto[] = processarRespostaIA($resposta_bruta, $termo_individual, "Grok");
                } catch (\Exception $e) { $dados_grok_composto[] = ["status" => "erro", "termo" => $termo_individual, "mensagem" => "Erro Grok: " . $e->getMessage()]; }
            }
        }
        if ($usar_mistral) {
            try { $dados_mistral_composto[] = processarRespostaIA(chamarAPILocal("mistral:7b", $prompt_ia)['bruta'], $termo_individual, "Mistral (Local)"); } 
            catch (\Exception $e) { $dados_mistral_composto[] = ["status" => "erro", "termo" => $termo_individual, "mensagem" => $e->getMessage()]; }
        }
        if ($usar_llama) {
            try { $dados_llama_composto[] = processarRespostaIA(chamarAPILocal("llama3:8b", $prompt_ia)['bruta'], $termo_individual, "Llama (Local)"); } 
            catch (\Exception $e) { $dados_llama_composto[] = ["status" => "erro", "termo" => $termo_individual, "mensagem" => $e->getMessage()]; }
        }
    } 
    
    if (!empty($dados_mesh_composto)) $resposta_api['dados']['mesh_umls_composto'] = $dados_mesh_composto;
    if (!empty($dados_decs_composto)) $resposta_api['dados']['decs_composto'] = $dados_decs_composto;
    if (!empty($dados_agrovoc_composto)) $resposta_api['dados']['agrovoc_composto'] = $dados_agrovoc_composto;
    if (!empty($dados_unesco_composto)) $resposta_api['dados']['unesco_composto'] = $dados_unesco_composto;
    if (!empty($dados_wiki_composto)) $resposta_api['dados']['wikipedia_composto'] = $dados_wiki_composto;
    if (!empty($dados_wikidata_composto)) $resposta_api['dados']['wikidata_composto'] = $dados_wikidata_composto;
    if (!empty($dados_decs_busca_composto)) $resposta_api['dados']['decs_busca_composto'] = $dados_decs_busca_composto;
    if (!empty($dados_chatgpt_composto)) $resposta_api['dados']['chatgpt_composto'] = $dados_chatgpt_composto;
    if (!empty($dados_grok_composto)) $resposta_api['dados']['grok_composto'] = $dados_grok_composto;
    if (!empty($dados_mistral_composto)) $resposta_api['dados']['mistral_composto'] = $dados_mistral_composto;
    if (!empty($dados_llama_composto)) $resposta_api['dados']['llama_composto'] = $dados_llama_composto;

} else { 
    // ##########################################
    // --- MODO BUSCA SIMPLES (ELSE) ---
    // ##########################################
    
    $prompt_ia = gerarPromptIA($termo_busca);

    // --- MESH EXATO ---
    if ($area_busca == 'Medicina' || $area_busca == 'Multidisciplinar') {
        try {
            $umls = new UMLSMeSHService(MESH_API_KEY);
            $cui = $umls->buscarCUI($termo_busca); 
            if ($cui) {
                $resposta_api['dados']['mesh_umls'] = processarMeshTermo($umls, $termo_busca, $cui);
            } else {
                $resposta_api['dados']['mesh_umls'] = ["status" => "info", "termo" => $termo_busca, "CUI" => null, "mensagem" => "Termo não encontrado no UMLS/MeSH."];
            }
        } catch (\Exception $e) { $resposta_api['dados']['mesh_processamento'] = ["status" => "erro_mesh", "mensagem" => $e->getMessage()]; }
    }
    // --- DECS EXATO ---
    if ($area_busca == 'Medicina' || $area_busca == 'Multidisciplinar') {
        try { $resposta_api['dados']['decs'] = DadosExternos::exatoDECSAPI($termo_busca); } 
        catch (\Exception $e) { $resposta_api['dados']['decs_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
    }
    // --- AGROVOC ---
    if ($area_busca == 'Agricultura' || $area_busca == 'Multidisciplinar') {
        try { $resposta_api['dados']['agrovoc'] = DadosExternos::AGROVOC($termo_busca); } 
        catch (\Exception $e) { $resposta_api['dados']['agrovoc_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
    }
    // --- UNESCO ---
    if ($area_busca == 'Humanas' || $area_busca == 'Multidisciplinar') {
        try { $resposta_api['dados']['unesco'] = DadosExternos::UnescoAPI($termo_busca); } 
        catch (\Exception $e) { $resposta_api['dados']['unesco_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
    }
    // --- WIKIPEDIA ---
    try { $resposta_api['dados']['wikipedia'] = DadosExternos::WikipediaAPI($termo_busca); } 
    catch (\Exception $e) { $resposta_api['dados']['wikipedia_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
    
    // --- WIKIDATA ---
    try { $resposta_api['dados']['wikidata'] = DadosExternos::WikidataAPI($termo_busca); }
    catch (\Exception $e) { $resposta_api['dados']['wikidata_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }
    
    // --- DECS BUSCA AMPLA ---
    try { $resposta_api['dados']['decs_busca'] = DadosExternos::DECSBuscaAPI($termo_busca); } 
    catch (\Exception $e) { $resposta_api['dados']['decs_busca_processamento'] = ["status" => "erro_fatal", "mensagem" => $e->getMessage()]; }

    // --- IA: ChatGPT (Simples) ---
    if ($usar_chatgpt) {
        if (!defined('OPENAI_API_KEY') || empty(OPENAI_API_KEY)) { $resposta_api['dados']['chatgpt'] = ["status" => "erro", "termo" => $termo_busca, "mensagem" => "Chave OPENAI_API_KEY não definida."]; } else {
            try {
                $client = OpenAI::client(OPENAI_API_KEY);
                $result = $client->chat()->create(['model' => 'gpt-4o-mini', 'messages' => [['role' => 'system', 'content' => 'Você é um assistente especialista...'],['role' => 'user', 'content' => $prompt_ia]]]);
                $resposta_api['dados']['chatgpt'] = processarRespostaIA($result->choices[0]->message->content, $termo_busca, "ChatGPT");
            } catch (\Exception $e) { $resposta_api['dados']['chatgpt'] = ["status" => "erro", "termo" => $termo_busca, "mensagem" => "Erro ChatGPT: " . $e->getMessage()]; }
        }
    }
    // --- IA: Grok (Simples) ---
    if ($usar_grok) {
        if (!defined('GROK_API_KEY') || empty(GROK_API_KEY)) { $resposta_api['dados']['grok'] = ["status" => "erro", "termo" => $termo_busca, "mensagem" => "Chave GROK_API_KEY não definida."]; } else {
            try {
                $payload = ["messages" => [["role" => "system", "content" => "Você é um assistente especialista..."],["role" => "user", "content" => $prompt_ia]], "model" => "grok-4-latest", "stream" => false, "temperature" => 0];
                $jsonPayload = json_encode($payload);
                $headers = ["Content-Type: application/json", "Authorization: Bearer " . GROK_API_KEY, "Content-Length: " . strlen($jsonPayload)];
                $ch = curl_init();
                curl_setopt_array($ch, [CURLOPT_URL => "https://api.x.ai/v1/chat/completions", CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $jsonPayload, CURLOPT_HTTPHEADER => $headers, CURLOPT_SSL_VERIFYPEER => false]);
                $response = curl_exec($ch); $error = curl_error($ch); curl_close($ch);
                if ($error) throw new Exception("Erro cURL: " . $error);
                $result = json_decode($response, true);
                $resposta_bruta = $result['choices'][0]['message']['content'] ?? null;
                if ($resposta_bruta === null) throw new Exception($result['error']['message'] ?? $response);
                $resposta_api['dados']['grok'] = processarRespostaIA($resposta_bruta, $termo_busca, "Grok");
            } catch (\Exception $e) { $resposta_api['dados']['grok'] = ["status" => "erro", "termo" => $termo_busca, "mensagem" => "Erro Grok: " . $e->getMessage()]; }
        }
    }
    // --- IA: Mistral (Simples) ---
    if ($usar_mistral) {
        try {
            $resultado = chamarAPILocal("mistral:7b", $prompt_ia);
            $resposta_api['dados']['mistral'] = processarRespostaIA($resultado['bruta'], $termo_busca, "Mistral (Local)");
        } catch (\Exception $e) { $resposta_api['dados']['mistral'] = ["status" => "erro", "termo" => $termo_busca, "mensagem" => $e->getMessage()]; }
    }
    // --- IA: Llama (Simples) ---
    if ($usar_llama) {
        try {
            $resultado = chamarAPILocal("llama3:8b", $prompt_ia);
            $resposta_api['dados']['llama'] = processarRespostaIA($resultado['bruta'], $termo_busca, "Llama (Local)");
        } catch (\Exception $e) { $resposta_api['dados']['llama'] = ["status" => "erro", "termo" => $termo_busca, "mensagem" => $e->getMessage()]; }
    }

} // --- FIM DO BLOCO IF/ELSE ($is_busca_composta) ---


// ===============================================
// 7. RETORNO FINAL
// ===============================================

$tempo_fim = microtime(true);
$resposta_api['tempo_execucao'] = number_format($tempo_fim - $tempo_inicio, 4, '.', '') . 's';

http_response_code($status_code);
echo json_encode($resposta_api, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
?>