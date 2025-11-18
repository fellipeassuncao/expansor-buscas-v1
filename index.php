<!doctype html>
<html lang="pt-BR"> 
<link rel="shortcut icon" href="/tradutor_ia3/inc/images/favicon.ico" type="image/x-icon"/>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title>Expansor de Consultas de Pesquisa Multilíngue - Datalab UFRGS</title>
    <meta name="description" content="Ferramenta de Ciência Aberta para expandir consultas de pesquisa (queries) para revisões sistemáticas e pesquisas acadêmicas. Encontra traduções e sinônimos em tesauros (MeSH, DECS, AGROVOC) e IA.">
    <meta name="author" content="Datalab UFRGS">
    <meta name="keywords" content="expansor de busca, revisão sistemática, MeSH, DECS, AGROVOC, UNESCO, IA, consulta de pesquisa, sinônimos, tradução, ciência aberta, datalab, ufrgs, pesquisa científica">
    <link rel="alternate" hreflang="pt-br" href="https://www.infoxzone.com.br/datalab/expansordebuscas/index.php" />
    <link rel="alternate" hreflang="en" href="https://SEU_DOMINIO_AQUI/index-en.php" />
    <link rel="alternate" hreflang="x-default" href="https://www.infoxzone.com.br/datalab/expansordebuscas/index.php" />
    <link rel="canonical" href="https://www.infoxzone.com.br/datalab/expansordebuscas/index.php" />
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "Expansor de Consultas de Pesquisa Multilíngue (Multilingual Research Query Expander)",
      "operatingSystem": "Web",
      "applicationCategory": "ScientificApplication",
      "applicationSubCategory": "ResearchTool",
      "description": "Ferramenta de Ciência Aberta que melhora a sensibilidade de buscas acadêmicas ao expandir termos de consulta para múltiplos idiomas e sinônimos, usando tesauros (MeSH, DECS, AGROVOC, UNESCO, etc.) e IA.",
      "url": "https://www.infoxzone.com.br/datalab/expansordebuscas/",
      "author": {
        "@type": "Organization",
        "name": "Datalab UFRGS (Laboratório de dados, métricas institucionais e reprodutibilidade científica)",
        "url": "https://www.ufrgs.br/datalab" 
      },
      "citation": "Datalab UFRGS (2025). Expansor de Consultas de Pesquisa Multilíngue (Versão 1.0) [Software]. Disponível em https://www.infoxzone.com.br/datalab/expansordebuscas/",
      "keywords": "revisão sistemática, MeSH, DECS, AGROVOC, UNESCO, ciência aberta, expansão de busca"
    }
    </script>
</head>

<body>
    <div class="wrapper">
        <?php include_once('inc/header.php'); ?>
        
        <!--
        <div class="container text-center text-md-end mt-2">
            <small>
                <a href="index.php" class="fw-bold">Português (Brasil)</a> | 
                <a href="index-en.php">English</a>
            </small>
        </div>
        -->
        <div class="container">
            <main class="content">
                
                <div class="p-3 pb-md-4 mx-auto text-center">
                    
                    <!--<h1 class="display-4 fw-normal text-body-emphasis">Expansor de Consultas de Pesquisa</h1>-->

                    <img src="/tradutor_ia3/inc/images/expansor.png" height="100px" class="my-3">

                    <p class="fs-5 text-body-secondary col-md-10 mx-auto">
                        Uma ferramenta de <strong>Ciência Aberta</strong> para pesquisadores. Aumente a sensibilidade da sua busca para <strong>revisões sistemáticas</strong> encontrando automaticamente traduções e sinônimos em tesauros (MeSH, DECS, AGROVOC, UNESCO, etc.) e usando Inteligência Artificial.
                    </p>
                                        
                    <form action="resultado.php" method="post" id="searchForm" class="col-md-10 mx-auto">
                        
                        <div class="input-group mb-3 justify-content-center">
                            <input type="text" class="form-control form-control-lg" placeholder="Digite seu termo de busca (ex: Heart, Coração, Insuficiência Cardíaca...)" name="search" required aria-label="Termo de busca" id="searchField">
                            <button class="btn btn-primary btn-lg" type="submit" id="button-search" aria-label="Expandir e Buscar">
                                <i class="fas fa-search"></i>
                                <span>Expandir Busca</span>
                            </button>
                        </div>

                        <p class="text-muted mt-3 text-center">
                            Use "AND" para buscas compostas (ex: `Manga AND Solo`). A ferramenta expandirá cada termo individualmente.
                        </p>

                        <p class="mt-4">
                            <a class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" href="#advancedOptions" role="button" aria-expanded="false" aria-controls="advancedOptions">
                                <i class="fas fa-sliders-h"></i> Opções Avançadas (Área e IA)
                            </a>
                        </p>

                        <div class="collapse" id="advancedOptions">
                            <hr>
                            <div class="row justify-content-center text-start">
                                
                                <div class="col-md-6">
                                    <h2 class="h4">Área principal de busca</h2>
                                    <p class="text-muted" style="font-size: 0.9em;">
                                        Dica: pesquise por termos médicos preferidos em tesauros como o DeCS e MeSH.
                                    </p>
                                    
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="area" id="Medicina" value="Medicina" checked>
                                        <label class="form-check-label" for="Medicina">Saúde, Medicina e Biológicas (MeSH, DECS)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="area" id="Agricultura" value="Agricultura">
                                        <label class="form-check-label" for="Agricultura">Agricultura, Veterinária e Meio Ambiente (AGROVOC)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="area" id="Humanas" value="Humanas">
                                        <label class="form-check-label" for="Humanas">Humanidades e Ciências Sociais (UNESCO)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="area" id="Exatas" value="Exatas">
                                        <label class="form-check-label" for="Exatas">Engenharia e Ciências Exatas (Não disponível)</label>
                                    </div>
                                    <div class="form-check">   
                                        <input class="form-check-input" type="radio" name="area" id="Multidisciplinar" value="Multidisciplinar">
                                        <label class="form-check-label" for="Multidisciplinar">Multidisciplinar (Todos os tesauros)</label> 
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mt-4 mt-md-0">
                                    <h2 class="h4">Usar Inteligência Artificial?</h2>
                                    <p class="text-muted" style="font-size: 0.9em;">
                                        A IA pode sugerir sinônimos e termos relacionados que não estão em tesauros.
                                    </p>

                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="ChatGPTSwitch" name="ChatGPT">
                                        <label class="form-check-label" for="ChatGPTSwitch">Usar ChatGPT (API OpenAI)</label>
                                    </div>
                                    <!--
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="GrokSwitch" name="Grok">
                                        <label class="form-check-label" for="GrokSwitch">Usar Grok (API x.ai)</label>
                                    </div>
                                    
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="MistralSwitch" name="Mistral">
                                        <label class="form-check-label" for="MistralSwitch">Usar Mistral 7B (API Local)</label>
                                    </div>
                                    
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="LlamaSwitch" name="Llama">
                                        <label class="form-check-label" for="LlamaSwitch">Usar Llama 3.1 8B (API Local)</label>
                                    </div>
                                    -->
                                    </div>

                            </div>
                        </div>
                        
                    </form>
                </div>
                
                <hr class="my-5">
                
                <div class="row text-center text-md-start">
                    <div class="col-md-8">
                        <h2>Um projeto para Ciência Aberta</h2>
                        <p>Esta ferramenta é um projeto de pesquisa do <strong>Datalab UFRGS</strong> (Laboratório de dados, métricas institucionais e reprodutibilidade científica da Universidade Federal do Rio Grande do Sul). Ela foi criada para auxiliar pesquisadores a construir estratégias de busca mais robustas e reprodutíveis.</p>
                        <p>Ao conectar tesauros controlados (MeSH, DECS, AGROVOC, UNESCO) e IAs generativas, esta ferramenta visa reduzir o viés linguístico e aumentar a sensibilidade das buscas em bases de dados internacionais, sendo um pilar fundamental para revisões sistemáticas e da literatura.</p>
                        <p>
                            <a href="https://github.com/seu-usuario/seu-repositorio" class="btn btn-outline-dark" target="_blank"><i class="fab fa-github"></i> Ver Código-Fonte no GitHub</a>
                        </p>
                    </div>
                    <div class="col-md-4">
                        <h2>Como Citar</h2>
                        <p>Se você utilizou esta ferramenta em sua pesquisa, por favor, cite-a:</p>
                        <blockquote class="blockquote bg-light p-3 rounded" style="font-size: 0.9em;">
                            <p>Datalab UFRGS (2025). <i>Expansor de Consultas de Pesquisa Multilíngue (Versão 1.0)</i> [Software]. Laboratório de dados, métricas institucionais e reprodutibilidade científica, UFRGS. Disponível em https://www.ufrgs.br/datalab/projetos/</p>
                            <footer class="blockquote-footer">DOI: <a href="https://doi.org/10.5281/zenodo.SEU_DOI_AQUI" target="_blank">10.5281/zenodo.SEU_DOI_AQUI</a></footer>
                        </blockquote>
                        <!--<small class="text-muted">(Recomendamos criar um DOI para seu software usando o <a href="https://zenodo.org/" target="_blank">Zenodo</a>)</small>-->
                    </div>
                </div>

            </main>
        </div>
        <?php include_once('inc/footer.php'); ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
    </script>
</body>
</html>