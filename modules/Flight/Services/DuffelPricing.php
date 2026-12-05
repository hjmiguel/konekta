<?php

namespace Modules\Flight\Services;

use RuntimeException;

class DuffelPricing
{
    public function quote(array $offer): array
    {
        $currency = strtoupper($offer['total_currency'] ?? '');
        $amount = (float) ($offer['total_amount'] ?? 0);
        if ($amount <= 0 || !in_array($currency, ['USD', 'EUR'], true)) {
            throw new RuntimeException(__('This flight price cannot be converted to Kwanza.'));
        }

        $rate = (float) setting_item('flight_duffel_' . strtolower($currency) . '_rate', $currency === 'USD' ? 920 : 1000);
        if ($rate <= 0) throw new RuntimeException(__('The flight exchange rate is not configured.'));

        $baseAoa = $amount * $rate;
        $percent = max(0, (float) setting_item('flight_duffel_margin_percent', 0));
        $fixed = max(0, (float) setting_item('flight_duffel_margin_fixed_aoa', 0));
        $passengerCount = max(1, count($offer['passengers'] ?? []));
        $margin = ($baseAoa * $percent / 100) + ($fixed * $passengerCount);

        return [
            'currency' => $currency,
            'offer_amount' => $amount,
            'exchange_rate' => $rate,
            'base_aoa' => round($baseAoa, 2),
            'margin_aoa' => round($margin, 2),
            'selling_aoa' => (int) ceil($baseAoa + $margin),
        ];
    }

    public function formatAoa($amount): string
    {
        return 'Kz ' . number_format((float) $amount, 0, ',', '.');
    }

    public function summary(array $offer): array
    {
        $slices = [];
        $passengerCount = count($offer['passengers'] ?? []);
        $durationMinutes = 0;
        foreach (($offer['slices'] ?? []) as $slice) {
            $segments = $slice['segments'] ?? [];
            $first = $segments[0] ?? [];
            $last = $segments ? end($segments) : [];
            $carriers = [];
            foreach ($segments as $segment) {
                $carrier = $segment['operating_carrier'] ?? $segment['marketing_carrier'] ?? [];
                if (!empty($carrier['name'])) $carriers[$carrier['name']] = $carrier;
            }
            $duration = $this->minutes($slice['duration'] ?? null);
            $durationMinutes += $duration;
            $slices[] = [
                'checked_bags' => $this->minimumBaggage($segments, $passengerCount, 'checked'),
                'carry_on_bags' => $this->minimumBaggage($segments, $passengerCount, 'carry_on'),
                'origin' => $first['origin']['iata_code'] ?? '',
                'destination' => $last['destination']['iata_code'] ?? '',
                'departing_at' => $first['departing_at'] ?? null,
                'arriving_at' => $last['arriving_at'] ?? null,
                'stops' => max(0, count($segments) - 1),
                'segments' => $segments,
                'carriers' => array_values($carriers),
                'duration' => $slice['duration'] ?? null,
            ];
        }

        $firstPassenger = $offer['passengers'][0] ?? [];
        $baggage = [];
        foreach (($firstPassenger['baggages'] ?? []) as $item) {
            $quantity = (int) ($item['quantity'] ?? 0);
            if ($quantity > 0) $baggage[] = $quantity . ' ' . ($item['type'] ?? 'bag');
        }

        return [
            'id' => $offer['id'] ?? '',
            'owner' => $offer['owner'] ?? [],
            'slices' => $slices,
            'total_duration' => $offer['total_duration'] ?? null,
            'expires_at' => $offer['expires_at'] ?? null,
            'passengers' => $offer['passengers'] ?? [],
            'baggage' => $baggage,
            'checked_bag_included' => $slices !== [] && !in_array(0, array_column($slices, 'checked_bags'), true),
            'duration_minutes' => $durationMinutes ?: PHP_INT_MAX,
            'change_conditions' => $offer['conditions']['change_before_departure'] ?? null,
            'refund_conditions' => $offer['conditions']['refund_before_departure'] ?? null,
            'changeable' => !empty($offer['conditions']['change_before_departure']['allowed']),
            'refundable' => !empty($offer['conditions']['refund_before_departure']['allowed']),
            'payment_requires_instant' => (bool) ($offer['payment_requirements']['requires_instant_payment'] ?? true),
        ];
    }

    private function minimumBaggage(array $segments, int $passengerCount, string $type): int
    {
        if (!$segments || !$passengerCount) return 0;

        $allowances = [];
        foreach ($segments as $segment) {
            $passengers = $segment['passengers'] ?? [];
            if (count($passengers) !== $passengerCount) return 0;

            foreach ($passengers as $passenger) {
                $quantity = 0;
                foreach ($passenger['baggages'] ?? [] as $item) {
                    if (($item['type'] ?? null) === $type) {
                        $quantity = max($quantity, (int) ($item['quantity'] ?? 0));
                    }
                }
                $allowances[] = $quantity;
            }
        }

        return min($allowances);
    }

    public function minutes(?string $duration): int
    {
        if (!$duration) return 0;
        preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?/', $duration, $matches);
        return ((int) ($matches[1] ?? 0) * 60) + (int) ($matches[2] ?? 0);
    }

    public function formatDuration(?string $duration): string
    {
        $minutes = $this->minutes($duration);
        if (!$minutes) return __('Duration unavailable');
        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;
        return trim(($hours ? $hours . ' ' . __('h') : '') . ' ' . ($remainder ? $remainder . ' ' . __('min') : ''));
    }
}
