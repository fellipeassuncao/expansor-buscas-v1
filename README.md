# Expansor de Consultas de Pesquisa Multilíngue

Expande termos de busca da área da saúde com traduções e sinônimos obtidos em MeSH, DeCS e Wikipédia e, opcionalmente, com o ChatGPT. Versão 1.0.0.

## Instalação

Requer Apache com PHP 8.2 ou superior (por exemplo, o XAMPP).

1. Extraia a pasta em `htdocs`. As dependências já estão no pacote; se baixou pelo GitHub, execute `composer install`.
2. Para usar o MeSH e o ChatGPT, copie `inc/config.example.php` para `inc/config.php` e informe suas chaves. As demais fontes não exigem chave. Se publicar a ferramenta na internet com a chave da OpenAI, qualquer pessoa poderá usar seus créditos: defina um limite de gasto na sua conta.
3. Abra `http://localhost/expansor-buscas-1.0.0/`.

## API

`api.php?search=Coração` devolve JSON. Acrescente `&ChatGPT=on` para usar a IA. A página Sobre descreve os parâmetros e a resposta.

## Como citar

**Software:** ASSUNÇÃO, Felipe Moreira de; MURAKAMI, Tiago Rodrigo Marçal; MONTEIRO, Maria Elisabeth Vasconcellos; SILVA, Fabiano Couto Corrêa da. *Expansor de Consultas de Pesquisa Multilíngue*. Versão 1.0.0. Porto Alegre: Datalab UFRGS, 2025. Software.

**Artigo:** MONTEIRO, Maria Elisabeth Vasconcellos; WENDT, Lucas George; SEHN, Ana Paula; ASSUNÇÃO, Felipe Moreira de; MONTEIRO-KREBS, Luciana; SILVA, Fabiano Couto Corrêa da. Utilizando Inteligência Artificial e Tesauros Multilíngues para a Construção de uma Ferramenta de Tradução de Termos Científicos. *ISKO Brasil*, n. 8, 2025. Disponível em: https://isko.org.br/ojs/index.php/iskobrasil/article/view/82.

Desenvolvido no Datalab/UFRGS, com financiamento do CNPq. Licença MIT.
