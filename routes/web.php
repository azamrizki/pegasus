<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Dashboard')->name('home');
Route::inertia('/demo', 'Demo')->name('demo');
Route::inertia('/components', 'components/Index')->name('components');
Route::inertia('/auth/login', 'auth/Login')->name('login');
Route::inertia('/welcome', 'Welcome')->name('welcome');
