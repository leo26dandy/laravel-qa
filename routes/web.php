<?php

use App\Http\Controllers\AnswersController;
use App\Http\Controllers\BestAnswerController;
use App\Http\Controllers\QuestionsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/questions');
Route::resource('questions', QuestionsController::class);
Route::resource('questions.answers', AnswersController::class)->shallow()->only(['store', 'edit', 'update', 'destroy']);
Route::put('questions/{question}/best-answer', [BestAnswerController::class, 'update'])->name('questions.best-answer.update');
Route::delete('questions/{question}/best-answer', [BestAnswerController::class, 'destroy'])->name('questions.best-answer.destroy');

require __DIR__.'/auth.php';
