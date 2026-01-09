<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookCertificate extends Model
{
    protected $table = 'book_certificates';

    protected $fillable = [
        'book_id',
        'user_id',
        'invoice_number',
        'issue_date',
        'status',
        'file_name',
        'file_data',
        'mime_type',
        'comment',
    ];

    // Relaciones opcionales
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
