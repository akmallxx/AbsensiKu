<?php

namespace App\Core;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Centralized attendance time, shift/grace-period evaluation, workday/holiday calendar,
 * absence (Alpha) detection, and duration rules shared across check-in/out, recaps, and payroll.
 */
class AttendancePolicyService
{
    public const DEFAULT_GRACE_MINUTES = 10;
    public const DEFAULT_WORK_DAYS     = '1,2,3,4,5';

    public static function timezoneForZone(?string $zona): string
    {
        return match (strtoupper(trim((string) $zona))) {
            'WITA'  => 'Asia/Makassar',
            'WIT'   => 'Asia/Jayapura',
            default => 'Asia/Jakarta',
        };
    }

    /**
     * Returns the current server date & time in the branch's timezone.
     *
     * @param array<string, mixed>|null $lokasi
     *
     * @return array{date: string, time: string, timezone: string}
     */
    public static function nowForBranch(?array $lokasi): array
    {
        $tzName = self::timezoneForZone($lokasi['zona_waktu'] ?? null);
        $now    = new DateTimeImmutable('now', new DateTimeZone($tzName));

        return [
            'date'     => $now->format('Y-m-d'),
            'time'     => $now->format('H:i:s'),
            'timezone' => $tzName,
        ];
    }

    /**
     * Parses comma-separated ISO weekday numbers ('1,2,3,4,5' => Mon..Fri, '7' => Sun).
     *
     * @return list<int>
     */
    public static function parseWorkDays(?string $workDaysStr): array
    {
        $parts = array_filter(array_map('intval', explode(',', (string) $workDaysStr)), static fn ($d) => $d >= 1 && $d <= 7);

        return $parts !== [] ? array_values(array_unique($parts)) : [1, 2, 3, 4, 5];
    }

    public static function companyDefaultWorkDays(?BaseConnection $db = null): string
    {
        $db ??= \Config\Database::connect();
        try {
            if ($db->tableExists('org_companies')) {
                $row = $db->table('org_companies')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
                if ($row && ! empty($row['work_days'])) {
                    return (string) $row['work_days'];
                }
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return self::DEFAULT_WORK_DAYS;
    }

    /**
     * Loads active holiday map ['YYYY-MM-DD' => 'Holiday Name'] for date range & optional branch.
     *
     * @return array<string, string>
     */
    public static function getHolidayMap(string $startDate, string $endDate, ?int $branchId = null, ?BaseConnection $db = null): array
    {
        $db ??= \Config\Database::connect();
        if (! $db->tableExists('hr_holidays')) {
            return [];
        }

        $builder = $db->table('hr_holidays')
            ->where('is_active', 1)
            ->where('holiday_date >=', $startDate)
            ->where('holiday_date <=', $endDate);

        if ($branchId !== null && $branchId > 0) {
            $builder->groupStart()
                ->where('branch_id', null)
                ->orWhere('branch_id', $branchId)
                ->groupEnd();
        }

        $map = [];
        foreach ($builder->orderBy('branch_id', 'ASC')->get()->getResultArray() as $row) {
            $map[(string) $row['holiday_date']] = (string) $row['name'];
        }

        return $map;
    }

    /**
     * Returns true if $date is a scheduled workday for $workDays and not in $holidayMap.
     *
     * @param list<int>             $workDays
     * @param array<string, string> $holidayMap
     */
    public static function isScheduledWorkday(string $date, array $workDays, array $holidayMap): bool
    {
        if (isset($holidayMap[$date])) {
            return false;
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return false;
        }

        return in_array((int) date('N', $ts), $workDays, true);
    }

    /**
     * Resolves effective shift schedule (start_time, end_time, grace_minutes) for an employee on a date.
     * Priority: assigned hr_employee_shifts -> branch default shift -> branch jam_masuk/jam_pulang.
     *
     * @param array<string, mixed>|null $lokasi
     *
     * @return array{start_time: string, end_time: string, grace_minutes: int, source: string}
     */
    public static function resolveShiftSchedule(
        int $pegawaiId,
        string $workDate,
        ?array $lokasi = null,
        ?BaseConnection $db = null
    ): array {
        $db ??= \Config\Database::connect();

        if ($pegawaiId > 0 && $db->tableExists('hr_employee_shifts') && $db->tableExists('hr_shifts')) {
            $assigned = $db->table('hr_employee_shifts es')
                ->select('s.start_time, s.end_time, s.grace_minutes')
                ->join('hr_shifts s', 's.id = es.shift_id')
                ->where('es.id_pegawai', $pegawaiId)
                ->where('es.effective_from <=', $workDate)
                ->groupStart()
                    ->where('es.effective_to', null)
                    ->orWhere('es.effective_to >=', $workDate)
                ->groupEnd()
                ->orderBy('es.effective_from', 'DESC')
                ->orderBy('es.id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            if ($assigned) {
                return [
                    'start_time'    => (string) $assigned['start_time'],
                    'end_time'      => (string) $assigned['end_time'],
                    'grace_minutes' => max(0, (int) ($assigned['grace_minutes'] ?? self::DEFAULT_GRACE_MINUTES)),
                    'source'        => 'shift',
                ];
            }
        }

        $grace = self::DEFAULT_GRACE_MINUTES;
        if ($db->tableExists('hr_shifts')) {
            $defaultShift = $db->table('hr_shifts')
                ->where('is_default', 1)
                ->orderBy('id', 'ASC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if ($defaultShift) {
                $grace = max(0, (int) ($defaultShift['grace_minutes'] ?? self::DEFAULT_GRACE_MINUTES));
            }
        }

        $start = ! empty($lokasi['jam_masuk']) ? (string) $lokasi['jam_masuk'] : '09:00:00';
        $end   = ! empty($lokasi['jam_pulang']) ? (string) $lokasi['jam_pulang'] : '17:00:00';

        return [
            'start_time'    => $start,
            'end_time'      => $end,
            'grace_minutes' => $grace,
            'source'        => 'branch',
        ];
    }

    /**
     * Evaluates lateness taking grace_minutes into account.
     *
     * @return array{is_late: bool, late_seconds: int, label: string}
     */
    public static function evaluateLateness(?string $jamMasuk, string $startTime, int $graceMinutes = 0): array
    {
        if (empty($jamMasuk) || $jamMasuk === '00:00:00') {
            return ['is_late' => false, 'late_seconds' => 0, 'label' => 'Belum Masuk'];
        }

        $inSec       = self::timeToSeconds($jamMasuk);
        $startSec    = self::timeToSeconds($startTime);
        $deadlineSec = $startSec + max(0, $graceMinutes) * 60;

        if ($inSec <= $deadlineSec) {
            return ['is_late' => false, 'late_seconds' => 0, 'label' => 'Tepat Waktu'];
        }

        $lateSeconds = $inSec - $startSec;
        $hours       = intdiv($lateSeconds, 3600);
        $mins        = intdiv($lateSeconds % 3600, 60);

        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours . ' jam';
        }
        if ($mins > 0 || $hours === 0) {
            $parts[] = $mins . ' menit';
        }

        return [
            'is_late'      => true,
            'late_seconds' => $lateSeconds,
            'label'        => 'Terlambat ' . implode(' ', $parts),
        ];
    }

    /**
     * Calculates worked duration in seconds & formatted label. Returns 0 / '—' if incomplete or reversed.
     *
     * @return array{seconds: int, label: string}
     */
    public static function calculateDuration(
        ?string $jamMasuk,
        ?string $jamKeluar,
        ?string $tanggalMasuk = null,
        ?string $tanggalKeluar = null
    ): array {
        if (empty($jamMasuk) || empty($jamKeluar) || $jamMasuk === '00:00:00' || $jamKeluar === '00:00:00') {
            return ['seconds' => 0, 'label' => '—'];
        }

        $hasDates = ! empty($tanggalMasuk)
            && ! empty($tanggalKeluar)
            && $tanggalMasuk !== '0000-00-00'
            && $tanggalKeluar !== '0000-00-00';

        if ($hasDates) {
            $inTs  = strtotime($tanggalMasuk . ' ' . $jamMasuk);
            $outTs = strtotime($tanggalKeluar . ' ' . $jamKeluar);
        } else {
            $inTs  = strtotime('1970-01-01 ' . $jamMasuk);
            $outTs = strtotime('1970-01-01 ' . $jamKeluar);
        }

        if ($inTs === false || $outTs === false || $outTs <= $inTs) {
            return ['seconds' => 0, 'label' => '—'];
        }

        $secs  = $outTs - $inTs;
        $hours = intdiv($secs, 3600);
        $mins  = intdiv($secs % 3600, 60);

        return [
            'seconds' => $secs,
            'label'   => $hours . ' j ' . $mins . ' m',
        ];
    }

    /**
     * Evaluates a single calendar day for an employee (present, late, leave, holiday, pending, or alpha).
     *
     * @param array<string, mixed>|null $lokasi
     * @param array<string, mixed>|null $presensiRow
     * @param string|null               $leaveNote
     * @param array<string, string>     $holidayMap
     * @param list<int>                 $workDays
     * @param array<string, string>|null $nowOverride ['date' => 'Y-m-d', 'time' => 'H:i:s']
     *
     * @return array<string, mixed>
     */
    public static function evaluateDayForEmployee(
        int $pegawaiId,
        string $date,
        ?array $lokasi,
        ?array $presensiRow,
        ?string $leaveNote,
        array $holidayMap,
        array $workDays,
        ?string $joinDate = null,
        ?BaseConnection $db = null,
        ?array $nowOverride = null,
        ?array $schedOverride = null
    ): array {
        $db ??= \Config\Database::connect();
        $sched = $schedOverride ?? self::resolveShiftSchedule($pegawaiId, $date, $lokasi, $db);

        if (! empty($joinDate) && $joinDate !== '0000-00-00' && $date < $joinDate) {
            return [
                'date'          => $date,
                'code'          => 'pre_join',
                'status'        => 'Belum Aktif',
                'is_workday'    => false,
                'late_seconds'  => 0,
                'worked_seconds'=> 0,
                'late_label'    => '—',
                'worked_label'  => '—',
                'missing_out'   => false,
                'note'          => 'Sebelum tgl bergabung',
            ];
        }

        if ($presensiRow) {
            $eval       = self::evaluateLateness($presensiRow['jam_masuk'] ?? '', $sched['start_time'], $sched['grace_minutes']);
            $dur        = self::calculateDuration(
                $presensiRow['jam_masuk'] ?? '',
                $presensiRow['jam_keluar'] ?? '',
                $presensiRow['tanggal_masuk'] ?? null,
                $presensiRow['tanggal_keluar'] ?? null
            );
            $missingOut = empty($presensiRow['jam_keluar']) || $presensiRow['jam_keluar'] === '00:00:00';

            return [
                'date'           => $date,
                'code'           => $eval['is_late'] ? 'late' : 'present',
                'status'         => $eval['is_late'] ? 'Terlambat' : 'Tepat Waktu',
                'is_workday'     => true,
                'late_seconds'   => $eval['late_seconds'],
                'worked_seconds' => $dur['seconds'],
                'late_label'     => $eval['label'],
                'worked_label'   => $dur['label'],
                'missing_out'    => $missingOut,
                'note'           => (string) ($presensiRow['catatan_masuk'] ?? ''),
                'presensi'       => $presensiRow,
            ];
        }

        if (isset($holidayMap[$date])) {
            return [
                'date'           => $date,
                'code'           => 'holiday',
                'status'         => 'Libur',
                'is_workday'     => false,
                'late_seconds'   => 0,
                'worked_seconds' => 0,
                'late_label'     => '—',
                'worked_label'   => '—',
                'missing_out'    => false,
                'note'           => $holidayMap[$date],
            ];
        }

        $dow = (int) date('N', (int) strtotime($date));
        if (! in_array($dow, $workDays, true)) {
            return [
                'date'           => $date,
                'code'           => 'holiday',
                'status'         => 'Libur',
                'is_workday'     => false,
                'late_seconds'   => 0,
                'worked_seconds' => 0,
                'late_label'     => '—',
                'worked_label'   => '—',
                'missing_out'    => false,
                'note'           => 'Akhir Pekan',
            ];
        }

        if ($leaveNote !== null && $leaveNote !== '') {
            return [
                'date'           => $date,
                'code'           => 'leave',
                'status'         => 'Izin / Cuti',
                'is_workday'     => true,
                'late_seconds'   => 0,
                'worked_seconds' => 0,
                'late_label'     => '—',
                'worked_label'   => '—',
                'missing_out'    => false,
                'note'           => $leaveNote,
            ];
        }

        $branchNow = $nowOverride ?? self::nowForBranch($lokasi);
        $isAlpha   = ($date < $branchNow['date'])
            || ($date === $branchNow['date'] && $branchNow['time'] > $sched['end_time']);

        return [
            'date'           => $date,
            'code'           => $isAlpha ? 'alpha' : 'pending',
            'status'         => $isAlpha ? 'Alpha' : 'Belum Presensi',
            'is_workday'     => true,
            'late_seconds'   => 0,
            'worked_seconds' => 0,
            'late_label'     => '—',
            'worked_label'   => '—',
            'missing_out'    => false,
            'note'           => $isAlpha ? 'Tidak hadir tanpa keterangan' : 'Shift masih berjalan',
        ];
    }

    /**
     * Batch-computes period attendance summaries (working_days, attendance_days, late_count,
     * late_seconds, worked_seconds, leave_days, alpha_days, and optional daily timeline)
     * across a list of employees without N+1 queries.
     *
     * @param list<array<string, mixed>> $employees Must include id, lokasi_presensi, join_date(opt)
     * @param array<string, string>|null $nowOverride
     *
     * @return array<int, array<string, mixed>> Keyed by employee id
     */
    public static function summarizePeriodForEmployees(
        array $employees,
        string $startDate,
        string $endDate,
        ?BaseConnection $db = null,
        bool $includeDaily = false,
        ?array $nowOverride = null
    ): array {
        $db ??= \Config\Database::connect();
        if ($employees === []) {
            return [];
        }

        $empIds = array_values(array_unique(array_map(static fn ($e) => (int) $e['id'], $employees)));

        // Load branches + company default workdays
        $defaultWorkDaysStr = self::companyDefaultWorkDays($db);
        $branchMap          = [];
        if ($db->tableExists('mst_lokasi_presensi')) {
            foreach ($db->table('mst_lokasi_presensi')->get()->getResultArray() as $br) {
                $branchMap[(int) $br['id']] = $br;
            }
        }

        // Load holidays once for the full range
        $holidayAll = [];
        if ($db->tableExists('hr_holidays')) {
            foreach (
                $db->table('hr_holidays')
                    ->where('is_active', 1)
                    ->where('holiday_date >=', $startDate)
                    ->where('holiday_date <=', $endDate)
                    ->get()
                    ->getResultArray() as $h
            ) {
                $bid = ! empty($h['branch_id']) ? (int) $h['branch_id'] : 0;
                $holidayAll[$bid][(string) $h['holiday_date']] = (string) $h['name'];
            }
        }

        // Load presensi once
        $presensiMap = [];
        foreach (
            $db->table('dat_presensi')
                ->whereIn('id_pegawai', $empIds)
                ->where('tanggal_masuk >=', $startDate)
                ->where('tanggal_masuk <=', $endDate)
                ->get()
                ->getResultArray() as $pr
        ) {
            $presensiMap[(int) $pr['id_pegawai']][(string) $pr['tanggal_masuk']] = $pr;
        }

        // Load approved ketidakhadiran overlapping the range once
        $leaveRanges = [];
        if ($db->tableExists('dat_ketidakhadiran')) {
            foreach (
                $db->table('dat_ketidakhadiran')
                    ->whereIn('id_pegawai', $empIds)
                    ->where('status_pengajuan', 'disetujui')
                    ->where('tanggal_awal <=', $endDate)
                    ->where('tanggal_akhir >=', $startDate)
                    ->get()
                    ->getResultArray() as $lv
            ) {
                $leaveRanges[(int) $lv['id_pegawai']][] = $lv;
            }
        }

        // Load default shift grace & assigned employee shifts once (no N+1)
        $defaultGrace = self::DEFAULT_GRACE_MINUTES;
        $empShifts    = [];
        if ($db->tableExists('hr_shifts')) {
            $defRow = $db->table('hr_shifts')->where('is_default', 1)->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
            if ($defRow) {
                $defaultGrace = max(0, (int) ($defRow['grace_minutes'] ?? self::DEFAULT_GRACE_MINUTES));
            }
            if ($db->tableExists('hr_employee_shifts')) {
                foreach (
                    $db->table('hr_employee_shifts es')
                        ->select('es.id_pegawai, es.effective_from, es.effective_to, s.start_time, s.end_time, s.grace_minutes')
                        ->join('hr_shifts s', 's.id = es.shift_id')
                        ->whereIn('es.id_pegawai', $empIds)
                        ->where('es.effective_from <=', $endDate)
                        ->groupStart()
                            ->where('es.effective_to', null)
                            ->orWhere('es.effective_to >=', $startDate)
                        ->groupEnd()
                        ->orderBy('es.effective_from', 'DESC')
                        ->orderBy('es.id', 'DESC')
                        ->get()
                        ->getResultArray() as $sr
                ) {
                    $empShifts[(int) $sr['id_pegawai']][] = $sr;
                }
            }
        }

        $dates  = [];
        $curTs  = strtotime($startDate);
        $endTs  = strtotime($endDate);
        while ($curTs !== false && $endTs !== false && $curTs <= $endTs) {
            $dates[] = date('Y-m-d', $curTs);
            $curTs   = strtotime('+1 day', $curTs);
        }

        $results = [];
        foreach ($employees as $emp) {
            $eid    = (int) $emp['id'];
            $bid    = (int) ($emp['lokasi_presensi'] ?? 0);
            $lokasi = $branchMap[$bid] ?? ['id' => $bid, 'jam_masuk' => '09:00:00', 'jam_pulang' => '17:00:00', 'zona_waktu' => 'WIB'];
            $wDays  = self::parseWorkDays(! empty($lokasi['work_days']) ? (string) $lokasi['work_days'] : $defaultWorkDaysStr);
            $hMap   = array_replace($holidayAll[0] ?? [], $holidayAll[$bid] ?? []);
            $jDate  = ! empty($emp['join_date']) ? (string) $emp['join_date'] : null;
            $brNow  = $nowOverride ?? self::nowForBranch($lokasi);

            // Index approved leaves per date for this employee
            $empLeaveByDate = [];
            foreach ($leaveRanges[$eid] ?? [] as $lv) {
                $lStart = max($startDate, (string) $lv['tanggal_awal']);
                $lEnd   = min($endDate, (string) $lv['tanggal_akhir']);
                $lt     = strtotime($lStart);
                $le     = strtotime($lEnd);
                while ($lt !== false && $le !== false && $lt <= $le) {
                    $empLeaveByDate[date('Y-m-d', $lt)] = trim((string) ($lv['keterangan'] ?? 'Izin / Cuti'));
                    $lt = strtotime('+1 day', $lt);
                }
            }

            $summary = [
                'working_days'    => 0,
                'attendance_days' => 0,
                'late_count'      => 0,
                'late_seconds'    => 0,
                'worked_seconds'  => 0,
                'leave_days'      => 0,
                'alpha_days'      => 0,
                'pending_days'    => 0,
                'daily'           => [],
            ];

            foreach ($dates as $d) {
                $prRow     = $presensiMap[$eid][$d] ?? null;
                $leaveNote = $empLeaveByDate[$d] ?? null;
                $sched     = [
                    'start_time'    => ! empty($lokasi['jam_masuk']) ? (string) $lokasi['jam_masuk'] : '09:00:00',
                    'end_time'      => ! empty($lokasi['jam_pulang']) ? (string) $lokasi['jam_pulang'] : '17:00:00',
                    'grace_minutes' => $defaultGrace,
                    'source'        => 'branch',
                ];
                foreach ($empShifts[$eid] ?? [] as $es) {
                    if ($es['effective_from'] <= $d && (empty($es['effective_to']) || $es['effective_to'] >= $d)) {
                        $sched = [
                            'start_time'    => (string) $es['start_time'],
                            'end_time'      => (string) $es['end_time'],
                            'grace_minutes' => max(0, (int) ($es['grace_minutes'] ?? self::DEFAULT_GRACE_MINUTES)),
                            'source'        => 'shift',
                        ];
                        break;
                    }
                }
                $dayEval = self::evaluateDayForEmployee($eid, $d, $lokasi, $prRow, $leaveNote, $hMap, $wDays, $jDate, $db, $brNow, $sched);

                if ($dayEval['is_workday']) {
                    $summary['working_days']++;
                }

                switch ($dayEval['code']) {
                    case 'present':
                        $summary['attendance_days']++;
                        $summary['worked_seconds'] += $dayEval['worked_seconds'];
                        break;
                    case 'late':
                        $summary['attendance_days']++;
                        $summary['late_count']++;
                        $summary['late_seconds']   += $dayEval['late_seconds'];
                        $summary['worked_seconds'] += $dayEval['worked_seconds'];
                        break;
                    case 'leave':
                        $summary['leave_days']++;
                        break;
                    case 'alpha':
                        $summary['alpha_days']++;
                        break;
                    case 'pending':
                        $summary['pending_days']++;
                        break;
                }

                if ($includeDaily) {
                    $summary['daily'][] = $dayEval;
                }
            }

            $results[$eid] = $summary;
        }

        return $results;
    }

    private static function timeToSeconds(string $time): int
    {
        $parts = explode(':', trim($time));
        $h     = (int) ($parts[0] ?? 0);
        $m     = (int) ($parts[1] ?? 0);
        $s     = (int) ($parts[2] ?? 0);

        return ($h * 3600) + ($m * 60) + $s;
    }
}
