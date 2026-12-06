<?php

namespace Tests\Feature;

use App\Enums\FoodStatus;
use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Models\Category;
use App\Models\Food;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_available_surplus_foods(): void
    {
        $partner = Partner::factory()->approved()->create(['business_name' => 'Bakery Senja']);
        $category = Category::factory()->create(['name' => 'Roti & Kue', 'slug' => 'roti-kue']);

        Food::factory()->create([
            'partner_id' => $partner->id,
            'category_id' => $category->id,
            'name' => 'Croissant Mentega Sisa',
            'original_price' => 30000,
            'rescue_price' => 12000,
            'stock' => 4,
            'pickup_start' => '18:00',
            'pickup_end' => '21:00',
            'status' => FoodStatus::Available,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Croissant Mentega Sisa');
        $response->assertSee('Bakery Senja');
        $response->assertSee('Hemat 60%');
    }

    public function test_food_detail_page_renders_for_guests(): void
    {
        $partner = Partner::factory()->approved()->create();
        $category = Category::factory()->create();
        $food = Food::factory()->create([
            'partner_id' => $partner->id,
            'category_id' => $category->id,
            'name' => 'Nasi Campur Bali',
            'original_price' => 28000,
            'rescue_price' => 14000,
            'stock' => 5,
            'status' => FoodStatus::Available,
        ]);

        $this->get(route('foods.show', $food))
            ->assertOk()
            ->assertSee('Nasi Campur Bali')
            ->assertSee($partner->business_name);
    }

    public function test_customer_can_login_and_view_orders_page(): void
    {
        $customer = User::factory()->customer()->create([
            'email' => 'pembeli@example.com',
            'password' => 'secret123',
        ]);

        $this->post(route('login.store'), [
            'email' => 'pembeli@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pesanan Saya');
    }

    public function test_partner_can_access_dashboard_and_publish_surplus_food(): void
    {
        $partnerUser = User::factory()->partner()->create();
        $partner = Partner::factory()->approved()->create([
            'user_id' => $partnerUser->id,
            'business_name' => 'Warung Nusantara',
        ]);
        $category = Category::factory()->create();

        $this->actingAs($partnerUser)
            ->get(route('partner.dashboard'))
            ->assertOk()
            ->assertSee('Warung Nusantara');

        $this->actingAs($partnerUser)
            ->post(route('partner.foods.store'), [
                'category_id' => $category->id,
                'name' => 'Soto Ayam Sisa Malam',
                'description' => 'Masih hangat dan segar',
                'original_price' => 25000,
                'rescue_price' => 10000,
                'stock' => 6,
                'pickup_start' => '19:00',
                'pickup_end' => '21:30',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('foods', [
            'partner_id' => $partner->id,
            'name' => 'Soto Ayam Sisa Malam',
            'rescue_price' => 10000,
            'status' => FoodStatus::Available->value,
        ]);
    }

    public function test_customer_cannot_access_partner_dashboard(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->get(route('partner.dashboard'))
            ->assertForbidden();
    }

    public function test_customer_can_order_surplus_food_and_partner_can_process_pickup(): void
    {
        $customer = User::factory()->customer()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = Partner::factory()->approved()->create(['user_id' => $partnerUser->id]);
        $category = Category::factory()->create();

        $food = Food::factory()->create([
            'partner_id' => $partner->id,
            'category_id' => $category->id,
            'original_price' => 30000,
            'rescue_price' => 15000,
            'stock' => 5,
            'pickup_start' => '00:01',
            'pickup_end' => '23:59',
            'status' => FoodStatus::Available,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.store', $food), ['quantity' => 2])
            ->assertRedirect(route('orders.index'));

        $order = $customer->orders()->firstOrFail();
        $this->assertSame(30000, $order->total);

        $this->actingAs($partnerUser)
            ->patch(route('partner.orders.status', $order), ['status' => OrderStatus::Confirmed->value])
            ->assertRedirect();
        $this->actingAs($partnerUser)
            ->patch(route('partner.orders.status', $order), ['status' => OrderStatus::Preparing->value])
            ->assertRedirect();
        $this->actingAs($partnerUser)
            ->patch(route('partner.orders.status', $order), ['status' => OrderStatus::ReadyForPickup->value])
            ->assertRedirect();

        $order->refresh();
        $this->assertNotNull($order->pickup_code);

        $this->actingAs($partnerUser)
            ->post(route('partner.orders.pickup', $order), ['pickup_code' => $order->pickup_code])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
    }

    public function test_admin_can_approve_reject_and_suspend_partners(): void
    {
        $admin = User::factory()->admin()->create();
        $pendingA = Partner::factory()->create(['business_name' => 'Kafe Pagi', 'status' => PartnerStatus::Pending]);
        $pendingB = Partner::factory()->create(['business_name' => 'Kedai Malam', 'status' => PartnerStatus::Pending]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kafe Pagi')
            ->assertSee('Kedai Malam');

        $this->actingAs($admin)
            ->patch(route('admin.partners.approve', $pendingA))
            ->assertRedirect();
        $this->assertSame(PartnerStatus::Approved, $pendingA->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.partners.suspend', $pendingA))
            ->assertRedirect();
        $this->assertSame(PartnerStatus::Suspended, $pendingA->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.partners.reject', $pendingB))
            ->assertRedirect();
        $this->assertSame(PartnerStatus::Rejected, $pendingB->fresh()->status);
    }

    public function test_non_admin_cannot_access_admin_panel(): void
    {
        $partnerUser = User::factory()->partner()->create();

        $this->actingAs($partnerUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_partner_can_upload_photo_and_edit_food(): void
    {
        Storage::fake('public');

        $partnerUser = User::factory()->partner()->create();
        $partner = Partner::factory()->approved()->create(['user_id' => $partnerUser->id]);
        $category = Category::factory()->create();

        $this->actingAs($partnerUser)
            ->post(route('partner.foods.store'), [
                'category_id' => $category->id,
                'name' => 'Martabak Manis Sisa',
                'original_price' => 40000,
                'rescue_price' => 18000,
                'stock' => 3,
                'pickup_start' => '20:00',
                'pickup_end' => '22:00',
                'image' => UploadedFile::fake()->image('martabak.jpg'),
            ])
            ->assertRedirect();

        $food = Food::query()->where('partner_id', $partner->id)->firstOrFail();
        $this->assertNotNull($food->image);
        Storage::disk('public')->assertExists($food->image);
        $oldImage = $food->image;

        $this->actingAs($partnerUser)
            ->get(route('partner.foods.edit', $food))
            ->assertOk()
            ->assertSee('Martabak Manis Sisa');

        $this->actingAs($partnerUser)
            ->put(route('partner.foods.update', $food), [
                'category_id' => $category->id,
                'name' => 'Martabak Cokelat Keju',
                'original_price' => 40000,
                'rescue_price' => 15000,
                'stock' => 2,
                'pickup_start' => '20:00',
                'pickup_end' => '22:30',
                'status' => FoodStatus::Available->value,
                'image' => UploadedFile::fake()->image('martabak-new.jpg'),
            ])
            ->assertRedirect(route('partner.dashboard'));

        $food->refresh();
        $this->assertSame('Martabak Cokelat Keju', $food->name);
        $this->assertSame(15000, $food->rescue_price);
        $this->assertSame(2, $food->stock);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($food->image);
    }

    public function test_partner_can_update_operating_hours(): void
    {
        $partnerUser = User::factory()->partner()->create();
        $partner = Partner::factory()->approved()->create(['user_id' => $partnerUser->id]);

        $this->actingAs($partnerUser)
            ->patch(route('partner.hours.update'), [
                'opening_time' => '08:00',
                'closing_time' => '21:00',
            ])
            ->assertRedirect();

        $partner->refresh();
        $this->assertStringStartsWith('08:00', (string) $partner->opening_time);
        $this->assertStringStartsWith('21:00', (string) $partner->closing_time);
    }

    public function test_foods_expire_command_marks_past_pickup_foods_as_expired(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(20, 30, 0));

        try {
            $partner = Partner::factory()->approved()->create();
            $category = Category::factory()->create();

            $pastFood = Food::factory()->create([
                'partner_id' => $partner->id,
                'category_id' => $category->id,
                'pickup_start' => '17:00',
                'pickup_end' => '20:00',
                'status' => FoodStatus::Available,
            ]);

            $activeFood = Food::factory()->create([
                'partner_id' => $partner->id,
                'category_id' => $category->id,
                'pickup_start' => '18:00',
                'pickup_end' => '22:00',
                'status' => FoodStatus::Available,
            ]);

            $soldOutFood = Food::factory()->create([
                'partner_id' => $partner->id,
                'category_id' => $category->id,
                'pickup_start' => '17:00',
                'pickup_end' => '19:00',
                'status' => FoodStatus::SoldOut,
            ]);

            $this->artisan('foods:expire')->assertExitCode(0);

            $this->assertSame(FoodStatus::Expired, $pastFood->fresh()->status);
            $this->assertSame(FoodStatus::Available, $activeFood->fresh()->status);
            $this->assertSame(FoodStatus::SoldOut, $soldOutFood->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_customer_can_toggle_favorite_and_submit_review_on_web(): void
    {
        $customer = User::factory()->customer()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = Partner::factory()->approved()->create(['user_id' => $partnerUser->id]);
        $category = Category::factory()->create();

        $food = Food::factory()->create([
            'partner_id' => $partner->id,
            'category_id' => $category->id,
            'original_price' => 40000,
            'rescue_price' => 18000,
            'stock' => 5,
            'pickup_start' => '00:01',
            'pickup_end' => '23:59',
            'status' => FoodStatus::Available,
        ]);

        // Add favorite
        $this->actingAs($customer)
            ->post(route('favorites.toggle', $food))
            ->assertRedirect();

        $this->actingAs($customer)
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSee($food->name);

        // Complete an order and submit review
        $this->actingAs($customer)
            ->post(route('orders.store', $food), ['quantity' => 1])
            ->assertRedirect(route('orders.index'));

        $order = $customer->orders()->firstOrFail();
        $order->update(['status' => OrderStatus::Completed]);

        $this->actingAs($customer)
            ->post(route('orders.review', $order), [
                'rating' => 5,
                'comment' => 'Sangat enak dan hemat!',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'food_id' => $food->id,
            'rating' => 5,
        ]);
    }

    public function test_home_and_api_return_distance_and_nearest_order(): void
    {
        $nearPartner = Partner::factory()->approved()->create([
            'business_name' => 'Warung Dekat',
            'latitude' => -8.6710,
            'longitude' => 115.2130,
        ]);
        $farPartner = Partner::factory()->approved()->create([
            'business_name' => 'Resto Jauh',
            'latitude' => -8.5069,
            'longitude' => 115.2625,
        ]);
        $category = Category::factory()->create();

        Food::factory()->create([
            'partner_id' => $farPartner->id,
            'category_id' => $category->id,
            'name' => 'Menu Jauh',
            'pickup_start' => '00:01',
            'pickup_end' => '23:59',
            'status' => FoodStatus::Available,
        ]);
        Food::factory()->create([
            'partner_id' => $nearPartner->id,
            'category_id' => $category->id,
            'name' => 'Menu Dekat',
            'pickup_start' => '00:01',
            'pickup_end' => '23:59',
            'status' => FoodStatus::Available,
        ]);

        $this->get(route('home', ['lat' => -8.6705, 'lng' => 115.2126, 'sort' => 'nearest']))
            ->assertOk()
            ->assertSeeInOrder(['Menu Dekat', 'Menu Jauh']);

        $apiResponse = $this->getJson('/api/v1/foods?lat=-8.6705&lng=115.2126&sort=nearest')
            ->assertOk();

        $this->assertSame('Menu Dekat', $apiResponse->json('data.0.name'));
        $this->assertNotNull($apiResponse->json('data.0.distance_km'));
    }

    public function test_customer_can_use_multi_item_cart_and_checkout(): void
    {
        $customer = User::factory()->customer()->create();
        $partner = Partner::factory()->approved()->create();
        $category = Category::factory()->create();

        $foodA = Food::factory()->create([
            'partner_id' => $partner->id,
            'category_id' => $category->id,
            'name' => 'Paket Ayam',
            'original_price' => 30000,
            'rescue_price' => 12000,
            'stock' => 5,
            'pickup_start' => '00:01',
            'pickup_end' => '23:59',
            'status' => FoodStatus::Available,
        ]);

        $foodB = Food::factory()->create([
            'partner_id' => $partner->id,
            'category_id' => $category->id,
            'name' => 'Paket Roti',
            'original_price' => 25000,
            'rescue_price' => 10000,
            'stock' => 5,
            'pickup_start' => '00:01',
            'pickup_end' => '23:59',
            'status' => FoodStatus::Available,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $foodA), ['quantity' => 2])
            ->assertRedirect();

        $this->actingAs($customer)
            ->post(route('cart.add', $foodB), ['quantity' => 1])
            ->assertRedirect();

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Paket Ayam')
            ->assertSee('Paket Roti');

        $this->actingAs($customer)
            ->post(route('cart.checkout'))
            ->assertRedirect(route('orders.index'));

        $order = $customer->orders()->with('items')->firstOrFail();
        $this->assertCount(2, $order->items);
        $this->assertSame(34000, $order->total);
    }

    public function test_impact_page_and_api_return_savings_and_environmental_metrics(): void
    {
        $customer = User::factory()->customer()->create();
        $partner = Partner::factory()->approved()->create();
        $category = Category::factory()->create();

        $food = Food::factory()->create([
            'partner_id' => $partner->id,
            'category_id' => $category->id,
            'original_price' => 50000,
            'rescue_price' => 20000,
            'stock' => 5,
            'pickup_start' => '00:01',
            'pickup_end' => '23:59',
            'status' => FoodStatus::Available,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.store', $food), ['quantity' => 2])
            ->assertRedirect(route('orders.index'));

        $order = $customer->orders()->firstOrFail();
        $order->update(['status' => OrderStatus::Completed]);

        $this->actingAs($customer)
            ->get(route('impact.index'))
            ->assertOk()
            ->assertSee('Penyelamat Pangan')
            ->assertSee('60.000');

        $api = $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/impact')
            ->assertOk();

        $this->assertSame(2, $api->json('data.food_rescued'));
        $this->assertSame(60000, $api->json('data.money_saved'));
        $this->assertSame(2000, $api->json('data.water_saved_liters'));
        $this->assertSame('Penyelamat Pangan', $api->json('data.level'));
    }

    public function test_public_restaurant_profile_partner_editor_and_admin_tabs(): void
    {
        $admin = User::factory()->admin()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = Partner::factory()->approved()->create([
            'user_id' => $partnerUser->id,
            'business_name' => 'Bistro Canggu',
            'address' => 'Jl. Batu Bolong',
        ]);

        // Public restaurant page
        $this->get(route('partners.show', $partner))
            ->assertOk()
            ->assertSee('Bistro Canggu');

        // Partner profile & map coordinates update
        $this->actingAs($partnerUser)
            ->patch(route('partner.profile.update'), [
                'business_name' => 'Bistro Canggu Updated',
                'description' => 'Kuliner sehat',
                'phone' => '08123456789',
                'address' => 'Jl. Pantai Batu Bolong No. 8',
                'latitude' => -8.6501,
                'longitude' => 115.1312,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('partners', [
            'id' => $partner->id,
            'business_name' => 'Bistro Canggu Updated',
        ]);

        // Super Admin tabs + category CRUD
        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'orders']))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'users']))
            ->assertOk()
            ->assertSee($partnerUser->email);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Minuman & Kopi'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'categories']));

        $category = Category::query()->where('name', 'Minuman & Kopi')->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.dashboard', ['tab' => 'categories']));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
