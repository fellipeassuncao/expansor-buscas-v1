<?php

class UMLSMeSHService {
    private $MESH_API_KEY;
    private $baseUrl = "https://uts-ws.nlm.nih.gov/rest";

    const BASES_PESQUISA = []; // Obsoleto

    public function __construct($MESH_API_KEY) {
        $this->MESH_API_KEY = $MESH_API_KEY;
    }

    public static function achatarArray($array) {
        $resultado = [];
        foreach ($array as $elemento) {
            if (is_array($elemento)) {
                $resultado = array_merge($resultado, self::achatarArray($elemento));
            } else {
                $resultado[] = (string) $elemento;
            }
        }
        return $resultado;
    }

    /**
     * Busca o CUI do termo médico no UMLS/MeSH.
     */
    public function buscarCUI($termo) {
        $mesh_sabs = [
            "MSH", "MSHSPA", "MSHFRE", "MSHPOR", "MSHRUS", "MSHCHI", "MSHJPN", "MSHKOR",
            "MSHCZE", "MSHPOL", "MSHTUR", "MSHDAN", "MSHFIN", "MSHHUN", "MSHNOR", "MSHSWE",
            "MSHGRE", "MSHSCR", "MSHARA", "MSHBAQ", "MSHEST", "MSHHEB", "MSHISL", "MSHLAV",
            "MSHLIT", "MSHUKR", "MSHGER", "MSHITA", "MSHDUT"
        ];
        $sabs_string = implode(",", $mesh_sabs);

        $url_norm = "{$this->baseUrl}/search/current?string=" . urlencode($termo) . 
               "&searchType=normalizedString" . 
               "&sabs=" . $sabs_string . 
               "&apiKey={$this->MESH_API_KEY}";
               
        $resultado_norm = $this->fazerRequisicao($url_norm);

        if (!empty($resultado_norm['result']['results'])) {
            foreach ($resultado_norm['result']['results'] as $item) {
                if (!empty($item['ui']) && $item['ui'] !== "NONE") {
                    return $item['ui']; 
                }
            }
        }
        
        $url_exact = "{$this->baseUrl}/search/current?string=" . urlencode($termo) . 
                     "&searchType=exact" . 
                     "&sabs=" . $sabs_string . 
                     "&apiKey={$this->MESH_API_KEY}";
                     
        $resultado_exact = $this->fazerRequisicao($url_exact);

        if (!empty($resultado_exact['result']['results'])) {
            foreach ($resultado_exact['result']['results'] as $item) {
                if (!empty($item['ui']) && $item['ui'] !== "NONE") {
                    return $item['ui'];
                }
            }
        }
        
        return null; 
    }


    /**
     * Obtém as traduções (formato rico) para o front-end.
     */
    public function buscarTraducoes($cui) {
        $idiomas = [
            "MSH" => "Inglês", "MSHSPA" => "Espanhol", "MSHFRE" => "Francês", "MSHPOR" => "Português",
            "MSHRUS" => "Russo", "MSHCHI" => "Chinês", "MSHJPN" => "Japonês", "MSHKOR" => "Coreano",
            "MSHCZE" => "Tcheco", "MSHPOL" => "Polonês", "MSHTUR" => "Turco", "MSHDAN" => "Dinamarquês",
            "MSHFIN" => "Finlandês", "MSHHUN" => "Húngaro", "MSHNOR" => "Norueguês", "MSHSWE" => "Sueco",
            "MSHGRE" => "Grego", "MSHSCR" => "Croata", "MSHARA" => "Árabe", "MSHBAQ" => "Basco",
            "MSHEST" => "Estoniano", "MSHHEB" => "Hebraico", "MSHISL" => "Islandês", "MSHLAV" => "Letão",
            "MSHLIT" => "Lituano", "MSHUKR" => "Ucraniano"
        ];
        $traducoes = [];
        foreach ($idiomas as $codigoIdioma => $nomeIdioma) {
            $url = "{$this->baseUrl}/content/current/CUI/{$cui}/atoms?sabs={$codigoIdioma}&termType=MH&ttys=MH&apiKey={$this->MESH_API_KEY}";
            $resultado = $this->fazerRequisicao($url);
            if (!empty($resultado['result'])) {
                foreach ($resultado['result'] as $item) {
                    if (!empty($item['name'])) {
                        $traducoes[$nomeIdioma][] = $item['name'];
                    }
                }
            }
        }
        return $traducoes;
    }
    
    /**
     * Obtém as definições do termo no MeSH.
     */
    public function buscarDefinicoes($cui) {
        $idiomas = [
            "MSH" => "Inglês", "MSHSPA" => "Espanhol", "MSHFRE" => "Francês", "MSHGER" => "Alemão",
            "MSHITA" => "Italiano", "MSHDUT" => "Holandês", "MSHPOR" => "Português", "MSHRUS" => "Russo",
            "MSHCHI" => "Chinês", "MSHJPN" => "Japonês", "MSHKOR" => "Coreano", "MSHCZE" => "Tcheco",
            "MSHPOL" => "Polonês", "MSHTUR" => "Turco", "MSHDAN" => "Dinamarquês", "MSHFIN" => "Finlandês",
            "MSHHUN" => "Húngaro", "MSHNOR" => "Norueguês", "MSHSWE" => "Sueco", "MSHGRE" => "Grego",
            "MSHSCR" => "Croata", "MSHARA" => "Árabe", "MSHBAQ" => "Basco", "MSHEST" => "Estoniano",
            "MSHHEB" => "Hebraico", "MSHISL" => "Islandês", "MSHLAV" => "Letão", "MSHLIT" => "Lituano",
            "MSHUKR" => "Ucraniano"
        ];
        $idiomasPermitidos = array_values($idiomas); 
        $url = "{$this->baseUrl}/content/current/CUI/{$cui}/definitions?apiKey={$this->MESH_API_KEY}";
        $resultado = $this->fazerRequisicao($url);
        $definicoes = [];

        if (!empty($resultado['result'])) {
            foreach ($resultado['result'] as $index => $item) {
                if (!empty($item['value']) && !empty($item['rootSource'])) {
                    $rootSource = $item['rootSource'];
                    $idioma = $idiomas[$rootSource] ?? null;
                    if ($idioma && in_array($idioma, $idiomasPermitidos)) {
                        $definicoes[] = "<strong>{$idioma}: </strong>" . $item['value']; 
                    }
                }
            }
        }
        return $definicoes;
    }

    public function buscarSinonimos($cui) {
        $idiomas = [
            "MSH" => "Inglês", "MSHSPA" => "Espanhol", "MSHFRE" => "Francês", "MSHPOR" => "Português",
            "MSHRUS" => "Russo", "MSHCHI" => "Chinês", "MSHJPN" => "Japonês", "MSHKOR" => "Coreano",
            "MSHCZE" => "Tcheco", "MSHPOL" => "Polonês", "MSHTUR" => "Turco", "MSHDAN" => "Dinamarquês",
            "MSHFIN" => "Finlandês", "MSHHUN" => "Húngaro", "MSHNOR" => "Norueguês", "MSHSWE" => "Sueco",
            "MSHGRE" => "Grego", "MSHSCR" => "Croata", "MSHARA" => "Árabe", "MSHBAQ" => "Basco",
            "MSHEST" => "Estoniano", "MSHHEB" => "Hebraico", "MSHISL" => "Islandês", "MSHLAV" => "Letão",
            "MSHLIT" => "Lituano", "MSHUKR" => "Ucraniano"
        ];
        $sinonimos = [];
        foreach ($idiomas as $codigoIdioma => $nomeIdioma) {
            $url = "{$this->baseUrl}/content/current/CUI/{$cui}/atoms?sabs={$codigoIdioma}&termType=MH&ttys=ET&apiKey={$this->MESH_API_KEY}";
            $resultado = $this->fazerRequisicao($url);
            if (!empty($resultado['result'])) {
                foreach ($resultado['result'] as $item) {
                    if (!empty($item['name'])) {
                        $sinonimos[$nomeIdioma][] = $item['name'];
                    }
                }
            }
        }
        return $sinonimos;
    }

    private function fazerRequisicao($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $resposta = curl_exec($ch);
        curl_close($ch);
        return json_decode($resposta, true);
    }
}


class DadosExternos
{
    /**
     * [API] Busca exata no DECS.
     */
    static function exatoDECSAPI($termo): array
    {
        $url = 'https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?bool=107%20' . trim(urlencode($termo)) . '';
        $response = self::fazerRequisicaoExterna($url);
        if ($response['status'] !== 'sucesso') return $response;

        $xml_extracted = @simplexml_load_string($response['dados']); 
        if ($xml_extracted === false) {
             return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado em DECS Exato ou erro de XML."];
        }
        
        $data = json_decode(json_encode($xml_extracted), true);
        $registro_decs = [];

        if (isset($data['decsws_response']['tree'])) {
            $registro_decs = ProcessaRegistros::DECSAPI($data['decsws_response']);
        } elseif (isset($data['decsws_response']) && is_array($data['decsws_response'])) {
            $primeiro_registro = current($data['decsws_response']);
            if (is_array($primeiro_registro)) {
                $registro_decs = ProcessaRegistros::DECSAPI($primeiro_registro);
            }
        }

        if (empty($registro_decs) || (isset($registro_decs['status']) && $registro_decs['status'] !== 'sucesso')) {
            return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado em DECS Exato."];
        }
        
        return $registro_decs;
    }

    /**
     * [API] Busca exata composta no DECS.
     */
    static function ExatoDecsCompostoAPI(array $termos): array
    {
        $resultados_compostos = [];
        foreach ($termos as $termo_bruto) {
            $termo = trim($termo_bruto);
            if (empty($termo)) continue;
            $resultados_compostos[] = self::exatoDECSAPI($termo);
        }
        return $resultados_compostos;
    }

    /**
     * [API] Busca ampla (por palavra-chave) no DECS.
     */
    static function DECSBuscaAPI(string $termo): array
    {
        $url = 'https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?words=' . trim(urlencode($termo)) . '';
        $response = self::fazerRequisicaoExterna($url);
        if ($response['status'] !== 'sucesso') return [["status" => $response['status'], "termo" => $termo, "mensagem" => $response['mensagem']]]; 

        $xml_extracted = @simplexml_load_string($response['dados']);
        if ($xml_extracted === false) {
             return [["status" => "info", "termo" => $termo, "mensagem" => "Nenhum resultado na busca ampla do DECS."]];
        }
        
        $data = json_decode(json_encode($xml_extracted), true);
        $resultados = [];

        if (isset($data['decsws_response']['tree'])) {
            $resultados[] = ProcessaRegistros::DECSAPI($data['decsws_response']);
        } elseif (isset($data['decsws_response']) && is_array($data['decsws_response'])) {
            foreach ($data['decsws_response'] as $record) {
                if(isset($record['tree'])) { 
                    $resultados[] = ProcessaRegistros::DECSAPI($record);
                }
            }
        }

        if (empty($resultados)) {
            return [["status" => "info", "termo" => $termo, "mensagem" => "Nenhum resultado na busca ampla do DECS."]];
        }
        
        return $resultados;
    }
    
    /**
     * [API] Busca AGROVOC. (CORRIGIDO com endpoints Skosmos)
     */
    static function AGROVOC(string $termo): array
    {
        // 1. Busca pelo termo (multilíngue, com wildcard *, lang=auto)
        $url_busca = 'https://agrovoc.fao.org/browse/rest/v1/search/?query=' . urlencode(trim($termo)) . '*&lang=auto';
        
        $response_busca = self::fazerRequisicaoExterna($url_busca);
        if ($response_busca['status'] !== 'sucesso') return $response_busca;

        $data_busca = json_decode($response_busca['dados'], true);
        if (empty($data_busca['results'])) {
            return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado no AGROVOC."];
        }

        $uri = $data_busca['results'][0]['uri'] ?? null;
        
        if ($uri) {
            // 2. Busca os dados completos do conceito usando o URI
            $url_data = 'https://agrovoc.fao.org/browse/rest/v1/data/?uri=' . urlencode($uri);
            $response_data = self::fazerRequisicaoExterna($url_data);
            if ($response_data['status'] !== 'sucesso') return $response_data;

            $data_ch = json_decode($response_data['dados'], true);
            
            // O nó de dados principal está em 'concepts'
            $record_node = $data_ch['concepts'][$uri] ?? null;

            if ($record_node) {
                return ProcessaRegistros::AGROVOCAPI($record_node, $termo);
            }
        }
        
        return ["status" => "info", "termo" => $termo, "mensagem" => "Dados AGROVOC detalhados indisponíveis para este termo."];
    }

    /**
     * [API] Busca composta no AGROVOC.
     */
    static function AGROVOCCompostoAPI(array $termos): array
    {
        $resultados_compostos = [];
        foreach ($termos as $termo) {
            $termo = trim($termo);
            if (empty($termo)) continue;
            $resultados_compostos[] = self::AGROVOC($termo);
        }
        return $resultados_compostos;
    }

    /**
     * [API] Busca na Wikipedia.
     */
    static function WikipediaAPI(string $termo): array
    {
        $resultado_pt = self::buscarPaginaWikipedia($termo, 'pt');
        if ($resultado_pt['pageid'] > 0) {
            return self::processarPaginaWikipedia($resultado_pt['page'], $termo, 'pt');
        }
        $resultado_en = self::buscarPaginaWikipedia($termo, 'en');
        if ($resultado_en['pageid'] > 0) {
            return self::processarPaginaWikipedia($resultado_en['page'], $termo, 'en');
        }
        return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado na Wikipédia (PT ou EN)."];
    }
    
    private static function buscarPaginaWikipedia(string $termo, string $lang): array
    {
        $url_search = "https://{$lang}.wikipedia.org/w/api.php?action=opensearch&search=" . urlencode($termo) . "&limit=1&format=json";
        $response_search = self::fazerRequisicaoExterna($url_search, false);
        if ($response_search['status'] !== 'sucesso') {
            return ['pageid' => -1, 'page' => null];
        }
        $data_search = json_decode($response_search['dados'], true);
        if (empty($data_search[1][0])) {
            return ['pageid' => -1, 'page' => null];
        }
        $titulo_corrigido = $data_search[1][0];

        $url_query = "https://{$lang}.wikipedia.org/w/api.php?action=query&format=json&prop=langlinks&lllimit=500&titles=" . urlencode($titulo_corrigido) . "";
        $response_query = self::fazerRequisicaoExterna($url_query, false);
        if ($response_query['status'] !== 'sucesso') {
            return ['pageid' => -1, 'page' => null];
        }

        $data_query = json_decode($response_query['dados'], true);
        $page = current($data_query['query']['pages']);
        if (isset($page['pageid']) && $page['pageid'] > 0) {
            return ['pageid' => $page['pageid'], 'page' => $page];
        }
        return ['pageid' => -1, 'page' => null];
    }
    
    private static function processarPaginaWikipedia(array $page, string $termo_original, string $lang = 'pt'): array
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

    /**
     * [API] Busca composta na Wikipedia.
     */
    static function WikipediaCompostoAPI(array $termos): array
    {
        $resultados = [];
        foreach ($termos as $termo) {
            $termo = trim($termo);
            if (empty($termo)) continue;
            $resultados[] = self::WikipediaAPI($termo);
        }
        return $resultados;
    }

    /**
     * [API] Busca no Tesauro da UNESCO. (CORRIGIDO com endpoints Skosmos)
     */
    static function UnescoAPI(string $termo): array
    {
        // 1. Tenta a busca com wildcard *...* e lang=auto
        $url_busca = 'https://vocabularies.unesco.org/browser/rest/v1/search/?query=*' . urlencode(trim($termo)) . '*&lang=auto';
        $response_busca = self::fazerRequisicaoExterna($url_busca);
        
        $data_busca = [];
        if ($response_busca['status'] === 'sucesso') {
            $data_busca = json_decode($response_busca['dados'], true);
        }
        
        if (empty($data_busca['results'])) {
            return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado no Tesauro da UNESCO."];
        }

        $uri = $data_busca['results'][0]['uri'] ?? null;

        // 2. Busca os dados do URI
        if ($uri) {
            $url_data = 'https://vocabularies.unesco.org/browser/rest/v1/data/?uri=' . urlencode($uri) . '&format=application/json';
            $response_data = self::fazerRequisicaoExterna($url_data);
            if ($response_data['status'] !== 'sucesso') return $response_data;

            $data_ch = json_decode($response_data['dados'], true);

            // O nó de dados principal está em 'concepts' (padrão Skosmos)
            $record_node = $data_ch['concepts'][$uri] ?? null;

            if ($record_node) {
                return ProcessaRegistros::UnescoAPI($record_node, $termo);
            }
        }
        
        return ["status" => "info", "termo" => $termo, "mensagem" => "Dados detalhados da UNESCO indisponíveis."];
    }

    /**
     * [API] Busca composta no Tesauro da UNESCO.
     */
    static function UnescoCompostoAPI(array $termos): array
    {
        $resultados = [];
        foreach ($termos as $termo) {
            $termo = trim($termo);
            if (empty($termo)) continue;
            $resultados[] = self::UnescoAPI($termo);
        }
        return $resultados;
    }

    /**
     * [API] Busca no Wikidata (paralela)
     * CORRIGIDO: Usa a API action=wbsearchentities
     */
    static function WikidataAPI(string $termo): array
    {
        // 1. Busca pelo termo para encontrar Q-IDs
        $url_busca = "https://www.wikidata.org/w/api.php?action=wbsearchentities&search=" . urlencode($termo) . "&language=auto&format=json&limit=5";
        
        $response_busca = self::fazerRequisicaoExterna($url_busca);
        if ($response_busca['status'] !== 'sucesso') return $response_busca;
        
        $data_busca = json_decode($response_busca['dados'], true);
        if (empty($data_busca['search'])) {
             return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado no Wikidata."];
        }
        
        // 2. Processa os Q-IDs encontrados
        $resultados = [];
        foreach($data_busca['search'] as $item) {
            $q_id = $item['id'] ?? null;
            if (!$q_id) continue;
            
            $label = $item['label'] ?? $termo;
            $descricao = $item['description'] ?? null;
            
            $resultados[] = self::processarItemWikidata($q_id, $label, $descricao);
        }
        
        if (count($resultados) == 1) {
            return $resultados[0];
        }
        if (count($resultados) > 1) {
            return $resultados; // Retorna o array de resultados para o front-end lidar com a ambiguidade
        }
        
        return ["status" => "info", "termo" => $termo, "mensagem" => "Termo não encontrado no Wikidata."];
    }

    /**
     * [HELPER] Processa um Q-ID específico do Wikidata
     */
    private static function processarItemWikidata(string $q_id, string $label, ?string $descricao = null): array
    {
        // Usa a API action=wbgetentities para buscar dados por ID
        $url_data = "https://www.wikidata.org/w/api.php?action=wbgetentities&ids=" . $q_id . "&format=json&props=labels|aliases|descriptions";
        $response_data = self::fazerRequisicaoExterna($url_data);
        if ($response_data['status'] !== 'sucesso') {
             return ["status" => "erro", "termo" => $label, "mensagem" => "Falha ao buscar dados do item " . $q_id];
        }
        
        $data_item = json_decode($response_data['dados'], true);
        $entity = $data_item['entities'][$q_id] ?? null;

        if (empty($entity)) {
             return ["status" => "erro", "termo" => $label, "mensagem" => "Item " . $q_id . " inválido."];
        }

        $definicoes = [];
        if (!empty($entity['descriptions'])) {
            foreach ($entity['descriptions'] as $lang => $desc) {
                $definicoes[$lang] = $desc['value'];
            }
        }
        
        $traducoes = [];
        $traducoes_flat = [];
        if (!empty($entity['labels'])) {
            foreach ($entity['labels'] as $lang => $lab) {
                $traducoes[$lang][] = $lab['value'];
                $traducoes_flat[] = $lab['value'];
            }
        }
        
        $sinonimos = [];
        $sinonimos_flat = [];
        if (!empty($entity['aliases'])) {
            foreach ($entity['aliases'] as $lang => $alias_list) {
                foreach ($alias_list as $alias) {
                    $sinonimos[$lang][] = $alias['value'];
                    $sinonimos_flat[] = $alias['value'];
                }
            }
        }

        $consulta_traducoes = implode(" OR ", array_unique($traducoes_flat));
        $consulta_sinonimos = implode(" OR ", array_unique($sinonimos_flat));
        $links_traducoes = ProcessaRegistros::gerarLinksBusca($consulta_traducoes);
        $links_sinonimos = ProcessaRegistros::gerarLinksBusca($consulta_sinonimos);
        
        $termo_display = $entity['labels']['en']['value'] ?? $entity['labels']['pt']['value'] ?? $label;
        $desc_display = $entity['descriptions']['en']['value'] ?? $entity['descriptions']['pt']['value'] ?? $descricao ?? $q_id;
        $termo_display .= " (" . $desc_display . ")";

        return [
            "status" => "sucesso",
            "termo" => $termo_display,
            "definicoes" => $definicoes,
            "traducoes" => $traducoes,
            "sinonimos / relacionados" => $sinonimos,
            "consulta_traducoes" => $consulta_traducoes,
            "consulta_sinonimos / relacionados" => $consulta_sinonimos,
            "links_busca_traducoes" => $links_traducoes,
            "links_busca_sinonimos / relacionados" => $links_sinonimos,
        ];
    }
    
    /**
     * [API] Busca composta no Wikidata
     */
    static function WikidataCompostoAPI(array $termos): array
    {
        $resultados_finais = [];
        foreach ($termos as $termo) {
            $termo = trim($termo);
            if (empty($termo)) continue;
            
            $resultado_busca = self::WikidataAPI($termo);
            
            if (isset($resultado_busca['status'])) {
                $resultados_finais[] = $resultado_busca;
            } elseif (is_array($resultado_busca)) {
                $resultados_finais = array_merge($resultados_finais, $resultado_busca);
            }
        }
        return $resultados_finais;
    }


    /**
     * Função auxiliar para fazer requisições HTTP cURL.
     */
    private static function fazerRequisicaoExterna(string $url, bool $verify_ssl = true): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Datalab UFRGS Query Expander (https://www.ufrgs.br/datalab)',
            'Accept: application/xml, application/json, */*'
        ]);
        if (!$verify_ssl) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        }
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
             return ["status" => "erro_curl", "mensagem" => "Erro de requisição cURL: " . $error];
        }
        
        return ["status" => "sucesso", "dados" => $response];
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
            'Google Scholar' => "https://scholar.google.com/scholar?q={$query}",
            'Web of Science' => "https://www.webofscience.com/wos/woscc/basic-search?queryInput={$query}&searchMode=Basic"
        ];
    }
    
    /**
     * PROCESSA MESH
     */
    static function processarMeshTermo($umls, $termo, $cui) {
        $definicoes_raw = $umls->buscarDefinicoes($cui);
        $traducoes = $umls->buscarTraducoes($cui);
        $sinonimos = $umls->buscarSinonimos($cui);

        $definicoes_limpas = [];
        foreach ($definicoes_raw as $def_html) { 
            $def_texto = strip_tags($def_html); 
            $partes = explode(':', $def_texto, 2);
            if (count($partes) === 2) {
                $definicoes_limpas[trim($partes[0])] = trim($partes[1]);
            } else {
                $definicoes_limpas[] = $def_texto;
            }
        }
        
        $traducoes_flat_array = !empty($traducoes) ? UMLSMeSHService::achatarArray($traducoes) : [];
        $sinonimos_flat_array = !empty($sinonimos) ? UMLSMeSHService::achatarArray($sinonimos) : [];
        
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
    
    /**
     * PROCESSA DECS API
     */
    static function DECSAPI($record)
    {
        $termo = $record['tree']['self']['term_list']['term'] ?? null;
        $definicao_unica = $record['record_list']['record']['definition']['occ']['@attributes']['n'] ?? null;
        $descritores = $record['record_list']['record']['descriptor_list']['descriptor'] ?? [];
        if (!is_array($descritores)) $descritores = [$descritores];
        $descritores_unicos = array_unique($descritores);
        
        $sinonimo_raw = $record['record_list']['record']['synonym_list']['synonym'] ?? null;
        $sinonimo_array = [];
        if (!empty($sinonimo_raw)) {
            $sinonimo_array = is_array($sinonimo_raw) ? $sinonimo_raw : [$sinonimo_raw];
        }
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
    
    /**
     * PROCESSA DECS COMPOSTO API
     */
    static function DECSCompostoAPI($record): array
    {
        return self::DECSAPI($record);
    }

    /**
     * PROCESSA AGROVOC API (CORRIGIDO)
     */
    static function AGROVOCAPI($record, $termo): array
    {
        $termo_principal = $termo; 
        $definicao_val = $record['definition']['value'] ?? $record['definition'][0]['value'] ?? "Definição não disponível no AGROVOC.";
        $definicoes_agrovoc = ["EN" => $definicao_val]; 

        $traducoes_associativas = [];
        $sinonimos_associativos = [];
        $traducoes_flat_array = [];
        $sinonimos_flat_array = [];

        // CORREÇÃO: A API do AGROVOC (Skosmos) retorna um objeto de idiomas
        if (!empty($record['prefLabel'])) {
            foreach ($record['prefLabel'] as $lang => $labelArray) {
                foreach ($labelArray as $label) {
                    $traducoes_associativas[$lang][] = $label;
                    $traducoes_flat_array[] = $label;
                }
            }
        }
        if (!empty($record['altLabel'])) {
            foreach ($record['altLabel'] as $lang => $labelArray) {
                foreach ($labelArray as $label) {
                    $sinonimos_associativos[$lang][] = $label;
                    $sinonimos_flat_array[] = $label;
                }
            }
        }
        $traducoes_unicas = array_unique($traducoes_flat_array);
        $sinonimos_unicos = array_unique($sinonimos_flat_array);

        $consulta_traducoes = implode(' OR ', $traducoes_unicas);
        $consulta_sinonimos = implode(' OR ', $sinonimos_unicos); 
        $links_traducoes = self::gerarLinksBusca($consulta_traducoes);
        $links_sinonimos = self::gerarLinksBusca($consulta_sinonimos);

        return [
            "status" => "sucesso", "termo" => $termo_principal,
            "definicoes" => $definicoes_agrovoc,
            "traducoes" => $traducoes_associativas,
            "sinonimos / relacionados" => $sinonimos_associativos,
            "consulta_traducoes" => $consulta_traducoes,
            "consulta_sinonimos / relacionados" => $consulta_sinonimos,
            "links_busca_traducoes" => $links_traducoes,
            "links_busca_sinonimos / relacionados" => $links_sinonimos,
        ];
    }

    /**
     * PROCESSA UNESCO API (CORRIGIDO)
     */
    static function UnescoAPI($record, $termo): array
    {
        $termo_principal = $termo; 
        $definicao_val = $record['definition']['value'] ?? $record['definition'][0]['value'] ?? "Definição não disponível no Tesauro da UNESCO.";
        $definicoes_unesco = ["EN" => $definicao_val]; 

        $traducoes_associativas = [];
        $sinonimos_associativos = [];
        $traducoes_flat_array = [];
        $sinonimos_flat_array = [];

        // CORREÇÃO: A API da UNESCO (Skosmos) retorna um objeto de idiomas
        if (!empty($record['prefLabel'])) {
            foreach ($record['prefLabel'] as $lang => $labelArray) {
                foreach ($labelArray as $label) {
                    $traducoes_associativas[$lang][] = $label;
                    $traducoes_flat_array[] = $label;
                }
            }
        }
        if (!empty($record['altLabel'])) {
            foreach ($record['altLabel'] as $lang => $labelArray) {
                foreach ($labelArray as $label) {
                    $sinonimos_associativos[$lang][] = $label;
                    $sinonimos_flat_array[] = $label;
                }
            }
        }
        
        $traducoes_unicas = array_unique($traducoes_flat_array);
        $sinonimos_unicos = array_unique($sinonimos_flat_array);

        $consulta_traducoes = implode(' OR ', $traducoes_unicas);
        $consulta_sinonimos = implode(' OR ', $sinonimos_unicos); 
        $links_traducoes = self::gerarLinksBusca($consulta_traducoes);
        $links_sinonimos = self::gerarLinksBusca($consulta_sinonimos);

        return [
            "status" => "sucesso", "termo" => $termo_principal,
            "definicoes" => $definicoes_unesco,
            "traducoes" => $traducoes_associativas,
            "sinonimos / relacionados" => $sinonimos_associativos,
            "consulta_traducoes" => $consulta_traducoes,
            "consulta_sinonimos / relacionados" => $consulta_sinonimos,
            "links_busca_traducoes" => $links_traducoes,
            "links_busca_sinonimos / relacionados" => $links_sinonimos,
        ];
    }
}

class Parser
{
    static function parserQueryExists($request)
    {
        if (!empty($request['search'])) {
            return true;
        } else {
            return false;
        }
    }

    static function parserQuery($request)
    {
        if (!isset($request['search'])) {
            return [];
        }

        $search = trim($request['search']);

        // Suporta "AND" com quaisquer espaços
        $terms = preg_split('/\s+AND\s+/i', $search);

        // Remove espaços extras
        return array_map('trim', $terms);
    }
}