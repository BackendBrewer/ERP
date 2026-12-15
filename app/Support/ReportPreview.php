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

        $brand = self::attachBrandImage($pdf, $academy, $preferLogo);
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
                $pdf->imageVars[$name] = self::png($name === 'academy-logo' ? self::roundLogo($image) : $image);

                return $name;
            }
        }

        return null;
    }

    private static function roundLogo(\GdImage $logo): \GdImage
    {
        $size = 128;
        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);
        $width = imagesx($logo);
        $height = imagesy($logo);
        $side = min($width, $height);
        imagecopyresampled($canvas, $logo, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);
        $radius = ($size - 1) / 2;
        for ($y = 0; $y < $size; $y++) {
            $left = (int) ceil($radius - sqrt($radius ** 2 - ($y - $radius) ** 2));
            if ($left > 0) {
                imageline($canvas, 0, $y, $left - 1, $y, $transparent);
                imageline($canvas, $size - $left, $y, $size - 1, $y, $transparent);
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
