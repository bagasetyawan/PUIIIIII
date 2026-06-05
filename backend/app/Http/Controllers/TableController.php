<?php

namespace App\Http\Controllers;

use App\Models\RestaurantTable;
use Illuminate\Http\Request;

class TableController extends Controller
{
    /**
     * Get all tables
     */
    public function index()
    {
        $tables = RestaurantTable::orderBy('table_number')->get();
        return response()->json([
            'success' => true,
            'data'    => $tables,
        ]);
    }

    /**
     * Create a new table
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'required|integer|min:1|max:99|unique:restaurant_tables,table_number',
            'table_name'   => 'nullable|string|max:50',
            'capacity'     => 'nullable|integer|min:1|max:20',
            'qr_url'       => 'nullable|string',
        ]);

        $table = RestaurantTable::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Meja berhasil ditambahkan',
            'data'    => $table,
        ], 201);
    }

    /**
     * Update a table
     */
    public function update(Request $request, RestaurantTable $table)
    {
        $validated = $request->validate([
            'table_number' => 'sometimes|integer|min:1|max:99|unique:restaurant_tables,table_number,' . $table->id,
            'table_name'   => 'nullable|string|max:50',
            'capacity'     => 'nullable|integer|min:1|max:20',
            'status'       => 'sometimes|in:available,occupied,reserved',
            'qr_url'       => 'nullable|string',
        ]);

        $table->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Meja berhasil diupdate',
            'data'    => $table,
        ]);
    }

    /**
     * Delete a table
     */
    public function destroy(RestaurantTable $table)
    {
        $table->delete();

        return response()->json([
            'success' => true,
            'message' => 'Meja berhasil dihapus',
        ]);
    }
}
