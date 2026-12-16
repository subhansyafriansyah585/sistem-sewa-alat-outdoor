<?php

return [

    /*
    | Aturan denda keterlambatan (dipilih lewat .env, tanpa ubah kode).
    |   percent : persen dari tarif sewa per hari x jumlah hari terlambat (default 10%)
    |   flat    : nominal tetap per hari terlambat
    */
    'late_fee' => [
        'driver' => env('RENTAL_LATE_FEE', 'percent'),
        'percent' => (int) env('RENTAL_LATE_FEE_PERCENT', 10),
        'flat_per_day' => (int) env('RENTAL_LATE_FEE_FLAT', 25000),
    ],

    'payment_types' => [
        'uang_muka' => 'Uang Muka',
        'pelunasan' => 'Pelunasan',
    ],

    'payment_methods' => [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
    ],
];
