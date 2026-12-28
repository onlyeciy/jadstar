<?php

declare(strict_types=1);

/**
 * Slot Waktu resmi Universitas Klabat (Senin–Jumat) untuk durasi 60, 90, 120, dan 150 menit.
 * Setiap slot menyertakan jeda persiapan & absensi 10 menit di awal jam kelas.
 */
return function (PDO $pdo): void {
    $find = $pdo->prepare(
        'SELECT id FROM timeslots
         WHERE day_of_week = :day_of_week
           AND start_time = :start_time
           AND duration_minutes = :duration_minutes'
    );
    $insert = $pdo->prepare(
        'INSERT INTO timeslots (code, day_of_week, start_time, end_time, prep_minutes, duration_minutes, is_active)
         VALUES (:code, :day_of_week, :start_time, :end_time, :prep_minutes, :duration_minutes, 1)'
    );
    $update = $pdo->prepare(
        'UPDATE timeslots
         SET code = :code, end_time = :end_time, prep_minutes = :prep_minutes, is_active = 1
         WHERE id = :id'
    );

    $days = [
        1 => 'MON',
        2 => 'TUE',
        3 => 'WED',
        4 => 'THU',
        5 => 'FRI',
    ];

    $blocks = [
        60 => [
            ['07:00:00', '08:00:00'],
            ['08:00:00', '09:00:00'],
            ['09:00:00', '10:00:00'],
            ['10:00:00', '11:00:00'],
            ['11:00:00', '12:00:00'],
            ['13:00:00', '14:00:00'],
            ['14:00:00', '15:00:00'],
            ['15:00:00', '16:00:00'],
            ['16:00:00', '17:00:00'],
        ],
        90 => [
            ['07:00:00', '08:30:00'],
            ['08:30:00', '10:00:00'],
            ['10:00:00', '11:30:00'],
            ['13:00:00', '14:30:00'],
            ['14:30:00', '16:00:00'],
            ['16:00:00', '17:30:00'],
        ],
        120 => [
            ['07:00:00', '09:00:00'],
            ['09:00:00', '11:00:00'],
            ['10:00:00', '12:00:00'],
            ['13:00:00', '15:00:00'],
            ['15:00:00', '17:00:00'],
        ],
        150 => [
            ['07:00:00', '09:30:00'],
            ['09:30:00', '12:00:00'],
            ['13:00:00', '15:30:00'],
            ['15:00:00', '17:30:00'],
        ],
    ];

    foreach ($days as $dayOfWeek => $dayCode) {
        foreach ($blocks as $durationMinutes => $ranges) {
            foreach ($ranges as [$startTime, $endTime]) {
                $compactStart = str_replace(':', '', substr($startTime, 0, 5));
                $code = sprintf('%s-%s-%d', $dayCode, $compactStart, $durationMinutes);

                $find->execute([
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $startTime,
                    'duration_minutes' => $durationMinutes,
                ]);
                $id = $find->fetchColumn();

                if ($id === false) {
                    $insert->execute([
                        'code' => $code,
                        'day_of_week' => $dayOfWeek,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'prep_minutes' => 10,
                        'duration_minutes' => $durationMinutes,
                    ]);
                } else {
                    $update->execute([
                        'code' => $code,
                        'end_time' => $endTime,
                        'prep_minutes' => 10,
                        'id' => (int) $id,
                    ]);
                }
            }
        }
    }
};
