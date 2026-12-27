<?php

namespace App\Notifications;

use App\Services\EmailMessageRenderer;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use RuntimeException;

class CompanyResetPassword extends ResetPassword
{
    public function __construct($token, public bool $setup = false)
    {
        parent::__construct($token);
    }

    public function toMail($notifiable): MailMessage
    {
        $base = rtrim((string) config('app.url'), '/');
        $parts = parse_url($base);
        $local = is_array($parts) && in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);
        if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || (($parts['scheme'] ?? '') !== 'https' && ! ($local && app()->environment(['local', 'testing'])))) {
            throw new RuntimeException('A secure application URL is required for password emails.');
        }

        $companyId = (int) $notifiable->company_id;
        $transport = app(EmailService::class)->resolveMailerName($companyId);
        $path = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);
        $definition = app(EmailTemplateRegistry::class)->definition($this->setup ? 'employee_setup' : 'password_reset');
        // Security messages bypass general email logs so reset tokens are never stored there.
        $subject = str_replace('{{company_name}}', $transport['from_name'], $definition['subject']);
        $body = str_replace(
            ['{{staff_name}}', '{{action_url}}'],
            [e($notifiable->name), e($base.$path)],
            $definition['body']
        );
        $rendered = app(EmailMessageRenderer::class)->render($companyId, $body);

        return (new MailMessage)
            ->mailer($transport['mailer'])
            ->from($transport['from_address'], $transport['from_name'])
            ->subject(str_replace(["\r", "\n"], ' ', $subject))
            ->view(['html' => 'emails.security_html', 'text' => 'emails.security_text'], $rendered);
    }
}
