<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Swagger page and OpenAPI file for integrators. Only a signed-in CRM administrator can open them;
 * the administrator downloads the file and passes it on to the 1C developer.
 */
class ApiDocsController extends Controller
{
    public function show(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return view('api-docs', ['specUrl' => route('crm.settings.api-docs.spec')]);
    }

    public function spec(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return response()->file(resource_path('api/openapi.yaml'), [
            'Content-Type' => 'application/yaml; charset=utf-8',
            'Content-Disposition' => 'inline; filename="the-non-openapi.yaml"',
        ]);
    }
}
