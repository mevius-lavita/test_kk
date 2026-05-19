<!DOCTYPE html>
<html lang="ja">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>スタッフ一覧（管理者）</title>
	<link rel="stylesheet" href="{{ asset('css/adminstaff.css') }}">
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
			<h1 class="title">スタッフ一覧</h1>
		</div>

		<div class="table-card">
			<table class="staff-table">
				<thead>
					<tr>
						<th class="col-name">名前</th>
						<th class="col-email">メールアドレス</th>
						<th class="col-detail">月次勤怠</th>
					</tr>
				</thead>
				<tbody>
					@foreach ($rows as $row)
					<tr>
						<td>{{ $row['name'] }}</td>
						<td>{{ $row['email'] }}</td>
						<td class="td-detail"><a href="{{ route('admin.staff.attendance', ['id' => $row['id']]) }}">詳細</a></td>
					</tr>
					@endforeach
					@if (count($rows) === 0)
					<tr>
						<td colspan="3" class="no-data">スタッフデータがありません。</td>
					</tr>
					@endif
				</tbody>
			</table>
		</div>
	</main>
</body>

</html>
