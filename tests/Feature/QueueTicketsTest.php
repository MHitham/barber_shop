<?php

namespace Tests\Feature;

use App\Enums\QueueTicketStatus;
use App\Models\Customer;
use App\Models\QueueTicket;
use App\Models\User;
use App\Services\QueueTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QueueTicketsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_queue_tickets(): void
    {
        $response = $this->get('/queue-tickets');
        $response->assertRedirect('/login');

        $response = $this->get('/queue-tickets/create');
        $response->assertRedirect('/login');

        $response = $this->post('/queue-tickets', ['number' => 1]);
        $response->assertRedirect('/login');
    }

    public function test_barber_sees_only_their_own_tickets_for_today(): void
    {
        $barber1 = User::factory()->create(['name' => 'ابو آدم']);
        $barber2 = User::factory()->create(['name' => 'ابو مالك']);

        // Distinctive customer names, not numbers: raw digits show up inside SVG path
        // data and CSS classes, so asserting on them would be meaningless.
        $mine = Customer::create(['user_id' => $barber1->id, 'name' => 'عميل النهاردة']);
        $theirs = Customer::create(['user_id' => $barber2->id, 'name' => 'عميل الحلاق التاني']);
        $yesterdays = Customer::create(['user_id' => $barber1->id, 'name' => 'عميل امبارح']);

        QueueTicket::factory()->for($barber1)->number(1)->create(['customer_id' => $mine->id]);
        QueueTicket::factory()->for($barber2)->number(1)->create(['customer_id' => $theirs->id]);
        QueueTicket::factory()->for($barber1)->number(1)
            ->forDate(now()->subDay()->toDateString())
            ->create(['customer_id' => $yesterdays->id]);

        $response = $this->actingAs($barber1)->get('/queue-tickets');

        $response->assertOk();
        $response->assertSee('عميل النهاردة');
        $response->assertDontSee('عميل الحلاق التاني');
        $response->assertDontSee('عميل امبارح');
    }

    public function test_index_is_display_only_and_carries_no_phase_six_actions(): void
    {
        $barber = User::factory()->create();
        QueueTicket::factory()->for($barber)->number(3)->create();

        $response = $this->actingAs($barber)->get('/queue-tickets');

        // The interactive hall screen is Phase 6 — nothing here may act on a coupon.
        $response->assertOk();
        $response->assertDontSee('ابدأ الحلاقة');
        $response->assertDontSee('نادي اللي بعده');
        $response->assertDontSee('فاتورة');
    }

    public function test_barber_can_take_a_coupon_with_no_customer_data_at_all(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', ['number' => 7]);

        $response->assertRedirect('/queue-tickets');
        $response->assertSessionHas('status');
        $response->assertSessionHas('printable_ticket');

        $this->assertDatabaseHas('queue_tickets', [
            'user_id' => $barber->id,
            'number' => 7,
            'customer_id' => null,
            'status' => QueueTicketStatus::Waiting->value,
            'queue_date' => now()->toDateString(),
            'serving_started_at' => null,
            'notified_at' => null,
        ]);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_duplicate_number_is_rejected_while_the_coupon_is_still_waiting(): void
    {
        $barber = User::factory()->create();
        QueueTicket::factory()->for($barber)->number(5)->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', ['number' => 5]);

        $response->assertSessionHasErrors('number');
        $this->assertDatabaseCount('queue_tickets', 1);
    }

    public function test_duplicate_number_is_rejected_while_the_coupon_is_serving(): void
    {
        $barber = User::factory()->create();
        QueueTicket::factory()->for($barber)->number(5)->serving()->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', ['number' => 5]);

        $response->assertSessionHasErrors('number');
        $this->assertDatabaseCount('queue_tickets', 1);
    }

    public function test_number_becomes_available_again_once_the_coupon_is_completed(): void
    {
        $barber = User::factory()->create();
        QueueTicket::factory()->for($barber)->number(5)->completed()->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', ['number' => 5]);

        $response->assertRedirect('/queue-tickets');
        $response->assertSessionHasNoErrors();

        // Both coupons coexist on number 5 — that is exactly why there is no DB
        // unique index on (user_id, queue_date, number).
        $this->assertDatabaseCount('queue_tickets', 2);
        $this->assertSame(2, QueueTicket::where('number', 5)->count());
    }

    public function test_number_becomes_available_again_once_the_coupon_is_cancelled(): void
    {
        $barber = User::factory()->create();
        QueueTicket::factory()->for($barber)->number(5)->cancelled()->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', ['number' => 5]);

        $response->assertRedirect('/queue-tickets');
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('queue_tickets', 2);
    }

    public function test_the_same_number_is_allowed_for_two_barbers_on_the_same_day(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        QueueTicket::factory()->for($barber1)->number(4)->create();

        $response = $this->actingAs($barber2)->post('/queue-tickets', ['number' => 4]);

        $response->assertRedirect('/queue-tickets');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('queue_tickets', [
            'user_id' => $barber2->id,
            'number' => 4,
        ]);
        $this->assertDatabaseCount('queue_tickets', 2);
    }

    public function test_the_same_number_is_allowed_again_on_a_different_day(): void
    {
        $barber = User::factory()->create();

        // Still waiting, but from yesterday: numbering restarts at 1 every morning.
        QueueTicket::factory()->for($barber)->number(1)
            ->forDate(now()->subDay()->toDateString())
            ->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', ['number' => 1]);

        $response->assertRedirect('/queue-tickets');
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('queue_tickets', 2);
    }

    public function test_barber_cannot_print_another_barbers_coupon(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        $ticket = QueueTicket::factory()->for($barber1)->number(2)->create();

        $response = $this->actingAs($barber2)->get("/queue-tickets/{$ticket->id}/print");

        $response->assertForbidden();
    }

    public function test_printing_a_coupon_returns_a_pdf(): void
    {
        $barber = User::factory()->create();
        $ticket = QueueTicket::factory()->for($barber)->number(12)->create();

        $response = $this->actingAs($barber)->get("/queue-tickets/{$ticket->id}/print");

        $response->assertOk();
        $this->assertStringContainsString(
            'application/pdf',
            (string) $response->headers->get('content-type'),
        );
    }

    public function test_number_is_required_and_must_be_a_positive_integer(): void
    {
        $barber = User::factory()->create();

        $this->actingAs($barber)->post('/queue-tickets', [])
            ->assertSessionHasErrors('number');

        $this->actingAs($barber)->post('/queue-tickets', ['number' => 'عشرة'])
            ->assertSessionHasErrors('number');

        $this->actingAs($barber)->post('/queue-tickets', ['number' => 0])
            ->assertSessionHasErrors('number');

        $this->assertDatabaseCount('queue_tickets', 0);
    }

    public function test_a_coupon_with_a_name_only_creates_a_customer(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', [
            'number' => 1,
            'customer_name' => 'عميل جديد',
        ]);

        $response->assertRedirect('/queue-tickets');

        $this->assertDatabaseHas('customers', [
            'user_id' => $barber->id,
            'name' => 'عميل جديد',
            'phone' => null,
        ]);

        $customer = Customer::where('name', 'عميل جديد')->firstOrFail();

        $this->assertDatabaseHas('queue_tickets', [
            'number' => 1,
            'customer_id' => $customer->id,
        ]);
    }

    public function test_a_coupon_phone_is_normalized_to_e164_on_the_new_customer(): void
    {
        $barber = User::factory()->create();

        $this->actingAs($barber)->post('/queue-tickets', [
            'number' => 1,
            'customer_name' => 'عميل برقم',
            'customer_phone' => '0101 234 5678',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'user_id' => $barber->id,
            'name' => 'عميل برقم',
            'phone' => '+201012345678',
        ]);
    }

    public function test_a_known_phone_links_to_the_existing_customer_instead_of_duplicating(): void
    {
        $barber = User::factory()->create();

        $existing = Customer::create([
            'user_id' => $barber->id,
            'name' => 'محمد القديم',
            'phone' => '+201012345678',
        ]);

        // Same number, typed in local format and under a different spelling of the name.
        $this->actingAs($barber)->post('/queue-tickets', [
            'number' => 1,
            'customer_name' => 'محمد',
            'customer_phone' => '01012345678',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('queue_tickets', [
            'user_id' => $barber->id,
            'number' => 1,
            'customer_id' => $existing->id,
        ]);
    }

    public function test_a_phone_belonging_to_the_other_barber_does_not_get_linked(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();

        Customer::create([
            'user_id' => $barber2->id,
            'name' => 'عميل الحلاق التاني',
            'phone' => '+201012345678',
        ]);

        $this->actingAs($barber1)->post('/queue-tickets', [
            'number' => 1,
            'customer_name' => 'عميلي أنا',
            'customer_phone' => '01012345678',
        ])->assertSessionHasNoErrors();

        // A separate record under barber1 — the lists are never shared.
        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('customers', [
            'user_id' => $barber1->id,
            'name' => 'عميلي أنا',
            'phone' => '+201012345678',
        ]);
    }

    public function test_a_phone_without_a_name_is_rejected(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', [
            'number' => 1,
            'customer_phone' => '01012345678',
        ]);

        $response->assertSessionHasErrors('customer_name');
        $this->assertDatabaseCount('queue_tickets', 0);
    }

    public function test_a_non_egyptian_phone_is_rejected(): void
    {
        $barber = User::factory()->create();

        $response = $this->actingAs($barber)->post('/queue-tickets', [
            'number' => 1,
            'customer_name' => 'عميل',
            'customer_phone' => '+15551234567',
        ]);

        $response->assertSessionHasErrors('customer_phone');
        $this->assertDatabaseCount('queue_tickets', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_the_create_form_suggests_the_number_after_the_highest_used_today(): void
    {
        $barber = User::factory()->create();

        QueueTicket::factory()->for($barber)->number(1)->create();
        QueueTicket::factory()->for($barber)->number(2)->completed()->create();
        QueueTicket::factory()->for($barber)->number(3)->serving()->create();

        // NOT 2, even though 2 is free again: coupons display in ascending order, so
        // handing out 2 now would seat this customer ahead of the one waiting on 3.
        $this->assertSame(4, app(QueueTicketService::class)->suggestNextNumber($barber));

        $response = $this->actingAs($barber)->get('/queue-tickets/create');

        $response->assertOk();
        $response->assertSee('value="4"', false);
    }

    public function test_the_suggested_number_restarts_at_one_each_day(): void
    {
        $barber = User::factory()->create();
        $other = User::factory()->create();

        // Yesterday reached 30, and the other barber is on 12 today — neither counts.
        QueueTicket::factory()->for($barber)->number(30)
            ->forDate(now()->subDay()->toDateString())->create();
        QueueTicket::factory()->for($other)->number(12)->create();

        $this->assertSame(1, app(QueueTicketService::class)->suggestNextNumber($barber));
    }

    public function test_a_freed_number_can_still_be_typed_in_even_though_it_is_not_suggested(): void
    {
        $barber = User::factory()->create();

        QueueTicket::factory()->for($barber)->number(1)->completed()->create();
        QueueTicket::factory()->for($barber)->number(2)->create();

        // The default would be 3, but reuse of 1 is explicitly allowed (REQUIREMENTS §4).
        $this->assertSame(3, app(QueueTicketService::class)->suggestNextNumber($barber));

        $this->actingAs($barber)->post('/queue-tickets', ['number' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, QueueTicket::where('number', 1)->count());
    }

    public function test_queue_date_is_stored_as_a_bare_date_not_a_datetime(): void
    {
        $barber = User::factory()->create();

        $this->actingAs($barber)->post('/queue-tickets', ['number' => 1])
            ->assertSessionHasNoErrors();

        // Read the raw column, bypassing the model. Eloquent's plain 'date' cast writes
        // "2026-08-25 00:00:00" here: MySQL truncates it to fit the DATE column, SQLite
        // keeps it verbatim — and that silently broke every queue_date equality
        // comparison, so the whole queue looked empty on SQLite only.
        $this->assertSame(now()->toDateString(), DB::table('queue_tickets')->value('queue_date'));

        // Still a Carbon on the way out, which is what the views rely on.
        $this->assertSame(now()->toDateString(), QueueTicket::sole()->queue_date->toDateString());
    }

    public function test_the_service_reports_availability_per_barber_and_per_day(): void
    {
        $barber1 = User::factory()->create();
        $barber2 = User::factory()->create();
        $service = app(QueueTicketService::class);

        QueueTicket::factory()->for($barber1)->number(9)->create();

        $this->assertFalse($service->isNumberAvailable($barber1, 9));
        $this->assertTrue($service->isNumberAvailable($barber2, 9));
        $this->assertTrue($service->isNumberAvailable($barber1, 9, now()->addDay()->toDateString()));
        $this->assertTrue($service->isNumberAvailable($barber1, 10));
    }
}
