<?php

use App\Livewire\Activities;
use App\Livewire\Dashboard;
use App\Livewire\Goals;
use App\Livewire\Home;
use App\Livewire\PracticeRoutine;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');

Route::get('goal/{goal}', Home::class)
    ->whereNumber('goal')
    ->name('home.goal');

Route::get('practice-routine/{routine?}', PracticeRoutine::class)
    ->whereNumber('routine')
    ->name('practice-routine');

Route::get('dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth'])->group(function () {
    Route::get('goals', Goals::class)
        ->name('goals.index');
    Route::get('activities', Activities::class)
        ->name('activities.index');
});
require __DIR__.'/auth.php';
