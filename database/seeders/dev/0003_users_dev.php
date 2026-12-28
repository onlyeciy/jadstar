<?php

declare(strict_types=1);

/**
 * Seeder pengembangan/uji: akun Operator Akademik & Pengelola Fakultas sintetis.
 * Password dibaca dari SEED_DEV_PASSWORD di .env; tidak ada password literal.
 */
return function (PDO $pdo): void {
    if (strtolower((string) (getenv('APP_ENV') ?: 'local')) === 'production') {
        throw new RuntimeException('Seeder dev tidak boleh dijalankan di environment produksi.');
    }

    $password = (string) (getenv('SEED_DEV_PASSWORD') ?: '');
    if ($password === '') {
        fwrite(STDOUT, "  [skip] dev/0003_users_dev: set SEED_DEV_PASSWORD di .env untuk membuat akun uji.\n");
        return;
    }

    $findFac = $pdo->prepare('SELECT id FROM faculties WHERE code = :code');
    $findFac->execute(['code' => 'FILKOM']);
    $filkomId = $findFac->fetchColumn();
    if ($filkomId === false) {
        throw new RuntimeException('Fakultas FILKOM belum di-seed.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $find = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, faculty_id, is_active)
         VALUES (:name, :email, :password_hash, :role, :faculty_id, 1)'
    );
    $update = $pdo->prepare(
        'UPDATE users
         SET name = :name, password_hash = :password_hash, role = :role, faculty_id = :faculty_id, is_active = 1
         WHERE id = :id'
    );

    $users = [
        ['Operator Akademik Uji', 'operator.uji@jadstar.local', 'academic_operator', null],
        ['Pengelola FILKOM Uji', 'filkom.uji@jadstar.local', 'faculty_manager', (int) $filkomId],
    ];

    foreach ($users as [$name, $email, $role, $facultyId]) {
        $find->execute(['email' => $email]);
        $id = $find->fetchColumn();

        if ($id === false) {
            $insert->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => $role,
                'faculty_id' => $facultyId,
            ]);
        } else {
            $update->execute([
                'name' => $name,
                'password_hash' => $passwordHash,
                'role' => $role,
                'faculty_id' => $facultyId,
                'id' => (int) $id,
            ]);
        }
    }
};
