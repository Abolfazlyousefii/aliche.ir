<?php

namespace Tests\Feature\Posts;

use App\Models\{GuildUnion, Media, Permission, Post, Role, User};
use Database\Seeders\UnionReporterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAdminPayloads;
use Tests\TestCase;

class UnionReporterWorkflowTest extends TestCase
{
    use BuildsAdminPayloads, RefreshDatabase;

    private function reporter(?GuildUnion $union = null): User
    {
        $this->seed(UnionReporterSeeder::class);
        $user = User::factory()->create(['is_active' => true, 'union_id' => $union?->id]);
        $user->roles()->attach(Role::where('name', 'union-reporter')->firstOrFail());
        $this->actingAs($user);
        return $user;
    }

    private function union(string $slug): GuildUnion
    {
        return GuildUnion::create(['name' => $slug, 'title' => $slug, 'slug' => $slug, 'is_active' => true]);
    }

    public function test_reporter_can_submit_only_for_own_union_and_cannot_publish(): void
    {
        $own = $this->union('own');
        $other = $this->union('other');
        $this->reporter($own);
        $this->post(route('admin.posts.store'), $this->postPayload(['status' => 'pending']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertSame($own->id, $post->union_id);
        $this->assertSame('pending', $post->status);
        $this->patch(route('admin.posts.publish', $post))->assertForbidden();
        $this->patch(route('admin.pending_approvals.publish', ['posts', $post->id]))->assertForbidden();
        $this->post(route('admin.posts.store'), $this->postPayload(['slug' => 'bad', 'status' => 'published']))->assertSessionHasErrors('status');
        $this->post(route('admin.posts.store'), $this->postPayload(['union_id' => $other->id]))->assertForbidden();
        $foreign = $this->publishedPost(['union_id' => $other->id, 'title' => 'FOREIGN-SECRET']);
        $this->get(route('admin.posts.index'))->assertOk()->assertDontSee('FOREIGN-SECRET');
        $this->get(route('admin.posts.show', $foreign))->assertForbidden();
        $this->put(route('admin.posts.update', $foreign), $this->postPayload())->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.posts.create'))->assertOk()
            ->assertDontSee(route('admin.categories.index', ['type' => 'news']), false)
            ->assertDontSee(route('admin.messages.inbox'), false);
    }

    public function test_unassigned_reporter_fails_closed(): void
    {
        $this->union('hidden-union');
        $this->publishedPost(['title' => 'HIDDEN-POST']);
        $this->reporter();
        $this->get(route('admin.posts.index'))->assertOk()->assertDontSee('HIDDEN-POST');
        $this->get(route('admin.posts.union_options'))->assertOk()->assertJsonCount(0, 'data');
        $this->post(route('admin.posts.store'), $this->postPayload())->assertForbidden();
    }

    public function test_reporter_media_is_private_to_the_uploader_and_foreign_ids_are_rejected(): void
    {
        $reporter = $this->reporter($this->union('media-union'));
        $foreign = Media::create(['file_name' => 'foreign.jpg', 'original_name' => 'FOREIGN-MEDIA', 'path' => 'foreign.jpg', 'mime_type' => 'image/jpeg', 'uploaded_by' => User::factory()->create()->id]);
        $own = Media::create(['file_name' => 'own.jpg', 'path' => 'own.jpg', 'mime_type' => 'image/jpeg', 'uploaded_by' => $reporter->id]);
        $this->getJson(route('admin.media.picker'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
        $this->get(route('admin.media.index'))->assertOk()->assertDontSee('FOREIGN-MEDIA');
        $this->post(route('admin.posts.store'), $this->postPayload(['featured_media_id' => $foreign->id]))->assertSessionHasErrors('featured_media_id');
        $this->post(route('admin.posts.store'), $this->postPayload(['gallery_media_ids' => [$foreign->id]]))->assertSessionHasErrors('gallery_media_ids.0');
        $this->delete(route('admin.media.destroy', $foreign))->assertForbidden();
    }

    public function test_published_edit_is_a_separate_revision_and_admin_publishes_into_original(): void
    {
        $union = $this->union('revision-union');
        $this->reporter($union);
        $original = $this->publishedPost(['union_id' => $union->id, 'title' => 'Original', 'body' => '<p>Old</p>']);
        $slug = $original->slug;
        $this->put(route('admin.posts.update', $original), $this->postPayload(['title' => 'Revision', 'slug' => $slug, 'status' => 'pending']))->assertSessionHasNoErrors();
        $this->assertSame('Original', $original->fresh()->title);
        $this->assertSame('published', $original->fresh()->status);
        $revision = Post::where('revision_of_id', $original->id)->firstOrFail();
        $this->assertSame('pending', $revision->status);
        $this->get(route('admin.posts.show', $revision))->assertOk()->assertSee(route('admin.posts.show', $original), false);
        $this->signInAsSuperAdmin();
        $this->get(route('admin.pending_approvals.index'))->assertOk()->assertSee('Revision');
        $this->patch(route('admin.pending_approvals.publish', ['posts', $revision->id]))->assertSessionHasNoErrors();
        $this->assertSame('Revision', $original->fresh()->title);
        $this->assertSame($slug, $original->fresh()->slug);
        $this->assertSame('archived', $revision->fresh()->status);
        $this->assertSame(1, Post::published()->count());
    }

    public function test_revision_cannot_overwrite_a_newer_admin_edit(): void
    {
        $union = $this->union('stale-union');
        $this->reporter($union);
        $original = $this->publishedPost(['union_id' => $union->id]);
        $this->put(route('admin.posts.update', $original), $this->postPayload(['status' => 'pending']))->assertSessionHasNoErrors();
        $revision = Post::where('revision_of_id', $original->id)->firstOrFail();
        $original->update(['title' => 'New admin edit']);
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.posts.publish', $revision))->assertSessionHasErrors('revision');
        $this->assertSame('New admin edit', $original->fresh()->title);
    }

    public function test_revision_gallery_removal_keeps_public_gallery_until_approval(): void
    {
        $union = $this->union('gallery-revision');
        $this->reporter($union);
        $original = $this->publishedPost(['union_id' => $union->id]);
        $image = $original->galleries()->create(['image' => 'existing.jpg', 'caption' => 'Original gallery', 'sort_order' => 1]);
        $this->put(route('admin.posts.update', $original), $this->postPayload(['status' => 'pending', 'delete_gallery' => [$image->id]]))->assertSessionHasNoErrors();
        $revision = Post::where('revision_of_id', $original->id)->firstOrFail();
        $this->assertSame(1, $original->galleries()->count());
        $this->assertSame(0, $revision->galleries()->count());
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.posts.publish', $revision))->assertSessionHasNoErrors();
        $this->assertSame(0, $original->galleries()->count());
    }

    public function test_admin_can_publish_revision_through_edit_form_without_creating_duplicate(): void
    {
        $union = $this->union('edit-publish');
        $this->reporter($union);
        $original = $this->publishedPost(['union_id' => $union->id]);
        $this->put(route('admin.posts.update', $original), $this->postPayload(['status' => 'pending']))->assertSessionHasNoErrors();
        $revision = Post::where('revision_of_id', $original->id)->firstOrFail();
        $this->signInAsSuperAdmin();
        $this->put(route('admin.posts.update', $revision), $this->postPayload(['status' => 'published', 'title' => 'Reviewed by admin', 'union_id' => $union->id]))->assertSessionHasNoErrors();
        $this->assertSame('Reviewed by admin', $original->fresh()->title);
        $this->assertSame('archived', $revision->fresh()->status);
        $this->assertSame(1, Post::published()->count());
    }

    public function test_reporter_draft_can_be_returned_for_correction_and_republished_by_admin(): void
    {
        $union = $this->union('review-cycle');
        $this->reporter($union);
        $this->post(route('admin.posts.store'), $this->postPayload(['status' => 'pending']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.posts.reject', $post), ['rejected_reason' => 'Please correct the title'])->assertSessionHasNoErrors();
        $this->reporter($union);
        $this->get(route('admin.posts.show', $post))->assertOk()->assertSee('Please correct the title');
        $this->put(route('admin.posts.update', $post), $this->postPayload(['status' => 'pending', 'title' => 'Corrected']))->assertSessionHasNoErrors();
        $this->signInAsSuperAdmin();
        $this->patch(route('admin.posts.publish', $post))->assertSessionHasNoErrors();
        $this->assertSame('published', $post->fresh()->status);
    }

    public function test_reporter_cannot_gain_publish_rights_from_accidentally_modified_role(): void
    {
        $user = $this->reporter($this->union('permissions'));
        $permission = Permission::firstOrCreate(['name' => 'posts.publish'], ['label' => 'Publish', 'group' => 'posts']);
        $user->roles()->first()->permissions()->attach($permission);
        $this->assertFalse($user->hasPermission('posts.publish'));
        $this->assertFalse($user->hasAnyPermission(['posts.publish', 'users.view']));
    }

    public function test_role_installation_preserves_later_permission_customization(): void
    {
        $user = $this->reporter($this->union('customized-role'));
        $role = $user->roles()->first();
        $role->permissions()->detach(Permission::where('name', 'media.upload')->value('id'));
        $this->seed(UnionReporterSeeder::class);
        $this->assertFalse($user->hasPermission('media.upload'));
    }

    public function test_admin_must_choose_union_and_a_single_reporter_role(): void
    {
        $this->seed(UnionReporterSeeder::class);
        $admin = $this->signInAsSuperAdmin();
        $role = Role::where('name', 'union-reporter')->firstOrFail();
        $payload = ['name' => 'Reporter', 'email' => 'reporter@example.test', 'mobile' => '09112223344', 'password' => 'Testing123!', 'password_confirmation' => 'Testing123!', 'roles' => [$role->id], 'is_active' => 1];
        $this->post(route('admin.users.store'), $payload)->assertSessionHasErrors('union_id');
        $payload['union_id'] = $this->union('assigned')->id;
        $this->post(route('admin.users.store'), $payload)->assertSessionHasNoErrors();
        $user = User::where('email', $payload['email'])->firstOrFail();
        $this->put(route('admin.users.update', $user), array_replace($payload, ['roles' => [$role->id, $admin->roles()->first()->id]]))->assertSessionHasErrors('roles');
        $this->actingAs($user);
        $user->update(['is_active' => false]);
        $this->get(route('admin.posts.index'))->assertForbidden();
    }
}
