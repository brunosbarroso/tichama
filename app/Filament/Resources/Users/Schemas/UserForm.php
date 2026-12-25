<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Setor;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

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
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->nullable()
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                    ->helperText('Opcional.'),
                TextInput::make('celular')
                    ->label('Celular')
                    ->tel()
                    ->mask(RawJs::make("\$input.length > 10 ? '99999999999' : '9999999999'"))
                    ->maxLength(11)
                    ->rule('regex:/^\d{10,11}$/')
                    ->nullable()
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                    ->placeholder('9999999999')
                    ->helperText('Somente números, com DDD (10 ou 11 dígitos).'),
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
                CheckboxList::make('acessos')
                    ->label('Acessos permitidos')
                    ->options(fn (): array => self::opcoesDeAcesso())
                    ->columns(2)
                    ->columnSpanFull()
                    ->afterStateHydrated(function (CheckboxList $component, ?User $record): void {
                        if ($record instanceof User && $record->acessos === null) {
                            $component->state(array_keys($record->acessosPermitidos()));
                        }
                    })
                    ->dehydrateStateUsing(function (mixed $state): ?array {
                        if (! is_array($state)) {
                            return null;
                        }

                        $acessos = array_values(array_filter(
                            $state,
                            fn (mixed $item): bool => is_string($item) && $item !== '',
                        ));

                        return $acessos === [] ? null : $acessos;
                    })
                    ->helperText('Define exatamente o que o usuário pode abrir. Sem seleção, vale o padrão dos papéis. Com apenas um módulo, o login entra direto nele e o seletor não aparece.'),
                Select::make('area_id')
                    ->label('Área do técnico')
                    ->relationship('area', 'nome')
                    ->searchable()
                    ->preload()
                    ->placeholder('Não se aplica')
                    ->helperText('Obrigatório para o papel técnico. O técnico só poderá atender chamados da área selecionada.'),
                Select::make('areasSupervisionadas')
                    ->label('Áreas supervisionadas')
                    ->relationship('areasSupervisionadas', 'nome')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull()
                    ->placeholder('Nenhuma área atribuída')
                    ->helperText('Para o papel "supervisor", define uma ou mais áreas cujos chamados ele pode visualizar e nos quais pode registrar interações. Sem área selecionada, ele não enxerga nem interage com chamados.'),
                Select::make('unidade_id')
                    ->label('Unidade')
                    ->relationship('unidade', 'nome')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->placeholder('Não se aplica')
                    ->helperText('Unidade padrão do usuário, usada na abertura de chamados.')
                    ->afterStateUpdated(fn (Set $set) => $set('setor_id', null)),
                Select::make('setor_id')
                    ->label('Setor')
                    ->options(fn (Get $get): array => Setor::query()
                        ->when(
                            filled($get('unidade_id')),
                            fn ($query) => $query->where('unidade_id', $get('unidade_id')),
                        )
                        ->orderBy('nome')
                        ->pluck('nome', 'id')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->disabled(fn (Get $get): bool => blank($get('unidade_id')))
                    ->placeholder(fn (Get $get): string => blank($get('unidade_id'))
                        ? 'Selecione a unidade primeiro'
                        : 'Selecione o setor')
                    ->helperText('Os setores são filtrados pela unidade selecionada.'),
                Select::make('unidadesVisualizaveis')
                    ->label('Unidades que pode visualizar')
                    ->relationship('unidadesVisualizaveis', 'nome')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull()
                    ->placeholder('Somente a unidade do cadastro')
                    ->helperText('Para o papel "usuario", limita os chamados que ele pode visualizar a estas unidades. Sem seleção, ele vê apenas a própria unidade. Admins e técnicos visualizam todas as unidades.'),
                DateTimePicker::make('email_verified_at')
                    ->label('E-mail verificado em'),
            ]);
    }

    /**
     * Opções do campo de acessos, na ordem do catálogo.
     *
     * @return array<string, string>
     */
    private static function opcoesDeAcesso(): array
    {
        $opcoes = [];

        foreach (config('acessos', []) as $grupo) {
            foreach ($grupo['itens'] ?? [] as $chave => $item) {
                $opcoes[$chave] = $item['label'] ?? $chave;
            }
        }

        return $opcoes;
    }
}
