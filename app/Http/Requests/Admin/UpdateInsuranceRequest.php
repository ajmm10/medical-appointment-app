<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInsuranceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('insurances', 'code')->ignore($this->route('insurance')),
            ],
            'discount_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del seguro es obligatorio.',
            'name.string' => 'El nombre del seguro debe ser una cadena de texto.',
            'name.max' => 'El nombre del seguro no debe exceder los 255 caracteres.',
            'code.required' => 'El código del convenio es obligatorio.',
            'code.string' => 'El código del convenio debe ser una cadena de texto.',
            'code.max' => 'El código del convenio no debe exceder los 50 caracteres.',
            'code.unique' => 'Este código de convenio ya se encuentra registrado.',
            'discount_rate.required' => 'El porcentaje de descuento es obligatorio.',
            'discount_rate.numeric' => 'El porcentaje de descuento debe ser un valor numérico.',
            'discount_rate.min' => 'El porcentaje de descuento no puede ser menor a 0.',
            'discount_rate.max' => 'El porcentaje de descuento no puede ser mayor a 100.',
            'description.string' => 'La descripción debe ser una cadena de texto.',
            'status.boolean' => 'El estado seleccionado no es válido.',
        ];
    }
}
