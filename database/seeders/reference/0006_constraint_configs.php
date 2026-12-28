<?php

declare(strict_types=1);

/**
 * Seeder referensi konfigurasi bobot kendala dan parameter default GA (idempoten).
 * Nilai populasi, generasi, crossover, mutasi, dan ambang peringatan dibaca dari environment (.env) dengan fallback default.
 */
return function (PDO $pdo): void {
    $name = 'Default Unklab';
    $populationSize = max(2, (int) (getenv('GA_DEFAULT_POPULATION') ?: 30));
    $maxGenerations = max(1, (int) (getenv('GA_DEFAULT_GENERATIONS') ?: 100));
    $crossoverRate = (float) (getenv('GA_DEFAULT_CROSSOVER_RATE') ?: 0.80);
    $mutationRate = (float) (getenv('GA_DEFAULT_MUTATION_RATE') ?: 0.05);
    $warningThreshold = (float) (getenv('GA_WARNING_THRESHOLD') ?: 0.30);

    $find = $pdo->prepare('SELECT id FROM constraint_configs WHERE name = :name');
    $find->execute(['name' => $name]);
    $id = $find->fetchColumn();

    $params = [
        'hard_weight' => 10.00,
        's1_weight' => 0.2000,
        's2_weight' => 0.2500,
        's3_weight' => 0.2000,
        's4_weight' => 0.1500,
        's5_weight' => 0.2000,
        'warning_threshold' => $warningThreshold,
        'population_size' => $populationSize,
        'crossover_rate' => $crossoverRate,
        'mutation_rate' => $mutationRate,
        'tournament_size' => 2,
        'max_repair_iterations' => 10,
        'stagnation_limit' => 10,
        'max_generations' => $maxGenerations,
        'is_default' => 1,
    ];

    if ($id === false) {
        $insert = $pdo->prepare(
            'INSERT INTO constraint_configs (
                name, hard_weight, s1_weight, s2_weight, s3_weight, s4_weight, s5_weight,
                warning_threshold, population_size, crossover_rate, mutation_rate,
                tournament_size, max_repair_iterations, stagnation_limit, max_generations, is_default
            ) VALUES (
                :name, :hard_weight, :s1_weight, :s2_weight, :s3_weight, :s4_weight, :s5_weight,
                :warning_threshold, :population_size, :crossover_rate, :mutation_rate,
                :tournament_size, :max_repair_iterations, :stagnation_limit, :max_generations, :is_default
            )'
        );
        $insert->execute(['name' => $name] + $params);
    } else {
        $update = $pdo->prepare(
            'UPDATE constraint_configs
             SET hard_weight = :hard_weight, s1_weight = :s1_weight, s2_weight = :s2_weight,
                 s3_weight = :s3_weight, s4_weight = :s4_weight, s5_weight = :s5_weight,
                 warning_threshold = :warning_threshold, population_size = :population_size,
                 crossover_rate = :crossover_rate, mutation_rate = :mutation_rate,
                 tournament_size = :tournament_size, max_repair_iterations = :max_repair_iterations,
                 stagnation_limit = :stagnation_limit, max_generations = :max_generations,
                 is_default = :is_default
             WHERE id = :id'
        );
        $update->execute($params + ['id' => (int) $id]);
    }
};
