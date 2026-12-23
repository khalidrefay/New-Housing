<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Apartment extends Model
{
    protected $fillable = ['floor_id','apartment_number'];

    public function floor()   { return $this->belongsTo(Floor::class); }
    public function rooms()   { return $this->hasMany(Room::class)->orderBy('room_number'); }
    public function building(){ return $this->floor->building; }
}
