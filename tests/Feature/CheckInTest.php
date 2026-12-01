<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SendGuestInvitation;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => Role::Admin]);
    }

    private function petugas(): User
    {
        return User::factory()->create(['role' => Role::Petugas]);
    }

    private function event(array $attributes = []): Event
    {
        return Event::create(array_merge([
            'name' => 'Seminar Teknologi',
            'event_date' => today()->toDateString(),
            'location' => 'Aula Utama',
        ], $attributes));
    }

    private function attend(Event $event, Guest $guest): Attendance
    {
        $event->guests()->attach($guest->id);

        return Attendance::where('event_id', $event->id)
            ->where('guest_id', $guest->id)
            ->firstOrFail();
    }

    public function test_valid_token_checks_the_guest_in(): void
    {
        $event = $this->event();
        $guest = Guest::create(['name' => 'Siti Aminah']);
        $attendance = $this->attend($event, $guest);

        $this->actingAs($this->petugas())
            ->postJson(route('petugas.scan.store', $event), ['token' => $attendance->qr_token])
            ->assertOk()
            ->assertJson(['status' => 'valid', 'guest' => 'Siti Aminah']);

        $this->assertNotNull($attendance->fresh()->checked_in_at);
    }

    public function test_second_scan_reports_already_checked_in_and_keeps_the_first_time(): void
    {
        $event = $this->event();
        $guest = Guest::create(['name' => 'Budi Santoso']);
        $attendance = $this->attend($event, $guest);
        $user = $this->petugas();

        $this->actingAs($user)
            ->postJson(route('petugas.scan.store', $event), ['token' => $attendance->qr_token])
            ->assertJson(['status' => 'valid']);

        $firstCheckIn = $attendance->fresh()->checked_in_at;

        $this->actingAs($user)
            ->postJson(route('petugas.scan.store', $event), ['token' => $attendance->qr_token])
            ->assertJson(['status' => 'already']);

        $this->assertEquals($firstCheckIn, $attendance->fresh()->checked_in_at);
    }

    public function test_token_from_another_event_is_reported_as_wrong_event(): void
    {
        $event = $this->event();
        $otherEvent = $this->event(['name' => 'Gala Dinner']);
        $guest = Guest::create(['name' => 'Rina']);
        $this->attend($otherEvent, $guest);

        $foreignToken = Attendance::where('event_id', $otherEvent->id)->firstOrFail()->qr_token;

        $this->actingAs($this->petugas())
            ->postJson(route('petugas.scan.store', $event), ['token' => $foreignToken])
            ->assertOk()
            ->assertJson(['status' => 'wrong_event']);
    }

    public function test_unknown_token_is_invalid(): void
    {
        $event = $this->event();

        $this->actingAs($this->petugas())
            ->postJson(route('petugas.scan.store', $event), ['token' => 'tidak-ada-token-ini'])
            ->assertOk()
            ->assertJson(['status' => 'invalid']);
    }

    public function test_regenerating_the_qr_invalidates_the_old_token(): void
    {
        $event = $this->event();
        $guest = Guest::create(['name' => 'Dewi']);
        $attendance = $this->attend($event, $guest);
        $oldToken = $attendance->qr_token;
        $user = $this->petugas();

        $this->actingAs($this->admin())
            ->post(route('admin.events.guests.qr', [$event, $guest]))
            ->assertRedirect();

        $newToken = $attendance->fresh()->qr_token;
        $this->assertNotSame($oldToken, $newToken);

        $this->actingAs($user)
            ->postJson(route('petugas.scan.store', $event), ['token' => $oldToken])
            ->assertJson(['status' => 'invalid']);

        $this->actingAs($user)
            ->postJson(route('petugas.scan.store', $event), ['token' => $newToken])
            ->assertJson(['status' => 'valid']);
    }

    public function test_scan_outside_the_event_date_requires_confirmation_first(): void
    {
        $event = $this->event(['event_date' => today()->addDay()->toDateString()]);
        $guest = Guest::create(['name' => 'Agus']);
        $attendance = $this->attend($event, $guest);
        $user = $this->petugas();

        $this->actingAs($user)
            ->postJson(route('petugas.scan.store', $event), ['token' => $attendance->qr_token])
            ->assertJson(['status' => 'date_warning', 'requires_confirmation' => true]);

        $this->assertNull($attendance->fresh()->checked_in_at);

        $this->actingAs($user)
            ->postJson(route('petugas.scan.store', $event), [
                'token' => $attendance->qr_token,
                'confirm_outside_date' => true,
            ])
            ->assertJson(['status' => 'valid']);

        $this->assertNotNull($attendance->fresh()->checked_in_at);
    }

    public function test_guest_without_email_is_skipped_when_sending_invitations(): void
    {
        Queue::fake();

        $event = $this->event();
        $withEmail = Guest::create(['name' => 'Punya Email', 'email' => 'tamu@example.test']);
        $withoutEmail = Guest::create(['name' => 'Tanpa Email']);

        $this->attend($event, $withEmail);
        $this->attend($event, $withoutEmail);

        $this->actingAs($this->admin())
            ->post(route('admin.events.invitations.store', $event), ['mode' => 'unsent'])
            ->assertRedirect();

        Queue::assertPushed(SendGuestInvitation::class, 1);
    }

    public function test_duplicate_guest_email_is_rejected(): void
    {
        Guest::create(['name' => 'Pertama', 'email' => 'sama@example.test']);

        $this->actingAs($this->admin())
            ->post(route('admin.guests.store'), [
                'name' => 'Kedua',
                'email' => 'sama@example.test',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_petugas_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('admin.events.index'))
            ->assertForbidden();

        $this->actingAs($this->petugas())
            ->get(route('admin.guests.index'))
            ->assertForbidden();
    }

    public function test_guest_attached_to_an_event_cannot_be_deleted(): void
    {
        $event = $this->event();
        $guest = Guest::create(['name' => 'Terikat']);
        $this->attend($event, $guest);

        $this->actingAs($this->admin())
            ->delete(route('admin.guests.destroy', $guest))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('guests', ['id' => $guest->id]);
    }

    public function test_event_with_guests_cannot_be_deleted(): void
    {
        $event = $this->event();
        $guest = Guest::create(['name' => 'Hadir']);
        $this->attend($event, $guest);

        $this->actingAs($this->admin())
            ->delete(route('admin.events.destroy', $event))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_guests_must_be_logged_in_to_reach_the_scanner(): void
    {
        $event = $this->event();

        $this->get(route('petugas.scan.show', $event))->assertRedirect(route('login'));
    }
}
