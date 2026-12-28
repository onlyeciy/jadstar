<?php

declare(strict_types=1);

/**
 * Seeder referensi jenis ruangan kuliah dan laboratorium (idempoten).
 * Menjaga kode room_types konsisten karena menjadi rujukan pemetaan ruangan dan kebutuhan kelas.
 */
return function (PDO $pdo): void {
    $find = $pdo->prepare('SELECT id FROM room_types WHERE code = :code');
    $insert = $pdo->prepare(
        'INSERT INTO room_types (code, name, description)
         VALUES (:code, :name, :description)'
    );
    $update = $pdo->prepare(
        'UPDATE room_types
         SET name = :name, description = :description
         WHERE id = :id'
    );

    $roomTypes = [
        ['regular', 'No', 'Ruang kelas teori reguler (non-lab).'],
        ['general_comp', 'General Comp.', 'Laboratorium komputer umum.'],
        ['keyboarding', 'Keyboarding', 'Laboratorium pengetikan / keyboarding.'],
        ['dkv_comp', 'DKV Comp.', 'Laboratorium komputer desain komunikasi visual.'],
        ['byod_lab', 'BYOD Computer Lab', 'Laboratorium BYOD (Bring Your Own Device).'],
    ];

    foreach ($roomTypes as [$code, $name, $description]) {
        $find->execute(['code' => $code]);
        $id = $find->fetchColumn();

        if ($id === false) {
            $insert->execute([
                'code' => $code,
                'name' => $name,
                'description' => $description,
            ]);
        } else {
            $update->execute([
                'name' => $name,
                'description' => $description,
                'id' => (int) $id,
            ]);
        }
    }
};
