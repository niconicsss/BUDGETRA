<?php
namespace Tests\Feature\Services;

use App\Services\CapturaVideoService;
use Tests\TestCase;

class CapturaVideoServiceTest extends TestCase
{
    private CapturaVideoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CapturaVideoService();
    }

    /**
     * ffmpeg is a machine-level install. Teammates do not have it, and nor
     * will a plain host — a hard dependency here would turn the shared suite
     * red for people who never touched this feature.
     */
    private function requireFfmpeg(): void
    {
        if (!$this->service->isAvailable()) {
            $this->markTestSkipped('ffmpeg is not installed on this machine.');
        }
    }

    private function sourceImage(int $w = 800, int $h = 600): object
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        $path = tempnam(sys_get_temp_dir(), 'capvid') . '.jpg';
        imagejpeg($im, $path, 80);
        imagedestroy($im);

        return new class($path) {
            public function __construct(public string $path) {}
            public function getRealPath(): string { return $this->path; }
            public function __destruct() { @unlink($this->path); }
        };
    }

    /** Runs everywhere: no encoder needed to answer the question. */
    public function test_availability_is_reported_as_a_boolean(): void
    {
        $this->assertIsBool($this->service->isAvailable());
    }

    /** Runs everywhere: refused before ffmpeg is ever consulted. */
    public function test_a_single_picture_is_not_a_slideshow(): void
    {
        $this->assertNull($this->service->render([$this->sourceImage()]));
    }

    public function test_no_pictures_renders_nothing(): void
    {
        $this->assertNull($this->service->render([]));
    }

    public function test_it_renders_a_playable_square_mp4(): void
    {
        $this->requireFfmpeg();

        $bytes = $this->service->render([
            $this->sourceImage(1200, 900),
            $this->sourceImage(900, 1200),
            $this->sourceImage(1000, 1000),
        ]);

        $this->assertNotNull($bytes, 'render produced nothing');

        $file = tempnam(sys_get_temp_dir(), 'capvid') . '.mp4';
        file_put_contents($file, $bytes);

        try {
            $probe = $this->probe($file);

            $this->assertSame('h264', $probe['codec_name'] ?? null);
            $this->assertSame('1080', $probe['width'] ?? null);
            $this->assertSame('1080', $probe['height'] ?? null);
            // Three pictures at three seconds each.
            $this->assertEqualsWithDelta(9.0, (float) ($probe['duration'] ?? 0), 0.3);
        } finally {
            @unlink($file);
        }
    }

    public function test_each_allowed_duration_changes_the_length(): void
    {
        $this->requireFfmpeg();

        foreach (CapturaVideoService::ALLOWED_SECONDS as $seconds) {
            $bytes = $this->service->render(
                [$this->sourceImage(), $this->sourceImage()],
                $seconds
            );

            $this->assertNotNull($bytes, "render returned nothing for {$seconds}s");

            $file = tempnam(sys_get_temp_dir(), 'capvid') . '.mp4';
            file_put_contents($file, $bytes);

            try {
                $this->assertEqualsWithDelta(
                    $seconds * 2,
                    (float) ($this->probe($file)['duration'] ?? 0),
                    0.3,
                    "two pictures at {$seconds}s should run " . ($seconds * 2) . ' seconds'
                );
            } finally {
                @unlink($file);
            }
        }
    }

    /**
     * The service builds the -framerate argument, so it clamps rather than
     * trusting its caller — the control and the action both validate, but
     * this is the last place a bad value could become a broken encode.
     */
    public function test_an_unsupported_duration_falls_back_to_the_default(): void
    {
        $this->requireFfmpeg();

        $bytes = $this->service->render([$this->sourceImage(), $this->sourceImage()], 99);
        $this->assertNotNull($bytes);

        $file = tempnam(sys_get_temp_dir(), 'capvid') . '.mp4';
        file_put_contents($file, $bytes);

        try {
            $this->assertEqualsWithDelta(
                CapturaVideoService::DEFAULT_SECONDS * 2,
                (float) ($this->probe($file)['duration'] ?? 0),
                0.3
            );
        } finally {
            @unlink($file);
        }
    }

    public function test_duration_follows_the_picture_count(): void
    {
        $this->requireFfmpeg();

        $bytes = $this->service->render([$this->sourceImage(), $this->sourceImage()]);
        $this->assertNotNull($bytes);

        $file = tempnam(sys_get_temp_dir(), 'capvid') . '.mp4';
        file_put_contents($file, $bytes);

        try {
            $this->assertEqualsWithDelta(6.0, (float) ($this->probe($file)['duration'] ?? 0), 0.3);
        } finally {
            @unlink($file);
        }
    }

    /**
     * The service writes frames to a temp directory and must remove it even
     * when the encode fails; a leak here fills the disk one slideshow at a
     * time, invisibly.
     */
    public function test_it_leaves_no_temp_directories_behind(): void
    {
        $this->requireFfmpeg();

        $before = glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'captura-video-*') ?: [];

        $this->service->render([$this->sourceImage(), $this->sourceImage()]);

        $after = glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'captura-video-*') ?: [];

        $this->assertSameSize($before, $after, 'a temp frame directory was left behind');
    }

    /** @return array<string,string> */
    private function probe(string $file): array
    {
        // The ffprobe that ships beside the ffmpeg the service found (e.g.
        // tools/ffmpeg/bin), which need not be on the PATH; bare "ffprobe"
        // otherwise.
        $ffmpeg  = CapturaVideoService::locateBinary();
        $sibling = $ffmpeg ? dirname($ffmpeg) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'ffprobe.exe' : 'ffprobe') : null;
        $ffprobe = $sibling && is_file($sibling) ? escapeshellarg($sibling) : 'ffprobe';

        $out = [];
        exec(
            $ffprobe . ' -v error -show_entries format=duration -show_entries stream=codec_name,width,height '
            . '-of default=noprint_wrappers=1 ' . escapeshellarg($file) . ' 2>&1',
            $out
        );

        $parsed = [];
        foreach ($out as $line) {
            if (str_contains($line, '=')) {
                [$k, $v] = explode('=', $line, 2);
                $parsed[$k] = $v;
            }
        }

        return $parsed;
    }
}
