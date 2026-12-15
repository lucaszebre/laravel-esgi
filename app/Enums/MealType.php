<?php

namespace App\Enums;

enum MealType: string
{
    case Breakfast = 'breakfast';
    case Lunch = 'lunch';
    case Dinner = 'dinner';

    public function label(): string
    {
        return __(ucfirst($this->value)); // "Breakfast", ... in lang/*.json
    }
}
