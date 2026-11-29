<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientStatus;
use Illuminate\Support\Facades\Schema;

class ClientScoringService
{
    /**
     * Recalculate client's interest rating (0-9), conversion score (0-9 & %),
     * last_contacted_at, and auto-segmentation suggestion.
     */
    public function recalculate(Client $client): Client
    {
        if (! Schema::hasTable('communications')) {
            return $client;
        }

        $client->loadMissing('status');

        $latestComm = $client->communications()->orderByDesc('communicated_at')->first();
        $lastContactedAt = $latestComm?->communicated_at ?? $client->last_contacted_at;

        // 1. Weighted average of last 5 rated communications (weights: 5, 4, 3, 2, 1)
        $ratedComms = $client->communications()
            ->whereNotNull('response_rating')
            ->orderByDesc('communicated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->pluck('response_rating')
            ->values();

        $interestRating = $client->interest_rating;
        if (! $client->interest_rating_manual && $ratedComms->isNotEmpty()) {
            $weights = [5, 4, 3, 2, 1];
            $weightedSum = 0;
            $weightTotal = 0;
            foreach ($ratedComms as $idx => $rating) {
                $w = $weights[$idx] ?? 1;
                $weightedSum += ((int) $rating) * $w;
                $weightTotal += $w;
            }
            $interestRating = (int) round($weightedSum / max(1, $weightTotal));
        }

        // 2. Conversion Score (0-9) & Probability (%)
        $conversionScore = $client->conversion_score;
        $conversionProbability = $client->conversion_probability;

        if (! $client->conversion_manual) {
            $segmentType = $client->status?->segment_type;
            if ($segmentType === 'converted') {
                $conversionScore = 9;
                $conversionProbability = 100;
            } elseif (in_array($segmentType, ['lost', 'dnc'], true)) {
                $conversionScore = 0;
                $conversionProbability = 0;
            } else {
                // Base 65% from interest rating (0..9 -> 0..5.85)
                $rawScore = $interestRating * 0.65;

                // Positive interactions bonus (up to +1.8)
                $positiveCount = $client->communications()->where('response_rating', '>=', 7)->count();
                $rawScore += min(1.8, $positiveCount * 0.6);

                // Completed follow-ups reliability bonus (up to +1.0)
                if (Schema::hasTable('follow_ups')) {
                    $completedFollowUps = $client->followUps()->where('status', 'done')->count();
                    $missedFollowUps = $client->followUps()->where('status', 'missed')->count();
                    $rawScore += min(1.0, $completedFollowUps * 0.35);
                    $rawScore -= min(1.0, $missedFollowUps * 0.3);
                }

                // Recency / aging decay if not contacted recently
                if ($lastContactedAt) {
                    $daysSince = (int) $lastContactedAt->diffInDays(now());
                    if ($daysSince > 30) {
                        $rawScore -= 2.0;
                    } elseif ($daysSince > 14) {
                        $rawScore -= 1.0;
                    } elseif ($daysSince <= 3 && $interestRating >= 5) {
                        $rawScore += 0.4;
                    }
                }

                $conversionScore = max(0, min(9, (int) round($rawScore)));
                $conversionProbability = max(0, min(100, (int) round(($rawScore / 9) * 100)));
            }
        }

        // 3. Auto-segmentation suggestion (if client isn't in a final stage)
        $suggestedStatusId = $client->suggested_status_id;
        $suggestedReason = $client->suggested_reason;

        if ($client->status && ! $client->status->is_final) {
            $suggestedStatusId = null;
            $suggestedReason = null;

            $latestRated = $ratedComms->first();
            $lastThreeComms = $client->communications()
                ->where('direction', 'outbound')
                ->orderByDesc('communicated_at')
                ->limit(3)
                ->get();

            if ($latestRated === 9 && $client->status->segment_type !== 'converted') {
                $converted = ClientStatus::where('segment_type', 'converted')->where('is_active', true)->first();
                if ($converted && $converted->id !== $client->status_id) {
                    $suggestedStatusId = $converted->id;
                    $suggestedReason = 'Latest response rated 9/9 (Ready to buy)';
                }
            } elseif ($interestRating >= 7 && $client->status->segment_type === 'open') {
                $interested = ClientStatus::where('slug', 'interested')->orWhere('segment_type', 'interested')->first();
                if ($interested && $interested->id !== $client->status_id) {
                    $suggestedStatusId = $interested->id;
                    $suggestedReason = "Interest rating reached {$interestRating}/9";
                }
            } elseif (
                $lastThreeComms->count() === 3
                && $lastThreeComms->every(fn ($c) => ($c->response_rating === 0) || in_array($c->outcome, ['no_answer', 'switched_off', 'wrong_number'], true))
            ) {
                $notInterested = ClientStatus::where('segment_type', 'not_interested')->first();
                if ($notInterested && $notInterested->id !== $client->status_id) {
                    $suggestedStatusId = $notInterested->id;
                    $suggestedReason = '3 consecutive unanswered / unreachable attempts';
                }
            } elseif (
                $ratedComms->count() >= 2
                && $ratedComms->take(2)->every(fn ($r) => $r >= 1 && $r <= 3)
                && $client->status->segment_type !== 'not_interested'
            ) {
                $notInterested = ClientStatus::where('segment_type', 'not_interested')->first();
                if ($notInterested && $notInterested->id !== $client->status_id) {
                    $suggestedStatusId = $notInterested->id;
                    $suggestedReason = 'Repeated low response ratings (1–3)';
                }
            } elseif ($latestComm && $client->status->slug === 'new') {
                $contacted = ClientStatus::where('slug', 'contacted')->first();
                if ($contacted && $contacted->id !== $client->status_id) {
                    $suggestedStatusId = $contacted->id;
                    $suggestedReason = 'First communication logged';
                }
            }
        } else {
            $suggestedStatusId = null;
            $suggestedReason = null;
        }

        $client->updateQuietly([
            'last_contacted_at' => $lastContactedAt,
            'interest_rating' => $interestRating,
            'conversion_score' => $conversionScore,
            'conversion_probability' => $conversionProbability,
            'suggested_status_id' => $suggestedStatusId,
            'suggested_reason' => $suggestedReason,
        ]);

        return $client->refresh();
    }
}
