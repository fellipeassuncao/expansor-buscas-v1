<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

class UMLSMeSHService {
    private $MESH_API_KEY;
    private $baseUrl = "https://uts-ws.nlm.nih.gov/rest";

    // Constante das bases de pesquisa para uso geral (se necessário)
    const BASES_PESQUISA = [
        'Scielo' => 'https://search.scielo.org/?q=%s&lang=pt&filter%5Bin%5D%5B%5D=scl',
        'Pubmed' => 'https://pubmed.ncbi.nlm.nih.gov/?term=%s',
        'Scopus' => 'https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=%s',
        'BVS' => 'https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=%s',
        'Mendeley Data' => 'https://data.mendeley.com/research-data/?search=%s',
        'Zenodo' => 'https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=%s'
    ];


    public function __construct($MESH_API_KEY) {
        $this->MESH_API_KEY = $MESH_API_KEY;
    }

    /**
     * Função para achatar um array (quando contém sub-arrays)
     */
    public function achatarArray($array) {
        $resultado = [];
        foreach ($array as $elemento) {
            if (is_array($elemento)) {
                $resultado = array_merge($resultado, $this->achatarArray($elemento)); // Usa o método da própria classe
            } else {
                $resultado[] = (string) $elemento;
            }
        }
        return $resultado;
    }

    /**
     * Gera links de pesquisa para diferentes bases de dados.
     */
    public static function gerarLinksConsulta($label, $termos, $bases) {
        // Se 'termos' for uma string única de termos "OR", converte para array para implodir
        if (!is_array($termos)) {
             $termos = explode(" OR ", $termos);
        }
        
        // Remove termos vazios ou nulos antes de continuar
        $termos_limpos = array_filter($termos);
        
        if (empty($termos_limpos)) return;

        echo '<span class="small text-body-secondary">' . $label . ': </span>';
        
        // Se o array de bases for associativo (Nome => URL completa), usa diretamente
        if (array_keys($bases) !== range(0, count($bases) - 1)) {
             $consulta = urlencode(implode(' OR ', $termos_limpos));
             foreach ($bases as $nome => $url) {
                 // Verifica se a URL contém %s (placeholder) ou é a URL de consulta final
                 if (strpos($url, '%s') !== false) {
                     $link = sprintf($url, $consulta);
                 } else {
                     // Se for um array de links já prontos (como vem de ProcessaRegistros), usa como está
                     $link = $url;
                 }
                 echo '<a class="btn btn-primary btn-sm me-2" href="' . $link . '" target="_blank">' . $nome . '</a>';
             }
        } else {
            // Caso em que o $bases é um array simples, não aplicável para esta função no contexto da Exibicao
            return;
        }

        echo '<br>';
    }


    /**
     * Busca o CUI do termo médico no UMLS/MeSH.
     */
    public function buscarCUI($termo) {
        $url = "{$this->baseUrl}/search/current?string=" . urlencode($termo) . "&searchType=exact&apiKey={$this->MESH_API_KEY}";
        $resultado = $this->fazerRequisicao($url);

        if (!empty($resultado['result']['results'])) {
            foreach ($resultado['result']['results'] as $item) {
                if (!empty($item['ui']) && $item['ui'] !== "NONE") {
                    return $item['ui'];
                }
            }
        }
        return null;
    }

    /**
     * Obtém as traduções do termo em diferentes idiomas no MeSH.
     */
    public function buscarTraducoes($cui) {
        // Mapeamento dos códigos para os nomes dos idiomas
        $idiomas = [
            "MSH" => "Inglês",
            "MSHSPA" => "Espanhol",
            "MSHFRE" => "Francês",
            "MSHPOR" => "Português",
            "MSHRUS" => "Russo",
            "MSHCHI" => "Chinês",
            "MSHJPN" => "Japonês",
            "MSHKOR" => "Coreano",
            "MSHCZE" => "Tcheco",
            "MSHPOL" => "Polonês",
            "MSHTUR" => "Turco",
            "MSHDAN" => "Dinamarquês",
            "MSHFIN" => "Finlandês",
            "MSHHUN" => "Húngaro",
            "MSHNOR" => "Norueguês",
            "MSHSWE" => "Sueco",
            "MSHGRE" => "Grego",
            "MSHSCR" => "Croata",
            "MSHARA" => "Árabe",
            "MSHBAQ" => "Basco",
            "MSHEST" => "Estoniano",
            "MSHHEB" => "Hebraico",
            "MSHISL" => "Islandês",
            "MSHLAV" => "Letão",
            "MSHLIT" => "Lituano",
            "MSHUKR" => "Ucraniano"
        ];

        $traducoes = [];

        foreach ($idiomas as $codigoIdioma => $nomeIdioma) {
            $url = "{$this->baseUrl}/content/current/CUI/{$cui}/atoms?sabs={$codigoIdioma}&termType=MH&ttys=MH&apiKey={$this->MESH_API_KEY}";
            $resultado = $this->fazerRequisicao($url);

            if (!empty($resultado['result'])) {
                foreach ($resultado['result'] as $item) {
                    if (!empty($item['name'])) {
                        $traducoes[$nomeIdioma][] = $item['name']; // Usa o nome do idioma em vez do código
                    }
                }
            }
        }

        return $traducoes;
    }
    
    /**
     * Obtém as definições do termo no MeSH, filtradas por idiomas escolhidos.
     */
    public function buscarDefinicoes($cui) {
        // Mapeamento de rootSource para nomes de idiomas legíveis
        $idiomas = [
            "MSH" => "Inglês",
            "MSHSPA" => "Espanhol",
            "MSHFRE" => "Francês",
            "MSHGER" => "Alemão",
            "MSHITA" => "Italiano",
            "MSHDUT" => "Holandês",
            "MSHPOR" => "Português",
            "MSHRUS" => "Russo",
            "MSHCHI" => "Chinês",
            "MSHJPN" => "Japonês",
            "MSHKOR" => "Coreano",
            "MSHCZE" => "Tcheco",
            "MSHPOL" => "Polonês",
            "MSHTUR" => "Turco",
            "MSHDAN" => "Dinamarquês",
            "MSHFIN" => "Finlandês",
            "MSHHUN" => "Húngaro",
            "MSHNOR" => "Norueguês",
            "MSHSWE" => "Sueco",
            "MSHGRE" => "Grego",
            "MSHSCR" => "Croata",
            "MSHARA" => "Árabe",
            "MSHBAQ" => "Basco",
            "MSHEST" => "Estoniano",
            "MSHHEB" => "Hebraico",
            "MSHISL" => "Islandês",
            "MSHLAV" => "Letão",
            "MSHLIT" => "Lituano",
            "MSHUKR" => "Ucraniano"
        ];

        // Defina quais idiomas devem aparecer no resultado
        $idiomasPermitidos = [
            "Inglês",      // MSH
            "Espanhol",    // MSHSPA
            "Francês",     // MSHFRE
            "Alemão",      // MSHGER
            "Italiano",    // MSHITA
            "Holandês",    // MSHDUT
            "Português",   // MSHPOR
            "Russo",       // MSHRUS
            "Chinês",      // MSHCHI
            "Japonês",     // MSHJPN
            "Coreano",     // MSHKOR
            "Tcheco",      // MSHCZE
            "Polonês",     // MSHPOL
            "Turco",       // MSHTUR
            "Dinamarquês", // MSHDAN
            "Finlandês",   // MSHFIN
            "Húngaro",     // MSHHUN
            "Norueguês",   // MSHNOR
            "Sueco",       // MSHSWE
            "Grego",       // MSHGRE
            "Croata",      // MSHSCR
            "Árabe",       // MSHARA
            "Basco",       // MSHBAQ
            "Estoniano",   // MSHEST
            "Hebraico",    // MSHHEB
            "Islandês",    // MSHISL
            "Letão",       // MSHLAV
            "Lituano",     // MSHLIT
            "Ucraniano"    // MSHUKR
        ];

        $url = "{$this->baseUrl}/content/current/CUI/{$cui}/definitions?apiKey={$this->MESH_API_KEY}";
        $resultado = $this->fazerRequisicao($url);

        $definicoes = [];

        if (!empty($resultado['result'])) {
            foreach ($resultado['result'] as $index => $item) {
                if (!empty($item['value']) && !empty($item['rootSource'])) {
                    $rootSource = $item['rootSource'];
                    $idioma = $idiomas[$rootSource] ?? $rootSource; // Usa nome amigável ou rootSource como fallback
                    
                    // Só adiciona se estiver na lista permitida
                    if (in_array($idioma, $idiomasPermitidos)) {
                        $definicoes[] = "<strong>{$idioma}: </strong>" . $item['value']; 
                    }
                }
            }
        }

        return $definicoes;
    }

    public function buscarSinonimos($cui) {
        // Mapeamento dos códigos para os nomes dos idiomas
        $idiomas = [
            "MSH" => "Inglês",
            "MSHSPA" => "Espanhol",
            "MSHFRE" => "Francês",
            "MSHGER" => "Alemão",
            "MSHITA" => "Italiano",
            "MSHDUT" => "Holandês",
            "MSHPOR" => "Português",
            "MSHRUS" => "Russo",
            "MSHCHI" => "Chinês",
            "MSHJPN" => "Japonês",
            "MSHKOR" => "Coreano",
            "MSHCZE" => "Tcheco",
            "MSHPOL" => "Polonês",
            "MSHTUR" => "Turco",
            "MSHDAN" => "Dinamarquês",
            "MSHFIN" => "Finlandês",
            "MSHHUN" => "Húngaro",
            "MSHNOR" => "Norueguês",
            "MSHSWE" => "Sueco",
            "MSHGRE" => "Grego",
            "MSHSCR" => "Croata",
            "MSHARA" => "Árabe",
            "MSHBAQ" => "Basco",
            "MSHEST" => "Estoniano",
            "MSHHEB" => "Hebraico",
            "MSHISL" => "Islandês",
            "MSHLAV" => "Letão",
            "MSHLIT" => "Lituano",
            "MSHUKR" => "Ucraniano"
        ];

        $sinonimos = [];

        foreach ($idiomas as $codigoIdioma => $nomeIdioma) {
            $url = "{$this->baseUrl}/content/current/CUI/{$cui}/atoms?sabs={$codigoIdioma}&termType=MH&ttys=ET&apiKey={$this->MESH_API_KEY}";
            $resultado = $this->fazerRequisicao($url);

            if (!empty($resultado['result'])) {
                foreach ($resultado['result'] as $item) {
                    if (!empty($item['name'])) {
                        $sinonimos[$nomeIdioma][] = $item['name']; // Usa o nome do idioma em vez do código
                    }
                }
            }
        }

        return $sinonimos;
    }

    public function buscarRelacionados($cui) {
        // Mapeamento dos códigos MeSH para os nomes dos idiomas
        $idiomas = [
            "MSH" => "Inglês",
            "MSHSPA" => "Espanhol",
            "MSHFRE" => "Francês",
            "MSHGER" => "Alemão",
            "MSHITA" => "Italiano",
            "MSHDUT" => "Holandês",
            "MSHPOR" => "Português",
            "MSHRUS" => "Russo",
            "MSHCHI" => "Chinês",
            "MSHJPN" => "Japonês",
            "MSHKOR" => "Coreano",
            "MSHCZE" => "Tcheco",
            "MSHPOL" => "Polonês",
            "MSHTUR" => "Turco",
            "MSHDAN" => "Dinamarquês",
            "MSHFIN" => "Finlandês",
            "MSHHUN" => "Húngaro",
            "MSHNOR" => "Norueguês",
            "MSHSWE" => "Sueco",
            "MSHGRE" => "Grego",
            "MSHSCR" => "Croata",
            "MSHARA" => "Árabe",
            "MSHBAQ" => "Basco",
            "MSHEST" => "Estoniano",
            "MSHHEB" => "Hebraico",
            "MSHISL" => "Islandês",
            "MSHLAV" => "Letão",
            "MSHLIT" => "Lituano",
            "MSHUKR" => "Ucraniano"
        ];

        $relacionados = [];

        foreach ($idiomas as $codigoIdioma => $nomeIdioma) {
            $url = "{$this->baseUrl}/content/current/CUI/{$cui}/atoms?sabs={$codigoIdioma}&REL=RQ&ttys=MH&apiKey={$this->MESH_API_KEY}";
            $resultado = $this->fazerRequisicao($url);

            if (!empty($resultado['result'])) {
                foreach ($resultado['result'] as $item) {
                    if (!empty($item['relatedIdName']) && !empty($item['rel']) && $item['rel'] === 'RT') {
                        $relacionados[$nomeIdioma][] = $item['relatedIdName'];
                    }
                }
            }
        }

        return $relacionados;
    }

    /**
     * Função auxiliar para fazer requisições HTTP e retornar os dados decodificados.
     */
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
    static function DECS($termo)
    {
        // Get cURL resource
        $curl = curl_init();
        // Set some options - we are passing in a useragent too here
        curl_setopt_array(
            $curl,
            array(
                CURLOPT_RETURNTRANSFER => 1,
                CURLOPT_URL => 'https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?words=' . trim(urlencode($termo)) . '',
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_9_3) AppleWebKit/537.75.14 (KHTML, like Gecko) Version/7.0.3 Safari/7046A194A'
            )
        );
        // Send the request & save response to $resp
        $resp = curl_exec($curl);
        $xml_extracted = simplexml_load_string($resp);
        $data = json_decode(json_encode($xml_extracted), true);
        if (isset($data['decsws_response']['tree'])) {
            ProcessaRegistros::DECS($data['decsws_response']);
        } elseif (isset($data['decsws_response'])) {
            if (count($data['decsws_response']) > 0) {
                foreach ($data['decsws_response'] as $record) {
                    ProcessaRegistros::DECS($record);
                }
            }
        }
    }

    static function exatoDECS($termo)
    {

        // URL que você deseja acessar
        $url = 'https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?bool=107%20' . trim(urlencode($termo)) . '';

        // Inicializa a sessão cURL
        $ch = curl_init();

        // Configurações da sessão cURL
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,image/apng,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.9'
        ]);

        // Executa a sessão cURL e armazena a resposta
        $response = curl_exec($ch);

        // Verifica se houve algum erro
        if (curl_errno($ch)) {
            echo 'Erro: ' . curl_error($ch);
        } else {
            // Exibe a resposta
            $xml_extracted = simplexml_load_string($response);
            $data = json_decode(json_encode($xml_extracted), true);
            //echo "<pre>" . print_r($data, true) . "</pre>";
            if (isset($data['decsws_response']['tree'])) {
                ProcessaRegistros::DECS($data['decsws_response']);
            } elseif (isset($data['decsws_response'])) {
                if (count($data['decsws_response']) > 0) {
                    foreach ($data['decsws_response'] as $record) {
                        ProcessaRegistros::DECS($record);
                    }
                }
            }
        }

        // Fecha a sessão cURL
        curl_close($ch);
    }
    static function exatoDECSAPI($termo): array
    {
        // URL para busca exata (bool=107)
        $url = 'https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?bool=107%20' . trim(urlencode($termo)) . '';

        // Inicializa a sessão cURL
        $ch = curl_init();

        // Configurações da sessão cURL
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Mozilla/5.0 (API Consumer)', // User-Agent mais profissional
            'Accept: application/xml' // Solicitando XML para simplexml
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
             return ["status" => "erro_curl", "mensagem" => "Erro de requisição cURL para DECS: " . $error];
        }

        // Processamento XML/JSON
        $xml_extracted = @simplexml_load_string($response); 
        
        if ($xml_extracted === false) {
             return ["status" => "info", "mensagem" => "Termo não encontrado em DECS Exato ou erro de XML."];
        }
        
        $data = json_decode(json_encode($xml_extracted), true);
        
        $registro_decs = [];

        // Sua lógica original de extração de dados (Chamando a função DECS_API)
        if (isset($data['decsws_response']['tree'])) {
            $registro_decs = ProcessaRegistros::DECSAPI($data['decsws_response']);
        } elseif (isset($data['decsws_response']) && is_array($data['decsws_response'])) {
            $primeiro_registro = current($data['decsws_response']);
            if (is_array($primeiro_registro)) {
                $registro_decs = ProcessaRegistros::DECSAPI($primeiro_registro);
            }
        }

        if (empty($registro_decs)) {
            return ["status" => "info", "mensagem" => "Termo não encontrado em DECS Exato."];
        }
        
        return $registro_decs;
    }

    
    static function exatoDECSComposto($termos)
    {
        // CORREÇÃO: Inicializa os arrays antes do loop
        $consultaArray = [];
        $sinonimoArray = [];

        echo '<div class="card-group">';
        foreach ($termos as $termo) {
            //var_dump($termo);
            // URL que você deseja acessar
            $url = 'https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?bool=107%20' . urlencode(trim($termo)) . '';

            // Inicializa a sessão cURL
            $ch = curl_init();

            // Configurações da sessão cURL
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.9'
            ]);

            // Executa a sessão cURL e armazena a resposta
            $response = curl_exec($ch);

            // Verifica se houve algum erro
            if (curl_errno($ch)) {
                echo 'Erro: ' . curl_error($ch);
            } else {
                // Exibe a resposta
                $xml_extracted = simplexml_load_string($response);
                $data = json_decode(json_encode($xml_extracted), true);
                //echo "<pre>" . print_r($data, true) . "</pre>";
                if (isset($data['decsws_response']['tree'])) {
                    //ProcessaRegistros::DECSComposto($data['decsws_response']);

                    echo '<div class="card mb-3">';
                    echo '<div class="card-body">';
                    echo '<h5 class="card-title">' . $data['decsws_response']['tree']['self']['term_list']['term'] . '</h5>';
                    echo '<p class="card-text"><b>Definição:</b> ' . $data['decsws_response']['record_list']['record']['definition']['occ']['@attributes']['n'] . '<br/>';

                    //echo "<pre>" . print_r($record['record_list']['record']['synonym_list'], true) . "</pre>";
                    echo '<b>Consulta por traduções:</b> ' . implode(' OR ', $data['decsws_response']['record_list']['record']['descriptor_list']['descriptor']) . '<br/>';
                    
                    // Lógica para preencher $sinonimoArray
                    $currentSynonymArray = [];
                    $synonymList = $data['decsws_response']['record_list']['record']['synonym_list']['synonym'] ?? [];
                    
                    if (!empty($synonymList)) {
                        if (is_array($synonymList)) {
                            // CORREÇÃO: Adiciona o termo atual aos sinônimos
                            $currentSynonymArray = $synonymList;
                        } else {
                            $currentSynonymArray[] = $synonymList;
                        }
                    }
                    $currentSynonymArray[] = $data['decsws_response']['tree']['self']['term_list']['term'];
                    
                    $sinonimoArray[] = '(' . implode(' OR ', array_unique($currentSynonymArray)) . ')';
                    
                    echo '<b>Consulta por termos relacionados:</b> ' . end($sinonimoArray) . '</p>';


                    $consultaArray[] = '(' . implode(' OR ', $data['decsws_response']['record_list']['record']['descriptor_list']['descriptor']) . ')';

                    echo '</div>';
                    echo '</div>';
                } elseif (isset($data['decsws_response'])) {
                    if (count($data['decsws_response']) > 0) {
                        foreach ($data['decsws_response'] as $record) {
                            ProcessaRegistros::DECSComposto($record);
                        }
                    }
                } else {
                    echo "A pesquisa não retornou nenhum dado";
                }
            }

            // Fecha a sessão cURL
            curl_close($ch);
        }

        echo "</div>";

        // Aqui, use as variáveis $consultaArray e $sinonimoArray que foram acumuladas
        
        $consultaString = implode(' AND ', $consultaArray);
        $sinonimoString = implode(' AND ', $sinonimoArray);


        echo '<p class="card-text"></p>';
        echo '<p class="card-text"><small class="text-body-secondary">Pesquisar por traduções: ';
        echo '<a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . urlencode($consultaString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($consultaString) . '" target="_blank">Pubmed</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($consultaString) . '" target="_blank">Scopus</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=' . urlencode($consultaString) . ';" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . urlencode($consultaString) . '" target="_blank">Mendeley Data</a>';
        echo '<a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($consultaString) . '" target="_blank">Zenodo</a>';

        echo '</small></br>';
        
        if (!empty($sinonimoArray)) {
            // CORREÇÃO: Usa $sinonimoString acumulado
            echo '<small class="text-body-secondary">Pesquisar por termos relacioandos: ';
            echo '<a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . urlencode($sinonimoString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($sinonimoString) . '" target="_blank">Pubmed</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($sinonimoString) . '" target="_blank">Scopus</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&search_form_submit=&q=' . urlencode($sinonimoString) . '" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . urlencode($sinonimoString) . '" target="_blank">Mendeley Data</a>';
            echo '<a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($sinonimoString) . '" target="_blank">Zenodo</a>';

            echo '</small></p>';
        }
    }

    static function ExatoDecsCompostoAPI(array $termos): array
    {
        $resultados_compostos = [];
        
        foreach ($termos as $termo_bruto) {
            $termo = trim($termo_bruto);
            if (empty($termo)) continue;

            $url = 'https://decs.bvsalud.org/cgi-bin/mx/cgi=@vmx/decs/?bool=107%20' . urlencode($termo) . '';

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'User-Agent: Mozilla/5.0 (API Consumer)', 
                'Accept: application/xml' 
            ]);

            $response = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                 $resultados_compostos[] = ["termo" => $termo, "status" => "erro_curl", "mensagem" => "Erro cURL: " . $error];
                 continue;
            }

            $xml_extracted = @simplexml_load_string($response); 
            
            if ($xml_extracted === false) {
                 $resultados_compostos[] = ["termo" => $termo, "status" => "info", "mensagem" => "Sem retorno XML do DECS."];
                 continue;
            }
            
            $data = json_decode(json_encode($xml_extracted), true);

            // Tenta processar o resultado
            if (isset($data['decsws_response']['tree'])) {
                // Caso de resultado único que precisa ser processado
                $resultados_compostos[] = ProcessaRegistros::DECSCompostoAPI($data['decsws_response']);
            } elseif (isset($data['decsws_response']) && is_array($data['decsws_response'])) {
                // Caso de múltiplos resultados em um array
                foreach ($data['decsws_response'] as $record) {
                    // Chamando a função de processamento para cada registro encontrado
                    $resultados_compostos[] = ProcessaRegistros::DECSCompostoAPI($record);
                }
            } else {
                 $resultados_compostos[] = ["termo" => $termo, "status" => "info", "mensagem" => "Termo não encontrado em DECS Composto."];
            }
        }
        
        return $resultados_compostos;
    }
    static function Wikipedia($termo)
    {
        $url = "https://pt.wikipedia.org/w/api.php?action=query&format=json&prop=langlinks&lllimit=500&titles=" . trim(urlencode(strtolower($termo))) . "";
        stream_context_set_default([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
            'http' => [
                'ignore_errors' => true,
            ]
        ]);
        $resp = file_get_contents($url);
        $data = json_decode($resp, true);
        ProcessaRegistros::Wikipedia($data);
        //echo "<pre>" . print_r($data, true) . "</pre>";
    }

    static function WikipediaComposto($termos)
    {
        // CORREÇÃO: Inicializa $sinonimosArray antes do loop
        $sinonimosArray = [];
        
        echo '<div class="card-group">';
        foreach ($termos as $termo) {
            $url = "https://pt.wikipedia.org/w/api.php?action=query&format=json&prop=langlinks&lllimit=500&titles=" . trim(urlencode(strtolower($termo))) . "";
            stream_context_set_default([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
                'http' => [
                    'ignore_errors' => true,
                ]
            ]);
            $resp = file_get_contents($url);
            $data = json_decode($resp, true);
            foreach ($data['query']['pages'] as $page) {
                echo '<div class="card mb-3">';
                echo '<div class="card-body">';
                echo '<h5 class="card-title"><a href="https://pt.wikipedia.org/?curid=' . $page['pageid'] . '">' . $page['title'] . '</a></h5>';
                $sinonimoArray = [];
                if (isset($page['langlinks']) && is_array($page['langlinks'])) {
                    foreach ($page['langlinks'] as $langlink) {
                        $sinonimoArray[] = $langlink['*'];
                    }
                }
                echo '<p class="card-text"><b>Consulta por traduções:</b> ' . implode(' OR ', $sinonimoArray) . '</p>';
                
                // Adiciona a string de consulta para o array externo
                if (!empty($sinonimoArray)) {
                    $sinonimosArray[] =  '(' . implode(' OR ', $sinonimoArray) . ')';
                }

                echo '</div>';
                echo '</div>';
            }
            // CORREÇÃO: Fecha a div correta. A div 'card-group' é fechada após o loop.
            //echo '</div">'; 
        }

        echo '</div>';


        echo '</div><div><p><small class="text-body-secondary">Pesquisar por traduções: ';
        
        $sinonimoString = implode(' OR ', $sinonimosArray); // Cria a string de busca combinada

        echo '<a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . urlencode($sinonimoString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($sinonimoString) . '" target="_blank">Pubmed</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($sinonimoString) . '" target="_blank">Scopus</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=&search_form_submit=&q=' . urlencode($sinonimoString) . '" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . urlencode($sinonimoString) . '" target="_blank">Mendeley Data</a>';
        echo '<a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($sinonimoString) . '" target="_blank">Zenodo</a>';


        echo '</small></p></div>';
        //echo "<pre>" . print_r($data, true) . "</pre>";
    }

    /**
     * Busca AGROVOC em duas etapas (busca inicial e detalhes por URI) e retorna um array padronizado.
     * @param string $termo O termo de busca.
     * @return array
     */
    static function AGROVOC(string $termo): array
    
    {
        // --- ETAPA 1: Busca Inicial ---
        $url_busca = 'https://agrovoc.fao.org/agrovoc/rest/v1/search/?lang=pt-BR&query=' . urlencode(trim($termo));
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_URL => $url_busca,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (API Consumer)'
        ]);
        
        $resp = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
        
        if ($error) {
            return ["status" => "erro_curl", "mensagem" => "Erro de requisição AGROVOC (busca): " . $error];
        }

        $data_busca = json_decode($resp, true);

        if (empty($data_busca['results'])) {
            return ["status" => "info", "mensagem" => "Termo não encontrado no AGROVOC."];
        }

        // --- ETAPA 2: Busca Detalhada por URI (para o primeiro resultado) ---
        // Seu código original iterava, mas vamos focar no primeiro resultado para busca exata.
        $uri = $data_busca['results'][0]['uri'] ?? null;
        
        if ($uri) {
            $url_data = 'https://agrovoc.fao.org/agrovoc/rest/v1/data/?format=application/json&uri=' . urlencode($uri);
            
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => 1,
                CURLOPT_URL => $url_data,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (API Consumer)'
            ]);
            
            $resp_ch = curl_exec($ch);
            $error_ch = curl_error($ch);
            curl_close($ch);
            
            if ($error_ch) {
                return ["status" => "erro_curl", "mensagem" => "Erro de requisição AGROVOC (dados): " . $error_ch];
            }
            
            $data_ch = json_decode($resp_ch, true);
            
            // Seu código original lida com $data_ch['graph'][3]
            if (isset($data_ch['graph'][3])) {
                return ProcessaRegistros::AGROVOCAPI($data_ch['graph'][3], $termo);
            }
        }
        
        return ["status" => "info", "mensagem" => "Dados AGROVOC detalhados indisponíveis para este termo."];
    }
}

class ProcessaRegistros
{    
    static function processarMeshTermo($umls, $termo, $cui) {
        $definicoes_raw = $umls->buscarDefinicoes($cui);
        $traducoes = $umls->buscarTraducoes($cui);
        $sinonimos = $umls->buscarSinonimos($cui);

        // Tratamento e limpeza das Definições (MANTIDO SIMPLES PARA PRESERVAR A FORMATAÇÃO HTML NA SAÍDA)
        $definicoes_limpas = [];
        foreach ($definicoes_raw as $def_string) {
            $limpa_tags = strip_tags($def_string);
            $partes = explode(':', $limpa_tags, 2);
            if (count($partes) === 2) {
                 $definicoes_limpas[trim($partes[0])] = trim($partes[1]);
            } else {
                 $definicoes_limpas[] = $limpa_tags;
            }
        }
        
        // Geração das Consultas Expandidas
        $sinonimosAchatados = $umls->achatarArray($sinonimos);
        $sinonimosUnicos = array_unique($sinonimosAchatados);
        $consultaExpandida = [$termo];
        $consultaExpandida = array_merge($consultaExpandida, $sinonimosUnicos);
        $traducoesAchatadas = !empty($traducoes) ? $umls->achatarArray($traducoes) : [];
        $consultaExpandida = array_merge($consultaExpandida, $traducoesAchatadas);
        $consultaExpandidaString = implode(" OR ", array_unique($consultaExpandida));
        $consultaSinonimosString = !empty($sinonimosUnicos) ? implode(" OR ", $sinonimosUnicos) : null;


        return [
            "termo" => $termo,
            "CUI" => $cui,
            // CORRIGIDO: Retorna as strings HTML (com <strong>) para reproduzir a saída de exemplo,
            "definicoes" => $definicoes_raw, 
            "traducoes" => $traducoes,
            "sinonimos" => $sinonimos,
            "consulta_traducoes" => $consultaExpandidaString,
            "consulta_relacionados" => $consultaSinonimosString,

            // CORRIGIDO: Incluído os links de busca expandida (o problema original)
            "links_busca_expandida" => [
                'Scielo' => 'https://search.scielo.org/?q=' . urlencode($consultaExpandidaString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl',
                'Pubmed' => 'https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($consultaExpandidaString),
                'Scopus' => 'https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($consultaExpandidaString),
                'BVS' => 'https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=' . urlencode($consultaExpandidaString),
                'Dimensions' => 'https://app.dimensions.ai/discover/publication?search_string=' . urlencode($consultaExpandidaString),
                'Web of Science' => 'https://www.webofscience.com/wos/woscc/basic-search?queryInput=' . urlencode($consultaExpandidaString),
                'GoogleScholar' => 'https://scholar.google.com/scholar?q=' . urlencode($consultaExpandidaString),
                'Mendeley Data' => 'https://data.mendeley.com/research-data/?search=' . urlencode($consultaExpandidaString),
                'Zenodo' => 'https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($consultaExpandidaString),
            ]
        ];
    }
    static function DECSAPI($record)
    {
        $sinonimo_array = [];
        $dados_finais = [];

        // 1. EXTRAÇÃO DE DADOS BRUTOS
        $termo = $record['tree']['self']['term_list']['term'] ?? null;
        $definicao_unica = $record['record_list']['record']['definition']['occ']['@attributes']['n'] ?? null;
        $descritores = $record['record_list']['record']['descriptor_list']['descriptor'] ?? [];
        
        // Garante que descritores é um array
        if (!is_array($descritores)) {
             $descritores = [$descritores];
        }

        // 2. EXTRAÇÃO E PREPARAÇÃO DOS SINÔNIMOS/RELACIONADOS
        $sinonimo_raw = $record['record_list']['record']['synonym_list']['synonym'] ?? null;
        if (!empty($sinonimo_raw)) {
            $sinonimo_array = is_array($sinonimo_raw) ? $sinonimo_raw : [$sinonimo_raw];
        }
        
        // Adiciona o termo principal (self) aos sinônimos/relacionados
        if (!empty($termo) && !in_array($termo, $sinonimo_array)) {
             $sinonimo_array[] = $termo;
        }


        // 3. PADRONIZAÇÃO DA ESTRUTURA (ALINHAMENTO COM MESH/UMLS)
        
        $dados_decs['termo'] = $termo;
        
        // DEFINIÇÕES: DECS tem apenas uma definição (assumimos PT)
        if (!empty($definicao_unica)) {
            $dados_decs['definicoes'] = ["Português" => $definicao_unica];
        } else {
            $dados_decs['definicoes'] = [];
        }

        // TRADUÇÕES: ALINHAMENTO COM O FORMATO MESH/UMLS (Idioma: [Tradução])
        $traducoes_decs_associativas = [];
        
        // Tentativa de mapeamento posicional (PT, ES, EN, FR) - O DECS não fornece a tag de idioma no XML
        $idiomas_decs_tentativa = ["Inglês", "Espanhol", "Português", "Francês"]; // Ajuste a ordem para refletir o seu JSON de exemplo
        
        foreach ($descritores as $index => $desc) {
             $idioma = $idiomas_decs_tentativa[$index] ?? "Descritor " . ($index + 1);
             
             // Adiciona no formato [Idioma] => [Array de Traduções]
             $traducoes_decs_associativas[$idioma][] = $desc; 
        }

        $dados_decs['traducoes'] = $traducoes_decs_associativas;
        
        
        // 4. STRINGS DE CONSULTA
        $consultaExpandidaString = implode(' OR ', $sinonimo_array); // Termos relacionados
        $dados_decs['consulta_traducoes'] = implode(' OR ', $descritores); // Descritores originais
        $dados_decs['consulta_relacionados'] = $consultaExpandidaString; 


        // 5. LINKS DE BUSCA EXPANDIDA (PADRONIZADO E APRIMORADO)
        $links = [
            'Scielo' => 'https://search.scielo.org/?q=' . urlencode($consultaExpandidaString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl',
            'Pubmed' => 'https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($consultaExpandidaString),
            'Scopus' => 'https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($consultaExpandidaString),
            'BVS' => 'https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=' . urlencode($consultaExpandidaString),
            'GoogleScholar' => 'https://scholar.google.com/scholar?q=' . urlencode($consultaExpandidaString),
            'Mendeley Data' => 'https://data.mendeley.com/research-data/?search=' . urlencode($consultaExpandidaString),
            'Zenodo' => 'https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($consultaExpandidaString),
        ];


        $dados_decs['links_busca_expandida'] = $links;

        return $dados_decs;
    }
    
    static function DECS($record)
    {
        $sinonimo_array = [];
        echo '<div class="card mb-3">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">' . $record['tree']['self']['term_list']['term'] . '</h5>';
        echo '<p class="card-text"><b>Definição:</b> ' . $record['record_list']['record']['definition']['occ']['@attributes']['n'] . '<br/>';
        echo '<b>Consulta por traduções:</b> ' . implode(' OR ', $record['record_list']['record']['descriptor_list']['descriptor']) . '<br/>';
        //echo "<pre>" . print_r($record['record_list']['record']['synonym_list'], true) . "</pre>";
        if (isset($record['record_list']['record']['synonym_list']) && count($record['record_list']['record']['synonym_list']) > 0) {
            $synonymList = $record['record_list']['record']['synonym_list']['synonym'] ?? [];
            if (is_array($synonymList)) {
                $sinonimo_array = $synonymList;
            } else {
                $sinonimo_array[] = $synonymList;
            }
        }

        $sinonimo_array[] = $record['tree']['self']['term_list']['term'];
        //echo "<pre>" . print_r($sinonimo_array, true) . "</pre>";
        echo '<b>Consulta por termos relacionados:</b> ' . implode(' OR ', array_unique($sinonimo_array)) . '</p>';
        echo '<p class="card-text"></p>';
        echo '<p class="card-text"><small class="text-body-secondary">Pesquisar por traduções: ';
        $descritoresString = implode(' OR ', $record['record_list']['record']['descriptor_list']['descriptor']);
        $sinonimoString = implode(' OR ', array_unique($sinonimo_array));

        echo '<a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . urlencode($descritoresString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($descritoresString) . '" target="_blank">Pubmed</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($descritoresString) . '" target="_blank">Scopus</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=' . urlencode($descritoresString) . '" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . urlencode($descritoresString) . '" target="_blank">Mendeley Data</a>';
        echo '<a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($descritoresString) . '" target="_blank">Zenodo</a>';

        echo '</small></br>';

        if (!empty($sinonimo_array)) {
            echo '<small class="text-body-secondary">Pesquisar por termos relacionados: ';
            echo '<a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . urlencode($sinonimoString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($sinonimoString) . '" target="_blank">Pubmed</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($sinonimoString) . '" target="_blank">Scopus</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&search_form_submit=&q=' . urlencode($sinonimoString) . '" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . urlencode($sinonimoString) . '" target="_blank">Mendeley Data</a>';
            echo '<a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($sinonimoString) . '" target="_blank">Zenodo</a>';

            echo '</small></p>';
        }
        echo '</div>';
        echo '</div>';
        //echo "<pre>" . print_r($record, true) . "</pre>";
    }

    static function DECSComposto($record)
    {
        $sinonimo_array = [];
        echo '<div class="card mb-3">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">' . $record['tree']['self']['term_list']['term'] . '</h5>';
        echo '<p class="card-text"><b>Definição:</b> ' . $record['record_list']['record']['definition']['occ']['@attributes']['n'] . '<br/>';
        echo '<b>Consulta por traduções:</b> ' . implode(' OR ', $record['record_list']['record']['descriptor_list']['descriptor']) . '<br/>';
        //echo "<pre>" . print_r($record['record_list']['record']['synonym_list'], true) . "</pre>";
        if (isset($record['record_list']['record']['synonym_list']) && count($record['record_list']['record']['synonym_list']) > 0) {
            $synonymList = $record['record_list']['record']['synonym_list']['synonym'] ?? [];
            if (is_array($synonymList)) {
                $sinonimo_array = $synonymList;
            } else {
                $sinonimo_array[] = $synonymList;
            }
        }

        $sinonimo_array[] = $record['tree']['self']['term_list']['term'];
        //echo "<pre>" . print_r($sinonimo_array, true) . "</pre>";
        echo '<b>Consulta por termos relacionados: :</b> ' . implode(' OR ', array_unique($sinonimo_array)) . '</p>';
        echo '<p class="card-text"></p>';
        
        $descritoresString = implode(' OR ', $record['record_list']['record']['descriptor_list']['descriptor']);
        $sinonimoString = implode(' OR ', array_unique($sinonimo_array));

        echo '<p class="card-text"><small class="text-body-secondary">Pesquisar por traduções: ';
        echo '<a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . urlencode($descritoresString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($descritoresString) . '" target="_blank">Pubmed</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($descritoresString) . '" target="_blank">Scopus</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=' . urlencode($descritoresString) . '" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> ';
        echo '<a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . urlencode($descritoresString) . '" target="_blank">Mendeley Data</a>';
        echo '<a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($descritoresString) . '" target="_blank">Zenodo</a>';

        echo '</small></br>';

        if (!empty($sinonimo_array)) {
            echo '<small class="text-body-secondary">Pesquisar por termos relacionados: ';
            echo '<a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . urlencode($sinonimoString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($sinonimoString) . '" target="_blank">Pubmed</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($sinonimoString) . '" target="_blank">Scopus</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&search_form_submit=&q=' . urlencode($sinonimoString) . '" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> ';
            echo '<a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . urlencode($sinonimoString) . '" target="_blank">Mendeley Data</a>';
            echo '<a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($sinonimoString) . '" target="_blank">Zenodo</a>';

            echo '</small></p>';
        }
        echo '</div>';
        echo '</div>';
        //echo "<pre>" . print_r($record, true) . "</pre>";
    }

    static function DECSCompostoAPI($record): array
    {
        $sinonimo_array = [];
        $dados_finais = [];

        // 1. EXTRAÇÃO DE DADOS BRUTOS
        $termo = $record['tree']['self']['term_list']['term'] ?? null;
        $definicao_unica = $record['record_list']['record']['definition']['occ']['@attributes']['n'] ?? null;
        $descritores = $record['record_list']['record']['descriptor_list']['descriptor'] ?? [];
        
        if (!is_array($descritores)) {
             $descritores = [$descritores];
        }

        // 2. EXTRAÇÃO E PREPARAÇÃO DOS SINÔNIMOS/RELACIONADOS
        $synonymList = $record['record_list']['record']['synonym_list']['synonym'] ?? null;
        if (!empty($synonymList)) {
            $sinonimo_array = is_array($synonymList) ? $synonymList : [$synonymList];
        }
        
        if (!empty($termo) && !in_array($termo, $sinonimo_array)) {
             $sinonimo_array[] = $termo;
        }


        // 3. PADRONIZAÇÃO DA ESTRUTURA (ALINHAMENTO COM MESH/UMLS)
        $dados_finais['termo'] = $termo;
        
        // DEFINIÇÕES
        if (!empty($definicao_unica)) {
            $dados_finais['definicoes'] = ["Português" => $definicao_unica];
        } else {
            $dados_finais['definicoes'] = [];
        }

        // TRADUÇÕES (Mapeamento posicional)
        $traducoes_decs_associativas = [];
        $idiomas_decs_tentativa = ["Português", "Espanhol", "Inglês", "Francês"]; 
        
        foreach ($descritores as $index => $desc) {
             $idioma = $idiomas_decs_tentativa[$index] ?? "Descritor " . ($index + 1);
             $traducoes_decs_associativas[$idioma][] = $desc; 
        }

        $dados_finais['traducoes'] = $traducoes_decs_associativas;
        
        
        // 4. STRINGS DE CONSULTA
        $consultaExpandidaString = implode(' OR ', array_unique($sinonimo_array)); 
        $dados_finais['consulta_traducoes'] = implode(' OR ', $descritores);
        $dados_finais['consulta_relacionados'] = $consultaExpandidaString; 
        
        
        // 5. LINKS DE BUSCA EXPANDIDA
        $links = [
            'Scielo' => 'https://search.scielo.org/?q=' . urlencode($consultaExpandidaString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl',
            'Pubmed' => 'https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($consultaExpandidaString),
            'Scopus' => 'https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($consultaExpandidaString),
            'BVS' => 'https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=' . urlencode($consultaExpandidaString),
            'GoogleScholar' => 'https://scholar.google.com/scholar?q=' . urlencode($consultaExpandidaString),
            'Mendeley Data' => 'https://data.mendeley.com/research-data/?search=' . urlencode($consultaExpandidaString),
            'Zenodo' => 'https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($consultaExpandidaString),
            
        ];

        $dados_finais['links_busca_expandida'] = $links; 
        
        return $dados_finais;
    }

    static function Wikipedia($record)
    {
        // Verifica se 'query' e 'pages' existem no registro
        if (!isset($record['query']['pages']) || !is_array($record['query']['pages'])) {
            echo 'Sem resultados';
            return;
        }
    
        foreach ($record['query']['pages'] as $page) {
            if (isset($page['pageid'])) {
                echo '<div class="card mb-3">';
                echo '<div class="card-body">';
                echo '<h5 class="card-title"><a href="https://pt.wikipedia.org/?curid=' . htmlspecialchars($page['pageid']) . '">' . htmlspecialchars($page['title']) . '</a></h5>';
    
                // Verifica se 'langlinks' existe e é um array
                $sinonimo_array = [];
                if (isset($page['langlinks']) && is_array($page['langlinks'])) {
                    foreach ($page['langlinks'] as $langlink) {
                        if (isset($langlink['*'])) {
                            $sinonimo_array[] = htmlspecialchars($langlink['*']);
                        }
                    }
                }
    
                // Exibe os sinônimos apenas se houver algum
                if (!empty($sinonimo_array)) {
                    echo '<p class="card-text"><b>Consulta por traduções:</b> ' . implode(' OR ', $sinonimo_array) . '</p>';
                    echo '<p><small class="text-body-secondary">Pesquisar por traduções: 
                    <a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=' . implode(' OR ', $sinonimo_array) . '&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> 
                    <a class="btn btn-primary btn-sm" href="https://pubmed.ncbi.nlm.nih.gov/?term=' . implode(' OR ', $sinonimo_array) . '" target="_blank">Pubmed</a> 
                    <a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . implode(' OR ', $sinonimo_array) . '" target="_blank">Scopus</a> 
                    <a class="btn btn-primary btn-sm" href="https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=&search_form_submit=&q=' . implode(' OR ', $sinonimo_array) . '" target="_blank">BVS (Biblioteca Virtual em Saúde)</a> 
                    <a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . implode(' OR ', $sinonimo_array) . '" target="_blank">Mendeley Data</a>
                    <a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . implode(' OR ', $sinonimo_array) . '" target="_blank">Zenodo</a>
                    </small></p>';
                } else {
                    echo '<p class="card-text"><b>Consulta por traduções:</b> Sem traduções disponíveis.</p>';
                }
    
                echo '</div>';
                echo '</div>';
            } else {
                echo 'Sem resultados';
            }
        }
    }
    
    static function AGROVOC($record, $termo)
    {
        echo '<div class="card mb-3">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title"><a href="' . $record['uri'] . '">' . $termo . '</a></h5>';
        $sinonimo_array = [];
        foreach ($record['prefLabel'] as $prefLabel) {
            $sinonimo_array[] = $prefLabel['value'];
        }
        echo '<p class="card-text"><b>Consulta por traduções:</b> ' . implode(' OR ', $sinonimo_array) . '</p>';
        echo '<p><small class="text-body-secondary">Pesquisar por traduções: 
             <a class="btn btn-primary btn-sm" href="https://search.scielo.org/?q=(' . implode(') OR (', $sinonimo_array) . ')&lang=pt&filter%5Bin%5D%5B%5D=scl" target="_blank">Scielo</a> 
             <a class="btn btn-primary btn-sm" href="https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . implode(' OR ', $sinonimo_array) . '" target="_blank">Scopus</a> 
             <a class="btn btn-primary btn-sm" href="https://data.mendeley.com/research-data/?search=' . implode(' OR ', $sinonimo_array) . '" target="_blank">Mendeley Data</a>
             <a class="btn btn-primary btn-sm" href="https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . implode(' OR ', $sinonimo_array) . '" target="_blank">Zenodo</a>

             </small></p>';

        echo '</div></div>';
    }
    static function AGROVOCAPI($record, $termo): array
    {
        $dados_agrovoc = [];
        $sinonimo_array = [];
        $traducoes_associativas = [];

        // 1. Termo, URI e Definições (Padronizado)
        // O AGROVOC usa o 'prefLabel' (preferred label) como o termo principal em diferentes idiomas.
        $dados_agrovoc['termo'] = $termo; // Mantemos o termo original da busca
        $dados_agrovoc['uri'] = $record['uri'] ?? null;
        
        // Definições (Assume-se que a definição está na tag 'definition')
        $definicao = $record['definition'][0]['value'] ?? "Definição não disponível no AGROVOC.";
        $dados_agrovoc['definicoes'] = ["EN" => $definicao]; // Normalmente, a principal é em inglês

        // 2. Traduções (prefLabel e altLabel)
        $labels_to_process = array_merge($record['prefLabel'] ?? [], $record['altLabel'] ?? []);
        
        foreach ($labels_to_process as $label) {
            $lang = $label['lang'] ?? 'und'; // Código do idioma
            $value = $label['value'];
            
            // Armazena no formato [idioma] => [Array de Traduções] para espelhar MESH/DECS
            $traducoes_associativas[$lang][] = $value;
            $sinonimo_array[] = $value;
        }
        
        $sinonimo_array = array_unique(array_filter($sinonimo_array)); 
        $dados_agrovoc['traducoes'] = $traducoes_associativas;

        // 3. Strings de Consulta (Padronizado)
        $consultaExpandidaString = implode(' OR ', $sinonimo_array);
        $dados_agrovoc['consulta_traducoes'] = $consultaExpandidaString;
        $dados_agrovoc['consulta_relacionados'] = $consultaExpandidaString; 

        // 4. Links de Busca Expandida (Padronizado)
        $links = [
            'Scielo' => 'https://search.scielo.org/?q=' . urlencode($consultaExpandidaString) . '&lang=pt&filter%5Bin%5D%5B%5D=scl',
            'Pubmed' => 'https://pubmed.ncbi.nlm.nih.gov/?term=' . urlencode($consultaExpandidaString),
            'Scopus' => 'https://www.scopus.com/results/results.uri?sort=plf-f&src=s&sot=a&sdt=a&sl=51&origin=searchadvanced&limit=10&s=' . urlencode($consultaExpandidaString),
            'BVS' => 'https://pesquisa.bvsalud.org/portal/?output=&lang=pt&from=&sort=&format=&count=&fb=&page=1&skfp=&index=mh&q=' . urlencode($consultaExpandidaString),
            'Semantic Scholar' => 'https://www.semanticscholar.org/search?q=' . urlencode($consultaExpandidaString) . '&sort=relevance',
            'GoogleScholar' => 'https://scholar.google.com/scholar?q=' . urlencode($consultaExpandidaString),
            'Mendeley Data' => 'https://data.mendeley.com/research-data/?search=' . urlencode($consultaExpandidaString),
            'Zenodo' => 'https://zenodo.org/search?l=list&p=1&s=10&sort=bestmatch&q=' . urlencode($consultaExpandidaString),
            'Figshare' => 'https://figshare.com/search?q=' . urlencode($consultaExpandidaString),
        ];

        $dados_agrovoc['links_busca_expandida'] = $links;
        
        return $dados_agrovoc;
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
        $terms = explode("AND", $request['search']);
        return $terms;
    }
}

class Exibicao
{
    /**
     * Renderiza um único resultado de busca (de qualquer fonte) em HTML.
     *
     * @param array $dados O array de dados padronizado (vindo de DECSAPI, AGROVOCAPI, processarMeshTermo, etc.)
     * @param string $fonte O nome da fonte de dados (ex: "MeSH", "DECS").
     */
    public static function renderizarResultado(array $dados, string $fonte)
    {
        if (empty($dados) || !isset($dados['termo'])) {
            return;
        }

        echo '<div class="card mb-3">';
        echo '<div class="card-header"><strong>' . htmlspecialchars($fonte) . ':</strong> ' . htmlspecialchars($dados['termo']) . '</div>';
        echo '<div class="card-body">';

        // Definições
        if (!empty($dados['definicoes'])) {
            echo '<h6>Definições</h6>';
            echo '<ul>';
            foreach ($dados['definicoes'] as $idioma => $definicao) {
                $definicaoConteudo = is_string($definicao) ? $definicao : htmlspecialchars($definicao);
                echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . $definicaoConteudo . '</li>';
            }
            echo '</ul>';
        }

        // Traduções
        if (!empty($dados['traducoes'])) {
            echo '<h6>Traduções</h6>';
            echo '<ul>';
            foreach ($dados['traducoes'] as $idioma => $listaTraducoes) {
                echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . htmlspecialchars(implode(', ', $listaTraducoes)) . '</li>';
            }
            echo '</ul>';
        }

        // Sinônimos
        if (!empty($dados['sinonimos'])) {
            echo '<h6>Sinônimos/Termos Relacionados</h6>';
            echo '<ul>';
            foreach ($dados['sinonimos'] as $idioma => $listaSinonimos) {
                echo '<li><strong>' . htmlspecialchars($idioma) . ':</strong> ' . htmlspecialchars(implode(', ', $listaSinonimos)) . '</li>';
            }
            echo '</ul>';
        }

        // Links de Busca
        if (!empty($dados['consulta_traducoes'])) {
            UMLSMeSHService::gerarLinksConsulta('Pesquisar por traduções', $dados['consulta_traducoes'], UMLSMeSHService::BASES_PESQUISA);
        }

        if (!empty($dados['consulta_relacionados'])) {
            UMLSMeSHService::gerarLinksConsulta('Pesquisar por termos relacionados', $dados['consulta_relacionados'], UMLSMeSHService::BASES_PESQUISA);
        }
        
        if (!empty($dados['links_busca_expandida'])) {
             UMLSMeSHService::gerarLinksConsulta('Pesquisa Expandida', $dados['links_busca_expandida'], $dados['links_busca_expandida']);
        }

        echo '</div>';
        echo '</div>';
    }

    /**
     * Exibe os resultados combinados de múltiplas fontes para um único termo.
     *
     * @param array $resultados_fontes Array associativo onde a chave é a fonte (ex: "MeSH") e o valor são os dados.
     */
    public static function exibirResultadosCombinados(array $resultados_fontes)
    {
        foreach ($resultados_fontes as $fonte => $dados) {
            if (isset($dados['status']) && ($dados['status'] === 'erro_curl' || $dados['status'] === 'info')) {
                echo '<div class="alert alert-warning"><strong>' . htmlspecialchars($fonte) . ':</strong> ' . htmlspecialchars($dados['mensagem']) . '</div>';
            } elseif (!empty($dados)) {
                self::renderizarResultado($dados, $fonte);
            }
        }
    }
}
