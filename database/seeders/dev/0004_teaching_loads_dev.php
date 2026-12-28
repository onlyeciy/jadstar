<?php

declare(strict_types=1);

/**
 * Seeder pengembangan/uji: contoh Teaching Load (Grup Tandem, reguler, dan Kelas Non-Reguler).
 * Diblokir di produksi (APP_ENV=production).
 */
return function (PDO $pdo): void {
    if (strtolower((string) (getenv('APP_ENV') ?: 'local')) === 'production') {
        throw new RuntimeException('Seeder dev tidak boleh dijalankan di environment produksi.');
    }

    // Ambil satu nilai ID referensi dan gagal lebih awal jika prasyarat seed belum tersedia,
    // sehingga data teaching_loads uji tidak masuk dengan foreign key yang rusak.
    $lookup = static function (PDO $pdo, string $sql, array $params, string $label): int {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $val = $stmt->fetchColumn();
        if ($val === false) {
            throw new RuntimeException('Referensi seed tidak ditemukan: ' . $label);
        }
        return (int) $val;
    };

    $semId = $lookup($pdo, 'SELECT id FROM semesters WHERE code = :code', ['code' => '2026-1'], 'semester 2026-1');
    $filkomId = $lookup($pdo, 'SELECT id FROM faculties WHERE code = :code', ['code' => 'FILKOM'], 'faculty FILKOM');
    $febId = $lookup($pdo, 'SELECT id FROM faculties WHERE code = :code', ['code' => 'FEB'], 'faculty FEB');

    // Submissions (FILKOM verified untuk uji preflight/GA, FEB draft)
    $findSub = $pdo->prepare('SELECT id FROM teaching_load_submissions WHERE faculty_id = :faculty_id AND semester_id = :semester_id');
    $insertSub = $pdo->prepare(
        'INSERT INTO teaching_load_submissions (faculty_id, semester_id, status)
         VALUES (:faculty_id, :semester_id, :status)'
    );
    $updateSub = $pdo->prepare('UPDATE teaching_load_submissions SET status = :status WHERE id = :id');

    $subIds = [];
    foreach ([[$filkomId, 'verified'], [$febId, 'draft']] as [$facId, $status]) {
        $findSub->execute(['faculty_id' => $facId, 'semester_id' => $semId]);
        $id = $findSub->fetchColumn();
        if ($id === false) {
            $insertSub->execute(['faculty_id' => $facId, 'semester_id' => $semId, 'status' => $status]);
            $subIds[$facId] = (int) $pdo->lastInsertId();
        } else {
            $updateSub->execute(['status' => $status, 'id' => (int) $id]);
            $subIds[$facId] = (int) $id;
        }
    }

    // Grup Tandem lintas prodi (IF + SI)
    $findTg = $pdo->prepare('SELECT id FROM tandem_groups WHERE semester_id = :semester_id AND code = :code');
    $findTg->execute(['semester_id' => $semId, 'code' => 'TG-COMP-KEYB-A']);
    $tgId = $findTg->fetchColumn();
    if ($tgId === false) {
        $insertTg = $pdo->prepare(
            'INSERT INTO tandem_groups (semester_id, code, name) VALUES (:semester_id, :code, :name)'
        );
        $insertTg->execute([
            'semester_id' => $semId,
            'code' => 'TG-COMP-KEYB-A',
            'name' => 'Basic Computer Skill + Beginner Keyboarding A',
        ]);
        $tgId = (int) $pdo->lastInsertId();
    } else {
        $tgId = (int) $tgId;
    }

    // Helper lookup ids
    $roomTypes = [
        'regular' => $lookup($pdo, 'SELECT id FROM room_types WHERE code = :code', ['code' => 'regular'], 'room_type regular'),
        'general_comp' => $lookup($pdo, 'SELECT id FROM room_types WHERE code = :code', ['code' => 'general_comp'], 'room_type general_comp'),
        'dkv_comp' => $lookup($pdo, 'SELECT id FROM room_types WHERE code = :code', ['code' => 'dkv_comp'], 'room_type dkv_comp'),
    ];
    $patterns = [
        '2SKS_1x120' => $lookup($pdo, 'SELECT id FROM session_patterns WHERE code = :code', ['code' => '2SKS_1x120'], 'pattern 2SKS_1x120'),
        '3SKS_2x90' => $lookup($pdo, 'SELECT id FROM session_patterns WHERE code = :code', ['code' => '3SKS_2x90'], 'pattern 3SKS_2x90'),
        '3SKS_1x120' => $lookup($pdo, 'SELECT id FROM session_patterns WHERE code = :code', ['code' => '3SKS_1x120'], 'pattern 3SKS_1x120'),
    ];
    $currIds = [
        'IF-2023' => $lookup($pdo, 'SELECT id FROM curricula WHERE code = :code', ['code' => 'IF-2023'], 'curr IF-2023'),
        'SI-2023' => $lookup($pdo, 'SELECT id FROM curricula WHERE code = :code', ['code' => 'SI-2023'], 'curr SI-2023'),
        'DKV-2023' => $lookup($pdo, 'SELECT id FROM curricula WHERE code = :code', ['code' => 'DKV-2023'], 'curr DKV-2023'),
        'MNJ-2023' => $lookup($pdo, 'SELECT id FROM curricula WHERE code = :code', ['code' => 'MNJ-2023'], 'curr MNJ-2023'),
    ];
    $prodiIds = [
        'IF' => $lookup($pdo, 'SELECT id FROM study_programs WHERE code = :code', ['code' => 'IF'], 'prodi IF'),
        'SI' => $lookup($pdo, 'SELECT id FROM study_programs WHERE code = :code', ['code' => 'SI'], 'prodi SI'),
        'DKV' => $lookup($pdo, 'SELECT id FROM study_programs WHERE code = :code', ['code' => 'DKV'], 'prodi DKV'),
        'MNJ' => $lookup($pdo, 'SELECT id FROM study_programs WHERE code = :code', ['code' => 'MNJ'], 'prodi MNJ'),
    ];
    $lectIds = [
        'DSN-001' => $lookup($pdo, 'SELECT id FROM lecturers WHERE code = :code', ['code' => 'DSN-001'], 'lect DSN-001'),
        'DSN-002' => $lookup($pdo, 'SELECT id FROM lecturers WHERE code = :code', ['code' => 'DSN-002'], 'lect DSN-002'),
        'DSN-003' => $lookup($pdo, 'SELECT id FROM lecturers WHERE code = :code', ['code' => 'DSN-003'], 'lect DSN-003'),
        'DSN-004' => $lookup($pdo, 'SELECT id FROM lecturers WHERE code = :code', ['code' => 'DSN-004'], 'lect DSN-004'),
        'PH-001' => $lookup($pdo, 'SELECT id FROM lecturers WHERE code = :code', ['code' => 'PH-001'], 'lect PH-001'),
    ];

    $findCourse = $pdo->prepare('SELECT id FROM courses WHERE curriculum_id = :curriculum_id AND code = :code');
    $findTl = $pdo->prepare(
        'SELECT id FROM teaching_loads
         WHERE semester_id = :semester_id AND course_id = :course_id AND parallel_class = :parallel_class'
    );
    $insertTl = $pdo->prepare(
        'INSERT INTO teaching_loads (
            submission_id, semester_id, faculty_id, curriculum_id, study_program_id,
            course_id, lecturer_id, tandem_group_id, parallel_class, credits, load_value,
            estimasi_peserta, room_type_id, session_pattern_id, perlu_dijadwalkan, notes
        ) VALUES (
            :submission_id, :semester_id, :faculty_id, :curriculum_id, :study_program_id,
            :course_id, :lecturer_id, :tandem_group_id, :parallel_class, :credits, :load_value,
            :estimasi_peserta, :room_type_id, :session_pattern_id, :perlu_dijadwalkan, :notes
        )'
    );
    $updateTl = $pdo->prepare(
        'UPDATE teaching_loads
         SET submission_id = :submission_id, faculty_id = :faculty_id, curriculum_id = :curriculum_id,
             study_program_id = :study_program_id, lecturer_id = :lecturer_id, tandem_group_id = :tandem_group_id,
             credits = :credits, load_value = :load_value, estimasi_peserta = :estimasi_peserta,
             room_type_id = :room_type_id, session_pattern_id = :session_pattern_id,
             perlu_dijadwalkan = :perlu_dijadwalkan, notes = :notes
         WHERE id = :id'
    );

    $rows = [
        // [facId, curr, prodi, courseCode, lect, tandemId, parallel, credits, load, peserta, roomTypeKey, patternKey, sched, notes]
        [$filkomId, 'IF-2023', 'IF', 'MAT001', 'DSN-004', null, 'A', 2.00, 2.00, 45, 'regular', '2SKS_1x120', 1, 'Matrikulasi semester 0'],
        [$filkomId, 'IF-2023', 'IF', 'IF101', 'DSN-001', $tgId, 'A', 3.00, 3.00, 20, 'general_comp', '3SKS_2x90', 1, 'Grup Tandem lintas prodi'],
        [$filkomId, 'SI-2023', 'SI', 'SI101', 'DSN-001', $tgId, 'A', 3.00, 3.00, 18, 'general_comp', '3SKS_2x90', 1, 'Grup Tandem lintas prodi'],
        [$filkomId, 'IF-2023', 'IF', 'IF201', 'DSN-002', null, 'A', 3.00, 3.00, 36, 'general_comp', '3SKS_2x90', 1, null],
        [$filkomId, 'IF-2023', 'IF', 'IF301', 'DSN-002', null, 'A', 3.00, 3.00, 40, 'regular', '3SKS_1x120', 1, null],
        [$filkomId, 'IF-2023', 'IF', 'IF401', 'DSN-003', null, 'A', 3.00, 3.00, 30, 'regular', '3SKS_2x90', 1, null],
        [$filkomId, 'DKV-2023', 'DKV', 'DKV101', 'PH-001', null, 'A', 3.00, 3.00, 28, 'dkv_comp', '3SKS_2x90', 1, 'Menggunakan Dosen Placeholder'],
        [$filkomId, 'IF-2023', 'IF', 'IF490', 'DSN-001', null, 'A', 1.50, 1.50, 15, null, null, 0, 'Kelas Non-Reguler (Skripsi)'],
        [$filkomId, 'IF-2023', 'IF', 'IF495', 'DSN-003', null, 'A', 8.00, 8.00, 5, null, null, 0, 'Kelas Non-Reguler (MBKM)'],
        [$febId, 'MNJ-2023', 'MNJ', 'MNJ101', 'DSN-004', null, 'A', 3.00, 3.00, 55, 'regular', '3SKS_2x90', 1, 'Contoh kelas lintas fakultas'],
    ];

    foreach ($rows as [
        $facId, $currCode, $prodiCode, $courseCode, $lectCode, $tandemId,
        $parallel, $credits, $loadValue, $peserta, $roomTypeKey, $patternKey, $sched, $notes
    ]) {
        $findCourse->execute(['curriculum_id' => $currIds[$currCode], 'code' => $courseCode]);
        $courseId = $findCourse->fetchColumn();
        if ($courseId === false) {
            throw new RuntimeException('Mata kuliah tidak ditemukan: ' . $currCode . '/' . $courseCode);
        }

        $payload = [
            'submission_id' => $subIds[$facId],
            'faculty_id' => $facId,
            'curriculum_id' => $currIds[$currCode],
            'study_program_id' => $prodiIds[$prodiCode],
            'lecturer_id' => $lectIds[$lectCode],
            'tandem_group_id' => $tandemId,
            'credits' => $credits,
            'load_value' => $loadValue,
            'estimasi_peserta' => $peserta,
            'room_type_id' => $roomTypeKey === null ? null : $roomTypes[$roomTypeKey],
            'session_pattern_id' => $patternKey === null ? null : $patterns[$patternKey],
            'perlu_dijadwalkan' => $sched,
            'notes' => $notes,
        ];

        $findTl->execute([
            'semester_id' => $semId,
            'course_id' => (int) $courseId,
            'parallel_class' => $parallel,
        ]);
        $id = $findTl->fetchColumn();

        if ($id === false) {
            $insertTl->execute($payload + [
                'semester_id' => $semId,
                'course_id' => (int) $courseId,
                'parallel_class' => $parallel,
            ]);
        } else {
            $updateTl->execute($payload + ['id' => (int) $id]);
        }
    }
};
