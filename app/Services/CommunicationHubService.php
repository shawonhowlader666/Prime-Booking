<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\InternalEmail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Messages between the staff of one hotel. People only see what was written by or to them. */
class CommunicationHubService
{
    /** @return array{contacts: Collection, contact: ?User, messages: Collection, unread: Collection} */
    public function conversation(User $me, ?int $withId): array
    {
        $contacts = User::where('hotel_id', $me->hotel_id)->whereKeyNot($me->id)->where('is_active', true)->orderBy('name')->get();
        $contact = $withId ? $contacts->firstWhere('id', $withId) : null;

        // No person chosen: the team room, which everyone reads.
        $messages = ChatMessage::with('sender:id,name')->where('hotel_id', $me->hotel_id)
            ->when($contact, fn ($q) => $q->where(fn ($pair) => $pair
                ->where(fn ($a) => $a->where('sender_id', $me->id)->where('receiver_id', $contact->id))
                ->orWhere(fn ($b) => $b->where('sender_id', $contact->id)->where('receiver_id', $me->id))),
                fn ($q) => $q->whereNull('receiver_id'))
            ->latest('id')->limit(100)->get()->reverse()->values();

        if ($contact) {
            ChatMessage::where('hotel_id', $me->hotel_id)->where('sender_id', $contact->id)->where('receiver_id', $me->id)
                ->where('is_read', false)->update(['is_read' => true]);
        }

        return [
            'contacts' => $contacts,
            'contact' => $contact,
            'messages' => $messages,
            'unread' => ChatMessage::where('hotel_id', $me->hotel_id)->where('receiver_id', $me->id)->where('is_read', false)
                ->selectRaw('sender_id, COUNT(*) as total')->groupBy('sender_id')->pluck('total', 'sender_id'),
        ];
    }

    public function say(User $me, ?int $receiverId, string $message): ChatMessage
    {
        return ChatMessage::create([
            'hotel_id' => $me->hotel_id, 'sender_id' => $me->id, 'receiver_id' => $receiverId, 'message' => $message, 'is_read' => false,
        ]);
    }

    public function mail(User $me, string $folder): Builder
    {
        return InternalEmail::with('sender:id,name,email')->where('hotel_id', $me->hotel_id)
            ->when($folder === 'sent', fn ($q) => $q->where('sender_id', $me->id), fn ($q) => $q->where('recipient_email', $me->email))
            ->when($folder !== 'sent', fn ($q) => $q->where('is_trash', $folder === 'trash'))
            ->latest('id');
    }

    public function sendMail(User $me, string $to, string $subject, string $body): InternalEmail
    {
        return InternalEmail::create([
            'hotel_id' => $me->hotel_id, 'sender_id' => $me->id, 'recipient_email' => $to, 'subject' => $subject, 'body' => $body,
        ]);
    }
}
