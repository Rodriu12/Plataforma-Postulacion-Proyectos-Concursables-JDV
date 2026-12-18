<?php

namespace App\Filament\Resources\AuditEvents\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AuditEventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')
                    ->label('Fecha y hora')
                    ->dateTime('d/m/Y H:i:s'),
                TextEntry::make('actor_name')
                    ->label('Usuario')
                    ->placeholder('Sistema'),
                TextEntry::make('actor_role')
                    ->label('Rol')
                    ->placeholder('Sistema'),
                TextEntry::make('organization_id')
                    ->label('Organización')
                    ->placeholder('Sin organización'),
                TextEntry::make('module')
                    ->label('Módulo')
                    ->badge(),
                TextEntry::make('action')
                    ->label('Acción')
                    ->badge(),
                TextEntry::make('status')
                    ->label('Resultado')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'success' ? 'success' : 'danger'),
                TextEntry::make('origin')
                    ->label('Origen')
                    ->badge(),
                TextEntry::make('description')
                    ->label('Descripción')
                    ->columnSpanFull(),
                TextEntry::make('reason')
                    ->label('Motivo')
                    ->placeholder('Sin motivo registrado')
                    ->columnSpanFull(),
                TextEntry::make('subject_type')
                    ->label('Tipo de registro')
                    ->placeholder('Sin registro asociado'),
                TextEntry::make('subject_id')
                    ->label('ID del registro')
                    ->placeholder('Sin registro asociado'),
                TextEntry::make('ip_address')
                    ->label('Dirección IP')
                    ->placeholder('No disponible'),
                TextEntry::make('request_id')
                    ->label('ID de solicitud')
                    ->placeholder('No disponible'),
                TextEntry::make('user_agent')
                    ->label('Navegador o dispositivo')
                    ->placeholder('No disponible')
                    ->columnSpanFull(),
                KeyValueEntry::make('old_values')
                    ->label('Valores anteriores')
                    ->placeholder('Sin valores anteriores')
                    ->columnSpanFull(),
                KeyValueEntry::make('new_values')
                    ->label('Valores nuevos')
                    ->placeholder('Sin valores nuevos')
                    ->columnSpanFull(),
            ]);
    }
}
