<?php

namespace Modules\Flight\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class FlightTicketPdf
{
    public function render(array $details, array $slices, string $bookingCode, ?string $reference, bool $testMode): string
    {
        $layout = json_decode(file_get_contents(__DIR__.'/../Resources/flight-ticket-layout.json'), true, 512, JSON_THROW_ON_ERROR);
        $background = gzuncompress(base64_decode($layout['drawing']));
        foreach ($layout['labels'] as [$x, $y, $size, $font, $label]) {
            $background .= $this->text($label, $x, $y, $size, $font);
        }

        $segments = [];
        foreach ($slices as $slice) {
            array_push($segments, ...($slice['segments'] ?? []));
        }
        $chunks = array_chunk($segments, 2) ?: [[]];
        $carrier = $details['carrier'] ?? $segments[0]['marketing_carrier'] ?? $segments[0]['operating_carrier'] ?? [];
        $name = $carrier['name'] ?? $details['airline'] ?? '';
        $code = $carrier['iata_code'] ?? '';
        $logo = $layout['logos'][$code] ?? $this->fetchLogo($code);
        $documents = [];
        foreach ($details['documents'] as $document) {
            foreach ($document['passenger_ids'] ?? [] as $id) {
                if (!empty($document['unique_identifier'])) {
                    $documents[$id][] = $document['unique_identifier'];
                }
            }
        }

        $links = [];
        foreach ([
            ['Condições gerais de transporte da companhia', $carrier['conditions_of_carriage_url'] ?? null],
            ['Termos de utilização da Konekta', $details['sales_terms_url'] ?? null],
        ] as [$label, $url]) {
            if (is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL)) {
                $links[] = [$label, $url];
            }
        }

        $pages = [];
        foreach ($details['passengers'] ?: [[]] as $passenger) {
            $passengerName = trim(($passenger['given_name'] ?? '').' '.($passenger['family_name'] ?? ''));
            $tickets = array_unique($documents[$passenger['id'] ?? ''] ?? []);
            foreach ($chunks as $chunk) {
                $fields = [
                    'gerado' => $this->date($details['issued_at'] ?? null),
                    'passageiro' => $passengerName ?: 'Consultar reserva',
                    'reserva' => $reference ?: $bookingCode,
                    'bilhete' => $tickets ? implode(' / ', $tickets) : 'Por confirmar',
                    'tarifa' => $details['base_fare'] ?? '-',
                    'taxas' => $details['taxes'] ?? '-',
                    'total' => $details['total'] ?? '-',
                    'pagamento' => $details['payment'] ?? '-',
                    'data_compra' => $this->date($details['issued_at'] ?? null),
                    'contactos' => 'info@konekta.ao  |  '.$bookingCode,
                    'restricao' => 'Consultar as condições específicas da tarifa',
                    'codigo_tour' => $details['tour_code'] ?? '-',
                    'aviso' => $testMode ? 'Ambiente de teste. Sem validade para embarque.' : 'Recibo de viagem. Apresente o cartão de embarque emitido no check-in.',
                    'nome_tarifa' => $details['fare_brand'] ?? 'Consultar tarifa da companhia',
                    'alt_antes' => $this->condition($details['conditions']['change_before_departure'] ?? null),
                    'alt_depois' => $this->condition($details['conditions']['change_after_departure'] ?? null),
                    'cancel_antes' => $this->condition($details['conditions']['refund_before_departure'] ?? null, refund: true),
                    'cancel_depois' => $this->condition($details['conditions']['refund_after_departure'] ?? null, refund: true),
                    'no_show' => $this->condition($details['conditions']['no_show'] ?? null),
                ];
                $page = $background;
                if ($logo) {
                    [$w, $h] = $logo;
                    $scale = min(112 / $w, 30 / $h);
                    $w *= $scale;
                    $h *= $scale;
                    $page .= sprintf("\nq %.3F 0 0 %.3F %.3F %.3F cm /Logo Do Q\n", $w, $h, (595 - $w) / 2, 842 - 24 - (30 + $h) / 2);
                } else {
                    $page .= $this->badge($code, $name);
                }
                $page .= $this->text($name ?: 'COMPANHIA DA RESERVA', 227, 63, 8.6, 'B', 145);
                if ($testMode) {
                    $page .= $this->text('MODELO  |  SEM VALIDADE PARA EMBARQUE', 413, 76, 6.5, 'B', 149);
                }
                $page .= $tickets
                    ? $this->text('RECIBO DE BILHETE ELECTRÓNICO', 357, 94, 11.5, 'B', 204)
                    : $this->text('ITINERÁRIO DE VOO', 435, 94, 11.5, 'B', 126);
                $page .= $this->text('Companhia da reserva: '.($name ?: 'Consultar a reserva'), 37, 112, 8.8, 'I', 305);
                foreach ($chunk as $i => $segment) {
                    $prefix = 'trecho_'.($i + 1).'_';
                    $marketing = $segment['marketing_carrier'] ?? [];
                    $operator = $segment['operating_carrier']['name'] ?? $marketing['name'] ?? '';
                    $page .= $this->text($operator, 37, $i === 0 ? 186.2 : 254.4, 6, 'R', 86);
                    $segmentPassenger = [];
                    foreach ($segment['passengers'] ?? [] as $candidate) {
                        if (isset($passenger['id']) && ($candidate['passenger_id'] ?? null) === $passenger['id']) {
                            $segmentPassenger = $candidate;
                            break;
                        }
                    }
                    $fields += [
                        $prefix.'voo' => ($marketing['iata_code'] ?? '').($segment['marketing_carrier_flight_number'] ?? ''),
                        $prefix.'estado' => 'Confirmado',
                        $prefix.'partida' => $this->airport($segment['origin'] ?? [], $segment['origin_terminal'] ?? null),
                        $prefix.'partida_hora' => $this->date($segment['departing_at'] ?? null),
                        $prefix.'chegada' => $this->airport($segment['destination'] ?? [], $segment['destination_terminal'] ?? null),
                        $prefix.'chegada_hora' => $this->date($segment['arriving_at'] ?? null),
                        $prefix.'classe' => $segmentPassenger['cabin_class_marketing_name'] ?? '-',
                        $prefix.'tarifa' => $segmentPassenger['fare_basis_code'] ?? '-',
                        $prefix.'bagagem' => $this->baggage($segmentPassenger['baggages'] ?? null),
                    ];
                }
                foreach ($fields as $key => $value) {
                    [$x, $y, $width] = $layout['fields'][$key];
                    $page .= $this->text((string) $value, $x, $y, 7, 'R', $width);
                }
                foreach ($links as $i => [$label]) {
                    $page .= $this->text($label, 34.6, 709 + 13 * $i, 7.4, 'B', 260);
                }
                $page .= $this->text('Para informações do voo, consulte a companhia aérea que opera o trecho.', 34.6, 773.7, 7.1);
                $page .= $this->text('Este documento não substitui o cartão de embarque.', 34.6, 822.2, 6.1);
                $pages[] = $page;
            }
        }

        return $this->document($pages, $layout, $logo, $links);
    }

    /** Logo as [width, height, base64 JPEG] (embedded, then Duffel lockup/symbol), or null. */
    public function logo(string $code): ?array
    {
        $code = strtoupper($code);
        $layout = json_decode(file_get_contents(__DIR__.'/../Resources/flight-ticket-layout.json'), true, 512, JSON_THROW_ON_ERROR);
        return $layout['logos'][$code] ?? $this->fetchLogo($code);
    }

    private function condition(?array $condition, bool $refund = false): string
    {
        $allowed = $condition['allowed'] ?? null;
        if ($allowed === null) return 'Consultar companhia';
        if (!$allowed) return $refund ? 'Sem reembolso' : 'Não permitido';
        $label = $refund ? 'Reembolso permitido' : 'Permitido';
        if (!is_numeric($condition['penalty_amount'] ?? null)) return $label.'; penalização por confirmar';
        if ((float) $condition['penalty_amount'] === 0.0) return $label.'; sem penalização indicada';
        if (empty($condition['penalty_currency'])) return $label.'; moeda da penalização por confirmar';

        return $label.'; penalização '.$condition['penalty_amount'].' '.$condition['penalty_currency'];
    }

    private function baggage(?array $bags): string
    {
        if ($bags === null) return 'Consultar';
        $checked = $cabin = 0;
        foreach ($bags as $bag) {
            if (($bag['type'] ?? '') === 'checked') $checked += (int) ($bag['quantity'] ?? 0);
            if (($bag['type'] ?? '') === 'carry_on') $cabin += (int) ($bag['quantity'] ?? 0);
        }

        return "$checked porão / $cabin mão";
    }

    private function airport(array $airport, ?string $terminal): string
    {
        $label = trim(($airport['iata_code'] ?? '').' '.($airport['city_name'] ?? $airport['name'] ?? ''));

        return $terminal ? "$label · T$terminal" : $label;
    }

    private function date(?string $value): string
    {
        return $value ? (new DateTimeImmutable($value))->format('d/m/Y H:i') : '-';
    }

    private function fetchLogo(string $code): ?array
    {
        if (!class_exists(\Imagick::class) || !preg_match('/^[A-Z0-9]{2}$/D', $code)) return null;
        try {
            return Cache::remember('duffel.ticket_logo.'.$code, 86400, function () use ($code) {
                foreach (['full-color-lockup', 'full-color-logo'] as $variant) {
                    $logo = $this->rasterize("https://assets.duffel.com/img/airlines/for-light-background/$variant/$code.svg");
                    if ($logo) return $logo;
                }
                return null;
            });
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function rasterize(string $url): ?array
    {
        try {
            $response = Http::timeout(5)->withOptions(['allow_redirects' => false])->get($url);
            $svg = $response->body();
            if (!$response->successful() || strlen($svg) > 200000
                || !str_contains($svg, '<svg') || preg_match('/<!DOCTYPE|<!ENTITY|<image|<script|<foreignObject|@import|(?:href|src)\s*=\s*["\x27]\s*[^#]/i', $svg)) {
                return null;
            }
            $image = new \Imagick();
            $image->setBackgroundColor('white');
            $image->readImageBlob($svg, 'logo.svg');
            $image->thumbnailImage(215, 68, true);
            $image->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
            $image->setImageFormat('jpeg');
            return [$image->getImageWidth(), $image->getImageHeight(), base64_encode($image->getImageBlob())];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Last-resort logo slot: a vector badge with the airline code, so the ticket header is never empty. */
    private function badge(string $code, string $name): string
    {
        $label = $code !== '' ? $code : strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3));
        $label = $label !== '' ? $label : 'VOO';
        $w = 112;
        $x = (595 - $w) / 2;
        $size = 17;
        $box = sprintf("\nq 0.93 g 0.55 G 0.8 w %.2F 788 %d 30 re B Q\n", $x, $w);
        return $box.$this->text($label, $x + ($w - strlen($label) * $size * 0.62) / 2, 45, $size, 'B', $w);
    }

    private function text(string $value, float $x, float $top, float $size, string $font = 'R', float $width = 520): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]/', ' ', $value);
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean) ?: '';
        $scale = min(100, (int) (100 * $width / max(1, strlen($encoded) * $size * 0.63)));
        return sprintf("\n0 0 0 rg BT /%s %.2F Tf %d Tz 1 0 0 1 %.2F %.2F Tm <%s> Tj ET\n",
            $font, $size, $scale, $x, 841.89 - $top, bin2hex($encoded)
        );
    }

    private function document(array $pages, array $layout, ?array $logo, array $links): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => ''];
        foreach (['Helvetica', 'Helvetica-Bold', 'Helvetica-Oblique'] as $font) {
            $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /$font /Encoding /WinAnsiEncoding >>";
        }
        $resources = '<< /Font << /R 3 0 R /B 4 0 R /I 5 0 R >>';
        if ($logo) {
            [$w, $h, $encoded] = $logo;
            $jpg = base64_decode($encoded);
            $id = count($objects) + 1;
            $objects[$id] = "<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ".strlen($jpg)." >>\nstream\n".$jpg."\nendstream";
            $resources .= " /XObject << /Logo $id 0 R >>";
        }
        $resources .= ' >>';
        $annotations = [];
        foreach ($links as $i => [,$url]) {
            $id = count($objects) + 1;
            $top = 842 - (709 + 13 * $i);
            $bottom = $top - 2;
            $objects[$id] = "<< /Type /Annot /Subtype /Link /Rect [34 $bottom 290 ".($top + 10)."] /Border [0 0 0] /A << /S /URI /URI <".bin2hex($url).'> >> >>';
            $annotations[] = "$id 0 R";
        }
        $annotations = $annotations ? ' /Annots ['.implode(' ', $annotations).']' : '';
        $kids = [];
        foreach ($pages as $page) {
            $id = count($objects) + 1;
            $stream = $id + 1;
            $kids[] = "$id 0 R";
            $objects[$id] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$layout['width']} {$layout['height']}] /Resources $resources /Contents $stream 0 R$annotations >>";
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
