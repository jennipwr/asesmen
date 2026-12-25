<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class NlpHealth
{
    public function check(): array
    {
        $url = rtrim((string) config('nlp.base_url'), '/');
        if ($url === '') throw new RuntimeException('NLP_BASE_URL belum diatur.');
        $data = Http::acceptJson()->connectTimeout(3)->timeout(10)->get($url.'/health')->throw()->json();
        if (!is_array($data) || ($data['status'] ?? null) !== 'ok' || ($data['pipeline'] ?? null) !== 'imported') {
            throw new RuntimeException('Respons health NLP tidak sesuai kontrak.');
        }
        return $data;
    }
}
