<?php

namespace App\Filament\Resources\GoalResource\RelationManagers;

use App\Models\Goal;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GoalRelationManager extends RelationManager
{
    protected static string $relationship = 'addAmount';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('User')
                    ->required()
                    ->relationship('user', 'email', fn ($query) => $query->orderBy('id'))
                    ->reactive(),
                Forms\Components\Select::make('goal_id')
                    ->label('Goal')
                    ->required()
                    ->options(function (callable $get) {
                        $userId = $get('user_id');

                        if (!$userId) {
                            return [];
                        }

                        return Goal::where('user_id', $userId)
                            ->orderBy('id')
                            ->pluck('name', 'id');
                    })
                    ->disabled(fn (callable $get) => !$get('user_id'))
                    ->reactive(),
                Forms\Components\TextInput::make('amount')
                    ->required()
                    ->numeric(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('goal_id')
            ->columns([
                Tables\Columns\TextColumn::make('user.name'),
                Tables\Columns\TextColumn::make('goal.name'),
                Tables\Columns\TextColumn::make('amount'),
                Tables\Columns\SelectColumn::make('status')
                    ->width('100px')
                    ->options([
                        'Active' => 'Active',
                        'Inactive' => 'Inactive',
                    ])
                    ->default(fn ($record) => $record?->status ?? 'Active')
                    ->inline()
                    ->sortable()
                    ->searchable()
                    ->afterStateUpdated(function ($record, $state) {
                        Notification::make()
                            ->body("Goal add amount {$record->amount} status changed to {$state}.")
                            ->success()
                            ->send();
                    }),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->authorize(fn () => true),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->authorize(fn () => true),
                Tables\Actions\EditAction::make()
                    ->authorize(fn () => true),
                Tables\Actions\DeleteAction::make()
                    ->authorize(fn () => true),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->authorize(fn () => true),
                ]),
            ]);
    }
}
