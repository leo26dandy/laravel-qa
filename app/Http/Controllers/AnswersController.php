<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerRequest;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;

class AnswersController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Named, so answers do not use up the question limit.
        $this->middleware('throttle:10,1,answers')->only(['store']);
    }

    public function store(AnswerRequest $request, Question $question): RedirectResponse
    {
        $answer = $question->answers()->make($request->validated());
        $answer->user()->associate($request->user());
        $answer->save();

        // Answers are listed oldest first, so the new one is on the last page.
        $lastPage = (int) ceil($question->answers()->count() / $answer->getPerPage());

        return redirect()->route('questions.show', [$question, 'page' => $lastPage])
            ->with('success', 'Your answer has been submitted');
    }
}
