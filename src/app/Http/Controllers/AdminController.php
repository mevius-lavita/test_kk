<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\AdminLoginRequest;
use App\Models\Staff;
use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Http\Requests\AttendanceRequest;
use App\Models\BreakTime as BreakModel;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class AdminController extends Controller
{
    public function showLogin()
    {
        return view('adminlogin');
    }

    public function login(AdminLoginRequest $request)
    {
        config([
            'fortify.guard' => 'admin',
            'fortify.home' => '/admin/attendance/list',
            'fortify.redirects.logout' => '/admin/login',
        ]);

        /** @var FortifyLoginRequest $fortifyRequest */
        $fortifyRequest = FortifyLoginRequest::createFrom($request);
        $fortifyRequest->setContainer(app())->setRedirector(app('redirect'));

        return app(AuthenticatedSessionController::class)->store($fortifyRequest);
    }

    public function logout(Request $request)
    {
        config([
            'fortify.guard' => 'admin',
            'fortify.redirects.logout' => '/admin/login',
        ]);

        return app(AuthenticatedSessionController::class)->destroy($request);
    }

    public function showAttendanceList(Request $request)
    {
        $dateStr = $request->query('date', now()->toDateString());
        $currentDate = Carbon::parse($dateStr)->startOfDay();
        $prevDate = $currentDate->copy()->subDay();
        $nextDate = $currentDate->copy()->addDay();

        $attendances = Attendance::whereDate('clock_in_at', $currentDate)
            ->with(['staff', 'breaks'])
            ->get();

        $rows = $attendances->map(function ($attendance) {
            $breakMin = 0;
            foreach ($attendance->breaks as $brk) {
                if ($brk->break_start_at && $brk->break_end_at) {
                    $breakMin += $brk->break_start_at->diffInMinutes($brk->break_end_at);
                }
            }

            $workMin = 0;
            if ($attendance->clock_in_at && $attendance->clock_out_at) {
                $workMin = max(0, $attendance->clock_in_at->diffInMinutes($attendance->clock_out_at) - $breakMin);
            }

            return [
                'name'          => $attendance->staff?->name ?? '',
                'clock_in'      => optional($attendance->clock_in_at)->format('H:i') ?? '',
                'clock_out'     => optional($attendance->clock_out_at)->format('H:i') ?? '',
                'break'         => $breakMin > 0 ? sprintf('%d:%02d', intdiv($breakMin, 60), $breakMin % 60) : '',
                'total'         => $workMin  > 0 ? sprintf('%d:%02d', intdiv($workMin,  60), $workMin  % 60) : '',
                'attendance_id' => $attendance->id,
            ];
        })->values()->all();

        return view('adminattendancelist', compact('currentDate', 'prevDate', 'nextDate', 'rows'));
    }

    public function showStaffList()
    {
        $rows = Staff::query()
            ->orderBy('id')
            ->get(['id', 'name', 'email'])
            ->map(function ($staff) {
                return [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'email' => $staff->email,
                ];
            })
            ->values()
            ->all();

        return view('adminstaff', compact('rows'));
    }

    public function showStaffTimeRecord(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);

        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);

        $currentMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $prevMonth = $currentMonth->copy()->subMonth();
        $nextMonth = $currentMonth->copy()->addMonth();

        $attendances = Attendance::query()
            ->where('staff_id', $staff->id)
            ->whereYear('clock_in_at', $year)
            ->whereMonth('clock_in_at', $month)
            ->with('breaks')
            ->get()
            ->keyBy(fn($a) => optional($a->clock_in_at)->format('Y-m-d'));

        $rows = [];
        for ($day = 1; $day <= $currentMonth->daysInMonth; $day++) {
            $date = Carbon::createFromDate($year, $month, $day);
            $key = $date->format('Y-m-d');
            $attendance = $attendances->get($key);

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

            $rows[] = [
                'date_label' => $date->format('m/d') . '(' . ['日', '月', '火', '水', '木', '金', '土'][$date->dayOfWeek] . ')',
                'clock_in' => optional($attendance?->clock_in_at)->format('H:i') ?? '',
                'clock_out' => optional($attendance?->clock_out_at)->format('H:i') ?? '',
                'break' => $breakMin > 0 ? sprintf('%d:%02d', intdiv($breakMin, 60), $breakMin % 60) : '',
                'total' => $workMin > 0 ? sprintf('%d:%02d', intdiv($workMin, 60), $workMin % 60) : '',
                'attendance_id' => $attendance?->id,
                'date' => $date,
            ];
        }

        return view('staffattendancelist', [
            'staff' => $staff,
            'currentMonth' => $currentMonth,
            'prevMonth' => $prevMonth,
            'nextMonth' => $nextMonth,
            'rows' => $rows,
        ]);
    }

    public function exportStaffTimeRecordCsv(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);

        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);
        $currentMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();

        $attendances = Attendance::query()
            ->where('staff_id', $staff->id)
            ->whereYear('clock_in_at', $year)
            ->whereMonth('clock_in_at', $month)
            ->with('breaks')
            ->get()
            ->keyBy(fn($a) => optional($a->clock_in_at)->format('Y-m-d'));

        $filename = $staff->name . '_' . $currentMonth->format('Y_m') . '_勤怠.csv';

        return response()->streamDownload(function () use ($currentMonth, $attendances) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['日付', '出勤', '退勤', '休憩', '合計']);

            for ($day = 1; $day <= $currentMonth->daysInMonth; $day++) {
                $date = Carbon::createFromDate($currentMonth->year, $currentMonth->month, $day);
                $attendance = $attendances->get($date->format('Y-m-d'));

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

                fputcsv($handle, [
                    $date->format('Y/m/d') . '(' . ['日', '月', '火', '水', '木', '金', '土'][$date->dayOfWeek] . ')',
                    optional($attendance?->clock_in_at)->format('H:i') ?? '',
                    optional($attendance?->clock_out_at)->format('H:i') ?? '',
                    $breakMin > 0 ? sprintf('%d:%02d', intdiv($breakMin, 60), $breakMin % 60) : '',
                    $workMin > 0 ? sprintf('%d:%02d', intdiv($workMin, 60), $workMin % 60) : '',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function showApplications(Request $request)
    {
        $status = $request->query('status', 'pending');

        $rows = AttendanceCorrectionRequest::query()
            ->with(['attendance', 'staff'])
            ->where('status', $status)
            ->latest()
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'status' => $item->status === 'approved' ? '承認済み' : '承認待ち',
                    'name' => $item->staff?->name ?? '',
                    'target_date' => optional($item->attendance?->created_at)->format('Y/m/d') ?? '',
                    'reason' => $item->reason ?? '',
                    'requested_at' => optional($item->created_at)->format('Y/m/d') ?? '',
                ];
            })
            ->values()
            ->all();

        return view('adminrequestlist', compact('status', 'rows'));
    }

    public function showApplicationDetail($id)
    {
        $req = AttendanceCorrectionRequest::with(['attendance', 'staff'])->findOrFail($id);

        $breaks = $req->requested_breaks ?? [];
        $break1Start = $breaks[0]['start'] ?? $breaks[0]['break_start'] ?? $breaks[0]['break_start_at'] ?? '';
        $break1End   = $breaks[0]['end'] ?? $breaks[0]['break_end'] ?? $breaks[0]['break_end_at'] ?? '';
        $break2Start = $breaks[1]['start'] ?? $breaks[1]['break_start'] ?? $breaks[1]['break_start_at'] ?? '';
        $break2End   = $breaks[1]['end'] ?? $breaks[1]['break_end'] ?? $breaks[1]['break_end_at'] ?? '';

        $baseDate = $req->attendance?->created_at;
        $yearLabel = optional($req->requested_clock_in_at ?? $baseDate)->format('Y年') ?? '';
        $dateLabel = optional($req->requested_clock_in_at ?? $baseDate)->format('n月j日') ?? '';

        return view('adminrequest', [
            'reqId'      => $req->id,
            'status'     => $req->status,
            'staffName'  => $req->staff?->name ?? '',
            'yearLabel'  => $yearLabel,
            'dateLabel'  => $dateLabel,
            'clockIn'    => optional($req->requested_clock_in_at)->format('H:i') ?? '',
            'clockOut'   => optional($req->requested_clock_out_at)->format('H:i') ?? '',
            'break1Start' => $break1Start,
            'break1End'   => $break1End,
            'break2Start' => $break2Start,
            'break2End'   => $break2End,
            'reason'     => $req->reason ?? '',
        ]);
    }

    public function approveAttendanceCorrection(Request $request, $id)
    {
        $req = AttendanceCorrectionRequest::with('attendance')->findOrFail($id);

        if ($req->status !== 'approved') {
            $attendance = $req->attendance;

            if (!$attendance) {
                abort(404);
            }

            $baseDate = optional($attendance->clock_in_at ?? $attendance->created_at)->toDateString()
                ?? now()->toDateString();

            $attendance->update([
                'clock_in_at'  => $req->requested_clock_in_at ?? $attendance->clock_in_at,
                'clock_out_at' => $req->requested_clock_out_at ?? $attendance->clock_out_at,
                'note'         => $req->reason ?? $attendance->note,
            ]);

            $requestedBreaks = is_array($req->requested_breaks) ? $req->requested_breaks : [];

            if (!empty($requestedBreaks)) {
                BreakModel::where('attendance_id', $attendance->id)->delete();

                foreach ($requestedBreaks as $break) {
                    $start = $break['start'] ?? $break['break_start'] ?? $break['break_start_at'] ?? null;
                    $end = $break['end'] ?? $break['break_end'] ?? $break['break_end_at'] ?? null;

                    if (($start === null || $start === '') && ($end === null || $end === '')) {
                        continue;
                    }

                    $startAt = null;
                    $endAt = null;

                    if (!empty($start)) {
                        try {
                            $startAt = Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $start);
                        } catch (\Throwable $e) {
                            $startAt = null;
                        }
                    }

                    if (!empty($end)) {
                        try {
                            $endAt = Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $end);
                        } catch (\Throwable $e) {
                            $endAt = null;
                        }
                    }

                    BreakModel::create([
                        'attendance_id' => $attendance->id,
                        'break_start_at' => $startAt,
                        'break_end_at' => $endAt,
                    ]);
                }
            }

            $req->update([
                'status'      => 'approved',
                'reviewed_by' => Auth::guard('admin')->id(),
                'reviewed_at' => now(),
            ]);
        }

        return redirect()->route('admin.applications', ['status' => 'approved']);
    }

    public function showAttendanceDetailByDate($staffId, $dateStr)
    {
        $staff = Staff::findOrFail($staffId);
        $date = \Carbon\Carbon::parse($dateStr);

        $attendance = Attendance::with(['staff', 'breaks'])
            ->where('staff_id', $staffId)
            ->whereDate('clock_in_at', $date)
            ->first();

        if ($attendance) {
            return redirect()->route('admin.attendance.detail', $attendance->id);
        }

        return view('adminattendance', [
            'attendance'       => null,
            'staffId'          => $staffId,
            'dateStr'          => $dateStr,
            'hasPendingRequest' => false,
            'staffName'        => $staff->name,
            'yearLabel'        => $date->format('Y年'),
            'dateLabel'        => $date->format('n月j日'),
            'clockIn'          => '',
            'clockOut'         => '',
            'breakStarts'      => [],
            'breakEnds'        => [],
            'reason'           => '',
        ]);
    }

    public function createAttendanceByDate(AttendanceRequest $request, $staffId, $dateStr)
    {
        $date = \Carbon\Carbon::parse($dateStr);
        $baseDate = $date->toDateString();

        $clockInAt = $request->filled('clock_in')
            ? \Carbon\Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $request->clock_in)
            : null;

        $clockOutAt = $request->filled('clock_out')
            ? \Carbon\Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $request->clock_out)
            : null;

        $attendance = Attendance::create([
            'staff_id'     => $staffId,
            'clock_in_at'  => $clockInAt,
            'clock_out_at' => $clockOutAt,
            'created_at'   => $clockInAt ?? $date->copy()->startOfDay(),
            'updated_at'   => $clockOutAt ?? now(),
            'note' => $request->reason,
        ]);

        $breakStarts = $request->input('break_start', []);
        $breakEnds = $request->input('break_end', []);
        $breakCount = max(count($breakStarts), count($breakEnds));

        for ($i = 0; $i < $breakCount; $i++) {
            $start = $breakStarts[$i] ?? null;
            $end = $breakEnds[$i] ?? null;

            if (($start === null || $start === '') && ($end === null || $end === '')) {
                continue;
            }

            BreakModel::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => !empty($start)
                    ? \Carbon\Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $start)
                    : null,
                'break_end_at' => !empty($end)
                    ? \Carbon\Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $end)
                    : null,
            ]);
        }

        return redirect()->route('admin.attendance.detail', $attendance->id);
    }

    public function showAttendanceDetail($id)
    {
        $attendance = Attendance::with(['staff', 'breaks'])->findOrFail($id);
        $hasPendingRequest = AttendanceCorrectionRequest::where('attendance_id', $attendance->id)
            ->where('status', 'pending')
            ->exists();

        $breakStarts = $attendance->breaks
            ->map(fn($break) => optional($break->break_start_at)->format('H:i') ?? '')
            ->values()
            ->all();

        $breakEnds = $attendance->breaks
            ->map(fn($break) => optional($break->break_end_at)->format('H:i') ?? '')
            ->values()
            ->all();

        return view('adminattendance', [
            'attendance' => $attendance,
            'staffId'   => null,
            'dateStr'   => null,
            'hasPendingRequest' => $hasPendingRequest,
            'staffName' => $attendance->staff?->name ?? '',
            'yearLabel' => optional($attendance->created_at)->format('Y年') ?? '',
            'dateLabel' => optional($attendance->created_at)->format('n月j日') ?? '',
            'clockIn' => optional($attendance->clock_in_at)->format('H:i') ?? '',
            'clockOut' => optional($attendance->clock_out_at)->format('H:i') ?? '',
            'breakStarts' => $breakStarts,
            'breakEnds' => $breakEnds,
            'reason' => $attendance->note ?? '',
        ]);
    }

    public function updateAttendance(AttendanceRequest $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

        $hasPendingRequest = AttendanceCorrectionRequest::where('attendance_id', $attendance->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingRequest) {
            return redirect()->route('admin.attendance.detail', ['id' => $id]);
        }

        $baseDate = optional($attendance->clock_in_at ?? $attendance->created_at)->toDateString() ?? now()->toDateString();

        $attendance->update([
            'clock_in_at'  => $request->clock_in
                ? Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $request->clock_in)
                : $attendance->clock_in_at,
            'clock_out_at' => $request->clock_out
                ? Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $request->clock_out)
                : $attendance->clock_out_at,
            'note' => $request->reason,
        ]);

        $breakStarts = $request->input('break_start', []);
        $breakEnds = $request->input('break_end', []);
        $breakCount = max(count($breakStarts), count($breakEnds));

        BreakModel::where('attendance_id', $attendance->id)->delete();

        for ($i = 0; $i < $breakCount; $i++) {
            $start = $breakStarts[$i] ?? null;
            $end = $breakEnds[$i] ?? null;

            if (($start === null || $start === '') && ($end === null || $end === '')) {
                continue;
            }

            BreakModel::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => !empty($start)
                    ? Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $start)
                    : null,
                'break_end_at' => !empty($end)
                    ? Carbon::createFromFormat('Y-m-d H:i', $baseDate . ' ' . $end)
                    : null,
            ]);
        }

        return redirect()->route('admin.attendance.detail', ['id' => $id]);
    }
}
