<?php

namespace App\Http\Controllers;

use App\Http\Requests\AskQuestionRequest;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class QuestionsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['index', 'show']);
        $this->middleware('throttle:10,1')->only(['store', 'update', 'destroy']);
    }

    public function index(): View
    {
        $questions = Question::with('user')->withCount('answers')->latest()->simplePaginate(5);

        return view('questions.index', compact('questions'));
    }

    public function create(): View
    {
        $question = new Question;

        return view('questions.create', compact('question'));
    }

    public function store(AskQuestionRequest $request): RedirectResponse
    {
        $request->user()->questions()->create($request->validated());

        return redirect()->route('questions.index')->with('success', 'Your question has been submitted');
    }

    public function show(Question $question): View
    {
        $question->loadCount('answers');
        $answers = $question->answers()->with('user')
            ->orderByRaw('id = ? desc', [$question->best_answer_id]) // best answer first
            ->oldest()->orderBy('id')->simplePaginate();

        return view('questions.show', compact('question', 'answers'));
    }

    public function edit(Question $question): View
    {
        $this->authorize('update', $question);

        return view('questions.edit', compact('question'));
    }

    public function update(AskQuestionRequest $request, Question $question): RedirectResponse
    {
        $this->authorize('update', $question);
        $question->update($request->validated());

        return redirect('/questions')->with('success', 'Your question has been updated!');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $this->authorize('delete', $question);
        $question->delete();

        return redirect('/questions')->with('success', 'Your question has been deleted!');
    }
}
