<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Throwable;

class InventoryConcurrencyTest extends TestCase
{
    public static function scenarios(): array
    {
        return [
            'last unit' => ['last'],
            'receiving and selling' => ['mixed'],
            'same user and UUID' => ['duplicate'],
        ];
    }

    /**
     * Both workers must see committed rows. Isolate these from the rollback-based suite
     * using InnoDB copies of the testing tables and new fixtures for every race.
     */
    protected function setUp(): void
    {
        parent::setUp();
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Requires pcntl in Sail.');
        }
        $connection = DB::connection();
        $this->assertSame('mysql', $connection->getDriverName());
        $this->assertSame('testing', $connection->getDatabaseName());
        $this->assertTrue(app()->environment('testing'));
        foreach (['users', 'categories', 'products', 'suppliers', 'inventory_transactions', 'stock_movements'] as $table) {
            $connection->statement("CREATE TABLE IF NOT EXISTS race_{$table} LIKE {$table}");
        }
        config(['database.connections.race' => array_replace(config('database.connections.mysql'), ['prefix' => 'race_'])]);
        DB::disconnect();
        DB::setDefaultConnection('race');
    }

    #[DataProvider('scenarios')]
    public function test_competing_posts_respect_mysql_row_locks(string $scenario): void
    {
        $inventory = app(InventoryService::class);
        $admin = User::factory()->admin()->create(['email' => Str::uuid().'@example.test']);
        $clerk = User::factory()->create(['email' => Str::uuid().'@example.test']);
        $product = Product::factory()->create(['sale_price' => '12.35', 'sku' => (string) Str::uuid()]);
        $purchase = [
            'request_key' => (string) Str::uuid(), 'document_date' => today()->toDateString(),
            'supplier_id' => Supplier::factory()->create()->id,
            'lines' => [['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => '5.10']],
        ];
        $sale = [
            'request_key' => (string) Str::uuid(), 'document_date' => today()->toDateString(),
            'lines' => [['product_id' => $product->id, 'quantity' => 1, 'quoted_price' => '12.35']],
        ];
        if ($scenario !== 'mixed') {
            $inventory->purchase($admin, $purchase);
        }
        $other = $sale;
        if ($scenario !== 'duplicate') {
            $other['request_key'] = (string) Str::uuid();
        }
        $childActor = $scenario === 'duplicate' ? $admin : $clerk;
        DB::disconnect();
        [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        $pid = pcntl_fork();
        if ($pid === -1) {
            $this->fail('Cannot fork the second connection.');
        }
        if ($pid === 0) {
            fclose($parent);
            try {
                DB::purge('race');
                DB::statement('SET SESSION innodb_lock_wait_timeout = 8');
                fwrite($child, DB::selectOne('SELECT CONNECTION_ID() AS id')->id."\n");
                if (trim((string) fgets($child)) !== 'go') {
                    exit(1);
                }
                $result = (string) $inventory->sale($childActor, $other)->id;
            } catch (ValidationException $exception) {
                $result = $exception->getMessage();
            } catch (Throwable $exception) {
                $result = 'Worker failed: '.$exception->getMessage();
            }
            fwrite($child, $result."\n");
            fclose($child);
            exit(0);
        }

        fclose($child);
        stream_set_timeout($parent, 12);
        try {
            $worker = (int) fgets($parent);
            $this->assertGreaterThan(0, $worker);
            $this->assertNotSame($worker, (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id);
            $first = DB::transaction(function () use ($scenario, $inventory, $admin, $purchase, $sale, $parent, $worker): InventoryTransaction {
                $document = $scenario === 'mixed' ? $inventory->purchase($admin, $purchase) : $inventory->sale($admin, $sale);
                fwrite($parent, "go\n");
                $table = $scenario === 'duplicate' ? 'race_users' : 'race_products';
                $deadline = microtime(true) + 4;
                do {
                    $query = DB::selectOne('SELECT INFO AS sql_text FROM information_schema.PROCESSLIST WHERE ID = ?', [$worker]);
                    $sql = strtolower($query->sql_text ?? '');
                    if (str_contains($sql, $table) && str_contains($sql, 'for update')) {
                        return $document;
                    }
                    usleep(10000);
                } while (microtime(true) < $deadline);
                $this->fail("Worker did not reach the expected {$table} lock.");
            });
            $result = trim((string) fgets($parent));
        } finally {
            fclose($parent);
            pcntl_waitpid($pid, $status);
        }

        if ($scenario === 'last') {
            $this->assertStringContainsString('Insufficient stock', $result);
        } elseif ($scenario === 'duplicate') {
            $this->assertSame((string) $first->id, $result);
        } else {
            $this->assertTrue(ctype_digit($result), $result);
            $this->assertNotSame((string) $first->id, $result);
        }
        $this->assertSame(0, $product->fresh()->stock);
        $ledger = StockMovement::whereProductId($product->id)->orderBy('id')->get();
        $this->assertSame([1, -1], $ledger->pluck('quantity_delta')->all());
        $this->assertSame([0, 1], $ledger->pluck('balance_before')->all());
        $this->assertSame([1, 0], $ledger->pluck('balance_after')->all());
    }
}
