@extends('layouts.app')

@section('title', $order->order_number.' — '.config('app.name'))

@section('content')
<div class="container-page pt-6">
    <div class="mx-auto max-w-4xl">
        <nav class="flex items-center gap-2 text-sm text-ink-500" aria-label="Breadcrumb">
            <a href="{{ route('orders.index') }}" class="hover:text-brand-700">Pesanan</a>
            <span class="text-ink-300">/</span>
            <b class="font-semibold text-ink-700">{{ $order->order_number }}</b>
        </nav>

        <header class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="text-xs font-bold uppercase tracking-wide text-brand-600">Pesanan / {{ $order->ordered_at->format('d.m.Y') }}</span>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink-900">{{ $order->order_number }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('orders.invoice', $order) }}" target="_blank" rel="noopener"
                   class="rounded-full border border-ink-200 bg-white px-4 py-1.5 text-sm font-medium text-ink-800 transition hover:border-ink-900">
                    Cetak Invoice
                </a>
                <x-status-badge :status="$order->status" class="!px-3.5 !py-1.5 !text-sm" />
            </div>
        </header>

        {{-- Stepper Status Pesanan (Tokopedia / Shopee Style) --}}
        @php
            $currentStatus = $order->status;
            $steps = [
                ['pending', 'Menunggu Bayar', 'i-clock'],
                ['processing', 'Diproses Penjual', 'i-package'],
                ['shipped', 'Sedang Dikirim', 'i-truck'],
                ['completed', 'Pesanan Selesai', 'i-check-circle'],
            ];
            $statusIndex = match ($currentStatus) {
                'pending' => 0,
                'processing' => 1,
                'shipped' => 2,
                'completed' => 3,
                default => -1,
            };
        @endphp
        @if ($statusIndex >= 0)
            <div class="mt-5 rounded-2xl border border-ink-100 bg-white p-4 shadow-card sm:p-5">
                <ol class="flex items-center justify-between gap-2 text-xs font-semibold">
                    @foreach ($steps as $i => [$code, $label, $icon])
                        @php
                            $isDone = $statusIndex >= $i;
                            $isCurrent = $statusIndex === $i;
                        @endphp
                        <li class="flex flex-1 items-center gap-2 {{ $isDone ? ($isCurrent ? 'text-brand-600 font-bold' : 'text-emerald-600') : 'text-ink-400' }}">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs transition {{ $isDone ? ($isCurrent ? 'bg-ink-900 text-white ring-4 ring-brand-100' : 'bg-emerald-600 text-white') : 'bg-ink-100 text-ink-400' }}">
                                <svg class="h-4 w-4"><use href="#{{ $icon }}"/></svg>
                            </span>
                            <span class="hidden sm:inline truncate">{{ $label }}</span>
                        </li>
                        @if ($i < count($steps) - 1)
                            <div class="h-0.5 flex-1 transition {{ $statusIndex > $i ? 'bg-emerald-500' : 'bg-ink-200' }}"></div>
                        @endif
                    @endforeach
                </ol>
            </div>
        @endif

        @if ($errors->has('review') || $errors->has('items.*') || $errors->has('reorder'))
            <p class="mt-4 rounded-xl bg-danger-500/10 px-4 py-3 text-sm text-danger-600" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_320px]">
            <section class="space-y-5">
                @if ($order->status === 'cancelled')
                    <div class="rounded-2xl border border-danger-500/20 bg-danger-500/5 p-4 text-xs text-ink-700">
                        <strong class="font-bold text-danger-600">Pesanan dibatalkan</strong>
                        <p class="mt-0.5">Stok barang dan kuota voucher sudah dikembalikan.</p>
                    </div>
                @endif

                {{-- Kartu Instruksi Pembayaran (Tokopedia / Shopee Style) --}}
                @if (in_array($order->payment_method, ['bank_transfer', 'transfer']) && $order->status === 'pending')
                    <div class="rounded-2xl border border-brand-200 bg-gradient-to-br from-brand-50/80 to-white p-5 shadow-card">
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-900 text-white">
                                    <svg class="h-5 w-5"><use href="#i-credit-card"/></svg>
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-ink-900">Instruksi Pembayaran Transfer Bank</h3>
                                    <p class="text-xs text-ink-500">Silakan transfer sesuai nominal total di bawah</p>
                                </div>
                            </div>
                            <span class="hidden shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-700 sm:inline-block">Belum Dibayar</span>
                        </div>

                        <div class="mt-4 rounded-xl border border-brand-200/70 bg-white p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-400">Bank Central Asia (BCA) Virtual Account</span>
                                    <div class="mt-1 font-mono text-lg font-semibold tracking-wider text-brand-700">8801 2345 6789 00</div>
                                    <p class="text-[11px] text-ink-500">a.n. PT VinzyPlay Indonesia</p>
                                </div>
                                <button type="button" data-copy-voucher="88012345678900"
                                        class="rounded-full border border-brand-300 bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 transition hover:bg-ink-900 hover:text-white">
                                    Salin Rekening
                                </button>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between text-xs text-ink-600">
                            <span>Total yang harus dibayar:</span>
                            <strong class="font-mono text-base font-semibold text-ink-900">Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
                        </div>

                        {{-- Tombol Simulasi Pembayaran (Mode Demo / Sandbox) --}}
                        <div class="mt-4 rounded-xl border border-dashed border-brand-300 bg-brand-50/50 p-3.5">
                            <p class="flex items-center gap-1.5 text-[11px] font-semibold text-brand-700">
                                <svg class="h-3.5 w-3.5"><use href="#i-bolt"/></svg>
                                Mode Demo / Sandbox
                            </p>
                            <p class="mt-0.5 text-[11px] text-ink-500">Tidak perlu transfer sungguhan. Klik tombol di bawah untuk mensimulasikan pembayaran yang berhasil.</p>
                            <form method="POST" action="{{ route('orders.simulatePayment', $order) }}" class="mt-2.5"
                                  onsubmit="return confirm('Simulasikan pembayaran Virtual Account sebagai BERHASIL? Pesanan akan otomatis ditandai LUNAS.');">
                                @csrf
                                <button type="submit"
                                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 active:scale-[0.99]">
                                    <svg class="h-4.5 w-4.5"><use href="#i-check-circle"/></svg>
                                    Bayar &amp; Tandai Lunas (Simulasi)
                                </button>
                            </form>
                        </div>
                    </div>
                @elseif ($order->payment_method === 'qris' && $order->status === 'pending')
                    {{-- Kartu Pembayaran QRIS (simulasi) --}}
                    <div class="rounded-2xl border border-brand-200 bg-gradient-to-br from-brand-50/80 to-white p-5 shadow-card">
                        <div class="flex items-center justify-between gap-2.5">
                            <div>
                                <h3 class="text-sm font-bold text-ink-900">Pembayaran QRIS</h3>
                                <p class="text-xs text-ink-500">
                                    @if ($order->isQrisExpired())
                                        Kode QR sudah kedaluwarsa pada {{ $order->qrisExpiresAt()->translatedFormat('d M Y, H:i') }}.
                                    @else
                                        Bayar sebelum {{ $order->qrisExpiresAt()->translatedFormat('d M Y, H:i') }}.
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-700">
                                {{ $order->isQrisExpired() ? 'Kedaluwarsa' : 'Belum Dibayar' }}
                            </span>
                        </div>

                        <div class="mt-3 flex items-center justify-between text-xs text-ink-600">
                            <span>Total yang harus dibayar:</span>
                            <strong class="font-mono text-base font-semibold text-ink-900">Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
                        </div>

                        @if ($order->isQrisExpired())
                            <p class="mt-4 rounded-xl bg-amber-50 p-3.5 text-xs text-amber-800">Pesanan ini tidak bisa dibayar lagi. Batalkan pesanan ini lalu buat pesanan baru.</p>
                        @else
                            <div class="mt-4 flex justify-center rounded-xl border border-brand-200/70 bg-white p-4" role="img" aria-label="Kode QR simulasi untuk pesanan {{ $order->order_number }}">
                                {!! $order->qrisQrSvg() !!}
                            </div>

                            <div class="mt-4 rounded-xl border border-dashed border-brand-300 bg-brand-50/50 p-3.5">
                                <p class="flex items-center gap-1.5 text-[11px] font-semibold text-brand-700">
                                    <svg class="h-3.5 w-3.5"><use href="#i-bolt"/></svg>
                                    Mode Demo / Sandbox
                                </p>
                                <p class="mt-0.5 text-[11px] text-ink-500">Kode QR ini hanya contoh dan tidak bisa dibayar dengan aplikasi sungguhan. Klik tombol di bawah untuk mensimulasikan pembayaran yang berhasil.</p>
                                <form method="POST" action="{{ route('orders.simulatePayment', $order) }}" class="mt-2.5"
                                      onsubmit="return confirm('Simulasikan pembayaran QRIS sebagai BERHASIL? Pesanan akan otomatis ditandai LUNAS.');">
                                    @csrf
                                    <button type="submit"
                                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                                        <svg class="h-4.5 w-4.5"><use href="#i-check-circle"/></svg>
                                        Bayar &amp; Tandai Lunas (Simulasi)
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @elseif (in_array($order->payment_method, ['bank_transfer', 'transfer', 'qris']) && in_array($order->status, ['processing', 'shipped', 'completed']))
                    {{-- Kartu Sukses Pembayaran VA / QRIS --}}
                    <div class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50/80 to-white p-5 shadow-card">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm">
                                <svg class="h-6 w-6"><use href="#i-check-circle"/></svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-emerald-800">Pembayaran {{ $order->payment_method === 'qris' ? 'QRIS' : 'Virtual Account' }} Berhasil</h3>
                                <p class="text-xs text-emerald-700">{{ match ($order->status) { 'processing' => 'Pesanan Anda sudah LUNAS dan sedang diproses penjual.', 'shipped' => 'Pesanan Anda sudah LUNAS dan sedang dalam pengiriman.', default => 'Pesanan Anda sudah LUNAS.' } }}</p>
                            </div>
                        </div>

                        <dl class="mt-4 grid gap-2 rounded-xl border border-emerald-200/70 bg-white p-4 text-xs sm:grid-cols-3">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-400">Status Pembayaran</dt>
                                <dd class="mt-0.5 font-bold text-emerald-700">LUNAS ✓</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-400">Metode</dt>
                                <dd class="mt-0.5 font-bold text-ink-800">{{ $order->payment_method === 'qris' ? 'QRIS' : 'BCA Virtual Account' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-400">Nominal Dibayar</dt>
                                <dd class="mt-0.5 font-mono font-semibold text-ink-900">Rp{{ number_format($order->total, 0, ',', '.') }}</dd>
                            </div>
                        </dl>
                    </div>
                @elseif ($order->payment_method === 'cod' && $order->status !== 'cancelled')
                    <div class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-xs">
                            <svg class="h-5 w-5"><use href="#i-truck"/></svg>
                        </span>
                        <div class="text-xs text-amber-900">
                            <strong class="font-bold">Metode Bayar di Tempat (COD)</strong>
                            <p class="mt-0.5 text-amber-700">Siapkan uang pas sejumlah <b>Rp{{ number_format($order->total, 0, ',', '.') }}</b> saat kurir menyerahkan paket ke alamatmu.</p>
                        </div>
                    </div>
                    @if ($order->status === 'pending')
                        <form method="POST" action="{{ route('orders.simulatePayment', $order) }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                                <svg class="h-4.5 w-4.5"><use href="#i-check-circle"/></svg>
                                Konfirmasi Pesanan COD (Simulasi)
                            </button>
                        </form>
                    @endif
                @endif

                {{-- Toko & barang --}}
                <div class="rounded-2xl border border-ink-100 bg-white p-5 shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ink-100 pb-3">
                        <div class="flex min-w-0 items-center gap-2">
                            <x-logo :wordmark="false" class="[&>svg]:h-6 [&>svg]:w-6" />
                            <h2 class="truncate text-sm font-semibold text-ink-900">{{ config('app.name') }}</h2>
                        </div>
                        <a href="{{ route('home') }}" class="text-xs font-medium text-brand-600 hover:underline">Kunjungi Toko</a>
                    </div>

                    <div class="divide-y divide-ink-100">
                        @foreach ($order->items as $item)
                            <div class="flex gap-3 py-3">
                                @if ($item->product)
                                    <a href="{{ route('products.show', $item->product) }}" class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-ink-50 text-xs font-semibold text-ink-400" tabindex="-1" aria-hidden="true">
                                        @if ($item->product->image_url)
                                            <img src="{{ $item->product->image_url }}" alt="" loading="lazy" class="h-full w-full object-contain p-1 mix-blend-multiply">
                                        @else
                                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($item->product_name, 0, 2)) }}
                                        @endif
                                    </a>
                                @else
                                    <span class="grid h-16 w-16 shrink-0 place-items-center rounded-xl bg-ink-50 text-xs font-semibold text-ink-400">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($item->product_name, 0, 2)) }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    @if ($item->product)
                                        <a href="{{ route('products.show', $item->product) }}" class="line-clamp-2 text-sm font-medium text-ink-900 hover:text-brand-700">{{ $item->product_name }}</a>
                                    @else
                                        <p class="line-clamp-2 text-sm font-medium text-ink-900">{{ $item->product_name }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-ink-400">{{ $item->sku }}</p>
                                    <p class="mt-0.5 text-xs text-ink-500">{{ $item->quantity }} &times; Rp{{ number_format($item->price, 0, ',', '.') }}</p>
                                    @if ($reviews->has($item->product_id))
                                        <p class="mt-1 text-xs font-medium text-amber-600">&#9733; {{ $reviews->get($item->product_id)->rating }} &middot; Sudah dinilai</p>
                                    @endif
                                </div>
                                <p class="shrink-0 text-sm font-semibold tabular-nums text-ink-900">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</p>
                            </div>
                        @endforeach
                    </div>

                    <dl class="mt-4 space-y-2.5 border-t border-ink-100 pt-4 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-500">Subtotal</dt>
                            <dd class="font-semibold text-ink-800">Rp{{ number_format($order->subtotal, 0, ',', '.') }}</dd>
                        </div>
                        @if ((int) $order->discount > 0)
                            <div class="flex justify-between text-success-600">
                                <dt class="font-semibold">Diskon {{ $order->voucher_code }}</dt>
                                <dd class="font-bold">-Rp{{ number_format($order->discount, 0, ',', '.') }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-ink-500">Ongkir</dt>
                            <dd class="font-semibold text-ink-800">{{ (int) $order->shipping_cost === 0 ? 'Gratis' : 'Rp'.number_format($order->shipping_cost, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex items-end justify-between border-t border-ink-100 pt-4">
                        <span class="text-sm font-semibold text-ink-600">Total</span>
                        <strong class="text-xl font-semibold text-ink-900">Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
                    </div>
                </div>

                {{-- Aksi Tahapan Pesanan (Demo Pemrosesan & Pengiriman) --}}
                @if ($order->status === 'processing')
                    <div class="rounded-2xl border border-dashed border-brand-300 bg-brand-50/50 p-4 shadow-card">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-ink-900 text-white">
                                <svg class="h-5 w-5"><use href="#i-package"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-ink-900">Penjual sedang mengemas pesananmu</p>
                                <p class="mt-0.5 text-xs text-ink-500">Mode demo: klik tombol di bawah untuk mensimulasikan penjual menyerahkan paket ke kurir & menerbitkan nomor resi.</p>
                                <form method="POST" action="{{ route('orders.simulateShip', $order) }}" class="mt-2.5"
                                      onsubmit="return confirm('Simulasikan penjual mengirim paket ini ke kurir? Nomor resi akan diterbitkan otomatis.');">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center justify-center gap-2 rounded-full bg-ink-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-ink-700 active:scale-[0.99]">
                                        <svg class="h-4.5 w-4.5"><use href="#i-truck"/></svg>
                                        Kirim Pesanan &amp; Terbitkan Resi (Simulasi)
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @elseif ($order->status === 'shipped')
                    <div class="rounded-2xl border border-dashed border-emerald-300 bg-emerald-50/50 p-4 shadow-card">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                                <svg class="h-5 w-5"><use href="#i-box"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-ink-900">Sudah menerima paketnya?</p>
                                <p class="mt-0.5 text-xs text-ink-500">Konfirmasi jika paket telah tiba dengan aman agar pesanan dinyatakan selesai dan kamu bisa memberi ulasan.</p>
                                <form method="POST" action="{{ route('orders.complete', $order) }}" class="mt-2.5"
                                      onsubmit="return confirm('Konfirmasi bahwa paket sudah kamu terima dengan baik? Pesanan akan ditandai SELESAI.');">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 active:scale-[0.99]">
                                        <svg class="h-4.5 w-4.5"><use href="#i-check-circle"/></svg>
                                        Pesanan Diterima (Selesaikan Pesanan)
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @elseif ($order->status === 'completed')
                    <div class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50/80 to-white p-4 shadow-card">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                                <svg class="h-5 w-5"><use href="#i-star-filled"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-emerald-800">Pesanan Selesai! ⭐</p>
                                <p class="mt-0.5 text-xs text-emerald-700">Terima kasih telah berbelanja. Bagikan pengalamanmu dengan menilai barang yang sudah diterima.</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Status Pengajuan Retur --}}
                @if ($order->return_status)
                    @php
                        $returnTone = [
                            'requested' => 'border-accent-500/30 bg-accent-500/5',
                            'approved' => 'border-emerald-200 bg-emerald-50/60',
                            'rejected' => 'border-danger-500/20 bg-danger-500/5',
                        ][$order->return_status];
                    @endphp
                    <div class="rounded-2xl border {{ $returnTone }} p-4 shadow-card">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-ink-900 text-white">
                                <svg class="h-5 w-5"><use href="#i-package"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-ink-900">{{ $order->returnStatusLabel() }}</p>
                                <p class="mt-0.5 text-xs text-ink-600">
                                    {{ $order->returnReasonLabel() }} · diajukan {{ $order->return_requested_at?->translatedFormat('d M Y, H:i') }}
                                </p>
                                <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-ink-700">{{ $order->return_description }}</p>

                                @if ($order->return_status === 'requested')
                                    <p class="mt-2.5 text-xs text-ink-500">Mode demo: klik tombol di bawah untuk mensimulasikan penjual menyetujui retur dan mengembalikan dana.</p>
                                    <form method="POST" action="{{ route('orders.return.simulate', $order) }}" class="mt-2"
                                          onsubmit="return confirm('Simulasikan penjual menyetujui retur ini?');">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center justify-center gap-2 rounded-full bg-ink-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-ink-700 active:scale-[0.99]">
                                            <svg class="h-4.5 w-4.5"><use href="#i-check-circle"/></svg>
                                            Setujui Retur (Simulasi)
                                        </button>
                                    </form>
                                @elseif ($order->return_status === 'approved')
                                    <p class="mt-2.5 text-xs font-semibold text-emerald-700">Dana Rp{{ number_format($order->total, 0, ',', '.') }} sudah dikembalikan ke metode pembayaranmu (simulasi) pada {{ $order->return_resolved_at?->translatedFormat('d M Y, H:i') }}.</p>
                                @else
                                    <p class="mt-2.5 text-xs font-semibold text-danger-600">Penjual menolak pengajuan ini. Hubungi kami bila kamu butuh bantuan.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Panel Lacak Pengiriman (Tokopedia / Shopee Style) --}}
                @if (in_array($order->status, ['shipped', 'completed']))
                    @php $timeline = $order->trackingTimeline(); @endphp
                    <div class="overflow-hidden rounded-2xl border border-ink-100 bg-white shadow-card" id="lacak">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-100 bg-ink-900 px-5 py-4 text-white">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15">
                                    <svg class="h-5 w-5"><use href="#i-truck"/></svg>
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold">Lacak Pengiriman</h2>
                                    <p class="text-[11px] text-white/80">Riwayat perjalanan paket</p>
                                </div>
                            </div>
                            @if ($order->tracking_number)
                                <button type="button" data-copy-voucher="{{ $order->tracking_number }}"
                                        class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-white/25">
                                    Salin Resi
                                </button>
                            @endif
                        </div>

                        <div class="grid gap-3 border-b border-ink-100 bg-ink-50/60 px-5 py-3.5 text-xs sm:grid-cols-3">
                            <div>
                                <dt class="font-semibold uppercase tracking-wider text-ink-400">Kurir</dt>
                                <dd class="mt-0.5 font-bold text-ink-800">{{ $order->courier ?? 'JNE Regular' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold uppercase tracking-wider text-ink-400">Nomor Resi</dt>
                                <dd class="mt-0.5 font-mono font-bold text-brand-700">{{ $order->tracking_number ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold uppercase tracking-wider text-ink-400">Estimasi Tiba</dt>
                                <dd class="mt-0.5 font-bold text-ink-800">
                                    {{ $order->shipped_at ? $order->shipped_at->copy()->addDays(3)->translatedFormat('d M Y') : '-' }}
                                </dd>
                            </div>
                        </div>

                        {{-- Timeline Riwayat --}}
                        <ol class="space-y-0 px-5 py-5">
                            @foreach (array_reverse($timeline) as $i => $event)
                                @php $isLatest = $i === 0 && $event['done']; @endphp
                                <li class="relative flex gap-3.5 {{ ! $loop->last ? 'pb-5' : '' }}">
                                    {{-- Garis penghubung --}}
                                    @if (! $loop->last)
                                        <span class="absolute left-[13px] top-7 h-full w-0.5 {{ $event['done'] ? 'bg-emerald-500' : 'bg-ink-200' }}"></span>
                                    @endif
                                    <span class="relative z-10 mt-0.5 flex h-6.5 w-6.5 shrink-0 items-center justify-center rounded-full ring-4 {{ $event['done'] ? 'bg-emerald-600 text-white ring-emerald-100' : ($event['current'] ? 'bg-ink-900 text-white ring-brand-100' : 'bg-ink-200 text-white ring-ink-50') }}">
                                        <svg class="h-3.5 w-3.5"><use href="#i-check"/></svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-xs font-bold {{ $event['done'] ? 'text-ink-900' : 'text-ink-400' }}">{{ $event['title'] }}</p>
                                            @if ($isLatest)
                                                <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[9px] font-semibold uppercase text-white">Terbaru</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-[11px] leading-relaxed {{ $event['done'] ? 'text-ink-500' : 'text-ink-300' }}">{{ $event['desc'] }}</p>
                                        @if ($event['time'])
                                            <p class="mt-0.5 text-[10px] font-semibold text-ink-400">{{ $event['time'] }} WIB</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </section>

            <aside class="h-fit rounded-2xl border border-ink-100 bg-white p-5 shadow-card">
                <h2 class="text-base font-semibold text-ink-900">Informasi Pengiriman</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-400">Penerima</dt>
                        <dd class="mt-0.5 font-semibold text-ink-800">{{ $order->customer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-400">Telepon</dt>
                        <dd class="mt-0.5 font-semibold text-ink-800">{{ $order->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-400">Alamat</dt>
                        <dd class="mt-0.5 leading-relaxed text-ink-700">{{ $order->fullAddress() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-400">Pengiriman</dt>
                        <dd class="mt-0.5 font-semibold text-ink-800">{{ \App\Support\CartCalculator::shippingLabel($order->shipping_method ?? 'regular') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-ink-400">Pembayaran</dt>
                        <dd class="mt-0.5 font-semibold text-ink-800">{{ $order->paymentLabel() }}</dd>
                    </div>
                    @if ($order->notes)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-ink-400">Catatan</dt>
                            <dd class="mt-0.5 leading-relaxed text-ink-700">{{ $order->notes }}</dd>
                        </div>
                    @endif
                </dl>

                @php
                    $reviewable = $isBuyer && $order->status === 'completed' ? $order->items->filter(fn ($item) => $item->product) : collect();
                    $hasUnreviewed = $reviewable->contains(fn ($item) => ! $reviews->has($item->product_id));
                @endphp
                @if ($reviewable->isNotEmpty())
                    <button type="button" onclick="document.getElementById('review-order-{{ $order->id }}').showModal()"
                            class="mt-5 w-full rounded-xl bg-ink-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-ink-700">
                        {{ $hasUnreviewed ? 'Beri Ulasan' : 'Ubah Ulasan' }}
                    </button>
                @endif

                @if ($isBuyer && in_array($order->status, ['completed', 'cancelled'], true))
                    <form method="POST" action="{{ route('orders.reorder', $order) }}" class="mt-2.5">
                        @csrf
                        <button type="submit" class="w-full rounded-xl border border-ink-200 px-4 py-2.5 text-sm font-semibold text-ink-800 transition hover:border-ink-900">Beli Lagi</button>
                    </form>
                @endif

                @if ($isBuyer && $order->isReturnable())
                    <button type="button" onclick="document.getElementById('return-order-{{ $order->id }}').showModal()"
                            class="mt-2.5 w-full rounded-xl border border-ink-200 px-4 py-2.5 text-sm font-semibold text-ink-800 transition hover:border-ink-900">
                        Ajukan Retur
                    </button>
                    <p class="mt-1.5 text-center text-xs text-ink-400">Bisa diajukan sampai {{ $order->returnDeadline()->translatedFormat('d M Y') }}</p>
                @endif

                @if ($order->isCancellable())
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-5"
                          onsubmit="return confirm('Batalkan pesanan ini? Stok dan voucher akan dikembalikan.');">
                        @csrf
                        <button type="submit" class="w-full rounded-xl border border-danger-500/40 px-4 py-2.5 text-sm font-semibold text-danger-600 transition hover:bg-danger-500/5">
                            Batalkan Pesanan
                        </button>
                    </form>
                @endif

                <a href="{{ route('orders.index') }}" class="mt-5 block rounded-xl border border-ink-200 px-4 py-2.5 text-center text-sm font-semibold text-ink-600 transition hover:border-brand-300 hover:text-brand-700">
                    &larr; Semua pesanan
                </a>
            </aside>
        </div>

        @if ($isBuyer && $order->isReturnable())
            @include('orders.partials.return-dialog', ['order' => $order])
        @endif

        @if ($reviewable->isNotEmpty())
            @include('orders.partials.review-dialog', ['order' => $order, 'reviews' => $reviews])
        @endif
    </div>
</div>
@endsection
