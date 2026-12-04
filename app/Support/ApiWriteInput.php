<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ApiWriteInput
{
    public static function validate(Request $request, array $allowed): void
    {
        // PHP 8.2 populates multipart fields and files for POST requests.
        if ($request->getRealMethod() !== 'POST' && str_starts_with(strtolower($request->header('Content-Type', '')), 'multipart/form-data')
            && $request->request->count() === 0 && $request->files->count() === 0) {
            throw ValidationException::withMessages(['cover' => 'Para actualizar con multipart, envía POST con _method igual a PUT o PATCH.']);
        }

        $request->query->replace([]);
        $input = $request->except('_method');
        if ($request->isMethod('PATCH') && $input === []) {
            throw ValidationException::withMessages(['request' => 'Envía al menos un campo para actualizar.']);
        }

        $errors = [];
        foreach (array_diff(array_keys($input), $allowed) as $key) {
            $errors[$key] = 'Este campo no está permitido.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
