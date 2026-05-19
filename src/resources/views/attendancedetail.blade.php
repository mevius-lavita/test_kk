<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>勤怠詳細</title>
    <link rel="stylesheet" href="{{ asset('css/attendancedetail.css') }}">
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

        <form action="{{ $attendance ? route('attendance.update', $attendance->id) : route('attendance.create.by.date', ['date' => $dateStr]) }}" method="POST">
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

                $pendingBreakRowCount = max(
                    1,
                    max(count($breakStarts ?? []), count($breakEnds ?? []))
                );
            @endphp

            <div class="detail-card{{ $hasPendingRequest ? ' pending' : '' }}">
                <table class="detail-table{{ $hasPendingRequest ? ' pending' : '' }}">
                    <tbody>
                        <tr>
                            <th>名前</th>
                            <td>{{ $staff->name }}</td>
                        </tr>
                        <tr>
                            <th>日付</th>
                            <td>
                                <span class="date-value">
                                    <span class="date-year">{{ $yearLabel }}</span>
                                    <span class="date-day">{{ $dateLabel }}</span>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>出勤・退勤</th>
                            <td>
                                @if ($hasPendingRequest)
                                    <span class="time-text">{{ old('clock_in', $clockIn) }}</span>
                                    <span class="time-sep">〜</span>
                                    <span class="time-text">{{ old('clock_out', $clockOut) }}</span>
                                @else
                                    <input class="time-input js-time-input" type="text" name="clock_in" value="{{ old('clock_in', $clockIn) }}">
                                    <span class="time-sep">〜</span>
                                    <input class="time-input js-time-input" type="text" name="clock_out" value="{{ old('clock_out', $clockOut) }}">

                                    @error('clock_in')
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                    @error('clock_out')
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                @endif
                            </td>
                        </tr>

                        @if ($hasPendingRequest)
                            @for ($i = 0; $i < $pendingBreakRowCount; $i++)
                                <tr>
                                    <th>{{ $i === 0 ? '休憩' : '休憩' . ($i + 1) }}</th>
                                    <td>
                                        <span class="time-text">{{ old('break_start.' . $i, $breakStarts[$i] ?? '') }}</span>
                                        <span class="time-sep">〜</span>
                                        <span class="time-text">{{ old('break_end.' . $i, $breakEnds[$i] ?? '') }}</span>
                                    </td>
                                </tr>
                            @endfor
                        @else
                            @for ($i = 0; $i < $breakRowCount; $i++)
                                <tr>
                                    <th>{{ $i === 0 ? '休憩' : '休憩' . ($i + 1) }}</th>
                                    <td>
                                        <input class="time-input js-time-input" type="text" name="break_start[]" value="{{ old('break_start.' . $i, $breakStarts[$i] ?? '') }}">
                                        <span class="time-sep">〜</span>
                                        <input class="time-input js-time-input" type="text" name="break_end[]" value="{{ old('break_end.' . $i, $breakEnds[$i] ?? '') }}">

                                        @error('break_start.' . $i)
                                            <div class="field-error">{{ $message }}</div>
                                        @enderror
                                        @error('break_end.' . $i)
                                            <div class="field-error">{{ $message }}</div>
                                        @enderror
                                    </td>
                                </tr>
                            @endfor
                        @endif

                        <tr class="row-remarks">
                            <th>備考</th>
                            <td>
                                @if ($hasPendingRequest)
                                    <div class="remarks-text">{{ old('reason', $reason) }}</div>
                                @else
                                    <textarea class="remarks-box" name="reason" rows="3">{{ old('reason', $reason) }}</textarea>

                                    @error('reason')
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                @endif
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
            <p class="alert-pending">*承認待ちのため修正はできません。</p>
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
