<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_chat_id')->constrained()->cascadeOnDelete();
            $table->string('gowa_message_id')->nullable();
            $table->string('direction');
            $table->string('type')->default('text');
            $table->text('body')->nullable();
            $table->string('media_path')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['whatsapp_chat_id', 'gowa_message_id']);
            $table->index(['whatsapp_chat_id', 'sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
