<?php
declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ApiContractTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.foreign_key_constraints' => true]);
        DB::purge('sqlite');
        config(['app.jwt_secret' => str_repeat('t', 32)]);
        Schema::create('users', function (Blueprint $t): void { $t->id(); $t->string('full_name',100); $t->string('email',150)->unique(); $t->string('password_hash'); $t->string('phone',20)->nullable(); $t->string('role',20)->default('CUSTOMER'); $t->dateTime('created_at')->useCurrent(); });
        Schema::create('categories', function (Blueprint $t): void { $t->id(); $t->string('name',100)->unique(); $t->foreignId('parent_id')->nullable()->constrained('categories'); });
        Schema::create('products', function (Blueprint $t): void { $t->id(); $t->foreignId('category_id')->constrained(); $t->string('name',200); $t->text('description')->nullable(); $t->string('gender',10)->default('UNISEX'); $t->decimal('price',12,0); $t->string('image_url',500)->nullable(); $t->boolean('active')->default(true); $t->dateTime('created_at')->useCurrent(); });
        Schema::create('product_variants', function (Blueprint $t): void { $t->id(); $t->foreignId('product_id')->constrained(); $t->string('size',10); $t->string('color',30); $t->integer('stock')->default(0); $t->unique(['product_id','size','color']); });
        Schema::create('orders', function (Blueprint $t): void { $t->id(); $t->foreignId('user_id')->constrained(); $t->string('status',30)->default('PENDING'); $t->string('receiver_name',100); $t->string('receiver_phone',20); $t->string('shipping_address',500); $t->dateTime('created_at')->useCurrent(); });
        Schema::create('order_items', function (Blueprint $t): void { $t->id(); $t->foreignId('order_id')->constrained(); $t->foreignId('variant_id')->constrained('product_variants'); $t->integer('quantity'); $t->decimal('unit_price',12,0); });
    }

    private function user(string $role = 'CUSTOMER'): array
    {
        $response = $this->postJson('/api/auth/register', ['full_name'=>'Test User','email'=>strtolower($role).rand(1000,999999).'@example.com','password'=>'secret123']);
        $response->assertCreated();
        $id = $response->json('data.user.id');
        if ($role === 'ADMIN') DB::table('users')->where('id',$id)->update(['role'=>'ADMIN']);
        $email = DB::table('users')->where('id',$id)->value('email');
        return [$id, $this->postJson('/api/auth/login',['email'=>$email,'password'=>'secret123'])->assertOk()->json('data.token')];
    }

    public function test_health_and_auth_contract(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJsonPath('success',true)->assertJsonPath('data.database','connected');
        $email='new@example.com';
        $this->postJson('/api/auth/register',['full_name'=>'New User','email'=>$email,'password'=>'secret123'])->assertCreated()->assertJsonMissingPath('data.user.password_hash');
        $this->postJson('/api/auth/register',['full_name'=>'New User','email'=>$email,'password'=>'secret123'])->assertStatus(409);
        [, $token]=$this->user();
        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
    }

    public function test_catalog_permissions_orders_and_admin_stats(): void
    {
        [$uid,$customer]=$this->user(); [, $admin]=$this->user('ADMIN');
        $cat=DB::table('categories')->insertGetId(['name'=>'Clothes']);
        $product=DB::table('products')->insertGetId(['category_id'=>$cat,'name'=>'Shirt','gender'=>'UNISEX','price'=>100,'active'=>1]);
        $variant=DB::table('product_variants')->insertGetId(['product_id'=>$product,'size'=>'M','color'=>'Blue','stock'=>5]);
        $this->getJson('/api/categories')->assertOk();
        $this->getJson('/api/products')->assertOk()->assertJsonStructure(['meta'=>['page','limit','total','total_pages'],'data'=>[['variants']]]);
        $this->withToken($customer)->postJson('/api/categories',['name'=>'Nope'])->assertForbidden();
        $this->withToken($customer)->getJson('/api/admin/stats')->assertForbidden();
        $order=$this->withToken($customer)->postJson('/api/orders',['receiver_name'=>'Test','receiver_phone'=>'123','shipping_address'=>'Somewhere','items'=>[['variant_id'=>$variant,'quantity'=>2]]])->assertCreated()->json('data.id');
        $this->assertSame(3,(int)DB::table('product_variants')->where('id',$variant)->value('stock'));
        $this->withToken($customer)->postJson('/api/orders/'.$order.'/cancel')->assertOk();
        $this->assertSame(5,(int)DB::table('product_variants')->where('id',$variant)->value('stock'));
        $this->withToken($admin)->getJson('/api/admin/stats')->assertOk()->assertJsonStructure(['data'=>['total_users','total_categories','active_products','total_orders','completed_revenue','orders_by_status','low_stock_variants']]);
    }

    public function test_category_hierarchy_counts_filtering_and_validation(): void
    {
        [, $admin] = $this->user('ADMIN');
        $parent = DB::table('categories')->insertGetId(['name'=>'Parent']);
        $child = DB::table('categories')->insertGetId(['name'=>'Child', 'parent_id'=>$parent]);
        $grandchild = DB::table('categories')->insertGetId(['name'=>'Grandchild', 'parent_id'=>$child]);
        $direct = DB::table('products')->insertGetId(['category_id'=>$parent,'name'=>'Direct','price'=>10,'active'=>1]);
        DB::table('products')->insert(['category_id'=>$child,'name'=>'Child active','price'=>10,'active'=>1]);
        DB::table('products')->insert(['category_id'=>$child,'name'=>'Child inactive','price'=>10,'active'=>0]);
        $list = $this->getJson('/api/categories')->assertOk();
        $row = collect($list->json('data'))->firstWhere('id', $parent);
        $this->assertSame(null, $row['parent_id']);
        $this->assertSame(2, (int) $row['active_product_count']);
        $this->assertSame(3, (int) $row['total_product_count']);
        $this->withToken($admin)->getJson('/api/products?category_id='.$parent)->assertOk()
            ->assertJsonFragment(['id'=>$direct,'category_id'=>$parent,'category_parent_id'=>null])
            ->assertJsonFragment(['category_id'=>$child,'category_parent_id'=>$parent]);
        $this->withToken($admin)->postJson('/api/categories',['name'=>'Invalid grandchild','parent_id'=>$child])->assertStatus(422);
        $this->withToken($admin)->putJson('/api/categories/'.$child,['name'=>'Child','parent_id'=>$child])->assertStatus(422);
        $this->withToken($admin)->putJson('/api/categories/'.$parent,['name'=>'Parent','parent_id'=>$grandchild])->assertStatus(422);
        $this->withToken($admin)->putJson('/api/categories/'.$parent,['name'=>'Parent','parent_id'=>$child])->assertStatus(422);
        $this->withToken($admin)->deleteJson('/api/categories/'.$parent)->assertStatus(409);
    }
}
