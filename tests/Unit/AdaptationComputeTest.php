<?php

namespace Tests\Unit;

use App\Services\News\AdaptationService;
use PHPUnit\Framework\TestCase;

class AdaptationComputeTest extends TestCase
{
    private function settings(): array
    {
        return array_map('floatval', require __DIR__.'/../../config/adaptation.php');
    }

    public function test_likes_and_dislikes_move_topic_and_keyword_weights(): void
    {
        $w = AdaptationService::compute([
            ['topic' => 'tech', 'keywords' => ['нейрос', 'робот'], 'value' => 1],
            ['topic' => 'tech', 'keywords' => ['нейрос'], 'value' => 1],
            ['topic' => 'sport', 'keywords' => ['футбол'], 'value' => -1],
        ], $this->settings());

        $this->assertSame(2.0, $w['topic']['tech']['weight']);
        $this->assertSame(2, $w['topic']['tech']['likes']);
        $this->assertSame(-1.0, $w['topic']['sport']['weight']);
        $this->assertSame(1, $w['topic']['sport']['dislikes']);
        $this->assertSame(1.0, $w['keyword']['нейрос']['weight']);
        $this->assertSame(0.5, $w['keyword']['робот']['weight']);
        $this->assertSame(-0.5, $w['keyword']['футбол']['weight']);
    }

    public function test_weights_are_clamped(): void
    {
        $many = array_fill(0, 20, ['topic' => 'sport', 'keywords' => ['футбол', 'футбол'], 'value' => -1]);
        $w = AdaptationService::compute($many, $this->settings());

        $this->assertSame(-4.0, $w['topic']['sport']['weight']);
        $this->assertSame(-2.0, $w['keyword']['футбол']['weight']);
        $this->assertSame(20, $w['topic']['sport']['dislikes']);
    }

    public function test_mixed_signals_cancel_out(): void
    {
        $w = AdaptationService::compute([
            ['topic' => 'tech', 'keywords' => ['apple'], 'value' => 1],
            ['topic' => 'tech', 'keywords' => ['apple'], 'value' => -1],
        ], $this->settings());

        $this->assertSame(0.0, $w['topic']['tech']['weight']);
        $this->assertSame(0.0, $w['keyword']['apple']['weight']);
    }

    public function test_empty_log_gives_no_weights(): void
    {
        $this->assertSame(['topic' => [], 'keyword' => []], AdaptationService::compute([], $this->settings()));
    }
}
