<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VerifyAccountEmailChangeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $verificationUrl,
        public readonly string $newEmail,
        public readonly string $localeCode,
    ) {
    }

    public function build(): static
    {
        $isAr = $this->localeCode === 'ar';
        $subject = $isAr
            ? 'تأكيد تغيير البريد الإلكتروني لحسابك في StyroQ'
            : 'Confirm your new StyroQ email address';

        return $this->subject($subject)
            ->view('emails.account-email-change', [
                'verificationUrl' => $this->verificationUrl,
                'newEmail' => $this->newEmail,
                'isAr' => $isAr,
            ]);
    }
}
