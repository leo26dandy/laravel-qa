<?php

use App\Http\Controllers\QuestionsController;


Route::redirect('/', '/questions');

Auth::routes();

Route::resource('questions', QuestionsController::class);
