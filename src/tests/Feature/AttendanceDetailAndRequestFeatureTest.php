<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\AttendanceCorrectionRequest;
use Tests\Feature\Concerns\InteractsWithAttendanceDomain;
use Tests\TestCase;

class AttendanceDetailAndRequestFeatureTest extends TestCase
{
	use RefreshDatabase;
	use InteractsWithAttendanceDomain;

    public function test_勤怠詳細画面の「名前」がログインユーザーの氏名になっている(): void
    {
        $staff = $this->createStaff();
        $attendance = $this->createAttendance($staff, [
            'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
            'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
            'created_at' => Carbon::parse('2026-05-09 09:00:00'),
        ]);
        $this->actingAs($staff, 'web');

        $this->get(route('attendance.detail', $attendance->id))
            ->assertOk()
            ->assertSee($staff->name);
    }
    public function test_勤怠詳細画面の「日付」が選択した日付になっている(): void
    {
        $staff = $this->createStaff();
        $attendance = $this->createAttendance($staff, [
            'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
            'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
            'created_at' => Carbon::parse('2026-05-09 09:00:00'),
        ]);
        $this->actingAs($staff, 'web');

        $this->get(route('attendance.detail', $attendance->id))
            ->assertOk()
            ->assertSee('2026年')
            ->assertSee('05月09日');
    }
    public function test_「出勤・退勤」にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $staff = $this->createStaff();
        $attendance = $this->createAttendance($staff, [
            'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
            'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
            'created_at' => Carbon::parse('2026-05-09 09:00:00'),
        ]);
        $this->actingAs($staff, 'web');

        $this->get(route('attendance.detail', $attendance->id))
            ->assertOk()
            ->assertSee('2026年')
            ->assertSee('05月09日')
            ->assertSee('09:00')
            ->assertSee('18:00');
    }
    public function test_「休憩」にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $staff = $this->createStaff();
        $attendance = $this->createAttendance($staff, [
            'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
            'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
            'created_at' => Carbon::parse('2026-05-09 09:00:00'),
        ]);
        $attendance->breaks()->create([
        'break_start_at' => Carbon::parse('2026-05-09 12:00:00'),
        'break_end_at' => Carbon::parse('2026-05-09 13:00:00'),]);

        $this->actingAs($staff, 'web');

        $this->get(route('attendance.detail', $attendance->id))
            ->assertOk()
            ->assertSee('2026年')
            ->assertSee('05月09日')
            ->assertSee('12:00')
            ->assertSee('13:00');
    }
	public function test_出勤時間が退勤時間より後になっている場合、エラーメッセージが表示される_一般ユーザー(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->from(route('attendance.detail', $attendance->id))
			->post(route('attendance.update', $attendance->id), [
				'clock_in' => '19:00',
				'clock_out' => '18:00',
				'break_start' => ['12:00'],
				'break_end' => ['13:00'],
				'reason' => '電車遅延のため',
			])
			->assertRedirect(route('attendance.detail', $attendance->id))
			->assertSessionHasErrors(['clock_in' => '出勤時間もしくは退勤時間が不適切な値です']);
	}

	public function test_休憩開始時間が退勤時間より後になっている場合、エラーメッセージが表示される_一般ユーザー(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->from(route('attendance.detail', $attendance->id))
			->post(route('attendance.update', $attendance->id), [
				'clock_in' => '09:00',
				'clock_out' => '18:00',
				'break_start' => ['19:30'],
				'break_end' => ['13:00'],
				'reason' => '電車遅延のため',
			])
			->assertRedirect(route('attendance.detail', $attendance->id))
			->assertSessionHasErrors(['break_start.0' => '休憩時間が不適切な値です']);
	}

	public function test_休憩終了時間が退勤時間より後になっている場合、エラーメッセージが表示される_一般ユーザー(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->from(route('attendance.detail', $attendance->id))
			->post(route('attendance.update', $attendance->id), [
				'clock_in' => '09:00',
				'clock_out' => '18:00',
				'break_start' => ['12:00'],
				'break_end' => ['18:30'],
				'reason' => '電車遅延のため',
			])
			->assertRedirect(route('attendance.detail', $attendance->id))
			->assertSessionHasErrors(['break_end.0' => '休憩時間もしくは退勤時間が不適切な値です']);
	}

	public function test_備考欄が未入力の場合のエラーメッセージが表示される_一般ユーザー(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->from(route('attendance.detail', $attendance->id))
			->post(route('attendance.update', $attendance->id), [
				'clock_in' => '09:00',
				'clock_out' => '18:00',
				'break_start' => ['12:00'],
				'break_end' => ['13:00'],
				'reason' => '',
			])
			->assertRedirect(route('attendance.detail', $attendance->id))
			->assertSessionHasErrors(['reason' => '備考を記入してください']);
	}

	public function test_修正申請処理が実行される(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->post(route('attendance.update', $attendance->id), [
			'clock_in' => '09:10',
			'clock_out' => '18:10',
			'break_start' => ['12:10'],
			'break_end' => ['13:10'],
			'reason' => '電車遅延のため',
		])->assertRedirect(route('attendance.detail', $attendance->id));

		$request = AttendanceCorrectionRequest::firstOrFail();

		$admin = $this->createAdmin();
		$this->actingAs($admin, 'admin');

		$this->get(route('admin.applications', ['status' => 'pending']))
			->assertOk()
			->assertSee('承認待ち')
			->assertSee($staff->name)
			->assertSee('電車遅延のため');
        $this->get(route('admin.application.detail', $request->id))
            ->assertSee('09:10')
            ->assertSee('18:10')
            ->assertSee('12:10')
            ->assertSee('13:10')
            ->assertSee('電車遅延のため');
	}

	public function test_「承認待ち」にログインユーザーが行った申請が全て表示されていること(): void
	{
		$staff = $this->createStaff();
		$attendanceOne = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->post(route('attendance.update', $attendanceOne->id), [
			'clock_in' => '09:10',
			'clock_out' => '18:10',
			'break_start' => ['12:10'],
			'break_end' => ['13:10'],
			'reason' => '電車遅延のため',
		]);

		$this->get('/stamp_correction_request/list?status=pending')
			->assertOk()
			->assertSee('電車遅延のため');
	}

	public function test_「承認済み」に管理者が承認した修正申請が全て表示されている(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->post(route('attendance.update', $attendance->id), [
			'clock_in' => '09:10',
			'clock_out' => '18:10',
			'break_start' => ['12:10'],
			'break_end' => ['13:10'],
			'reason' => '電車遅延のため',
		]);

		$request = AttendanceCorrectionRequest::firstOrFail();
		$request->update(['status' => 'approved']);

		$this->get('/stamp_correction_request/list?status=approved')
			->assertOk()
			->assertSee('承認済み')
			->assertSee('電車遅延のため');
	}

	public function test_各申請の「詳細」を押下すると勤怠詳細画面に遷移する(): void
	{
		$staff = $this->createStaff();
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->actingAs($staff, 'web');

		$this->post(route('attendance.update', $attendance->id), [
			'clock_in' => '09:10',
			'clock_out' => '18:10',
			'break_start' => ['12:10'],
			'break_end' => ['13:10'],
			'reason' => '電車遅延のため',
		]);

		$this->get('/stamp_correction_request/list?status=pending')
			->assertOk()
			->assertSee(route('attendance.detail', $attendance->id), false);

		$this->get(route('attendance.detail', $attendance->id))
			->assertOk()
			->assertSee('09:10')
			->assertSee('18:10')
			->assertSee('12:10')
			->assertSee('13:10')
			->assertSee('電車遅延のため');
	}
}
