<!DOCTYPE html>
<html lang="ja">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>勤怠詳細（管理者）</title>
	<link rel="stylesheet" href="{{ asset('css/adminattendance.css') }}">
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

		@if ($errors->any())
			<div class="alert-error">
				<ul>
					@foreach ($errors->all() as $error)
						<li>{{ $error }}</li>
					@endforeach
				</ul>
			</div>
		@endif

		<form action="{{ $attendance ? route('admin.attendance.update', $attendance->id) : route('admin.attendance.create.by.date', ['staff_id' => $staffId, 'date' => $dateStr]) }}" method="POST">
			@csrf

			@php
				$oldBreakStarts = old('break_start');
				$oldBreakEnds = old('break_end');
				$hasOldBreakInput = is_array($oldBreakStarts) || is_array($oldBreakEnds);

				$baseBreakCount = max(count($breakStarts ?? []), count($breakEnds ?? []));
				$oldBreakCount = max(
					is_array($oldBreakStarts) ? count($oldBreakStarts) : 0,
					is_array($oldBreakEnds) ? count($oldBreakEnds) : 0
				);

				$breakRowCount = $hasOldBreakInput
					? max(1, $oldBreakCount)
					: max(1, $baseBreakCount + 1);
			@endphp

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
							<td>
								<span class="date-part">{{ $yearLabel }}</span>
								<span class="date-part">{{ $dateLabel }}</span>
							</td>
						</tr>
						<tr>
							<th>出勤・退勤</th>
							<td>
								<input class="time-input js-time-input" type="text" name="clock_in" value="{{ old('clock_in', $clockIn) }}" {{ $hasPendingRequest ? 'disabled' : '' }}>
								<span class="time-sep">〜</span>
								<input class="time-input js-time-input" type="text" name="clock_out" value="{{ old('clock_out', $clockOut) }}" {{ $hasPendingRequest ? 'disabled' : '' }}>
								@error('clock_in')
									<div class="field-error">{{ $message }}</div>
								@enderror
								@error('clock_out')
									<div class="field-error">{{ $message }}</div>
								@enderror
							</td>
						</tr>
						@for ($i = 0; $i < $breakRowCount; $i++)
							<tr>
								<th>{{ $i === 0 ? '休憩' : '休憩' . ($i + 1) }}</th>
								<td>
									<input class="time-input js-time-input" type="text" name="break_start[]" value="{{ old('break_start.' . $i, $breakStarts[$i] ?? '') }}" {{ $hasPendingRequest ? 'disabled' : '' }}>
									<span class="time-sep">〜</span>
									<input class="time-input js-time-input" type="text" name="break_end[]" value="{{ old('break_end.' . $i, $breakEnds[$i] ?? '') }}" {{ $hasPendingRequest ? 'disabled' : '' }}>
									@error('break_start.' . $i)
										<div class="field-error">{{ $message }}</div>
									@enderror
									@error('break_end.' . $i)
										<div class="field-error">{{ $message }}</div>
									@enderror
								</td>
							</tr>
						@endfor
						<tr>
							<th>備考</th>
							<td>
								<textarea class="remarks-box" name="reason" rows="3" {{ $hasPendingRequest ? 'disabled' : '' }}>{{ old('reason', $reason) }}</textarea>
								@error('reason')
									<div class="field-error">{{ $message }}</div>
								@enderror
							</td>
						</tr>
					</tbody>
				</table>
			</div>

			<div class="button-container">
				@if (!$hasPendingRequest)
					<button class="btn-edit" type="submit">修正</button>
				@endif
			</div>
		</form>

		@if ($hasPendingRequest)
			<p class="alert-pending">承認待ちのため修正はできません。</p>
		@endif
	</main>
	<script>
		(() => {
			const normalizeTimeValue = (value) => {
				if (typeof value !== 'string') return value;
				return value
					.normalize('NFKC')
					.replace(/[\u3000\s]+/g, '')
					.trim();
			};

			const toFullWidthTimeDisplay = (value) => {
				const normalized = normalizeTimeValue(value);
				return normalized
					.replace(/[0-9]/g, (ch) => String.fromCharCode(ch.charCodeAt(0) + 0xFEE0))
					.replace(/:/g, '：');
			};

			const bindTimeNormalization = (form) => {
				const inputs = form.querySelectorAll('.js-time-input');

				inputs.forEach((input) => {
					if (input.value) {
						input.value = toFullWidthTimeDisplay(input.value);
					}

					const applyDisplay = () => {
						input.value = toFullWidthTimeDisplay(input.value);
					};

					input.addEventListener('blur', applyDisplay);
				});

				form.addEventListener('submit', () => {
					inputs.forEach((input) => {
						input.value = normalizeTimeValue(input.value);
					});
				});
			};

			document.querySelectorAll('form').forEach(bindTimeNormalization);
		})();
	</script>
</body>

</html>
