<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProductPresentationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductPresentationService $productPresentation
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'q' => ['sometimes', 'string', 'max:200'],
            'sort' => ['sometimes', 'in:newest,price_asc,price_desc'],
        ]);

        $query = $this->productPresentation->basePublicProductQuery();
        $keyword = trim((string) ($filters['q'] ?? ''));

        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $query->where('products.TenSanPham', 'like', '%' . $escaped . '%');
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('products.Gia')->orderByDesc('products.MaSanPham'),
            'price_desc' => $query->orderByDesc('products.Gia')->orderByDesc('products.MaSanPham'),
            default => $query->orderByDesc('products.NgayDang')->orderByDesc('products.MaSanPham'),
        };

        $products = $query->paginate((int) ($filters['per_page'] ?? 12));
        $products->setCollection(
            $this->productPresentation->enrichProducts($products->getCollection())
        );

        $data = $products->getCollection()->map(fn (object $product): array => [
            'id' => (int) $product->MaSanPham,
            'name' => (string) $product->TenSanPham,
            'slug' => (string) $product->DuongDan,
            'description' => $product->MoTa,
            'price' => (string) $product->Gia,
            'sale_price' => number_format((float) $product->GiaSauGiam, 2, '.', ''),
            'on_sale' => (bool) $product->CoGiamGia,
            'discount_percent' => (int) $product->PhanTramGiam,
            'image_url' => $product->MaHinhAnhDaiDien === null
                ? null
                : route('product-images.show', $product->MaHinhAnhDaiDien),
            'image_alt' => (string) $product->MoTaHinhAnh,
            'product_url' => route('products.show', $product->DuongDan),
            'category' => [
                'name' => (string) $product->TenDanhMuc,
                'slug' => (string) $product->DuongDanDanhMuc,
            ],
            'featured' => (bool) $product->NoiBat,
            'published_at' => $product->NgayDang === null
                ? null
                : Carbon::parse($product->NgayDang)->toIso8601String(),
        ])->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }
}
