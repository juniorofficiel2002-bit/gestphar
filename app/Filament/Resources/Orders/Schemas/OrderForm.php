<?php
namespace App\Filament\Resources\Orders\Schemas;
use App\Models\User;
use App\Services\LicensePricing;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')->label('Client')->required()->searchable()
                ->getSearchResultsUsing(fn (string $search): array => User::query()->where('is_admin', false)->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))->limit(50)->get()->mapWithKeys(fn ($u) => [$u->id => $u->name.' - '.$u->email])->all())
                ->getOptionLabelUsing(fn ($value): ?string => User::query()->where('is_admin', false)->find($value)?->email),
            Select::make('license_plan')->label('Formule')->required()->options(fn () => collect(LicensePricing::plans())->map(fn ($p, $k) => $k.' / '.$p['days'].' j / '.$p['USD'].' USD / '.$p['CDF'].' CDF')->all()),
            Select::make('currency')->label('Devise')->options(['USD'=>'USD','CDF'=>'CDF'])->required(),
            TextInput::make('phone')->label('Telephone')->tel()->required()->maxLength(20),
        ]);
    }
}
