<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    protected $table ='imaster.visitors';
    protected $guarded = [];
    protected $primaryKey = 'id';
}

//AppService Provider
view()->share('lastUpdated', date("d-m-Y H:i:s", filemtime(base_path('routes/web.php'))));