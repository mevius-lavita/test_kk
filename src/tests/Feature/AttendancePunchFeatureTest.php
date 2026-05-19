<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithAttendanceDomain;
use Tests\TestCase;

class AttendancePunchFeatureTest extends TestCase
{
	use RefreshDatabase;
	use InteractsWithAttendanceDomain;

	public function test_現在の日時情報がUIと同じ形式で出力されている(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:15:00'));

		$staff = $this->createStaff();
		$this->actingAs($staff, 'web');

		$response = $this->get('/attendance');

		$response->assertOk()
			->assertSee('2026年5月9日')
			->assertSee('09:15');

		Carbon::setTestNow();
	}

	public function test_勤務外の場合、勤怠ステータスが正しく表示される(): void
	{
		$staff = $this->createStaff();
		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertOk()
			->assertSee('勤務外');
	}

	public function test_出勤中の場合、勤怠ステータスが正しく表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$staff = $this->createStaff();
		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::now(),
			'created_at' => Carbon::now(),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertSee('出勤中');

		Carbon::setTestNow();
	}

	public function test_休憩中の場合、勤怠ステータスが正しく表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 12:00:00'));

		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->createBreak($attendance, [
			'break_start_at' => Carbon::parse('2026-05-09 12:00:00'),
			'created_at' => Carbon::parse('2026-05-09 12:00:00'),
		]);

		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertSee('休憩中');

		Carbon::setTestNow();
	}

	public function test_退勤済の場合、勤怠ステータスが正しく表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 18:00:00'));

		$staff = $this->createStaff();
		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertSee('退勤済');

		Carbon::setTestNow();
	}

	public function test_出勤ボタンが正しく機能する(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$staff = $this->createStaff();
		$this->actingAs($staff, 'web');
        $this->get('/attendance')
        ->assertSee('出勤');
		$response = $this->post('/attendance/clock-in');

		$this->assertSame('勤務中', $staff->fresh()->attendances()->latest()->first()->status);

		Carbon::setTestNow();
	}

	public function test_出勤は一日一回のみできる(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 18:00:00'));

		$staff = $this->createStaff();
		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertOk()
			->assertDontSee('出勤');

		Carbon::setTestNow();
	}

	public function test_出勤時刻が勤怠一覧画面で確認できる(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$staff = $this->createStaff();
		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance/list?year=2026&month=5')
			->assertOk()
			->assertSee('09:00');

		Carbon::setTestNow();
	}

	public function test_休憩ボタンが正しく機能する(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 12:00:00'));

		$staff = $this->createStaff();
		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')->assertOk()->assertSee('休憩入');

		$this->post('/attendance/break-start')->assertOk()->assertSee('休憩中');

		Carbon::setTestNow();
	}

	public function test_休憩は一日に何回でもできる(): void
	{
        Carbon::setTestNow(Carbon::parse('2026-05-09 12:30:00'));

		$staff = $this->createStaff();
		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertOk()
			->assertSee('休憩入');
        $this->post('/attendance/break-start')->assertOk()->assertSee('休憩戻');
        $this->post('/attendance/break-end')->assertOk()->assertSee('休憩入');

        Carbon::setTestNow();
	}

	public function test_休憩戻ボタンが正しく機能する(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 12:30:00'));

		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertOk()
			->assertSee('休憩入');
        $this->post('/attendance/break-start')->assertOk()->assertSee('休憩中');

		$this->post('/attendance/break-end')->assertOk()->assertSee('出勤中');

		Carbon::setTestNow();
	}

	public function test_休憩戻は一日に何回でもできる(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 12:30:00'));

		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')
			->assertOk()
			->assertSee('休憩入');
        $this->post('/attendance/break-start')->assertOk()->assertSee('休憩戻');

        $this->post('/attendance/break-end')->assertOk()->assertSee('休憩入');

        $this->post('/attendance/break-start')->assertOk()->assertSee('休憩戻');

		Carbon::setTestNow();
	}

	public function test_休憩時刻が勤怠一覧画面で確認できる(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');
        
        Carbon::setTestNow(Carbon::parse('2026-05-09 13:00:00'));

		$this->post('/attendance/break-start')->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-05-09 14:00:00'));
		$this->post('/attendance/break-end')->assertOk();

        $this->get('/attendance/list?year=2026&month=5')
            ->assertOk()
            ->assertSee('1:00');


		Carbon::setTestNow();
	}

	public function test_退勤ボタンが正しく機能する(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 18:00:00'));

		$staff = $this->createStaff();
		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance')->assertOk()->assertSee('退勤');

		$this->post('/attendance/clock-out')->assertOk()->assertSee('退勤済');

		Carbon::setTestNow();
	}

	public function test_退勤時刻が勤怠一覧画面で確認できる(): void
	{
        Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$staff = $this->createStaff();
		
		$this->actingAs($staff, 'web');

        $this->post('/attendance/clock-in')->assertOk();

         Carbon::setTestNow(Carbon::parse('2026-05-09 18:00:00'));

        $this->post('/attendance/clock-out')->assertOk()->assertSee('退勤済');

		$this->get('/attendance/list?year=2026&month=5')
			->assertOk()
			->assertSee('18:00');
	}

	public function test_自分が行った勤怠情報が全て表示されている(): void
	{
		
		$staff = $this->createStaff();
        $this->createBreak($this->createAttendance($staff, [
            'clock_in_at' => Carbon::parse('2026-05-10 09:00:00'),
            'clock_out_at' => Carbon::parse('2026-05-10 18:00:00'),
            'created_at' => Carbon::parse('2026-05-10 09:00:00'),
        ]), [
            'break_start_at' => Carbon::parse('2026-05-10 12:00:00'),
            'break_end_at' => Carbon::parse('2026-05-10 13:00:00'),
            'created_at' => Carbon::parse('2026-05-10 12:00:00'),
        ]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance/list?year=2026&month=5')
			->assertOk()
            ->assertSee('09:00')
            ->assertSee('18:00')
            ->assertSee('1:00');
	}

	

	public function test_勤怠一覧画面に遷移した際に現在の月が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$staff = $this->createStaff();
		$this->actingAs($staff, 'web');

		$this->get('/attendance/list')
			->assertOk()
			->assertSee('2026/05');

		Carbon::setTestNow();
	}

	public function test_「前月」を押下した時に表示月の前月の情報が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));


		$staff = $this->createStaff();
        $this->createBreak($this->createAttendance($staff, [
            'clock_in_at' => Carbon::parse('2026-04-10 09:00:00'),
            'clock_out_at' => Carbon::parse('2026-04-10 18:00:00'),
            'created_at' => Carbon::parse('2026-04-10 09:00:00'),
        ]), [
            'break_start_at' => Carbon::parse('2026-04-10 12:00:00'),
            'break_end_at' => Carbon::parse('2026-04-10 13:00:00'),
            'created_at' => Carbon::parse('2026-04-10 12:00:00'),
        ]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance/list?year=2026&month=4')
			->assertOk()
			->assertSee('2026/04')
            ->assertSee('04/10')
            ->assertSee('09:00')
            ->assertSee('18:00')
            ->assertSee('1:00');

		Carbon::setTestNow();
	}

	public function test_「翌月」を押下した時に表示月の翌月の情報が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));


		$staff = $this->createStaff();
        $this->createBreak($this->createAttendance($staff, [
            'clock_in_at' => Carbon::parse('2026-06-10 09:00:00'),
            'clock_out_at' => Carbon::parse('2026-06-10 18:00:00'),
            'created_at' => Carbon::parse('2026-06-10 09:00:00'),
        ]), [
            'break_start_at' => Carbon::parse('2026-06-10 12:00:00'),
            'break_end_at' => Carbon::parse('2026-06-10 13:00:00'),
            'created_at' => Carbon::parse('2026-06-10 12:00:00'),
        ]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance/list?year=2026&month=6')
			->assertOk()
			->assertSee('2026/06')
            ->assertSee('06/10')
            ->assertSee('09:00')
            ->assertSee('18:00')
            ->assertSee('1:00');

		Carbon::setTestNow();
	}

	public function test_「詳細」を押下すると、その日の勤怠詳細画面に遷移する(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->get('/attendance/list?year=2026&month=5')
			->assertOk()
			->assertSee(route('attendance.detail', $attendance->id), false);

        $this->get(route('attendance.detail', $attendance->id))
            ->assertOk()
            ->assertSee($staff->name)
			->assertSee('2026年')
			->assertSee('05月09日')
			->assertSee('09:00')
			->assertSee('18:00');
	}
}
