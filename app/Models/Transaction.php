<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = "transactions";

    protected $fillable = [
        'id','description','user_id','amount','date','book_id'
    ];

    public function user(){
        return $this->belongsTo(User::class,'user_id','id');
    }

    public static function createTransaction($description, $amount, string $bookId, string $userId)
    {
        $transaction = new Transaction();
        $transaction->description = $description;
        $transaction->amount = $amount;
        $transaction->user_id = $userId;
        // Retain the legacy numeric response for IDs PHP can represent without narrowing.
        $integerId = (int) $bookId;
        $transaction->book_id = (string) $integerId === $bookId ? $integerId : $bookId;
        $transaction->date = Carbon::now()->format('Y-m-d');
        $transaction->save();
        return $transaction;
    }
}
