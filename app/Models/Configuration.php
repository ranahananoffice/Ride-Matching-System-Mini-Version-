<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    use HasFactory;
    
    /**
     * The name of the "created at" column.
     *
     * @var string|null
     */
    const CREATED_AT = 'createdAt';

    /**
     * The name of the "updated at" column.
     *
     * @var string|null
     */
    const UPDATED_AT = 'updatedAt'; 

    /**
     * The date format of the "createdAt" and "updatedAt" and  'deletedAt' column.
     *
     * @var string|null
     */
    protected $fillable = [
        'name',
        'value',
        'type',
        'comment',
        'configName',
        'serverType'
    ];

    public function getDateFormat()
    {
        return 'U';
    }
}
