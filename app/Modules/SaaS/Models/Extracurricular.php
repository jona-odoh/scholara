<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('extracurriculars')]
#[Fillable(['school_id', 'name', 'category', 'coordinator_id'])]
class Extracurricular extends Model
{
    use BelongsToSchool;
}
