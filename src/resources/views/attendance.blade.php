<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>勤怠登録</title>
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
</head>
<body>
    <header class="header">
        <img src="{{ asset('img/COACHTECHヘッダーロゴ.png') }}" alt="COACHTECH" class="header-logo">
        <nav class="header-nav">
            <a href="{{ route('attendance') }}">勤怠</a>
            <a href="{{ route('attendance.list') }}">勤怠一覧</a>
            <a href="{{ route('stamp_correction_request.list') }}">申請</a>
            <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="logout-button">ログアウト</button>
            </form>
        </nav>
    </header>

    <main class="main">
        @php
            $status = 'before';
            if (!empty($attendance->clock_in_at)) {
                if (!empty($attendance->clock_out_at)) {
                    $status = 'after';
                } elseif ($attendance->activeBreak()) {
                    $status = 'break';
                } else {
                    $status = 'working';
                }
            }
        @endphp

        <div class="status-pill">
            @switch($status)
                @case('before')
                    勤務外
                    @break
                @case('working')
                    出勤中
                    @break
                @case('break')
                    休憩中
                    @break
                @case('after')
                    退勤済
                    @break
            @endswitch
        </div>

        <p class="current-date" id="current-date">{{ now()->format('Y年n月j日') }}</p>
        <p class="current-time" id="current-time">{{ now()->format('H:i') }}</p>

        @switch($status)
            @case('before')
                <!-- 出勤前：出勤ボタンのみ -->
                <form action="{{ route('attendance.clock-in') }}" method="POST">
                    @csrf
                    <button type="submit" class="clock-in-button">出勤</button>
                </form>
                @break

            @case('working')
                <!-- 出勤中：退勤・休憩入ボタン -->
                <div class="button-group">
                    <form action="{{ route('attendance.clock-out') }}" method="POST">
                        @csrf
                        <button type="submit" class="button button-black">退勤</button>
                    </form>
                    <form action="{{ route('attendance.break-start') }}" method="POST">
                        @csrf
                        <button type="submit" class="button button-white">休憩入</button>
                    </form>
                </div>
                @break

            @case('break')
                <!-- 休憩中：休憩戻ボタンのみ -->
                <form action="{{ route('attendance.break-end') }}" method="POST">
                    @csrf
                    <button type="submit" class="button button-single button-white">休憩戻</button>
                </form>
                @break

            @case('after')
                <!-- 退勤後：メッセージのみ -->
                <p class="message-closed">お疲れ様でした。</p>
                @break
        @endswitch
    </main>

    <script>
        const WEEKDAYS = ['日', '月', '火', '水', '木', '金', '土'];

        function updateClock() {
            const now = new Date();
            const year = now.getFullYear();
            const month = now.getMonth() + 1;
            const day = now.getDate();
            const weekday = WEEKDAYS[now.getDay()];
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');

            document.getElementById('current-date').textContent =
                `${year}年${month}月${day}日(${weekday})`;
            document.getElementById('current-time').textContent =
                `${hours}:${minutes}`;
        }

        updateClock();
        setInterval(updateClock, 1000);
    </script>
</body>
</html>
