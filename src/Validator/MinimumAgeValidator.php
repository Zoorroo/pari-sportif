<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class MinimumAgeValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof MinimumAge) {
            throw new UnexpectedTypeException($constraint, MinimumAge::class);
        }

        if (null === $value) {
            return;
        }

        if (!$value instanceof \DateTimeInterface) {
            throw new UnexpectedValueException($value, \DateTimeInterface::class);
        }

        $today = new \DateTimeImmutable('today');
        $minimumBirthDate = $today->modify(sprintf('-%d years', $constraint->minAge));

        if ($value > $minimumBirthDate) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ minAge }}', (string) $constraint->minAge)
                ->addViolation();
        }
    }
}
