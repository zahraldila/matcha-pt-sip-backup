<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\SessionModel;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
            $t->string('hari_buka')->nullable();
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
        Schema::create('tb_session', function ($t) {
            $t->id('session_id');
            $t->unsignedBigInteger('host_user_id');
            $t->unsignedBigInteger('sport_id');
            $t->unsignedBigInteger('venue_id');
            $t->string('nama_session');
            $t->string('scoring_system');
            $t->string('waktu_session')->nullable();
            $t->dateTime('datetime');
            $t->string('status_session');
            $t->string('jumlah_pemain')->nullable();
            $t->string('jenis_permainan');
            $t->string('share_token')->nullable();
            $t->string('active_round')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_session_court', function ($t) {
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('court_id');
        });
        Schema::create('tb_player', function ($t) {
            $t->id('player_id');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('nama');
            $t->string('gender')->nullable();
            $t->string('level')->nullable();
            $t->float('rating')->nullable();
            $t->string('no_hp')->nullable();
            $t->string('email')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_session_player', function ($t) {
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('player_id');
        });
        Schema::create('tb_drawing', function ($t) {
            $t->id('drawing_id');
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('match_format_id');
            $t->date('tanggal_drawing')->nullable();
            $t->time('jam_drawing')->nullable();
            $t->timestamps();
        });
        Schema::create('tb_match_format', function ($t) {
            $t->id('match_format_id');
            $t->string('nama_format')->nullable();
        });
        Schema::create('tb_match', function ($t) {
            $t->id('match_id');
            $t->unsignedBigInteger('drawing_id');
            $t->timestamps();
        });
        (require database_path('migrations/2026_12_01_000000_create_tb_reservasi_tables.php'))->up();
        (require database_path('migrations/2026_12_01_000001_add_booking_fields_to_tb_session.php'))->up();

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

        $this->get('/owner?tab=kalender&tanggal='.$this->date)->assertOk()->assertSee('Kevin')->assertSee('Court 1');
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

    public function test_schedule_reports_blocked_and_past_slot_status(): void
    {
        $this->travelTo(today()->setTime(10, 30));
        $today = today()->toDateString();
        $this->actingAs($this->owner)->post('/owner/bookings', [
            'court_id' => $this->court->court_id, 'tanggal' => $today, 'jam' => [15], 'tipe' => 'blokir',
        ])->assertSessionHasNoErrors();

        $slots = collect($this->getJson("/courts/{$this->court->court_id}/jadwal?tanggal={$today}")->json('slots'))->keyBy('jam');
        $this->assertSame('lewat', $slots[9]['status']);
        $this->assertSame('blokir', $slots[15]['status']);
        $this->assertSame('tersedia', $slots[16]['status']);
    }

    public function test_venue_photo_update_keeps_only_already_stored_photos(): void
    {
        Venue::where('venue_id', $this->court->venue_id)->update(['foto' => 'https://cdn.test/a.jpg']);

        $this->actingAs($this->owner)->post("/venues/{$this->court->venue_id}/photos", [
            'existing_photos' => ['https://cdn.test/a.jpg', "x');document.title='pwn';//"],
        ])->assertRedirect();

        $this->assertSame('https://cdn.test/a.jpg', Venue::find($this->court->venue_id)->foto);
    }

    public function test_venue_photo_limit_counts_kept_and_new_photos(): void
    {
        $stored = array_map(fn ($i) => "https://cdn.test/{$i}.jpg", range(1, 11));
        Venue::where('venue_id', $this->court->venue_id)->update(['foto' => implode(', ', $stored)]);

        $this->actingAs($this->owner)->from("/venues/{$this->court->venue_id}")->followingRedirects()
            ->post("/venues/{$this->court->venue_id}/photos", [
                'existing_photos' => $stored,
                'new_photos' => [
                    UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg'),
                    UploadedFile::fake()->create('b.jpg', 10, 'image/jpeg'),
                ],
            ])->assertSee('Maksimal 12 foto per venue.');

        $this->assertSame(implode(', ', $stored), Venue::find($this->court->venue_id)->foto);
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

    public function test_every_owner_dashboard_tab_renders(): void
    {
        $this->book($this->player, [8]);
        Booking::sole()->update(['status_pembayaran' => 'lunas', 'tanggal' => today()->toDateString()]);

        foreach (['ringkasan', 'kalender', 'booking', 'lapangan', 'pelanggan', 'pendapatan'] as $tab) {
            $this->actingAs($this->owner)->get("/owner?tab={$tab}")->assertOk()->assertSee('Court 1');
        }
        $this->get('/owner?tab=pelanggan')->assertSee('Kevin');
        $this->get('/owner?tab=pendapatan')->assertSee('Rp 150.000');
    }

    public function test_owner_reschedules_booking_and_can_keep_its_own_slot(): void
    {
        $this->book($this->player, [8, 9]);
        $booking = Booking::sole();

        $bookedTotal = (int) $booking->total_harga;
        $this->court->update(['harga_per_jam' => (int) $this->court->harga_per_jam + 55000]);

        $this->actingAs($this->owner)->getJson("/courts/{$this->court->court_id}/jadwal?tanggal={$this->date}&booking={$booking->booking_id}")
            ->assertJsonPath('slots.2.milik_saya', true);
        $this->post("/owner/bookings/{$booking->booking_id}/reschedule", ['tanggal' => $this->date, 'jam' => [9, 10]])->assertSessionHasNoErrors();
        $this->assertSame([9, 10], $booking->fresh()->hours());
        $this->assertSame($bookedTotal, (int) $booking->fresh()->total_harga, 'Reschedule memakai harga per jam saat booking dibuat.');

        $otherOwner = User::create(['nama' => 'Lain', 'email' => 'lain@t.id', 'role' => 'venue_owner']);
        $this->actingAs($otherOwner)->post("/owner/bookings/{$booking->booking_id}/reschedule", ['tanggal' => $this->date, 'jam' => [14]])->assertNotFound();
        $this->actingAs($otherOwner)->getJson("/courts/{$this->court->court_id}/jadwal?tanggal={$this->date}&booking={$booking->booking_id}")
            ->assertJsonPath('slots.3.milik_saya', false);
    }

    public function test_owner_updates_court_price_and_operating_hours_from_dashboard(): void
    {
        $venueId = $this->court->venue_id;
        $this->actingAs($this->owner)->post("/owner/courts/{$this->court->court_id}/harga", ['harga_per_jam' => 200000])->assertSessionHasNoErrors();
        $this->post("/owner/venues/{$venueId}/jam", ['jam_buka' => 8, 'jam_tutup' => 24, 'hari_buka' => 'Setiap Hari (Senin - Minggu)'])->assertSessionHasNoErrors();
        $this->assertSame('08:00 - 00:00 WIB', Venue::find($venueId)->jam_operasional);
        $this->get('/owner?tab=lapangan')->assertOk()->assertSee('Simpan Jam');

        $this->book($this->player, [7])->assertSessionHasErrors();
        $this->book($this->player, [23])->assertSessionHasNoErrors();
        $this->assertSame(200000, (int) Booking::sole()->total_harga);

        $this->actingAs($this->owner)->post("/owner/venues/{$venueId}/jam", ['jam_buka' => 10, 'jam_tutup' => 9])->assertSessionHasErrors('jam_tutup');
        $this->post("/owner/venues/{$venueId}/jam", ['jam_buka' => 9, 'jam_tutup' => 21])->assertSessionHas('success');
        $this->assertSame('Setiap Hari (Senin - Minggu)', Venue::find($venueId)->hari_buka, 'Tanpa hari_buka, hari buka lama tetap.');

        $otherOwner = User::create(['nama' => 'Lain', 'email' => 'lain@t.id', 'role' => 'venue_owner']);
        $this->actingAs($otherOwner)->post("/owner/courts/{$this->court->court_id}/harga", ['harga_per_jam' => 1])->assertNotFound();
        $this->actingAs($otherOwner)->post("/owner/venues/{$venueId}/jam", ['jam_buka' => 1, 'jam_tutup' => 2])->assertNotFound();
    }

    public function test_venue_owner_home_redirects_to_owner_dashboard(): void
    {
        $this->actingAs($this->owner)->get('/')->assertRedirect(route('owner.dashboard'));
    }

    private function kegiatan(Booking $booking, array $extra = [])
    {
        return $this->post('/games/schedule', $extra + [
            'booking_id' => $booking->booking_id,
            'nama_session' => 'Mabar Pagi',
            'jenis_kegiatan' => 'Sparring',
            'sport_id' => DB::table('tb_sport')->value('sport_id'),
            'jumlah_pemain' => 4,
            'include_host_as_player' => '0',
        ]);
    }

    public function test_host_creates_activity_from_booking_with_booking_time_and_court(): void
    {
        DB::table('tb_sport')->insert(['nama_sport' => 'Padel']);
        $this->player->update(['is_host' => true]);
        $this->book($this->player, [8, 9]);
        $booking = Booking::sole();

        $this->get('/bookings')->assertOk()->assertSee('Buat kegiatan dari booking')->assertSee('onclick="openKegiatan(this)"', false);
        $this->get('/games')->assertOk()->assertDontSee('Mabar Pagi'); // daftar sudah ter-cache sebelum kegiatan dibuat

        // Input venue/tanggal/jam dari form diabaikan; semuanya diambil dari booking.
        $this->kegiatan($booking, ['tanggal' => today()->addDays(9)->toDateString(), 'jam' => '20:00', 'venue_id' => 999])
            ->assertSessionHasNoErrors();
        $this->get('/games')->assertOk()->assertSee('Mabar Pagi');

        $session = SessionModel::sole();
        $this->assertSame($booking->booking_id, (int) $session->booking_id);
        $this->assertSame('Sparring', $session->jenis_kegiatan);
        $this->assertSame("{$this->date} 08:00:00", $session->datetime->format('Y-m-d H:i:s'));
        $this->assertSame('08:00 WIB (2 Jam)', $session->waktu_session);
        $this->assertSame([$this->court->court_id], $session->courts()->pluck('tb_court.court_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(0, $session->players()->count()); // hanya penyelenggara

        $this->kegiatan($booking)->assertSessionHasErrors('booking_id');
        $this->get('/bookings')->assertSee('Lihat Kegiatan');

        $other = User::create(['nama' => 'Devina', 'email' => 'dev@t.id', 'is_host' => true]);
        $this->actingAs($other);
        $this->kegiatan($booking)->assertSessionHasErrors('booking_id');
        $this->assertSame(1, SessionModel::count());
    }

    public function test_booking_reschedule_and_cancel_update_the_activity(): void
    {
        DB::table('tb_sport')->insert(['nama_sport' => 'Padel']);
        $this->player->update(['is_host' => true]);
        $this->book($this->player, [8, 9]);
        $booking = Booking::sole();
        $this->kegiatan($booking, ['include_host_as_player' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1, SessionModel::sole()->players()->count());

        $this->post("/bookings/{$booking->booking_id}/reschedule", ['tanggal' => $this->date, 'jam' => [15, 16, 17]])->assertSessionHasNoErrors();
        $session = SessionModel::sole();
        $this->assertSame("{$this->date} 15:00:00", $session->datetime->format('Y-m-d H:i:s'));
        $this->assertSame('15:00 WIB (3 Jam)', $session->waktu_session);

        $this->post("/bookings/{$booking->booking_id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('Cancelled', $session->fresh()->status_session);
    }
}
