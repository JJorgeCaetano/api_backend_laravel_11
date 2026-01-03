<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // No authentication, so always true
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('user'); // Assuming your route parameter is 'user'

        return [
            'name' => 'sometimes|string|max:255', 'regex:/^[A-Z0-9\s]+$/', 
            // Allows uppercase letters, numbers, and spaces
            'email' => [ 'sometimes','string',
                    'email','max:255',
                  
                Rule::unique('users')->ignore($userId),
              
            ],
            'password' => 'sometimes|string|min:8',
            'status' => 'boolean', 
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.string' => 'O campo nome deve ser uma string.',
            'name.max' => 'O campo nome não pode ter mais que :max caracteres.',
            'email.string' => 'O campo email deve ser uma string.',
            'email.email' => 'O campo email deve ser um endereço de email válido.',
            'email.max' => 'O campo email não pode ter mais que :max caracteres.',
            'email.unique' => 'Este email já está em uso por outro usuário.',
            'password.string' => 'O campo senha deve ser uma string.',
            'password.min' => 'A senha deve ter pelo menos :min caracteres.',
        ];
    }
}