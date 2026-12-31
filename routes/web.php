<?php

use App\Http\Controllers\AnswersController;
use App\Http\Controllers\QuestionsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/questions');
Route::resource('questions', QuestionsController::class);
Route::resource('questions.answers', AnswersController::class)->shallow()->only(['store', 'edit', 'update', 'destroy']);

require __DIR__.'/auth.php';
