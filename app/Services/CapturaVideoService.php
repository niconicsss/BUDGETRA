<?php
namespace App\Services;

use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class CapturaVideoService
{
    private const SIZE = 1080;

    public const DEFAULT_SECONDS = 3;

    /**
     * The only declaration of what durations are permitted. The control, the
     * validation and the encoder all read this, so they cannot drift into
     * disagreeing about what is offered versus what is accepted.
     */
    public const ALLOWED_SECONDS = [1, 2, 3, 5];

    private const MAX_MEGAPIXELS = 50;

    private const ENCODE_TIMEOUT = 90;

    private ?string $binary = null;

    public function isAvailable(): bool
    {
        return $this->binary() !== null;
    }

    private function binary(): ?string
    {
        return $this->binary ??= self::locateBinary();
    }

    /**
     * Where ffmpeg is, in order: FFMPEG_BINARY (config services.ffmpeg.binary)
     * when it points at a real file; the copy kept in the project at
     * tools/ffmpeg/bin (gitignored, see tools/README.md); then the PATH. Null
     * when none of them has one, which leaves the video maker switched off.
     */
    public static function locateBinary(): ?string
    {
        $configured = config('services.ffmpeg.binary');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $bundled = base_path('tools/ffmpeg/bin/' . (PHP_OS_FAMILY === 'Windows' ? 'ffmpeg.exe' : 'ffmpeg'));
        if (is_file($bundled)) {
            return $bundled;
        }

        return (new ExecutableFinder())->find('ffmpeg');
    }

    public function render(array $photos, int $secondsPerPhoto = self::DEFAULT_SECONDS): ?string
    {
        $photos = array_values($photos);

        if (count($photos) < 2) return null;
        if (!$this->binary()) return null;

        // Clamped here, not only at the edge. The control offers valid values
        // and the action validates, but this is what builds the -framerate
        // argument and it must not emit a broken one because something
        // upstream changed later.
        if (!in_array($secondsPerPhoto, self::ALLOWED_SECONDS, true)) {
            $secondsPerPhoto = self::DEFAULT_SECONDS;
        }

        set_time_limit(180);

        $originalLimit = ini_get('memory_limit');
        @ini_set('memory_limit', '512M');

        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'captura-video-' . bin2hex(random_bytes(6));
        mkdir($dir, 0700, true);

        try {
            $frames = 0;
            foreach ($photos as $photo) {
                $target = sprintf('%s%sframe%03d.jpg', $dir, DIRECTORY_SEPARATOR, $frames + 1);
                if ($this->writeFrame($photo->getRealPath(), $target)) {
                    $frames++;
                }
            }

            if ($frames < 2) return null;

            return $this->encode($dir, $secondsPerPhoto);
        } finally {
            $this->deleteDirectory($dir);
            @ini_set('memory_limit', $originalLimit);
        }
    }

    private function writeFrame(string $source, string $target): bool
    {
        $info = @getimagesize($source);
        if (!$info) return false;

        [$srcW, $srcH] = $info;
        if ($srcW < 1 || $srcH < 1) return false;
        if (($srcW * $srcH) > self::MAX_MEGAPIXELS * 1_000_000) return false;

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG  => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => @imagecreatefromwebp($source),
            IMAGETYPE_GIF  => @imagecreatefromgif($source),
            default        => null,
        };
        if (!$src) return false;

        if ($info[2] === IMAGETYPE_JPEG) {
            $src = $this->applyExifRotation($src, $source);
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        $frame = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($frame, 0, 0, imagecolorallocate($frame, 0, 0, 0));

        $scale = max(self::SIZE / $srcW, self::SIZE / $srcH);
        $cropW = (int) round(self::SIZE / $scale);
        $cropH = (int) round(self::SIZE / $scale);
        $cropX = (int) round(($srcW - $cropW) / 2);
        $cropY = (int) round(($srcH - $cropH) / 2);

        imagecopyresampled($frame, $src, 0, 0, $cropX, $cropY, self::SIZE, self::SIZE, $cropW, $cropH);
        imagedestroy($src);

        $ok = imagejpeg($frame, $target, 90);
        imagedestroy($frame);

        return $ok;
    }

    private function applyExifRotation($src, string $path)
    {
        if (!function_exists('exif_read_data')) return $src;

        $exif  = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3       => 180,
            6       => -90,
            8       => 90,
            default => 0,
        };
        if ($angle === 0) return $src;

        $rotated = @imagerotate($src, $angle, 0);
        if (!$rotated) return $src;

        imagedestroy($src);
        return $rotated;
    }

    private function encode(string $dir, int $secondsPerPhoto): ?string
    {
        $output = $dir . DIRECTORY_SEPARATOR . 'out.mp4';

        $process = new Process([
            $this->binary(),
            '-y',
            '-framerate', '1/' . $secondsPerPhoto,
            '-i', $dir . DIRECTORY_SEPARATOR . 'frame%03d.jpg',
            '-c:v', 'libx264',
            '-pix_fmt', 'yuv420p',
            '-r', '30',
            '-movflags', '+faststart',
            $output,
        ]);

        $process->setTimeout(self::ENCODE_TIMEOUT);

        try {
            $process->mustRun();
        } catch (ProcessFailedException|\Throwable) {
            return null;
        }

        if (!is_file($output)) return null;

        $bytes = file_get_contents($output);

        return $bytes !== false ? $bytes : null;
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($dir);
    }
}
