<?php

namespace App\Domain\Admin\Read;

final class TripStatusLabels
{
    public const FINISHED = ['trip_complete', 'document_uploaded'];

    public const VALUES = [
        'scheduled' => 'Programado',
        'on_my_way' => 'En camino',
        'on_location' => 'En el lugar',
        'passenger_on_board' => 'Con pasajero',
        'trip_complete' => 'Finalizado',
        'document_uploaded' => 'Documento cargado',
    ];

    public static function label(string $status): string
    {
        return self::VALUES[$status] ?? 'Estado desconocido';
    }
}
