@php
    $mensaje = $exception->getMessage();
    $generico = in_array($mensaje, ["", "Forbidden", "This action is unauthorized."], true);
@endphp
@include("errors.plantilla", ["codigo" => 403, "titulo" => "No tiene acceso a esta acción", "detalle" => $generico ? "Su perfil no la permite. Si la necesita, pídala al Administrador." : $mensaje])
