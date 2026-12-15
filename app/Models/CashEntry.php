<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'amount', 'note', 'created_by', 'occurred_on'])]
class CashEntry extends Model
{
    public const TYPE_CAPITAL = 'capital';

    public const TYPE_EXPENSE = 'expense';

    public function scopeCapital(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_CAPITAL);
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_EXPENSE);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_on' => 'date',
        ];
    }
}
