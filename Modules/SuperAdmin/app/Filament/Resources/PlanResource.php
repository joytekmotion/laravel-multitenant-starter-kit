<?php

namespace Modules\SuperAdmin\Filament\Resources;

use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Billing\Models\Plan;
use Modules\SuperAdmin\Filament\Resources\PlanResource\Pages;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|\UnitEnum|null $navigationGroup = 'Billing';

    protected static ?string $navigationLabel = 'Plans';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Section::make('Plan Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Forms\Components\TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('$')
                            ->minValue(0),

                        Forms\Components\Select::make('tier')
                            ->options([
                                0 => 'Free',
                                1 => 'Pro',
                                2 => 'Enterprise',
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true),

                        Forms\Components\Toggle::make('is_default')
                            ->helperText('New tenants will be assigned this plan'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Payment Integration')
                    ->schema([
                        Forms\Components\TextInput::make('stripe_price_id')
                            ->maxLength(255)
                            ->placeholder('price_xxx'),

                        Forms\Components\TextInput::make('paypal_plan_id')
                            ->maxLength(255)
                            ->placeholder('P-xxx'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Features')
                    ->schema([
                        Forms\Components\CheckboxList::make('featureRecords')
                            ->relationship('featureRecords', 'name')
                            ->columns(2)
                            ->searchable()
                            ->bulkToggleable(),

                        Forms\Components\Repeater::make('features')
                            ->label('Display Features (Marketing)')
                            ->simple(
                                Forms\Components\TextInput::make('feature')
                                    ->placeholder('Feature description for marketing')
                            )
                            ->defaultItems(3)
                            ->reorderable()
                            ->collapsible(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('price')
                    ->money('USD')
                    ->sortable(),

                Tables\Columns\TextColumn::make('tier')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => match ($state) {
                        0 => 'Free',
                        1 => 'Pro',
                        2 => 'Enterprise',
                        default => 'Unknown',
                    })
                    ->color(fn (int $state): string => match ($state) {
                        0 => 'gray',
                        1 => 'info',
                        2 => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('feature_records_count')
                    ->counts('featureRecords')
                    ->label('Features'),

                Tables\Columns\TextColumn::make('tenants_count')
                    ->counts('tenants')
                    ->label('Tenants'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_default')
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'edit' => Pages\EditPlan::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth('web')->check();
    }

    public static function canViewAny(): bool
    {
        return auth('web')->check();
    }

    public static function canCreate(): bool
    {
        return auth('web')->check();
    }

    public static function canEdit($record): bool
    {
        return auth('web')->check();
    }

    public static function canDelete($record): bool
    {
        return auth('web')->check();
    }
}
