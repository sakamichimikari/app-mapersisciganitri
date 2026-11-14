<?php

return [

    /*
    | Content-Security-Policy (SEC-10, docs 06 §5):
    |   report-only = hanya melaporkan pelanggaran di konsol browser (default, aman untuk uji dulu);
    |   enforce     = memblokir pelanggaran (aktifkan setelah halaman publik, /admin, dan /ortu
    |                 diuji di browser tanpa pelanggaran);
    |   off         = tanpa CSP.
    */
    'csp_mode' => env('CSP_MODE', 'report-only'),

    /*
    | OTP email saat login bila Super Admin BELUM pernah mengatur saklarnya (App\Auth\LoginOtp).
    | Sengaja bukan variabel .env: saklar diubah dari panel (Sistem > Pengaturan keamanan) atau
    | `php artisan app:login-otp on|off`. Default mati (keputusan user 14 Nov 2026).
    */
    'login_otp_default' => false,

];
