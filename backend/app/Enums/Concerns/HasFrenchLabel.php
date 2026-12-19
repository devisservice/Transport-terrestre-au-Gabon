<?php

namespace App\Enums\Concerns;

/**
 * Expose label() au panneau Filament (contrat HasLabel), pour n'écrire chaque libellé qu'une fois.
 */
trait HasFrenchLabel
{
    public function getLabel(): string
    {
        return $this->label();
    }
}
