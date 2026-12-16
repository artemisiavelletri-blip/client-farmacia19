<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\City;

class CityController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($request->boolean('checkout') && (mb_strlen($q) < 2 || mb_strlen($q) > 100)) {
            return response()->json([]);
        }
        $q = mb_strtolower($q);
        $pattern = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);

        $cities = City::whereRaw("LOWER(name) LIKE ? ESCAPE '!'", ['%' . $pattern . '%'])
            ->orderByRaw('LOWER(name) = ? DESC', [$q])
            ->orderByRaw("CASE WHEN LOWER(name) LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$pattern . '%'])
            ->orderBy('name')
            ->limit($request->boolean('checkout') ? 20 : 10)
            ->get();

        return response()->json($cities);
    }
}
