<?php

namespace App\Http\Controllers;

use App\Http\Requests\BestAnswerRequest;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;

class BestAnswerController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Same name as in AnswersController: all answer writes share one limit.
        $this->middleware('throttle:10,1,answers');
    }

    // BestAnswerRequest checks the question owner and that the answer belongs to the question.
    public function update(BestAnswerRequest $request, Question $question): RedirectResponse
    {
        $question->bestAnswer()->associate($request->integer('answer_id'))->save();

        return redirect()->route('questions.show', $question)->with('success', 'Best answer saved');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $this->authorize('update', $question);
        $question->bestAnswer()->dissociate()->save();

        return redirect()->route('questions.show', $question)->with('success', 'Best answer removed');
    }
}
