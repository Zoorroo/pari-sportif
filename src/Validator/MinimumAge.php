<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class MinimumAge extends Constraint
{
    public string $message = 'Vous devez avoir au moins {{ minAge }} ans pour vous inscrire. L\'inscription est réservée aux majeurs.';
    public int $minAge = 18;

    public function validatedBy(): string
    {
        return MinimumAgeValidator::class;
    }
}
