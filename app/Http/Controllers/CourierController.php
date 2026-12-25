<?php

namespace App\Http\Controllers;

use App\Http\Resources\CourierResource;
use App\Models\Courier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CourierController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'level' => ['sometimes', 'string', 'regex:/^[1-5](,[1-5])*$/'],
            'sort' => ['sometimes', Rule::in(['name', 'created_at'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $query = Courier::query();

        if (isset($filters['search'])) {
            $terms = preg_split('/\s+/u', trim($filters['search']), -1, PREG_SPLIT_NO_EMPTY);

            foreach ($terms ?: [] as $term) {
                $query->where('name', 'like', '%' . $term . '%');
            }
        }

        if (isset($filters['level'])) {
            $query->whereIn('level', explode(',', $filters['level']));
        }

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? ($sort === 'created_at' ? 'desc' : 'asc');

        return CourierResource::collection(
            $query->orderBy($sort, $direction)->orderBy('id')->paginate($filters['per_page'] ?? 15)->withQueryString(),
        );
    }

    public function store(Request $request): CourierResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,20}$/', Rule::unique('couriers', 'phone')],
            'email' => ['nullable', 'email', 'max:255'],
            'level' => ['required', 'integer', 'between:1,5'],
            'vehicle_type' => ['nullable', 'string', 'max:50'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return new CourierResource(Courier::create($data));
    }

    public function show(Courier $courier): CourierResource
    {
        return new CourierResource($courier);
    }

    public function update(Request $request, Courier $courier): CourierResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'regex:/^\+?[0-9]{8,20}$/', Rule::unique('couriers', 'phone')->ignore($courier)],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'level' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'vehicle_type' => ['sometimes', 'nullable', 'string', 'max:50'],
            'vehicle_plate' => ['sometimes', 'nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $courier->update($data);

        return new CourierResource($courier->refresh());
    }

    public function destroy(Courier $courier): Response
    {
        $courier->delete();

        return response()->noContent();
    }
}
