<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseExpiredRegistrationsCommand extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Автоматически закрыть регистрацию на мероприятия с истёкшим периодом регистрации';

    public function handle(EventStatusService $statusService): int
    {
        $events = Event::query()
            ->where('status', EventStatus::RegistrationOpen->value)
            ->where('registration_ends_at', '<=', now('UTC'))
            ->get();

        $count = 0;
        foreach ($events as $event) {
            try {
                $statusService->changeStatus($event, EventStatus::RegistrationClosed, null, 'Автоматическое закрытие по окончании периода регистрации');
                $count++;
            } catch (\Throwable) {
                // Идемпотентность: пропускаем, если уже обработано параллельно
            }
        }

        $this->info("Обработано мероприятий: {$count}");

        return self::SUCCESS;
    }
}
