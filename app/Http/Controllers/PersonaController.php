<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonaRequest;
use App\Models\AiPersona;
use Illuminate\Support\Facades\Auth;

class PersonaController extends Controller
{
    public function index()
    {
        $personas = Auth::user()->aiPersonas()->latest()->get();

        return view('persona.index', compact('personas'));
    }

    public function create()
    {
        return view('persona.create');
    }

    public function store(PersonaRequest $request)
    {
        $validatedData = $request->validated();

        Auth::user()->aiPersonas()->create([
            'name' => $validatedData['name'],
            'description' => $validatedData['description'] ?? null,
            'system_prompt' => $validatedData['system_prompt'],
            'default_model' => $validatedData['default_model'] ?? null,
            'temperature' => $validatedData['temperature'],
            'top_p' => $validatedData['top_p'],
            'num_ctx' => $validatedData['num_ctx'],
            'max_tokens' => $validatedData['max_tokens'] ?? null,
            'is_default' => $validatedData['is_default'] ?? false,
        ]);

        return redirect()->route('persona.index')
            ->with('success', 'Persona created successfully.');
    }

    public function edit(AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        return view('persona.edit', compact('persona'));
    }

    public function update(PersonaRequest $request, AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        $validatedData = $request->validated();

        $persona->update([
            'name' => $validatedData['name'],
            'description' => $validatedData['description'] ?? null,
            'system_prompt' => $validatedData['system_prompt'],
            'default_model' => $validatedData['default_model'] ?? null,
            'temperature' => $validatedData['temperature'],
            'top_p' => $validatedData['top_p'],
            'num_ctx' => $validatedData['num_ctx'],
            'max_tokens' => $validatedData['max_tokens'] ?? null,
            'is_default' => $validatedData['is_default'] ?? false,
        ]);

        return redirect()->route('persona.index')
            ->with('success', 'Persona updated successfully.');
    }

    public function destroy(AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        $persona->delete();

        return redirect()->route('persona.index')
            ->with('success', 'Persona deleted successfully.');
    }
}
