@extends('driver.template')

@section('content')
    @php
        $driver = auth()->guard('driver')->user();
    @endphp

    {{-- Jika driver offline --}}
    @if($driver->is_online == 0)
        <div class="text-center mt-5">
            <i class="bi bi-wifi-off text-danger" style="font-size: 60px"></i>
            <h4 class="fw-bold mt-3">Anda Sedang Offline</h4>
            <p class="text-muted">Aktifkan status online untuk mulai menerima order.</p>
        </div>
    @else
        {{-- Jika driver online, tampilkan order --}}
        <h4 class="fw-bold mb-3">Order Menunggu</h4>

        @forelse($orders as $order)
            <div class="card mb-3 shadow-sm border-0">
                <div class="card-body">

                    <h5 class="fw-bold mb-1">
                        antar ke {{ $order->laundry->business_name ?? 'Cleanify' }}
                    </h5>

                    <p class="text-muted small mb-1">
                        <i class="bi bi-person"></i> {{ $order->customer->name }}
                    </p>

                    <p class="mb-2">
                        <i class="bi bi-geo-alt"></i>
                        {{ $order->address }}
                    </p>

                    <p class="mb-2">
                        <i class="bi bi-signpost-split"></i>
                        Jarak: {{ number_format($order->distance_km, 2) }} km
                    </p>

                    <p class="mb-2 text-success">
                        <i class="bi bi-cash"></i>
                        Ongkir: Rp {{ number_format($order->delivery_price) }}
                    </p>

                    <h5 class="text-primary mb-3">
                        Total: Rp {{ number_format($order->total_price) }}
                    </h5>

                    <form action="{{ route('driver.orders.take', $order->id) }}" method="POST">
                        @csrf
                        <button class="btn btn-primary w-100 py-2">
                            Ambil Order
                        </button>
                    </form>

                </div>
            </div>
        @empty
            <div class="text-center mt-5 text-muted">
                <i class="bi bi-clipboard-x" style="font-size: 48px"></i>
                <p class="mt-2">Belum ada order menunggu...</p>
            </div>
        @endforelse

    @endif
@endsection
