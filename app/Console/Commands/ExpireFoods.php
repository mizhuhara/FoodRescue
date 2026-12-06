<?php

namespace App\Console\Commands;

use App\Enums\FoodStatus;
use App\Models\Food;
use Illuminate\Console\Command;

class ExpireFoods extends Command
{
    protected $signature = 'foods:expire';

    protected $description = 'Mark available surplus foods whose pickup window has ended as expired';

    public function handle(): int
    {
        $nowTime = now()->format('H:i:s');

        $count = Food::query()
            ->where('status', FoodStatus::Available)
            ->where('pickup_end', '<=', $nowTime)
            ->update(['status' => FoodStatus::Expired]);

        if ($count === 0) {
            $this->info('No foods to expire.');

            return self::SUCCESS;
        }

        $this->info("Expired {$count} foods.");

        return self::SUCCESS;
    }
}
