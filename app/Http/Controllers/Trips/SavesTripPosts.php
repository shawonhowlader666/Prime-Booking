<?php

declare(strict_types=1);

namespace App\Http\Controllers\Trips;

use App\Models\TripMedia;
use App\Models\TripPost;
use App\Services\Media\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The trip form, checked and saved the same way for a member and for an admin. */
trait SavesTripPosts
{
    public const MAX_IMAGES = 8;

    public const MAX_VOICES = 5;

    /** Largest file, in MB, for each kind; never more than PHP itself accepts. @return array<string, int> */
    public static function limits(): array
    {
        $php = max(1, (int) floor(UploadedFile::getMaxFilesize() / 1048576));

        return ['image' => min(5, $php), 'video' => min(40, $php), 'voice' => min(10, $php)];
    }

    /** @param bool $asAdmin an admin may also move the route or time of a trip that has bookings */
    protected function validated(Request $request, TripPost $trip, bool $asAdmin = false): array
    {
        $limits = self::limits();
        $clip   = 'file|mimetypes:' . implode(',', array_keys(MediaService::AUDIO_TYPES)) . '|max:' . $limits['voice'] * 1024;
        $data   = $request->validate([
            'type'             => ['required', Rule::in(array_keys(TripPost::TYPES))],
            'title'            => 'required|string|min:5|max:150',
            'from_place'       => 'required|string|max:100',
            'destination'      => 'required|string|max:100',
            'meeting_point'    => 'nullable|string|max:200',
            'departs_at'       => 'required|date_format:Y-m-d\TH:i',
            'returns_at'       => 'nullable|date_format:Y-m-d\TH:i|after:departs_at',
            'description'      => 'required|string|min:20|max:5000',
            'inclusions'       => 'nullable|string|max:1000',
            'contact_phone'    => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'seats_total'      => 'required|integer|max:500|min:' . max(1, (int) $trip->seats_booked),
            'price_per_seat'   => 'required|numeric|min:10|max:500000',
            'discount_percent' => 'nullable|numeric|min:0|max:90',
            'video_url'        => ['nullable', 'string', 'max:250', fn ($a, $v, $fail) => TripPost::youtubeId($v) ? null : $fail(__('Please give a YouTube link.'))],
            'banner'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:' . $limits['image'] * 1024,
            'images'           => 'nullable|array|max:' . self::MAX_IMAGES,
            'images.*'         => 'image|mimes:jpg,jpeg,png,webp|max:' . $limits['image'] * 1024,
            'video'            => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:' . $limits['video'] * 1024,
            'voices'           => 'nullable|array|max:' . self::MAX_VOICES,
            'voices.*'         => $clip,
            'remove_media'     => 'nullable|array|max:20',
            'remove_media.*'   => 'integer',
        ]);

        // The form speaks local time; the database keeps UTC.
        $departs = Carbon::createFromFormat('Y-m-d\TH:i', $data['departs_at'], site_tz())->utc();
        $returns = ! empty($data['returns_at']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['returns_at'], site_tz())->utc() : null;
        $moved = ! $trip->exists || ! $departs->isSameMinute($trip->departs_at);
        if ($moved && ($departs->lt(now()->addHour()) || $departs->gt(now()->addYear()))) {
            throw ValidationException::withMessages(['departs_at' => __('Departure must be at least one hour from now and within one year.')]);
        }

        // People booked this route and time: those cannot change under them.
        if (! $asAdmin && $trip->exists && $trip->seats_booked > 0
            && ($moved || $data['from_place'] !== $trip->from_place || $data['destination'] !== $trip->destination)) {
            throw ValidationException::withMessages(['departs_at' => __('Seats are already booked, so the route and departure time cannot change. Cancel the trip and post a new one instead.')]);
        }

        $kept = $trip->exists ? $trip->media()->where('kind', 'image')->whereNotIn('id', $data['remove_media'] ?? [])->count() : 0;
        if ($kept + count($data['images'] ?? []) > self::MAX_IMAGES) {
            throw ValidationException::withMessages(['images' => __('A trip can have at most :count photos.', ['count' => self::MAX_IMAGES])]);
        }

        $kept = $trip->exists ? $trip->media()->where('kind', 'voice')->whereNotIn('id', $data['remove_media'] ?? [])->count() : 0;
        if ($kept + count($data['voices'] ?? []) > self::MAX_VOICES) {
            throw ValidationException::withMessages(['voices' => __('A trip can have at most :count voice clips.', ['count' => self::MAX_VOICES])]);
        }

        $lines = array_slice(array_values(array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 80), preg_split('/[\r\n,]+/', (string) ($data['inclusions'] ?? ''))))), 0, 12);

        return array_merge(collect($data)->only(['type', 'title', 'from_place', 'destination', 'meeting_point', 'description', 'contact_phone', 'seats_total', 'price_per_seat', 'video_url'])->all(), [
            'departs_at' => $departs, 'returns_at' => $returns, 'inclusions' => $lines, 'discount_percent' => $data['discount_percent'] ?? 0,
        ]);
    }

    /** Files are stored first and removed again if the row cannot be saved, so no orphan is left either way. */
    protected function saveWithMedia(Request $request, TripPost $trip): void
    {
        $new = $old = [];
        try {
            $upload = function (string $path) use (&$new) {
                return $new[] = $path;
            };
            $banner = $request->hasFile('banner') ? $upload(MediaService::uploadImage($request->file('banner'), 'trips')) : null;
            $rows   = [];
            foreach ($request->file('images', []) as $image) {
                $rows[] = ['kind' => 'image', 'path' => $upload(MediaService::uploadImage($image, 'trips', ['maxWidth' => 1600]))];
            }
            if ($request->hasFile('video')) {
                $rows[] = ['kind' => 'video', 'path' => $upload(MediaService::uploadVideo($request->file('video'), 'trips/videos'))];
            }
            foreach ($request->file('voices', []) as $voice) {
                $rows[] = ['kind' => 'voice', 'path' => $upload(MediaService::uploadAudio($voice, 'trips/voice'))];
            }

            DB::transaction(function () use ($request, $trip, $banner, $rows, &$old) {
                if ($banner) {
                    $old[] = $trip->banner;
                    $trip->banner = $banner;
                }
                // The seat count may have moved while the form was open: never write it from here.
                if ($trip->exists) {
                    $booked = TripPost::whereKey($trip->id)->lockForUpdate()->value('seats_booked');
                    if ($trip->seats_total < $booked) {
                        throw ValidationException::withMessages(['seats_total' => __(':count seats are already booked here.', ['count' => $booked])]);
                    }
                }
                $trip->save();

                // A new video takes the place of the one before it.
                $gone = $trip->media()->where(fn ($q) => $q->whereIn('id', array_map('intval', (array) $request->input('remove_media', [])))
                    ->orWhereIn('kind', array_intersect(['video'], array_column($rows, 'kind'))))->get();
                $old  = array_merge($old, $gone->pluck('path')->all());
                TripMedia::whereIn('id', $gone->pluck('id'))->delete();

                $next = (int) TripMedia::where('trip_post_id', $trip->id)->max('sort_order') + 1;
                foreach ($rows as $i => $row) {
                    $trip->media()->create($row + ['sort_order' => $next + $i]);
                }
            });
        } catch (\Throwable $e) {
            array_map(MediaService::delete(...), $new);
            throw $e;
        }
        array_map(MediaService::delete(...), array_filter($old));
    }
}
