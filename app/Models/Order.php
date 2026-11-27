<?php

namespace App\Models;

use App\Notifications\OrderReceipt;
use App\Notifications\OrderStatusChanged;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class Order extends Model
{
    public const STATUSES = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

    public const QRIS_VALID_HOURS = 24;

    public const RETURN_WINDOW_DAYS = 7;

    public const RETURN_REASONS = [
        'damaged' => 'Barang rusak',
        'wrong_item' => 'Barang tidak sesuai pesanan',
        'incomplete' => 'Barang kurang atau tidak lengkap',
        'not_as_described' => 'Tidak sesuai deskripsi',
    ];

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'phone',
        'address',
        'province',
        'city',
        'district',
        'postal_code',
        'shipping_method',
        'notes',
        'payment_method',
        'voucher_id',
        'voucher_code',
        'courier',
        'tracking_number',
        'subtotal',
        'discount',
        'shipping_cost',
        'total',
        'status',
        'ordered_at',
        'shipped_at',
        'completed_at',
        'return_status',
        'return_reason',
        'return_description',
        'return_requested_at',
        'return_resolved_at',
    ];

    protected static function booted(): void
    {
        static::updated(function (Order $order) {
            if (! $order->wasChanged('status')) {
                return;
            }

            // Begitu pembayaran lunas, struk langsung dikirim (menggantikan email "sedang diproses").
            if ($order->justPaid()) {
                DB::afterCommit(fn () => $order->notifyCustomer(new OrderReceipt($order)));
            } elseif (in_array($order->status, ['processing', 'shipped', 'cancelled'], true)) {
                DB::afterCommit(fn () => $order->notifyCustomer(new OrderStatusChanged($order)));
            }
        });
    }

    /**
     * Transfer/QRIS lunas saat masuk "processing"; COD lunas saat pesanan selesai diterima.
     */
    private function justPaid(): bool
    {
        return $this->payment_method === 'cod'
            ? $this->status === 'completed'
            : $this->status === 'processing' && $this->getOriginal('status') === 'pending';
    }

    /**
     * Email yang gagal terkirim tidak boleh menggagalkan perubahan status.
     */
    private function notifyCustomer(Notification $notification): void
    {
        try {
            $this->user?->notify($notification);
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'integer',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'ordered_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'return_requested_at' => 'datetime',
            'return_resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function fullAddress(): string
    {
        return collect([$this->address, $this->district, $this->city, $this->province, $this->postal_code])
            ->filter()
            ->implode(', ');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLabel(): string
    {
        return [
            'pending' => 'Menunggu',
            'processing' => 'Diproses',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ][$this->status] ?? $this->status;
    }

    public function paymentLabel(): string
    {
        return match ($this->payment_method) {
            'cod' => 'Bayar di tempat',
            'qris' => 'QRIS',
            default => 'Transfer bank',
        };
    }

    /**
     * Pembeli hanya bisa membatalkan sebelum paket diserahkan ke kurir.
     */
    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'processing'], true);
    }

    /**
     * Batalkan pesanan sekaligus kembalikan stok dan kuota voucher yang terpakai.
     *
     * @return bool false bila status pesanan sudah final
     */
    public function cancel(): bool
    {
        $cancelled = DB::transaction(function () {
            $order = self::query()->with('items')->lockForUpdate()->findOrFail($this->id);

            if (in_array($order->status, ['completed', 'cancelled'], true)) {
                return false;
            }

            foreach ($order->items as $item) {
                Product::query()->find($item->product_id)?->increment('stock', $item->quantity);
            }

            $voucher = $order->voucher_id ? Voucher::query()->find($order->voucher_id) : null;
            if ($voucher && $voucher->used_count > 0) {
                $voucher->decrement('used_count');
            }

            $order->update(['status' => 'cancelled']);

            return true;
        });

        $this->refresh();

        return $cancelled;
    }

    /**
     * Serahkan paket ke kurir: terbitkan nomor resi bila belum ada.
     */
    public function markShipped(): void
    {
        $this->update([
            'status' => 'shipped',
            'courier' => $this->courier ?? ($this->shipping_method === 'express' ? 'JNE YES (Kilat)' : 'JNE Regular'),
            'tracking_number' => $this->tracking_number ?? 'VP-JNE-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
            'shipped_at' => $this->shipped_at ?? now(),
        ]);
    }

    /**
     * Retur bisa diajukan sekali, paling lambat RETURN_WINDOW_DAYS hari setelah pesanan selesai.
     */
    public function isReturnable(): bool
    {
        return $this->status === 'completed'
            && $this->return_status === null
            && $this->completed_at !== null
            && $this->returnDeadline()->isFuture();
    }

    public function returnDeadline(): ?CarbonInterface
    {
        return $this->completed_at?->copy()->addDays(self::RETURN_WINDOW_DAYS);
    }

    public function returnStatusLabel(): ?string
    {
        return match ($this->return_status) {
            'requested' => 'Retur diajukan',
            'approved' => 'Retur disetujui',
            'rejected' => 'Retur ditolak',
            default => null,
        };
    }

    public function returnReasonLabel(): ?string
    {
        return self::RETURN_REASONS[$this->return_reason] ?? $this->return_reason;
    }

    /**
     * Putuskan pengajuan retur (approved/rejected).
     *
     * @return bool false bila tidak ada retur yang menunggu keputusan
     */
    public function resolveReturn(string $decision): bool
    {
        $resolved = DB::transaction(function () use ($decision) {
            $order = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($order->return_status !== 'requested') {
                return false;
            }

            $order->update(['return_status' => $decision, 'return_resolved_at' => now()]);

            return true;
        });

        $this->refresh();

        return $resolved;
    }

    public function paymentStatusLabel(): string
    {
        return match (true) {
            $this->status === 'cancelled' => 'Dibatalkan',
            $this->payment_method === 'cod' => $this->status === 'completed' ? 'Lunas' : 'Bayar saat barang diterima',
            $this->status === 'pending' => 'Belum dibayar',
            default => 'Lunas',
        };
    }

    public function qrisExpiresAt(): CarbonInterface
    {
        return $this->ordered_at->copy()->addHours(self::QRIS_VALID_HOURS);
    }

    public function isQrisExpired(): bool
    {
        return $this->qrisExpiresAt()->isPast();
    }

    /**
     * Kode QR simulasi. Isinya sengaja bukan format QRIS asli sehingga aplikasi pembayaran akan menolaknya.
     */
    public function qrisQrSvg(): string
    {
        $renderer = new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString("DEMO-QRIS|{$this->order_number}|{$this->total}");

        return preg_replace('/^<\?xml.*?\?>\s*/', '', $svg);
    }

    /**
     * Timeline pelacakan kurir bertahap ala Tokopedia / Shopee.
     *
     * @return array<int, array{step: string, title: string, desc: string, time: ?string, done: bool, current: bool}>
     */
    public function trackingTimeline(): array
    {
        $status = $this->status;
        $courier = $this->courier ?? ($this->shipping_method === 'express' ? 'JNE YES (Kilat)' : 'JNE Regular');
        $resi = $this->tracking_number ?? '-';
        $city = $this->city ?? 'alamat tujuan';

        $orderedTime = $this->ordered_at?->translatedFormat('d M Y, H:i') ?? '-';
        $shippedTime = $this->shipped_at?->translatedFormat('d M Y, H:i') ?? ($this->ordered_at ? $this->ordered_at->addHours(4)->translatedFormat('d M Y, H:i') : '-');
        $transitTime = $this->shipped_at ? $this->shipped_at->addHours(8)->translatedFormat('d M Y, H:i') : null;
        $deliveryTime = $this->shipped_at ? $this->shipped_at->addHours(18)->translatedFormat('d M Y, H:i') : null;
        $completedTime = $this->completed_at?->translatedFormat('d M Y, H:i') ?? ($this->shipped_at ? $this->shipped_at->addHours(24)->translatedFormat('d M Y, H:i') : '-');

        $isPending = $status === 'pending';
        $isProcessing = $status === 'processing';
        $isShipped = $status === 'shipped';
        $isCompleted = $status === 'completed';

        return [
            [
                'step' => 'created',
                'title' => 'Pesanan Dibuat',
                'desc' => match (true) {
                    $this->payment_method === 'cod' => 'Pesanan COD berhasil dibuat dan menunggu konfirmasi.',
                    $isPending => 'Pesanan berhasil dibuat dan menunggu pembayaran.',
                    $this->payment_method === 'qris' => 'Pembayaran QRIS berhasil diverifikasi.',
                    default => 'Pembayaran Virtual Account berhasil diverifikasi.',
                },
                'time' => $orderedTime,
                'done' => true,
                'current' => $isPending,
            ],
            [
                'step' => 'processing',
                'title' => 'Sedang Dikemas Penjual',
                'desc' => 'VinzyPlay Official Store sedang menyiapkan dan memeriksa kondisi barang sebelum diserahkan ke kurir.',
                'time' => $isPending ? null : $orderedTime,
                'done' => ! $isPending,
                'current' => $isProcessing,
            ],
            [
                'step' => 'shipped',
                'title' => "Diserahkan ke Kurir ({$courier})",
                'desc' => "Paket telah diterima agen logistik Yogyakarta dengan nomor resi {$resi}.",
                'time' => ($isShipped || $isCompleted) ? $shippedTime : null,
                'done' => $isShipped || $isCompleted,
                'current' => $isShipped,
            ],
            [
                'step' => 'transit',
                'title' => "Dalam Perjalanan ke {$city}",
                'desc' => "Paket diberangkatkan dari Hub Logistik transit menuju kantor kurir destinasi terdekat.",
                'time' => ($isShipped || $isCompleted) ? $transitTime : null,
                'done' => $isShipped || $isCompleted,
                'current' => false,
            ],
            [
                'step' => 'delivering',
                'title' => 'Kurir Menuju Alamatmu',
                'desc' => "Kurir sedang mengantarkan paket menuju alamat penerima ({$this->customer_name}).",
                'time' => ($isShipped || $isCompleted) ? $deliveryTime : null,
                'done' => $isCompleted,
                'current' => $isShipped,
            ],
            [
                'step' => 'completed',
                'title' => 'Pesanan Diterima & Selesai',
                'desc' => 'Paket telah berhasil diterima oleh pemesan. Transaksi selesai.',
                'time' => $isCompleted ? $completedTime : null,
                'done' => $isCompleted,
                'current' => $isCompleted,
            ],
        ];
    }
}
