<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Validation\Validator;

trait ValidatesUnionReporterRole
{
    protected function reporterRoleSelected(): bool
    {
        return Role::whereIn('id', (array) $this->input('roles', []))->whereIn('name', ['union-reporter', 'union-portal'])->exists();
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $roles = (array) $this->input('roles', []);
            if ($this->reporterRoleSelected() && count(array_unique($roles)) !== 1) {
                $validator->errors()->add('roles', 'نقش خبرنگار اتحادیه باید به‌تنهایی انتخاب شود.');
            }
        }];
    }
}
