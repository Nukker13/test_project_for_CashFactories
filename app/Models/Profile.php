<?php

namespace App\Models;

use App\Services\Profile\AgeCalculator;
use App\Services\Profile\Zodiac;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable $birth_date
 * @property list<string> $interests
 */
class Profile extends Model
{
    protected $fillable = ['birth_date', 'interests'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'immutable_date',
            'interests' => 'array',
        ];
    }

    /** Профиль единственного локального пользователя или null до онбординга. */
    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }

    public function age(?CarbonImmutable $on = null): int
    {
        return app(AgeCalculator::class)->age($this->birth_date, $on ?? CarbonImmutable::today());
    }

    /** @return array{slug: string, name: string, symbol: string} */
    public function zodiac(): array
    {
        return app(Zodiac::class)->signFor($this->birth_date);
    }

    /** @return array<string, string> slug => название, только известные темы */
    public function interestTopics(): array
    {
        $topics = require app_path('Data/topics.php');

        return array_intersect_key($topics, array_flip($this->interests ?? []));
    }
}
