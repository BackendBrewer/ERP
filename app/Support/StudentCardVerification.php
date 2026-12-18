<?php

namespace App\Support;

use Mpdf\QrCode\QrCode;

final class StudentCardVerification
{
    public function url(int $academy, int $student): string
    {
        return rtrim(config('app.url'), '/').route('students.cards.verify', [
            'academy' => $academy,
            'student' => $student,
            'proof' => $this->proof($academy, $student),
        ], absolute: false);
    }

    public function matches(int $academy, int $student, string $proof): bool
    {
        return hash_equals($this->proof($academy, $student), $proof);
    }

    public function studentIdForAcademy(string $payload, int $academy): ?int
    {
        // The QR URL is only an envelope. Never navigate to it or fetch it.
        $url = parse_url($payload);

        if ($url === false || !in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)
            || empty($url['host']) || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
            || !preg_match('~/v/([1-9][0-9]{0,17})/([1-9][0-9]{0,17})/([A-Za-z0-9_-]{22})\z~', $url['path'] ?? '', $parts)) {
            return null;
        }

        $student = (int) $parts[2];

        return (int) $parts[1] === $academy && $this->matches($academy, $student, $parts[3])
            ? $student
            : null;
    }

    public function image(string $url): string
    {
        // Render the encoder's matrix as a vector, keeping its four-module quiet zone.
        $qr = new QrCode($url, 'M');
        $size = $qr->getQrSize();
        $modules = $qr->getFinal();
        $path = '';
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($modules[1 + $y * $size + $x]) {
                    $path .= "M{$x} {$y}h1v1h-1z";
                }
            }
        }

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$size.' '.$size.'" shape-rendering="crispEdges">'
            .'<rect width="'.$size.'" height="'.$size.'" fill="#fff"/>'
            .'<path fill="#000" d="'.$path.'"/></svg>'
        );
    }

    private function proof(int $academy, int $student): string
    {
        $key = config('app.key');
        throw_unless(is_string($key) && $key !== '', \RuntimeException::class, 'An application key is required.');

        $tag = substr(hash_hmac('sha256', "student-card:v1:{$academy}:{$student}", $key, true), 0, 16);

        return rtrim(strtr(base64_encode($tag), '+/', '-_'), '=');
    }
}
