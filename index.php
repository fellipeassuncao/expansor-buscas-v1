<!doctype html>
<html lang="pt-BR"> 
<link rel="shortcut icon" href="inc/images/favicon.ico" type="image/x-icon"/>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title>Expansor de Consultas de Pesquisa Multilíngue - Datalab UFRGS</title>
    <meta name="description" content="Ferramenta de Ciência Aberta para expandir consultas de pesquisa (queries) para revisões sistemáticas e pesquisas acadêmicas. Encontra traduções e sinônimos em tesauros (MeSH, DeCS) e IA.">
    <meta name="author" content="Datalab UFRGS">
    <meta name="keywords" content="expansor de busca, revisão sistemática, MeSH, DeCS, IA, consulta de pesquisa, sinônimos, tradução, ciência aberta, datalab, ufrgs, pesquisa científica">
    <link rel="alternate" hreflang="pt-br" href="https://www.infoxzone.com.br/datalab/expansordebuscas/index.php" />
    <link rel="alternate" hreflang="x-default" href="https://www.infoxzone.com.br/datalab/expansordebuscas/index.php" />
    <link rel="canonical" href="https://www.infoxzone.com.br/datalab/expansordebuscas/index.php" />
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
    
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "Expansor de Consultas de Pesquisa Multilíngue (Multilingual Research Query Expander)",
      "operatingSystem": "Web",
      "applicationCategory": "ScientificApplication",
      "applicationSubCategory": "ResearchTool",
      "description": "Ferramenta de Ciência Aberta que melhora a sensibilidade de buscas acadêmicas ao expandir termos de consulta para múltiplos idiomas e sinônimos, usando tesauros (MeSH e DeCS) e IA.",
      "url": "https://www.infoxzone.com.br/datalab/expansordebuscas/",
      "author": {
        "@type": "Organization",
        "name": "Datalab UFRGS (Laboratório de dados, métricas institucionais e reprodutibilidade científica)",
        "url": "https://www.ufrgs.br/datalab" 
      },
      "softwareVersion": "1.0.0",
      "license": "https://opensource.org/licenses/MIT",
      "citation": "ASSUNÇÃO, Felipe Moreira de; MURAKAMI, Tiago Rodrigo Marçal; MONTEIRO, Maria Elisabeth Vasconcellos; SILVA, Fabiano Couto Corrêa da. Expansor de Consultas de Pesquisa Multilíngue. Versão 1.0.0. Porto Alegre: Datalab UFRGS, 2025. Software.",
      "keywords": "revisão sistemática, MeSH, DeCS, ciência aberta, expansão de busca"
    }
    </script>
</head>

<body class="pagina-inicial">
    <?php include_once('inc/header.php'); ?>

    <main class="container pagina">
        <section class="inicio">
            <h1 class="text-center mb-3"><img src="inc/images/expansor.png" alt="Expansor de Buscas" class="logo"></h1>
            <p class="lead text-body-secondary text-center mb-4">
                Uma ferramenta de <strong>Ciência Aberta</strong> para ampliar buscas em <strong>revisões sistemáticas</strong>, com traduções e sinônimos de tesauros (MeSH e DeCS) e Inteligência Artificial.
            </p>

            <form action="resultado.php" method="post" id="searchForm">
                <div class="input-group busca mb-3">
                    <input type="text" class="form-control form-control-lg" placeholder="Ex.: Coração, Heart" name="search" required aria-label="Termo de busca" id="searchField">
                    <button class="btn btn-primary btn-lg" type="submit" id="button-search">
                        <i class="fas fa-search" aria-hidden="true"></i> Expandir Busca
                    </button>
                </div>
                <p class="text-body-secondary text-center">
                    Use AND para buscas compostas, como Coração AND Diabetes. Prefira os termos médicos usados no DeCS e no MeSH.
                </p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="opcao">
                            <h2>Área principal de busca</h2>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="area" id="Medicina" value="Medicina" checked>
                                <label class="form-check-label" for="Medicina">Medicina</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="opcao">
                            <h2>Usar Inteligência Artificial?</h2>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="ChatGPTSwitch" name="ChatGPT">
                                <label class="form-check-label" for="ChatGPTSwitch">Sim (ChatGPT)</label>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <section class="bloco parte h-auto">
            <h2>Um projeto para Ciência Aberta</h2>
            <p>Esta ferramenta é um projeto de pesquisa do <strong>Datalab UFRGS</strong> (Laboratório de dados, métricas institucionais e reprodutibilidade científica da Universidade Federal do Rio Grande do Sul). Ela foi criada para auxiliar pesquisadores a construir estratégias de busca mais robustas e reprodutíveis.</p>
            <p>Ao conectar tesauros controlados (MeSH e DeCS) e IAs generativas, esta ferramenta visa reduzir o viés linguístico e aumentar a sensibilidade das buscas em bases de dados internacionais, sendo um pilar fundamental para revisões sistemáticas e da literatura.</p>
            <a href="https://github.com/fellipeassuncao/expansor-buscas-v1" class="btn btn-outline-dark" target="_blank"><i class="fab fa-github" aria-hidden="true"></i> Ver código-fonte no GitHub</a>
        </section>

        <h2 class="h4 mb-3">Como citar</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <section class="bloco">
                    <h3>Software</h3>
                    <p class="citacao">ASSUNÇÃO, Felipe Moreira de; MURAKAMI, Tiago Rodrigo Marçal; MONTEIRO, Maria Elisabeth Vasconcellos; SILVA, Fabiano Couto Corrêa da. <i>Expansor de Consultas de Pesquisa Multilíngue</i>. Versão 1.0.0. Porto Alegre: Datalab UFRGS, 2025. Software.</p>
                </section>
            </div>
            <div class="col-md-6">
                <section class="bloco">
                    <h3>Artigo</h3>
                    <p class="citacao">MONTEIRO, Maria Elisabeth Vasconcellos; WENDT, Lucas George; SEHN, Ana Paula; ASSUNÇÃO, Felipe Moreira de; MONTEIRO-KREBS, Luciana; SILVA, Fabiano Couto Corrêa da. Utilizando Inteligência Artificial e Tesauros Multilíngues para a Construção de uma Ferramenta de Tradução de Termos Científicos. <i>ISKO Brasil</i>, n. 8, 2025. Disponível em: <a href="https://isko.org.br/ojs/index.php/iskobrasil/article/view/82" target="_blank" class="text-break">https://isko.org.br/ojs/index.php/iskobrasil/article/view/82</a>.</p>
                </section>
            </div>
        </div>
    </main>

    <?php include_once('inc/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
    </script>
</body>
</html>