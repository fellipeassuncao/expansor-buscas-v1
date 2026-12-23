<?php

/**
 * Consulta uma fonte externa e devolve [código HTTP, corpo].
 * Lança Exception com uma mensagem para o usuário quando a fonte falha.
 */
function consultarUrl(string $url, string $fonte): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'User-Agent: Datalab UFRGS Query Expander (https://www.ufrgs.br/datalab)',
            'Accept: application/xml, application/json, */*',
        ],
    ]);
    $corpo = curl_exec($ch);
    $erro = curl_errno($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($erro === CURLE_OPERATION_TIMEDOUT) {
        throw new Exception("O serviço {$fonte} demorou demais para responder. Tente de novo mais tarde.");
    }
    if (in_array($erro, [60, 77], true)) {
        throw new Exception("O PHP não conseguiu verificar o certificado de segurança do serviço {$fonte}. Confira curl.cainfo no php.ini.");
    }
    if ($erro || $corpo === false) {
        throw new Exception("Não foi possível conectar ao serviço {$fonte}. Verifique a internet e tente de novo.");
    }
    if ($codigo === 429) {
        throw new Exception("O serviço {$fonte} recebeu consultas demais. Aguarde alguns minutos e tente de novo.");
    }
    // 401 (chave) e 404 (sem dados) são tratados por quem chama.
    if ($codigo >= 400 && !in_array($codigo, [401, 404], true)) {
        throw new Exception("O serviço {$fonte} está indisponível no momento (código {$codigo}). Tente de novo mais tarde.");
    }
    return [$codigo, $corpo];
}

function respostaInesperada(string $fonte): Exception
{
    return new Exception("O serviço {$fonte} devolveu uma resposta inesperada. Tente de novo mais tarde.");
}

class UMLSMeSHService {
    private $MESH_API_KEY;
    private $baseUrl = "https://uts-ws.nlm.nih.gov/rest";

    const IDIOMAS = [
        "MSH" => "Inglês", "MSHSPA" => "Espanhol", "MSHFRE" => "Francês", "MSHPOR" => "Português",
        "MSHGER" => "Alemão", "MSHITA" => "Italiano", "MSHDUT" => "Holandês",
        "MSHRUS" => "Russo", "MSHCHI" => "Chinês", "MSHJPN" => "Japonês", "MSHKOR" => "Coreano",
        "MSHCZE" => "Tcheco", "MSHPOL" => "Polonês", "MSHTUR" => "Turco", "MSHDAN" => "Dinamarquês",
        "MSHFIN" => "Finlandês", "MSHHUN" => "Húngaro", "MSHNOR" => "Norueguês", "MSHSWE" => "Sueco",
        "MSHGRE" => "Grego", "MSHSCR" => "Croata", "MSHARA" => "Árabe", "MSHBAQ" => "Basco",
        "MSHEST" => "Estoniano", "MSHHEB" => "Hebraico", "MSHISL" => "Islandês", "MSHLAV" => "Letão",
        "MSHLIT" => "Lituano", "MSHUKR" => "Ucraniano",
    ];

    public function __construct($MESH_API_KEY) {
        $this->MESH_API_KEY = trim((string) $MESH_API_KEY);
        if ($this->MESH_API_KEY === '') {
            throw new Exception("Chave não informada. Preencha MESH_API_KEY em inc/config.php. A chave é gratuita: https://uts.nlm.nih.gov/uts/");
        }
    }

    /**
     * Busca o CUI do termo médico no UMLS/MeSH: primeiro normalizada, depois exata.
     */
    public function buscarCUI($termo) {
        foreach (['normalizedString', 'exact'] as $tipo) {
            $resposta = $this->consultar('/search/current', ['string' => $termo, 'searchType' => $tipo, 'sabs' => $this->fontes()]);
            foreach ($resposta['result']['results'] ?? [] as $item) {
                if (!empty($item['ui']) && $item['ui'] !== "NONE") {
                    return $item['ui'];
                }
            }
        }
        return null;
    }

    public function buscarTraducoes($cui) {
        return $this->buscarTermos($cui, 'MH');
    }

    public function buscarSinonimos($cui) {
        return $this->buscarTermos($cui, 'ET');
    }

    /**
     * Obtém as definições do termo, por idioma.
     */
    public function buscarDefinicoes($cui) {
        $resposta = $this->consultar("/content/current/CUI/{$cui}/definitions", ['pageSize' => 200]);
        $definicoes = [];
        foreach ($resposta['result'] ?? [] as $item) {
            $idioma = self::IDIOMAS[$item['rootSource'] ?? ''] ?? null;
            if ($idioma && !empty($item['value'])) {
                $definicoes[$idioma] = trim(strip_tags($item['value']));
            }
        }
        return $definicoes;
    }

    /**
     * Obtém os termos de um tipo (MH: preferido; ET: sinônimo) em todos os idiomas de uma vez.
     */
    private function buscarTermos(string $cui, string $tipo): array {
        $porFonte = [];
        $pagina = 1;
        do {
            $resposta = $this->consultar("/content/current/CUI/{$cui}/atoms", [
                'sabs' => $this->fontes(), 'ttys' => $tipo, 'pageSize' => 200, 'pageNumber' => $pagina,
            ]);
            foreach ($resposta['result'] ?? [] as $item) {
                if (!empty($item['name'])) $porFonte[$item['rootSource'] ?? ''][] = $item['name'];
            }
        } while ($pagina++ < min(10, $resposta['pageCount'] ?? 1));

        $termos = [];
        foreach (self::IDIOMAS as $fonte => $idioma) {
            if (isset($porFonte[$fonte])) $termos[$idioma] = $porFonte[$fonte];
        }
        return $termos;
    }

    private function fontes(): string {
        return implode(',', array_keys(self::IDIOMAS));
    }

    private function consultar(string $caminho, array $parametros): array {
        $parametros['apiKey'] = $this->MESH_API_KEY;
        [$codigo, $corpo] = consultarUrl($this->baseUrl . $caminho . '?' . http_build_query($parametros), 'MeSH');
        if ($codigo === 401) {
            throw new Exception("Chave inválida. Confira MESH_API_KEY em inc/config.php com a da sua conta: https://uts.nlm.nih.gov/uts/");
        }
        if ($codigo === 404) return []; // o UMLS responde assim quando não há dados
        $resposta = json_decode($corpo, true);
        if (!is_array($resposta)) throw respostaInesperada('MeSH');
        return $resposta;
    }
}

class DadosExternos
{
    /**
     * Busca exata no DeCS.
     */
    static function exatoDECSAPI(string $termo): array
    {
        $registros = self::consultarDeCS('bool=107%20' . urlencode($termo));
        return $registros[0] ?? ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado na busca exata do DeCS."];
    }

    /**
     * Busca ampla (por palavra-chave) no DeCS.
     */
    static function DECSBuscaAPI(string $termo): array
    {
        return self::consultarDeCS('words=' . urlencode($termo))
            ?: [["status" => "info", "termo" => $termo, "mensagem" => "Nenhum resultado na busca ampla do DeCS."]];
    }

    private static function consultarDeCS(string $consulta): array
    {
        [$codigo, $corpo] = consultarUrl('https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?' . $consulta, 'DeCS');
        $xml = $codigo === 200 ? @simplexml_load_string($corpo) : false;
        if ($xml === false) throw respostaInesperada('DeCS');

        $resposta = json_decode(json_encode($xml), true)['decsws_response'] ?? [];
        if (!is_array($resposta)) return [];
        $registros = isset($resposta['tree']) ? [$resposta] : $resposta;

        $resultados = [];
        foreach ($registros as $registro) {
            if (is_array($registro) && isset($registro['tree'])) {
                $resultados[] = ProcessaRegistros::DECSAPI($registro);
            }
        }
        return array_values(array_filter($resultados, fn($r) => $r['termo'] !== ''));
    }

    /**
     * Busca na Wikipédia: primeiro em português, depois em inglês.
     */
    static function WikipediaAPI(string $termo): array
    {
        foreach (['pt', 'en'] as $idioma) {
            $pagina = self::buscarPaginaWikipedia($termo, $idioma);
            if ($pagina) return self::processarPaginaWikipedia($pagina, $idioma);
        }
        return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado na Wikipédia em português nem em inglês."];
    }

    private static function buscarPaginaWikipedia(string $termo, string $idioma): ?array
    {
        $sugestoes = self::consultarWikipedia($idioma, ['action' => 'opensearch', 'search' => $termo, 'limit' => 1]);
        if (!isset($sugestoes[1]) || !is_array($sugestoes[1])) throw respostaInesperada('Wikipédia');
        if (empty($sugestoes[1][0])) return null;

        $resposta = self::consultarWikipedia($idioma, ['action' => 'query', 'prop' => 'langlinks', 'lllimit' => 500, 'titles' => $sugestoes[1][0]]);
        if (!isset($resposta['query']['pages']) || !is_array($resposta['query']['pages'])) throw respostaInesperada('Wikipédia');
        $pagina = current($resposta['query']['pages']);
        return ($pagina['pageid'] ?? 0) > 0 ? $pagina : null;
    }

    private static function consultarWikipedia(string $idioma, array $parametros): array
    {
        $parametros['format'] = 'json';
        [$codigo, $corpo] = consultarUrl("https://{$idioma}.wikipedia.org/w/api.php?" . http_build_query($parametros), 'Wikipédia');
        $resposta = json_decode($corpo, true);
        if ($codigo !== 200 || !is_array($resposta)) throw respostaInesperada('Wikipédia');
        return $resposta;
    }

    private static function processarPaginaWikipedia(array $page, string $lang): array
    {
        $traducoes_associativas = [];
        $traducoes_flat_array = [];
        if (isset($page['langlinks']) && is_array($page['langlinks'])) {
            foreach ($page['langlinks'] as $langlink) {
                if (isset($langlink['lang']) && isset($langlink['*'])) {
                    $traducoes_associativas[$langlink['lang']][] = $langlink['*'];
                    $traducoes_flat_array[] = $langlink['*'];
                }
            }
        }
        
        $consulta_traducoes = implode(" OR ", array_unique($traducoes_flat_array));
        $links_traducoes = ProcessaRegistros::gerarLinksBusca($consulta_traducoes);
        $page_url = "https://{$lang}.wikipedia.org/?curid=" . $page['pageid'];

        return [
            "status" => "sucesso",
            "termo" => $page['title'] . " (" . strtoupper($lang) . ")",
            "definicoes" => [ "Link" => $page_url ],
            "traducoes" => $traducoes_associativas,
            "sinonimos / relacionados" => [],
            "consulta_traducoes" => $consulta_traducoes,
            "consulta_sinonimos / relacionados" => "",
            "links_busca_traducoes" => $links_traducoes,
            "links_busca_sinonimos / relacionados" => [],
        ];
    }
}

class ProcessaRegistros
{    
    
    /**
     * GERA LINKS DE BUSCA
     */
    public static function gerarLinksBusca(string $queryString): array
    {
        if (empty($queryString)) {
            return [];
        }
        $query = urlencode($queryString);
        return [
            'SciELO' => "https://search.scielo.org/?q={$query}&lang=pt&filter%5Bin%5D%5B%5D=scl",
            'PubMed' => "https://pubmed.ncbi.nlm.nih.gov/?term={$query}",
            'Scopus' => "https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s={$query}",
            'BVS' => "https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q={$query}",
            'Mendeley Data' => "https://data.mendeley.com/research-data/?search={$query}",
            'Zenodo' => "https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q={$query}",
        ];
    }
    
    /**
     * PROCESSA MESH
     */
    static function processarMeshTermo($umls, $termo, $cui) {
        $definicoes_limpas = $umls->buscarDefinicoes($cui);
        $traducoes = $umls->buscarTraducoes($cui);
        $sinonimos = $umls->buscarSinonimos($cui);
        $traducoes_flat_array = array_merge(...array_values($traducoes));
        $sinonimos_flat_array = array_merge(...array_values($sinonimos));

        if (!empty($termo) && !in_array($termo, $traducoes_flat_array)) {
             $traducoes_flat_array[] = $termo;
        }
        
        $traducoes_unicas = array_unique($traducoes_flat_array);
        $sinonimos_unicos = array_unique($sinonimos_flat_array);
        
        $consulta_traducoes = implode(" OR ", $traducoes_unicas);
        $consulta_sinonimos = implode(" OR ", $sinonimos_unicos);

        $links_traducoes = self::gerarLinksBusca($consulta_traducoes);
        $links_sinonimos = self::gerarLinksBusca($consulta_sinonimos);

        return [
            "status" => "sucesso", "termo" => $termo, "CUI" => $cui, 
            "definicoes" => $definicoes_limpas,
            "traducoes" => $traducoes, 
            "sinonimos / relacionados" => $sinonimos, 
            "consulta_traducoes" => $consulta_traducoes,
            "consulta_sinonimos / relacionados" => $consulta_sinonimos,
            "links_busca_traducoes" => $links_traducoes,
            "links_busca_sinonimos / relacionados" => $links_sinonimos,
        ];
    }
    
    /** Lista de textos de um campo XML, que pode vir vazio, único ou repetido. */
    private static function textos($campo): array
    {
        return array_values(array_filter((array) $campo, fn($v) => is_string($v) && trim($v) !== ''));
    }

    /**
     * PROCESSA DECS API
     */
    static function DECSAPI($record)
    {
        $dados = $record['record_list']['record'] ?? [];
        $termo = self::textos($record['tree']['self']['term_list']['term'] ?? null)[0] ?? '';
        $definicao = $dados['definition']['occ'] ?? [];
        $definicao_unica = $definicao['@attributes']['n'] ?? $definicao[0]['@attributes']['n'] ?? null;
        $descritores_unicos = array_unique(self::textos($dados['descriptor_list']['descriptor'] ?? null));
        $sinonimo_array = self::textos($dados['synonym_list']['synonym'] ?? null);
        if (!empty($termo) && !in_array($termo, $sinonimo_array)) {
             $sinonimo_array[] = $termo;
        }
        $sinonimos_unicos = array_unique($sinonimo_array);

        $traducoes_decs_associativas = [];
        $idiomas_decs_tentativa = ["Inglês", "Espanhol", "Português", "Francês"]; 
        foreach ($descritores_unicos as $index => $desc) {
             $idioma = $idiomas_decs_tentativa[$index] ?? "Descritor " . ($index + 1);
             $traducoes_decs_associativas[$idioma][] = $desc; 
        }
        
        $sinonimos_decs_associativos = [];
        if (!empty($sinonimos_unicos)) {
            $sinonimos_decs_associativos["Termos Relacionados (DECS)"] = $sinonimos_unicos;
        }
        
        $definicoes_decs = [];
        if (!empty($definicao_unica)) {
            $definicoes_decs["Português"] = $definicao_unica;
        }

        $consulta_traducoes = implode(' OR ', $descritores_unicos);
        $consulta_sinonimos = implode(' OR ', $sinonimos_unicos);
        $links_traducoes = self::gerarLinksBusca($consulta_traducoes);
        $links_sinonimos = self::gerarLinksBusca($consulta_sinonimos);
        
        return [
            "status" => "sucesso", "termo" => $termo,
            "definicoes" => $definicoes_decs,
            "traducoes" => $traducoes_decs_associativas,
            "sinonimos / relacionados" => $sinonimos_decs_associativos,
            "consulta_traducoes" => $consulta_traducoes,
            "consulta_sinonimos / relacionados" => $consulta_sinonimos,
            "links_busca_traducoes" => $links_traducoes,
            "links_busca_sinonimos / relacionados" => $links_sinonimos,
        ];
    }

}

class Parser
{
    /** Separa os termos por AND e descarta os vazios. */
    static function separarTermos(string $busca): array
    {
        $termos = preg_split('/(?:^|\s+)AND(?=\s|$)/iu', trim($busca)) ?: [];
        return array_values(array_filter(array_map('trim', $termos), 'strlen'));
    }
}

/**
 * Explica o erro do ChatGPT e o que o usuário deve fazer.
 */
function mensagemErroChatGPT(\Throwable $e): string
{
    $contas = 'https://platform.openai.com';
    if ($e instanceof OpenAI\Exceptions\RateLimitException) {
        if (str_contains((string) $e->response->getBody(), 'insufficient_quota')) {
            return "Sua conta da OpenAI está sem créditos. Adicione créditos em {$contas}/settings/organization/billing e tente de novo.";
        }
        return "Limite de uso da OpenAI atingido. Aguarde alguns minutos e tente de novo. Se continuar, confira os limites em {$contas}/settings/organization/limits";
    }
    if ($e instanceof OpenAI\Exceptions\TransporterException) {
        return "A OpenAI não respondeu a tempo ou não há conexão. Verifique a internet e tente de novo.";
    }
    if ($e instanceof UnexpectedValueException) {
        return "O ChatGPT respondeu fora do formato esperado. Faça a busca de novo.";
    }
    $codigo = $e instanceof OpenAI\Exceptions\ErrorException ? $e->getStatusCode() : 0;
    if ($codigo === 401) {
        return "Chave inválida. Confira OPENAI_API_KEY em inc/config.php ou crie outra em {$contas}/api-keys";
    }
    if ($codigo === 403 || $codigo === 404) {
        return "Sua chave não tem acesso ao modelo gpt-4o-mini. Confira as permissões do projeto em {$contas}/settings";
    }
    return "A OpenAI não respondeu corretamente. Tente de novo mais tarde.";
}
