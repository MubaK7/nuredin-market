<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')->orderBy('name')->get();
        $units = Unit::withCount('products')->orderBy('name')->get();

        return view('categories.index', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $category = Category::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        AuditLog::log('create', "Created category {$category->name}", $category);

        return back()->with('success', "Category '{$category->name}' created successfully.");
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,' . $category->id],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        AuditLog::log('update', "Updated category {$category->name}", $category);

        return back()->with('success', "Category '{$category->name}' updated successfully.");
    }

    public function toggleStatus(Category $category)
    {
        $category->is_active = !$category->is_active;
        $category->save();

        $statusStr = $category->is_active ? 'activated' : 'deactivated';
        AuditLog::log('status_change', "Category {$category->name} was {$statusStr}.", $category);

        return back()->with('success', "Category '{$category->name}' was {$statusStr}.");
    }

    public function storeUnit(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:units,name'],
            'symbol' => ['required', 'string', 'max:15', 'unique:units,symbol'],
            'allow_decimals' => ['nullable', 'boolean'],
        ]);

        $unit = Unit::create([
            'name' => strtolower(trim($validated['name'])),
            'symbol' => trim($validated['symbol']),
            'allow_decimals' => $request->boolean('allow_decimals'),
        ]);

        AuditLog::log('create', "Created unit {$unit->name} ({$unit->symbol})", $unit);

        return back()->with('success', "Measurement unit '{$unit->name}' added successfully.");
    }

    public function updateUnit(Request $request, Unit $unit)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:units,name,' . $unit->id],
            'symbol' => ['required', 'string', 'max:15', 'unique:units,symbol,' . $unit->id],
            'allow_decimals' => ['nullable', 'boolean'],
        ]);

        $unit->update([
            'name' => strtolower(trim($validated['name'])),
            'symbol' => trim($validated['symbol']),
            'allow_decimals' => $request->boolean('allow_decimals'),
        ]);

        AuditLog::log('update', "Updated unit {$unit->name} ({$unit->symbol})", $unit);

        return back()->with('success', "Measurement unit '{$unit->name}' updated successfully.");
    }
}
