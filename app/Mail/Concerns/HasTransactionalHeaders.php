<?php

namespace App\Mail\Concerns;

use App\Models\Contact;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Headers;

trait HasTransactionalHeaders
{
    protected function resolvedFromAddress(): ?Address
    {
        $fromAddress = trim((string) config('mail.from.address', ''));

        return $fromAddress !== '' ? new Address($fromAddress, $this->projectName) : null;
    }

    /**
     * @return array<int, Address>
     */
    protected function resolvedReplyTo(): array
    {
        try {
            $supportEmail = Contact::query()->whereNotNull('email')->value('email');
        } catch (\Throwable) {
            $supportEmail = null;
        }

        $candidate = trim((string) ($supportEmail ?: config('mail.from.address', '')));
        if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
            return [new Address($candidate, $this->projectName)];
        }

        return [];
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'Auto-Submitted' => 'auto-generated',
                'X-Auto-Response-Suppress' => 'OOF, AutoReply',
            ],
        );
    }

    public static function shouldEmbedLocalImages(): bool
    {
        $appUrl = strtolower(trim((string) config('app.url', '')));

        return ! str_starts_with($appUrl, 'https://')
            || str_contains($appUrl, 'localhost')
            || str_contains($appUrl, '127.0.0.1');
    }
}
