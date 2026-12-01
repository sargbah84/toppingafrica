<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Creator;
use App\Services\CreatorMerger;
use Illuminate\Console\Command;

class MergeCreators extends Command
{
    protected $signature = 'creators:merge
        {duplicate : ID of the creator to fold in and delete}
        {keep : ID of the creator to keep}
        {--photo-from-duplicate : Use the duplicate\'s photo instead of the kept record\'s}
        {--bio-from-duplicate : Use the duplicate\'s bio instead of the kept record\'s}
        {--apply : Perform the merge. Without this flag it only shows what would move.}';

    protected $description = 'Merge a duplicate creator into another: moves posts, links, followers, avatar, then deletes the duplicate.';

    public function handle(CreatorMerger $merger): int
    {
        $from = Creator::find((int) $this->argument('duplicate'));
        $into = Creator::find((int) $this->argument('keep'));

        if ($from === null || $into === null) {
            $this->error('Both creator IDs must exist.');

            return self::FAILURE;
        }

        $this->info("Merge #{$from->id} \"{$from->name}\" ({$from->status}) -> keep #{$into->id} \"{$into->name}\" ({$into->status})");

        try {
            $summary = $this->option('apply') ? $merger->merge($from, $into, (bool) $this->option('photo-from-duplicate'), (bool) $this->option('bio-from-duplicate')) : $merger->preview($from, $into);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($summary as $what => $value) {
            $this->line(sprintf('  %-13s %s', $what, is_bool($value) ? ($value ? 'yes' : 'no') : $value));
        }

        $this->info($this->option('apply') ? 'Merged.' : 'Dry run only. Re-run with --apply to merge.');

        return self::SUCCESS;
    }
}
