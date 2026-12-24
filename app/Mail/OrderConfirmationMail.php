<?php

namespace App\Mail;

use App\Mail\Concerns\HasTransactionalHeaders;
use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderConfirmationMail extends Mailable implements ShouldQueue
{
    use HasTransactionalHeaders, Queueable, SerializesModels;

    public string $projectName;

    public string $mailLocale;

    /**
     * Create a new queued order confirmation email instance.
     */
    public function __construct(
        public Order $order,
        string $mailLocale = 'ar',
    ) {
        $appName = config('app.name');
        $this->projectName = (is_string($appName) && $appName !== '' && $appName !== 'Laravel')
            ? $appName
            : 'Mousa Store';

        $this->mailLocale = strtolower(substr($mailLocale, 0, 2)) === 'en' ? 'en' : 'ar';
    }

    /**
     * Resolve customer preferred locale ('ar' or 'en') from request headers or app locale.
     */
    public static function resolveRequestLocale(Request $request): string
    {
        $raw = $request->header('Accept-Language')
            ?? $request->query('lang')
            ?? app()->getLocale()
            ?? 'ar';

        return strtolower(substr(trim((string) $raw), 0, 2)) === 'en' ? 'en' : 'ar';
    }

    /**
     * Queue an order confirmation email when a valid customer or guest email is attached to the order.
     */
    public static function dispatchForOrder(Order $order, string $locale = 'ar', int $delaySeconds = 0): bool
    {
        $order->loadMissing('user');
        $recipientEmail = trim((string) ($order->user_email ?: $order->user?->email));

        if ($recipientEmail === '' || ! filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            $mailable = new self(order: $order, mailLocale: $locale);
            $pending = Mail::to($recipientEmail);

            if ($delaySeconds > 0) {
                $pending->later(now()->addSeconds($delaySeconds), $mailable);
            } else {
                $pending->queue($mailable);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error("Order confirmation email queue failed for order {$order->id}: " . $e->getMessage());

            return false;
        }
    }

    /**
     * Resolve payment method label, reference code (Fawry / Vodafone Cash), and checkout URL.
     *
     * @return array{method_code: ?string, method_label: string, reference_code: ?string, payment_url: ?string}
     */
    public function paymentDetails(): array
    {
        $this->order->loadMissing('payment');
        $payment = $this->order->payment;

        if (! $payment) {
            return [
                'method_code' => null,
                'method_label' => $this->mailLocale === 'en' ? 'Pending Selection / Cash on Delivery' : 'قيد التحديد / الدفع عند الاستلام',
                'reference_code' => null,
                'payment_url' => null,
            ];
        }

        $decoded = json_decode((string) $payment->response, true);
        $decoded = is_array($decoded) ? $decoded : [];

        $referenceCode = $decoded['reference_code']
            ?? $decoded['invoice_id']
            ?? $decoded['reference']
            ?? null;

        $paymentUrl = $decoded['payment_url'] ?? null;

        $paymentMethod = PaymentMethod::where('code', $payment->method)->first();
        $fallbackLabels = [
            'cash' => ['ar' => 'الدفع عند الاستلام', 'en' => 'Cash on Delivery'],
            'credit_card' => ['ar' => 'بطاقة ائتمان', 'en' => 'Credit Card'],
            'vodafone_cash' => ['ar' => 'فودافون كاش', 'en' => 'Vodafone Cash'],
            'fawry' => ['ar' => 'فوري', 'en' => 'Fawry'],
            'valu' => ['ar' => 'فاليو (valU)', 'en' => 'valU'],
            'sympl' => ['ar' => 'سيمبل (Sympl)', 'en' => 'Sympl'],
        ];

        $label = $this->mailLocale === 'en'
            ? ($paymentMethod?->name_en ?: ($fallbackLabels[$payment->method]['en'] ?? ucfirst(str_replace('_', ' ', (string) $payment->method))))
            : ($paymentMethod?->name_ar ?: ($fallbackLabels[$payment->method]['ar'] ?? (string) $payment->method));

        return [
            'method_code' => $payment->method,
            'method_label' => $label,
            'reference_code' => is_string($referenceCode) && $referenceCode !== '' ? $referenceCode : null,
            'payment_url' => is_string($paymentUrl) && $paymentUrl !== '' ? $paymentUrl : null,
        ];
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $orderNumber = $this->order->order_number;

        $subject = $this->mailLocale === 'en'
            ? "{$this->projectName} | Order Confirmation #{$orderNumber}"
            : "{$this->projectName} | تأكيد استلام طلبك #{$orderNumber}";

        return new Envelope(
            from: $this->resolvedFromAddress(),
            replyTo: $this->resolvedReplyTo(),
            subject: $subject,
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
            'payment',
            'items.product',
            'items.variantAttributes',
        ]);

        $frontendBase = rtrim((string) config('app.frontend_url', 'https://mousa-store-sooty.vercel.app'), '/');

        return new Content(
            view: 'emails.order-confirmation',
            text: 'emails.order-confirmation-text',
            with: [
                'locale' => $this->mailLocale,
                'isAr' => $this->mailLocale !== 'en',
                'paymentInfo' => $this->paymentDetails(),
                'trackOrdersUrl' => "{$frontendBase}/orders",
            ],
        );
    }
}
