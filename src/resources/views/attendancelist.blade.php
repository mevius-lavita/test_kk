<!DOCTYPE html>
<html lang="ja">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>勤怠一覧</title>
	<link rel="stylesheet" href="{{ asset('css/attendancelist.css') }}">
</head>
<body>
	<header class="header">
		<img src="{{ asset('img/COACHTECHヘッダーロゴ.png') }}" alt="COACHTECH" class="header-logo">
		<nav class="header-nav">
			<a href="{{ route('attendance') }}">勤怠</a>
			<a href="{{ route('attendance.list') }}">勤怠一覧</a>
			<a href="{{ route('stamp_correction_request.list') }}">申請</a>
			<form action="{{ route('logout') }}" method="POST">
				@csrf
				<button type="submit" class="logout-button">ログアウト</button>
			</form>
		</nav>
	</header>

	<main class="main">
		<div class="title-row">
			<span class="title-bar"></span>
			<h1 class="title">勤怠一覧</h1>
		</div>

		<div class="month-nav">
			<a class="month-arrow" href="{{ route('attendance.list', ['year' => $prevMonth->year, 'month' => $prevMonth->month]) }}">← 前月</a>

			<div class="month-center">
				<span class="calendar-icon">
					<img class="calendar-icon-image" src="{{ asset('img/50f4850c610ecd6f85b7ef666143260b91151a78 (2).png') }}" alt="calendar">
				</span>
				<span class="month-label">{{ $currentMonth->format('Y/m') }}</span>
			</div>

			<a class="month-arrow" href="{{ route('attendance.list', ['year' => $nextMonth->year, 'month' => $nextMonth->month]) }}">翌月 →</a>
		</div>

		<div class="table-card">
			<table class="list-table">
				<colgroup>
					<col class="col-date">
					<col class="col-time">
					<col class="col-time">
					<col class="col-time">
					<col class="col-time">
					<col class="col-detail">
				</colgroup>
				<thead>
					<tr>
						<th>日付</th>
						<th>出勤</th>
						<th>退勤</th>
						<th>休憩</th>
						<th>合計</th>
						<th>詳細</th>
					</tr>
				</thead>
				<tbody>
					@forelse($days as $day)
						@php
							$attendance = $day['attendance'];
							$clockIn = $attendance && $attendance->clock_in_at ? $attendance->clock_in_at->format('H:i') : '';
							$clockOut = $attendance && $attendance->clock_out_at ? $attendance->clock_out_at->format('H:i') : '';
						@endphp
						<tr>
							<td>{{ $day['date']->format('m/d') }}({{ ['日','月','火','水','木','金','土'][$day['date']->dayOfWeek] }})</td>
							<td>{{ $clockIn }}</td>
							<td>{{ $clockOut }}</td>
							<td>{{ $day['break'] }}</td>
							<td>{{ $day['total'] }}</td>
							<td class="td-detail">
								@if($attendance && $attendance->id)
									<a href="{{ route('attendance.detail', ['id' => $attendance->id]) }}">詳細</a>
								@else
									<a href="{{ route('attendance.detail.by.date', ['date' => $day['date']->toDateString()]) }}">詳細</a>
								@endif
							</td>
						</tr>
					@empty
						<tr>
							<td colspan="6" class="no-data">データがありません</td>
						</tr>
					@endforelse
				</tbody>
			</table>
		</div>
	</main>
</body>
</html>
