public function buscarRelacionados($cui) {
    // Mapeamento dos códigos MeSH para os nomes dos idiomas
    $idiomas = [
        "MSHENG" => "Inglês",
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
