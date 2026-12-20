<?php

use App\Http\Controllers\QuestionsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/questions');
Route::resource('questions', QuestionsController::class);

require __DIR__.'/auth.php';
