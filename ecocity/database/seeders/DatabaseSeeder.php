<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\RegistrationStatus;
use App\Enums\TeamLeaveReason;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\EventStatusHistory;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoCityNotification;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $nowAlmaty = Carbon::now(config('ecocity.display_timezone', 'Asia/Almaty'));

        $at = function (int $daysOffset, string $time = '10:00') use ($nowAlmaty): Carbon {
            return $nowAlmaty->copy()->addDays($daysOffset)->setTimeFromTimeString($time)->setTimezone('UTC');
        };

        // 1. Направления экологической деятельности
        $directionsData = [
            [
                'name' => 'Уборка парков и скверов',
                'slug' => 'parks',
                'description' => 'Очищаем зелёные зоны от мусора, листвы и сухих веток.',
                'placeholder_image' => '/assets/images/event-park.jpg',
            ],
            [
                'name' => 'Очистка берегов водоёмов',
                'slug' => 'rivers',
                'description' => 'Собираем пластик и бытовые отходы на берегах рек и озёр.',
                'placeholder_image' => '/assets/images/event-river.jpg',
            ],
            [
                'name' => 'Уборка городских улиц',
                'slug' => 'streets',
                'description' => 'Приводим в порядок дворы, улицы и общественные пространства.',
                'placeholder_image' => '/assets/images/event-street.jpg',
            ],
            [
                'name' => 'Озеленение территорий',
                'slug' => 'greening',
                'description' => 'Высаживаем деревья, кустарники и цветы, ухаживаем за посадками.',
                'placeholder_image' => '/assets/images/event-greening.jpg',
            ],
        ];

        $directions = [];
        foreach ($directionsData as $d) {
            $directions[$d['slug']] = Direction::create($d);
        }

        // 2. Пользователи (А.1)
        $adminPassHash = Hash::make('adminpass');
        $admin2PassHash = Hash::make('adminpass2');
        $userPassHash = Hash::make('userpass1');

        $admin = new User([
            'name' => 'Администратор EcoCity',
            'email' => 'admin@ecocity.wsk',
            'phone' => '+77010000098',
            'password' => $adminPassHash,
        ]);
        $admin->role = UserRole::Admin;
        $admin->created_at = $at(-60, '09:00');
        $admin->save();

        $admin2 = new User([
            'name' => 'Второй администратор',
            'email' => 'admin2@ecocity.wsk',
            'phone' => '+77010000099',
            'password' => $admin2PassHash,
        ]);
        $admin2->role = UserRole::Admin;
        $admin2->created_at = $at(-59, '09:00');
        $admin2->save();

        $sampleNames = [
            1 => 'Айгерим Садыкова', 2 => 'Данияр Нурланов', 3 => 'Алина Касымова',
            4 => 'Тимур Сериков', 5 => 'Мадина Омарова', 6 => 'Арман Жумабаев',
            7 => 'Камила Алиева', 8 => 'Нурсултан Болатов', 9 => 'Динара Тулегенова',
            10 => 'Ерлан Смагулов', 11 => 'Жанар Кусаинова', 12 => 'Руслан Искаков',
            13 => 'Сауле Мухамедова', 14 => 'Асхат Рахимов', 15 => 'Гульназ Есенова',
            16 => 'Бауыржан Кенжебаев', 17 => 'Асель Досанова', 18 => 'Максим Ким',
            19 => 'Екатерина Попова', 20 => 'Олжас Сулейменов', 21 => 'Алия Нургалиева',
            22 => 'Виктор Соколов', 23 => 'Лаура Бектурова', 24 => 'Сергей Волков',
            25 => 'Тахмина Ахметова', 26 => 'Ильяс Калиев', 27 => 'Зарина Мамедова',
            28 => 'Никита Морозов', 29 => 'Амина Сагитова', 30 => 'Марат Тажибаев',
        ];

        $users = [];
        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $user = new User([
                'name' => $sampleNames[$i],
                'email' => "user{$num}@ecocity.wsk",
                'phone' => "+770100000{$num}",
                'password' => $userPassHash,
            ]);
            $user->role = UserRole::User;
            $user->created_at = $at(-50 + $i, '10:00');
            if ($i === 30) {
                $user->is_blocked = true;
                $user->blocked_reason = 'Нарушение правил сообщества';
                $user->blocked_at = $at(-1, '12:00');
            }
            $user->save();
            $users[$i] = $user;
        }

        // 3. Команды и членство (А.2)
        $createTeam = function (string $name, string $description, ?User $captain, array $memberIndices, int $defaultJoinedDays, array $customJoinDays = []) use ($at, $users): Team {
            $team = Team::create([
                'name' => $name,
                'description' => $description,
                'captain_id' => $captain?->id,
                'created_at' => $at($defaultJoinedDays, '09:00'),
            ]);

            foreach ($memberIndices as $idx) {
                $joinedAt = $at($customJoinDays[$idx] ?? $defaultJoinedDays, '10:00');
                TeamMember::create([
                    'team_id' => $team->id,
                    'user_id' => $users[$idx]->id,
                    'is_captain' => $captain !== null && $users[$idx]->id === $captain->id,
                    'joined_at' => $joinedAt,
                ]);
            }

            return $team;
        };

        $teamGreen = $createTeam(
            'Зелёный патруль',
            'Активная команда волонтёров, занимающаяся уборкой парков и набережных.',
            $users[1],
            [1, 2, 3, 4, 5],
            -40,
            [5 => -10]
        );

        $teamRiver = $createTeam(
            'Чистый берег',
            'Команда по очистке береговой линии и защите водоёмов города.',
            $users[6],
            range(6, 12),
            -40
        );

        $teamEco = $createTeam(
            'Эко-десант',
            'Оперативная волонтёрская команда для масштабных городских акций.',
            $users[13],
            range(13, 20),
            -40
        );

        $teamLeaf = $createTeam(
            'Листопад',
            'Дружная команда по озеленению и уходу за скверами.',
            $users[21],
            [21, 22, 23],
            -35
        );

        $teamGarden = $createTeam(
            'Городские садовники',
            'Высаживаем деревья и создаём зелёные уголки во дворах.',
            $users[24],
            [24, 25],
            -35
        );

        $teamSolo = $createTeam(
            'Одиночка',
            'Новая команда в поисках единомышленников.',
            $users[26],
            [26],
            -20
        );

        $teamOld = Team::create([
            'name' => 'Старая гвардия',
            'description' => 'Историческая команда первого сезона.',
            'captain_id' => null,
            'disbanded_at' => $at(-30, '18:00'),
            'created_at' => $at(-60, '09:00'),
        ]);
        TeamMember::create([
            'team_id' => $teamOld->id,
            'user_id' => $users[27]->id,
            'is_captain' => true,
            'joined_at' => $at(-55, '10:00'),
            'left_at' => $at(-30, '18:00'),
            'leave_reason' => TeamLeaveReason::TeamDisbanded,
        ]);

        // Заявки на вступление (А.2)
        $req1 = new TeamJoinRequest(['team_id' => $teamLeaf->id, 'user_id' => $users[27]->id]);
        $req1->status = JoinRequestStatus::Pending;
        $req1->save();

        $req2 = new TeamJoinRequest(['team_id' => $teamGreen->id, 'user_id' => $users[28]->id]);
        $req2->status = JoinRequestStatus::Pending;
        $req2->save();

        $req3 = new TeamJoinRequest(['team_id' => $teamEco->id, 'user_id' => $users[28]->id]);
        $req3->status = JoinRequestStatus::Pending;
        $req3->save();

        $req4 = new TeamJoinRequest([
            'team_id' => $teamRiver->id,
            'user_id' => $users[29]->id,
            'reviewed_by' => $users[6]->id,
            'reviewed_at' => $nowAlmaty->copy()->subHours(2)->setTimezone('UTC'),
        ]);
        $req4->status = JoinRequestStatus::Rejected;
        $req4->save();

        // Приглашения команды «Чистый берег» (А.2)
        TeamInvitation::create([
            'team_id' => $teamRiver->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000001'),
            'expires_at' => $nowAlmaty->copy()->addHours(72)->setTimezone('UTC'),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        TeamInvitation::create([
            'team_id' => $teamRiver->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000002'),
            'expires_at' => $nowAlmaty->copy()->subHours(24)->setTimezone('UTC'),
            'max_uses' => 5,
            'uses_count' => 0,
        ]);

        // 4. Мероприятия (А.3)
        $makeEvent = function (array $attrs, EventStatus $status): Event {
            $event = new Event($attrs);
            $event->status = $status;
            $event->save();

            return $event;
        };

        // №1
        $event1 = $makeEvent([
            'title' => 'Субботник в Центральном парке',
            'direction_id' => $directions['parks']->id,
            'description' => 'Весенняя уборка аллей и газонов Центрального парка. Соберём мусор, сухие ветки и приведём в порядок зоны отдыха. Инвентарь, перчатки и мешки предоставляются на месте.',
            'starts_at' => $at(7, '10:00'),
            'ends_at' => $at(7, '14:00'),
            'location' => 'Центральный парк, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $at(-5, '00:00'),
            'registration_ends_at' => $at(5, '23:59'),
            'created_by' => $admin->id,
        ], EventStatus::RegistrationOpen);

        // №2
        $event2 = $makeEvent([
            'title' => 'Очистка берега реки Есиль',
            'direction_id' => $directions['rivers']->id,
            'description' => 'Очищаем береговую линию реки Есиль от пластика и бытовых отходов. Собранный пластик будет отсортирован и отправлен на переработку.',
            'starts_at' => $at(7, '13:00'),
            'ends_at' => $at(7, '17:00'),
            'location' => 'Набережная реки Есиль, Астана',
            'max_participants' => 15,
            'registration_starts_at' => $at(-5, '00:00'),
            'registration_ends_at' => $at(6, '23:59'),
            'created_by' => $admin->id,
        ], EventStatus::RegistrationOpen);

        // №3
        $event3 = $makeEvent([
            'title' => 'Чистые улицы Старого города',
            'direction_id' => $directions['streets']->id,
            'description' => 'Уборка тротуаров, дворов и остановочных павильонов в историческом центре города. Приглашаем команды с опытом раздельного сбора отходов.',
            'starts_at' => $at(12, '09:00'),
            'ends_at' => $at(12, '12:00'),
            'location' => 'Старый город, ул. Кенесары, Астана',
            'max_participants' => 10,
            'registration_starts_at' => $at(-3, '00:00'),
            'registration_ends_at' => $at(10, '23:59'),
            'created_by' => $admin->id,
        ], EventStatus::RegistrationOpen);

        // №4
        $event4 = $makeEvent([
            'title' => 'Высадка деревьев в сквере Победы',
            'direction_id' => $directions['greening']->id,
            'description' => 'Высаживаем молодые саженцы берёзы и клёна, обустраиваем приствольные лунки и поливаем растения. Саженцы и лопаты предоставляет EcoCity.',
            'starts_at' => $at(2, '10:00'),
            'ends_at' => $at(2, '15:00'),
            'location' => 'Сквер Победы, Астана',
            'max_participants' => 30,
            'registration_starts_at' => $at(-10, '00:00'),
            'registration_ends_at' => $at(-1, '23:59'),
            'created_by' => $admin->id,
        ], EventStatus::RegistrationClosed);

        // №5
        $event5 = $makeEvent([
            'title' => 'Весенняя уборка набережной',
            'direction_id' => $directions['rivers']->id,
            'description' => 'Завершённая акция по очистке прибрежной зоны после схода снега. Волонтёры собрали более двух тонн раздельного мусора.',
            'starts_at' => $at(-20, '10:00'),
            'ends_at' => $at(-20, '13:00'),
            'location' => 'Правый берег набережной, Астана',
            'max_participants' => 25,
            'registration_starts_at' => $at(-35, '00:00'),
            'registration_ends_at' => $at(-22, '23:59'),
            'created_by' => $admin->id,
        ], EventStatus::Completed);

        // №6
        $event6 = $makeEvent([
            'title' => 'Эко-марафон',
            'direction_id' => $directions['streets']->id,
            'description' => 'Городской марафон чистоты по центральным проспектам с мастер-классом по сортировке отходов для жителей.',
            'starts_at' => $at(15, '08:00'),
            'ends_at' => $at(15, '12:00'),
            'location' => 'Проспект Мангилик Ел, Астана',
            'max_participants' => 50,
            'registration_starts_at' => $at(-10, '00:00'),
            'registration_ends_at' => $at(10, '23:59'),
            'cancellation_reason' => 'Неблагоприятный прогноз погоды: штормовое предупреждение',
            'created_by' => $admin->id,
        ], EventStatus::Cancelled);

        // №7 (Черновик)
        $event7 = $makeEvent([
            'title' => 'Озеленение школьного двора',
            'direction_id' => $directions['greening']->id,
            'description' => 'Совместная акция со школьниками и родителями по высадке кустарников и оформлению клумб на территории школы.',
            'starts_at' => $at(30, '10:00'),
            'ends_at' => $at(30, '13:00'),
            'location' => 'Школа-лицей №1, Астана',
            'max_participants' => 20,
            'registration_starts_at' => $at(5, '00:00'),
            'registration_ends_at' => $at(25, '23:59'),
            'created_by' => $admin->id,
        ], EventStatus::Draft);

        // №8 (Регистрация открыта, но период ещё не начался)
        $event8 = $makeEvent([
            'title' => 'Уборка лесопарка',
            'direction_id' => $directions['parks']->id,
            'description' => 'Экологический выезд в городской лесопарк для очистки тропинок и полян от бытового мусора и сухостоя.',
            'starts_at' => $at(25, '10:00'),
            'ends_at' => $at(25, '14:00'),
            'location' => 'Зелёный пояс, лесопарковая зона, Астана',
            'max_participants' => 40,
            'registration_starts_at' => $at(2, '00:00'),
            'registration_ends_at' => $at(20, '23:59'),
            'created_by' => $admin->id,
        ], EventStatus::RegistrationOpen);

        // Регистрации на мероприятия (А.3)
        $registerTeam = function (Event $event, Team $team, array $memberIndices, RegistrationStatus $status, ?Carbon $timestamp = null, ?array $attendedMap = null) use ($users, $admin): EventRegistration {
            $reg = new EventRegistration([
                'event_id' => $event->id,
                'team_id' => $team->id,
                'team_size' => count($memberIndices),
                'confirmed_at' => $status === RegistrationStatus::Confirmed ? ($timestamp ?? now()) : null,
                'waitlisted_at' => $status === RegistrationStatus::Waitlisted ? ($timestamp ?? now()) : null,
                'cancelled_at' => $status === RegistrationStatus::CancelledByEvent ? ($timestamp ?? now()) : null,
            ]);
            $reg->status = $status;
            $reg->save();

            if ($status === RegistrationStatus::Confirmed || $status === RegistrationStatus::CancelledByEvent) {
                foreach ($memberIndices as $idx) {
                    $att = $attendedMap[$idx] ?? null;
                    EventRegistrationMember::create([
                        'event_registration_id' => $reg->id,
                        'user_id' => $users[$idx]->id,
                        'attended' => $att,
                        'marked_at' => $att !== null ? $event->ends_at->copy()->addHours(2) : null,
                        'marked_by' => $att !== null ? $admin->id : null,
                    ]);
                }
            }

            return $reg;
        };

        // №1: Зелёный патруль (5), Чистый берег (7) — подтверждены
        $registerTeam($event1, $teamGreen, [1, 2, 3, 4, 5], RegistrationStatus::Confirmed, $at(-3, '12:00'));
        $registerTeam($event1, $teamRiver, range(6, 12), RegistrationStatus::Confirmed, $at(-2, '14:00'));

        // №2: Эко-десант (8) — подтверждена
        $registerTeam($event2, $teamEco, range(13, 20), RegistrationStatus::Confirmed, $at(-3, '15:00'));

        // №3: Эко-десант (8) — подтверждена; Зелёный патруль (5) — лист ожидания
        $registerTeam($event3, $teamEco, range(13, 20), RegistrationStatus::Confirmed, $at(-2, '10:00'));
        $registerTeam($event3, $teamGreen, [1, 2, 3, 4, 5], RegistrationStatus::Waitlisted, $at(-1, '11:00'));

        // №4: Листопад (3), Городские садовники (2) — подтверждены
        $registerTeam($event4, $teamLeaf, [21, 22, 23], RegistrationStatus::Confirmed, $at(-6, '12:00'));
        $registerTeam($event4, $teamGarden, [24, 25], RegistrationStatus::Confirmed, $at(-5, '16:00'));

        // №5: Зелёный патруль (снимок: user01-user04, т.к. user05 вступил в D-10 после закрытия регистрации в D-22!), Эко-десант (8)
        $greenAtt = [1 => true, 2 => true, 3 => true, 4 => true];
        $ecoAtt = [13 => true, 14 => true, 15 => true, 16 => true, 17 => true, 18 => true, 19 => false, 20 => false];
        $registerTeam($event5, $teamGreen, [1, 2, 3, 4], RegistrationStatus::Confirmed, $at(-28, '10:00'), $greenAtt);
        $registerTeam($event5, $teamEco, range(13, 20), RegistrationStatus::Confirmed, $at(-27, '11:00'), $ecoAtt);

        // №6: Чистый берег — Отменена в связи с отменой мероприятия
        $registerTeam($event6, $teamRiver, range(6, 12), RegistrationStatus::CancelledByEvent, $at(-4, '10:00'));

        // История статусов для мероприятий 4, 5, 6 (А.4)
        EventStatusHistory::create(['event_id' => $event4->id, 'from_status' => EventStatus::Draft, 'to_status' => EventStatus::RegistrationOpen, 'changed_by' => $admin->id, 'created_at' => $at(-10, '09:00')]);
        EventStatusHistory::create(['event_id' => $event4->id, 'from_status' => EventStatus::RegistrationOpen, 'to_status' => EventStatus::RegistrationClosed, 'changed_by' => $admin->id, 'created_at' => $at(-1, '23:59')]);

        EventStatusHistory::create(['event_id' => $event5->id, 'from_status' => EventStatus::Draft, 'to_status' => EventStatus::RegistrationOpen, 'changed_by' => $admin->id, 'created_at' => $at(-35, '09:00')]);
        EventStatusHistory::create(['event_id' => $event5->id, 'from_status' => EventStatus::RegistrationOpen, 'to_status' => EventStatus::RegistrationClosed, 'changed_by' => $admin->id, 'created_at' => $at(-22, '23:59')]);
        EventStatusHistory::create(['event_id' => $event5->id, 'from_status' => EventStatus::RegistrationClosed, 'to_status' => EventStatus::Completed, 'changed_by' => $admin->id, 'created_at' => $at(-20, '14:00')]);

        EventStatusHistory::create(['event_id' => $event6->id, 'from_status' => EventStatus::Draft, 'to_status' => EventStatus::RegistrationOpen, 'changed_by' => $admin->id, 'created_at' => $at(-10, '09:00')]);
        EventStatusHistory::create(['event_id' => $event6->id, 'from_status' => EventStatus::RegistrationOpen, 'to_status' => EventStatus::Cancelled, 'changed_by' => $admin->id, 'comment' => 'Неблагоприятный прогноз погоды: штормовое предупреждение', 'created_at' => $at(-2, '10:00')]);

        // Заявки волонтёров (А.4)
        $app1 = new VolunteerApplication([
            'full_name' => 'Айдана Кайратова',
            'email' => 'aidana.vol@example.com',
            'phone' => '+77021112233',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['parks']->id,
            'preferred_times' => ['Выходные дни'],
            'comment' => 'Хочу помогать с уборкой парков по выходным.',
        ]);
        $app1->status = VolunteerApplicationStatus::Pending;
        $app1->created_at = $at(-3, '11:00');
        $app1->save();

        $app2 = new VolunteerApplication([
            'full_name' => 'Ернар Жандосов',
            'email' => 'ernar.vol@example.com',
            'phone' => '+77021112244',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Листопад',
            'direction_id' => $directions['greening']->id,
            'preferred_times' => ['Будние дни вечером', 'Выходные дни'],
            'comment' => 'Друзья уже состоят в команде Листопад.',
        ]);
        $app2->status = VolunteerApplicationStatus::Pending;
        $app2->created_at = $at(-2, '15:00');
        $app2->save();

        $app3 = new VolunteerApplication([
            'full_name' => 'Диас Бекетов',
            'email' => 'dias.vol@example.com',
            'phone' => '+77021112255',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Новые лица',
            'direction_id' => $directions['streets']->id,
            'preferred_times' => ['Будние дни утром'],
            'comment' => null,
        ]);
        $app3->status = VolunteerApplicationStatus::Pending;
        $app3->created_at = $at(-1, '16:00');
        $app3->save();

        $app4 = new VolunteerApplication([
            'full_name' => 'Амина Сагитова',
            'email' => 'user29@ecocity.wsk',
            'phone' => '+77010000029',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['rivers']->id,
            'preferred_times' => ['Выходные дни'],
            'comment' => 'Готова участвовать в очистке берегов.',
        ]);
        $app4->status = VolunteerApplicationStatus::Approved;
        $app4->reviewed_by = $admin->id;
        $app4->reviewed_at = $at(-15, '12:00');
        $app4->created_user_id = $users[29]->id;
        $app4->created_at = $at(-16, '10:00');
        $app4->save();

        $app5 = new VolunteerApplication([
            'full_name' => 'Тест Отклонённый',
            'email' => 'rejected.vol@example.com',
            'phone' => '+77021112266',
            'participation_format' => ParticipationFormat::Individual,
            'team_name' => null,
            'direction_id' => $directions['parks']->id,
            'preferred_times' => ['Будние дни утром'],
            'comment' => 'Неполная заявка.',
        ]);
        $app5->status = VolunteerApplicationStatus::Rejected;
        $app5->rejection_reason = 'Указаны некорректные контактные данные для связи.';
        $app5->reviewed_by = $admin->id;
        $app5->reviewed_at = $at(-10, '14:00');
        $app5->created_at = $at(-11, '09:00');
        $app5->save();

        // Уведомления для user01: 2 непрочитанных и 1 прочитанное (А.4)
        $users[1]->notify(new EcoCityNotification(
            'Новая заявка на вступление',
            'Пользователь Никита Морозов подал заявку на вступление в команду «Зелёный патруль».',
            "/teams/{$teamGreen->id}",
            'teams'
        ));
        $users[1]->notify(new EcoCityNotification(
            'Команда в листе ожидания',
            'Команда «Зелёный патруль» поставлена в лист ожидания на мероприятие «Чистые улицы Старого города».',
            "/events/{$event3->id}",
            'waitlist'
        ));
        $users[1]->notify(new EcoCityNotification(
            'Регистрация подтверждена',
            'Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.',
            "/events/{$event1->id}",
            'registrations'
        ));

        // Помечаем последнее (самое раннее по смыслу) как прочитанное
        $oldestNotification = $users[1]->notifications()->latest('created_at')->skip(2)->first()
            ?? $users[1]->notifications()->first();
        if ($oldestNotification) {
            $oldestNotification->markAsRead();
        }
    }
}
