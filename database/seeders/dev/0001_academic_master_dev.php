<?php

declare(strict_types=1);

/**
 * Seeder pengembangan/uji: master akademik sintetis (FILKOM + contoh lintas fakultas).
 * Diblokir di produksi (APP_ENV=production).
 */
return function (PDO $pdo): void {
    if (strtolower((string) (getenv('APP_ENV') ?: 'local')) === 'production') {
        throw new RuntimeException('Seeder dev tidak boleh dijalankan di environment produksi.');
    }

    // 1. Faculties
    $findFaculty = $pdo->prepare('SELECT id FROM faculties WHERE code = :code');
    $insertFaculty = $pdo->prepare('INSERT INTO faculties (code, name, is_active) VALUES (:code, :name, 1)');
    $updateFaculty = $pdo->prepare('UPDATE faculties SET name = :name, is_active = 1 WHERE id = :id');
    $facultyIds = [];

    foreach ([
        ['FILKOM', 'Fakultas Ilmu Komputer'],
        ['FEB', 'Fakultas Ekonomi dan Bisnis'],
        ['FATEK', 'Fakultas Teknik'],
    ] as [$code, $name]) {
        $findFaculty->execute(['code' => $code]);
        $id = $findFaculty->fetchColumn();
        if ($id === false) {
            $insertFaculty->execute(['code' => $code, 'name' => $name]);
            $facultyIds[$code] = (int) $pdo->lastInsertId();
        } else {
            $updateFaculty->execute(['name' => $name, 'id' => (int) $id]);
            $facultyIds[$code] = (int) $id;
        }
    }

    // 2. Study Programs
    $findProdi = $pdo->prepare('SELECT id FROM study_programs WHERE code = :code');
    $insertProdi = $pdo->prepare(
        'INSERT INTO study_programs (faculty_id, code, name, is_active) VALUES (:faculty_id, :code, :name, 1)'
    );
    $updateProdi = $pdo->prepare(
        'UPDATE study_programs SET faculty_id = :faculty_id, name = :name, is_active = 1 WHERE id = :id'
    );
    $prodiIds = [];

    foreach ([
        ['IF', 'FILKOM', 'Informatika'],
        ['SI', 'FILKOM', 'Sistem Informasi'],
        ['DKV', 'FILKOM', 'Desain Komunikasi Visual'],
        ['MNJ', 'FEB', 'Manajemen'],
        ['AKT', 'FEB', 'Akuntansi'],
    ] as [$code, $facultyCode, $name]) {
        $findProdi->execute(['code' => $code]);
        $id = $findProdi->fetchColumn();
        if ($id === false) {
            $insertProdi->execute(['faculty_id' => $facultyIds[$facultyCode], 'code' => $code, 'name' => $name]);
            $prodiIds[$code] = (int) $pdo->lastInsertId();
        } else {
            $updateProdi->execute(['faculty_id' => $facultyIds[$facultyCode], 'name' => $name, 'id' => (int) $id]);
            $prodiIds[$code] = (int) $id;
        }
    }

    // 3. Semesters
    $findSem = $pdo->prepare('SELECT id FROM semesters WHERE code = :code');
    $insertSem = $pdo->prepare(
        'INSERT INTO semesters (code, name, term_type, academic_year, start_date, end_date, is_active)
         VALUES (:code, :name, :term_type, :academic_year, :start_date, :end_date, :is_active)'
    );
    $updateSem = $pdo->prepare(
        'UPDATE semesters
         SET name = :name, term_type = :term_type, academic_year = :academic_year,
             start_date = :start_date, end_date = :end_date, is_active = :is_active
         WHERE id = :id'
    );

    foreach ([
        ['2026-1', 'Ganjil 2026/2027', 'odd', '2026/2027', '2026-08-10', '2026-12-18', 1],
        ['2026-2', 'Genap 2026/2027', 'even', '2026/2027', '2027-01-18', '2027-05-28', 0],
    ] as [$code, $name, $termType, $year, $startDate, $endDate, $isActive]) {
        $findSem->execute(['code' => $code]);
        $id = $findSem->fetchColumn();
        if ($id === false) {
            $insertSem->execute([
                'code' => $code,
                'name' => $name,
                'term_type' => $termType,
                'academic_year' => $year,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_active' => $isActive,
            ]);
        } else {
            $updateSem->execute([
                'name' => $name,
                'term_type' => $termType,
                'academic_year' => $year,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_active' => $isActive,
                'id' => (int) $id,
            ]);
        }
    }

    // 4. Curricula
    $findCurr = $pdo->prepare('SELECT id FROM curricula WHERE code = :code');
    $insertCurr = $pdo->prepare(
        'INSERT INTO curricula (study_program_id, code, name, effective_year, is_active)
         VALUES (:study_program_id, :code, :name, :effective_year, 1)'
    );
    $updateCurr = $pdo->prepare(
        'UPDATE curricula SET study_program_id = :study_program_id, name = :name, effective_year = :effective_year, is_active = 1
         WHERE id = :id'
    );
    $currIds = [];

    foreach ([
        ['IF-2023', 'IF', 'Kurikulum IF 2023', 2023],
        ['SI-2023', 'SI', 'Kurikulum SI 2023', 2023],
        ['DKV-2023', 'DKV', 'Kurikulum DKV 2023', 2023],
        ['MNJ-2023', 'MNJ', 'Kurikulum Manajemen 2023', 2023],
    ] as [$code, $prodiCode, $name, $effectiveYear]) {
        $findCurr->execute(['code' => $code]);
        $id = $findCurr->fetchColumn();
        if ($id === false) {
            $insertCurr->execute([
                'study_program_id' => $prodiIds[$prodiCode],
                'code' => $code,
                'name' => $name,
                'effective_year' => $effectiveYear,
            ]);
            $currIds[$code] = (int) $pdo->lastInsertId();
        } else {
            $updateCurr->execute([
                'study_program_id' => $prodiIds[$prodiCode],
                'name' => $name,
                'effective_year' => $effectiveYear,
                'id' => (int) $id,
            ]);
            $currIds[$code] = (int) $id;
        }
    }

    // 5. Courses (termasuk contoh semester_level 0, 9, dan Kelas Non-Reguler)
    $findCourse = $pdo->prepare('SELECT id FROM courses WHERE curriculum_id = :curriculum_id AND code = :code');
    $insertCourse = $pdo->prepare(
        'INSERT INTO courses (curriculum_id, code, name, credits, semester_level, offered_term, is_non_regular, is_active)
         VALUES (:curriculum_id, :code, :name, :credits, :semester_level, :offered_term, :is_non_regular, 1)'
    );
    $updateCourse = $pdo->prepare(
        'UPDATE courses
         SET name = :name, credits = :credits, semester_level = :semester_level,
             offered_term = :offered_term, is_non_regular = :is_non_regular, is_active = 1
         WHERE id = :id'
    );

    $courses = [
        ['IF-2023', 'MAT001', 'Mathematics (Matrikulasi)', 2.00, 0, 'all', 0],
        ['IF-2023', 'IF101', 'Basic Computer Skill', 3.00, 1, 'odd', 0],
        ['IF-2023', 'IF201', 'Algoritma dan Pemrograman', 3.00, 2, 'all', 0],
        ['IF-2023', 'IF301', 'Basis Data', 3.00, 3, 'odd', 0],
        ['IF-2023', 'IF401', 'Kecerdasan Buatan', 3.00, 5, 'odd', 0],
        ['IF-2023', 'IF490', 'Research Project I', 1.50, 7, 'odd', 1],
        ['IF-2023', 'IF495', 'MBKM Magang Industri', 8.00, 9, 'all', 1],
        ['SI-2023', 'SI101', 'Beginner Keyboarding', 3.00, 1, 'odd', 0],
        ['SI-2023', 'SI201', 'Sistem Informasi Manajemen', 3.00, 3, 'odd', 0],
        ['SI-2023', 'SI490', 'Research Project I', 1.50, 7, 'odd', 1],
        ['DKV-2023', 'DKV101', 'Dasar Desain Grafis', 3.00, 1, 'odd', 0],
        ['DKV-2023', 'DKV201', 'Desain Digital Lanjut', 3.00, 3, 'odd', 0],
        ['MNJ-2023', 'MNJ101', 'Pengantar Manajemen', 3.00, 1, 'odd', 0],
    ];

    foreach ($courses as [$currCode, $code, $name, $credits, $semLevel, $offeredTerm, $isNonRegular]) {
        $currId = $currIds[$currCode];
        $findCourse->execute(['curriculum_id' => $currId, 'code' => $code]);
        $id = $findCourse->fetchColumn();

        if ($id === false) {
            $insertCourse->execute([
                'curriculum_id' => $currId,
                'code' => $code,
                'name' => $name,
                'credits' => $credits,
                'semester_level' => $semLevel,
                'offered_term' => $offeredTerm,
                'is_non_regular' => $isNonRegular,
            ]);
        } else {
            $updateCourse->execute([
                'name' => $name,
                'credits' => $credits,
                'semester_level' => $semLevel,
                'offered_term' => $offeredTerm,
                'is_non_regular' => $isNonRegular,
                'id' => (int) $id,
            ]);
        }
    }
};
