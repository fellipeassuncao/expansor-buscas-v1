<!DOCTYPE html>
<html lang="pt-br" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSS FILES -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-4bw+/aepP/YC94hEpVNVgiZdgIC5+VKNBQNGCHeKRQN+PtmoHDEXuppvnDJzQIu9" crossorigin="anonymous">
    <!-- JS FILES -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-HwwvtgBNo3bZJJLYd8oVXjrBZt8cqVSpeBNS5n7C8IVInixGAoxmnlMuBnhbgrkm" crossorigin="anonymous">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/vue@3"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/pdfjs-dist/build/pdf.min.js"></script>
    <title>Analisador de Artigos usando Inteligência Artificial</title>
</head>
<body>
    <?php include_once('inc/header.php'); ?>
    <div class="container">
        <main>
            <div class="container p-5 rounded mt-5">
                <h1 class="display-5">Analisador de Artigos usando Inteligência Artificial</h1>
                <div id="app">
                    <!-- SEÇÃO 1: Busca por DOI ou Upload de PDF -->
                    <h3>1. Busca por DOI ou Upload de PDF</h3>
                    <div class="mb-3">
                        <label for="doiInput" class="form-label">Insira um DOI (sem https://doi.org/)</label>
                        <div class="input-group mb-3">
                            <input v-model="doi" placeholder="Exemplo: 10.1234/example" class="form-control">
                            <button @click="fetchTitleCrossref" class="btn btn-primary">Buscar Título na Crossref</button>
                            <button @click="fetchTitleOpenalex" class="btn btn-primary">Buscar Título no OpenAlex</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="pdfInput" class="form-label">Insira um PDF</label>
                        <input class="form-control" type="file" id="pdfInput" accept=".pdf" @change="onFileChange">
                        <button @click="extractText" class="btn btn-warning mt-4">Extrair Texto do PDF</button>
                    </div>

                    <!-- SEÇÃO 2: Busca em Fontes Separadas -->
                    <h3 class="mt-5">2. Busca por palavras chaves</h3>
                    <div class="mb-3">
                        <label for="searchQuery" class="form-label">Insira um termo de busca</label>
                        <div class="input-group">
                            <input v-model="searchQuery" placeholder="Ex.: diabetes" class="form-control">
                            <button @click="searchScielo" class="btn btn-success">Buscar no SciELO</button>
                            <button @click="searchPubmed" class="btn btn-info">Buscar no PubMed</button>
                            <button @click="searchBVS" class="btn btn-secondary">Buscar na BVS</button>
                        </div>
                        <p v-if="loadingSearch" class="text-muted mt-2">Carregando resultados...</p>
                        <p v-if="errorSearch" class="text-danger mt-2">{{ errorSearch }}</p>
                    </div>

                    <div v-if="results.length > 0" class="mt-4">
                        <h4>Resultados da Busca:</h4>
                        <ul class="list-group">
                            <li v-for="(result, index) in results" :key="index" class="list-group-item">
                                <strong>{{ result.title }}</strong><br>
                                <em>Fonte:</em> {{ result.source }}<br>
                                <em>Autores:</em> {{ result.authors.join(", ") || "Sem autores" }}<br>
                                <em>Resumo:</em> {{ result.abstract || "Sem resumo disponível" }}
                            </li>
                        </ul>
                    </div>

                    <!-- SEÇÃO 3: Análise -->
                    <h3 class="mt-5">3. Análise</h3>
                    <form action="resultadoOpenAI.php" method="post">
                        <div class="ml-container">
                            <label for="userInput" class="form-label">Digite título e resumo para análise</label>
                            <textarea class="form-control" id="userInput" name="userInput" rows="10"
                                placeholder="Cole o título e resumo aqui" v-model="completeString"></textarea>
                            <p v-if="extractedText">Texto Extraído: {{ extractedText }}</p>
                            <button class="btn btn-primary mt-5" type="submit">Submeter para Análise</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
        <?php include_once('inc/footer.php'); ?>
    </div>
    <script>
        const { createApp } = Vue;

        createApp({
            data() {
                return {
                    doi: '', // DOI inserido pelo usuário
                    title: '', // Título recuperado da API
                    abstract: '', // Resumo recuperado da API
                    completeString: '', // Texto completo para análise
                    file: null, // Arquivo PDF carregado
                    extractedText: '', // Texto extraído do PDF
                    searchQuery: '', // Termo de busca geral
                    results: [], // Resultados das buscas
                    loadingSearch: false, // Estado de carregamento das buscas
                    errorSearch: '' // Mensagem de erro para as buscas
                };
            },
            methods: {
                // SEÇÃO 1: Busca por DOI
                fetchTitleCrossref() {
                    if (!this.doi) {
                        alert("Por favor, insira um DOI válido.");
                        return;
                    }
                    const url = `https://api.crossref.org/works/${this.doi}`;
                    axios.get(url)
                        .then(response => {
                            const data = response.data.message;
                            this.title = data.title?.[0] || "Título não encontrado";
                            this.abstract = data.abstract || "Resumo não disponível";
                            this.completeString = `${this.title}: ${this.abstract}`;
                        })
                        .catch(error => {
                            console.error("Erro ao buscar na Crossref:", error);
                            this.title = "Erro ao buscar o título";
                            this.abstract = "";
                        });
                },

                fetchTitleOpenalex() {
                    if (!this.doi) {
                        alert("Por favor, insira um DOI válido.");
                        return;
                    }
                    const url = `https://api.openalex.org/works/https://doi.org/${this.doi}`;
                    axios.get(url)
                        .then(response => {
                            const data = response.data;
                            this.title = data.title || "Título não encontrado";
                            this.abstract = data.abstract_inverted_index ? Object.keys(data.abstract_inverted_index).join(" ") : "Resumo não disponível";
                            this.completeString = `${this.title}: ${this.abstract}`;
                        })
                        .catch(error => {
                            console.error("Erro ao buscar no OpenAlex:", error);
                            this.title = "Erro ao buscar o título";
                            this.abstract = "";
                        });
                },

                // SEÇÃO 1: Upload de PDF
                onFileChange(event) {
                    this.file = event.target.files[0];
                },

                async extractText() {
                    if (!this.file) {
                        alert("Por favor, selecione um arquivo PDF primeiro.");
                        return;
                    }

                    this.extractedText = "Extraindo texto..."; // Feedback visual

                    try {
                        const fileReader = new FileReader();
                        fileReader.onload = async (e) => {
                            const typedArray = new Uint8Array(e.target.result);
                            const pdf = await pdfjsLib.getDocument(typedArray).promise;
                            let text = '';

                            for (let i = 1; i <= pdf.numPages; i++) {
                                const page = await pdf.getPage(i);
                                const textContent = await page.getTextContent();
                                text += textContent.items.map(item => item.str).join(" ");
                            }

                            this.extractedText = text.slice(0, 6000); // Limitar a 6000 caracteres
                            this.completeString = this.extractedText;
                        };

                        fileReader.readAsArrayBuffer(this.file);
                    } catch (error) {
                        console.error("Erro ao extrair texto do PDF:", error);
                        this.extractedText = "Erro ao extrair texto do PDF.";
                    }
                },

                // SEÇÃO 2: Busca em Fontes Separadas
                async searchScielo() {
                    await this.searchSource("SciELO", this.fetchScieloResults);
                },

                async searchPubmed() {
                    await this.searchSource("PubMed", this.fetchPubmedResults);
                },

                async searchBVS() {
                    await this.searchSource("BVS", this.fetchBVSResults);
                },

                async searchSource(sourceName, fetchFunction) {
                    if (!this.searchQuery) {
                        alert("Por favor, insira um termo de busca.");
                        return;
                    }

                    this.loadingSearch = true;
                    this.errorSearch = '';
                    this.results = [];

                    try {
                        const results = await fetchFunction(this.searchQuery);
                        this.results = results.map(result => ({ ...result, source: sourceName }));
                    } catch (error) {
                        console.error(`Erro ao buscar no ${sourceName}:`, error);
                        this.errorSearch = `Erro ao buscar artigos no ${sourceName}. Por favor, tente novamente.`;
                    } finally {
                        this.loadingSearch = false;
                    }
                },
                

                async fetchScieloResults(query) {
                    const BASE_URL = "https://api.scielo.org/documents";
                    const params = { q: query, lang: "pt", from: 0, size: 5 };
                    const response = await axios.get(BASE_URL, { params });
                    return response.data.items.map(article => ({
                        title: article.title?.value || "Título não disponível",
                        authors: article.authors?.map(author => author.full_name) || ["Sem autores"],
                        abstract: article.abstract?.value || "Sem resumo disponível",
                        source: "SciELO" // Adiciona a fonte para identificar de onde os dados vieram
                    }));
                },

                async fetchPubmedResults(query) {
                    const BASE_URL = "https://eutils.ncbi.nlm.nih.gov/entrez/eutils/esearch.fcgi";
                    const params = { db: "pubmed", term: query, retmode: "json", retmax: 5 };
                    const response = await axios.get(BASE_URL, { params });
                    const ids = response.data.esearchresult.idlist;

                    if (!ids.length) return [];
                    const summaryUrl = "https://eutils.ncbi.nlm.nih.gov/entrez/eutils/esummary.fcgi";
                    const summaryParams = { db: "pubmed", id: ids.join(","), retmode: "json" };
                    const summaryResponse = await axios.get(summaryUrl, { params: summaryParams });

                    return summaryResponse.data.result.uids.map(uid => {
                        const article = summaryResponse.data.result[uid];
                        return {
                            title: article.title || "Título não disponível",
                            authors: article.authors?.map(a => a.name) || ["Sem autores"],
                            abstract: article.abstract || "Sem resumo disponível"
                        };
                    });
                },

                async fetchBVSResults(query) {
                    const BASE_URL = "https://pesquisa.bvsalud.org/portal/api/v1/search";
                    const params = { q: query, lang: "pt", limit: 5 };
                    const response = await axios.get(BASE_URL, { params });
                    return response.data.response.docs.map(doc => ({
                        title: doc.title || "Título não disponível",
                        authors: doc.author || ["Sem autores"],
                        abstract: doc.abstract || "Sem resumo disponível"
                    }));
                }
            }
        }).mount('#app');
    </script>
</body>
</html>