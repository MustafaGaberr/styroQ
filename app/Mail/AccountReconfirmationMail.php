<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AccountReconfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $confirmationUrl,
        public readonly string $localeCode,
    ) {
    }

    public function build(): static
    {
        $isAr = $this->localeCode === 'ar';
        $subject = $isAr
            ? 'تأكيد هويتك لتحديث أمان حسابك في StyroQ'
            : 'Confirm your identity for StyroQ account security';

        return $this->subject($subject)
            ->view('emails.account-reconfirm', [
                'confirmationUrl' => $this->confirmationUrl,
                'isAr' => $isAr,
            ]);
    }
}
