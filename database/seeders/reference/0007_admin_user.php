<?php

declare(strict_types=1);

/**
 * Seeder akun Admin awal.
 * Email & password wajib berasal dari environment (.env / getenv()); tidak ada password literal.
 */
return function (PDO $pdo): void {
    $email = trim((string) (getenv('SEED_ADMIN_EMAIL') ?: ''));
    $password = (string) (getenv('SEED_ADMIN_PASSWORD') ?: '');
    $name = trim((string) (getenv('SEED_ADMIN_NAME') ?: 'Administrator JADSTAR'));

    if ($email === '' || $password === '') {
        fwrite(STDOUT, "  [skip] 0007_admin_user: set SEED_ADMIN_EMAIL & SEED_ADMIN_PASSWORD di .env untuk membuat akun Admin.\n");
        return;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $find = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $find->execute(['email' => $email]);
    $id = $find->fetchColumn();

    if ($id === false) {
        $insert = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, faculty_id, is_active)
             VALUES (:name, :email, :password_hash, :role, NULL, 1)'
        );
        $insert->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => 'admin',
        ]);
    } else {
        $update = $pdo->prepare(
            'UPDATE users
             SET name = :name, password_hash = :password_hash, role = :role, faculty_id = NULL, is_active = 1
             WHERE id = :id'
        );
        $update->execute([
            'name' => $name,
            'password_hash' => $passwordHash,
            'role' => 'admin',
            'id' => (int) $id,
        ]);
    }
};
