<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ElectronicService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneCategoryValidationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(int $categoryId): array
    {
        return ['title' => 'خدمت آزمون', 'slug' => 'phase-one-service', 'link_type' => 'none',
            'target' => '_self', 'category_id' => $categoryId, 'status' => 'draft',
            'is_active' => '1', 'sort_order' => 0];
    }

    public function test_service_rejects_a_video_category_when_created(): void
    {
        $this->signInAsSuperAdmin();
        $category = Category::create(['title' => 'ویدیو', 'slug' => 'video-test', 'type' => 'video', 'is_active' => true]);
        $this->post(route('admin.electronic_services.store'), $this->payload($category->id))
            ->assertSessionHasErrors('category_id');
        $this->assertDatabaseMissing('electronic_services', ['slug' => 'phase-one-service']);
    }

    public function test_service_rejects_a_video_category_when_updated_and_preserves_existing_category(): void
    {
        $this->signInAsSuperAdmin();
        $valid = Category::create(['title' => 'خدمات', 'slug' => 'service-test', 'type' => 'service', 'is_active' => true]);
        $video = Category::create(['title' => 'ویدیو', 'slug' => 'video-test', 'type' => 'video', 'is_active' => true]);
        $service = ElectronicService::create($this->payload($valid->id));
        $this->put(route('admin.electronic_services.update', $service), $this->payload($video->id))
            ->assertSessionHasErrors('category_id');
        $this->assertSame($valid->id, $service->fresh()->category_id);
    }

    public function test_service_accepts_a_service_category(): void
    {
        $this->signInAsSuperAdmin();
        $category = Category::create(['title' => 'خدمات', 'slug' => 'service-test', 'type' => 'service', 'is_active' => true]);
        $this->post(route('admin.electronic_services.store'), $this->payload($category->id))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('electronic_services', ['slug' => 'phase-one-service', 'category_id' => $category->id]);
    }
}
