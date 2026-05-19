<!DOCTYPE html>
<html lang="ja">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>勤怠詳細（管理者）</title>
	<link rel="stylesheet" href="{{ asset('css/adminrequest.css') }}">
</head>

<body>
	<header class="header">
		<img src="{{ asset('img/COACHTECHヘッダーロゴ.png') }}" alt="COACHTECH" class="header-logo">
		<nav class="header-nav">
			<a href="{{ route('admin.attendance.list') }}">勤怠一覧</a>
			<a href="{{ route('admin.staff.list') }}">スタッフ一覧</a>
			<a href="{{ route('admin.applications') }}">申請一覧</a>
			<form action="{{ route('admin.logout') }}" method="POST">
				@csrf
				<button type="submit" class="logout-button">ログアウト</button>
			</form>
		</nav>
	</header>

	<main class="main">
		<div class="title-row">
			<span class="title-bar"></span>
			<h1 class="title">勤怠詳細</h1>
		</div>

		<div class="detail-card">
			<table class="detail-table">
				<colgroup>
					<col class="col-label">
					<col class="col-value">
				</colgroup>
				<tbody>
					<tr>
						<th>名前</th>
						<td>{{ $staffName }}</td>
					</tr>
					<tr>
						<th>日付</th>
						<td class="date-value">
							<span class="date-year">{{ $yearLabel }}</span>
							<span class="date-day">{{ $dateLabel }}</span>
						</td>
					</tr>
					<tr>
						<th>出勤・退勤</th>
						<td class="time-value">
							<span class="time-part">{{ $clockIn }}</span>
							<span class="tilde">〜</span>
							<span class="time-part">{{ $clockOut }}</span>
						</td>
					</tr>
					<tr>
						<th>休憩</th>
						<td class="time-value">
							<span class="time-part">{{ $break1Start }}</span>
							<span class="tilde">〜</span>
							<span class="time-part">{{ $break1End }}</span>
						</td>
					</tr>
					<tr>
						<th>休憩2</th>
						<td class="time-value">
							<span class="time-part">{{ $break2Start }}</span>
							<span class="tilde">〜</span>
							<span class="time-part">{{ $break2End }}</span>
						</td>
					</tr>
					<tr>
						<th>備考</th>
						<td>{{ $reason }}</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="approve-row">
			@if ($status !== 'approved')
			<form action="{{ route('admin.application.approve', $reqId) }}" method="POST">
				@csrf
				<button type="submit" class="approve-button">承認</button>
			</form>
			@else
			<button type="button" class="approve-button approve-button--done" disabled>承認済み</button>
			@endif
		</div>
	</main>
</body>

</html>
