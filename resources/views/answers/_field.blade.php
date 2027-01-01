@csrf
<label for="answer-body" class="block font-medium text-sm text-gray-700">Your answer</label>
<textarea name="body" id="answer-body" rows="6" required
    @error('body') aria-invalid="true" aria-describedby="answer-body-error" @enderror
    class="mt-1 block w-full rounded-md shadow-sm {{ $errors->has('body') ? 'border-red-500' : 'border-gray-300' }}">{{ is_string(old('body')) ? old('body') : $body }}</textarea>
@error('body')
    <p id="answer-body-error" class="mt-1 text-sm text-red-600"><strong>{{ $message }}</strong></p>
@enderror
