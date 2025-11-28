<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\softDeletes;

class Movie extends Model
{
     use softDeletes;

     protected $fillable = [ 'title','genre','duration',
     'director','age_rating','poster','description','actived'];

     public function schedules(){
        return $this->hasMany(Schedule::class);
     }
}
