<?php

namespace App\Services\Matching;

final readonly class MatchResult
{
    public int $score;

    /**
     * @param  array<int, array{key: string, label: string, score: int, max: int, detail: string}>  $components
     * @param  array<int, string>  $matchedSkills
     * @param  array<int, string>  $missingSkills
     */
    public function __construct(
        public array $components,
        public array $matchedSkills,
        public array $missingSkills,
    ) {
        $this->score = max(0, min(100, array_sum(array_column($components, 'score'))));
    }

    /**
     * @return array{
     *     components: array<int, array{key: string, label: string, score: int, max: int, detail: string}>,
     *     matched_skills: array<int, string>,
     *     missing_skills: array<int, string>
     * }
     */
    public function toBreakdown(): array
    {
        return [
            'components' => $this->components,
            'matched_skills' => $this->matchedSkills,
            'missing_skills' => $this->missingSkills,
        ];
    }
}
