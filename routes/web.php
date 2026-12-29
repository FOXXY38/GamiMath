<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Guru\AnalyticsController;
use App\Http\Controllers\Guru\DashboardController;
use App\Http\Controllers\Guru\TopicController;
use App\Http\Controllers\Murid\FreePracticeController;
use App\Http\Controllers\Murid\LearnController;
use App\Http\Controllers\Murid\ProfileController;
use App\Http\Controllers\Murid\QuizController;
use App\Http\Controllers\Murid\RewardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/log-masuk');

// Modul 01: Pengesahan dan Pengurusan Akses
Route::middleware('guest')->group(function () {
    Route::get('/log-masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::post('/log-masuk/demo/{role}', [AuthController::class, 'demoLogin'])->name('auth.demo');
});

Route::post('/log-keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Modul 02: Pengurusan Topik dan Aras DSKP
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/topik/pratonton', [TopicController::class, 'preview'])->name('topics.preview');
    Route::patch('/topik/{topic}/status', [TopicController::class, 'toggleStatus'])->name('topics.toggle');

    // Modul 06: Papan Pemuka Analitik
    Route::get('/analitik', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analitik/murid/{user}', [AnalyticsController::class, 'show'])->name('analytics.show');

    Route::resource('topik', TopicController::class)->except('show')->names('topics')->parameters(['topik' => 'topic']);
});

// Modul 03: Enjin Penjanaan Soalan Dinamik
Route::middleware(['auth', 'role:murid'])->name('murid.')->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('profile.complete')->group(function () {
        Route::get('/peta', [QuizController::class, 'home'])->name('home');
        Route::get('/pulau/{operation}', [QuizController::class, 'topics'])->name('topics');
        Route::post('/latihan/{topic}/mula', [QuizController::class, 'start'])->name('quiz.start');
        Route::get('/latihan', [QuizController::class, 'show'])->name('quiz.show');
        Route::post('/latihan/jawab', [QuizController::class, 'answer'])->block(5, 5)->name('quiz.answer');
        Route::get('/latihan/keputusan', [QuizController::class, 'result'])->name('quiz.result');

        // Modul 04 dan 05: Lencana dan Papan Pendahulu
        Route::get('/lencana', [RewardController::class, 'badges'])->name('badges');
        Route::get('/papan-pendahulu', [RewardController::class, 'leaderboard'])->name('leaderboard');

        // Belajar bentuk lazim: murid mengisi setiap langkah bersama Gami
        Route::get('/belajar/{operation}', [LearnController::class, 'show'])->name('learn.show');
        Route::get('/belajar/{operation}/soalan', [LearnController::class, 'question'])->name('learn.question');

        // Modul Latihan Bebas: tanpa had masa dan tanpa markah
        Route::get('/latihan-bebas', [FreePracticeController::class, 'menu'])->name('free.menu');
        Route::post('/latihan-bebas', [FreePracticeController::class, 'start'])->name('free.start');
        Route::get('/latihan-bebas/soalan', [FreePracticeController::class, 'show'])->name('free.show');
        Route::post('/latihan-bebas/jawab', [FreePracticeController::class, 'answer'])->block(5, 5)->name('free.answer');
    });
});
