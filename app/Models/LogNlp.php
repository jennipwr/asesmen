<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogNlp extends Model
{
    protected $table = 'log_nlp';

    protected $primaryKey = 'id_log_nlp';

    protected $fillable = [
        'jenis_proses',
        'referensi_tipe',
        'referensi_id',
        'model_nlp',
        'versi_prompt',
        'status_request',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'id_log_nlp' => 'integer',
            'referensi_id' => 'integer',
        ];
    }
}
