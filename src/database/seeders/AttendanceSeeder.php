<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\BreakTime as BreakModel;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AttendanceSeeder extends Seeder
{
    public function run()
    {
        $dummyStaffs = [
            ['name' => '山田 太郎', 'email' => 'taro.y@coachtech.com'],
            ['name' => '増田 一世', 'email' => 'issei.m@coachtech.com'],
            ['name' => '山本 敬吉', 'email' => 'keikichi.y@coachtech.com'],
            ['name' => '秋田 朋美', 'email' => 'tomomi.a@coachtech.com'],
            ['name' => '中西 教夫', 'email' => 'norio.n@coachtech.com'],
            ['name' => '西 伶奈',   'email' => 'reina.n@coachtech.com'],
        ];

        foreach ($dummyStaffs as $dummyStaff) {
            Staff::updateOrCreate(
                ['email' => $dummyStaff['email']],
                [
                    'name'              => $dummyStaff['name'],
                    'password'          => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
        }

        $start = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $today = Carbon::today();

        foreach ($dummyStaffs as $dummyStaff) {
            $staff = Staff::where('email', $dummyStaff['email'])->first();

            Attendance::where('staff_id', $staff->id)->delete();

            for ($date = $start->copy(); $date->lte($today); $date->addDay()) {
                $dayOfWeek = $date->dayOfWeek;

                if ($dayOfWeek === Carbon::SUNDAY || $dayOfWeek === Carbon::SATURDAY) {
                    continue;
                }

                $clockIn  = $date->copy()->setTime(9, 0, 0);
                $clockOut = $date->copy()->setTime(18, 0, 0);

                $attendance = Attendance::create([
                    'staff_id'     => $staff->id,
                    'clock_in_at'  => $clockIn,
                    'clock_out_at' => $clockOut,
                    'created_at'   => $clockIn,
                    'updated_at'   => $clockOut,
                ]);

                BreakModel::create([
                    'attendance_id'  => $attendance->id,
                    'break_start_at' => $date->copy()->setTime(12, 0, 0),
                    'break_end_at'   => $date->copy()->setTime(13, 0, 0),
                ]);
            }

            $this->command->info("AttendanceSeeder: スタッフ「{$staff->name}」の勤怠データを挿入しました。");
        }
    }
}
