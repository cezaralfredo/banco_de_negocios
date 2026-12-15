<?php
declare(strict_types=1);

/*
 * Conteúdo fictício para demonstração ao cliente.
 * O site já instala este conteúdo automaticamente uma vez (ver includes/demo_conteudo.php).
 *
 *   php sql/demo_conteudo.php            → instala/atualiza o conteúdo de demonstração
 *   php sql/demo_conteudo.php --remover  → remove o que foi criado e restaura os textos/configurações anteriores
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/demo_conteudo.php';
ensure_schema($pdo);

try {
    echo demo_conteudo($pdo, in_array('--remover', $argv, true)), "\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
