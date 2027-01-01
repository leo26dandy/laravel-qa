<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center">
                <h2 class="text-2xl font-semibold">Edit Answer</h2>
                <a href="{{ route('questions.show', $answer->question_id) }}" class="ml-auto inline-block px-3 py-2 border border-gray-400 text-gray-700 rounded hover:bg-gray-100">Back to Question</a>
            </div>

            <form action="{{ route('answers.update', $answer) }}" method="post" class="p-6">
                @method('PUT')
                @include('answers._field', ['body' => $answer->body])
                <button type="submit" class="mt-4 px-4 py-2 border border-indigo-500 text-indigo-600 rounded hover:bg-indigo-50">Save answer</button>
            </form>
        </div>
    </div>
</x-app-layout>
