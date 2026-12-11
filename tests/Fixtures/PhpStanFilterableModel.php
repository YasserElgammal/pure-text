<?php

namespace YasserElgammal\PureText\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use YasserElgammal\PureText\Traits\PureTextFilterable;

class PhpStanFilterableModel extends Model
{
    use PureTextFilterable;

    /** @var array<int, string> */
    protected array $filterable = ['content'];
}
