<?php

namespace App\Support;

use App\Models\Internship;
use Illuminate\Support\Carbon;

class InternshipSchedule
{
    /** @return array{monitoring_date: Carbon, pickup_date: Carbon} */
    public function calculate(string|Carbon $deliveryDate, int $durationMonths): array
    {
        $start = Carbon::parse($deliveryDate)->startOfDay();
        $pickup = $this->nextWeekday($start->copy()->addMonthsNoOverflow($durationMonths));
        $monitoring = $this->nextWeekday($start->copy()->addDays((int) floor($start->diffInDays($pickup) / 2)));
        if ($monitoring->greaterThanOrEqualTo($pickup)) {
            $monitoring = $this->previousWeekday($pickup->copy()->subDay());
        }

        return ['monitoring_date' => $monitoring, 'pickup_date' => $pickup];
    }

    public function monitoringDateBetween(string|Carbon $deliveryDate, string|Carbon $pickupDate): Carbon
    {
        $start = Carbon::parse($deliveryDate)->startOfDay();
        $pickup = Carbon::parse($pickupDate)->startOfDay();
        $monitoring = $this->midpointWeekday($start, $pickup);

        return $monitoring->greaterThanOrEqualTo($pickup)
            ? $this->previousWeekday($pickup->copy()->subDay())
            : $monitoring;
    }

    /** @return array{monitoring_date: Carbon, pickup_date: Carbon, progress: int, monitoring_position: int} */
    public function timeline(Internship $internship): array
    {
        $start = Carbon::parse($internship->start_date)->startOfDay();
        $pickup = Carbon::parse($internship->end_date)->startOfDay();
        $monitoring = $internship->monitoring_date
            ? Carbon::parse($internship->monitoring_date)->startOfDay()
            : $this->monitoringDateBetween($start, $pickup);
        return $this->timelineBetween($start, $monitoring, $pickup);
    }

    /** @return array{monitoring_date: Carbon, pickup_date: Carbon, progress: int, monitoring_position: int} */
    public function timelineBetween(string|Carbon $deliveryDate, string|Carbon $monitoringDate, string|Carbon $pickupDate): array
    {
        $start = Carbon::parse($deliveryDate)->startOfDay();
        $pickup = Carbon::parse($pickupDate)->startOfDay();
        $monitoring = Carbon::parse($monitoringDate)->startOfDay();
        $totalDays = max(1, (int) $start->diffInDays($pickup));
        $monitoringPosition = min(100, max(0, (int) round($start->diffInDays($monitoring) / $totalDays * 100)));
        $today = today();
        $progress = $today->lessThanOrEqualTo($start) ? 0
            : ($today->greaterThanOrEqualTo($pickup) ? 100
                : min(99, max(0, (int) floor($start->diffInDays($today) / $totalDays * 100))));

        return [
            'monitoring_date' => $monitoring,
            'pickup_date' => $pickup,
            'progress' => $progress,
            'monitoring_position' => $monitoringPosition,
        ];
    }

    private function midpointWeekday(Carbon $start, Carbon $end): Carbon
    {
        return $this->nextWeekday($start->copy()->addDays((int) floor($start->diffInDays($end) / 2)));
    }

    private function nextWeekday(Carbon $date): Carbon
    {
        while ($date->isWeekend()) $date->addDay();
        return $date;
    }

    private function previousWeekday(Carbon $date): Carbon
    {
        while ($date->isWeekend()) $date->subDay();
        return $date;
    }
}
