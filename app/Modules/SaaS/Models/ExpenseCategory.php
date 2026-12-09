<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('expense_categories')]
#[Fillable(['school_id', 'code', 'name'])]
class ExpenseCategory extends Model
{
    use BelongsToSchool;
}
