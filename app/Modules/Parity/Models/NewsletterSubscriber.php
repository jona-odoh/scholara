<?php

namespace App\Modules\Parity\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('newsletter_subscribers')]
#[Fillable(['school_id', 'email', 'status'])]
class NewsletterSubscriber extends Model
{
    use BelongsToSchool;
}
