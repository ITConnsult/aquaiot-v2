<?php
declare(strict_types=1);

/**
 * Carrega variáveis de ambiente a partir do primeiro ficheiro .env legível na lista.
 */
function aquaiot_load_env_from_candidates(array $candidatePaths): void
{
    foreach ($candidatePaths as $envFile) {
        if (!@is_readable($envFile)) {
            continue;
        }
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $_ENV[trim($k)] = trim($v);
        }
        break;
    }
}
