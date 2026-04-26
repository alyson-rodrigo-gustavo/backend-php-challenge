<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Episode extends Model
{
    use HasFactory;

    protected $table = 'episodes';

    /**
     * UUID como chave primária
     */
    protected $keyType = 'string';
    public $incrementing = false;

    /**
     * Campos preenchíveis
     */
    protected $fillable = [
        'id',
        'id_integration',
        'show_id',
        'name',
        'season',
        'number',
        'type',
        'airdate',
        'airtime',
        'airstamp',
        'runtime',
        'rating',
        'summary',
    ];

    /**
     * Casts automáticos
     */
    protected $casts = [
        'airdate' => 'date',
        'airtime' => 'datetime:H:i:s',
        'airstamp' => 'datetime',
        'rating' => 'float',
        'runtime' => 'integer',
        'season' => 'integer',
        'number' => 'integer',
    ];

    /**
     * Geração automática do UUID
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($episode) {
            if (!$episode->id) {
                $episode->id = (string) Str::uuid();
            }
        });
    }

    /**
     * Relacionamento com Show
     */
    public function show()
    {
        return $this->belongsTo(Show::class);
    }
}