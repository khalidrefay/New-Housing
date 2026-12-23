<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Bed extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['room_id','bed_number','user_id'];

    public function room()    { return $this->belongsTo(Room::class); }
    public function student() { return $this->belongsTo(User::class, 'user_id'); }

    public function isOccupied(): bool { return !is_null($this->user_id); }
}
