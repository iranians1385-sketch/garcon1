<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SettlementRequest extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'amount', 'status', 'admin_response','post_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
