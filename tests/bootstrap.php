<?php

declare(strict_types=1);

/**
 * PHPUnit carrega isto antes do autoload. Falha cedo com mensagem clara se a versão
 * de PHP for inferior à exigida pelo projeto e pelo PHPUnit 12 (vendor).
 */
if (version_compare(PHP_VERSION, '8.3.0', '<')) {
    fwrite(STDERR, sprintf(
        "[PHPUnit] Este projeto e as dependências de teste (PHPUnit 12 / sebastian/*) exigem PHP 8.3 ou superior.\n".
        "Versão atual: %s (%s)\n\n".
        "No Windows: instale PHP 8.3+ (ex.: winget install PHP.PHP.8.3) e confirme com `php -v` que o PATH aponta para o binário correto.\n",
        PHP_VERSION,
        PHP_BINARY
    ));
    exit(1);
}

require dirname(__DIR__).'/vendor/autoload.php';
