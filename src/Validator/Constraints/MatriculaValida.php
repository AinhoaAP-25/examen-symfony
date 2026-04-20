<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class MatriculaValida extends Constraint
{
    public string $message = 'El formato de la matrícula "{{ string }}" no es válido para el modelo europeo (sin vocales, Ñ o Q).';
}