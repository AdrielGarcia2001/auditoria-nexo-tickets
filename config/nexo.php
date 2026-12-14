<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Provincias operativas
    |--------------------------------------------------------------------------
    |
    | Unica fuente de verdad del alcance territorial del Supervisor.
    | Hoy solo Formosa (A36) esta operativa: los supervisores ven y
    | gestionan unicamente tickets de estas provincias (ver
    | User::provinciasAutorizadas(), Ticket::scopePorRol() y
    | TicketPolicy). Para sumar una provincia basta agregarla aca;
    | ninguna consulta lleva el codigo repetido.
    |
    */
    'provincias_operativas' => ['A36'],
];
