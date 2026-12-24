<!DOCTYPE HTML>
<html lang="pt-br">
<head>
        <title>Sobre e API - Datalab UFRGS</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
    <meta name="description" content="Documentação da API e informações sobre o Expansor de Buscas do Datalab UFRGS." />
    <link rel="shortcut icon" href="inc/images/favicon.ico" type="image/x-icon"/>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <?php include_once('inc/header.php'); ?>

    <main class="container pagina">
        <section class="bloco parte h-auto text-center">
            <h1 class="h2">Quebre a barreira do idioma na <span class="text-brand">busca científica</span></h1>
            <p class="lead text-body-secondary col-lg-10 mx-auto">
                O Expansor de Buscas é uma ferramenta de <strong>Ciência Aberta</strong> do Datalab da UFRGS. Usa tesauros controlados e Inteligência Artificial para ampliar buscas em outros idiomas.
            </p>
            <a href="https://github.com/fellipeassuncao/expansor-buscas-v1" target="_blank" class="btn btn-outline-dark"><i class="fab fa-github" aria-hidden="true"></i> Ver código-fonte no GitHub</a>
        </section>

        <div class="row g-4 parte">
            <div class="col-lg-6">
                <section class="bloco">
                    <h2>Como funciona</h2>
                    <div class="passo"><i class="fas fa-globe-americas" aria-hidden="true"></i><div><h3>1. Identificação do termo</h3><p>Aceita termos em vários idiomas, como "Heart" e "Coração".</p></div></div>
                    <div class="passo"><i class="fas fa-network-wired" aria-hidden="true"></i><div><h3>2. Mapeamento do conceito</h3><p>Localiza o identificador único (CUI) no UMLS/MeSH.</p></div></div>
                    <div class="passo"><i class="fas fa-expand-arrows-alt" aria-hidden="true"></i><div><h3>3. Expansão</h3><p>Reúne traduções e sinônimos do MeSH, do DeCS e da Wikipédia e, se ativado, do ChatGPT.</p></div></div>
                </section>
            </div>
            <div class="col-lg-6">
                <section class="bloco">
                    <h2>Orientações de uso</h2>
                    <p>Prefira os termos usados nos tesauros da área da saúde.</p>
                    <p>Por exemplo, "Gastroenteropatias" é o termo preferido para "doenças gastrointestinais" e recupera mais artigos nas bases que o usam na indexação.</p>
                </section>
            </div>
        </div>

        <section class="bloco parte h-auto" id="api-docs">
            <h2>API</h2>
            <p>A API faz a mesma busca da tela e devolve os resultados em JSON, para uso em outros sistemas. Envie os parâmetros por GET ou POST para <code>api.php</code>, na pasta em que a ferramenta foi instalada.</p>

            <h3>Parâmetros</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nome</th><th>Obrigatório</th><th>Descrição</th></tr></thead>
                    <tbody>
                        <tr><td><code>search</code></td><td>Sim</td><td>Termo de busca. Para mais de um, separe com <code>AND</code>.</td></tr>
                        <tr><td><code>ChatGPT</code></td><td>Não</td><td>Envie <code>on</code> para incluir o ChatGPT. Sem o parâmetro, ele não é consultado.</td></tr>
                    </tbody>
                </table>
            </div>

            <h3>Exemplos</h3>
            <pre>api.php?search=Heart
api.php?search=Heart%20AND%20Surgery
api.php?search=Heart&amp;ChatGPT=on</pre>

            <h3>Resposta</h3>
            <p>Exemplo resumido para o termo "Coração":</p>
            <pre>{
  "status": "sucesso",
  "mensagem": "Consulta realizada com sucesso.",
  "termo_pesquisado": "Coração",
  "tempo_execucao": "5.4s",
  "dados": {
    "mesh_umls": {
      "status": "sucesso",
      "termo": "Coração",
      "CUI": "C0018787",
      "definicoes": { "Português": "..." },
      "traducoes": { "Inglês": ["Heart"], "Espanhol": ["Corazón"] },
      "sinonimos / relacionados": { "Inglês": ["..."] },
      "consulta_traducoes": "Heart OR Corazón OR ...",
      "links_busca_traducoes": { "PubMed": "https://..." }
    },
    "decs": { ... },
    "wikipedia": { ... },
    "decs_busca": [ { ... } ]
  }
}</pre>
            <ul>
                <li><code>mesh_umls</code>, <code>decs</code>, <code>wikipedia</code> e <code>chatgpt</code>: resultado de cada fonte, com os mesmos campos. O <code>CUI</code> só aparece no MeSH.</li>
                <li><code>decs_busca</code>: lista de termos do DeCS que contêm a palavra pesquisada.</li>
                <li><code>consulta_traducoes</code> e <code>consulta_sinonimos / relacionados</code>: termos unidos por <code>OR</code>, prontos para usar em uma base.</li>
                <li><code>links_busca_traducoes</code> e <code>links_busca_sinonimos / relacionados</code>: a mesma consulta já aberta em SciELO, PubMed, Scopus, BVS, Mendeley Data e Zenodo.</li>
                <li>Em buscas com <code>AND</code>, os nomes das fontes terminam em <code>_composto</code> e cada uma traz uma lista com os resultados de todos os termos.</li>
            </ul>

            <h3>Erros</h3>
            <p>Confira o <code>status</code> de cada fonte, porque a falha de uma não interrompe as outras:</p>
            <ul>
                <li><code>sucesso</code>: há resultados.</li>
                <li><code>info</code>: o termo não foi encontrado nessa fonte.</li>
                <li><code>erro</code>: a fonte falhou. O campo <code>mensagem</code> diz o que fazer, por exemplo quando falta uma chave.</li>
            </ul>
            <p>Códigos HTTP: 200 quando ao menos uma fonte respondeu, 400 quando <code>search</code> está vazio ou é inválido, 502 quando nenhuma fonte respondeu e 500 em erro interno.</p>
        </section>

        <section class="bloco parte h-auto">
            <h2>Apoio e realização</h2>
            <p>Financiamento do <strong>CNPq</strong>. Desenvolvido pelo <strong>Datalab/UFRGS</strong> (Laboratório de Dados, Métricas Institucionais e Reprodutibilidade Científica).</p>
            <div class="logos">
                <a href="https://cnpq.br/" target="_blank"><img src="inc/images/cnpqlogo.svg" alt="CNPq" class="logo-cnpq"><span>Financiamento</span></a>
                <a href="https://www.ufrgs.br/datalab/" target="_blank"><img src="inc/images/datalab.svg" alt="Datalab" class="logo-datalab"><span>Desenvolvimento</span></a>
                <a href="https://www.ufrgs.br" target="_blank"><img src="inc/images/ufrgs.svg" alt="UFRGS"><span>Universidade</span></a>
            </div>
        </section>

        <h2 class="h4 mb-3">Equipe</h2>
        <div class="row g-3 g-lg-4">
            <div class="col-6 col-lg-3">
                <div class="bloco equipe">
                    <img src="https://avatars.githubusercontent.com/u/29359805?v=4" alt="">
                    <h3>Felipe Moreira de Assunção</h3>
                    <p class="text-body-secondary">Pesquisador e Desenvolvedor</p>
                    <a href="https://lattes.cnpq.br/4926043479130073" target="_blank" class="btn btn-outline-secondary btn-sm">Lattes</a>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bloco equipe">
                    <img src="https://avatars.githubusercontent.com/u/499115?v=4" alt="">
                    <h3>Tiago Rodrigo Marçal Murakami</h3>
                    <p class="text-body-secondary">Pesquisador e Desenvolvedor<br><em>in memoriam</em></p>
                    <a href="http://lattes.cnpq.br/0306160176168674" target="_blank" class="btn btn-outline-secondary btn-sm">Lattes</a>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bloco equipe">
                    <img src="https://avatars.githubusercontent.com/u/170115359?v=4" alt="">
                    <h3>Maria Elisabeth Vasconcellos Monteiro</h3>
                    <p class="text-body-secondary">Pesquisadora Associada</p>
                    <a href="http://lattes.cnpq.br/5403684310321604" target="_blank" class="btn btn-outline-secondary btn-sm">Lattes</a>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bloco equipe">
                    <img src="https://servicosweb.cnpq.br/wspessoa/servletrecuperafoto?tipo=1&id=K4509021Y6" alt="">
                    <h3>Fabiano Couto Corrêa da Silva</h3>
                    <p class="text-body-secondary">Coordenador do Projeto</p>
                    <a href="http://lattes.cnpq.br/4635807083312321" target="_blank" class="btn btn-outline-secondary btn-sm">Lattes</a>
                </div>
            </div>
        </div>
    </main>

    <?php include_once('inc/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>