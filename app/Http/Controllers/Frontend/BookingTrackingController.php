<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\BookingStateException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\LookupBookingRequest;
use App\Http\Requests\Public\StorePaymentRequest;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\KosSettings;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Halaman status pesanan untuk penyewa (dibuka via signed URL), form
 * konfirmasi pembayaran, dan pencarian pesanan dengan kode + nomor WA.
 */
class BookingTrackingController extends Controller
{
    public function __construct(private readonly BookingService $service) {}

    public function show(Booking $booking): View
    {
        $booking->load(['property', 'room', 'roomType', 'latestPayment', 'invoices']);

        return view('frontend.tracking', [
            'booking' => $booking,
            'waBooking' => WhatsApp::bookingToOwner($booking),
            'waPayment' => $booking->latestPayment ? WhatsApp::paymentToOwner($booking, $booking->latestPayment) : null,
            'paymentInstructions' => (string) KosSettings::get('payment_instructions'),
            'paymentMethods' => config('kos.payment_methods'),
            'paymentUrl' => $booking->paymentUrl(),
        ]);
    }

    public function storePayment(StorePaymentRequest $request, Booking $booking): RedirectResponse
    {
        try {
            $this->service->submitPayment($booking, $request->safe()->except('proof'), $request->file('proof'));
        } catch (BookingStateException $e) {
            return redirect()->to($booking->trackingUrl())->with('error', $e->getMessage());
        }

        return redirect()->to($booking->trackingUrl())
            ->with('payment_submitted', true)
            ->with('success', 'Konfirmasi pembayaran terkirim. Tekan tombol WhatsApp agar pemilik kos segera memverifikasi.');
    }

    public function lookupForm(): View
    {
        return view('frontend.lookup');
    }

    /** Cari pesanan berdasarkan kode + nomor WA, lalu arahkan ke link bertanda tangan. */
    public function lookup(LookupBookingRequest $request): RedirectResponse
    {
        $booking = Booking::query()
            ->where('code', $request->validated('code'))
            ->where('customer_phone', WhatsApp::normalize($request->validated('phone')))
            ->first();

        if ($booking === null) {
            // Pesan generik: tidak membocorkan apakah kode atau nomornya yang salah.
            return back()->withInput()->withErrors(['code' => 'Pesanan tidak ditemukan. Periksa kembali kode pesanan dan nomor WhatsApp Anda.']);
        }

        return redirect()->to($booking->trackingUrl());
    }
}
