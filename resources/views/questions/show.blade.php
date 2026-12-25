<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center">
                    <h2 class="text-2xl font-semibold">{{ $question->title }}</h2>
                    <div class="ml-auto">
                        <a href="{{ route('questions.index') }}" class="inline-block px-3 py-2 border border-gray-400 text-gray-700 rounded hover:bg-gray-100">Back to Forum</a>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <p class="text-gray-500">
                    Asked by <strong>{{ $question->user->name }}</strong>
                    <small>{{ $question->created_date }}</small>
                </p>

                <hr class="my-4">

                <div class="question-body">
                    {!! nl2br(e($question->body)) !!}
                </div>

            </div>
        </div>

        @include('answers._index')
    </div>
</x-app-layout>
