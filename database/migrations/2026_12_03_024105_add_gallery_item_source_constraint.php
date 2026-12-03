<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE TRIGGER gallery_items_source_insert BEFORE INSERT ON gallery_items WHEN NOT ((NEW.media_id IS NOT NULL AND NEW.video_url IS NULL) OR (NEW.media_id IS NULL AND NEW.video_url IS NOT NULL)) BEGIN SELECT RAISE(ABORT, 'gallery_items requires exactly one media or video source'); END");
            DB::statement("CREATE TRIGGER gallery_items_source_update BEFORE UPDATE OF media_id, video_url ON gallery_items WHEN NOT ((NEW.media_id IS NOT NULL AND NEW.video_url IS NULL) OR (NEW.media_id IS NULL AND NEW.video_url IS NOT NULL)) BEGIN SELECT RAISE(ABORT, 'gallery_items requires exactly one media or video source'); END");

            return;
        }

        DB::statement('ALTER TABLE gallery_items ADD CONSTRAINT gallery_items_source_check CHECK ((media_id IS NOT NULL AND video_url IS NULL) OR (media_id IS NULL AND video_url IS NOT NULL))');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS gallery_items_source_insert');
            DB::statement('DROP TRIGGER IF EXISTS gallery_items_source_update');

            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE gallery_items DROP CHECK gallery_items_source_check');

            return;
        }

        DB::statement('ALTER TABLE gallery_items DROP CONSTRAINT gallery_items_source_check');
    }
};
