<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Company\SaveCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\SaveCompanyRequest;
use App\Http\Resources\V1\CompanyDetailResource;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Transporteurs clients, créés par l'administrateur plateforme.
 * Un transporteur n'est jamais supprimé : on le désactive, ce qui ferme ses ventes.
 */
class CompanyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CompanyDetailResource::collection(Company::query()->orderBy('name')->orderBy('id')->paginate(50));
    }

    public function store(SaveCompanyRequest $request, SaveCompany $saveCompany): JsonResponse
    {
        $company = $saveCompany->handle(null, $request->safe()->except('logo'), $request->file('logo'));

        return CompanyDetailResource::make($company)->response()->setStatusCode(201);
    }

    public function show(Company $company): CompanyDetailResource
    {
        return CompanyDetailResource::make($company);
    }

    public function update(SaveCompanyRequest $request, Company $company, SaveCompany $saveCompany): CompanyDetailResource
    {
        return CompanyDetailResource::make($saveCompany->handle($company, $request->safe()->except('logo'), $request->file('logo')));
    }
}
