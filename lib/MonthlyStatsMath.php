<?php
declare(strict_types=1);

/** Média arredondada a 2 casas; null se vazio. */
function aquaiot_stats_avg(array $values): ?float
{
    return count($values) ? round(array_sum($values) / count($values), 2) : null;
}

/** Mínimo arredondado a 2 casas; null se vazio. */
function aquaiot_stats_min(array $values): ?float
{
    return count($values) ? round(min($values), 2) : null;
}

/** Máximo arredondado a 2 casas; null se vazio. */
function aquaiot_stats_max(array $values): ?float
{
    return count($values) ? round(max($values), 2) : null;
}
