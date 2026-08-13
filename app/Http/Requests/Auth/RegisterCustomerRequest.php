<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * RegisterCustomerRequest — تسجيل عميل.
 * role لا يُقبل هنا أبدًا — الدور يُضبط 'customer' خادميًا في الـController.
 */
class RegisterCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // تسجيل عام (ضيوف)
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists.',
            'password.min' => 'Password must be at least 8 characters.',
        ];
    }
}
