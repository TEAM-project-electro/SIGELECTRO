<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\RecuperacionClave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecuperarClaveController extends Controller
{
    public function create(): View
    {
        return view('auth.olvidada');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['usuario' => ['required', 'string', 'max:50']], ['usuario.required' => 'Escriba su usuario.']);
        $limite = 'recuperar-clave|'.$request->ip();
        if (RateLimiter::tooManyAttempts($limite, 5)) {
            throw ValidationException::withMessages(['usuario' => 'Demasiados pedidos. Espere un minuto y vuelva a intentarlo.']);
        }
        RateLimiter::hit($limite, 60);
        RecuperacionClave::solicitar(trim($datos['usuario']));

        return redirect()->route('clave.olvidada')->with('enviada', true);
    }

    public function edit(Request $request, int $id): View|RedirectResponse
    {
        return $this->vigente($request, $id) ? view('auth.restablecer') : $this->vencido();
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        if (!$this->vigente($request, $id)) {
            return $this->vencido();
        }
        $request->validate(['clave_nueva' => ['required', 'string', 'confirmed']], [
            'clave_nueva.required' => 'Escriba la nueva contraseña.',
            'clave_nueva.confirmed' => 'Las dos contraseñas no coinciden.',
        ]);
        RecuperacionClave::restablecer($id, (string) $request->query('sello'), (string) $request->input('clave_nueva'));

        return redirect()->route('login')->with('success', 'Contraseña actualizada. Ya puede ingresar.');
    }

    private function vigente(Request $request, int $id): bool
    {
        return $request->hasValidRelativeSignature() && RecuperacionClave::selloValido($id, (string) $request->query('sello'));
    }

    private function vencido(): RedirectResponse
    {
        return redirect()->route('clave.olvidada')->withErrors(['usuario' => 'El enlace venció o ya se usó. Pida uno nuevo.']);
    }
}
