<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gateway timestamps used to be stored as wall-clock time even though they
     * carried a +07:00 offset. Shift the affected messages to real UTC and
     * rebuild each chat's last activity from them. New rows are normalised by
     * ParsesGowaTimestamps, so this only runs once.
     */
    public function up(): void
    {
        $this->shiftMessages(-7);

        DB::table('whatsapp_messages')
            ->selectRaw('whatsapp_chat_id, max(sent_at) as latest')
            ->groupBy('whatsapp_chat_id')
            ->get()
            ->each(function (object $row): void {
                DB::table('whatsapp_chats')
                    ->where('id', $row->whatsapp_chat_id)
                    ->update(['last_message_at' => $row->latest]);
            });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        $this->shiftMessages(7);
    }

    private function shiftMessages(int $hours): void
    {
        DB::table('whatsapp_messages')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($hours): void {
                foreach ($rows as $row) {
                    DB::table('whatsapp_messages')
                        ->where('id', $row->id)
                        ->update([
                            'sent_at' => Carbon::parse((string) $row->sent_at, 'UTC')
                                ->addHours($hours)
                                ->format('Y-m-d H:i:s'),
                        ]);
                }
            });
    }
};
