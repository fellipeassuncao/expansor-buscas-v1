<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ============================ CONSTANTS AND CONFIGURATION ============================
class Config {
    const UMLS_BASE_URL = "https://uts-ws.nlm.nih.gov/rest";
    const DECS_BASE_URL = "https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/";
    const WIKIPEDIA_API_URL = "https://pt.wikipedia.org/w/api.php";
    const AGROVOC_API_URL = "https://agrovoc.fao.org/agrovoc/rest/v1/";
    
    public static function getLanguageMapping() {
        return [
            "MSH" => "Inglês", "MSHSPA" => "Espanhol", "MSHFRE" => "Francês", 
            "MSHGER" => "Alemão", "MSHITA" => "Italiano", "MSHDUT" => "Holandês",
            "MSHPOR" => "Português", "MSHRUS" => "Russo", "MSHCHI" => "Chinês",
            "MSHJPN" => "Japonês", "MSHKOR" => "Coreano", "MSHCZE" => "Tcheco",
            "MSHPOL" => "Polonês", "MSHTUR" => "Turco", "MSHDAN" => "Dinamarquês",
            "MSHFIN" => "Finlandês", "MSHHUN" => "Húngaro", "MSHNOR" => "Norueguês",
            "MSHSWE" => "Sueco", "MSHGRE" => "Grego", "MSHSCR" => "Croata",
            "MSHARA" => "Árabe", "MSHBAQ" => "Basco", "MSHEST" => "Estoniano",
            "MSHHEB" => "Hebraico", "MSHISL" => "Islandês", "MSHLAV" => "Letão",
            "MSHLIT" => "Lituano", "MSHUKR" => "Ucraniano"
        ];
    }
    
    public static function getSearchEngines() {
        return [
            'Scielo' => 'https://search.scielo.org/?q=%s&lang=pt&filter[in][]=scl',
            'Pubmed' => 'https://pubmed.ncbi.nlm.nih.gov/?term=%s',
            'Scopus' => 'https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=%s',
            'BVS' => 'https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=%s',
            'Mendeley' => 'https://data.mendeley.com/research-data/?search=%s',
            'Zenodo' => 'https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=%s'
        ];
    }
}

// ============================ CORE SERVICES ============================
class HttpService {
    public static function makeRequest($url, $options = []) {
        $defaultOptions = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_HTTPHEADER => [
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.9'
            ]
        ];
        
        $ch = curl_init();
        curl_setopt_array($ch, $defaultOptions + $options);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("HTTP Request failed: " . $error);
        }
        
        return $response;
    }
    
    public static function makeJsonRequest($url, $options = []) {
        $response = self::makeRequest($url, $options);
        return json_decode($response, true);
    }
    
    public static function makeXmlRequest($url, $options = []) {
        $response = self::makeRequest($url, $options);
        $xml = simplexml_load_string($response);
        return json_decode(json_encode($xml), true);
    }
}

// ============================ UMLS/MESH SERVICE ============================
class UMLSMeSHService {
    private $apiKey;
    
    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }
    
    public function searchTerm($term) {
        $url = Config::UMLS_BASE_URL . "/search/current?string=" . urlencode($term) . 
               "&searchType=exact&apiKey={$this->apiKey}";
        
        $result = HttpService::makeJsonRequest($url);
        
        if (!empty($result['result']['results'])) {
            foreach ($result['result']['results'] as $item) {
                if (!empty($item['ui']) && $item['ui'] !== "NONE") {
                    return $item['ui'];
                }
            }
        }
        return null;
    }
    
    public function getTermData($cui, $endpoint, $params = []) {
        $defaultParams = ['apiKey' => $this->apiKey];
        $queryString = http_build_query($defaultParams + $params);
        
        $url = Config::UMLS_BASE_URL . "/content/current/CUI/{$cui}/{$endpoint}?{$queryString}";
        return HttpService::makeJsonRequest($url);
    }
    
    public function getTranslations($cui) {
        $translations = [];
        $languageMapping = Config::getLanguageMapping();
        
        foreach ($languageMapping as $code => $language) {
            $result = $this->getTermData($cui, 'atoms', [
                'sabs' => $code,
                'termType' => 'MH',
                'ttys' => 'MH'
            ]);
            
            if (!empty($result['result'])) {
                foreach ($result['result'] as $item) {
                    if (!empty($item['name'])) {
                        $translations[$language][] = $item['name'];
                    }
                }
            }
        }
        
        return $translations;
    }
    
    public function getDefinitions($cui) {
        $result = $this->getTermData($cui, 'definitions');
        $definitions = [];
        $languageMapping = Config::getLanguageMapping();
        
        if (!empty($result['result'])) {
            foreach ($result['result'] as $item) {
                if (!empty($item['value']) && !empty($item['rootSource'])) {
                    $language = $languageMapping[$item['rootSource']] ?? $item['rootSource'];
                    $definitions[] = "<strong>{$language}: </strong>" . $item['value'];
                }
            }
        }
        
        return $definitions;
    }
    
    public function getSynonyms($cui) {
        $synonyms = [];
        $languageMapping = Config::getLanguageMapping();
        
        foreach ($languageMapping as $code => $language) {
            $result = $this->getTermData($cui, 'atoms', [
                'sabs' => $code,
                'termType' => 'MH',
                'ttys' => 'ET'
            ]);
            
            if (!empty($result['result'])) {
                foreach ($result['result'] as $item) {
                    if (!empty($item['name'])) {
                        $synonyms[$language][] = $item['name'];
                    }
                }
            }
        }
        
        return $synonyms;
    }
    
    public function getRelatedTerms($cui) {
        $related = [];
        $languageMapping = Config::getLanguageMapping();
        
        foreach ($languageMapping as $code => $language) {
            $result = $this->getTermData($cui, 'atoms', [
                'sabs' => $code,
                'REL' => 'RQ',
                'ttys' => 'MH'
            ]);
            
            if (!empty($result['result'])) {
                foreach ($result['result'] as $item) {
                    if (!empty($item['relatedIdName']) && !empty($item['rel']) && $item['rel'] === 'RT') {
                        $related[$language][] = $item['relatedIdName'];
                    }
                }
            }
        }
        
        return $related;
    }

    public function buscarCUI($termo) {
        return $this->searchTerm($termo);
    }
    
    public function buscarDefinicoes($cui) {
        return $this->getDefinitions($cui);
    }
    
    public function buscarTraducoes($cui) {
        return $this->getTranslations($cui);
    }
    
    public function buscarSinonimos($cui) {
        return $this->getSynonyms($cui);
    }
    
    public function achatarArray($array) {
        return $this->flattenArray($array);
    }
    
    /**
     * Função para achatar um array (quando contém sub-arrays)
     */
    private function flattenArray($array) {
        $resultado = [];
        foreach ($array as $elemento) {
            if (is_array($elemento)) {
                $resultado = array_merge($resultado, $this->flattenArray($elemento));
            } else {
                $resultado[] = (string) $elemento;
            }
        }
        return $resultado;
    }
}

// ============================ EXTERNAL DATA SERVICES ============================
abstract class ExternalDataService {
    abstract public static function search($term);
    
    protected static function generateSearchLinks($label, $terms, $searchEngines = null) {
        if (empty($terms)) return;
        
        $searchEngines = $searchEngines ?? Config::getSearchEngines();
        $queryString = urlencode(implode(' OR ', $terms));
        
        echo '<span class="small text-body-secondary">Pesquisar por ' . strtolower($label) . ': </span>';
        foreach ($searchEngines as $name => $url) {
            echo '<a class="btn btn-primary btn-sm me-2" href="' . sprintf($url, $queryString) . '" target="_blank">' . $name . '</a>';
        }
        echo '<br>';
    }
}

class DECSService extends ExternalDataService {
    public static function search($term, $exact = false) {
        $url = Config::DECS_BASE_URL . ($exact ? '?bool=107%20' : '?words=') . urlencode(trim($term));
        $data = HttpService::makeXmlRequest($url);
        
        return DECSProcessor::process($data);
    }
    
    public static function searchMultiple($terms) {
        $results = [];
        foreach ($terms as $term) {
            $results[] = self::search($term, true);
        }
        return $results;
    }
}

class WikipediaService extends ExternalDataService {
    public static function search($term) {
        $params = [
            'action' => 'query',
            'format' => 'json',
            'prop' => 'langlinks',
            'lllimit' => 500,
            'titles' => urlencode(strtolower(trim($term)))
        ];
        
        $url = Config::WIKIPEDIA_API_URL . '?' . http_build_query($params);
        $data = HttpService::makeJsonRequest($url);
        
        return WikipediaProcessor::process($data);
    }
    
    public static function searchMultiple($terms) {
        $results = [];
        foreach ($terms as $term) {
            $results[] = self::search($term);
        }
        return $results;
    }
}

class AGROVOCService extends ExternalDataService {
    public static function search($term) {
        $searchUrl = Config::AGROVOC_API_URL . "search/?lang=pt-BR&query=" . urlencode($term);
        $searchData = HttpService::makeJsonRequest($searchUrl);
        
        $results = [];
        foreach ($searchData['results'] as $result) {
            $detailUrl = Config::AGROVOC_API_URL . "data/?format=application/json&uri=" . urlencode($result['uri']);
            $detailData = HttpService::makeJsonRequest($detailUrl);
            
            if (isset($detailData['graph'][3])) {
                $results[] = AGROVOCProcessor::process($detailData['graph'][3], $term);
            }
        }
        
        return $results;
    }
}

// ============================ DATA PROCESSORS ============================
abstract class DataProcessor {
    abstract public static function process($data, $term = null);
    
    protected static function renderCard($title, $content, $searchTerms = [], $relatedTerms = []) {
        echo '<div class="card mb-3">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">' . htmlspecialchars($title) . '</h5>';
        echo '<p class="card-text">' . $content . '</p>';
        
        if (!empty($searchTerms)) {
            echo '<p class="card-text">';
            ExternalDataService::generateSearchLinks('traduções', $searchTerms);
            echo '</p>';
        }
        
        if (!empty($relatedTerms)) {
            echo '<p class="card-text">';
            ExternalDataService::generateSearchLinks('termos relacionados', $relatedTerms);
            echo '</p>';
        }
        
        echo '</div></div>';
    }
}

class DECSProcessor extends DataProcessor {
    public static function process($data, $term = null) {
        if (!isset($data['decsws_response'])) {
            return null;
        }
        
        $response = $data['decsws_response'];
        $record = $response['record_list']['record'] ?? null;
        
        if (!$record) {
            return null;
        }
        
        $title = $response['tree']['self']['term_list']['term'] ?? 'N/A';
        $definition = $record['definition']['occ']['@attributes']['n'] ?? 'Definição não disponível';
        
        $searchTerms = $record['descriptor_list']['descriptor'] ?? [];
        $relatedTerms = $record['synonym_list']['synonym'] ?? [];
        
        if (!is_array($searchTerms)) $searchTerms = [$searchTerms];
        if (!is_array($relatedTerms)) $relatedTerms = [$relatedTerms];
        
        $content = "<b>Definição:</b> {$definition}<br/>";
        $content .= "<b>Consulta por traduções:</b> " . implode(' OR ', $searchTerms) . "<br/>";
        $content .= "<b>Consulta por termos relacionados:</b> " . implode(' OR ', $relatedTerms);
        
        self::renderCard($title, $content, $searchTerms, $relatedTerms);
        
        return compact('title', 'definition', 'searchTerms', 'relatedTerms');
    }
}

class WikipediaProcessor extends DataProcessor {
    public static function process($data, $term = null) {
        if (!isset($data['query']['pages']) || empty($data['query']['pages'])) {
            echo 'Sem resultados';
            return null;
        }
        
        $results = [];
        foreach ($data['query']['pages'] as $page) {
            if (isset($page['pageid'])) {
                $title = $page['title'] ?? 'N/A';
                $searchTerms = [];
                
                if (isset($page['langlinks']) && is_array($page['langlinks'])) {
                    foreach ($page['langlinks'] as $langlink) {
                        if (isset($langlink['*'])) {
                            $searchTerms[] = $langlink['*'];
                        }
                    }
                }
                
                $content = "<b>Consulta por traduções:</b> " . 
                          (!empty($searchTerms) ? implode(' OR ', $searchTerms) : 'Sem traduções disponíveis');
                
                self::renderCard(
                    '<a href="https://pt.wikipedia.org/?curid=' . $page['pageid'] . '">' . $title . '</a>',
                    $content,
                    $searchTerms
                );
                
                $results[] = compact('title', 'searchTerms');
            }
        }
        
        return $results;
    }
}

class AGROVOCProcessor extends DataProcessor {
    public static function process($data, $term = null) {
        $searchTerms = [];
        
        foreach ($data['prefLabel'] as $prefLabel) {
            $searchTerms[] = $prefLabel['value'];
        }
        
        $content = "<b>Consulta por traduções:</b> " . implode(' OR ', $searchTerms);
        
        self::renderCard(
            '<a href="' . ($data['uri'] ?? '#') . '">' . ($term ?? 'N/A') . '</a>',
            $content,
            $searchTerms
        );
        
        return compact('searchTerms');
    }
}

// ============================ QUERY PARSER ============================
class Parser {
    public static function parserQueryExists($request) {
        return !empty($request['search']);
    }
    
    public static function parserQuery($request) {
        if (!self::parserQueryExists($request)) {
            return [];
        }
        
        return array_map('trim', explode("AND", $request['search']));
    }
}

// ============================ MAIN EXECUTION (Example usage) ============================
/*
// Example usage:
try {
    // Initialize services
    $meshService = new UMLSMeSHService($MESH_API_KEY);
    
    // Parse query
    if (QueryParser::hasSearchQuery($_REQUEST)) {
        $terms = QueryParser::parseQuery($_REQUEST);
        
        // Process each term
        foreach ($terms as $term) {
            // UMLS/MESH search
            $cui = $meshService->searchTerm($term);
            if ($cui) {
                $translations = $meshService->getTranslations($cui);
                $definitions = $meshService->getDefinitions($cui);
                $synonyms = $meshService->getSynonyms($cui);
                $related = $meshService->getRelatedTerms($cui);
            }
            
            // DECS search
            DECSService::search($term);
            
            // Wikipedia search
            WikipediaService::search($term);
            
            // AGROVOC search
            AGROVOCService::search($term);
        }
    }
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
*/