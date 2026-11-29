<?php

namespace App\Console\Commands;

use App\Services\SystemCheck;
use Illuminate\Console\Command;

class Doctor extends Command
{
    protected $signature = 'marketplace:doctor {--strict : Treat warnings as failures} {--json : Print the results as JSON}';

    protected $description = 'Check that the installation is ready: environment, database, files, jobs, integrations, security';

    public function handle(SystemCheck $checks): int
    {
        $results = $checks->run();
        $summary = $checks->summary($results);

        if ($this->option('json')) {
            $this->line(json_encode(['summary' => $summary, 'checks' => $results], JSON_PRETTY_PRINT));
        } else {
            $group = null;
            $labels = ['pass' => '<info>PASS</info>', 'info' => '<comment>INFO</comment>', 'warn' => '<comment>WARN</comment>', 'fail' => '<error>FAIL</error>'];

            foreach ($results as $r) {
                if ($r['group'] !== $group) {
                    $group = $r['group'];
                    $this->newLine();
                    $this->line("<options=bold>{$group}</>");
                }

                $this->line(sprintf('  %s  %s%s', $labels[$r['status']], $r['label'], $r['detail'] && $r['status'] !== 'pass' ? '  - '.$r['detail'] : ''));
            }

            $this->newLine();
            $this->line("{$summary['pass']} passed, {$summary['info']} notes, {$summary['warn']} warnings, {$summary['fail']} failures.");
        }

        return ($summary['fail'] > 0 || ($this->option('strict') && $summary['warn'] > 0)) ? self::FAILURE : self::SUCCESS;
    }
}
