<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('kategori')->get();
        return response()->json([
            'success' => true,
            'data' => $menus,
        ], 200);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'kategori_id' => 'required|exists:kategori,id',
                'nama_menu' => 'required|string',
                'harga' => 'required|integer',
                'stok' => 'required|integer',
                'status' => 'required|in:available,unavailable',
                'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            // Handle file upload
            $gambarPath = null;
            if ($request->hasFile('gambar')) {
                $file = $request->file('gambar');
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/menu'), $filename);
                $gambarPath = 'uploads/menu/' . $filename;
            }

            $menuData = [
                'kategori_id' => $validated['kategori_id'],
                'nama_menu' => $validated['nama_menu'],
                'harga' => $validated['harga'],
                'stok' => $validated['stok'],
                'status' => $validated['status'],
                'gambar' => $gambarPath,
            ];

            $menu = Menu::create($menuData);

            return response()->json([
                'success' => true,
                'message' => 'Menu created successfully',
                'data' => $menu->load('kategori'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Menu create error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create menu: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function show(Menu $menu)
    {
        return response()->json($menu->load('kategori'), 200);
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'kategori_id' => 'sometimes|exists:kategori,id',
            'nama_menu' => 'sometimes|string',
            'harga' => 'sometimes|integer',
            'stok' => 'sometimes|integer',
            'status' => 'sometimes|in:available,unavailable',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Handle file upload
        if ($request->hasFile('gambar')) {
            // Delete old image if exists
            if ($menu->gambar && file_exists(public_path($menu->gambar))) {
                unlink(public_path($menu->gambar));
            }

            $file = $request->file('gambar');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/menu'), $filename);
            $validated['gambar'] = 'uploads/menu/' . $filename;
        }

        $menu->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Menu updated successfully',
            'data' => $menu->load('kategori'),
        ], 200);
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return response()->json([
            'success' => true,
            'message' => 'Menu deleted successfully',
        ], 200);
    }
}
