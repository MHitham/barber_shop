<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomersTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_customers(): void
    {
        $response = $this->get('/customers');
        $response->assertRedirect('/login');

        $response = $this->get('/customers/create');
        $response->assertRedirect('/login');

        $response = $this->post('/customers', ['name' => 'محمد أحمد']);
        $response->assertRedirect('/login');
    }

    public function test_barber_can_view_only_their_own_customers(): void
    {
        $barber1 = User::factory()->create(['name' => 'ابو آدم']);
        $barber2 = User::factory()->create(['name' => 'ابو مالك']);

        Customer::create([
            'user_id' => $barber1->id,
            'name' => 'عميل ابو آدم',
            'phone' => '+201012345678',
        ]);

        Customer::create([
            'user_id' => $barber2->id,
            'name' => 'عميل ابو مالك',
            'phone' => '+201112345678',
        ]);

        $response = $this->actingAs($barber1)->get('/customers');

        $response->assertOk();
        $response->assertSee('عميل ابو آدم');
        $response->assertDontSee('عميل ابو مالك');
    }

    public function test_barber_can_create_customer_with_name_only(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/customers', [
            'name' => 'عميل بدون رقم',
        ]);

        $response->assertRedirect('/customers');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('customers', [
            'user_id' => $barber->id,
            'name' => 'عميل بدون رقم',
            'phone' => null,
            'notes' => null,
        ]);
    }

    public function test_phone_is_normalized_to_e164_regardless_of_input_format(): void
    {
        $barber = User::factory()->create();

        $formats = [
            'محمد بالصيغة المحلية' => '01012345678',
            'محمد بالصيغة الدولية' => '+201012345678',
            'محمد بمسافات' => '0101 234 5678',
        ];

        foreach ($formats as $name => $input) {
            $response = $this->actingAs($barber)->post('/customers', [
                'name' => $name,
                'phone' => $input,
                // Each of these is the same number, so the 2nd and 3rd trip the
                // duplicate warning — confirm to prove normalization, not the warning.
                'confirm_duplicate' => '1',
            ]);

            $response->assertRedirect('/customers');

            $this->assertDatabaseHas('customers', [
                'user_id' => $barber->id,
                'name' => $name,
                'phone' => '+201012345678',
            ]);
        }
    }

    public function test_customer_validation_requires_name(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/customers', [
            'name' => '',
            'phone' => '01012345678',
        ]);

        $response->assertSessionHasErrors(['name']);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_customer_rejects_a_phone_that_is_not_a_valid_egyptian_mobile(): void
    {
        $barber = User::factory()->create();

        foreach (['0123', 'not-a-phone', '+15551234567', '01312345678'] as $invalid) {
            $response = $this->actingAs($barber)->post('/customers', [
                'name' => 'عميل برقم غلط',
                'phone' => $invalid,
            ]);

            $response->assertSessionHasErrors(['phone']);
        }

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_invalid_phone_error_message_is_in_arabic(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/customers', [
            'name' => 'عميل برقم غلط',
            'phone' => 'not-a-phone',
        ]);

        $response->assertSessionHasErrors(['phone']);
        $this->assertStringContainsString(
            'موبايل مصري',
            session('errors')->first('phone'),
            'The laravel-phone message must resolve through lang/en/validation.php, not render as "validation.phone".'
        );
    }

    public function test_duplicate_phone_in_own_list_warns_instead_of_saving(): void
    {
        $barber = User::factory()->create();

        $existing = Customer::create([
            'user_id' => $barber->id,
            'name' => 'محمد القديم',
            'phone' => '+201012345678',
        ]);

        $response = $this->actingAs($barber)->post('/customers', [
            'name' => 'محمد الجديد',
            'phone' => '01012345678',
        ]);

        // Warned, not blocked and not saved yet.
        $response->assertRedirect(route('customers.create'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('duplicate_customers');

        $this->assertDatabaseMissing('customers', ['name' => 'محمد الجديد']);
        $this->assertDatabaseCount('customers', 1);

        // The warning carries the existing customer so the barber can open it instead.
        // Flashed as plain arrays on purpose — session payloads are JSON-serialized.
        $duplicates = session('duplicate_customers');
        $this->assertCount(1, $duplicates);
        $this->assertSame($existing->id, $duplicates[0]['id']);
        $this->assertSame('محمد القديم', $duplicates[0]['name']);
    }

    public function test_the_duplicate_warning_is_rendered_on_the_create_form(): void
    {
        $barber = User::factory()->create();

        $existing = Customer::create([
            'user_id' => $barber->id,
            'name' => 'محمد القديم',
            'phone' => '+201012345678',
        ]);

        $response = $this->actingAs($barber)
            ->post('/customers', ['name' => 'محمد الجديد', 'phone' => '01012345678'])
            ->assertRedirect(route('customers.create'));

        // Follow the redirect: the barber must actually see the warning and both choices.
        $response = $this->actingAs($barber)->get('/customers/create');

        $response->assertOk();
        $response->assertSee('مسجّل قبل كده في قائمة عملائك', false);
        $response->assertSee('محمد القديم');
        $response->assertSee(route('customers.edit', $existing), false);
        $response->assertSee('تأكيد الحفظ كعميل جديد', false);
        $response->assertSee('name="confirm_duplicate"', false);
    }

    public function test_barber_can_confirm_and_save_a_second_customer_with_the_same_phone(): void
    {
        $barber = User::factory()->create();

        Customer::create([
            'user_id' => $barber->id,
            'name' => 'محمد القديم',
            'phone' => '+201012345678',
        ]);

        $response = $this->actingAs($barber)->post('/customers', [
            'name' => 'محمد الجديد',
            'phone' => '01012345678',
            'confirm_duplicate' => '1',
        ]);

        $response->assertRedirect('/customers');
        $response->assertSessionHas('status');

        // Both records now exist with the same number — warning, never a block.
        $this->assertDatabaseCount('customers', 2);
        $this->assertSame(2, Customer::where('phone', '+201012345678')->count());
    }

    public function test_same_phone_under_another_barber_does_not_warn(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        Customer::create([
            'user_id' => $barber2->id,
            'name' => 'عميل الحلاق التاني',
            'phone' => '+201012345678',
        ]);

        $response = $this->actingAs($barber1)->post('/customers', [
            'name' => 'عميل الحلاق الأول',
            'phone' => '01012345678',
        ]);

        // Saved straight away: the duplicate check is scoped to the barber's own list.
        $response->assertRedirect('/customers');
        $response->assertSessionMissing('duplicate_customers');

        $this->assertDatabaseHas('customers', [
            'user_id' => $barber1->id,
            'name' => 'عميل الحلاق الأول',
            'phone' => '+201012345678',
        ]);
    }

    public function test_barber_can_view_edit_page_for_their_customer(): void
    {
        $barber = User::factory()->create();
        $customer = Customer::create([
            'user_id' => $barber->id,
            'name' => 'عميل للتعديل',
            'phone' => '+201012345678',
            'notes' => 'ملاحظة مهمة',
        ]);

        $response = $this->actingAs($barber)->get("/customers/{$customer->id}/edit");

        $response->assertOk();
        $response->assertSee('عميل للتعديل');
        $response->assertSee('ملاحظة مهمة');
    }

    public function test_barber_can_update_their_customer(): void
    {
        $barber = User::factory()->create();
        $customer = Customer::create([
            'user_id' => $barber->id,
            'name' => 'الاسم القديم',
            'phone' => '+201012345678',
        ]);

        $response = $this->actingAs($barber)->patch("/customers/{$customer->id}", [
            'name' => 'الاسم الجديد',
            'phone' => '01112345678',
            'notes' => 'ملاحظة جديدة',
        ]);

        $response->assertRedirect('/customers');
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'user_id' => $barber->id,
            'name' => 'الاسم الجديد',
            'phone' => '+201112345678',
            'notes' => 'ملاحظة جديدة',
        ]);
    }

    public function test_updating_a_customer_without_changing_the_phone_does_not_warn_about_itself(): void
    {
        $barber = User::factory()->create();
        $customer = Customer::create([
            'user_id' => $barber->id,
            'name' => 'الاسم القديم',
            'phone' => '+201012345678',
        ]);

        $response = $this->actingAs($barber)->patch("/customers/{$customer->id}", [
            'name' => 'الاسم المعدّل',
            'phone' => '01012345678',
        ]);

        $response->assertRedirect('/customers');
        $response->assertSessionMissing('duplicate_customers');
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'الاسم المعدّل',
        ]);
    }

    public function test_updating_a_customer_onto_another_customers_phone_warns_then_allows_confirm(): void
    {
        $barber = User::factory()->create();

        Customer::create([
            'user_id' => $barber->id,
            'name' => 'صاحب الرقم',
            'phone' => '+201012345678',
        ]);

        $customer = Customer::create([
            'user_id' => $barber->id,
            'name' => 'عميل تاني',
            'phone' => '+201112345678',
        ]);

        // 1. Warned, and the phone is not changed yet.
        $response = $this->actingAs($barber)->patch("/customers/{$customer->id}", [
            'name' => 'عميل تاني',
            'phone' => '01012345678',
        ]);

        $response->assertRedirect(route('customers.edit', $customer));
        $response->assertSessionHas('duplicate_customers');
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'phone' => '+201112345678',
        ]);

        // 2. Confirmed — now it goes through.
        $response = $this->actingAs($barber)->patch("/customers/{$customer->id}", [
            'name' => 'عميل تاني',
            'phone' => '01012345678',
            'confirm_duplicate' => '1',
        ]);

        $response->assertRedirect('/customers');
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'phone' => '+201012345678',
        ]);
    }

    public function test_barber_cannot_edit_or_update_another_barbers_customer(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        $customer = Customer::create([
            'user_id' => $barber1->id,
            'name' => 'عميل خاص بـ 1',
            'phone' => '+201012345678',
        ]);

        $response = $this->actingAs($barber2)->get("/customers/{$customer->id}/edit");
        $response->assertForbidden();

        $response = $this->actingAs($barber2)->patch("/customers/{$customer->id}", [
            'name' => 'اختراق العميل',
        ]);
        $response->assertForbidden();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'عميل خاص بـ 1',
        ]);
    }

    public function test_customers_cannot_be_deleted(): void
    {
        $barber = User::factory()->create();
        $customer = Customer::create([
            'user_id' => $barber->id,
            'name' => 'عميل مش بيتحذف',
            'phone' => '+201012345678',
        ]);

        // No destroy route is registered at all (REQUIREMENTS §3: customers are never deleted).
        $response = $this->actingAs($barber)->delete("/customers/{$customer->id}");

        $response->assertStatus(405);
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }
}
