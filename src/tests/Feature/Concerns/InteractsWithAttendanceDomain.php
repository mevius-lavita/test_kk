<?php

namespace Tests\Feature\Concerns;

use App\Models\Admin;
use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\BreakTime;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

trait InteractsWithAttendanceDomain
{
    protected function createStaff(array $attributes = []): Staff
    {
        $defaults = [
            'name' => 'テスト太郎',
            'email' => 'staff_' . uniqid('', true) . '@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password123'),
        ];

        return Staff::create(array_merge($defaults, $attributes));
    }

    protected function createAdmin(array $attributes = []): Admin
    {
        $defaults = [
            'name' => '管理者太郎',
            'email' => 'admin_' . uniqid('', true) . '@example.com',
            'password' => Hash::make('password123'),
        ];

        return Admin::create(array_merge($defaults, $attributes));
    }

    protected function createAttendance(Staff $staff, array $attributes = []): Attendance
    {
        $createdAt = $attributes['created_at'] ?? ($attributes['clock_in_at'] ?? now());
        $updatedAt = $attributes['updated_at'] ?? $createdAt;

        $attendance = Attendance::create(array_merge([
            'staff_id' => $staff->id,
            'clock_in_at' => null,
            'clock_out_at' => null,
            'note' => null,
        ], Arr::except($attributes, ['created_at', 'updated_at'])));

        Attendance::whereKey($attendance->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        return $attendance->fresh(['staff', 'breaks']);
    }

    protected function createBreak(Attendance $attendance, array $attributes = []): BreakTime
    {
        $createdAt = $attributes['created_at'] ?? ($attributes['break_start_at'] ?? now());
        $updatedAt = $attributes['updated_at'] ?? $createdAt;

        $break = BreakTime::create(array_merge([
            'attendance_id' => $attendance->id,
            'break_start_at' => null,
            'break_end_at' => null,
        ], Arr::except($attributes, ['created_at', 'updated_at'])));

        BreakTime::whereKey($break->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        return $break->fresh();
    }

    protected function createCorrectionRequest(Attendance $attendance, Staff $staff, array $attributes = []): AttendanceCorrectionRequest
    {
        $createdAt = $attributes['created_at'] ?? now();
        $updatedAt = $attributes['updated_at'] ?? $createdAt;

        $request = AttendanceCorrectionRequest::create(array_merge([
            'attendance_id' => $attendance->id,
            'staff_id' => $staff->id,
            'requested_clock_in_at' => null,
            'requested_clock_out_at' => null,
            'requested_breaks' => [],
            'reason' => '',
            'status' => 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ], Arr::except($attributes, ['created_at', 'updated_at'])));

        AttendanceCorrectionRequest::whereKey($request->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        return $request->fresh(['attendance', 'staff']);
    }

    protected function setTestNow(string $datetime): Carbon
    {
        $now = Carbon::parse($datetime);
        Carbon::setTestNow($now);

        return $now;
    }
}
