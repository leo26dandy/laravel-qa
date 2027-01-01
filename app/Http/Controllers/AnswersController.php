<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerRequest;
use App\Models\Answer;
use App\Models\Question;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AnswersController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Named, so answers do not use up the question limit.
        $this->middleware('throttle:10,1,answers')->only(['store', 'update', 'destroy']);
    }

    public function store(AnswerRequest $request, Question $question): RedirectResponse
    {
        $answer = $question->answers()->make($request->validated());
        $answer->user()->associate($request->user());
        $answer->save();

        // Best answer first, then oldest first, so the new one is on the last page.
        $lastPage = (int) ceil($question->answers()->count() / $answer->getPerPage());

        return redirect()->route('questions.show', [$question, 'page' => $lastPage])
            ->with('success', 'Your answer has been submitted');
    }

    public function edit(Answer $answer): View
    {
        $this->authorize('update', $answer);

        return view('answers.edit', compact('answer'));
    }

    // AnswerRequest checks that the user wrote this answer.
    public function update(AnswerRequest $request, Answer $answer): RedirectResponse
    {
        $answer->update($request->validated());

        return redirect()->route('questions.show', $answer->question_id)
            ->with('success', 'Your answer has been updated!');
    }

    public function destroy(Answer $answer): RedirectResponse
    {
        $this->authorize('delete', $answer);
        $answer->delete();

        return redirect()->route('questions.show', $answer->question_id)
            ->with('success', 'Your answer has been deleted!');
    }
}
