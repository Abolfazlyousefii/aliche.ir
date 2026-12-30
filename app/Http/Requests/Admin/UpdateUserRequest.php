<?php

namespace App\Http\Requests\Admin;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    use ValidatesUnionReporterRole;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))) ?: null,
            'mobile' => PhoneNumber::normalize($this->input('mobile')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'username' => ['nullable', 'string', 'regex:/^[a-z][a-z0-9._-]{2,63}$/', Rule::unique('users', 'username')->ignore($userId)],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
            'mobile' => ['required_without:username', 'nullable', 'string', 'max:30', Rule::unique('users', 'mobile')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'exists:roles,id'],
            'union_id' => [Rule::requiredIf(fn () => $this->reporterRoleSelected()), 'nullable', 'integer', 'exists:unions,id'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام',
            'email' => 'ایمیل',
            'mobile' => 'شماره تماس',
            'password' => 'رمز عبور',
            'roles' => 'نقش‌ها',
            'union_id' => 'اتحادیه مرتبط',
            'is_active' => 'وضعیت',
        ];
    }
}
