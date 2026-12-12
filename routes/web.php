<?php

use App\Http\Controllers\AdaptationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FunController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');

Route::post('/habits', [HabitController::class, 'store'])->name('habits.store');
Route::post('/habits/{habit}/toggle', [HabitController::class, 'toggle'])->whereNumber('habit')->name('habits.toggle');
Route::delete('/habits/{habit}', [HabitController::class, 'destroy'])->whereNumber('habit')->name('habits.destroy');

Route::post('/tarot', [FunController::class, 'draw'])->name('tarot.draw');
Route::post('/dice', [FunController::class, 'roll'])->name('dice.roll');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::post('/news/refresh', [NewsController::class, 'refresh'])->name('news.refresh');
Route::post('/news/{item}/feedback', [NewsController::class, 'feedback'])->whereNumber('item')->name('news.feedback');
Route::post('/adaptation/reset', [AdaptationController::class, 'reset'])->name('adaptation.reset');
