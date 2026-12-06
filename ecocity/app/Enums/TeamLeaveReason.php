<?php

namespace App\Enums;

enum TeamLeaveReason: string
{
    case SelfLeft = 'Вышел сам';
    case KickedByCaptain = 'Исключён капитаном';
    case KickedByAdmin = 'Исключён администратором';
    case Blocked = 'Заблокирован';
    case TeamDisbanded = 'Команда расформирована';

    public function label(): string
    {
        return $this->value;
    }
}
