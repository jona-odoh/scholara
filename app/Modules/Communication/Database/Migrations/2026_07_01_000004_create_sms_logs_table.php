<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('recipient_phone', 32)->nullable();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            $table->enum('channel', ['sms', 'whatsapp', 'email'])->default('sms');
            $table->string('provider', 64)->default('termii');
            $table->enum('status', ['queued', 'sent', 'failed', 'delivered'])->default('queued');
            $table->string('provider_message_id', 128)->nullable();
            $table->unsignedBigInteger('cost_kobo')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'channel', 'status']);
            $table->index(['school_id', 'created_at']);
        });

        // Carry over any existing Attendance notification stub logs into sms_logs
        if (Schema::hasTable('notifications_log')) {
            $existing = DB::table('notifications_log')->get();

            foreach ($existing as $row) {
                $phone = $row->user_id
                    ? DB::table('users')->where('id', $row->user_id)->value('phone')
                    : null;

                DB::table('sms_logs')->insert([
                    'school_id' => $row->school_id,
                    'recipient_phone' => $phone,
                    'recipient_user_id' => $row->user_id,
                    'message' => $row->message,
                    'channel' => $row->channel ?? 'sms',
                    'provider' => 'termii',
                    'status' => $row->status ?? 'sent',
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
