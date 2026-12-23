<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // الإشعارات الداخلية (صيغة Laravel القياسية: العنوان والنص داخل data)
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->string('priority', 10)->default('normal');       // low | normal | high | urgent
            $table->timestamp('first_response_at')->nullable();       // لحساب زمن الاستجابة
        });

        Schema::create('complaint_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // سجل الإقامة: من سكن أي سرير ومتى دخل وخرج (لتقرير "تغييرات العمارة")
        Schema::create('bed_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bed_id')->constrained()->cascadeOnDelete();
            $table->foreignId('building_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->index(['building_id', 'assigned_at']);
            $table->index(['building_id', 'released_at']);
        });

        // الطلاب المُسكَّنون قبل هذا التحديث
        $rows = DB::table('beds')
            ->join('rooms', 'rooms.id', '=', 'beds.room_id')
            ->join('apartments', 'apartments.id', '=', 'rooms.apartment_id')
            ->join('floors', 'floors.id', '=', 'apartments.floor_id')
            ->whereNotNull('beds.user_id')
            ->select('beds.id as bed_id', 'floors.building_id', 'beds.user_id', 'beds.updated_at')
            ->get();
        foreach ($rows->chunk(500) as $chunk) {
            DB::table('bed_assignments')->insert($chunk->map(fn ($r) => [
                'bed_id' => $r->bed_id, 'building_id' => $r->building_id, 'user_id' => $r->user_id,
                'assigned_at' => $r->updated_at ?? now(), 'created_at' => now(), 'updated_at' => now(),
            ])->values()->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_assignments');
        Schema::dropIfExists('complaint_comments');
        Schema::table('complaints', fn (Blueprint $t) => $t->dropColumn(['priority', 'first_response_at']));
        Schema::dropIfExists('notifications');
    }
};
