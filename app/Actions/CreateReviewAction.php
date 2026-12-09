<?php

namespace App\Actions;

use App\Enums\TripStatus;
use App\Models\Review;
use App\Models\RideTrip;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateReviewAction
{
    /**
     * Records a participant review for a confirmed/completed trip and recalculates
     * the reviewed user's rating average server-side inside a MySQL transaction.
     *
     * @param  list<string>  $tags
     */
    public function execute(
        User $reviewer,
        RideTrip $rideTrip,
        int $rating,
        ?string $comment = null,
        array $tags = []
    ): Review {
        return DB::transaction(function () use ($reviewer, $rideTrip, $rating, $comment, $tags): Review {
            $lockedTrip = RideTrip::query()
                ->with(['rideRequest.driverRoutine.user', 'rideRequest.passengerRoutine.user'])
                ->whereKey($rideTrip->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedTrip->status, [TripStatus::CONFIRMED, TripStatus::COMPLETED], true)) {
                throw ValidationException::withMessages([
                    'ride_trip_id' => 'Só é possível avaliar viagens confirmadas ou concluídas.',
                ]);
            }

            $reviewedUser = $lockedTrip->counterpartFor($reviewer);
            if (! $reviewedUser) {
                throw ValidationException::withMessages([
                    'ride_trip_id' => 'Você não participou desta viagem.',
                ]);
            }

            $alreadyReviewed = Review::query()
                ->where('ride_trip_id', $lockedTrip->id)
                ->where('reviewer_id', $reviewer->id)
                ->exists();

            if ($alreadyReviewed) {
                throw ValidationException::withMessages([
                    'ride_trip_id' => 'Você já avaliou esta viagem.',
                ]);
            }

            $cleanTags = array_values(array_filter(
                array_map(static fn ($tag): string => trim((string) $tag), $tags),
                static fn (string $tag): bool => $tag !== ''
            ));

            $review = Review::query()->create([
                'ride_trip_id' => $lockedTrip->id,
                'reviewer_id' => $reviewer->id,
                'reviewed_user_id' => $reviewedUser->id,
                'rating' => $rating,
                'comment' => $comment ? trim($comment) : null,
                'tags' => $cleanTags,
            ]);

            $avg = Review::query()
                ->where('reviewed_user_id', $reviewedUser->id)
                ->avg('rating');

            User::query()
                ->whereKey($reviewedUser->id)
                ->update(['rating_avg' => round((float) $avg, 2)]);

            return $review;
        });
    }
}
