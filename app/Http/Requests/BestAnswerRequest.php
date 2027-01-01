<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BestAnswerRequest extends FormRequest
{
    // Runs before the rules, so a user without permission gets 403 even with bad input.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('question'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'answer_id' => [
                'bail', 'required', 'integer',
                Rule::exists('answers', 'id')->where('question_id', $this->route('question')->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['answer_id' => 'answer'];
    }
}
