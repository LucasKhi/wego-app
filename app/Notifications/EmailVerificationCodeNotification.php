<?php

namespace App\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

class EmailVerificationCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly CarbonInterface $expiresAt,
        public readonly int $ttlMinutes = 15,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = trim((string) ($notifiable->name ?? ''));
        $greeting = $name !== '' ? "Olá, {$name}!" : 'Olá!';
        $formattedCode = implode(' ', str_split($this->code, 3));

        return (new MailMessage)
            ->subject('Seu código de verificação WeGo')
            ->greeting($greeting)
            ->line('Recebemos a criação da sua conta no WeGo. Para confirmar seu endereço de e-mail e liberar o acesso à plataforma, informe o código abaixo:')
            ->line(new HtmlString(
                '<div style="margin:20px 0;padding:16px 24px;border-radius:12px;background-color:#F4F0FA;border:1px solid #E7E2F0;text-align:center;">'
                .'<span style="font-size:28px;font-weight:800;letter-spacing:0.25em;color:#3E1F66;font-family:monospace;">'
                .e($formattedCode)
                .'</span></div>'
            ))
            ->line("Este código é válido por {$this->ttlMinutes} minutos (expira às {$this->expiresAt->format('H:i')}).")
            ->line('Por segurança, nunca compartilhe este código com terceiros. Caso você não tenha solicitado este cadastro, basta ignorar este e-mail.')
            ->salutation('Atenciosamente, Equipe WeGo');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'expires_at' => $this->expiresAt->toIso8601String(),
            'ttl_minutes' => $this->ttlMinutes,
        ];
    }
}
