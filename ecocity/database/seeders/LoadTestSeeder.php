<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('UTC');
        $passwordHash = Hash::make('loadtest1');
        $directions = Direction::pluck('id')->all();
        if (empty($directions)) {
            $this->call(DatabaseSeeder::class);
            $directions = Direction::pluck('id')->all();
        }

        $startUserNum = (int) User::max('id') + 1;
        $userIds = [];

        // 2000 пользователей пакетами по 500
        $batch = [];
        for ($i = 0; $i < 2000; $i++) {
            $num = $startUserNum + $i;
            $batch[] = [
                'name' => "Нагрузочный Волонтёр {$num}",
                'email' => "loaduser{$num}@ecocity.wsk",
                'phone' => '+7777'.str_pad((string) $num, 7, '0', STR_PAD_LEFT),
                'password' => $passwordHash,
                'role' => UserRole::User->value,
                'is_blocked' => false,
                'must_change_password' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($batch) === 500) {
                User::insert($batch);
                $batch = [];
            }
        }
        if (! empty($batch)) {
            User::insert($batch);
        }

        $userIds = User::where('email', 'like', 'loaduser%@ecocity.wsk')->pluck('id')->all();

        // 300 команд по 5-6 участников
        $teamIds = [];
        $cursor = 0;
        for ($t = 1; $t <= 300; $t++) {
            $captainId = $userIds[$cursor] ?? null;
            if (! $captainId) {
                break;
            }

            $team = Team::create([
                'name' => "Эко-Команда Нагрузки {$t}",
                'description' => "Описание нагрузочной команды №{$t}",
                'captain_id' => $captainId,
            ]);
            $teamIds[] = $team->id;

            $memberRows = [];
            $size = 5;
            for ($m = 0; $m < $size && isset($userIds[$cursor]); $m++) {
                $memberRows[] = [
                    'team_id' => $team->id,
                    'user_id' => $userIds[$cursor],
                    'is_captain' => $m === 0,
                    'joined_at' => $now->copy()->subDays(10),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $cursor++;
            }
            TeamMember::insert($memberRows);
        }

        // 200 мероприятий с регистрациями
        for ($e = 1; $e <= 200; $e++) {
            $starts = $now->copy()->addDays(($e % 60) - 20)->setTime(10, 0);
            $status = $starts->isPast() ? EventStatus::Completed : EventStatus::RegistrationOpen;
            $event = new Event([
                'title' => "Нагрузочное мероприятие №{$e}",
                'direction_id' => $directions[$e % count($directions)],
                'description' => str_repeat("Описание нагрузочного экологического мероприятия №{$e}. ", 3),
                'starts_at' => $starts,
                'ends_at' => $starts->copy()->addHours(3),
                'location' => "Площадка №{$e}, Астана",
                'max_participants' => 50,
                'registration_starts_at' => $starts->copy()->subDays(15),
                'registration_ends_at' => $starts->copy()->subDays(1),
            ]);
            $event->status = $status;
            $event->save();

            // 2 команды на каждое мероприятие
            for ($k = 0; $k < 2; $k++) {
                $teamId = $teamIds[($e * 2 + $k) % count($teamIds)];
                $members = TeamMember::where('team_id', $teamId)->whereNull('left_at')->pluck('user_id')->all();

                $reg = new EventRegistration([
                    'event_id' => $event->id,
                    'team_id' => $teamId,
                    'team_size' => count($members),
                    'confirmed_at' => $now,
                ]);
                $reg->status = RegistrationStatus::Confirmed;
                $reg->save();

                $regMembers = [];
                foreach ($members as $uid) {
                    $regMembers[] = [
                        'event_registration_id' => $reg->id,
                        'user_id' => $uid,
                        'attended' => $status === EventStatus::Completed ? true : null,
                        'marked_at' => $status === EventStatus::Completed ? $starts->copy()->addHours(4) : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                EventRegistrationMember::insert($regMembers);
            }
        }
    }
}
