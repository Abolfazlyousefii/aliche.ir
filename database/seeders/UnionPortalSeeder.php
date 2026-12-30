<?php
namespace Database\Seeders;
use App\Models\{Permission,Role};
use App\Support\ContentUnionAccess;
use Illuminate\Database\Seeder;
class UnionPortalSeeder extends Seeder {
    public function run(): void {
        $ids=[];
        foreach (ContentUnionAccess::PORTAL_PERMISSIONS as $name) {
            $ids[]=Permission::firstOrCreate(['name'=>$name], ['label'=>$name, 'group'=>explode('.', $name)[0]])->id;
        }
        $role=Role::firstOrCreate(['name'=>'union-portal'], ['label'=>'نماینده اتحادیه', 'description'=>'اخبار، مشخصات و اعضای اتحادیه خود؛ اعمال تغییرات فقط با تأیید مدیر']);
        $role->permissions()->sync($ids);
    }
}
