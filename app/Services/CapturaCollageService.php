<?php
namespace App\Services;

use App\Livewire\Traveler\ItineraryManager;

/**
 * Draws a Captura collage with GD and hands back the raw JPEG bytes.
 *
 * Nothing is written to disk: the only consumer streams the result straight
 * to the browser as a download, so there is no stored file to scope to a
 * traveler or a trip, and nothing to clean up afterwards.
 */
class CapturaCollageService
{
    /**
     * 4:3, matching the preview's `aspect-ratio: 4 / 3` in style.css. A square
     * export would be a different shape from what the traveler just chose.
     */
    private const WIDTH  = 1600;
    private const HEIGHT = 1200;

    /** Gutter as a fraction of width, so it scales with the canvas rather
     *  than being a pixel value tuned to one size. */
    private const GUTTER = 0.0125;

    private const QUALITY = 88;

    /**
     * GD decodes to raw pixels: width * height * 4 bytes, whatever the file
     * size on disk. Past this even one image at a time is not worth
     * attempting.
     */
    private const MAX_MEGAPIXELS = 50;

    /**
     * @param  array   $photos     Livewire temporary uploads, in slot order.
     * @param  string  $layoutKey  A key of ItineraryManager::CAPTURA_LAYOUT_SLOTS.
     * @return string|null         Raw JPEG bytes, or null if the pairing is invalid.
     */
    public function render(array $photos, string $layoutKey): ?string
    {
        $slots = ItineraryManager::CAPTURA_LAYOUT_SLOTS[$layoutKey] ?? null;

        if ($slots === null) return null;
        if (count($photos) !== count($slots)) return null;

        set_time_limit(120);

        // GD has no scaled decode: imagecreatefromjpeg() allocates the full
        // width * height * 4 before anything can be resized, so a single
        // 12MP photo needs ~48MB on top of the framework's own baseline.
        // php.ini's 128M is not enough headroom for that plus the canvas, and
        // the resulting failure is fatal and uncatchable. Raised for this
        // request only; the per-photo imagedestroy() below still does the real
        // work of keeping one image in memory at a time.
        $originalLimit = ini_get('memory_limit');
        @ini_set('memory_limit', '512M');

        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));

        $gutter = (int) round(self::WIDTH * self::GUTTER);

        foreach (array_values($photos) as $i => $photo) {
            $this->drawSlot($canvas, $photo->getRealPath(), $slots[$i], $gutter);
        }

        ob_start();
        imagejpeg($canvas, null, self::QUALITY);
        $bytes = ob_get_clean();

        imagedestroy($canvas);
        @ini_set('memory_limit', $originalLimit);

        return $bytes !== false ? $bytes : null;
    }

    /**
     * One picture into one slot: load, draw, free. Holding several decoded
     * images open at once is what exhausts memory_limit, so nothing survives
     * past the imagedestroy() at the end of this method.
     */
    private function drawSlot($canvas, string $path, array $slot, int $gutter): void
    {
        $info = @getimagesize($path);
        if (!$info) return;

        [$srcW, $srcH] = $info;
        if ($srcW < 1 || $srcH < 1) return;
        if (($srcW * $srcH) > self::MAX_MEGAPIXELS * 1_000_000) return;

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            IMAGETYPE_GIF  => @imagecreatefromgif($path),
            default        => null,
        };
        if (!$src) return;

        if ($info[2] === IMAGETYPE_JPEG) {
            $src = $this->applyExifRotation($src, $path);
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        [$fx, $fy, $fw, $fh] = $slot;

        // Half a gutter on each inner edge, a full one against the canvas
        // edge, so spacing reads evenly across the whole collage.
        $half = (int) round($gutter / 2);
        $left   = $fx > 0        ? $half : $gutter;
        $right  = $fx + $fw < 1  ? $half : $gutter;
        $top    = $fy > 0        ? $half : $gutter;
        $bottom = $fy + $fh < 1  ? $half : $gutter;

        $dstX = (int) round($fx * self::WIDTH)  + $left;
        $dstY = (int) round($fy * self::HEIGHT) + $top;
        $dstW = max(1, (int) round($fw * self::WIDTH)  - ($left + $right));
        $dstH = max(1, (int) round($fh * self::HEIGHT) - ($top + $bottom));

        // Centre-crop to fill, matching the preview's object-fit: cover.
        // Letterboxing instead would leave bands the traveler never saw.
        $scale = max($dstW / $srcW, $dstH / $srcH);
        $cropW = (int) round($dstW / $scale);
        $cropH = (int) round($dstH / $scale);
        $cropX = (int) round(($srcW - $cropW) / 2);
        $cropY = (int) round(($srcH - $cropH) / 2);

        imagecopyresampled($canvas, $src, $dstX, $dstY, $cropX, $cropY, $dstW, $dstH, $cropW, $cropH);

        imagedestroy($src);
    }

    /**
     * Phone cameras store the frame unrotated and record the orientation in
     * EXIF. Without this, a picture that previewed upright exports sideways.
     */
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
}
