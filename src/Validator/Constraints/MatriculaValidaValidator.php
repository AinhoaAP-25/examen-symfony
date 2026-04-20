<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class MatriculaValidaValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint)
    {
        if (null === $value || '' === $value) return;

        // Tu regex estricta que ya teníamos
        $regex = '/^[0-9]{4}[BCDFGHJKLNPQRSTVWXYZ]{3}$/i';

        if (!preg_match($regex, $value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ string }}', $value)
                ->addViolation();
            return;
        }

        $m = strtoupper($value);
        if (str_contains($m, 'CH') || str_contains($m, 'LL')) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ string }}', $value)
                ->addViolation();
        }
    }
}