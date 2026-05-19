<!DOCTYPE html>
<html lang="ja">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>申請一覧</title>
	<link rel="stylesheet" href="{{ asset('css/stamp_correction_request.css') }}">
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
			<h1 class="title">申請一覧</h1>
		</div>

		<div class="status-tabs">
			<a href="{{ route('stamp_correction_request.list', ['status' => 'pending']) }}"
			   class="tab {{ ($status ?? 'pending') === 'pending' ? 'is-active' : '' }}">承認待ち</a>
			<a href="{{ route('stamp_correction_request.list', ['status' => 'approved']) }}"
			   class="tab {{ ($status ?? 'pending') === 'approved' ? 'is-active' : '' }}">承認済み</a>
		</div>

		<div class="table-card">
			<table class="request-table">
				<thead>
					<tr>
						<th>状態</th>
						<th>名前</th>
						<th>対象日時</th>
						<th>申請理由</th>
						<th>申請日時</th>
						<th>詳細</th>
					</tr>
				</thead>
				<tbody>
					@forelse($rows as $row)
						<tr>
							<td>{{ $row['status'] }}</td>
							<td>{{ $row['name'] }}</td>
							<td>{{ $row['target_date'] }}</td>
							<td>{{ $row['reason'] }}</td>
							<td>{{ $row['requested_at'] }}</td>
							<td class="td-detail"><a href="{{ $row['detail_url'] }}">詳細</a></td>
						</tr>
					@empty
						<tr>
							<td colspan="6">申請はありません</td>
						</tr>
					@endforelse
				</tbody>
			</table>
		</div>
	</main>
</body>
</html>
