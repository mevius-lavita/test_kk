<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>勤怠一覧（管理者）</title>
    <link rel="stylesheet" href="{{ asset('css/adminattendancelist.css') }}">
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
            <h1 class="title">{{ $currentDate->format('Y年n月j日') }}の勤怠</h1>
        </div>

        {{-- 日ナビゲーション --}}
        <div class="day-nav">
            <a href="{{ route('admin.attendance.list', ['date' => $prevDate->toDateString()]) }}" class="day-arrow">
                &#8592; 前日
            </a>
            <div class="day-center">
                <span class="calendar-icon" aria-hidden="true">
                    <img src="{{ asset('img/50f4850c610ecd6f85b7ef666143260b91151a78 (2).png') }}" alt="" class="calendar-icon-image">
                </span>
                <span class="day-label">{{ $currentDate->format('Y/m/d') }}</span>
            </div>
            <a href="{{ route('admin.attendance.list', ['date' => $nextDate->toDateString()]) }}" class="day-arrow">
                翌日 &#8594;
            </a>
        </div>

        {{-- テーブルカード --}}
        <div class="table-card">
            <table class="list-table">
                <thead>
                    <tr>
                        <th class="col-name">名前</th>
                        <th class="col-time">出勤</th>
                        <th class="col-time">退勤</th>
                        <th class="col-time">休憩</th>
                        <th class="col-time">合計</th>
                        <th class="col-detail">詳細</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['clock_in'] }}</td>
                        <td>{{ $row['clock_out'] }}</td>
                        <td>{{ $row['break'] }}</td>
                        <td>{{ $row['total'] }}</td>
                        <td class="td-detail">
                            @if ($row['attendance_id'])
                                <a href="{{ route('admin.attendance.detail', $row['attendance_id']) }}">詳細</a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    @if (count($rows) === 0)
                    <tr>
                        <td colspan="6" class="no-data">この日の勤怠データはありません。</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>

    </main>
</body>

</html>
