<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_packages(): void
    {
        $response = $this->get('/packages');
        $response->assertRedirect('/login');

        $response = $this->get('/packages/create');
        $response->assertRedirect('/login');

        $response = $this->post('/packages', [
            'name' => 'باقة العريس',
            'price' => 150,
        ]);
        $response->assertRedirect('/login');
    }

    public function test_barber_can_view_only_their_own_packages_with_services(): void
    {
        $barber1 = User::factory()->create(['name' => 'ابو آدم']);
        $barber2 = User::factory()->create(['name' => 'ابو مالك']);

        $service1 = Service::create([
            'user_id' => $barber1->id,
            'name' => 'شعر',
            'price' => 5000,
            'is_active' => true,
        ]);

        $package1 = Package::create([
            'user_id' => $barber1->id,
            'name' => 'باقة ابو آدم المميزة',
            'price' => 12000,
            'is_active' => true,
        ]);
        $package1->services()->attach($service1->id);

        $package2 = Package::create([
            'user_id' => $barber2->id,
            'name' => 'باقة ابو مالك السريعة',
            'price' => 8000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber1)->get('/packages');

        $response->assertOk();
        $response->assertSee('باقة ابو آدم المميزة');
        $response->assertSee('120 ج.م');
        $response->assertSee('شعر');
        $response->assertDontSee('باقة ابو مالك السريعة');
    }

    public function test_barber_can_create_package_with_attached_services(): void
    {
        $barber = User::factory()->create();

        $service1 = Service::create([
            'user_id' => $barber->id,
            'name' => 'حلاقة شعر',
            'price' => 5000,
            'is_active' => true,
        ]);

        $service2 = Service::create([
            'user_id' => $barber->id,
            'name' => 'حلاقة ذقن',
            'price' => 3000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber)->post('/packages', [
            'name' => 'فل سيرفيس',
            'price' => '70.00',
            'is_active' => '1',
            'service_ids' => [$service1->id, $service2->id],
        ]);

        $response->assertRedirect('/packages');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('packages', [
            'user_id' => $barber->id,
            'name' => 'فل سيرفيس',
            'price' => 7000,
            'is_active' => 1,
        ]);

        $package = Package::where('name', 'فل سيرفيس')->first();
        $this->assertCount(2, $package->services);
        $this->assertTrue($package->services->contains($service1));
        $this->assertTrue($package->services->contains($service2));
    }

    public function test_barber_cannot_attach_another_barbers_services_to_their_package(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        $foreignService = Service::create([
            'user_id' => $barber2->id,
            'name' => 'خدمة لحلاق آخر',
            'price' => 5000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber1)->post('/packages', [
            'name' => 'باقة غير صالحة',
            'price' => '100.00',
            'service_ids' => [$foreignService->id],
        ]);

        $response->assertSessionHasErrors(['service_ids.0']);
        $this->assertDatabaseCount('packages', 0);
    }

    public function test_barber_can_update_their_package_and_sync_services(): void
    {
        $barber = User::factory()->create();

        $service1 = Service::create([
            'user_id' => $barber->id,
            'name' => 'خدمة 1',
            'price' => 3000,
            'is_active' => true,
        ]);

        $service2 = Service::create([
            'user_id' => $barber->id,
            'name' => 'خدمة 2',
            'price' => 4000,
            'is_active' => true,
        ]);

        $package = Package::create([
            'user_id' => $barber->id,
            'name' => 'باقة قديمة',
            'price' => 5000,
            'is_active' => true,
        ]);
        $package->services()->attach($service1->id);

        $response = $this->actingAs($barber)->patch("/packages/{$package->id}", [
            'name' => 'باقة محدثة',
            'price' => '85.50',
            'is_active' => '1',
            'service_ids' => [$service2->id], // Replace service1 with service2
        ]);

        $response->assertRedirect('/packages');

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'name' => 'باقة محدثة',
            'price' => 8550,
        ]);

        $package->refresh();
        $this->assertCount(1, $package->services);
        $this->assertFalse($package->services->contains($service1));
        $this->assertTrue($package->services->contains($service2));
    }

    public function test_barber_cannot_edit_or_update_another_barbers_package(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        $package = Package::create([
            'user_id' => $barber1->id,
            'name' => 'باقة خاصة بـ 1',
            'price' => 10000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber2)->get("/packages/{$package->id}/edit");
        $response->assertForbidden();

        $response = $this->actingAs($barber2)->patch("/packages/{$package->id}", [
            'name' => 'اختراق باقة',
            'price' => 200,
        ]);
        $response->assertForbidden();

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'name' => 'باقة خاصة بـ 1',
        ]);
    }

    public function test_barber_can_delete_their_package(): void
    {
        $barber = User::factory()->create();
        $package = Package::create([
            'user_id' => $barber->id,
            'name' => 'باقة للحذف',
            'price' => 5000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber)->delete("/packages/{$package->id}");
        $response->assertRedirect('/packages');
        $this->assertDatabaseMissing('packages', ['id' => $package->id]);
    }

    public function test_barber_cannot_delete_another_barbers_package(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        $package = Package::create([
            'user_id' => $barber1->id,
            'name' => 'باقة محمية',
            'price' => 5000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($barber2)->delete("/packages/{$package->id}");
        $response->assertForbidden();
        $this->assertDatabaseHas('packages', ['id' => $package->id]);
    }

    public function test_barber_can_create_inactive_package_when_is_active_is_omitted_or_zero(): void
    {
        $barber = User::factory()->create();

        // 1. Omitted is_active key (simulates unchecked hidden+checkbox pattern)
        $response = $this->actingAs($barber)->post('/packages', [
            'name' => 'باقة غير نشطة 1',
            'price' => '50.00',
        ]);

        $response->assertRedirect('/packages');
        $this->assertDatabaseHas('packages', [
            'user_id' => $barber->id,
            'name' => 'باقة غير نشطة 1',
            'is_active' => 0,
        ]);

        // 2. Explicit is_active = 0 (simulates the hidden input sending "0")
        $response = $this->actingAs($barber)->post('/packages', [
            'name' => 'باقة غير نشطة 2',
            'price' => '80.00',
            'is_active' => '0',
        ]);

        $response->assertRedirect('/packages');
        $this->assertDatabaseHas('packages', [
            'user_id' => $barber->id,
            'name' => 'باقة غير نشطة 2',
            'is_active' => 0,
        ]);
    }
}
