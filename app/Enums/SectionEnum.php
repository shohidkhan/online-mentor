<?php

namespace App\Enums;

enum SectionEnum: string
{
    case BANNER = 'banner';
    case HOME_HOW_WORKS = 'home_how_works';
    case HOME_WHY  = 'home_why';

    case BECOME_TUTOR_HOW_WORKS = 'become_tutor_how_works';
    case HOW_LESSON_WORKS = 'how_lesson_works';
    case HOW_LESSON_WORK = 'how_lesson_work';
    case HOME_BECOME_TEACHER = 'home_become_teacher';
    case HOME_TUTOR_FROM_WORLD   = 'home_tutor_from_world';
    case HOME_SUBJECT = 'home_subject';
    case TUTOR_EARN_MONEY = 'tutor_earn_money';
    case TEACH_WITH_SYNTAX_MASTER = 'teach_with_syntax_master';
    case TEACH_WITH_SYNTAX_MASTERS = 'teach_with_syntax_masters';
    // case BECOME_TUTOR_WHY  = 'become_tutor_why';
}
