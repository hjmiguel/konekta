<?php

namespace Modules\Flight\Services;

use DateTimeImmutable;

final class FlightTicketPdf
{
    private const INK = '0.10 0.09 0.20';
    private const ACCENT = '0.79 0.08 0.32';
    private const MUTED = '0.33 0.31 0.39';
    private const TINT = '0.97 0.95 0.98';
    private const WHITE = '1 1 1';

    public function render(array $details, array $slices, string $bookingCode, ?string $reference, bool $testMode): string
    {
        $segments = [];
        foreach ($slices as $slice) {
            foreach ($slice['segments'] ?? [] as $segment) {
                $segments[] = $segment;
            }
        }
        $chunks = array_chunk($segments, 4) ?: [[]];
        $airline = $details['airline'] ?? $segments[0]['marketing_carrier']['name'] ?? $segments[0]['operating_carrier']['name'] ?? '';
        $documents = [];
        foreach ($details['documents'] as $document) {
            foreach ($document['passenger_ids'] ?? [] as $id) {
                if (!empty($document['unique_identifier'])) {
                    $documents[$id][] = $document['unique_identifier'];
                }
            }
        }

        $pages = [];
        foreach ($details['passengers'] ?: [[]] as $passenger) {
            $name = trim(($passenger['given_name'] ?? '').' '.($passenger['family_name'] ?? ''));
            $tickets = array_unique($documents[$passenger['id'] ?? ''] ?? []);
            foreach ($chunks as $chunk) {
                $pages[] = $this->page($chunk, $name, $tickets, $airline, $bookingCode, $reference, $testMode);
            }
        }

        return $this->document($pages);
    }

    private function page(array $segments, string $name, array $tickets, string $airline, string $bookingCode, ?string $reference, bool $testMode): string
    {
        $page = $this->box(0, 0, 595, 122, self::INK);
        $page .= $this->box(36, 28, 4, 66, self::ACCENT);
        $page .= $this->text('COMPANHIA AÉREA / AIRLINE', 51, 40, 10, true, self::WHITE);
        $page .= $this->text($airline ?: 'Consultar a reserva / See booking', 51, 70, 24, true, self::WHITE, 490);
        $page .= $this->text($tickets ? 'Bilhete electrónico / Electronic ticket' : 'Itinerário de voo / Flight itinerary', 51, 99, 13, false, self::WHITE);
        if ($testMode) {
            $page .= $this->text('TESTE / TEST', 443, 40, 11, true, self::WHITE);
        }

        $page .= $this->text('VIAJANTE / TRAVELER', 36, 154, 10, true, self::MUTED);
        $page .= $this->text($name ?: 'Consultar a reserva / See booking', 36, 177, 19, true, self::INK, 520);
        $page .= $this->box(36, 194, 523, 68, self::TINT);
        $page .= $this->text('LOCALIZADOR / AIRLINE REFERENCE', 50, 217, 9, true, self::MUTED);
        $page .= $this->text($reference ?: 'Consultar a reserva', 50, 242, 17, true, self::INK, 200);
        $page .= $this->text('RESERVA KONEKTA / BOOKING', 312, 217, 9, true, self::MUTED);
        $page .= $this->text($bookingCode, 312, 242, 17, true, self::INK, 222);
        if ($tickets) {
            $page .= $this->text('N.º DO BILHETE / TICKET NO.  '.implode(' / ', $tickets), 36, 290, 11, true, self::INK, 520);
        }
        $page .= $this->text('PERCURSO / FLIGHT DETAILS', 36, 321, 11, true, self::ACCENT);

        foreach ($segments as $i => $segment) {
            $top = 335 + (102 * $i);
            $marketing = $segment['marketing_carrier'] ?? [];
            $operator = $segment['operating_carrier']['name'] ?? $marketing['name'] ?? '';
            $number = ($marketing['iata_code'] ?? '').($segment['marketing_carrier_flight_number'] ?? '');
            $page .= $this->box(36, $top, 523, 92, self::TINT);
            $flight = trim($number.($operator ? "  |  Operado por / Operated by $operator" : ''));
            $page .= $this->text($flight, 50, $top + 19, 10, true, self::MUTED, 495);
            $page .= $this->text($segment['origin']['iata_code'] ?? '-', 50, $top + 46, 23, true);
            $page .= $this->text('>', 278, $top + 46, 18, true, self::ACCENT);
            $page .= $this->text($segment['destination']['iata_code'] ?? '-', 317, $top + 46, 23, true);
            $page .= $this->text($segment['origin']['city_name'] ?? $segment['origin']['name'] ?? '', 50, $top + 64, 10, false, self::MUTED, 217);
            $page .= $this->text($segment['destination']['city_name'] ?? $segment['destination']['name'] ?? '', 317, $top + 64, 10, false, self::MUTED, 218);
            $page .= $this->text('Partida / Dep.  '.$this->date($segment['departing_at'] ?? null), 50, $top + 82, 11, true);
            $page .= $this->text('Chegada / Arr.  '.$this->date($segment['arriving_at'] ?? null), 317, $top + 82, 11, true);
        }
        if (!$segments) {
            $page .= $this->text('Consulte o itinerário na sua reserva / See the itinerary in your booking.', 36, 351, 12);
        }
        $page .= $this->box(36, 758, 523, 1, self::TINT);
        $page .= $this->text('Horários locais. Consulte a companhia operadora para o check-in e cartão de embarque.', 36, 778, 10, false, self::MUTED, 520);
        $page .= $this->text('Local times. Check with the operating airline for check-in and your boarding pass.', 36, 796, 10, false, self::MUTED, 520);
        $page .= $this->text('Escritório de venda / Sales office: Konekta  |  info@konekta.ao', 36, 820, 11, true, self::ACCENT, 520);

        return $page;
    }

    private function date(?string $value): string
    {
        return $value ? (new DateTimeImmutable($value))->format('d/m/Y H:i') : '-';
    }

    private function box(int $x, int $top, int $width, int $height, string $color): string
    {
        $y = 842 - $top - $height;

        return "$color rg $x $y $width $height re f\n";
    }

    private function text(string $value, int $x, int $top, int $size, bool $bold = false, string $color = self::INK, int $width = 520): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]/', ' ', $value);
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean);
        $scale = min(100, (int) (100 * $width / max(1, strlen($encoded) * $size * 0.75)));
        $y = 842 - $top;
        $font = $bold ? 'F2' : 'F1';
        $hex = bin2hex($encoded);

        return "$color rg BT /$font $size Tf $scale Tz 1 0 0 1 $x $y Tm <$hex> Tj ET\n";
    }

    private function document(array $pages): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];
        foreach ($pages as $page) {
            $id = count($objects) + 1;
            $stream = $id + 1;
            $kids[] = "$id 0 R";
            $objects[$id] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $stream 0 R >>";
            $objects[$stream] = '<< /Length '.strlen($page)." >>\nstream\n".$page.'endstream';
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($pages).' >>';
        $pdf = "%PDF-1.4\n";
        $index = "0000000000 65535 f \n";
        foreach ($objects as $id => $object) {
            $index .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = count($objects) + 1;

        return $pdf."xref\n0 $count\n$index"."trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
