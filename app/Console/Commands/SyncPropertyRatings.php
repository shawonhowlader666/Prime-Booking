<?php

namespace App\Console\Commands;

use App\Models\Property;
use App\Models\Review;
use Illuminate\Console\Command;

/**
 * Recomputes every listing's rating_score, total_reviews and (when guests rated it)
 * location_score from its approved reviews.
 *
 * Imported listings can carry scores and review counts copied from elsewhere that no
 * review on this site backs up. After this runs, a listing without approved reviews
 * shows "No reviews yet" instead of a borrowed score.
 */
class SyncPropertyRatings extends Command
{
    protected $signature = 'reviews:sync-ratings {--dry-run : Show what would change without saving}';

    protected $description = 'Recompute every property rating and review count from approved guest reviews';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $changed = 0;

        Property::query()->orderBy('id')->chunkById(200, function ($properties) use ($dry, &$changed) {
            foreach ($properties as $property) {
                $approved = Review::where('property_id', $property->id)->where('status', 'approved');
                $count = (clone $approved)->count();
                $score = $count > 0 ? round(min(10.0, (float) (clone $approved)->avg('rating') * 2), 1) : 0.0;

                if ((int) $property->total_reviews === $count && (float) $property->rating_score === $score) {
                    continue;
                }

                $changed++;
                $this->line(sprintf(
                    '#%d %s: %s score / %d reviews -> %s / %d',
                    $property->id, $property->name,
                    number_format((float) $property->rating_score, 1), (int) $property->total_reviews,
                    number_format($score, 1), $count
                ));

                if (!$dry) {
                    Review::syncPropertyRating($property->id);
                }
            }
        });

        $this->info(($dry ? 'Would update ' : 'Updated ') . $changed . ' properties.');

        return self::SUCCESS;
    }
}
