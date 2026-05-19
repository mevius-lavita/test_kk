<?php namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use App\Models\Admin;
use App\Models\Staff;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class FortifyServiceProvider extends ServiceProvider {

    /**
     * Register any application services.
     */
    public function register(): void {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {
        Fortify::loginView(function () {
                return view('login');
            }

        );

        Fortify::registerView(function () {
                return view('register');
            }

        );

        Fortify::verifyEmailView(function () {
                return view('registermail');
            }

        );

        Fortify::authenticateUsing(function (Request $request) {

                // 管理者ログイン時だけ独自認証
                if ($request->is('admin/*')) {
                    $admin=Admin::where('email', $request->email)->first();

                    if ( ! $admin || ! Hash::check($request->password, $admin->password)) {
                        throw ValidationException::withMessages([ 'password'=> 'ログイン情報が登録されていません',
                            ]);
                    }

                    return $admin;
                }

                // スタッフ側はFortify標準に任せる
                return null;
            }

        );

        RateLimiter::for('login', function (Request $request) {
                $email=(string) $request->email;

                return Limit::perMinute(10)->by($email . $request->ip());
            }

        );
    }
}
