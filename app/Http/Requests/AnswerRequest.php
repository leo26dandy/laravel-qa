<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnswerRequest extends FormRequest
{
    // Runs before the rules, so a user without permission gets 403 even with bad input.
    public function authorize(): bool
    {
        $answer = $this->route('answer');

        return $answer === null || $this->user()->can('update', $answer);
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'body' => 'required|string|max:10000',
        ];
    }
}
