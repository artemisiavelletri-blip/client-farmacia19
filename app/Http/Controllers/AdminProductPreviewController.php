<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminProductPreviewController extends Controller
{
    public function show(Request $request, int $id)
    {
        $user = $request->user();
        abort_unless($user && DB::table('users')->where('id', $user->id)
            ->where('role', 'admin')->whereNull('deleted_at')->exists(), 403);

        $product = DB::table('products')->where('id', $id)->first();
        abort_unless($product, 404);
        $brand = DB::table('brands')->where('id', $product->brand_id)->value('name');
        $category = DB::table('category')->where('id', $product->category_id)->value('name');
        $subcategory = DB::table('subcategory')->where('id', $product->subcategory_id)->value('name');
        $description = html_entity_decode(strip_tags(preg_replace(
            '~</(?:p|div|li|h[1-6]|tr)>|<br\s*/?>~i', "\n", (string) $product->description
        )), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $code = $product->minsan ?: $product->ean;
        $publicUrl = $code && !$product->hidden ? 'https://farmacia19.it/shop-single/'.rawurlencode((string) $code) : null;
        return response()->view('products.internal-preview', compact('product','brand','category','subcategory','description','publicUrl'))
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
