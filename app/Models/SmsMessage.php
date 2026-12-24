<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Sms\SmsGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A text message on its way: saved first, sent after the page has answered, tried three times. */
class SmsMessage extends Model
{
    private const TRIES = 3;

    /** Hours after which an unsent message is old news and is dropped. */
    private const FRESH_HOURS = 2;

    protected $guarded = ['id'];

    protected $casts = ['sent_at' => 'datetime'];

    /** Without a gateway nothing is kept: a pile of old messages must not go out on the day one is set up. */
    public static function post(?string $phone, string $message): ?self
    {
        $number = SmsGateway::number((string) $phone);
        if ($number === null || ! app(SmsGateway::class)->isConfigured()) {
            return null;
        }
        $sms = self::create(['phone' => $number, 'message' => Str::limit($message, 470, '')]);
        app()->terminating(fn () => rescue(fn () => $sms->deliver()));

        return $sms;
    }

    /** Send what is still waiting. Runs every five minutes. */
    public static function deliverWaiting(): int
    {
        $old = now()->subHours(self::FRESH_HOURS);
        self::where('status', 'queued')->where('created_at', '<', $old)->update(['status' => 'failed', 'answer' => 'Not sent in time.']);
        // The process stopped while sending: whether it went out is unknown, so it is not sent twice.
        self::where('status', 'sending')->where('updated_at', '<', now()->subMinutes(10))->update(['status' => 'failed', 'answer' => 'Sending was interrupted.']);

        return self::where('status', 'queued')->orderBy('id')->limit(40)->get()->filter->deliver()->count();
    }

    public function deliver(): bool
    {
        // Taken by one process only.
        if (! self::whereKey($this->id)->where('status', 'queued')->update(['status' => 'sending', 'attempts' => $this->attempts + 1])) {
            return false;
        }
        $this->refresh();
        $result = app(SmsGateway::class)->send($this->phone, $this->message);
        $this->update([
            'status'  => $result['ok'] ? 'sent' : ($this->attempts >= self::TRIES ? 'failed' : 'queued'),
            'answer'  => $result['answer'],
            'sent_at' => $result['ok'] ? now() : null,
        ]);

        return $result['ok'];
    }
}
