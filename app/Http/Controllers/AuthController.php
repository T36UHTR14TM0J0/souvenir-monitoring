<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        // Kalau sudah login, redirect ke dashboard
        if (Auth::check()) {
            return redirect('/dashboard');
        }

        return view('auth.login');
    }

    public function generateCaptcha()
    {
        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        session(['login_captcha' => strtoupper($code)]);

        $width = 130;
        $height = 40;
        $image = imagecreatetruecolor($width, $height);

        $bgColor = imagecolorallocate($image, 240, 245, 251);
        imagefilledrectangle($image, 0, 0, $width, $height, $bgColor);

        for ($i = 0; $i < 4; $i++) {
            $lineColor = imagecolorallocate($image, random_int(170, 210), random_int(190, 220), random_int(210, 240));
            imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $lineColor);
        }

        for ($i = 0; $i < 60; $i++) {
            $dotColor = imagecolorallocate($image, random_int(150, 200), random_int(170, 210), random_int(190, 230));
            imagesetpixel($image, random_int(0, $width), random_int(0, $height), $dotColor);
        }

        $font = 5;
        $textColor = imagecolorallocate($image, 38, 71, 111);
        $shadowColor = imagecolorallocate($image, 188, 211, 235);
        $charWidth = imagefontwidth($font);
        $charHeight = imagefontheight($font);
        $spacing = (int) (($width - (5 * $charWidth)) / 6);

        for ($i = 0; $i < 5; $i++) {
            $x = $spacing + ($i * ($charWidth + $spacing));
            $y = random_int(8, max(9, $height - $charHeight - 6));
            imagestring($image, $font, $x + 1, $y + 1, $code[$i], $shadowColor);
            imagestring($image, $font, $x, $y, $code[$i], $textColor);
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        return response($imageData, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function login(Request $request)
    {
        // Validasi input
        $rules = [
            'email' => 'required|email',
            'password' => 'required',
            'captcha' => 'required|string',
        ];

        $messages = [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'captcha.required' => 'Kode captcha wajib diisi.',
        ];

        $request->validate($rules, $messages);

        // Verifikasi captcha (dilewati saat testing otomatis)
        $expectedCaptcha = session('login_captcha');
        session()->forget('login_captcha');

        if (! app()->environment('testing') && (! $expectedCaptcha || strtoupper(trim((string) $request->captcha)) !== $expectedCaptcha)) {
            return back()
                ->withInput($request->only('email'))
                ->with('swal', [
                    'type' => 'error',
                    'title' => 'Captcha Tidak Sesuai',
                    'text' => 'Kode captcha yang Anda masukkan salah. Silakan coba lagi.',
                ]);
        }

        $credentials = $request->only('email', 'password');

        // Coba login
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Cek user aktif
            if (! Auth::user()->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only('email'))
                    ->with('swal', [
                        'type' => 'error',
                        'title' => 'Akun Tidak Aktif',
                        'text' => 'Akun Anda tidak aktif. Hubungi administrator.',
                    ]);
            }

            // Update last login
            Auth::user()->update(['last_login_at' => now()]);
            $request->session()->regenerate();

            return redirect()->intended('/dashboard')
                ->with('swal', [
                    'type' => 'success',
                    'title' => 'Selamat Datang!',
                    'text' => 'Login berhasil. Halo, '.Auth::user()->name.'!',
                ]);
        }

        // Login gagal
        return back()
            ->withInput($request->only('email'))
            ->with('swal', [
                'type' => 'error',
                'title' => 'Login Gagal',
                'text' => 'Email atau password salah.',
            ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->with('swal', [
                'type' => 'success',
                'title' => 'Logout Berhasil',
                'text' => 'Anda telah keluar dari sistem.',
            ]);
    }
}
