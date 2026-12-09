<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MetodeBayar;
use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;
use App\Exceptions\CourtClosedException;
use App\Exceptions\InvalidTransitionException;
use App\Exceptions\SlotConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookingRequest;
use App\Http\Requests\Admin\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\BookingPembayaran;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DTO\NewBooking;
use App\Services\SettingService;
use App\Support\Rupiah;
use App\Support\TimeSlots;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, SettingService $settingService): View
    {
        $this->authorize('viewAny', Booking::class);

        $perPage = in_array((int) $request->query('per_page', 10), [5, 10], true)
            ? (int) $request->query('per_page', 10)
            : 10;

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $pembayaran = (string) $request->query('pembayaran', '');
        $tanggal = (string) $request->query('tanggal', '');
        $urut = (string) $request->query('urut', 'terbaru');

        $query = Booking::query()->with(['lapangan', 'pembayaran']);

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama_pemesan', 'like', "%{$q}%")
                    ->orWhere('no_hp', 'like', "%{$q}%")
                    ->orWhere('kode_booking', 'like', "%{$q}%");
            });
        }

        if ($status !== '' && StatusBooking::tryFrom($status) !== null) {
            $query->where('status_booking', $status);
        }

        if ($pembayaran !== '' && StatusPembayaran::tryFrom($pembayaran) !== null) {
            $query->where('status_pembayaran', $pembayaran);
        }

        if ($tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $query->whereDate('tanggal', $tanggal);
        }

        match ($urut) {
            'terlama' => $query->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            'tanggal_asc' => $query->orderBy('tanggal', 'asc')->orderBy('jam_mulai', 'asc'),
            'tanggal_desc' => $query->orderBy('tanggal', 'desc')->orderBy('jam_mulai', 'desc'),
            'nama_asc' => $query->orderBy('nama_pemesan', 'asc'),
            'biaya_desc' => $query->orderBy('total_harga', 'desc'),
            default => $query->orderBy('created_at', 'desc')->orderBy('id', 'desc'),
        };

        $bookings = $query->paginate($perPage)->withQueryString();
        $lapanganAktif = Lapangan::query()->aktif()->orderBy('kode_lapangan')->get();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'lapanganAktif' => $lapanganAktif,
            'jamBuka' => substr($settingService->get('jam_buka', '08:00'), 0, 5),
            'jamTutup' => substr($settingService->get('jam_tutup', '22:00'), 0, 5),
            'filters' => [
                'q' => $q,
                'status' => $status,
                'pembayaran' => $pembayaran,
                'tanggal' => $tanggal,
                'urut' => $urut,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function scan(): View
    {
        $this->authorize('viewAny', Booking::class);

        return view('admin.bookings.scan');
    }

    public function scanLookup(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $code = strtoupper(trim((string) $request->query('code', '')));

        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Kode booking kosong.']);
        }

        $booking = Booking::query()
            ->with(['lapangan', 'pembayaran'])
            ->where('kode_booking', $code)
            ->first();

        if ($booking === null) {
            return response()->json(['found' => false, 'message' => "Kode {$code} tidak ditemukan."]);
        }

        $this->authorize('view', $booking);

        $isTerminal = in_array(
            $booking->status_booking,
            [StatusBooking::Selesai, StatusBooking::Dibatalkan],
            true,
        );

        return response()->json([
            'found' => true,
            'booking' => [
                'id' => $booking->id,
                'kode_booking' => $booking->kode_booking,
                'nama_pemesan' => $booking->nama_pemesan,
                'no_hp' => $booking->no_hp,
                'catatan' => $booking->catatan ?? '',
                'lapangan' => $booking->lapangan?->nama_lapangan ?? '-',
                'tanggal' => $booking->tanggal->copy()->locale('id')->translatedFormat('l, d F Y'),
                'jam' => substr($booking->jam_mulai, 0, 5).' – '.substr($booking->jam_selesai, 0, 5).' WITA',
                'durasi' => rtrim(rtrim(number_format(TimeSlots::durationHours($booking->jam_mulai, $booking->jam_selesai), 2, ',', '.'), '0'), ',').' jam',
                'total' => (float) $booking->total_harga,
                'dibayar' => (float) $booking->nominal_dibayar,
                'sisa' => $booking->sisaTagihan(),
                'status_booking' => $booking->status_booking->value,
                'status_pembayaran' => $booking->status_pembayaran->value,
                'sumber' => $booking->sumber_booking->value,
                'terminal' => $isTerminal,
                'urls' => [
                    'status' => route('admin.bookings.status', $booking),
                    'payment_record' => route('admin.bookings.payment.record', $booking),
                    'struk' => route('admin.bookings.struk', $booking),
                ],
                'pembayaran' => $booking->pembayaran->map(fn (BookingPembayaran $p): array => [
                    'id' => $p->id,
                    'tanggal' => $p->tanggal->format('d/m/Y H:i'),
                    'nominal' => (float) $p->nominal,
                    'metode' => $p->metode_bayar->value,
                    'catatan' => $p->catatan ?? '',
                    'petugas' => $p->petugas_nama,
                    'cetak_url' => route('admin.bookings.pembayaran.struk', $p),
                    'public_url' => URL::temporarySignedRoute('booking.pembayaran.struk', now()->addDays(7), ['pembayaran' => $p->id]),
                ])->values(),
            ],
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('create', Booking::class);

        $data = $request->validated();
        /** @var User $actor */
        $actor = Auth::user();

        try {
            $bookingService->create(new NewBooking(
                lapanganId: (int) $data['lapangan_id'],
                tanggal: (string) $data['tanggal'],
                jamMulai: (string) $data['jam_mulai'],
                jamSelesai: (string) $data['jam_selesai'],
                nama: (string) $data['nama_pemesan'],
                noHp: (string) $data['no_hp'],
                source: SumberBooking::Admin,
                statusPembayaran: StatusPembayaran::from((string) $data['status_pembayaran']),
                nominalDibayar: (float) ($data['nominal_dibayar'] ?? 0),
                catatan: $data['catatan'] ?? null,
                dibuatOleh: $actor->nama,
                actorId: $actor->id,
            ));
        } catch (SlotConflictException) {
            return back()->withInput()->withErrors([
                'jam_mulai' => 'Slot waktu sewa bentrok dengan booking yang sudah ada!',
            ]);
        } catch (CourtClosedException $e) {
            return back()->withInput()->withErrors([
                'lapangan_id' => $e->getMessage(),
            ]);
        }

        return redirect()->route('admin.bookings.index')->with('success', 'Booking walk-in berhasil ditambahkan.');
    }

    public function update(UpdateBookingRequest $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('update', $booking);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $bookingService->update($booking, $request->validated(), $actor);
        } catch (SlotConflictException) {
            return back()->withInput()->withErrors([
                'jam_mulai' => 'Slot waktu sewa bentrok dengan booking yang sudah ada!',
            ]);
        } catch (CourtClosedException|InvalidTransitionException $e) {
            return back()->withInput()->withErrors([
                'booking' => $e->getMessage(),
            ]);
        }

        return back()->with('success', "Booking {$booking->kode_booking} berhasil diperbarui.");
    }

    public function transition(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('transition', $booking);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusBooking::class)],
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $target = StatusBooking::from((string) $validated['status']);
            $bookingService->transition($booking, $target, $actor);
        } catch (InvalidTransitionException $e) {
            abort(422, $e->getMessage());
        }

        return back()->with('success', "Status booking {$booking->kode_booking} berhasil diperbarui.");
    }

    public function updatePayment(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('updatePayment', $booking);

        $validated = $request->validate([
            'status_pembayaran' => ['required', Rule::enum(StatusPembayaran::class)],
            'nominal_dibayar' => ['nullable', 'numeric', 'min:0'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $status = StatusPembayaran::from((string) $validated['status_pembayaran']);
        $nominal = isset($validated['nominal_dibayar']) ? (float) $validated['nominal_dibayar'] : null;

        $bookingService->updatePayment($booking, $status, $nominal, $actor);

        return back()->with('success', "Pembayaran booking {$booking->kode_booking} berhasil diperbarui.");
    }

    public function recordPayment(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('updatePayment', $booking);

        $validated = $request->validate([
            'nominal' => ['required', 'numeric', 'min:0.01'],
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
            'catatan' => ['nullable', 'string', 'max:255'],
            'aksi' => ['nullable', Rule::in(['simpan', 'simpan_cetak'])],
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        $pembayaran = $bookingService->recordPayment(
            $booking,
            (float) $validated['nominal'],
            MetodeBayar::from((string) $validated['metode_bayar']),
            $validated['catatan'] ?? null,
            $actor,
        );

        $message = 'Pembayaran Rp '.Rupiah::format($pembayaran->nominal)." untuk booking {$booking->kode_booking} berhasil dicatat.";

        if (($validated['aksi'] ?? 'simpan') === 'simpan_cetak') {
            return redirect()
                ->route('admin.bookings.pembayaran.struk', $pembayaran)
                ->with('success', $message);
        }

        return back()->with('success', $message);
    }

    public function struk(Booking $booking, SettingService $settingService): View
    {
        $this->authorize('view', $booking);
        $booking->load(['lapangan', 'pembayaran.user']);

        return view('receipts.booking', [
            'booking' => $booking,
            'settings' => $settingService->all(),
        ]);
    }

    public function paymentReceipt(BookingPembayaran $pembayaran, SettingService $settingService): View
    {
        $pembayaran->load(['booking.lapangan', 'booking.pembayaran', 'user']);
        $this->authorize('view', $pembayaran->booking);

        $urutan = $pembayaran->booking->pembayaran
            ->search(fn (BookingPembayaran $item): bool => $item->id === $pembayaran->id);

        return view('receipts.kuitansi', [
            'pembayaran' => $pembayaran,
            'booking' => $pembayaran->booking,
            'urutan' => $urutan === false ? 1 : $urutan + 1,
            'settings' => $settingService->all(),
        ]);
    }
}
