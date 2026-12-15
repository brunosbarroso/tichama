<?php

namespace App\Modules\Checklist\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChecklistAnexoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'arquivos' => ['required', 'array', 'min:1', 'max:10'],
            'arquivos.*' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,zip',
            ],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'arquivos' => 'arquivos',
            'arquivos.*' => 'arquivo',
        ];
    }
}
