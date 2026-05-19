<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrectionRequest;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithAttendanceDomain;
use Tests\TestCase;

class AdminFeatureTest extends TestCase
{
	use RefreshDatabase;
	use InteractsWithAttendanceDomain;

	public function test_メールアドレスが未入力の場合_管理者ログインのバリデーションメッセージが表示される(): void
	{
        $this->createAdmin([
			'email' => 'login-mismatch@example.com',
			'password' => 'password123',
			'email_verified_at' => now(),
		]);

		$response = $this->from('/admin/login')->post('/admin/login', [
			'email' => '',
			'password' => 'password123',
		]);

		$response->assertRedirect('/admin/login')
			->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);
	}

	public function test_パスワードが未入力の場合_管理者ログインのバリデーションメッセージが表示される(): void
	{
        $this->createAdmin([
			'email' => 'login-mismatch@example.com',
			'password' => 'password123',
			'email_verified_at' => now(),
		]);
		$response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin@example.com',
			'password' => '',
		]);

		$response->assertRedirect('/admin/login')
			->assertSessionHasErrors(['password' => 'パスワードを入力してください']);
	}

	public function test_登録内容と一致しない場合_管理者ログインのバリデーションメッセージが表示される(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);

		$response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'wrong@example.com',
			'password' => 'password123',
		]);

		$response->assertRedirect('/admin/login')
			->assertSessionHasErrors(['password' => 'ログイン情報が登録されていません']);
	}

	public function test_その日になされた全ユーザーの勤怠情報が正確に確認できる(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
		$staffA = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);
		$staffB = $this->createStaff(['name' => '西 伶奈', 'email' => 'b@example.com']);

		$this->createAttendance($staffA, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->createAttendance($staffB, [
			'clock_in_at' => Carbon::parse('2026-05-09 10:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 19:00:00'),
			'created_at' => Carbon::parse('2026-05-09 10:00:00'),
		]);

		$response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);

		$this->get(route('admin.attendance.list'))
			->assertOk()
			->assertSee('2026年5月9日の勤怠')
			->assertSee('2026/05/09')
			->assertSee('山田 太郎')
			->assertSee('西 伶奈')
			->assertSee('09:00')
			->assertSee('18:00')
			->assertSee('10:00')
			->assertSee('19:00');

		Carbon::setTestNow();
	}

	public function test_遷移した際に現在の日付が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);

		$this->get(route('admin.attendance.list'))
			->assertOk()
			->assertSee('2026年5月9日の勤怠')
			->assertSee('2026/05/09');

		Carbon::setTestNow();
	}

	public function test_「前日」を押下した時に前の日の勤怠情報が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
		$staff = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);

		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-08 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-08 18:00:00'),
			'created_at' => Carbon::parse('2026-05-08 09:00:00'),
		]);

		$response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);


		$this->get(route('admin.attendance.list', ['date' => '2026-05-08']))
			->assertOk()
			->assertSee('2026年5月8日の勤怠')
			->assertSee('山田 太郎')
			->assertSee('09:00')
			->assertSee('18:00');

		Carbon::setTestNow();
	}

	public function test_「翌日」を押下した時に次の日の勤怠情報が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
		$staff = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);

		$this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-10 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-10 18:00:00'),
			'created_at' => Carbon::parse('2026-05-10 09:00:00'),
		]);

		$response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);

		$this->get(route('admin.attendance.list', ['date' => '2026-05-10']))
			->assertOk()
			->assertSee('2026年5月10日の勤怠')
			->assertSee('山田 太郎')
			->assertSee('09:00')
			->assertSee('18:00');

		Carbon::setTestNow();
	}

	public function test_勤怠詳細画面に表示されるデータが選択したものになっている(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$staff = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->createBreak($attendance, [
			'break_start_at' => Carbon::parse('2026-05-09 12:00:00'),
			'break_end_at' => Carbon::parse('2026-05-09 13:00:00'),
			'created_at' => Carbon::parse('2026-05-09 12:00:00'),
		]);

		$this->get(route('admin.attendance.detail', $attendance->id))
			->assertOk()
			->assertSee('山田 太郎')
			->assertSee('2026年')
			->assertSee('5月9日')
			->assertSee('09:00')
			->assertSee('18:00')
			->assertSee('12:00')
			->assertSee('13:00');
	}

	public function test_出勤時間が退勤時間より後になっている場合、エラーメッセージが表示される(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
        
		$attendance = $this->createAttendance($this->createStaff(), [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);

		$this->from(route('admin.attendance.detail', $attendance->id))
			->post(route('admin.attendance.update', $attendance->id), [
				'clock_in' => '19:00',
				'clock_out' => '18:00',
				'break_start' => ['12:00'],
				'break_end' => ['13:00'],
				'reason' => '修正理由',
			])
			->assertRedirect(route('admin.attendance.detail', $attendance->id))
			->assertSessionHasErrors(['clock_in' => '出勤時間もしくは退勤時間が不適切な値です']);
	}

	public function test_休憩開始時間が退勤時間より後になっている場合、エラーメッセージが表示される(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$attendance = $this->createAttendance($this->createStaff(), [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);

		$this->from(route('admin.attendance.detail', $attendance->id))
			->post(route('admin.attendance.update', $attendance->id), [
				'clock_in' => '09:00',
				'clock_out' => '18:00',
				'break_start' => ['19:00'],
				'break_end' => ['13:00'],
				'reason' => '修正理由',
			])
			->assertRedirect(route('admin.attendance.detail', $attendance->id))
			->assertSessionHasErrors(['break_start.0' => '休憩時間が不適切な値です']);
	}

	public function test_休憩終了時間が退勤時間より後になっている場合、エラーメッセージが表示される(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$attendance = $this->createAttendance($this->createStaff(), [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);

		$this->from(route('admin.attendance.detail', $attendance->id))
			->post(route('admin.attendance.update', $attendance->id), [
				'clock_in' => '09:00',
				'clock_out' => '18:00',
				'break_start' => ['12:00'],
				'break_end' => ['18:30'],
				'reason' => '修正理由',
			])
			->assertRedirect(route('admin.attendance.detail', $attendance->id))
			->assertSessionHasErrors(['break_end.0' => '休憩時間もしくは退勤時間が不適切な値です']);
	}

	public function test_備考を記入してくださいというバリデーションメッセージが表示される(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$attendance = $this->createAttendance($this->createStaff(), [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);

		$this->from(route('admin.attendance.detail', $attendance->id))
			->post(route('admin.attendance.update', $attendance->id), [
				'clock_in' => '09:00',
				'clock_out' => '18:00',
				'break_start' => ['12:00'],
				'break_end' => ['13:00'],
				'reason' => '',
			])
			->assertRedirect(route('admin.attendance.detail', $attendance->id))
			->assertSessionHasErrors(['reason' => '備考を記入してください']);
	}

	public function test_管理者ユーザーが全一般ユーザーの「氏名」「メールアドレス」を確認できる(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);
		$this->createStaff(['name' => '西 伶奈', 'email' => 'b@example.com']);

		$this->get(route('admin.staff.list'))
			->assertOk()
			->assertSee('山田 太郎')
			->assertSee('a@example.com')
			->assertSee('西 伶奈')
			->assertSee('b@example.com');
	}

	public function test_ユーザーの勤怠情報が正しく表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);

		$staff = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);

		$this->get(route('admin.staff.attendance', $staff->id))
			->assertOk()
			->assertSee('山田 太郎さんの勤怠')
			->assertSee('2026/05')
			->assertSee('09:00')
			->assertSee('18:00')
			->assertSee(route('admin.attendance.detail', ['id' => $attendance->id]), false);

		Carbon::setTestNow();
	}

	public function test_「前月」を押下した時に表示月の前月の情報が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$staff = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);

		$this->get(route('admin.staff.attendance', ['id' => $staff->id, 'year' => 2026, 'month' => 4]))
			->assertOk()
			->assertSee('2026/04')
			->assertSee('← 前月')
			->assertSee('翌月 →');

		Carbon::setTestNow();
	}

	public function test_「翌月」を押下した時に表示月の翌月の情報が表示される(): void
	{
		Carbon::setTestNow(Carbon::parse('2026-05-09 09:00:00'));

		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$staff = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);

		$this->get(route('admin.staff.attendance', ['id' => $staff->id, 'year' => 2026, 'month' => 6]))
			->assertOk()
			->assertSee('2026/06')
			->assertSee('← 前月')
			->assertSee('翌月 →');

		Carbon::setTestNow();
	}

	public function test_「詳細」を押下すると、その日の勤怠詳細画面に遷移する(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$staff = $this->createStaff(['name' => '山田 太郎', 'email' => 'a@example.com']);
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);

		$this->get(route('admin.staff.attendance', $staff->id))
			->assertOk()
			->assertSee(route('admin.attendance.detail', ['id' => $attendance->id]), false);

		$this->get(route('admin.attendance.detail', $attendance->id))
			->assertOk()
			->assertSee('山田 太郎')
			->assertSee('2026年')
			->assertSee('5月9日')
            ->assertSee('09:00')
            ->assertSee('18:00');
	}

	public function test_承認待ちの修正申請が全て表示されている(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$staff = $this->createStaff(['name' => '申請 太郎', 'email' => 'request@example.com']);
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$this->createCorrectionRequest($attendance, $staff, [
			'requested_clock_in_at' => Carbon::parse('2026-05-09 09:10:00'),
			'requested_clock_out_at' => Carbon::parse('2026-05-09 18:10:00'),
			'requested_breaks' => [[
				'break_start_at' => '12:10',
				'break_end_at' => '13:10',
			]],
			'reason' => '電車遅延のため',
			'status' => 'pending',
		]);

		$this->get(route('admin.applications', ['status' => 'pending']))
			->assertSee('承認待ち')
			->assertSee('申請 太郎')
			->assertSee('電車遅延のため');
	}

	public function test_全ユーザーの承認済みの修正申請が表示される(): void
	{
		$this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);
		$staff = $this->createStaff(['name' => '申請 太郎', 'email' => 'request@example.com']);
		$attendance = $this->createAttendance($staff, [
			'clock_in_at' => Carbon::parse('2026-05-09 09:00:00'),
			'clock_out_at' => Carbon::parse('2026-05-09 18:00:00'),
			'created_at' => Carbon::parse('2026-05-09 09:00:00'),
		]);
		$request = $this->createCorrectionRequest($attendance, $staff, [
			'requested_clock_in_at' => Carbon::parse('2026-05-09 09:10:00'),
			'requested_clock_out_at' => Carbon::parse('2026-05-09 18:10:00'),
			'requested_breaks' => [[
				'break_start_at' => '12:10',
				'break_end_at' => '13:10',
			]],
			'reason' => '電車遅延のため',
			'status' => 'approved',
		]);

		$this->get(route('admin.applications', ['status' => 'approved']))
			->assertSee('承認済み')
			->assertSee('申請 太郎')
			->assertSee('電車遅延のため');
	}

	public function test_修正申請の詳細内容が正しく表示されている(): void
	{
		$staff = $this->createStaff(['name' => '申請 太郎', 'email' => 'request@example.com']);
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

        $this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);

		$request = AttendanceCorrectionRequest::firstOrFail();

		$this->get(route('admin.application.detail', $request->id))
        ->assertSee('09:10')
		->assertSee('18:10')
        ->assertSee('12:10')
        ->assertSee('13:10')
		->assertSee('電車遅延のため');

	}
    public function test_修正申請の承認処理が正しく行われる(): void
    {
        $staff = $this->createStaff(['name' => '申請 太郎', 'email' => 'request@example.com']);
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

        $this->createAdmin([
			'email' => 'admin-login@example.com',
			'password' => bcrypt('password123'),
		]);
        $response = $this->from('/admin/login')->post('/admin/login', [
			'email' => 'admin-login@example.com',
			'password' => 'password123',
		]);

        $request = AttendanceCorrectionRequest::firstOrFail();
         $this->get(route('admin.application.detail',$request->id));
        $this->post(route('admin.application.approve', $request->id));
        $this->get(route('admin.application.detail',$request->id))
            ->assertSee('09:10')
            ->assertSee('18:10')
            ->assertSee('12:10')
            ->assertSee('13:10')
            ->assertSee('承認済み');
    }
}
