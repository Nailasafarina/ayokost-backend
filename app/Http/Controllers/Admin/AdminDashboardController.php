<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Kost;
use App\Models\ShippingOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'totalKosts' => Kost::count(),
            'activeBookings' => Booking::whereIn('status', ['active', 'lunas'])->count(),
            'totalRevenue' => Transaction::where('status', 'paid')->sum('amount'),
            'totalShippings' => ShippingOrder::count(),
            'latestBookings' => Booking::with('kost')->latest()->take(5)->get(),
            'latestTransactions' => Transaction::with('booking.kost')->latest()->take(5)->get(),
        ]);
    }

    public function kosts(): View
    {
        $owners = User::whereIn('role', ['pemilik', 'owner', 'admin'])->get();
        if ($owners->isEmpty()) {
            $owners = User::orderBy('id')->get();
        }

        return view('admin.kosts', [
            'kosts' => Kost::with('owner')->withCount('bookings')->latest()->get(),
            'owners' => $owners,
        ]);
    }

    public function storeKost(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:50'],
            'price_per_month' => ['required', 'integer', 'min:0'],
            'total_rooms' => ['required', 'integer', 'min:1'],
            'available_rooms' => ['required', 'integer', 'min:0'],
            'facilities' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('kosts', 'public');
            $validated['image_url'] = asset('storage/' . $path);
        }

        unset($validated['image']);
        Kost::create($validated);

        return back()->with('success', 'Data kost berhasil ditambahkan ke MySQL.');
    }

    public function updateKost(Request $request, Kost $kost): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:50'],
            'price_per_month' => ['required', 'integer', 'min:0'],
            'total_rooms' => ['required', 'integer', 'min:1'],
            'available_rooms' => ['required', 'integer', 'min:0'],
            'facilities' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('kosts', 'public');
            $validated['image_url'] = asset('storage/' . $path);
        }

        unset($validated['image']);
        $kost->update($validated);

        return back()->with('success', "Data kost {$kost->name} berhasil diperbarui.");
    }

    public function destroyKost(Kost $kost): RedirectResponse
    {
        $kost->delete();

        return back()->with('success', 'Data kost berhasil dihapus.');
    }

    public function bookings(): View
    {
        return view('admin.bookings', [
            'bookings' => Booking::with('kost')->latest()->get(),
            'kosts' => Kost::all(),
        ]);
    }

    public function storeBooking(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kost_id' => ['required', 'exists:kosts,id'],
            'tenant_name' => ['required', 'string', 'max:255'],
            'tenant_email' => ['nullable', 'email'],
            'tenant_phone' => ['nullable', 'string', 'max:30'],
            'room_number' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'monthly_price' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:pending,active,completed,cancelled'],
        ]);

        Booking::create($validated);

        return back()->with('success', 'Data penyewa berhasil ditambahkan.');
    }

    public function destroyBooking(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return back()->with('success', 'Data penyewa berhasil dihapus.');
    }

    public function transactions(): View
    {
        return view('admin.transactions', [
            'transactions' => Transaction::with('booking.kost')->latest()->get(),
            'bookings' => Booking::with('kost')->latest()->get(),
        ]);
    }

    public function markTransactionPaid(Transaction $transaction): RedirectResponse
    {
        $transaction->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return back()->with('success', "Transaksi {$transaction->order_id} berhasil ditandai LUNAS.");
    }

    public function shipping(): View
    {
        return view('admin.shipping', [
            'orders' => ShippingOrder::with('booking.kost')->latest()->get(),
            'bookings' => Booking::with('kost')->latest()->get(),
        ]);
    }

    public function storeShipping(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'sender_name' => ['required', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'item_description' => ['required', 'string', 'max:255'],
            'origin_city' => ['required', 'string', 'max:100'],
            'destination_city' => ['required', 'string', 'max:100'],
            'courier' => ['required', 'in:jne,pos,tiki'],
            'weight_gram' => ['required', 'integer', 'min:100'],
        ]);

        $kg = max(1, (int) ceil($validated['weight_gram'] / 1000));
        $cost = match ($validated['courier']) {
            'jne' => 18000 * $kg,
            'pos' => 15000 * $kg,
            'tiki' => 17000 * $kg,
        };

        ShippingOrder::create([
            ...$validated,
            'service' => 'REG',
            'cost' => $cost,
            'etd' => '2-3 hari',
            'tracking_number' => strtoupper($validated['courier']) . '-AYK-' . now()->format('Ymd') . strtoupper(Str::random(4)),
            'status' => 'shipped',
        ]);

        return back()->with('success', 'Pengiriman ekspedisi berhasil dibuat.');
    }

    public function users(): View
    {
        return view('admin.users', [
            'users' => User::withCount('kosts')->latest()->get(),
        ]);
    }
}
