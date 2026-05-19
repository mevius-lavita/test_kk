<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>メール認証</title>
    <link rel="stylesheet" href="{{ asset('css/registermail.css') }}">
</head>
<body>
    <header class="header">
        <img src="{{ asset('img/COACHTECHヘッダーロゴ.png') }}" alt="COACHTECH" class="header-logo">
    </header>

    <main class="main">
        <div class="auth-wrapper">
            <p class="auth-message">登録していただいたメールアドレスに認証メールを送付しました。<br>メール認証を完了してください。</p>

            <button type="button" class="auth-btn" onclick="location.href='http://localhost:8025'">認証はこちらから</button>


            <form action="{{ route('verification.send') }}" method="POST">
                @csrf
                <button type="submit" class="resend-link" style="background:none;border:none;padding:0;cursor:pointer;">認証メールを再送する</button>
            </form>
        </div>
    </main>
</body>
</html>
