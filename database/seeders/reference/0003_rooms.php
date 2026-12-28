<?php

declare(strict_types=1);

/**
 * Seeder awal ruangan dari sheet RUANGAN pada FILKOM_Teaching_Load.xlsx.
 * Pemetaan jenis lab dan kapasitas GK1-104 (tidak tercantum di Excel) dapat
 * diperbarui melalui modul MasterData sesuai daftar resmi terbaru Unklab.
 */
return function (PDO $pdo): void {
    $findType = $pdo->prepare('SELECT id FROM room_types WHERE code = :code');
    $typeIds = [];
    foreach (['regular', 'general_comp', 'keyboarding', 'dkv_comp', 'byod_lab'] as $typeCode) {
        $findType->execute(['code' => $typeCode]);
        $typeId = $findType->fetchColumn();
        if ($typeId === false) {
            throw new RuntimeException('room_types belum di-seed: ' . $typeCode);
        }
        $typeIds[$typeCode] = (int) $typeId;
    }

    $find = $pdo->prepare('SELECT id FROM rooms WHERE code = :code');
    $insert = $pdo->prepare(
        'INSERT INTO rooms (room_type_id, code, name, building, capacity, is_active)
         VALUES (:room_type_id, :code, :name, :building, :capacity, 1)'
    );
    $update = $pdo->prepare(
        'UPDATE rooms
         SET room_type_id = :room_type_id, name = :name, building = :building, capacity = :capacity, is_active = 1
         WHERE id = :id'
    );

    $rooms = [
        ['GA-201', 'GA - 201 Computer Lab', 'GA', 40, 'general_comp'],
        ['GA-202', 'GA - 202 Computer Lab', 'GA', 40, 'general_comp'],
        ['GA-203', 'GA - 203 Computer Lab', 'GA', 40, 'general_comp'],
        ['GK1-103', 'GK1 - 103', 'GK1', 72, 'regular'],
        ['GK1-104', 'GK1 - 104', 'GK1', 60, 'regular'],
        ['GK1-301-302', 'GK1 - 301, 2', 'GK1', 166, 'regular'],
        ['GK1-303', 'GK1 - 303', 'GK1', 84, 'regular'],
        ['GK1-304', 'GK1 - 304', 'GK1', 84, 'regular'],
        ['GK1-306', 'GK1 - 306', 'GK1', 84, 'regular'],
        ['GK1-307', 'GK1 - 307', 'GK1', 84, 'regular'],
        ['GK1-401', 'GK1 - 401', 'GK1', 138, 'regular'],
        ['GK1-403', 'GK1 - 403', 'GK1', 72, 'regular'],
        ['GK1-405', 'GK1 - 405', 'GK1', 72, 'regular'],
        ['GK1-406', 'GK1 - 406', 'GK1', 145, 'regular'],
        ['GK1-501', 'GK1 - 501', 'GK1', 60, 'regular'],
        ['GK1-502-HYB', 'GK1 - 502 Hybrid', 'GK1', 30, 'regular'],
        ['GK1-502-SW', 'GK1 - 502 Software Lab', 'GK1', 120, 'byod_lab'],
        ['GK1-503-SW', 'GK1 - 503 Software Lab', 'GK1', 40, 'general_comp'],
        ['GK1-505', 'GK1 - 505', 'GK1', 72, 'regular'],
        ['GK1-KEYB-1', 'GK1 - Keyboarding I Lab', 'GK1', 40, 'keyboarding'],
        ['GK2-101', 'GK2 - 101', 'GK2', 60, 'regular'],
        ['GK2-104', 'GK2 - 104', 'GK2', 70, 'regular'],
        ['GK2-106', 'GK2 - 106', 'GK2', 60, 'regular'],
        ['GK2-107', 'GK2 - 107', 'GK2', 90, 'regular'],
        ['GK2-108', 'GK2 - 108', 'GK2', 170, 'regular'],
        ['GK2-108-HYB', 'GK2 - 108 Hybrid', 'GK2', 30, 'regular'],
        ['GK2-109', 'GK2 - 109', 'GK2', 30, 'regular'],
        ['GK2-LAB-1', 'GK2 - Computer Lab 1', 'GK2', 40, 'general_comp'],
        ['GK2-LAB-2', 'GK2 - Computer Lab 2', 'GK2', 40, 'dkv_comp'],
        ['GK3-203', 'GK3 - 203', 'GK3', 72, 'regular'],
        ['GK3-204', 'GK3 - 204', 'GK3', 100, 'regular'],
        ['GK3-204-GK2-112', 'GK3 - 204 & GK2 - 112', 'GK3/GK2', 30, 'regular'],
        ['GK3-305', 'GK3 - 305', 'GK3', 90, 'regular'],
    ];

    foreach ($rooms as [$code, $name, $building, $capacity, $typeCode]) {
        $find->execute(['code' => $code]);
        $id = $find->fetchColumn();

        if ($id === false) {
            $insert->execute([
                'room_type_id' => $typeIds[$typeCode],
                'code' => $code,
                'name' => $name,
                'building' => $building,
                'capacity' => $capacity,
            ]);
        } else {
            $update->execute([
                'room_type_id' => $typeIds[$typeCode],
                'name' => $name,
                'building' => $building,
                'capacity' => $capacity,
                'id' => (int) $id,
            ]);
        }
    }
};
