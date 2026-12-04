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

    public function test_it_extracts_color_and_edge_features_from_a_valid_image(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD is installed in the production Docker image.');
        }

        $image = imagecreatetruecolor(16, 16);
        $color = imagecolorallocate($image, 40, 120, 200);
        imagefill($image, 0, 0, $color);

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        $fingerprint = ImageFingerprint::fromImage($imageData);

        $this->assertNotNull($fingerprint);
        $this->assertCount(16 * 16 * 3, $fingerprint['colors']);
        $this->assertCount(16 * 15 * 2, $fingerprint['edges']);
        $this->assertSame(100.0, ImageFingerprint::similarity($fingerprint, $fingerprint));
    }
}
