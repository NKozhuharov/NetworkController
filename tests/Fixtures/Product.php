<?php

namespace Nevestul4o\NetworkController\Tests\Fixtures;

use Nevestul4o\NetworkController\Models\BaseModel;

class Product extends BaseModel
{
    public $timestamps = false;

    protected $fillable = ['name', 'code'];
    protected array $orderAble = ['name'];
    protected array $filterAble = ['name'];
    protected array $queryAble = ['name', 'code' => '*%'];
}
