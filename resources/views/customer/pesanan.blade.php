@extends('customer.template')

@section('content')
<div class="container py-4">

    <h3 class="mb-4 text-center fw-bold">🔍 Cek Status Pesanan Anda</h3>

    {{-- Form Pencarian --}}
    <div class="card shadow-sm p-4 mb-4" style="border-radius: 16px;">
        <form action="{{ route('pesanan.search') }}" method="POST">
            @csrf
            <label class="fw-semibold mb-2">Masukkan ID Pesanan</label>
            <div class="input-group">
                <input type="text" name="order_id" class="form-control form-control-lg"
                    placeholder="Contoh: ORD-123456"
                    value="{{ request('order_id') }}">
                <button class="btn btn-primary btn-lg px-4" type="submit">Cari</button>
            </div>
        </form>
    </div>

    {{-- Jika Pesanan Ditemukan --}}
    @if($transaction)
        <div class="card shadow-lg p-4" style="border-radius: 18px;">
            <h4 class="fw-bold mb-3">📦 Ringkasan Pesanan</h4>

            <div class="mb-3">
                <span class="fw-semibold">Order ID:</span>
                <span class="text-primary fw-bold">{{ $transaction->order_id }}</span>
            </div>

            <div class="mb-3">
                <span class="fw-semibold">Total Pembayaran:</span>
                <span class="fw-bold">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
            </div>

            <div class="mb-3">
                <span class="fw-semibold">Metode Pembayaran:</span>
                <span class="badge bg-info text-dark">{{ strtoupper($transaction->payment_method) }}</span>
            </div>

            <div class="mb-3">
                <span class="fw-semibold">Status Pembayaran:</span>
                @if($transaction->payment_status == 'paid')
                    <span class="badge bg-success">Sudah Dibayar</span>
                @elseif($transaction->payment_status == 'unpaid')
                    <span class="badge bg-warning text-dark">Belum Dibayar</span>
                @else
                    <span class="badge bg-secondary">{{ $transaction->payment_status }}</span>
                @endif
            </div>

            <div class="mb-3">
                <span class="fw-semibold">Status Pesanan:</span>
                @if($transaction->status == 'processing')
                    <span class="badge bg-primary">Sedang Diproses</span>
                @elseif($transaction->status == 'done')
                    <span class="badge bg-success">Selesai</span>
                @elseif($transaction->status == 'cancel')
                    <span class="badge bg-danger">Dibatalkan</span>
                @else
                    <span class="badge bg-secondary">Pending</span>
                @endif
            </div>

            <hr>

            <div class="text-center">
                <p class="text-muted">Jika membutuhkan bantuan, hubungi admin.</p>
            </div>
        </div>

    @elseif(request()->isMethod('post'))
        {{-- Jika data tidak ditemukan --}}
        <div class="alert alert-danger mt-3">
            ❌ Pesanan tidak ditemukan. Periksa kembali ID Pesanan Anda.
        </div>
    @endif

</div>
@endsection
