<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>スタッフ別勤怠一覧（管理者）</title>
    <link rel="stylesheet" href="{{ asset('css/staffattendancelist.css') }}">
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
            <h1 class="title">{{ $staff->name }}さんの勤怠</h1>
        </div>

        <div class="month-nav-card">
            <a class="month-link month-link-prev" href="{{ route('admin.staff.attendance', ['id' => $staff->id, 'year' => $prevMonth->year, 'month' => $prevMonth->month]) }}">
                ← 前月
            </a>
            <div class="month-center">
                <span class="calendar-icon">
                    <img src="{{ asset('img/50f4850c610ecd6f85b7ef666143260b91151a78 (2).png') }}" alt="カレンダー" class="calendar-icon-image">
                </span>
                <div class="month-label">{{ $currentMonth->format('Y/m') }}</div>
            </div>
            <a class="month-link month-link-next" href="{{ route('admin.staff.attendance', ['id' => $staff->id, 'year' => $nextMonth->year, 'month' => $nextMonth->month]) }}">
                翌月 →
            </a>
        </div>

        <div class="table-card">
            <table class="attendance-table">
                <thead>
                    <tr>
                        <th class="col-date">日付</th>
                        <th class="col-time">出勤</th>
                        <th class="col-time">退勤</th>
                        <th class="col-break">休憩</th>
                        <th class="col-total">合計</th>
                        <th class="col-detail">詳細</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['date_label'] }}</td>
                        <td>{{ $row['clock_in'] }}</td>
                        <td>{{ $row['clock_out'] }}</td>
                        <td>{{ $row['break'] }}</td>
                        <td>{{ $row['total'] }}</td>
                        <td class="td-detail">
                            @if ($row['attendance_id'])
                            <a href="{{ route('admin.attendance.detail', ['id' => $row['attendance_id']]) }}">詳細</a>
                            @else
                            <a href="{{ route('admin.attendance.detail.by.date', ['staff_id' => $staff->id, 'date' => $row['date']->format('Y-m-d')]) }}">詳細</a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="csv-row">
            <a class="csv-button" href="{{ route('admin.staff.attendance.csv', ['id' => $staff->id, 'year' => $currentMonth->year, 'month' => $currentMonth->month]) }}">CSV出力</a>
        </div>
    </main>
</body>

</html>
