<?php

namespace Modules\SuperAdmin\Filament\Resources;

use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Billing\Models\Feature;
use Modules\SuperAdmin\Filament\Resources\FeatureResource\Pages;

class FeatureResource extends Resource
{
    protected static ?string $model = Feature::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static string|\UnitEnum|null $navigationGroup = 'Billing';

    protected static ?string $navigationLabel = 'Features';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Section::make('Feature Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('Used in code to check feature access'),

                        Forms\Components\Textarea::make('description')
                            ->maxLength(500)
                            ->rows(3),

                        Forms\Components\Select::make('category')
                            ->options([
                                'core' => 'Core',
                                'reporting' => 'Reporting',
                                'support' => 'Support',
                                'integrations' => 'Integrations',
                                'security' => 'Security',
                                'customization' => 'Customization',
                            ])
                            ->searchable(),

                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Plans with this Feature')
                    ->schema([
                        Forms\Components\CheckboxList::make('plans')
                            ->relationship('plans', 'name')
                            ->columns(3),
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
                    ->copyable()
                    ->fontFamily('mono'),

                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('plans_count')
                    ->counts('plans')
                    ->label('Plans'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'core' => 'Core',
                        'reporting' => 'Reporting',
                        'support' => 'Support',
                        'integrations' => 'Integrations',
                        'security' => 'Security',
                        'customization' => 'Customization',
                    ]),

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
            'index' => Pages\ListFeatures::route('/'),
            'create' => Pages\CreateFeature::route('/create'),
            'edit' => Pages\EditFeature::route('/{record}/edit'),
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
