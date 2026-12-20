<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200 text-center">
                <div class="flex items-center">
                    <h2 class="text-2xl font-semibold">Edit Question</h2>
                    <div class="ml-auto">
                        <a href="{{ route('questions.index') }}" class="inline-block px-3 py-2 border border-gray-400 text-gray-700 rounded hover:bg-gray-100">Back to Forum</a>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <form action="{{ route('questions.update', $question->id) }}" method="post">
                    {{ method_field('PUT') }}
                    @include('questions._form', ["buttonText" => "Post Question"])
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
