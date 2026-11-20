<?php

namespace Tests\Feature;

use App\Models\{Brand, Category, Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPreviewRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Use an isolated in-memory database.');
        }
    }

    private function fixture(): array
    {
        Storage::fake('s3');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $brand = Brand::create(['name' => 'Photo test']);
        $category = Category::create(['name' => 'Watches']);
        $product = Product::create(['brand_id' => $brand->id, 'name' => 'Watch', 'kind' => 'watch', 'price' => 100000,
            'preview_photo' => 'products/preview.jpg', 'preview_bg_photo' => 'products/background.jpg',
            'images' => ['products/gallery.jpg']]);
        foreach (['products/preview.jpg', 'products/background.jpg', 'products/gallery.jpg'] as $path) {
            Storage::disk('s3')->put($path, 'photo');
        }
        return [$product, ['brand_id' => $brand->id, 'category_ids' => [$category->id], 'name' => 'Watch', 'price' => 100000]];
    }

    public function test_each_preview_can_be_removed_independently_without_deleting_gallery(): void
    {
        [$product, $payload] = $this->fixture();
        $this->put(route('products.update', $product), $payload + ['remove_preview_photo' => true])->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->preview_photo);
        $this->assertSame('products/background.jpg', $product->fresh()->preview_bg_photo);
        Storage::disk('s3')->assertMissing('products/preview.jpg');
        Storage::disk('s3')->assertExists('products/background.jpg');
        Storage::disk('s3')->assertExists('products/gallery.jpg');
        $this->put(route('products.update', $product), $payload + ['remove_preview_bg_photo' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->preview_bg_photo);
        Storage::disk('s3')->assertMissing('products/background.jpg');
        Storage::disk('s3')->assertExists('products/gallery.jpg');
    }

    public function test_empty_preview_fields_preserve_existing_photos_unless_explicitly_removed(): void
    {
        [$product, $payload] = $this->fixture();
        $this->put(route('products.update', $product), $payload + ['preview_photo' => null, 'preview_bg_photo' => '',
            'remove_preview_photo' => false, 'remove_preview_bg_photo' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('products/preview.jpg', $product->fresh()->preview_photo);
        $this->assertSame('products/background.jpg', $product->fresh()->preview_bg_photo);
        Storage::disk('s3')->assertExists('products/preview.jpg');
        Storage::disk('s3')->assertExists('products/background.jpg');
    }

    public function test_failed_validation_does_not_delete_photos_and_both_can_be_removed_on_retry(): void
    {
        [$product, $payload] = $this->fixture();
        $remove = ['remove_preview_photo' => true, 'remove_preview_bg_photo' => true];
        $this->put(route('products.update', $product), array_replace($payload, $remove, ['name' => '']))->assertSessionHasErrors('name');
        Storage::disk('s3')->assertExists('products/preview.jpg');
        Storage::disk('s3')->assertExists('products/background.jpg');
        $this->assertSame('products/preview.jpg', $product->fresh()->preview_photo);
        $this->put(route('products.update', $product), $payload + $remove)->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->preview_photo);
        $this->assertNull($product->fresh()->preview_bg_photo);
        Storage::disk('s3')->assertMissing('products/preview.jpg');
        Storage::disk('s3')->assertMissing('products/background.jpg');
    }

    public function test_removing_a_preview_preserves_the_same_file_used_by_gallery_or_other_preview(): void
    {
        [$product, $payload] = $this->fixture();
        $product->update(['preview_photo' => 'products/gallery.jpg', 'preview_bg_photo' => 'products/gallery.jpg']);
        $this->put(route('products.update', $product), $payload + ['remove_preview_photo' => true])->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->preview_photo);
        Storage::disk('s3')->assertExists('products/gallery.jpg');
        $this->put(route('products.update', $product), $payload + ['remove_preview_bg_photo' => true])->assertSessionHasNoErrors();
        Storage::disk('s3')->assertExists('products/gallery.jpg');
    }
}
