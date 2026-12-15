<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Subida temporal de archivos (Livewire)
    |--------------------------------------------------------------------------
    |
    | El tope por archivo es 10 MB en toda la aplicacion (fotos de tickets):
    | el endpoint de subida temporal valida con estas reglas ANTES de asignar
    | el archivo a la propiedad, por eso el limite vive aca y no solo en el
    | validador del componente.
    |
    */

    'temporary_file_upload' => [
        'rules' => ['required', 'file', 'max:10240'],
    ],

];
