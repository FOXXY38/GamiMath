<?php

return [

    // E-mel guru yang diluluskan, dipisahkan dengan koma. Dibaca oleh GuruSeeder.
    'guru_emails' => array_values(array_filter(array_map(
        fn (string $email) => strtolower(trim($email)),
        explode(',', (string) env('GURU_EMAILS', ''))
    ))),

    // Hanya ID DELIMa murid (m-nombor@moe-dl.edu.my) boleh masuk sebagai murid.
    'murid_delima_only' => (bool) env('MURID_DELIMA_ONLY', true),

    // Log masuk demo tanpa Google. Hanya berfungsi apabila APP_ENV=local.
    'demo_login' => (bool) env('DEMO_LOGIN', false),

    'questions_per_session' => 10,

    // Setiap soalan keempat dijawab dengan memecahkan gelembung, bukan menaip.
    'bubble_every' => 4,

    'custom_questions_max' => 20,

    'xp' => [
        'per_correct' => 10,
        'perfect_per_question' => 2, // bonus apabila semua soalan betul
        'daily_goal' => 3, // sesi sehari untuk membuka bonus harian
        'daily_bonus' => 30,
    ],

    // Tahap 1 hingga 10: XP minimum dan haiwan laut yang dibuka.
    'levels' => [
        [0, '🥚', 'Telur'],
        [100, '🐣', 'Anak penyu'],
        [250, '🐢', 'Penyu'],
        [500, '🐠', 'Ikan'],
        [900, '🐙', 'Sotong kurita'],
        [1400, '🐬', 'Lumba-lumba'],
        [2000, '🦈', 'Jerung'],
        [2800, '🐳', 'Paus'],
        [3800, '🔱', 'Penjaga laut'],
        [5000, '👑', 'Raja laut'],
    ],

    // Nombor terbesar yang boleh muncul dalam soalan bagi setiap tahun.
    'year_ceiling' => [1 => 100, 2 => 1000, 3 => 10000],

    // Cadangan julat [min, maks] dalam borang topik. Guru boleh mengubahnya.
    'presets' => [
        'jumlah' => [ // tambah dan tolak
            1 => ['Mudah' => [1, 10], 'Sederhana' => [1, 50], 'Mencabar' => [1, 100]],
            2 => ['Mudah' => [10, 100], 'Sederhana' => [50, 500], 'Mencabar' => [100, 1000]],
            3 => ['Mudah' => [100, 1000], 'Sederhana' => [500, 5000], 'Mencabar' => [1000, 10000]],
        ],
        'sifir' => [ // darab dan bahagi
            1 => ['Mudah' => [1, 4], 'Sederhana' => [1, 5], 'Mencabar' => [1, 10]],
            2 => ['Mudah' => [1, 5], 'Sederhana' => [1, 10], 'Mencabar' => [2, 12]],
            3 => ['Mudah' => [1, 9], 'Sederhana' => [6, 9], 'Mencabar' => [2, 20]],
        ],
    ],

];
