<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\IncidentIssueRegister;
use App\Models\WeekendRule;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class SlaCalculatorService
{
    /** @var array<int, bool> */
    private array $weekendDays = [];

    /** @var array<string, bool> */
    private array $holidayDates = [];

    public function __construct()
    {
        $this->weekendDays = WeekendRule::query()
            ->where('is_weekend', true)
            ->pluck('day_of_week')
            ->mapWithKeys(fn ($day) => [(int) $day => true])
            ->all();

        $this->holidayDates = Holiday::query()
            ->where('is_active', true)
            ->pluck('holiday_date')
            ->mapWithKeys(fn ($date) => [Carbon::parse($date)->toDateString() => true])
            ->all();
    }

    public function isNonWorkingDay(Carbon $date): bool
    {
        if (!empty($this->weekendDays[$date->dayOfWeek])) {
            return true;
        }

        return !empty($this->holidayDates[$date->toDateString()]);
    }

    /**
     * Count whole non-working days (weekends + active holidays) strictly inside (start, end].
     */
    public function countNonWorkingDaysBetween(Carbon $start, Carbon $end): int
    {
        if ($end->lte($start)) {
            return 0;
        }

        $startDay = $start->copy()->startOfDay()->addDay();
        $endDay   = $end->copy()->startOfDay();

        if ($startDay->gt($endDay)) {
            return 0;
        }

        $nonWorking = 0;
        foreach (CarbonPeriod::create($startDay, $endDay) as $day) {
            if ($this->isNonWorkingDay($day)) {
                $nonWorking++;
            }
        }

        return $nonWorking;
    }

    
    public function evaluate(IncidentIssueRegister $incident): array {

        $priority = $incident->priority_status ?? 'Medium';
        $genAt    = $incident->call_generated_at;
        $attAt    = $incident->call_attended_at;
        $cloAt    = $incident->call_closed_at;

        // 1. Response Time
        $responseText    = '-';
        $responseMinutes = null;

        if ($genAt && $attAt) {

            $totalSeconds = max(0, $genAt->diffInSeconds($attAt, false));

            // Exclude weekends and active holidays
            $nonWorkingDays   = $this->countNonWorkingDaysBetween($genAt, $attAt);
            $effectiveSeconds = max(0, $totalSeconds - ($nonWorkingDays * 86400));

            $responseMinutes = $effectiveSeconds / 60;
            $responseText    = $this->formatDuration($effectiveSeconds);
        }

        $maxResponseMins = match ($priority) {
            'Critical' => 30,
            'High'     => 60,
            'Medium'   => 120,
            'Low'      => 180,
            default    => 120,
        };

        $responseMiss = $responseMinutes !== null
            ? ($responseMinutes > $maxResponseMins)
            : false;


        // 2. Resolution Time
        $resolutionText    = '-';
        $resolutionMiss    = false;
        $resolutionMinutes = null;

        if ($genAt && $cloAt) {

            $totalSeconds = max(0, $genAt->diffInSeconds($cloAt, false));

            if ($priority === 'Low') {

                // Low uses normal calendar time
                $resolutionText    = $this->formatDuration($totalSeconds);
                $resolutionMinutes = $totalSeconds / 60;

            } else {

                // Critical, High and Medium exclude weekends and active holidays
                $nonWorkingDays   = $this->countNonWorkingDaysBetween($genAt, $cloAt);
                $effectiveSeconds = max(0, $totalSeconds - ($nonWorkingDays * 86400));

                $resolutionText    = $this->formatDuration($effectiveSeconds);
                $resolutionMinutes = $effectiveSeconds / 60;
            }
        }


        // 3. Resolution SLA Limit
        $maxResolutionMinutes = match ($priority) {
            'Critical' => 1 * 1440,
            'High'     => 2 * 1440,
            'Medium'   => 3 * 1440,
            'Low'      => 7 * 1440,
            default    => 3 * 1440,
        };

        $resolutionMiss = $resolutionMinutes !== null ? ($resolutionMinutes > $maxResolutionMinutes) : false;
            

        // 4. Response Penalty Days
        $responsePenaltyDays = 0;

        if ($responseMiss && $responseMinutes !== null) {

            $dailyMin = 24 * 60;
            $slaExceedMin = $responseMinutes - $maxResponseMins;
            $responsePenaltyDays = (int) ceil($slaExceedMin / $dailyMin);               
            
        }


        // 5. Resolution Penalty Days
        $resolutionPenaltyDays = 0;

        if ($resolutionMiss && $resolutionMinutes !== null) {

            $dailyMin = 24 * 60;

            $slaExceedMin = $resolutionMinutes - $maxResolutionMinutes;
            $resolutionPenaltyDays = (int) ceil($slaExceedMin / $dailyMin);
                         
        }


        // 6. Final Penalty Amount
        $penaltyDays = max($responsePenaltyDays, $resolutionPenaltyDays);
        $penaltyAmount = $penaltyDays * 1500;


        return [
            'response_time'           => $responseText,
            'resolution_time'         => $resolutionText,

            'response_time_minutes'   => $responseMinutes,
            'resolution_time_minutes' => $resolutionMinutes,

            'response_sla_miss'       => $responseMiss,
            'resolution_sla_miss'     => $resolutionMiss,

            'penalty_amount'          => $penaltyAmount,
        ];
    }


    private function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }

        $days    = intdiv($seconds, 86400);
        $hours   = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . 'd';
        }
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($minutes > 0 || empty($parts)) {
            $parts[] = $minutes . 'm';
        }

        return implode(' ', $parts);
    }

    public function formatMinutes($minutes): string
    {
        if ($minutes === null) {
            return '-';
        }

        $totalMinutes = (int) round($minutes);

        $days = intdiv($totalMinutes, 1440);
        $hours = intdiv($totalMinutes % 1440, 60);
        $mins = $totalMinutes % 60;

        $parts = [];

        if ($days > 0) {
            $parts[] = $days . 'd';
        }

        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }

        if ($mins > 0 || empty($parts)) {
            $parts[] = $mins . 'm';
        }

        return implode(' ', $parts);
    }


    public function calculateWorkingSeconds(Carbon $start, Carbon $end, ?string $priority = null): int {
        
        if ($end->lte($start)) {
            return 0;
        }

        // Low priority: count all calendar time.
        if (strcasecmp($priority ?? '', 'Low') === 0) {
            return $end->getTimestamp() - $start->getTimestamp();
        }

        $totalSeconds = $end->getTimestamp() - $start->getTimestamp();

        $excludedSeconds = 0;

        $currentDay = $start->copy()->startOfDay();
        $lastDay = $end->copy()->startOfDay();

        while ($currentDay->lte($lastDay)) {

            // Exclude weekends and active holidays.
            if ($this->isNonWorkingDay($currentDay)) {

                $dayStart = $currentDay->copy()->startOfDay();
                $dayEnd = $dayStart->copy()->addDay();

                // Calculate only the overlapping portion of this day.
                $overlapStart = $start->gt($dayStart)
                    ? $start
                    : $dayStart;

                $overlapEnd = $end->lt($dayEnd)
                    ? $end
                    : $dayEnd;

                if ($overlapEnd->gt($overlapStart)) {
                    $excludedSeconds +=
                        $overlapEnd->getTimestamp() -
                        $overlapStart->getTimestamp();
                }
            }

            $currentDay->addDay();
        }

        return max(0, $totalSeconds - $excludedSeconds);
    }

}