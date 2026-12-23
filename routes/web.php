<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PersonaController;
use Illuminate\Support\Facades\Route;

// Halaman utama
Route::get('/', function () {
    return view('welcome');
});

// Dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Chat Routes
Route::middleware(['auth', 'verified'])->group(function () {

    // Menampilkan halaman AI Chat
    Route::get('/chat', [ChatController::class, 'index'])
        ->name('chat.index');

    // Membuat sesi chat baru
    Route::post('/chat/sessions', [ChatController::class, 'storeSession'])
        ->name('chat.sessions.store');

    // Mengambil riwayat pesan
    Route::get('/chat/sessions/{chatSession}/messages', [ChatController::class, 'getMessages'])
        ->name('chat.messages.index');

    // Menghapus sesi chat
    Route::delete('/chat/sessions/{chatSession}', [ChatController::class, 'destroySession'])
        ->name('chat.sessions.destroy');

    // Mengirim pesan ke AI
    Route::post('/chat/sessions/{chatSession}/messages', [ChatController::class, 'storeMessage'])
        ->name('chat.messages.store');
});

// Profile Routes
Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});


Route::get('/_php-runtime-check', function () {
    $before = [
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
    ];

    $timeChanged = ini_set('max_execution_time', '180');
    $memoryChanged = ini_set('memory_limit', '512M');

    return response()->json([
        'before' => $before,
        'after' => [
            'max_execution_time' => ini_get('max_execution_time'),
            'memory_limit' => ini_get('memory_limit'),
        ],
        'time_change_result' => $timeChanged,
        'memory_change_result' => $memoryChanged,
    ]);
});


// Persona Routes
Route::middleware(['auth', 'verified'])
    ->prefix('persona')
    ->name('persona.')
    ->group(function () {

        // Menampilkan daftar persona
        Route::get('/', [PersonaController::class, 'index'])
            ->name('index');

        // Form tambah persona
        Route::get('/create', [PersonaController::class, 'create'])
            ->name('create');

        // Menyimpan persona
        Route::post('/', [PersonaController::class, 'store'])
            ->name('store');

        // Form edit persona
        Route::get('/{persona}/edit', [PersonaController::class, 'edit'])
            ->name('edit');

        // Memperbarui persona
        Route::put('/{persona}', [PersonaController::class, 'update'])
            ->name('update');

        // Menghapus persona
        Route::delete('/{persona}', [PersonaController::class, 'destroy'])
            ->name('destroy');
    });

require __DIR__.'/auth.php';