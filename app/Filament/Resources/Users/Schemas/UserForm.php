<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),
                TextInput::make('username')
                    ->label('Nome de usuário')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->autocomplete('username'),
                TextInput::make('email')
                    ->label('E-mail')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Senha')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit'
                        ? 'Deixe em branco para manter a senha atual.'
                        : null),
                Select::make('roles')
                    ->label('Papéis')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->required(),
                Select::make('area_id')
                    ->label('Área do técnico')
                    ->relationship('area', 'nome')
                    ->searchable()
                    ->preload()
                    ->placeholder('Não se aplica')
                    ->helperText('Obrigatório para o papel técnico. O técnico só poderá atender chamados da área selecionada.'),
                DateTimePicker::make('email_verified_at')
                    ->label('E-mail verificado em'),
            ]);
    }
}
