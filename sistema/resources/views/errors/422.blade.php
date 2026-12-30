@include("errors.plantilla", ["codigo" => 422, "titulo" => "No se pudo guardar", "detalle" => $exception->getMessage() ?: "Revise los datos e inténtelo de nuevo."])
