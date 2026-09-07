<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInsuranceRequest;
use App\Http\Requests\Admin\UpdateInsuranceRequest;
use App\Models\Insurance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class InsuranceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $insurances = Insurance::query()
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('admin.insurances.index', compact('insurances'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('admin.insurances.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreInsuranceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['status'] = $request->boolean('status');

        Insurance::query()->create($data);

        return redirect()
            ->route('admin.insurances.index')
            ->with('swal', [
                'icon' => 'success',
                'title' => 'Convenio creado',
                'text' => 'El convenio de seguro fue registrado correctamente.',
                'confirmButtonText' => 'OK',
            ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Insurance $insurance): View
    {
        return view('admin.insurances.edit', compact('insurance'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInsuranceRequest $request, Insurance $insurance): RedirectResponse
    {
        $data = $request->validated();
        $data['status'] = $request->boolean('status');

        $insurance->update($data);

        return redirect()
            ->route('admin.insurances.index')
            ->with('swal', [
                'icon' => 'success',
                'title' => 'Convenio actualizado',
                'text' => 'El convenio de seguro fue modificado correctamente.',
                'confirmButtonText' => 'OK',
            ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Insurance $insurance): RedirectResponse
    {
        $insurance->delete();

        return redirect()
            ->route('admin.insurances.index')
            ->with('swal', [
                'icon' => 'success',
                'title' => 'Convenio eliminado',
                'text' => 'El convenio de seguro fue eliminado correctamente.',
                'confirmButtonText' => 'OK',
            ]);
    }
}
