<?php

namespace Nevestul4o\NetworkController\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Nevestul4o\NetworkController\Tests\Fixtures\Product;
use Nevestul4o\NetworkController\Tests\Fixtures\ProductController;
use Orchestra\Testbench\TestCase;

final class NetworkControllerTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $connection = ['driver' => 'sqlite', 'database' => ':memory:'];
        if (!extension_loaded('pdo_sqlite')) {
            if (!getenv('PG_CLUSTER_CONF_ROOT')) {
                throw new \RuntimeException('Run composer test to start a temporary PostgreSQL cluster.');
            }

            $connection = [
                'driver' => 'pgsql',
                'host' => getenv('PGHOST'),
                'port' => getenv('PGPORT'),
                'database' => getenv('PGDATABASE'),
                'username' => getenv('PGUSER'),
                'password' => getenv('PGPASSWORD'),
            ];
        }

        $app['config']->set('database.connections.testing', $connection);
        $app['config']->set('database.default', 'testing');
    }

    protected function defineRoutes($router): void
    {
        $router->apiResource('products', ProductController::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table) {
            $table->temporary();
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
        });
    }

    public function test_create_show_update_and_delete(): void
    {
        $id = $this->postJson('/products', ['name' => 'red'])
            ->assertOk()->assertJsonPath('data.name', 'red')->json('data.id');

        $this->getJson("/products/$id")->assertOk()->assertJsonPath('data.name', 'red');
        $this->patchJson("/products/$id", ['name' => 'blue'])
            ->assertOk()->assertJsonPath('data.name', 'blue');
        $this->assertDatabaseHas('products', ['id' => $id, 'name' => 'blue']);

        $this->deleteJson("/products/$id")->assertNoContent();
        $this->getJson("/products/$id")->assertNotFound();
    }

    public function test_invalid_input_is_rejected_before_insertion(): void
    {
        $this->postJson('/products', [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_search_uses_contains_by_default_and_respects_explicit_prefix_matching(): void
    {
        Product::create(['name' => 'blue', 'code' => 'a']);
        Product::create(['name' => 'red', 'code' => 'lu1']);
        Product::create(['name' => 'green', 'code' => 'xlu']);

        $this->getJson('/products?query=lu&limit=all&sort=asc')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'blue')
            ->assertJsonPath('data.1.name', 'red');
    }

    public function test_filter_restricts_results_to_matching_rows(): void
    {
        Product::create(['name' => 'red']);
        Product::create(['name' => 'blue']);

        $this->getJson('/products?filters[name]=blue&limit=all')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'blue');
    }

    public function test_sorting_is_applied_before_pagination(): void
    {
        Product::create(['name' => 'red']);
        Product::create(['name' => 'blue']);
        Product::create(['name' => 'green']);

        $this->getJson('/products?limit=1&orderby=name&sort=asc&page=2')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'green')
            ->assertJsonPath('meta.pagination.total', 3)
            ->assertJsonPath('meta.pagination.current_page', 2);
    }

    public function test_empty_limit_returns_route_metadata_without_records(): void
    {
        Product::create(['name' => 'red']);

        $this->getJson('/products?limit=empty&showMeta=1')
            ->assertOk()->assertJsonPath('data', [])
            ->assertJsonPath('meta.route_info.orderby', ['id', 'name']);
    }
}
