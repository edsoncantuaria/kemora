<?php

namespace App\Services;

use App\Exceptions\MailNotConfiguredException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

class MailDelivery
{
    public function isConfigured(): bool
    {
        $default = (string) config('mail.default', '');

        if ($default === 'smtp') {
            $smtp = (array) config('mail.mailers.smtp', []);
            $host = (string) ($smtp['host'] ?? '');
            $username = (string) ($smtp['username'] ?? '');
            $password = (string) ($smtp['password'] ?? '');

            return $host !== ''
                && ! in_array($host, ['127.0.0.1', 'localhost', 'mailpit', 'mailhog'], true)
                && $username !== ''
                && $password !== '';
        }

        return in_array($default, ['ses', 'ses-v2', 'postmark', 'resend', 'mailgun', 'sendmail'], true);
    }

    /**
     * @throws MailNotConfiguredException
     */
    public function send(string $to, Mailable $mailable): void
    {
        if (! $this->isConfigured()) {
            throw new MailNotConfiguredException(__('Envio de e-mail não configurado. Defina MAIL_HOST, MAIL_USERNAME e MAIL_PASSWORD de um SMTP real no .env (MAIL_MAILER=smtp). Nenhuma mensagem foi enviada.'));
        }

        Mail::to($to)->send($mailable);
    }
}
