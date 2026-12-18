<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDoctorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'doctor_name' => ['required', 'string', 'min:2', 'max:150'],
            'mobile_number' => ['required', 'digits:10'],
            'degree' => ['required', 'string', 'min:2', 'max:150'],
            'city' => ['required', 'string', 'min:2', 'max:120'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'doctor_name.required' => 'Please enter doctor name.',
            'mobile_number.required' => 'Please enter mobile number.',
            'mobile_number.digits' => 'Mobile number must be exactly 10 digits.',
            'degree.required' => 'Please enter degree.',
            'city.required' => 'Please enter city.',
        ];
    }
}
