<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200 text-center">
                <div class="flex items-center">
                    <h4 class="text-xl font-semibold">Forum Session</h4>
                    <div class="ml-auto">
                        <a href="{{ route('questions.create') }}" class="inline-block px-3 py-2 border border-gray-400 text-gray-700 rounded hover:bg-gray-100">Create the question</a>
                    </div>
                </div>
            </div>

            <div class="p-6">
                @foreach ($questions as $question)
                    <div>
                        <div class="flex items-center">
                            <h4 class="text-xl font-semibold">
                                <a href="{{ $question->url }}">{{ $question->title }}</a>
                            </h4>
                            <div class="ml-auto flex items-center gap-2">
                                @can('update', $question)
                                <a href="{{ route('questions.edit', $question->id) }}" class="inline-block px-2 py-1 text-sm border border-sky-500 text-sky-600 rounded hover:bg-sky-50">Edit</a>
                                @endcan
                                @can('delete', $question)
                                <form class="form-delete" action="{{ route('questions.destroy', $question->id) }}" method="post">
                                    @method('DELETE')
                                    @csrf
                                    <button type="submit" class="px-2 py-1 text-sm border border-red-500 text-red-600 rounded hover:bg-red-50" onclick="return confirm('Are you sure?')">Delete</button>
                                </form>
                                @endcan
                            </div>
                        </div>
                        <p class="text-lg my-2">
                            Asked {{ $question->user->name }}
                            at <small class="text-gray-500">{{ $question->created_date }}</small>
                            <span class="text-base text-gray-500">&middot; {{ $question->answers_count }} {{ Str::plural('answer', $question->answers_count) }}</span>
                        </p>
                        <p>
                            {{ Str::limit($question->body, 250) }}
                        </p>
                    </div>
                    <hr class="my-4">
                @endforeach
                <div class="mx-auto">
                    {{ $questions->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
