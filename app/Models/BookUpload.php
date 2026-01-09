<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookUpload extends Model
{
    protected $fillable = [
        'book_id',
        'file_name',
        'file_type',
        'file_data',
        'status'
    ];

    // Relación con el libro
    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
