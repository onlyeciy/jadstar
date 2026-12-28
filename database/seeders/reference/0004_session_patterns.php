<?php

declare(strict_types=1);

/**
 * Seeder referensi pola sesi pertemuan mingguan berdasarkan SKS (idempoten).
 * Dipakai untuk menentukan jumlah pertemuan dan durasi tiap sesi saat penjadwalan GA.
 */
return function (PDO $pdo): void {
    $find = $pdo->prepare('SELECT id FROM session_patterns WHERE code = :code');
    $insert = $pdo->prepare(
        'INSERT INTO session_patterns (code, label, credits, meetings_per_week, duration_minutes, is_active)
         VALUES (:code, :label, :credits, :meetings_per_week, :duration_minutes, 1)'
    );
    $update = $pdo->prepare(
        'UPDATE session_patterns
         SET label = :label, credits = :credits, meetings_per_week = :meetings_per_week,
             duration_minutes = :duration_minutes, is_active = 1
         WHERE id = :id'
    );

    $patterns = [
        ['1SKS_1x60', '1 SKS (1×1 jam)', 1, 1, 60],
        ['2SKS_1x120', '2 SKS (1×2 jam)', 2, 1, 120],
        ['2SKS_2x60', '2 SKS (2×1 jam)', 2, 2, 60],
        ['3SKS_1x120', '3 SKS (1×2 jam)', 3, 1, 120],
        ['3SKS_2x90', '3 SKS (2×1,5 jam)', 3, 2, 90],
        ['4SKS_2x120', '4 SKS (2×2 jam)', 4, 2, 120],
        ['5SKS_2x150', '5 SKS (2×2,5 jam)', 5, 2, 150],
        ['6SKS_3x120', '6 SKS (3×2 jam)', 6, 3, 120],
    ];

    foreach ($patterns as [$code, $label, $credits, $meetingsPerWeek, $durationMinutes]) {
        $find->execute(['code' => $code]);
        $id = $find->fetchColumn();

        if ($id === false) {
            $insert->execute([
                'code' => $code,
                'label' => $label,
                'credits' => $credits,
                'meetings_per_week' => $meetingsPerWeek,
                'duration_minutes' => $durationMinutes,
            ]);
        } else {
            $update->execute([
                'label' => $label,
                'credits' => $credits,
                'meetings_per_week' => $meetingsPerWeek,
                'duration_minutes' => $durationMinutes,
                'id' => (int) $id,
            ]);
        }
    }
};
