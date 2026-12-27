<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AccountEmailChangeNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $newEmail,
        public readonly string $localeCode,
    ) {
    }

    public function build(): static
    {
        $isAr = $this->localeCode === 'ar';
        $subject = $isAr
            ? 'إشعار بطلب تغيير البريد الإلكتروني في StyroQ'
            : 'Notice: Email change requested for your StyroQ account';

        return $this->subject($subject)
            ->view('emails.account-email-change-notice', [
                'newEmail' => $this->newEmail,
                'isAr' => $isAr,
            ]);
    }
}
