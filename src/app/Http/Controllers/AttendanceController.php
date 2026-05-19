<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\AttendanceRequest;
use App\Models\Staff;
use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\BreakTime as BreakModel;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    private function resolveStaff(): Staff
    {
        return Auth::guard('web')->user();
    }

    private function findTodayAttendance(Staff $staff): ?Attendance
    {
        return Attendance::where('staff_id', $staff->id)
            ->whereDate('created_at', Carbon::today())
            ->with('breaks')
            ->first();
    }

    public function showAttendance()
    {
        $staff = $this->resolveStaff();
        $attendance = $this->findTodayAttendance($staff);
        
        if (!$attendance) {
            $attendance = new Attendance();
            $attendance->staff_id = $staff->id;
        }
        
        return view('attendance', compact('attendance'));
    }
    public function clockIn()
    {
        $staff = $this->resolveStaff();
        $attendance = $this->findTodayAttendance($staff);
        
        if (!$attendance) {
            $attendance = new Attendance();
            $attendance->staff_id = $staff->id;
        }
        
        if (!$attendance->clock_in_at) {
            $attendance->clock_in_at = Carbon::now();
            $attendance->save();
        }

        return view('attendance', compact('attendance'));
    }

    public function clockOut()
    {
        $staff = $this->resolveStaff();
        $attendance = $this->findTodayAttendance($staff);
        
        if ($attendance && !$attendance->clock_out_at) {
            $attendance->clock_out_at = Carbon::now();
            $attendance->save();
        }

        if (!$attendance) {
            $attendance = new Attendance();
            $attendance->staff_id = $staff->id;
        }

        return view('attendance', compact('attendance'));
    }

    public function breakStart()
    {
        $staff = $this->resolveStaff();
        $attendance = $this->findTodayAttendance($staff);

        if ($attendance && !$attendance->clock_out_at) {
            if (!$attendance->activeBreak()) {
                BreakModel::create([
                    'attendance_id'  => $attendance->id,
                    'break_start_at' => Carbon::now(),
                ]);
            }
        }

        if (!$attendance) {
            $attendance = new Attendance();
            $attendance->staff_id = $staff->id;
        }

        return view('attendance', compact('attendance'));
    }

    public function breakEnd()
    {
        $staff = $this->resolveStaff();
        $attendance = $this->findTodayAttendance($staff);

        if ($attendance) {
            $activeBreak = $attendance->activeBreak();
            if ($activeBreak) {
                $activeBreak->update(['break_end_at' => Carbon::now()]);
            }
        }

        if (!$attendance) {
            $attendance = new Attendance();
            $attendance->staff_id = $staff->id;
        }

        return view('attendance', compact('attendance'));
    }
    public function showTimeRecord(Request $request)
    {
        $staff = $this->resolveStaff();

        $year  = (int) $request->query('year',  now()->year);
        $month = (int) $request->query('month', now()->month);

        $currentMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $prevMonth    = $currentMonth->copy()->subMonth();
        $nextMonth    = $currentMonth->copy()->addMonth();

        $attendances = Attendance::where('staff_id', $staff->id)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->with('breaks')
            ->get()
            ->keyBy(fn($a) => Carbon::parse($a->created_at)->day);

        $days = [];
        for ($d = 1; $d <= $currentMonth->daysInMonth; $d++) {
            $date       = Carbon::createFromDate($year, $month, $d);
            $attendance = $attendances->get($d);

            $breakMin = 0;
            if ($attendance) {
                foreach ($attendance->breaks as $brk) {
                    if ($brk->break_start_at && $brk->break_end_at) {
                        $breakMin += $brk->break_start_at->diffInMinutes($brk->break_end_at);
                    }
                }
            }

            $workMin = 0;
            if ($attendance && $attendance->clock_in_at && $attendance->clock_out_at) {
                $workMin = max(0, $attendance->clock_in_at->diffInMinutes($attendance->clock_out_at) - $breakMin);
            }

            $days[] = [
                'date'       => $date,
                'attendance' => $attendance,
                'break'      => $breakMin > 0 ? sprintf('%d:%02d', intdiv($breakMin, 60), $breakMin % 60) : '',
                'total'      => $workMin  > 0 ? sprintf('%d:%02d', intdiv($workMin,  60), $workMin  % 60) : '',
            ];
        }

        return view('attendancelist', compact('days', 'currentMonth', 'prevMonth', 'nextMonth'));
    }

    public function showAttendanceDetailByDate($dateStr)
    {
        $staff = $this->resolveStaff();
        $date = Carbon::parse($dateStr);

        $attendance = Attendance::where('staff_id', $staff->id)
            ->whereDate('created_at', $date)
            ->first();

        if ($attendance) {
            return redirect()->route('attendance.detail', ['id' => $attendance->id]);
        }

        $hasPendingRequest = false;
        $clockIn = '';
        $clockOut = '';
        $breakStarts = [];
        $breakEnds = [];
        $reason = '';
        $yearLabel = $date->format('Y年');
        $dateLabel = $date->format('m月d日');
        $dateStr = $date->toDateString();

        return view('attendancedetail', compact(
            'attendance',
            'staff',
            'hasPendingRequest',
            'clockIn',
            'clockOut',
            'breakStarts',
            'breakEnds',
            'reason',
            'yearLabel',
            'dateLabel',
            'dateStr'
        ));
    }

    public function createAttendanceByDate(AttendanceRequest $request, $dateStr)
    {
        $staff = $this->resolveStaff();
        $date = Carbon::parse($dateStr);

        $attendance = Attendance::where('staff_id', $staff->id)
            ->whereDate('created_at', $date)
            ->first();

        if (!$attendance) {
            $attendance = new Attendance();
            $attendance->staff_id = $staff->id;
            $attendance->clock_in_at = $request->filled('clock_in')
                ? Carbon::createFromFormat('Y-m-d H:i', $date->toDateString() . ' ' . $request->input('clock_in'))
                : null;
            $attendance->clock_out_at = $request->filled('clock_out')
                ? Carbon::createFromFormat('Y-m-d H:i', $date->toDateString() . ' ' . $request->input('clock_out'))
                : null;
            $attendance->created_at = $date->copy()->startOfDay();
            $attendance->updated_at = now();
            $attendance->save();
        }

        return $this->updateAttendance($request, $attendance->id);
    }

    public function showAttendanceDetail($id)
    {
        $staff = $this->resolveStaff();
        $attendance = Attendance::findOrFail($id);
        
        if ($attendance->staff_id !== $staff->id) {
            abort(403);
        }

        $attendance->load('breaks');

        $pendingRequest = AttendanceCorrectionRequest::where('attendance_id', $attendance->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        $hasPendingRequest = (bool) $pendingRequest;

        $clockIn = optional($attendance->clock_in_at)->format('H:i');
        $clockOut = optional($attendance->clock_out_at)->format('H:i');
        $breakStarts = $attendance->breaks
            ->map(fn($break) => optional($break->break_start_at)->format('H:i'))
            ->values()
            ->all();
        $breakEnds = $attendance->breaks
            ->map(fn($break) => optional($break->break_end_at)->format('H:i'))
            ->values()
            ->all();
        $reason = $attendance->note ?? '';

        if ($pendingRequest) {
            $clockIn = optional($pendingRequest->requested_clock_in_at)->format('H:i');
            $clockOut = optional($pendingRequest->requested_clock_out_at)->format('H:i');
            $reason = $pendingRequest->reason ?? '';

            $requestedBreaks = is_array($pendingRequest->requested_breaks)
                ? $pendingRequest->requested_breaks
                : [];

            if (!empty($requestedBreaks)) {
                $breakStarts = collect($requestedBreaks)
                    ->map(fn($break) => $break['start'] ?? $break['break_start'] ?? $break['break_start_at'] ?? '')
                    ->values()
                    ->all();

                $breakEnds = collect($requestedBreaks)
                    ->map(fn($break) => $break['end'] ?? $break['break_end'] ?? $break['break_end_at'] ?? '')
                    ->values()
                    ->all();
            }
        }

        $yearLabel = optional($attendance->created_at)->format('Y年') ?? '';
        $dateLabel = optional($attendance->created_at)->format('m月d日') ?? '';
        $dateStr = null;

        return view('attendancedetail', compact(
            'attendance',
            'staff',
            'hasPendingRequest',
            'clockIn',
            'clockOut',
            'breakStarts',
            'breakEnds',
            'reason',
            'yearLabel',
            'dateLabel',
            'dateStr'
        ));
    }
    public function updateAttendance(AttendanceRequest $request, $id)
    {
        $staff = $this->resolveStaff();
        $attendance = Attendance::findOrFail($id);
        
        if ($attendance->staff_id !== $staff->id) {
            abort(403);
        }

        $existingPending = AttendanceCorrectionRequest::where('attendance_id', $attendance->id)
            ->where('status', 'pending')
            ->first();

        if ($existingPending) {
            return redirect()->route('attendance.detail', ['id' => $attendance->id]);
        }

        $breakStarts = $request->input('break_start', []);
        $breakEnds   = $request->input('break_end', []);
        $reason      = $request->input('reason', '');
        $baseDate = $attendance->created_at->toDateString();

        $requestedClockIn = $request->filled('clock_in')
            ? Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $request->input('clock_in'))
            : null;

        $requestedClockOut = $request->filled('clock_out')
            ? Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $request->input('clock_out'))
            : null;

        $requestedBreaks = [];
        $breakCount = max(count($breakStarts), count($breakEnds));

        for ($i = 0; $i < $breakCount; $i++) {
            $start = $breakStarts[$i] ?? null;
            $end = $breakEnds[$i] ?? null;

            if (($start === null || $start === '') && ($end === null || $end === '')) {
                continue;
            }

            $requestedBreaks[] = [
                'break_start_at' => $start,
                'break_end_at' => $end,
            ];
        }

        AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'staff_id' => $staff->id,
            'requested_clock_in_at' => $requestedClockIn,
            'requested_clock_out_at' => $requestedClockOut,
            'requested_breaks' => $requestedBreaks,
            'reason' => $reason,
            'status' => 'pending',
        ]);

        return redirect()->route('attendance.detail', ['id' => $attendance->id]);
    }

    public function showstamp(Request $request)
    {
        $staff = $this->resolveStaff();
        $status = $request->query('status', 'pending');

        $rows = AttendanceCorrectionRequest::query()
            ->with(['attendance', 'staff'])
            ->where('staff_id', $staff->id)
            ->where('status', $status)
            ->latest()
            ->get()
            ->map(function ($item) {
                $statusLabel = [
                    'pending'  => '承認待ち',
                    'approved' => '承認済み',
                ][$item->status] ?? $item->status;

                return [
                    'status'       => $statusLabel,
                    'name'         => $item->staff?->name ?? '',
                    'target_date'  => optional($item->attendance?->created_at)->format('Y/m/d') ?? '',
                    'reason'       => $item->reason ?? '',
                    'requested_at' => optional($item->created_at)->format('Y/m/d') ?? '',
                    'detail_url'   => $item->attendance_id ? route('attendance.detail', $item->attendance_id) : '#',
                ];
            });

        return view('stamp_correction_request', compact('status', 'rows'));
    }
}
