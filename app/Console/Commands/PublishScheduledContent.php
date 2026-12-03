<?php

namespace App\Console\Commands;

use App\ContentStatus;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PublishScheduledContent extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Terbitkan otomatis konten desa yang jadwal terbitnya sudah tiba.';

    public function handle(): int
    {
        $publishedCount = 0;

        foreach ([Post::class, Event::class, Gallery::class, Page::class, Document::class, Service::class, Potential::class] as $modelClass) {
            $modelClass::query()
                ->where('status', ContentStatus::Scheduled->value)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->chunkById(100, function ($records) use (&$publishedCount): void {
                    foreach ($records as $record) {
                        DB::transaction(function () use ($record): void {
                            $oldStatus = $record->getRawOriginal('status');
                            $record->forceFill(['status' => ContentStatus::Published])->save();

                            AuditLog::create([
                                'action' => 'publish',
                                'entity_type' => $record::class,
                                'entity_id' => $record->getKey(),
                                'description' => 'Konten diterbitkan otomatis sesuai jadwal.',
                                'old_values' => ['status' => $oldStatus],
                                'new_values' => ['status' => ContentStatus::Published->value],
                            ]);
                        });

                        $publishedCount++;
                    }
                });
        }

        $this->info("Konten diterbitkan: {$publishedCount}");

        return self::SUCCESS;
    }
}
