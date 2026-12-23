<?php
// API: devolve em JSON a mesma busca da tela.

ini_set('max_execution_time', 300);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
    require __DIR__ . '/inc/busca.php';
    [$codigo, $resposta] = executarBusca($_REQUEST['search'] ?? null, isset($_REQUEST['ChatGPT']));
} catch (\Throwable $e) {
    error_log('Expansor, API: ' . $e->getMessage());
    $codigo = 500;
    $resposta = ["status" => "erro", "mensagem" => "Erro interno. Tente de novo mais tarde.", "dados" => []];
}

http_response_code($codigo);
echo json_encode($resposta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
