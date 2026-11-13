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

];
