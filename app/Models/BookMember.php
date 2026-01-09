<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookMember extends Model
{
    protected $fillable = [
        'book_id',
        'user_id',
        'participation',
        'chapter'
    ];

    // Relación con el libro
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    // Relación con el usuario
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function person()
    {
        return $this->belongsTo(People::class, 'user_id');
    }

}
