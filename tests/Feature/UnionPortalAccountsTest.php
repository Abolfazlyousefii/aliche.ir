<?php
namespace Tests\Feature;

use App\Models\{GuildUnion,Post,Role,User,UnionMember,UnionChangeRequest};
use App\Services\UnionChangeService;
use Database\Seeders\UnionPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAdminPayloads;
use Tests\TestCase;

class UnionPortalAccountsTest extends TestCase
{
    use RefreshDatabase, BuildsAdminPayloads;

    private function account(): User
    {
        $this->seed(UnionPortalSeeder::class);
        $union=GuildUnion::create(['title'=>'Own union','name'=>'Own union','slug'=>'own-union','is_active'=>true]);
        $user=User::factory()->create(['username'=>'mobile.gorgan','mobile'=>null,'password'=>'Testing@5829','union_id'=>$union->id,'is_active'=>true]);
        $user->roles()->attach(Role::where('name','union-portal')->firstOrFail());
        return $user;
    }

    public function test_username_login_and_legacy_mobile_login_work(): void
    {
        $user=$this->account();
        $this->post(route('login'),['mobile'=>'MOBILE.GORGAN','password'=>'Testing@5829'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));
        $legacy=User::factory()->create(['mobile'=>'09112224455','password'=>'LegacyPass123','is_active'=>true]);
        $this->post(route('login'),['mobile'=>'09112224455','password'=>'LegacyPass123'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($legacy);
    }

    public function test_wrong_password_and_deactivated_username_fail(): void
    {
        $user=$this->account();
        $this->post(route('login'),['mobile'=>$user->username,'password'=>'wrong'])->assertSessionHasErrors('mobile');
        $this->assertGuest();
        $user->update(['is_active'=>false]);
        $this->post(route('login'),['mobile'=>$user->username,'password'=>'Testing@5829'])->assertSessionHasErrors('mobile');
        $this->assertGuest();
    }

    public function test_portal_can_only_view_own_union_and_submit_changes_for_review(): void
    {
        $user=$this->account(); $this->actingAs($user);
        $own=$user->union;
        $foreign=GuildUnion::create(['title'=>'FOREIGN-UNION','name'=>'FOREIGN-UNION','slug'=>'foreign','is_active'=>true]);
        $this->get(route('admin.unions.index'))->assertOk()->assertDontSee('FOREIGN-UNION');
        $this->get(route('admin.unions.edit',$foreign))->assertForbidden();
        $this->get(route('admin.unions.edit',$own))->assertOk();
        $payload=$this->unionPayload(['title'=>'Proposed name','slug'=>$own->slug,'revision_baseline'=>app(UnionChangeService::class)->fingerprint($own)]);
        $this->put(route('admin.unions.update',$own),$payload)->assertSessionHasNoErrors();
        $this->assertSame('Own union',$own->fresh()->title);
        $proposal=UnionChangeRequest::firstOrFail();
        $this->get(route('admin.union_changes.show',$proposal))->assertOk();
        $this->patch(route('admin.union_changes.approve',$proposal))->assertForbidden();
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.union_changes.approve',$proposal))->assertSessionHasNoErrors();
        $this->assertSame('Proposed name',$own->fresh()->title);
    }

    public function test_member_creation_is_pending_until_admin_and_foreign_member_is_inaccessible(): void
    {
        $user=$this->account(); $this->actingAs($user);
        $payload=['union_id'=>$user->union_id,'full_name'=>'Proposed member','status'=>'active','is_active'=>1];
        $this->post(route('admin.union_members.store'),$payload)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('union_members',['full_name'=>'Proposed member']);
        $proposal=UnionChangeRequest::firstOrFail();
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.union_changes.approve',$proposal))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('union_members',['full_name'=>'Proposed member','union_id'=>$user->union_id]);
        $other=GuildUnion::create(['name'=>'other','title'=>'other','slug'=>'other']);
        $member=UnionMember::create(['union_id'=>$other->id,'full_name'=>'Secret','status'=>'active','is_active'=>true]);
        $this->actingAs($user);
        $this->get(route('admin.union_members.edit',$member))->assertForbidden();
        $this->post(route('admin.union_members.store'),array_replace($payload,['union_id'=>$other->id]))->assertForbidden();
    }

    public function test_news_requires_review_and_other_modules_are_blocked(): void
    {
        $user=$this->account(); $this->actingAs($user);
        $this->post(route('admin.posts.store'),$this->postPayload(['status'=>'pending']))->assertSessionHasNoErrors();
        $post=Post::firstOrFail();
        $this->assertSame($user->union_id,$post->union_id);
        $this->patch(route('admin.posts.publish',$post))->assertForbidden();
        $this->post(route('admin.posts.store'),$this->postPayload(['slug'=>'bypass','status'=>'published']))->assertSessionHasErrors('status');
        foreach (['admin.users.index','admin.announcements.index','admin.galleries.index','admin.videos.index','admin.roles.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->delete(route('admin.unions.destroy',$user->union))->assertForbidden();
    }

    public function test_portal_published_news_edits_are_separate_pending_revisions(): void
    {
        $user=$this->account(); $this->actingAs($user);
        $original=$this->publishedPost(['union_id'=>$user->union_id,'title'=>'Public original']);
        $this->put(route('admin.posts.update',$original),$this->postPayload(['title'=>'Proposed edit','slug'=>$original->slug,'status'=>'pending']))->assertSessionHasNoErrors();
        $this->assertSame('Public original',$original->fresh()->title);
        $revision=Post::where('revision_of_id',$original->id)->firstOrFail();
        $this->assertSame('pending',$revision->status);
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.posts.publish',$revision))->assertSessionHasNoErrors();
        $this->assertSame('Proposed edit',$original->fresh()->title);
    }

    public function test_foreign_media_and_extra_permissions_cannot_expand_portal_access(): void
    {
        $user=$this->account(); $this->actingAs($user);
        $foreign=\App\Models\Media::create(['file_name'=>'secret.jpg','original_name'=>'FOREIGN-IMAGE','path'=>'secret.jpg','mime_type'=>'image/jpeg','uploaded_by'=>User::factory()->create()->id]);
        $this->get(route('admin.unions.edit',$user->union))->assertDontSee('FOREIGN-IMAGE');
        $this->post(route('admin.union_members.store'),['union_id'=>$user->union_id,'full_name'=>'Blocked','status'=>'active','is_active'=>1,'image_media_id'=>$foreign->id])->assertForbidden();
        $permission=\App\Models\Permission::firstOrCreate(['name'=>'posts.publish'],['label'=>'publish','group'=>'posts']);
        $user->roles()->first()->permissions()->attach($permission);
        $this->assertFalse($user->hasPermission('posts.publish'));
        $user->update(['union_id'=>null]);
        $this->get(route('admin.posts.index'))->assertForbidden();
    }

    public function test_admin_can_manage_username_accounts_without_a_mobile_number(): void
    {
        $existing=$this->account(); $this->signInAsSuperAdmin();
        $payload=['name'=>'Union representative','email'=>'new-union@accounts.invalid','username'=>'NEW.UNION','mobile'=>'','password'=>'AnotherPass@249','password_confirmation'=>'AnotherPass@249','roles'=>[Role::where('name','union-portal')->value('id')],'union_id'=>$existing->union_id,'is_active'=>1];
        $this->post(route('admin.users.store'),$payload)->assertSessionHasNoErrors();
        $new=User::where('username','new.union')->firstOrFail();
        $this->assertNull($new->mobile);
        $this->assertTrue($new->hasRole('union-portal'));
        $this->post(route('admin.users.store'),array_replace($payload,['email'=>'duplicate@accounts.invalid']))->assertSessionHasErrors('username');
        $this->post(route('admin.users.store'),array_replace($payload,['username'=>'no.union','email'=>'unassigned@accounts.invalid','union_id'=>null]))->assertSessionHasErrors('union_id');
        $payload['username']='renamed.union'; $payload['password']=''; $payload['password_confirmation']='';
        $hash=$new->password;
        $this->put(route('admin.users.update',$new),$payload)->assertSessionHasNoErrors();
        $this->assertSame('renamed.union',$new->fresh()->username);
        $this->assertSame($hash,$new->fresh()->password);
    }

    public function test_member_edits_and_foreign_requests_are_protected_until_review(): void
    {
        $user=$this->account(); $this->actingAs($user);
        $member=UnionMember::create(['union_id'=>$user->union_id,'full_name'=>'Existing public member','status'=>'active','is_active'=>true]);
        $payload=['union_id'=>$user->union_id,'full_name'=>'Proposed member edit','status'=>'active','is_active'=>1,'revision_baseline'=>app(UnionChangeService::class)->fingerprint($member)];
        $this->put(route('admin.union_members.update',$member),$payload)->assertSessionHasNoErrors();
        $this->assertSame('Existing public member',$member->fresh()->full_name);
        $proposal=UnionChangeRequest::firstOrFail();
        $this->patch(route('admin.union_changes.approve',$proposal))->assertForbidden();
        $this->delete(route('admin.union_members.destroy',$member))->assertForbidden();
        $other=User::factory()->create(['union_id'=>GuildUnion::create(['name'=>'other','title'=>'other','slug'=>'other'])->id,'is_active'=>true]);
        $other->roles()->attach(Role::where('name','union-portal')->value('id'));
        $this->actingAs($other);
        $this->get(route('admin.union_changes.show',$proposal))->assertForbidden();
        $this->get(route('admin.union_members.index'))->assertDontSee('Existing public member');
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.union_changes.approve',$proposal))->assertSessionHasNoErrors();
        $this->assertSame('Proposed member edit',$member->fresh()->full_name);
    }
}
