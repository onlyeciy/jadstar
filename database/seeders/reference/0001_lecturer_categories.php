<?php

declare(strict_types=1);

/**
 * Seeder referensi kategori dosen dan batas beban mengajar default (idempoten).
 * Nilai default bersifat sementara berdasarkan pola data FILKOM dan dapat diperbarui lewat UI/config.
 */
return function (PDO $pdo): void {
    $find = $pdo->prepare('SELECT id FROM lecturer_categories WHERE code = :code');
    $insert = $pdo->prepare(
        'INSERT INTO lecturer_categories (code, name, max_load_default, description)
         VALUES (:code, :name, :max_load_default, :description)'
    );
    $update = $pdo->prepare(
        'UPDATE lecturer_categories
         SET name = :name, max_load_default = :max_load_default, description = :description
         WHERE id = :id'
    );

    $categories = [
        ['indeks', 'Indeks', 16.00, 'Default sementara berdasarkan pola data FILKOM.'],
        ['tetap_non_indeks', 'Tetap non-indeks', 17.00, 'Default sementara berdasarkan pola data FILKOM.'],
        ['staf', 'Staf', 6.00, 'Default sementara berdasarkan pola data FILKOM.'],
    ];

    foreach ($categories as [$code, $name, $maxLoadDefault, $description]) {
        $find->execute(['code' => $code]);
        $id = $find->fetchColumn();

        if ($id === false) {
            $insert->execute([
                'code' => $code,
                'name' => $name,
                'max_load_default' => $maxLoadDefault,
                'description' => $description,
            ]);
        } else {
            $update->execute([
                'name' => $name,
                'max_load_default' => $maxLoadDefault,
                'description' => $description,
                'id' => (int) $id,
            ]);
        }
    }
};
