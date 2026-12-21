<?php
namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class AdmissionRound extends Model
{
    use BelongsToBranch;

    protected $fillable = ['branch_id', 'name', 'settings', 'summary', 'created_by'];
    protected $casts    = ['settings' => 'array', 'summary' => 'array'];

    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
