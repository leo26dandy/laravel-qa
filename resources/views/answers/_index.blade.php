<section class="bg-white shadow rounded-lg mt-6 p-6" aria-labelledby="answers-heading">
    <h3 id="answers-heading" class="text-xl font-semibold">
        {{ $question->answers_count }} {{ Str::plural('answer', $question->answers_count) }}
    </h3>

    @if ($question->answers_count === 0)
        <p class="mt-4 text-gray-500">No answers yet.</p>
    @endif

    @foreach ($answers as $answer)
        <article class="mt-4 pt-4 border-t border-gray-200">
            <div class="break-words">{!! nl2br(e($answer->body)) !!}</div>
            <p class="mt-2 text-gray-500">
                Answered by <strong>{{ $answer->user->name }}</strong>
                <small>{{ $answer->created_at->diffForHumans() }}</small>
            </p>
        </article>
    @endforeach

    <div class="mt-4">{{ $answers->links() }}</div>

    <div class="mt-6 pt-4 border-t border-gray-200">
        @auth
            <form action="{{ route('questions.answers.store', $question) }}" method="post">
                @csrf
                <label for="answer-body" class="block font-medium text-sm text-gray-700">Your answer</label>
                <textarea name="body" id="answer-body" rows="6" required
                    @error('body') aria-invalid="true" aria-describedby="answer-body-error" @enderror
                    class="mt-1 block w-full rounded-md shadow-sm {{ $errors->has('body') ? 'border-red-500' : 'border-gray-300' }}">{{ old('body') }}</textarea>
                @error('body')
                    <p id="answer-body-error" class="mt-1 text-sm text-red-600"><strong>{{ $message }}</strong></p>
                @enderror
                <button type="submit" class="mt-4 px-4 py-2 border border-indigo-500 text-indigo-600 rounded hover:bg-indigo-50">Post answer</button>
            </form>
        @else
            <p><a href="{{ route('login') }}" class="text-indigo-600 underline">Log in</a> to post an answer.</p>
        @endauth
    </div>
</section>
