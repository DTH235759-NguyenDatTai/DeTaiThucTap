<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Support\ApiResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController
{
    // Kiểm tra trạng thái dịch vụ và kết nối cơ sở dữ liệu.
    public function index()
    {
        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            return ApiResponse::error('Database connection failed', 503);
        }

        return ApiResponse::success(['status' => 'ok', 'database' => 'connected', 'timestamp' => now()->toISOString()], 'Service is healthy');
    }
}
