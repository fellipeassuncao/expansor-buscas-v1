# 🚀 Test Description
## Pagina Inicial
- [x] Implementar varias linguagens (avaliar abordagem SCIELO)
- [x] Testar funcionamento da IA Chat GPT
- [] Testar funcionamento da IA Llama e outros
- [x] Avaliar tratamento de erros

## Resultados
- [] Avaliar a composição dos termos e a relevancia do resultados em cada uma das bases de dados
- [x] Testar prompt de comando para retornar resultados da IA com menos ruído
- [] Testar se a IA retorna diferentes definições / traduções / sinônimos para um mesmo termo.
- [x] Incluir qual é o termo no bloco de resultados da IA
- [x] Incluir prompt e strings de busca para sinônimos da IA


## Strings de Busca
- *URL BASE:* $baseUrl = "https://uts-ws.nlm.nih.gov/rest";
- *Referência Atributos String:* = https://www.nlm.nih.gov/research/umls/knowledge_sources/metathesaurus/release/abbreviations.html
- *MESH API KEY:* CHAVE_REMOVIDA

> *Traduções:*
- $url = "{$this->baseUrl}/content/current/CUI/{$cui}/atoms?sabs={$idioma}&termType=MH&ttys=MH&apiKey={$this->MESH_API_KEY}"
- Infecção Urinária: https://uts-ws.nlm.nih.gov/rest/content/current/CUI/C0042029/atoms?termType=MH&ttys=MH&apiKey=CHAVE_REMOVIDA
- Coração: https://uts-ws.nlm.nih.gov/rest/content/current/CUI/C0018787/atoms?termType=MH&ttys=MH&apiKey=CHAVE_REMOVIDA

> *Definições:* 
* $url = "{$this->baseUrl}/content/current/CUI/{$cui}/definitions?apiKey={$this->MESH_API_KEY}";
* Infecção Urinária: https://uts-ws.nlm.nih.gov/rest/content/current/CUI/C0042029/definitions?apiKey=CHAVE_REMOVIDA
* Coração: https://uts-ws.nlm.nih.gov/rest/content/current/CUI/C0018787/definitions?apiKey=CHAVE_REMOVIDA
> *Sinônimos:* 
* $url = "{$this->baseUrl}/content/current/CUI/{$cui}/atoms?ttys=MH&apiKey={$this->MESH_API_KEY}";

> *Relacionados:*
* https://uts-ws.nlm.nih.gov/rest/content/current/CUI/C0018787/atoms?ttys=MH&TS=P&REL=RQ&apiKey=CHAVE_REMOVIDA 

# 🚀 API de Busca e Normalização de Termos (MeSH/DeCS/AGROVOC)

Esta API fornece uma interface padronizada para consultar descritores de saúde e ciências agrárias em bases de vocabulário controlado (MeSH, DeCS, AGROVOC) e estender a busca com dados de Inteligência Artificial (ChatGPT).

## 💡 Estrutura e Padronização da Resposta

Todas as respostas são retornadas no formato **JSON** e seguem uma estrutura padronizada para facilitar o consumo. O corpo da resposta inclui a seção `"dados"`, que contém blocos para cada serviço consultado (`"mesh_umls"`, `"decs"`, `"chatgpt"`, etc.).

---

## 1. Endpoint Padrão (Sem IA)

Este é o endpoint **recomendado** para buscas rápidas e estáveis, dependendo unicamente das consultas aos vocabulários controlados externos.

| Descrição | Parâmetros | Exemplo de URL Base |
| :--- | :--- | :--- |
| **Busca Simples** (**Obrigatória**) | `search` (termo de busca) | `https://seusite.com/api.php?search=Epitelio` |
| **Busca com Área Específica** | `search` + `area` (ex: `Medicina`, `Agricultura`) | `https://seusite.com/api.php?search=Cardiologia&area=Medicina` |

> **Resultado Esperado:** Retorna o objeto JSON contendo os dados **MeSH/UMLS** (campo `"mesh_umls"`) e, se o parâmetro `area` for `Medicina`, o bloco **DeCS** (campo `"decs"`).

---

## 2. Endpoint com ChatGPT (Com IA)

Este endpoint ativa a camada de Inteligência Artificial, que usa o ChatGPT para estender definições, traduções e gerar consultas expandidas (sinônimos) em múltiplos idiomas, complementando os dados dos tesauros.

| Descrição | Parâmetros | Exemplo de URL |
| :--- | :--- | :--- |
| **Busca com ChatGPT** | `search` + `ChatGPT` (**flag**) | `https://seusite.com/api.php?search=Antimicrobianos&ChatGPT=1` |
| **Busca com ChatGPT + Área** | `search` + `ChatGPT` + `area` | `https://seusite.com/api.php?search=Clonagem+vegetal&area=Agricultura&ChatGPT=1` |

> **Resultado Esperado:** O JSON incluirá um bloco adicional chamado **`"chatgpt"`**, que segue o mesmo padrão de chaves (`definicoes`, `traducoes`, `consulta_relacionados`) dos tesauros.

---

## 3. Endpoint com Llama (Opcional)

Se o seu sistema tiver o modelo Llama (ou outro LLM local/privado) configurado via Ollama, você pode ativá-lo com esta *flag*.

| Descrição | Parâmetros | Exemplo de URL |
| :--- | :--- | :--- |
| **Busca com Llama** | `search` + `Llama` (**flag**) | `https://seusite.com/api.php?search=RNA&Llama=1` |

---
**Observação sobre a Consistência:** A API garante que as chaves de dados (`termo`, `definicoes`, `traducoes`, `consulta_relacionados`, `links_busca_expandida`) são **padronizadas** entre os resultados de MESH, DeCS, AGROVOC e ChatGPT.

## Estrutura JSON

```

'[
  "status" => "sucesso",
  "termo" => "Epitélio",
  "definicoes" => [
    "Português" => "Tecido formado por células justapostas...",
    "Inglês" => "Layer of tightly packed cells..."
  ],
  "traducoes" => [
    "Português" => "Epitélio",
    "Inglês" => "Epithelium",
    "Espanhol" => "Epitelio"
  ],
  "sinonimos / relacionados" => [
    "Português" => "....",
    "Inglês" => ".....",
    "Espanhol" => "....."
  ],
  "consulta_traducoes" => "Epitélio OR Epithelium OR Epitelio",
  "consulta_sinonimos / relacionados" => "... OR ... OR ...",

  "links_busca_traducoes" => [
    "PubMed" => "https://pubmed.ncbi.nlm.nih.gov/?term=Epitélio+OR+Epithelium+OR+Epitelio",
    "Scopus" => "https://www.scopus.com/results/results.uri?query=Epitélio+OR+Epithelium+OR+Epitelio",
    "SciELO" => "https://search.scielo.org/?q=Epitélio+OR+Epithelium+OR+Epitelio",
    "Google Scholar" => "https://scholar.google.com/scholar?q=Epitélio+OR+Epithelium+OR+Epitelio",
    "Web of Science" => "https://www.webofscience.com/wos/woscc/basic-search?topic=Epitélio+OR+Epithelium+OR+Epitelio"
  ],
  "links_busca_sinonimos / relacionados " => [
    "PubMed" => "...",
    "Scopus" => "...",
    "SciELO" => "...",
    "Google Scholar" => "...",
    "Web of Science" => "..."
  ],
];
```