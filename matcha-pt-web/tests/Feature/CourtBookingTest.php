<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CourtBookingTest extends TestCase
{
    private User $owner;

    private User $player;

    private Court $court;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('tb_user', function ($t) {
            $t->id('user_id');
            $t->string('nama')->default('User');
            $t->string('no_hp')->nullable();
            $t->string('email')->unique();
            $t->string('password')->default('x');
            $t->string('role')->default('member');
            $t->boolean('is_host')->default(false);
            $t->text('foto')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_sport', function ($t) {
            $t->id('sport_id');
            $t->string('nama_sport');
        });
        Schema::create('tb_venue', function ($t) {
            $t->id('venue_id');
            $t->unsignedBigInteger('owner_user_id')->nullable();
            $t->string('nama_venue');
            $t->string('alamat')->nullable();
            $t->text('foto')->nullable();
            $t->string('kota')->nullable();
            $t->string('jam_operasional')->nullable();
            $t->string('no_whatsapp')->nullable();
            $t->string('jenis_permukaan')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_court', function ($t) {
            $t->id('court_id');
            $t->unsignedBigInteger('venue_id');
            $t->unsignedBigInteger('sport_id')->nullable();
            $t->string('nama_court');
            $t->string('status_ketersediaan')->default('Available');
            $t->text('image_url')->nullable();
            $t->string('tipe_court')->nullable();
            $t->decimal('harga_per_jam', 12, 2)->nullable();
            $t->timestamps();
        });
        (require database_path('migrations/2026_12_01_000000_create_tb_reservasi_tables.php'))->up();

        $this->owner = User::create(['nama' => 'Anun', 'email' => 'owner@t.id', 'role' => 'venue_owner']);
        $this->player = User::create(['nama' => 'Kevin', 'email' => 'kevin@t.id', 'no_hp' => '0812']);
        $venue = Venue::create(['owner_user_id' => $this->owner->user_id, 'nama_venue' => 'Arena', 'jam_operasional' => '06:00 - 23:00 WIB']);
        $this->court = Court::create(['venue_id' => $venue->venue_id, 'nama_court' => 'Court 1', 'harga_per_jam' => 150000]);
        $this->date = today()->addDays(3)->toDateString();
    }

    private function book(User $user, array $jam, ?string $date = null)
    {
        return $this->actingAs($user)->post('/bookings', [
            'court_id' => $this->court->court_id,
            'tanggal' => $date ?? $this->date,
            'jam' => $jam,
        ]);
    }

    public function test_user_books_multiple_non_consecutive_slots_in_one_booking(): void
    {
        $this->book($this->player, [8, 9, 13])->assertRedirect('/bookings')->assertSessionHasNoErrors();

        $booking = Booking::with('slots')->sole();
        $this->assertSame([8, 9, 13], $booking->hours());
        $this->assertSame(450000, (int) $booking->total_harga);
        $this->assertSame('08:00 - 10:00, 13:00 - 14:00', $booking->hoursLabel());
        $this->assertMatchesRegularExpression('/^MTC-[A-Z0-9]{6}$/', $booking->kode_booking);

        $slots = collect($this->getJson("/courts/{$this->court->court_id}/jadwal?tanggal={$this->date}")->json('slots'))->keyBy('jam');
        $this->assertFalse($slots[9]['tersedia']);
        $this->assertTrue($slots[10]['tersedia']);
        $this->assertArrayNotHasKey('nama', $slots[9]); // privasi: nama pemesan tidak bocor

        $this->get('/bookings')->assertOk()->assertSee($booking->kode_booking)->assertSee('Ubah Jadwal');
        $this->get("/venues/{$this->court->venue_id}")->assertOk()->assertSee('Konfirmasi Booking');
    }

    public function test_overlapping_slot_is_rejected_and_nothing_partial_is_saved(): void
    {
        $this->book($this->player, [8, 9]);
        $other = User::create(['nama' => 'Devina', 'email' => 'dev@t.id']);

        $this->book($other, [9, 10])->assertSessionHasErrors('jam');
        $this->assertSame(1, Booking::count());
        $this->assertSame(2, BookingSlot::count()); // slot 10 tidak ikut tersimpan
    }

    public function test_database_unique_index_blocks_concurrent_double_booking(): void
    {
        $this->expectException(ValidationException::class);
        $service = app(BookingService::class);
        $service->create($this->court, $this->date, [10], ['tipe' => 'user']);
        // Pemanggilan kedua melewati validasi aplikasi yang sama, seperti request paralel; index unik yang menolak.
        $service->create($this->court, $this->date, [10], ['tipe' => 'user']);
    }

    public function test_cancel_reopens_slot_and_reschedule_moves_slots(): void
    {
        $this->book($this->player, [8, 9]);
        $booking = Booking::sole();

        $this->post("/bookings/{$booking->booking_id}/reschedule", ['tanggal' => $this->date, 'jam' => [9, 15]])->assertSessionHasNoErrors();
        $this->assertSame([9, 15], $booking->fresh()->hours());

        $this->post("/bookings/{$booking->booking_id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $booking->fresh()->status);

        $other = User::create(['nama' => 'Gisel', 'email' => 'gisel@t.id']);
        $this->book($other, [9, 15])->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::count());
    }

    public function test_user_payment_confirmation_and_owner_marks_paid(): void
    {
        $this->book($this->player, [8]);
        $booking = Booking::sole();

        $this->post("/bookings/{$booking->booking_id}/bayar");
        $this->assertSame('menunggu_konfirmasi', $booking->fresh()->status_pembayaran);

        $this->actingAs($this->owner)->post("/owner/bookings/{$booking->booking_id}/pembayaran", ['status_pembayaran' => 'lunas'])->assertSessionHasNoErrors();
        $this->assertSame('lunas', $booking->fresh()->status_pembayaran);

        $this->get('/owner?tanggal='.$this->date)->assertOk()->assertSee('Kevin')->assertSee('Jadwal Court 1');
    }

    public function test_owner_blocks_slot_and_adds_manual_booking(): void
    {
        $this->actingAs($this->owner)->post('/owner/bookings', [
            'court_id' => $this->court->court_id, 'tanggal' => $this->date, 'jam' => [11], 'tipe' => 'blokir',
        ])->assertSessionHasNoErrors();
        $this->post('/owner/bookings', [
            'court_id' => $this->court->court_id, 'tanggal' => $this->date, 'jam' => [12], 'tipe' => 'manual', 'nama_pemesan' => 'Rizky',
        ])->assertSessionHasNoErrors();

        $this->book($this->player, [11])->assertSessionHasErrors('jam');
        $this->book($this->player, [12])->assertSessionHasErrors('jam');
    }

    public function test_access_is_scoped_to_owner_and_booker(): void
    {
        $this->book($this->player, [8]);
        $booking = Booking::sole();

        $otherOwner = User::create(['nama' => 'Lain', 'email' => 'lain@t.id', 'role' => 'venue_owner']);
        $this->actingAs($otherOwner)->post("/owner/bookings/{$booking->booking_id}/cancel")->assertNotFound();
        $this->actingAs($otherOwner)->post("/bookings/{$booking->booking_id}/cancel")->assertNotFound();
        $this->actingAs($this->player)->get('/owner')->assertForbidden();
        $this->assertSame('aktif', $booking->fresh()->status);
    }
}
