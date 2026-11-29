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
        Schema::create('whatsapp_chat_label', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_chat_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_label_id')->constrained('whatsapp_labels')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['whatsapp_chat_id', 'whatsapp_label_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_chat_label');
    }
};
