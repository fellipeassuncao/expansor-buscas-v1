# Test Description
## Pagina Inicial
- [x] Implementar varias linguagens (avaliar abordagem SCIELO)
- [] Testar funcionamento da IA Chat GPT
- [] Testar funcionamento da IA Llama e outros
- [x] Avaliar tratamento de erros

## Resultados
- [] Avaliar a composição dos termos e a relevancia do resultados em cada uma das bases de dados
- [x] Testar prompt de comando para retornar resultados da IA com menos ruído
- [] Testar se a IA retorna diferentes definições / traduções / sinônimos para um mesmo termo.
- [x] Incluir qual é o termo no bloco de resultados da IA
- [x] Incluir prompt e strings de busca para sinônimos da IA

## Funções 
- [] Desenvolver funções para recuperar as traduções e definições dos termos por idiomas, conforme seleção na página inicial
- [] Densenvolver regra para apresentar apenas a maior definição do idioma escolhido
- [] Desenvolver regra para definições e traduções para o MESH (MSHSPA=>Espanhol)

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

