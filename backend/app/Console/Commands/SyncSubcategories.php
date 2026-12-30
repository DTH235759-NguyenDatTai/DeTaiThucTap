<?php
declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SyncSubcategories extends Command
{
    protected $signature = 'app:sync-subcategories';
    protected $description = 'Đồng bộ danh mục cha con và sản phẩm mẫu';

    // Đồng bộ dữ liệu mẫu theo tên, không phụ thuộc ID tự tăng.
    public function handle(): int
    {
        try {
            if (!Schema::hasColumn('categories', 'parent_id')) {
                Schema::table('categories', function ($table): void {
                    $table->unsignedBigInteger('parent_id')->nullable()->after('name')->index();
                    $table->foreign('parent_id', 'categories_ibfk_1')->references('id')->on('categories');
                });
            }
            DB::transaction(function (): void {
                $groups = ['Áo'=>['Áo thun','Áo polo','Áo sơ mi','Áo khoác','Áo ba lỗ','Áo hoodie'], 'Quần'=>['Quần jean','Quần âu','Quần short','Quần kaki','Quần nỉ'], 'Váy'=>['Váy ngắn','Váy dài','Đầm'], 'Giày'=>['Giày thể thao','Giày da','Sandal','Giày cao gót','Giày búp bê','Sandal cao gót','Giày đế xuồng','Boot nữ','Giày Crocs','Dép'], 'Phụ kiện'=>['Thắt lưng','Nón','Túi xách','Charm Crocs']];
                foreach ($groups as $parentName => $children) {
                    DB::table('categories')->updateOrInsert(['name'=>$parentName], ['parent_id'=>null]);
                    $parentId = (int) DB::table('categories')->where('name', $parentName)->value('id');
                    foreach ($children as $name) DB::table('categories')->updateOrInsert(['name'=>$name], ['parent_id'=>$parentId]);
                }
                $products = ['Áo thun basic'=>'Áo thun','Áo sơ mi tay dài'=>'Áo sơ mi','Áo hoodie nỉ'=>'Áo hoodie','Quần jean ống suông'=>'Quần jean','Quần short kaki'=>'Quần short','Quần tây công sở'=>'Quần âu','Váy hoa nhí'=>'Váy dài','Chân váy chữ A'=>'Váy ngắn','Đầm suông công sở'=>'Đầm','Giày sneaker trắng'=>'Giày thể thao','Giày lười da'=>'Giày da','Dép sandal quai ngang'=>'Sandal','Nón lưỡi trai'=>'Nón','Thắt lưng da'=>'Thắt lưng','Túi tote vải'=>'Túi xách','Áo kiểu nữ tay phồng'=>'Áo sơ mi'];
                foreach ($products as $product => $category) {
                    $categoryId = DB::table('categories')->where('name', $category)->value('id');
                    $rootId = DB::table('categories')->where('name', DB::table('categories')->where('id', $categoryId)->value('name'))->value('parent_id');
                    DB::table('products')->where('name', $product)->where('category_id', $rootId)->update(['category_id'=>$categoryId]);
                }
            });
            $this->info('Subcategories synchronized.');
            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Database connection or synchronization failed.');
            return self::FAILURE;
        }
    }
}
