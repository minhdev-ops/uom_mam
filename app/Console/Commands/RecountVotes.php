<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecountVotes extends Command
{
    protected $signature = 'uom:recount-votes';

    protected $description = 'Đếm lại bộ đếm phiếu từ bảng votes (BR-2.4)';

    public function handle(): int
    {
        DB::statement("
            UPDATE ideas i
            SET need_count = (SELECT count(*) FROM votes v WHERE v.idea_id = i.id AND v.criterion = 'need'),
                feasible_count = (SELECT count(*) FROM votes v WHERE v.idea_id = i.id AND v.criterion = 'feasible'),
                pay_count = (SELECT count(*) FROM votes v WHERE v.idea_id = i.id AND v.criterion = 'pay')
        ");

        $this->info('Đã đếm lại bộ đếm phiếu.');

        return self::SUCCESS;
    }
}
