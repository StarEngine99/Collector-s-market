<?php

namespace Tests\Feature;

use App\Support\ImageFingerprint;
use Tests\TestCase;

class ImageFingerprintTest extends TestCase
{
    public function test_identical_image_fingerprints_score_one_hundred_percent(): void
    {
        $fingerprint = [
            'colors' => array_fill(0, 768, 120),
            'edges' => array_fill(0, 480, 20),
        ];

        $this->assertSame(100.0, ImageFingerprint::similarity($fingerprint, $fingerprint));
    }

    public function test_color_and_structure_differences_lower_similarity_deterministically(): void
    {
        $query = [
            'colors' => array_fill(0, 768, 0),
            'edges' => array_fill(0, 480, 0),
        ];
        $differentCategory = [
            'colors' => array_fill(0, 768, 255),
            'edges' => array_fill(0, 480, 255),
        ];

        $score = ImageFingerprint::similarity($query, $differentCategory);

        $this->assertSame(0.0, $score);
        $this->assertSame($score, ImageFingerprint::similarity($query, $differentCategory));
    }

    public function test_invalid_fingerprint_shapes_do_not_receive_a_match_score(): void
    {
        $this->assertSame(0.0, ImageFingerprint::similarity(
            ['colors' => [], 'edges' => []],
            ['colors' => [], 'edges' => []]
        ));
    }
}
