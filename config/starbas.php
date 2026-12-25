<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Retensi data & privasi (ISO 27001 A.8.10 / A.8.12)
    |--------------------------------------------------------------------------
    | Pesanan selesai/batal beserta bukti bayar dihapus otomatis setelah
    | order_retention_days; log audit disimpan lebih lama untuk penelusuran.
    */
    'order_retention_days' => max(1, (int) env('STARBAS_ORDER_RETENTION_DAYS', 90)),
    'audit_retention_days' => max(1, (int) env('STARBAS_AUDIT_RETENTION_DAYS', 180)),
];
