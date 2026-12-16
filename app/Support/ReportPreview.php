<?php

namespace App\Support;

use App\Models\Academy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class ReportPreview
{
    public static function respond(Request $request, string $view, array $data, string $title, string $format = 'A4-L', bool $preferLogo = false)
    {
        if (! $request->boolean('pdf')) {
            return view($view, $data);
        }

        $academy = $data['academy'] ?? $request->user()?->academy;

        return self::pdf($academy, $title, $format, $preferLogo, function (Mpdf $pdf, ?string $brand) use ($view, $data) {
            $html = view($view, [...$data, 'pdfMode' => true, 'pdfBrand' => $brand])->render();
            $originalLimit = ini_get('pcre.backtrack_limit');
            if (strlen($html) > (int) $originalLimit) {
                ini_set('pcre.backtrack_limit', (string) (2 * strlen($html)));
            }
            try {
                $pdf->WriteHTML($html);
            } finally {
                ini_set('pcre.backtrack_limit', $originalLimit);
            }
        });
    }

    public static function pdf(?Academy $academy, string $title, string $format, bool $preferLogo, callable $render)
    {
        // Windows cannot replace cached font files while another PHP process is reading them.
        $cacheSuffix = PHP_OS_FAMILY === 'Windows' ? '-'.getmypid() : '';
        $pdf = new Mpdf([
            'format' => $format,
            'tempDir' => storage_path('framework/cache/report-pdfs'.$cacheSuffix),
            'margin_left' => 8, 'margin_right' => 8, 'margin_top' => 8, 'margin_bottom' => 8,
            'default_font' => 'dejavusans',
            'default_font_size' => 9,
            'simpleTables' => true,
        ]);
        $pdf->SetTitle($title);
        $pdf->SetDisplayMode('fullwidth');
        $pdf->shrink_tables_to_fit = 1;

        $render($pdf, self::attachBrandImage($pdf, $academy, $preferLogo));

        $filename = Str::slug($title) ?: 'report';

        return response($pdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private static function attachBrandImage(Mpdf $pdf, ?Academy $academy, bool $preferLogo): ?string
    {
        $disk = Storage::disk('public');
        $assets = $preferLogo
            ? [[$academy?->logo, 'academy-logo'], [$academy?->letterhead, 'academy-logo']]
            : [[$academy?->letterhead, 'academy-letterhead'], [$academy?->logo, 'academy-logo']];
        foreach ($assets as [$path, $name]) {
            if (! $path || ! $disk->exists($path)) {
                continue;
            }
            $image = @imagecreatefromstring($disk->get($path));
            if ($image !== false) {
                $pdf->imageVars[$name] = self::png($name === 'academy-logo' ? self::circularImage($image, 128) : $image);

                return $name;
            }
        }

        return null;
    }

    public static function studentPhoto(?string $path): ?string
    {
        if (! $path || ! preg_match('~\Astudent_photos/[a-zA-Z0-9]+\.(?:jpeg|jpg|png|webp|gif|bmp)\z~', $path)) {
            return null;
        }

        $data = Storage::disk('local')->get($path) ?? Storage::disk('public')->get($path);
        $image = $data ? @imagecreatefromstring($data) : false;

        return $image ? self::circularPhoto($image) : null;
    }

    private static function circularPhoto(\GdImage $image): string
    {
        ob_start();
        imagejpeg(self::circularImage($image, 100, transparent: false), null, 82);

        return ob_get_clean();
    }

    private static function circularImage(\GdImage $image, int $size, bool $transparent = true): \GdImage
    {
        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, ! $transparent);
        imagesavealpha($canvas, $transparent);
        $background = $transparent ? imagecolorallocatealpha($canvas, 0, 0, 0, 127) : imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $background);
        $width = imagesx($image);
        $height = imagesy($image);
        $side = min($width, $height);
        imagecopyresampled($canvas, $image, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);
        $radius = ($size - 1) / 2;
        for ($y = 0; $y < $size; $y++) {
            $left = (int) ceil($radius - sqrt($radius ** 2 - ($y - $radius) ** 2));
            if ($left > 0) {
                imageline($canvas, 0, $y, $left - 1, $y, $background);
                imageline($canvas, $size - $left, $y, $size - 1, $y, $background);
            }
        }
        return $canvas;
    }

    private static function png(\GdImage $image): string
    {
        ob_start();
        imagepng($image);

        return ob_get_clean();
    }
}
