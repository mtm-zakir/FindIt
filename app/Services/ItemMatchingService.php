<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Support\Collection;

class ItemMatchingService
{
    /**
     * Find possible opposite-type matches for a given item.
     *
     * @return Collection<int, array{item: Item, score: int, reasons: array<int, string>}>
     */
    public function findPossibleMatches(Item $source, int $limit = 5): Collection
    {
        $oppositeType = $source->type === 'lost' ? 'found' : 'lost';

        $candidates = Item::query()
            ->with(['category:id,name', 'user:id,name'])
            ->where('id', '!=', $source->id)
            ->where('type', $oppositeType)
            ->publiclyVisible()
            ->where(function ($query) use ($source): void {
                $query->where('category_id', $source->category_id)
                    ->orWhere('date_occurred', '>=', $source->date_occurred->copy()->subDays(90));
            })
            ->latest('id')
            ->limit(100)
            ->get();

        $sourceKeywords = $this->extractKeywords($source->title.' '.$source->description);
        $sourceLocation = mb_strtolower($source->location);

        return $candidates->map(function (Item $candidate) use ($source, $sourceKeywords, $sourceLocation): array {
            $score = 0;
            $reasons = [];

            if ($candidate->category_id === $source->category_id) {
                $score += 40;
                $reasons[] = 'Same category';
            }

            $candidateKeywords = $this->extractKeywords($candidate->title.' '.$candidate->description);
            $overlap = array_values(array_intersect($sourceKeywords, $candidateKeywords));
            if ($overlap !== []) {
                $score += min(35, count($overlap) * 12);
                $reasons[] = 'Matching keywords ('.implode(', ', array_slice($overlap, 0, 3)).')';
            }

            $candidateLocation = mb_strtolower($candidate->location);
            if ($candidateLocation === $sourceLocation || str_contains($candidateLocation, $sourceLocation) || str_contains($sourceLocation, $candidateLocation)) {
                $score += 15;
                $reasons[] = 'Similar location';
            }

            $daysDiff = abs($source->date_occurred->diffInDays($candidate->date_occurred));
            if ($daysDiff <= 7) {
                $score += 10;
                $reasons[] = 'Within 7 days';
            } elseif ($daysDiff <= 30) {
                $score += 5;
                $reasons[] = 'Within 30 days';
            }

            return [
                'item' => $candidate,
                'score' => min(100, $score),
                'reasons' => $reasons,
            ];
        })
            ->filter(fn (array $match): bool => $match['score'] >= 25)
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    /**
     * Extract meaningful lowercase keywords from text.
     *
     * @return array<int, string>
     */
    private function extractKeywords(string $text): array
    {
        $stopWords = ['the', 'and', 'for', 'with', 'near', 'from', 'that', 'this', 'have', 'was', 'are', 'item', 'lost', 'found'];
        $words = preg_split('/[^a-z0-9]+/i', mb_strtolower($text)) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, $stopWords, true)
        )));
    }
}
