<?php

namespace App\Http\Requests;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('property')
            ? $this->user()->can('update', $this->route('property'))
            : $this->user()->can('create', Property::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'price_basis' => $this->input('property_type') === 'Tanah'
                ? $this->input('price_basis', 'total')
                : 'total',
        ]);
        if ($this->input('property_type') === 'Tanah') {
            $this->merge([
                'bedrooms' => 0,
                'bathrooms' => 0,
                'building_area' => 0,
                'floors' => 0,
                'electricity' => 0,
                'garage' => 0,
                'carport' => 0,
                'furnishing' => 'Unfurnished',
            ]);
        }
        foreach (['bedrooms', 'bathrooms'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => preg_replace('/\s+/', '', $this->input($field))]);
            }
        }
        if ($this->input('certificate') === 'SHMSRS') {
            $this->merge(['certificate' => 'SHMRS']);
        }
        // Accept Indonesian thousands separators, keeping the database value numeric.
        $price = $this->input('price');
        if (is_string($price) && preg_match('/^\d{1,3}(\.\d{3})+$/', $price)) {
            $this->merge(['price' => str_replace('.', '', $price)]);
        }
    }

    public function rules(): array
    {
        // A confirmed retry may refer to photo IDs already removed by the first request.
        // Return the stored result instead of validating and applying the mutation twice.
        $token = $this->input('submission_id');
        if (is_string($token) && Str::isUuid($token)) {
            $receipts = DB::table('listing_submissions')
                ->where('token', $token)
                ->where('user_id', $this->user()->id);
            if ($this->route('property')) {
                $receipts->where('property_id', $this->route('property')->id);
            }
            if ($receipts->exists()) {
                return ['submission_id' => ['required', 'uuid']];
            }
        }

        return [
            'submission_id' => ['nullable', 'uuid'],
            'agent_id' => [
                Rule::requiredIf($this->user()->role === 'admin' && ! $this->route('property')),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'agent'),
            ],
            'market_category' => ['required', Rule::in(Property::CATEGORYPROPERTY)],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:15000'],
            'transaction_type' => ['required', Rule::in(['sell', 'rent'])],
            'property_type' => ['required', Rule::in(Property::TYPES)],
            'price' => ['required', 'numeric', 'min:1', 'max:99999999999999'],
            'price_basis' => ['required', Rule::in(['total', 'per_m2'])],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'regex:/^[0-9]{5}$/'],
            'bedrooms' => [
                'required_unless:property_type,Tanah',
                'nullable',
                'regex:/\A[0-9]{1,3}(?:\+[0-9]{1,3})?\z/',
            ],
            'bathrooms' => [
                'required_unless:property_type,Tanah',
                'nullable',
                'regex:/\A[0-9]{1,3}(?:\+[0-9]{1,3})?\z/',
            ],
            'land_area' => [
                'required',
                'numeric',
                $this->input('price_basis') === 'per_m2' ? 'gt:0' : 'min:0',
                'max:99999999',
            ],
            'building_area' => [
                'required_unless:property_type,Tanah',
                'nullable',
                'numeric',
                'min:0',
                'max:99999999',
            ],
            'floors' => [
                'required_unless:property_type,Tanah',
                'nullable',
                'integer',
                'min:0',
                'max:200',
            ],
            'electricity' => [
                'required_unless:property_type,Tanah',
                'nullable',
                'integer',
                'min:0',
                'max:10000000',
            ],
            'garage' => [
                'required_unless:property_type,Tanah',
                'nullable',
                'integer',
                'min:0',
                'max:1000',
            ],
            'carport' => [
                'required_unless:property_type,Tanah',
                'nullable',
                'integer',
                'min:0',
                'max:1000',
            ],
            'certificate' => ['required', Rule::in(Property::CERTIFICATES)],
            'furnishing' => [
                'required_unless:property_type,Tanah',
                'nullable',
                Rule::in(Property::FURNISHINGS),
            ],
            'status' => [
                'required',
                Rule::in(array_keys(Property::STATUSES)),
                function ($a, $v, $fail) {
                    if (
                        ($v === 'sold' && $this->transaction_type !== 'sell') ||
                        ($v === 'rented' && $this->transaction_type !== 'rent')
                    ) {
                        $fail('Status harus sesuai dengan jenis transaksi.');
                    }
                },
            ],
            'recommendation_category' => ['nullable', Rule::in(Property::RECOMMENDATIONS)],
            'land_dimensions' => ['nullable', 'string', 'max:100'],
            'facing' => ['required_unless:property_type,Apartemen', 'nullable', Rule::in(Property::FACINGS)],
            'surroundings' => ['nullable', Rule::in(Property::SURROUNDINGS)],
            'is_featured' => ['sometimes', 'boolean'],
            'facilities' => ['array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
            'photo_order' => ['sometimes', 'array', 'max:'.config('property_images.max_photos')],
            'photo_order.*' => ['string', 'regex:/^(existing|new):[0-9]+$/', 'distinct'],
            'images' => ['array', 'max:'.config('property_images.max_photos')],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_index' => [
                'nullable',
                'integer',
                'min:0',
                'max:'.(config('property_images.max_photos') - 1),
            ],
            'cover_image_id' => [
                'nullable',
                'integer',
                Rule::exists('property_images', 'id')->where(
                    'property_id',
                    $this->route('property')?->id ?? 0,
                ),
            ],
            'remove_images' => ['array'],
            'remove_images.*' => [
                'integer',
                Rule::exists('property_images', 'id')->where(
                    'property_id',
                    $this->route('property')?->id ?? 0,
                ),
            ],
        ];
    }
}
