<?php

namespace App\Filament\Resources\AuditEvents\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('actor_name')
                    ->label('Usuario')
                    ->searchable()
                    ->placeholder('Sistema'),
                TextColumn::make('module')
                    ->label('Módulo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucfirst($state)))
                    ->searchable(),
                TextColumn::make('action')
                    ->label('Acción')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucfirst($state)))
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Descripción')
                    ->limit(70)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Resultado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'success' ? 'Éxito' : 'Error')
                    ->color(fn (string $state): string => $state === 'success' ? 'success' : 'danger'),
                TextColumn::make('origin')
                    ->label('Origen')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
            ])
            ->filters([
                SelectFilter::make('module')
                    ->label('Módulo')
                    ->options([
                        'seguridad' => 'Seguridad',
                        'usuarios' => 'Usuarios',
                        'vecinos' => 'Vecinos',
                        'emergencias' => 'Emergencias',
                        'voluntarios' => 'Voluntarios',
                        'reuniones' => 'Reuniones',
                        'proyectos' => 'Proyectos',
                        'proyectos_externos' => 'Proyectos externos',
                        'organizaciones' => 'Organizaciones',
                        'inventario' => 'Inventario',
                        'notificaciones' => 'Notificaciones',
                        'importaciones' => 'Importaciones',
                        'operaciones_automaticas' => 'Operaciones automáticas',
                        'otros' => 'Otros',
                    ]),
                SelectFilter::make('action')
                    ->label('Acción')
                    ->options([
                        'login' => 'Inicio de sesión',
                        'logout' => 'Cierre de sesión',
                        'login_failed' => 'Inicio fallido',
                        'created' => 'Creación',
                        'updated' => 'Actualización',
                        'deleted' => 'Eliminación',
                        'downloaded' => 'Descarga',
                        'consulted' => 'Consulta',
                        'imported' => 'Importación',
                        'sync_funds' => 'Sincronización de fondos',
                    ]),
                SelectFilter::make('status')
                    ->label('Resultado')
                    ->options([
                        'success' => 'Éxito',
                        'error' => 'Error',
                    ]),
                SelectFilter::make('origin')
                    ->label('Origen')
                    ->options([
                        'web' => 'Web',
                        'android' => 'Android',
                        'system' => 'Sistema',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
