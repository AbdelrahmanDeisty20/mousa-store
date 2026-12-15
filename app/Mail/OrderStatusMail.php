<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $projectName;

    /**
     * Create a new queued order status email instance.
     */
    public function __construct(
        public Order $order,
        public string $status,
        public ?string $notice = null,
    ) {
        $appName = config('app.name');
        $this->projectName = (is_string($appName) && $appName !== '' && $appName !== 'Laravel')
            ? $appName
            : 'Mousa Store';
    }

    /**
     * Queue an order status email when the order belongs to a supported workflow status
     * and has a valid customer or guest email address.
     */
    public static function dispatchForOrder(Order $order, ?string $status = null, ?string $notice = null): bool
    {
        $resolvedStatus = $status ?? (string) $order->status;
        if (! in_array($resolvedStatus, ['processing', 'completed', 'cancelled'], true)) {
            return false;
        }

        $order->loadMissing('user');
        $recipientEmail = trim((string) ($order->user_email ?: $order->user?->email));

        if ($recipientEmail === '' || ! filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($recipientEmail)->queue(new self(
                order: $order,
                status: $resolvedStatus,
                notice: $notice ?? $order->notice,
            ));

            return true;
        } catch (\Throwable $e) {
            Log::error("Order status email queue failed for order {$order->id}: " . $e->getMessage());

            return false;
        }
    }

    /**
     * Get presentation metadata and copy for the current order status.
     *
     * @return array<string, string>
     */
    public function statusMeta(): array
    {
        $orderNumber = $this->order->order_number;

        return match ($this->status) {
            'processing' => [
                'subject' => "{$this->projectName} | جاري تجهيز وشحن طلبك #{$orderNumber} - Order Processing",
                'accentColor' => '#0284C7',
                'badgeBg' => '#E0F2FE',
                'badgeBorder' => '#BAE6FD',
                'badgeText' => '#0369A1',
                'badgeAr' => 'جاري التجهيز والشحن',
                'badgeEn' => 'Processing & Preparing',
                'titleAr' => 'تم بدء تجهيز طلبك للشحن',
                'bodyAr' => "يسعدنا إبلاغك بأن فريقنا بدأ بالفعل في تجهيز طلبك رقم #{$orderNumber} تمهيداً لشحنه وتسليمه لك في أقرب وقت.",
                'titleEn' => 'Your Order Is Being Prepared',
                'bodyEn' => "Good news! Our team has started preparing your order #{$orderNumber} for shipment and delivery.",
            ],
            'completed' => [
                'subject' => "{$this->projectName} | تم قبول وتأكيد طلبك #{$orderNumber} - Order Accepted & Completed",
                'accentColor' => '#10B981',
                'badgeBg' => '#D1FAE5',
                'badgeBorder' => '#A7F3D0',
                'badgeText' => '#047857',
                'badgeAr' => 'تم القبول والتأكيد',
                'badgeEn' => 'Accepted & Completed',
                'titleAr' => 'تم قبول وتأكيد طلبك بنجاح',
                'bodyAr' => "تم قبول وتأكيد طلبك رقم #{$orderNumber} واكتماله بنجاح. نشكرك على ثقتك واختيارك لمتجر {$this->projectName}!",
                'titleEn' => 'Your Order Has Been Accepted & Completed',
                'bodyEn' => "Great news! Your order #{$orderNumber} has been accepted and completed. Thank you for shopping with {$this->projectName}!",
            ],
            default => [
                'subject' => "{$this->projectName} | تم إلغاء طلبك #{$orderNumber} - Order Cancelled",
                'accentColor' => '#D9141E',
                'badgeBg' => '#FEE2E2',
                'badgeBorder' => '#FECACA',
                'badgeText' => '#B91C1C',
                'badgeAr' => 'ملغي',
                'badgeEn' => 'Cancelled',
                'titleAr' => 'تم إلغاء طلبك',
                'bodyAr' => "نأسف لإبلاغك بأنه تم إلغاء طلبك رقم #{$orderNumber}. يمكنك الاطلاع على ملخص الطلب أدناه أو التواصل معنا لأي استفسار.",
                'titleEn' => 'Your Order Has Been Cancelled',
                'bodyEn' => "We regret to inform you that your order #{$orderNumber} has been cancelled. Please review the summary below or contact us for assistance.",
            ],
        };
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $fromAddress = config('mail.from.address');
        $from = $fromAddress ? new Address($fromAddress, $this->projectName) : null;
        $meta = $this->statusMeta();

        return new Envelope(
            from: $from,
            subject: $meta['subject'],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $this->order->loadMissing([
            'user',
            'governorate',
            'items.product',
            'items.variantAttributes',
        ]);

        return new Content(
            view: 'emails.order-status',
            with: [
                'meta' => $this->statusMeta(),
                'notice' => $this->notice ?? $this->order->notice,
            ],
        );
    }
}
