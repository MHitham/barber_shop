<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_services(): void
    {
        $response = $this->get('/services');
        $response->assertRedirect('/login');

        $response = $this->get('/services/create');
        $response->assertRedirect('/login');

        $response = $this->post('/services', [
            'name' => 'قص شعر',
            'price' => 50,
        ]);
        $response->assertRedirect('/login');
    }

    public function test_barber_can_view_only_their_own_services(): void
    {
        $barber1 = User::factory()->create(['name' => 'ابو آدم']);
        $barber2 = User::factory()->create(['name' => 'ابو مالك']);

        $service1 = Service::create([
            'user_id' => $barber1->id,
            'name' => 'قص شعر ابو آدم',
            'price' => 5000,
            'is_active' => true,
        ]);

        $service2 = Service::create([
            'user_id' => $barber2->id,
            'name' => 'قص شعر ابو مالك',
            'price' => 7000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber1)->get('/services');

        $response->assertOk();
        $response->assertSee('قص شعر ابو آدم');
        $response->assertSee('50 ج.م');
        $response->assertDontSee('قص شعر ابو مالك');
    }

    public function test_barber_can_create_service_with_price_stored_in_piasters(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/services', [
            'name' => 'حلاقة ذقن بالبخار',
            'price' => '45.50',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/services');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('services', [
            'user_id' => $barber->id,
            'name' => 'حلاقة ذقن بالبخار',
            'price' => 4550, // 45.50 EGP = 4550 piasters
            'is_active' => 1,
        ]);
    }

    public function test_service_validation_requires_name_and_valid_price(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/services', [
            'name' => '',
            'price' => 'not-a-number',
        ]);

        $response->assertSessionHasErrors(['name', 'price']);
        $this->assertDatabaseCount('services', 0);
    }

    public function test_barber_can_view_edit_page_for_their_service(): void
    {
        $barber = User::factory()->create();
        $service = Service::create([
            'user_id' => $barber->id,
            'name' => 'استشوار',
            'price' => 3000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber)->get("/services/{$service->id}/edit");
        $response->assertOk();
        $response->assertSee('استشوار');
        $response->assertSee('30');
    }

    public function test_barber_can_update_their_service(): void
    {
        $barber = User::factory()->create();
        $service = Service::create([
            'user_id' => $barber->id,
            'name' => 'حلاقة عادية',
            'price' => 4000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber)->patch("/services/{$service->id}", [
            'name' => 'حلاقة VIP',
            'price' => '60.00',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/services');
        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'user_id' => $barber->id,
            'name' => 'حلاقة VIP',
            'price' => 6000,
            'is_active' => 1,
        ]);
    }

    public function test_barber_cannot_edit_or_update_another_barbers_service(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        $service = Service::create([
            'user_id' => $barber1->id,
            'name' => 'خدمة خاصة بـ 1',
            'price' => 5000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber2)->get("/services/{$service->id}/edit");
        $response->assertForbidden();

        $response = $this->actingAs($barber2)->patch("/services/{$service->id}", [
            'name' => 'تعديل غير مصرح به',
            'price' => 100,
        ]);
        $response->assertForbidden();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'خدمة خاصة بـ 1',
        ]);
    }

    public function test_barber_can_delete_their_service(): void
    {
        $barber = User::factory()->create();
        $service = Service::create([
            'user_id' => $barber->id,
            'name' => 'خدمة للحذف',
            'price' => 2000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber)->delete("/services/{$service->id}");
        $response->assertRedirect('/services');
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_barber_cannot_delete_another_barbers_service(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        $service = Service::create([
            'user_id' => $barber1->id,
            'name' => 'خدمة محمية',
            'price' => 2000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber2)->delete("/services/{$service->id}");
        $response->assertForbidden();
        $this->assertDatabaseHas('services', ['id' => $service->id]);
    }

    public function test_barber_can_create_inactive_service_when_is_active_is_omitted_or_zero(): void
    {
        $barber = User::factory()->create();

        // 1. Omitted is_active key
        $response = $this->actingAs($barber)->post('/services', [
            'name' => 'خدمة غير نشطة 1',
            'price' => '30.00',
        ]);

        $response->assertRedirect('/services');
        $this->assertDatabaseHas('services', [
            'user_id' => $barber->id,
            'name' => 'خدمة غير نشطة 1',
            'is_active' => 0,
        ]);

        // 2. Explicit is_active = 0
        $response = $this->actingAs($barber)->post('/services', [
            'name' => 'خدمة غير نشطة 2',
            'price' => '40.00',
            'is_active' => '0',
        ]);

        $response->assertRedirect('/services');
        $this->assertDatabaseHas('services', [
            'user_id' => $barber->id,
            'name' => 'خدمة غير نشطة 2',
            'is_active' => 0,
        ]);
    }
}
