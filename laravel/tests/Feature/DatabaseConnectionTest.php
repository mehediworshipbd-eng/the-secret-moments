<?php

namespace Tests\Feature;

use App\Database\PatientMySqlConnector;
use App\Models\ProductVariant;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    use RefreshDatabase;
    protected bool $seed = true;

    private function connector(int $refusals, string $message): PatientMySqlConnector
    {
        return new class($refusals, $message) extends PatientMySqlConnector {
            public int $calls = 0;
            public function __construct(private int $refusals, private string $message) {}
            protected function open($dsn, $username, $password, $options) { if (++$this->calls <= $this->refusals) throw new \PDOException($this->message); return new \PDO('sqlite::memory:'); }
        };
    }

    public function test_a_refused_connection_is_tried_again_but_other_errors_are_not(): void
    {
        Sleep::fake();
        $limit = 'SQLSTATE[HY000] [2002] Operation not permitted';
        $this->assertInstanceOf(PatientMySqlConnector::class, app('db.connector.mysql'));

        $c = $this->connector(3, $limit);
        $this->assertInstanceOf(\PDO::class, $c->createConnection('x', [], []));
        $this->assertSame(4, $c->calls);

        foreach ([[99, $limit, 5], [99, 'SQLSTATE[HY000] [1045] Access denied', 1]] as [$n, $message, $calls]) {
            $c = $this->connector($n, $message);
            try { $c->createConnection('x', [], []); $this->fail('no error'); } catch (\PDOException) { $this->assertSame($calls, $c->calls); }
        }
    }

    public function test_selling_out_clears_the_cached_pages(): void
    {
        $v = ProductVariant::where('stock_qty', '>', 1)->firstOrFail();
        $version = fn () => (int) Cache::get('page_cache_version', 1);
        $before = $version();
        app(StockService::class)->move($v, -1, 'sale');
        $this->assertSame($before, $version());
        app(StockService::class)->move($v, 1 - $v->stock_qty, 'sale');
        $this->assertSame($before + 1, $version());
    }
}
