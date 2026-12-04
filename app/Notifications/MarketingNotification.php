<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;

/**
 * Base for every promotional e-mail (offers, newsletter, trip deals).
 *
 * Consent is checked when the mail is sent, not when it is queued, so a guest who
 * opts out in between gets nothing. Only a registered User who opted into
 * {@see topic()} is mailed; anything else — an anonymous route, a guest who never
 * said yes — is silently skipped. Every mail carries a working unsubscribe link and
 * the RFC 8058 one-click List-Unsubscribe headers.
 *
 * Extend this, implement topic() and buildMail(); never send promotions any other way.
 */
abstract class MarketingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** One of User::MARKETING_TOPICS. */
    abstract public function topic(): string;

    abstract protected function buildMail(User $user): MailMessage;

    /** @return list<string> */
    final public function via(object $notifiable): array
    {
        return $notifiable instanceof User && $notifiable->acceptsMarketing($this->topic()) ? ['mail'] : [];
    }

    /** Re-checked at send time: the queue may hold the mail for a while. */
    final public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User && $notifiable->fresh()?->acceptsMarketing($this->topic()) === true;
    }

    final public function toMail(object $notifiable): MailMessage
    {
        $url = self::unsubscribeUrl($notifiable, $this->topic());

        return $this->buildMail($notifiable)
            ->line('You get this e-mail because you opted in. [Unsubscribe](' . $url . ')')
            ->withSymfonyMessage(function (Email $message) use ($url) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $url . '>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }

    /** A signed link that withdraws consent for one topic without signing in. */
    public static function unsubscribeUrl(User $user, string $topic): string
    {
        return URL::signedRoute('marketing.unsubscribe', ['user' => $user->id, 'topic' => $topic]);
    }
}
