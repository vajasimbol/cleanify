<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DriverOrderController extends Controller
{
    public function index()
    {
        $driver = Auth::guard('driver')->user();

        // Jika driver offine → tidak tampilkan order apapun
        if (!$driver->is_online) {
            $orders = collect(); // return list kosong
            return view('driver.orders.index', compact('orders'));
        }

        // Jika driver online → tampilkan order pending
        $orders = Order::with('customer', 'laundry')
            ->where('status', 'pending')
            ->get();

        // Hitung jarak & harga sesuai jarak customer → laundry
        foreach ($orders as $order) {

            if (
                $order->customer->latitude &&
                $order->customer->longitude &&
                $order->laundry->latitude &&
                $order->laundry->longitude
            ) {
                $order->distance_km = $this->calculateDistance(
                    $order->laundry->latitude,
                    $order->laundry->longitude,
                    $order->customer->latitude,
                    $order->customer->longitude
                );

                // Atur harga berdasarkan jarak
                if ($order->distance_km < 3) {
                    $order->delivery_price = 9000;
                } elseif ($order->distance_km < 5) {
                    $order->delivery_price = 12000;
                } else {
                    $order->delivery_price = 15000;
                }

                // Harga total = harga laundry + ongkir
                $order->total_price = $order->total_price + $order->delivery_price;
            } else {

                $order->distance_km = 0;
                $order->delivery_price = 0;
            }
        }

        return view('driver.orders.index', compact('orders'));
    }


    /**
     * Hitung jarak antara dua koordinat (km) menggunakan Haversine formula
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c; // km
    }


    public function take($orderId)
    {
        /** @var Driver $driver */
        $driver = Auth::guard('driver')->user();

        /** CEGAH DRIVER AMBIL ORDER LEBIH DARI 1 */
        if ($driver->current_order_id !== null) {
            return back()->with('error', 'Selesaikan order sebelumnya sebelum mengambil order baru.');
        }

        /** @var Order $order */
        $order = Order::findOrFail($orderId);

        // Pastikan order belum diambil driver lain
        if ($order->driver_id !== null) {
            return back()->with('error', 'Order sudah diambil driver lain.');
        }

        // Assign driver ke order
        $order->driver_id = $driver->id;
        $order->status = 'on_the_way'; // status yang benar, bukan delivered
        $order->save();

        // Simpan current order di driver
        $driver->current_order_id = $order->id;
        $driver->save();

        return redirect()->route('driver.order.map', $order->id);
    }

    public function showMap($orderId)
    {
        $order = Order::with('customer')->findOrFail($orderId);
        $driver = Auth::guard('driver')->user();

        return view('driver.orders.map', compact('order', 'driver'));
    }
    // Halaman Aktif: menampilkan order sedang dijalankan dan map (Leaflet nanti)
    public function active()
    {
        $driver = Auth::guard('driver')->user();

        // Ambil order yang sedang diambil (status on_the_way)
        $currentOrder = $driver->currentOrder;

        return view('driver.orders.active', compact('currentOrder'));
    }

    // Halaman Profil: info driver
    public function profile()
    {
        $driver = Auth::guard('driver')->user();
        return view('driver.orders.profile', compact('driver'));
    }
}
