{{-- Jendela pengajuan retur pesanan selesai. Butuh $order. --}}
<dialog id="return-order-{{ $order->id }}" aria-labelledby="return-title-{{ $order->id }}"
        class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-ink-900/50">
    <form method="POST" action="{{ route('orders.return', $order) }}">
        @csrf
        <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-ink-100 bg-white px-5 py-4">
            <div class="min-w-0">
                <h2 id="return-title-{{ $order->id }}" class="text-base font-semibold text-ink-900">Ajukan Retur</h2>
                <p class="truncate font-mono text-xs text-ink-500">{{ $order->order_number }}</p>
            </div>
            <button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-ink-500 hover:bg-ink-50 hover:text-ink-900">
                <svg class="h-5 w-5" aria-hidden="true"><use href="#i-close"/></svg>
            </button>
        </header>

        <div class="space-y-4 px-5 py-4">
            @if ($errors->return->any())
                <p class="rounded-xl bg-danger-500/10 px-4 py-3 text-sm text-danger-600" role="alert">{{ $errors->return->first() }}</p>
            @endif

            <fieldset>
                <legend class="text-sm font-semibold text-ink-900">Alasan retur</legend>
                <div class="mt-2 space-y-2">
                    @foreach (\App\Models\Order::RETURN_REASONS as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm text-ink-800 transition hover:border-ink-400 has-[:checked]:border-ink-900 has-[:checked]:bg-ink-50">
                            <input type="radio" name="return_reason" value="{{ $value }}" required @checked(old('return_reason') === $value)
                                   class="h-4 w-4 accent-ink-900">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="return-description-{{ $order->id }}" class="text-sm font-semibold text-ink-900">Ceritakan masalahnya</label>
                <textarea id="return-description-{{ $order->id }}" name="return_description" rows="4" required minlength="10" maxlength="1000"
                          placeholder="Contoh: pintu mobil patah saat paket dibuka."
                          class="mt-2 w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20">{{ old('return_description') }}</textarea>
            </div>

            <p class="text-xs text-ink-500">Batas pengajuan {{ $order->returnDeadline()?->translatedFormat('d M Y, H:i') }}. Bila disetujui, dana Rp{{ number_format($order->total, 0, ',', '.') }} dikembalikan penuh (simulasi).</p>
        </div>

        <footer class="sticky bottom-0 flex justify-end gap-2.5 border-t border-ink-100 bg-white px-5 py-4">
            <button type="button" onclick="this.closest('dialog').close()"
                    class="rounded-xl border border-ink-200 px-4 py-2.5 text-sm font-semibold text-ink-700 transition hover:border-ink-900">Batal</button>
            <button type="submit"
                    class="rounded-xl bg-ink-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-ink-700">Kirim Pengajuan</button>
        </footer>
    </form>
</dialog>

@if ($errors->return->any())
    <script>document.getElementById('return-order-{{ $order->id }}').showModal();</script>
@endif
