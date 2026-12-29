<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Models\Order;
use App\Models\Review;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class ReviewForm
{
    // ============================================
    // TRADUCTIONS
    // ============================================

    private static function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // LIBELLE DE LA COMMANDE
    // ============================================

    private static function orderLabel(
        Order $order
    ): string {

        $name = $order->user?->name
            ?? self::tr(
                'Client inconnu',
                'Unknown customer'
            );

        return implode(' — ', [

            $name,

            $order->email,

            $order->reference,

        ]);
    }

    // ============================================
    // RECHERCHE DES COMMANDES
    // ============================================

    private static function searchOrders(
        string $search
    ): array {

        $search = trim($search);

        if ($search === '') {
            return [];
        }

        return Order::query()

            ->eligibleForReview()

            ->with('user')

            ->where(function (
                Builder $query
            ) use ($search): void {

                $value = '%' . $search . '%';

                $query

                    ->where('orders.email', 'like', $value)

                    ->orWhere('orders.phone', 'like', $value)

                    ->orWhereHas(
                        'user',
                        function (
                            Builder $userQuery
                        ) use ($value): void {

                            $userQuery

                                ->where('name', 'like', $value)

                                ->orWhere('email', 'like', $value)

                                ->orWhere('phone', 'like', $value);
                        }
                    );
            })

            ->latest('orders.id')

            ->limit(50)

            ->get()

            ->mapWithKeys(
                fn (Order $order): array => [

                    $order->getKey() =>
                        self::orderLabel($order),

                ]
            )

            ->all();
    }

    // ============================================
    // FORMULAIRE
    // ============================================

    public static function configure(
        Schema $schema
    ): Schema {

        return $schema->components([

            // ====================================
            // COMMANDE
            // ====================================

            Select::make('order_id')

                ->label(self::tr(
                    'Commande',
                    'Order'
                ))

                ->placeholder(self::tr(
                    'Rechercher un client',
                    'Search for a customer'
                ))

                ->helperText(self::tr(

                    'Recherchez par nom, adresse e-mail ou numéro de téléphone. Seules les commandes payées disposant d’une licence sont admissibles.',

                    'Search by name, email address or phone number. Only paid orders with an issued license are eligible.'

                ))

                ->searchable()

                ->native(false)

                ->live()

                ->required()

                ->disabledOn('edit')

                ->getSearchResultsUsing(
                    fn (string $search): array =>
                        self::searchOrders($search)
                )

                ->getOptionLabelUsing(
                    function ($value): ?string {

                        $order = Order::query()

                            ->with('user')

                            ->find($value);

                        return $order
                            ? self::orderLabel($order)
                            : null;
                    }
                )

                ->noSearchResultsMessage(self::tr(

                    'Aucune commande admissible trouvée.',

                    'No eligible order found.'

                ))

                ->rules([

                    'integer',

                    'exists:orders,id',

                ]),

            // ====================================
            // CLIENT AUTOMATIQUE
            // ====================================

            TextInput::make('customer_name')

                ->label(self::tr(
                    'Client associé',
                    'Associated customer'
                ))

                ->disabled()

                ->dehydrated(false)

                ->formatStateUsing(
                    function (Get $get): ?string {

                        $orderId = $get('order_id');

                        if (!$orderId) {
                            return null;
                        }

                        return Order::with('user')

                            ->find($orderId)

                            ?->user

                            ?->name;
                    }
                )

                ->helperText(self::tr(

                    'Le client est automatiquement déterminé par la commande.',

                    'The customer is automatically determined by the order.'

                )),

            // ====================================
            // NOTE
            // ====================================

            Select::make('rating')

                ->label(self::tr(
                    'Note',
                    'Rating'
                ))

                ->options([

                    1 => '★☆☆☆☆ — 1/5',

                    2 => '★★☆☆☆ — 2/5',

                    3 => '★★★☆☆ — 3/5',

                    4 => '★★★★☆ — 4/5',

                    5 => '★★★★★ — 5/5',

                ])

                ->required()

                ->native(false)

                ->rules([

                    'integer',

                    'between:1,5',

                ]),

            // ====================================
            // STATUT
            // ====================================

            Select::make('status')

                ->label(self::tr(
                    'Statut',
                    'Status'
                ))

                ->options(
                    Review::statusOptions()
                )

                ->default(
                    Review::STATUS_PENDING
                )

                ->required()

                ->native(false)

                ->rules([

                    Rule::in(
                        Review::STATUSES
                    ),

                ]),

            // ====================================
            // COMMENTAIRE
            // ====================================

            Textarea::make('comment')

                ->label(self::tr(
                    'Commentaire',
                    'Comment'
                ))

                ->rows(5)

                ->nullable()

                ->rules([
                    'string',
                ])

                ->columnSpanFull(),

        ]);
    }
}