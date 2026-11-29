<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * WhatsApp reports channels and the status broadcast in the chat list, and
     * older syncs stored them as regular conversations.
     */
    public function up(): void
    {
        DB::table('whatsapp_chats')
            ->where('jid', 'like', '%@broadcast')
            ->orWhere('jid', 'like', '%@newsletter')
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
