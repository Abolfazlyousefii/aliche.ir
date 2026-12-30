<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class UnionReporterSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard.view' => 'مشاهده داشبورد',
            'posts.view' => 'مشاهده اخبار',
            'posts.create' => 'ثبت خبر',
            'posts.edit' => 'ویرایش خبر و ارسال اصلاحیه',
            'media.view' => 'مشاهده تصاویر خود',
            'media.upload' => 'بارگذاری تصویر',
        ];
        $ids = collect($permissions)->map(function ($label, $name) {
            return Permission::firstOrCreate(['name' => $name], [
                'label' => $label, 'group' => explode('.', $name)[0],
                'description' => $label,
            ])->id;
        });
        $role = Role::firstOrCreate(['name' => 'union-reporter'], [
            'label' => 'خبرنگار اتحادیه',
            'description' => 'ثبت اخبار اتحادیه مرتبط و ارسال برای تأیید مدیر؛ بدون اجازه انتشار',
        ]);
        // Re-running installation must preserve permissions customized in the panel.
        if ($role->wasRecentlyCreated) {
            $role->permissions()->sync($ids->all());
        }
    }
}
