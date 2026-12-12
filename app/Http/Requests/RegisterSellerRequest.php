<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\Identity\Inn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class RegisterSellerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'legal_form' => ['required', 'in:ip,ooo,self_employed,other'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'inn' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (Inn::tryFromString((string) $value) === null) {
                    $fail('Проверьте ИНН: 10 или 12 цифр и корректная контрольная сумма.');
                }
            }],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }
}
