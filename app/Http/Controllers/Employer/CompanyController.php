<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\SaveCompanyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function edit(Request $request): View
    {
        return view('employer.company.edit', [
            'company' => $request->user()->companyOrCreate(),
            'companySizes' => config('livwork.company_sizes'),
        ]);
    }

    public function update(SaveCompanyRequest $request): RedirectResponse
    {
        $request->user()->companyOrCreate()->update($request->validated());

        return to_route('employer.company.edit')->with('status', __('Company profile saved.'));
    }
}
