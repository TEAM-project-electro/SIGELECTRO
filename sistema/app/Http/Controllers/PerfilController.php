<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscrituraAuditada;
use App\Models\BitacoraCambio;
use App\Models\Proyecto;
use App\Models\Responsable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Cuenta propia: consulta del perfil y edición del nombre y el área. El usuario y el perfil los cambia el Administrador. */
class PerfilController extends Controller
{
    use EscrituraAuditada;

    public function show(): View
    {
        $id = Auth::id();

        return view('perfil.show', [
            'usuario' => Responsable::findOrFail($id),
            'proyectos' => Proyecto::where('id_responsable', $id)->orderBy('codigo_pgd')->get(),
            'cambios' => BitacoraCambio::where('id_responsable', $id)->orderByDesc('id_cambio')->limit(6)->get(),
        ]);
    }

    public function edit(): View
    {
        return view('perfil.cuenta', ['usuario' => Responsable::findOrFail(Auth::id())]);
    }

    public function update(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'area' => ['required', 'string', 'max:80'],
        ]);
        $id = Auth::id();

        // El identificador sale de la sesión: nadie puede editar otra cuenta por esta vía.
        return $this->escribir($request, fn ($db) => $db->table('responsable')->where('id_responsable', $id)->update($datos),
            'Actualización de datos de la cuenta propia', [], 'Sus datos se actualizaron correctamente.');
    }
}
