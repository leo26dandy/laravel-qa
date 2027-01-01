<section class="bg-white shadow rounded-lg mt-6 p-6" aria-labelledby="answers-heading">
    <h3 id="answers-heading" class="text-xl font-semibold">
        {{ $question->answers_count }} {{ Str::plural('answer', $question->answers_count) }}
    </h3>

    @if ($question->answers_count === 0)
        <p class="mt-4 text-gray-500">No answers yet.</p>
    @endif

    @error('answer_id')
        <p role="alert" class="mt-4 text-sm text-red-600"><strong>{{ $message }}</strong></p>
    @enderror

    @foreach ($answers as $answer)
        <article class="mt-4 pt-4 border-t border-gray-200">
            @if ($answer->id === $question->best_answer_id)
                <p class="mb-2"><strong class="inline-block px-2 py-1 text-sm border border-green-600 text-green-700 rounded">Best answer</strong></p>
            @endif
            <div class="break-words">{!! nl2br(e($answer->body)) !!}</div>
            <p class="mt-2 text-gray-500">
                Answered by <strong>{{ $answer->user->name }}</strong>
                <small>{{ $answer->created_at->diffForHumans() }}</small>
            </p>
            @can('update', $answer)
                <div class="mt-2 flex items-center gap-2">
                    <a href="{{ route('answers.edit', $answer) }}" aria-label="Edit your answer" class="inline-block px-2 py-1 text-sm border border-sky-500 text-sky-600 rounded hover:bg-sky-50">Edit</a>
                    <form action="{{ route('answers.destroy', $answer) }}" method="post">
                        @method('DELETE')
                        @csrf
                        <button type="submit" aria-label="Delete your answer" class="px-2 py-1 text-sm border border-red-500 text-red-600 rounded hover:bg-red-50" onclick="return confirm('Are you sure?')">Delete</button>
                    </form>
                </div>
            @endcan
            @can('update', $question)
                <form action="{{ route('questions.best-answer.update', $question) }}" method="post" class="mt-2">
                    @csrf
                    @if ($answer->id === $question->best_answer_id)
                        @method('DELETE')
                        <button type="submit" class="px-2 py-1 text-sm border border-gray-400 text-gray-700 rounded hover:bg-gray-100">Remove best answer mark</button>
                    @else
                        @method('PUT')
                        <input type="hidden" name="answer_id" value="{{ $answer->id }}">
                        <button type="submit" class="px-2 py-1 text-sm border border-green-600 text-green-700 rounded hover:bg-green-50">Mark as best answer</button>
                    @endif
                </form>
            @endcan
        </article>
    @endforeach

    <div class="mt-4">{{ $answers->links() }}</div>

    <div class="mt-6 pt-4 border-t border-gray-200">
        @auth
            <form action="{{ route('questions.answers.store', $question) }}" method="post">
                @include('answers._field', ['body' => ''])
                <button type="submit" class="mt-4 px-4 py-2 border border-indigo-500 text-indigo-600 rounded hover:bg-indigo-50">Post answer</button>
            </form>
        @else
            <p><a href="{{ route('login') }}" class="text-indigo-600 underline">Log in</a> to post an answer.</p>
        @endauth
    </div>
</section>
