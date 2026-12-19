<?php

namespace App\Models;

use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Ville desservie (référentiel commun).
 */
#[Fillable(['name', 'province'])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;
}
