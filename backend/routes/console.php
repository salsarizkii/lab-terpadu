p<?php

    use Illuminate\Foundation\Inspiring;
    use Illuminate\Support\Facades\Artisan;

    Artisan::command('pdf:prewarm {id?}', function (?string $id = null) {
        $ids = $id ? [(int) $id] : \App\Models\BeritaAcara::pluck('id')->all();
        $controller = app(\App\Http\Controllers\Api\PdfTemplateController::class);
        foreach ($ids as $baId) {
            $this->line("BA {$baId}: " . ($controller->warmBeritaAcara($baId) ? 'siap' : 'gagal'));
        }
    })->purpose('Buat PDF berita acara lebih awal agar download instan');

    Artisan::command('inspire', function () {
        $this->comment(Inspiring::quote());
    })->purpose('Display an inspiring quote');
