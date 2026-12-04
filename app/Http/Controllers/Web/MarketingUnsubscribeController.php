<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Unsubscribe from one marketing topic without signing in, from the signed link in
 * every promotional e-mail (see App\Notifications\MarketingNotification).
 *
 * GET shows a confirm button, so a mail scanner that opens links cannot unsubscribe
 * anyone. POST withdraws consent; it is also the RFC 8058 one-click target.
 */
class MarketingUnsubscribeController extends Controller
{
    private const TOPIC_LABELS = [
        'promo_emails'         => 'e-mails about Prime promotions',
        'trip_offers'          => 'offers related to upcoming trips',
        'newsletter_frequency' => 'the newsletter',
    ];

    /** GET /marketing/unsubscribe/{user}/{topic} (signed) */
    public function show(User $user, string $topic): View
    {
        abort_unless(isset(self::TOPIC_LABELS[$topic]), 404);

        return view('pages.marketing-unsubscribe', [
            'topicLabel' => self::TOPIC_LABELS[$topic],
            'done'       => ! $user->acceptsMarketing($topic),
            'actionUrl'  => request()->fullUrl(),
        ]);
    }

    /** POST /marketing/unsubscribe/{user}/{topic} (signed) */
    public function store(Request $request, User $user, string $topic): View|Response
    {
        abort_unless(isset(self::TOPIC_LABELS[$topic]), 404);

        $user->optOutOfMarketing($topic);

        // One-click requests from a mail client need no page.
        if ($request->input('List-Unsubscribe') === 'One-Click') {
            return response('', 200);
        }

        return view('pages.marketing-unsubscribe', [
            'topicLabel' => self::TOPIC_LABELS[$topic],
            'done'       => true,
            'actionUrl'  => $request->fullUrl(),
        ]);
    }
}
