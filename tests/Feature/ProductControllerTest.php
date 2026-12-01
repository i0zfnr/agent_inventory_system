<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_a_product_with_an_image(): void
    {
        Storage::fake('public');
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->post(route('products.store'), [
                'sku' => 'LADYXARA-001',
                'name' => 'Titanium Ladyxara',
                'category' => 'Health supplement',
                'description' => 'Product description.',
                'price' => '0.00',
                'stock' => 20,
                'status' => 'active',
                'image' => UploadedFile::fake()->create('titanium.png', 100, 'image/png'),
            ])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'sku' => 'LADYXARA-001',
            'name' => 'Titanium Ladyxara',
            'price' => 0,
        ]);

        $imagePath = (string) DB::table('products')->where('sku', 'LADYXARA-001')->value('image_path');
        Storage::disk('public')->assertExists($imagePath);
    }

    public function test_product_image_is_required_when_creating_a_product(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'sku' => 'LADYXARA-001',
                'name' => 'Titanium Ladyxara',
                'price' => '0.00',
                'stock' => 20,
                'status' => 'active',
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors(['image']);
    }

    public function test_admin_and_staff_product_and_inventory_pages_use_the_shared_details_modal(): void
    {
        $productId = DB::table('products')->insertGetId([
            'sku' => 'DETAILS-001',
            'name' => 'Product with details',
            'category' => 'Wellness',
            'description' => "Volume: 400ml\nMain ingredients: Fruit extract",
            'price' => 25,
            'stock' => 8,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['admin', 'staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('products.index'))
                ->assertOk()
                ->assertSee('id="aisProductDetailsModal"', false)
                ->assertSee('data-product-details-card', false)
                ->assertSee('data-product-details-trigger', false)
                ->assertSee('Product with details')
                ->assertSee('class="product-sku"', false)
                ->assertSee('aria-label="Delete Product with details"', false)
                ->assertSee('name="_method" value="DELETE"', false)
                ->assertDontSee('class="product-description"', false)
                ->assertSee('data-product-enter-edit', false)
                ->assertSee('data-product-edit-mode', false)
                ->assertSee('data-product-edit-image', false)
                ->assertSee('data-product-crop-dialog', false)
                ->assertSee('data-product-crop-save', false)
                ->assertSee('name="_method" value="PUT"', false)
                ->assertDontSee('data-product-cart-form', false);

            $this->get(route('inventory'))
                ->assertOk()
                ->assertSee('id="aisProductDetailsModal"', false)
                ->assertSee('data-product-details-trigger', false)
                ->assertSee('Inventory &amp; Stock', false);
        }

        $this->assertDatabaseHas('products', ['id' => $productId, 'sku' => 'DETAILS-001']);
    }

    public function test_admin_and_staff_product_card_delete_actions_still_work(): void
    {
        foreach (['admin', 'staff'] as $role) {
            $productId = DB::table('products')->insertGetId([
                'sku' => 'DELETE-'.strtoupper($role),
                'name' => 'Disposable test product',
                'category' => 'Wellness',
                'description' => null,
                'price' => 12.50,
                'stock' => 1,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->from(route('products.index'))
                ->delete(route('products.destroy', $productId))
                ->assertRedirect(route('products.index'));

            $this->assertDatabaseMissing('products', ['id' => $productId]);
        }
    }

    public function test_admin_and_staff_can_update_products_through_the_json_modal_response(): void
    {
        $productId = DB::table('products')->insertGetId([
            'sku' => 'INLINE-OLD', 'name' => 'Inline Product', 'category' => 'Wellness',
            'description' => 'Original description', 'price' => 12.50, 'stock' => 7,
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach (['admin', 'staff'] as $index => $role) {
            $user = User::factory()->create(['role' => $role]);
            $sku = 'INLINE-'.strtoupper($role);
            $name = ucfirst($role).' Updated Product';

            $this->actingAs($user)->putJson(route('products.update', $productId), [
                'sku' => $sku,
                'name' => $name,
                'category' => 'Updated category',
                'description' => "Updated full description\nwith preserved lines.",
                'price' => 25.75 + $index,
                'stock' => 11 + $index,
                'status' => $index === 0 ? 'inactive' : 'active',
            ])->assertOk()
                ->assertJsonPath('product.id', $productId)
                ->assertJsonPath('product.sku', $sku)
                ->assertJsonPath('product.name', $name)
                ->assertJsonPath('product.stock', 11 + $index);

            $this->assertDatabaseHas('products', [
                'id' => $productId,
                'sku' => $sku,
                'name' => $name,
                'description' => "Updated full description\nwith preserved lines.",
                'stock' => 11 + $index,
            ]);
        }
    }

    public function test_product_modal_update_returns_json_validation_errors_and_keeps_existing_data(): void
    {
        $productId = DB::table('products')->insertGetId([
            'sku' => 'INLINE-VALIDATE', 'name' => 'Validation Product', 'category' => 'Wellness',
            'description' => 'Keep me', 'price' => 12.50, 'stock' => 7,
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('products')->insert([
            'sku' => 'DUPLICATE-SKU', 'name' => 'Another Product', 'category' => null,
            'description' => null, 'price' => 5, 'stock' => 1, 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->putJson(route('products.update', $productId), [
            'sku' => 'DUPLICATE-SKU', 'name' => '', 'category' => 'Wellness',
            'description' => 'Unsaved value', 'price' => -1, 'stock' => -1, 'status' => 'archived',
        ])->assertUnprocessable()->assertJsonValidationErrors(['sku', 'name', 'price', 'stock', 'status']);

        $this->assertDatabaseHas('products', [
            'id' => $productId, 'sku' => 'INLINE-VALIDATE', 'name' => 'Validation Product',
            'description' => 'Keep me', 'stock' => 7,
        ]);
    }

    public function test_product_modal_update_reuses_image_rules_and_replaces_the_saved_image(): void
    {
        Storage::fake('public');
        $imageBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $oldImagePath = UploadedFile::fake()->createWithContent('old.png', $imageBytes)->store('products', 'public');
        $productId = DB::table('products')->insertGetId([
            'sku' => 'INLINE-IMAGE', 'name' => 'Image Product', 'category' => 'Wellness',
            'description' => null, 'price' => 10, 'stock' => 2, 'status' => 'active',
            'image_path' => $oldImagePath, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $staff = User::factory()->create(['role' => 'staff']);
        $validFields = [
            '_method' => 'PUT', 'sku' => 'INLINE-IMAGE', 'name' => 'Image Product Updated',
            'category' => 'Wellness', 'description' => 'Image replacement test',
            'price' => 10, 'stock' => 2, 'status' => 'active',
        ];

        $this->actingAs($staff)->post(route('products.update', $productId), [
            ...$validFields,
            'image' => UploadedFile::fake()->createWithContent('replacement.png', $imageBytes),
        ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('product.name', 'Image Product Updated');

        $newImagePath = (string) DB::table('products')->where('id', $productId)->value('image_path');
        $this->assertNotSame($oldImagePath, $newImagePath);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($newImagePath);

        $this->post(route('products.update', $productId), [
            ...$validFields,
            'image' => UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertUnprocessable()->assertJsonValidationErrors(['image']);
    }

    public function test_product_modal_rejects_images_larger_than_five_megabytes(): void
    {
        Storage::fake('public');
        $imageBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $productId = DB::table('products')->insertGetId([
            'sku' => 'INLINE-LARGE', 'name' => 'Large Image Product', 'category' => 'Wellness',
            'description' => null, 'price' => 10, 'stock' => 2, 'status' => 'active',
            'image_path' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $staff = User::factory()->create(['role' => 'staff']);
        $largeImage = UploadedFile::fake()->createWithContent('large.png', $imageBytes.str_repeat('x', 5 * 1024 * 1024));

        $this->actingAs($staff)->post(route('products.update', $productId), [
            '_method' => 'PUT', 'sku' => 'INLINE-LARGE', 'name' => 'Large Image Product',
            'price' => 10, 'stock' => 2, 'status' => 'active', 'image' => $largeImage,
        ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $this->assertDatabaseHas('products', ['id' => $productId, 'image_path' => null]);
    }

    public function test_product_image_replacement_keeps_shared_and_default_images(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('products/default-placeholder.png', 'shared default image');
        $disk->put('products/shared-product-image.png', 'shared custom image');
        $defaultProductId = DB::table('products')->insertGetId([
            'sku' => 'INLINE-DEFAULT', 'name' => 'Default Image Product', 'category' => 'Wellness',
            'description' => null, 'price' => 10, 'stock' => 2, 'status' => 'active',
            'image_path' => 'products/default-placeholder.png', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $sharedProductId = DB::table('products')->insertGetId([
            'sku' => 'INLINE-SHARED', 'name' => 'Shared Image Product', 'category' => 'Wellness',
            'description' => null, 'price' => 10, 'stock' => 2, 'status' => 'active',
            'image_path' => 'products/shared-product-image.png', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('products')->insert([
            'sku' => 'INLINE-SHARED-REFERENCE', 'name' => 'Shared Image Reference', 'category' => 'Wellness',
            'description' => null, 'price' => 10, 'stock' => 2, 'status' => 'active',
            'image_path' => 'products/shared-product-image.png', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $staff = User::factory()->create(['role' => 'staff']);
        $imageBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        foreach ([$defaultProductId => 'INLINE-DEFAULT', $sharedProductId => 'INLINE-SHARED'] as $productId => $sku) {
            $this->actingAs($staff)->putJson(route('products.update', $productId), [
                'sku' => $sku, 'name' => 'Updated '.$sku, 'price' => 10, 'stock' => 2, 'status' => 'active',
                'image' => UploadedFile::fake()->createWithContent('replacement.png', $imageBytes),
            ])->assertOk();
        }

        $disk->assertExists('products/default-placeholder.png');
        $disk->assertExists('products/shared-product-image.png');
        $this->assertDatabaseHas('products', ['sku' => 'INLINE-SHARED-REFERENCE', 'image_path' => 'products/shared-product-image.png']);
    }

    public function test_agent_cannot_update_products_through_the_modal_endpoint(): void
    {
        $productId = DB::table('products')->insertGetId([
            'sku' => 'INLINE-AGENT', 'name' => 'Protected Product', 'category' => null,
            'description' => null, 'price' => 10, 'stock' => 2, 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $agent = User::factory()->create(['role' => 'agent']);

        $this->actingAs($agent)->putJson(route('products.update', $productId), [
            'sku' => 'INLINE-AGENT', 'name' => 'Attempted Change', 'price' => 1,
            'stock' => 99, 'status' => 'inactive',
        ])->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $productId, 'name' => 'Protected Product', 'stock' => 2]);
    }
}
