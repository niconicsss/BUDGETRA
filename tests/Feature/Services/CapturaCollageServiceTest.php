<?php
namespace Tests\Feature\Services;

use App\Livewire\Traveler\ItineraryManager;
use App\Services\CapturaCollageService;
use Tests\TestCase;

class CapturaCollageServiceTest extends TestCase
{
    /**
     * A Livewire temporary upload, as far as the service is concerned — it
     * only ever asks for the path.
     */
    private function sourceImage(int $w = 600, int $h = 400): object
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        $path = tempnam(sys_get_temp_dir(), 'captura') . '.jpg';
        imagejpeg($im, $path, 80);
        imagedestroy($im);

        return new class($path) {
            public function __construct(public string $path) {}
            public function getRealPath(): string { return $this->path; }
            public function __destruct() { @unlink($this->path); }
        };
    }

    private function sourcesFor(string $layout): array
    {
        $n = count(ItineraryManager::CAPTURA_LAYOUT_SLOTS[$layout]);

        return array_map(fn () => $this->sourceImage(), range(1, $n));
    }

    /**
     * The invariant that keeps the download matching the preview.
     *
     * The layouts live as CSS grids for the screen and as these rectangles
     * for the exporter. A mistyped coordinate would not throw — it would
     * quietly produce a collage with a gap or an overlap that nobody sees
     * until they open the file. Exact tiling catches it here instead.
     */
    public function test_every_layout_tiles_the_canvas_exactly(): void
    {
        foreach (ItineraryManager::CAPTURA_LAYOUT_SLOTS as $key => $slots) {
            $area = 0.0;
            foreach ($slots as [$x, $y, $w, $h]) {
                $this->assertGreaterThan(0, $w, "$key: a slot has no width");
                $this->assertGreaterThan(0, $h, "$key: a slot has no height");
                $this->assertLessThanOrEqual(1.0001, $x + $w, "$key: a slot runs off the right edge");
                $this->assertLessThanOrEqual(1.0001, $y + $h, "$key: a slot runs off the bottom edge");
                $area += $w * $h;
            }

            $this->assertEqualsWithDelta(1.0, $area, 0.0001, "$key: slots do not cover the canvas exactly");
        }
    }

    public function test_no_two_slots_overlap(): void
    {
        foreach (ItineraryManager::CAPTURA_LAYOUT_SLOTS as $key => $slots) {
            foreach ($slots as $i => $a) {
                foreach (array_slice($slots, $i + 1, null, true) as $j => $b) {
                    $overlapW = min($a[0] + $a[2], $b[0] + $b[2]) - max($a[0], $b[0]);
                    $overlapH = min($a[1] + $a[3], $b[1] + $b[3]) - max($a[1], $b[1]);

                    $this->assertTrue(
                        $overlapW <= 0.0001 || $overlapH <= 0.0001,
                        "$key: slots $i and $j overlap"
                    );
                }
            }
        }
    }

    /** The two tables are consumed together; a mismatch would render blanks. */
    public function test_slot_rectangles_match_the_declared_slot_counts(): void
    {
        foreach (ItineraryManager::CAPTURA_LAYOUTS as $key => $meta) {
            $this->assertArrayHasKey($key, ItineraryManager::CAPTURA_LAYOUT_SLOTS, "$key has no rectangles");
            $this->assertCount(
                $meta['slots'],
                ItineraryManager::CAPTURA_LAYOUT_SLOTS[$key],
                "$key: rectangle count does not match its declared slots"
            );
        }

        $this->assertSameSize(
            ItineraryManager::CAPTURA_LAYOUTS,
            ItineraryManager::CAPTURA_LAYOUT_SLOTS,
            'the two layout tables have drifted apart'
        );
    }

    public function test_it_renders_every_layout_at_the_preview_aspect_ratio(): void
    {
        $service = new CapturaCollageService();

        foreach (array_keys(ItineraryManager::CAPTURA_LAYOUT_SLOTS) as $key) {
            $bytes = $service->render($this->sourcesFor($key), $key);

            $this->assertNotNull($bytes, "$key produced nothing");

            $info = getimagesizefromstring($bytes);
            $this->assertNotFalse($info, "$key did not produce a readable image");
            $this->assertSame(IMAGETYPE_JPEG, $info[2], "$key is not a JPEG");
            // 4:3, matching the preview's aspect-ratio — a different shape
            // would not be what the traveler just chose on screen.
            $this->assertSame(1600, $info[0]);
            $this->assertSame(1200, $info[1]);
        }
    }

    public function test_an_unknown_layout_renders_nothing(): void
    {
        $this->assertNull(
            (new CapturaCollageService())->render([$this->sourceImage()], 'spiral-of-doom')
        );
    }

    public function test_a_picture_count_that_does_not_fill_the_layout_renders_nothing(): void
    {
        // Three pictures cannot fill the four-slot grid; rendering anyway
        // would leave a blank cell in the downloaded file.
        $this->assertNull(
            (new CapturaCollageService())->render(
                array_map(fn () => $this->sourceImage(), range(1, 3)),
                'grid-2x2'
            )
        );
    }
}
