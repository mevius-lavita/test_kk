<?php

namespace Tests\Feature;

use App\Models\Staff;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Concerns\InteractsWithAttendanceDomain;
use Tests\TestCase;

class UserAuthFeatureTest extends TestCase
{
	use RefreshDatabase;
	use InteractsWithAttendanceDomain;

	public function test_名前が未入力の場合_バリデーションメッセージが表示される(): void
	{
		$response = $this->from('/register')->post('/register', [
			'name' => '',
			'email' => 'register-name@example.com',
			'password' => 'password123',
			'password_confirmation' => 'password123',
		]);

		$response->assertRedirect('/register')
			->assertSessionHasErrors(['name' => 'お名前を入力してください']);
	}

	public function test_メールアドレスが未入力の場合_バリデーションメッセージが表示される(): void
	{
		$response = $this->from('/register')->post('/register', [
			'name' => '登録 太郎',
			'email' => '',
			'password' => 'password123',
			'password_confirmation' => 'password123',
		]);

		$response->assertRedirect('/register')
			->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);
	}

	public function test_パスワードが8文字未満の場合_バリデーションメッセージが表示される(): void
	{
		$response = $this->from('/register')->post('/register', [
			'name' => '登録 太郎',
			'email' => 'register-short@example.com',
			'password' => 'pass123',
			'password_confirmation' => 'pass123',
		]);

		$response->assertRedirect('/register')
			->assertSessionHasErrors(['password' => 'パスワードは8文字以上で入力してください']);
	}

	public function test_パスワードが一致しない場合_バリデーションメッセージが表示される(): void
	{
		$response = $this->from('/register')->post('/register', [
			'name' => '登録 太郎',
			'email' => 'register-confirm@example.com',
			'password' => 'password123',
			'password_confirmation' => 'different123',
		]);

		$response->assertRedirect('/register')
			->assertSessionHasErrors(['password' => 'パスワードと一致しません']);
	}

	public function test_パスワードが未入力の場合_バリデーションメッセージが表示される(): void
	{
		$response = $this->from('/register')->post('/register', [
			'name' => '登録 太郎',
			'email' => 'register-required@example.com',
			'password' => '',
			'password_confirmation' => '',
		]);

		$response->assertRedirect('/register')
			->assertSessionHasErrors(['password' => 'パスワードを入力してください']);
	}

	public function test_フォームに内容が入力されていた場合_データが正常に保存される(): void
	{
		$response = $this->post('/register', [
			'name' => '登録 太郎',
			'email' => 'register-success@example.com',
			'password' => 'password123',
			'password_confirmation' => 'password123',
		]);

		$response->assertStatus(302);

		$this->assertDatabaseHas('staffs', [
			'name' => '登録 太郎',
			'email' => 'register-success@example.com',
		]);
	}

	public function test_メールアドレスが未入力の場合_バリデーションメッセージ（ログイン）が表示される(): void
	{
		$staff = $this->createStaff([
			'email' => 'login-required@example.com',
			'email_verified_at' => now(),
		]);

		$response = $this->from('/login')->post('/login', [
			'email' => '',
			'password' => 'password123',
		]);

		$response->assertRedirect('/login')
			->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);
	}

	public function test_パスワードが未入力の場合_バリデーションメッセージ（ログイン）が表示される(): void
	{
		$staff = $this->createStaff([
			'email' => 'login-password@example.com',
			'email_verified_at' => now(),
		]);

		$response = $this->from('/login')->post('/login', [
			'email' => $staff->email,
			'password' => '',
		]);

		$response->assertRedirect('/login')
			->assertSessionHasErrors(['password' => 'パスワードを入力してください']);
	}

	public function test_登録情報と一致しない場合_バリデーションメッセージ（ログイン）が表示される(): void
	{
		$this->createStaff([
			'email' => 'login-mismatch@example.com',
			'password' => 'password123',
			'email_verified_at' => now(),
		]);

		$response = $this->from('/login')->post('/login', [
			'email' => 'wrong@example.com',
			'password' => 'password123',
		]);

		$response->assertRedirect('/login')
			->assertSessionHasErrors(['password' => 'ログイン情報が登録されていません']);
	}

	public function test_会員登録後_認証メールが送信される(): void
	{
		Notification::fake();

		$response = $this->post('/register', [
			'name' => '認証 太郎',
			'email' => 'verify-mail@example.com',
			'password' => 'password123',
			'password_confirmation' => 'password123',
		]);

		$response->assertRedirect(route('verification.notice'));

		$staff = Staff::where('email', 'verify-mail@example.com')->firstOrFail();

		Notification::assertSentTo($staff, VerifyEmail::class);
	}

	public function test_メール認証誘導画面で認証はこちらからボタンを押下するとメール認証サイトに遷移する(): void
	{
		$staff = $this->createStaff([
			'email' => 'verify-link@example.com',
			'email_verified_at' => null,
		]);

		$this->actingAs($staff, 'web');

		$this->get(route('verification.notice'))
			->assertOk()
			->assertSee('認証はこちらから')
			->assertSee('http://localhost:8025', false);
	}

	public function test_メール認証サイトのメール認証を完了すると、勤怠登録画面に遷移する(): void
	{
		$staff = $this->createStaff([
			'email' => 'verify-complete@example.com',
			'email_verified_at' => null,
		]);

		$this->actingAs($staff, 'web');

		$verificationUrl = URL::temporarySignedRoute(
			'verification.verify',
			now()->addMinutes(60),
			[
				'id' => $staff->id,
				'hash' => sha1($staff->email),
			]
		);

		$this->get($verificationUrl)
			->assertRedirect('/attendance?verified=1');

	}
}
