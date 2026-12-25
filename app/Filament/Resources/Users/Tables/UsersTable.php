<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->label('Usuário')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('celular')
                    ->label('Celular')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('unidade.nome')
                    ->label('Unidade')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                TextColumn::make('setor.nome')
                    ->label('Setor')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                TextColumn::make('unidadesVisualizaveis.nome')
                    ->label('Unidades visíveis')
                    ->badge()
                    ->color('info')
                    ->separator(', ')
                    ->placeholder('—'),
                TextColumn::make('roles.name')
                    ->label('Papéis')
                    ->badge()
                    ->separator(', '),
                TextColumn::make('acessos')
                    ->label('Acessos permitidos')
                    ->badge()
                    ->separator(', ')
                    ->getStateUsing(fn (User $record): array => array_values(
                        collect($record->acessosPermitidos())->pluck('label')->all(),
                    ))
                    ->limitList(3)
                    ->placeholder('Padrão do papel'),
                TextColumn::make('area.nome')
                    ->label('Área')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                TextColumn::make('areasSupervisionadas.nome')
                    ->label('Áreas supervisionadas')
                    ->badge()
                    ->color('warning')
                    ->separator(', ')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
