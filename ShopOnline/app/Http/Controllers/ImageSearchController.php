<?php

namespace App\Http\Controllers;

use App\Services\ProductPresentationService;
use App\Support\ImageFingerprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ImageSearchController extends Controller
{
    public function __construct(
        private readonly ProductPresentationService $productPresentation
    ) {
    }

    /**
     * Tìm kiếm sản phẩm bằng hình ảnh thông qua so khớp đặc trưng thị giác (Color & Visual Hash).
     */
    public function search(Request $request): View
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ], [
            'image.required' => 'Vui lòng chọn một hình ảnh để tìm kiếm.',
            'image.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image.max' => 'Kích thước ảnh tối đa là 5MB.',
        ]);

        $file = $request->file('image');
        if (! extension_loaded('gd')) {
            abort(503, 'Tìm kiếm bằng ảnh tạm thời không khả dụng.');
        }

        $uploadedData = $file->get();
        $base64Image = 'data:' . $file->getMimeType() . ';base64,' . base64_encode($uploadedData);
        $queryFingerprint = ImageFingerprint::fromImage($uploadedData);
        if ($queryFingerprint === null) {
            throw ValidationException::withMessages([
                'image' => 'Không thể phân tích ảnh đã tải lên. Vui lòng chọn ảnh khác.',
            ]);
        }

        // Lấy tất cả sản phẩm đang bán
        $rawProducts = $this->productPresentation->basePublicProductQuery()->get();
        $enrichedProducts = $this->productPresentation->enrichProducts($rawProducts);

        $matchedProducts = [];

        foreach ($enrichedProducts as $product) {
            $targetFingerprint = $this->getProductFingerprint($product);
            if ($targetFingerprint === null) {
                continue;
            }

            $product->DoTuongDong = round(ImageFingerprint::similarity($queryFingerprint, $targetFingerprint));
            $matchedProducts[] = $product;
        }

        usort($matchedProducts, function ($a, $b) {
            return ($b->DoTuongDong <=> $a->DoTuongDong)
                ?: ($a->MaSanPham <=> $b->MaSanPham);
        });

        // Lấy top 8 sản phẩm phù hợp nhất
        $results = array_slice($matchedProducts, 0, 8);

        return view('products.image_search', [
            'uploadedImage' => $base64Image,
            'products' => collect($results),
            'totalCount' => count($results),
        ]);
    }

    /**
     * @return array{colors: list<int>, edges: list<int>}|null
     */
    private function getProductFingerprint(object $product): ?array
    {
        $imageId = (int) ($product->MaHinhAnhDaiDien ?? 0);
        if ($imageId > 0) {
            return Cache::remember(
                'image-search:fingerprint:v2:' . $imageId,
                now()->addDay(),
                function () use ($product, $imageId): ?array {
                    $imageData = DB::table('product_images')
                        ->where('MaHinhAnh', $imageId)
                        ->where('MaSanPham', $product->MaSanPham)
                        ->value('DuLieuAnh');

                    return is_string($imageData) && $imageData !== ''
                        ? ImageFingerprint::fromImage($imageData)
                        : null;
                }
            );
        }

        $imagePath = (string) ($product->HinhAnhDaiDien ?? '');
        if ($imagePath === '' || str_starts_with($imagePath, 'http')) {
            return null;
        }

        $localPath = public_path($imagePath);
        if (! is_file($localPath)) {
            return null;
        }

        $imageData = file_get_contents($localPath);

        return is_string($imageData)
            ? ImageFingerprint::fromImage($imageData)
            : null;
    }
}
