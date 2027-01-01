@csrf
<div class="mb-4">
    <label for="question-title" class="block font-medium text-sm text-gray-700">Title</label>
    <input type="text" name="title" id="question-title" value="{{ is_array(old('title')) ? $question->title : old('title', $question->title) }}" class="mt-1 block w-full rounded-md shadow-sm {{ $errors->has('title') ? 'border-red-500' : 'border-gray-300' }}" placeholder="Typing down the title here.">
    @if ($errors->has('title'))
        <div class="mt-1 text-sm text-red-600">
            <strong>{{ $errors->first('title') }}</strong>
        </div>
    @endif
</div>
<div class="mb-4">
    <label for="question-body" class="block font-medium text-sm text-gray-700">Question</label>
    <textarea name="body" id="question-body" cols="30" rows="10" placeholder="Typing down your question here." class="mt-1 block w-full rounded-md shadow-sm {{ $errors->has('body') ? 'border-red-500' : 'border-gray-300' }}">{{ is_array(old('body')) ? $question->body : old('body', $question->body) }}</textarea>
    @if ($errors->has('body'))
        <div class="mt-1 text-sm text-red-600">
            <strong>{{ $errors->first('body') }}</strong>
        </div>
    @endif
</div>
<div class="mb-4">
    <button type="submit" class="px-4 py-2 border border-indigo-500 text-indigo-600 rounded hover:bg-indigo-50">{{ $buttonText }}</button>
</div>
