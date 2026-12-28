<?php

declare(strict_types=1);

/**
 * Seeder pengembangan/uji: dosen sintetis (termasuk Dosen Placeholder) & Preferensi Dosen.
 * Tidak mengandung data pribadi nyata. Diblokir di produksi (APP_ENV=production).
 */
return function (PDO $pdo): void {
    if (strtolower((string) (getenv('APP_ENV') ?: 'local')) === 'production') {
        throw new RuntimeException('Seeder dev tidak boleh dijalankan di environment produksi.');
    }

    $findCat = $pdo->prepare('SELECT id FROM lecturer_categories WHERE code = :code');
    $catIds = [];
    foreach (['indeks', 'tetap_non_indeks', 'staf'] as $code) {
        $findCat->execute(['code' => $code]);
        $id = $findCat->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('lecturer_categories belum di-seed: ' . $code);
        }
        $catIds[$code] = (int) $id;
    }

    $findFac = $pdo->prepare('SELECT id FROM faculties WHERE code = :code');
    $facIds = [];
    foreach (['FILKOM', 'FEB'] as $code) {
        $findFac->execute(['code' => $code]);
        $id = $findFac->fetchColumn();
        $facIds[$code] = $id === false ? null : (int) $id;
    }

    $findLect = $pdo->prepare('SELECT id FROM lecturers WHERE code = :code');
    $insertLect = $pdo->prepare(
        'INSERT INTO lecturers (
            code, full_name, lecturer_category_id, home_faculty_id,
            max_load_override, catatan_load, is_placeholder, is_active
        ) VALUES (
            :code, :full_name, :lecturer_category_id, :home_faculty_id,
            :max_load_override, :catatan_load, :is_placeholder, 1
        )'
    );
    $updateLect = $pdo->prepare(
        'UPDATE lecturers
         SET full_name = :full_name, lecturer_category_id = :lecturer_category_id,
             home_faculty_id = :home_faculty_id, max_load_override = :max_load_override,
             catatan_load = :catatan_load, is_placeholder = :is_placeholder, is_active = 1
         WHERE id = :id'
    );

    $lectIds = [];
    $lecturers = [
        ['DSN-001', 'Dosen Sintetis A', 'indeks', 'FILKOM', null, null, 0],
        ['DSN-002', 'Dosen Sintetis B', 'tetap_non_indeks', 'FILKOM', null, null, 0],
        ['DSN-003', 'Dosen Sintetis C (Override)', 'indeks', 'FILKOM', 12.00, 'Contoh jabatan struktural', 0],
        ['DSN-004', 'Dosen Sintetis D (Lintas FEB)', 'staf', 'FEB', null, null, 0],
        ['PH-001', 'New Teacher 1', 'indeks', 'FILKOM', null, 'Dosen Placeholder sementara', 1],
    ];

    foreach ($lecturers as [$code, $name, $catCode, $facCode, $override, $note, $isPlaceholder]) {
        $findLect->execute(['code' => $code]);
        $id = $findLect->fetchColumn();

        if ($id === false) {
            $insertLect->execute([
                'code' => $code,
                'full_name' => $name,
                'lecturer_category_id' => $catIds[$catCode],
                'home_faculty_id' => $facIds[$facCode],
                'max_load_override' => $override,
                'catatan_load' => $note,
                'is_placeholder' => $isPlaceholder,
            ]);
            $lectIds[$code] = (int) $pdo->lastInsertId();
        } else {
            $updateLect->execute([
                'full_name' => $name,
                'lecturer_category_id' => $catIds[$catCode],
                'home_faculty_id' => $facIds[$facCode],
                'max_load_override' => $override,
                'catatan_load' => $note,
                'is_placeholder' => $isPlaceholder,
                'id' => (int) $id,
            ]);
            $lectIds[$code] = (int) $id;
        }
    }

    // Contoh Preferensi Dosen opsional (S1 & S2)
    $findSlot = $pdo->prepare('SELECT id FROM timeslots WHERE code = :code');
    $findSlot->execute(['code' => 'MON-0830-90']);
    $slotId = $findSlot->fetchColumn();

    if ($slotId !== false) {
        $checkPref = $pdo->prepare(
            'SELECT id FROM lecturer_preferences
             WHERE lecturer_id = :lecturer_id AND preference_type = :preference_type AND timeslot_id = :timeslot_id'
        );
        $checkPref->execute([
            'lecturer_id' => $lectIds['DSN-001'],
            'preference_type' => 'time',
            'timeslot_id' => (int) $slotId,
        ]);
        if ($checkPref->fetchColumn() === false) {
            $insertPref = $pdo->prepare(
                'INSERT INTO lecturer_preferences (lecturer_id, preference_type, timeslot_id, room_id, room_type_id, notes)
                 VALUES (:lecturer_id, :preference_type, :timeslot_id, NULL, NULL, :notes)'
            );
            $insertPref->execute([
                'lecturer_id' => $lectIds['DSN-001'],
                'preference_type' => 'time',
                'timeslot_id' => (int) $slotId,
                'notes' => 'Contoh preferensi waktu (S1).',
            ]);
        }
    }

    $findRoom = $pdo->prepare('SELECT id FROM rooms WHERE code = :code');
    $findRoom->execute(['code' => 'GK1-502-SW']);
    $roomId = $findRoom->fetchColumn();

    if ($roomId !== false) {
        $checkPrefRoom = $pdo->prepare(
            'SELECT id FROM lecturer_preferences
             WHERE lecturer_id = :lecturer_id AND preference_type = :preference_type AND room_id = :room_id'
        );
        $checkPrefRoom->execute([
            'lecturer_id' => $lectIds['DSN-002'],
            'preference_type' => 'room',
            'room_id' => (int) $roomId,
        ]);
        if ($checkPrefRoom->fetchColumn() === false) {
            $insertPrefRoom = $pdo->prepare(
                'INSERT INTO lecturer_preferences (lecturer_id, preference_type, timeslot_id, room_id, room_type_id, notes)
                 VALUES (:lecturer_id, :preference_type, NULL, :room_id, NULL, :notes)'
            );
            $insertPrefRoom->execute([
                'lecturer_id' => $lectIds['DSN-002'],
                'preference_type' => 'room',
                'room_id' => (int) $roomId,
                'notes' => 'Contoh preferensi ruangan (S2).',
            ]);
        }
    }
};
