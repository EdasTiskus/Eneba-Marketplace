<?php

namespace Tests\Feature\Checkout;

use App\Models\ProductKey;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The race for the last key, tested for real.
 *
 * PHP handles one request at a time, but the race happens in Postgres: two
 * buyers = two database sessions, each in its own transaction. So the test
 * opens a SECOND, independent connection, locks a key there exactly like a
 * competing checkout does mid-transaction, keeps that transaction open, and
 * then runs our real checkout on the main connection.
 *
 * DatabaseTruncation instead of RefreshDatabase: RefreshDatabase keeps the
 * test's data in an uncommitted transaction, which the second connection
 * couldn't see. Here data is committed and tables are emptied between tests.
 */
class CheckoutConcurrencyTest extends TestCase
{
    use CheckoutTestHelpers;
    use DatabaseTruncation;

    private const OTHER = 'pgsql_other_buyer';

    protected function setUp(): void
    {
        parent::setUp();
        // Same database, separate connection = separate Postgres session.
        config(['database.connections.'.self::OTHER => config('database.connections.pgsql')]);
    }

    protected function tearDown(): void
    {
        DB::connection(self::OTHER)->rollBack();   // no-op if no transaction is open
        DB::purge(self::OTHER);

        // DatabaseTruncation empties tables BEFORE each test, so the last test
        // here would leave committed rows behind for the next test class
        // (found when CheckoutTest picked up a leftover key). Clean up after, too.
        $this->truncateDatabaseTables();

        parent::tearDown();
    }

    public function test_a_key_locked_by_another_checkout_is_skipped_immediately(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 1);
        $lastKey = ProductKey::first();

        // The other buyer's checkout is mid-transaction, holding the last key.
        $other = DB::connection(self::OTHER);
        $other->beginTransaction();
        $other->select('select id from product_keys where id = ? for update', [$lastKey->id]);

        $started = microtime(true);
        $this->placeOrder([[$offer, 1]])
            ->assertStatus(409)
            ->assertJsonPath('problems.0.available', 0);
        $seconds = microtime(true) - $started;

        // SKIP LOCKED: no waiting for the other transaction (a plain FOR UPDATE
        // would hang here until the other buyer commits or rolls back).
        $this->assertLessThan(5, $seconds, 'Checkout must not wait for the other buyer\'s lock.');
        $this->assertSame('available', $lastKey->fresh()->status->value, 'Our failed attempt must not touch the key.');

        // The other buyer gives up (rollback) -> the key can be bought again.
        $other->rollBack();
        $this->placeOrder([[$offer, 1]])->assertCreated();
    }

    public function test_with_two_keys_each_buyer_gets_a_different_one(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 2);
        [$first, $second] = ProductKey::orderBy('id')->get()->all();

        $other = DB::connection(self::OTHER);
        $other->beginTransaction();
        $other->select('select id from product_keys where id = ? for update', [$first->id]);

        $this->placeOrder([[$offer, 1]])->assertCreated();

        $this->assertSame('available', $first->fresh()->status->value, 'The locked key is left to the other buyer.');
        $this->assertSame('reserved', $second->fresh()->status->value, 'We get the other key.');
    }

    /**
     * Control experiment: why SKIP LOCKED matters. A plain FOR UPDATE on a
     * locked row WAITS; with a 1-second lock_timeout that waiting turns into
     * an error (SQLSTATE 55P03 "lock_not_available").
     */
    public function test_without_skip_locked_the_query_would_block(): void
    {
        $this->offerWithKeys(price: 1500, keys: 1);
        $key = ProductKey::first();

        $other = DB::connection(self::OTHER);
        $other->beginTransaction();
        $other->select('select id from product_keys where id = ? for update', [$key->id]);

        DB::beginTransaction();
        try {
            DB::statement("SET LOCAL lock_timeout = '1s'");
            DB::select('select id from product_keys where id = ? for update', [$key->id]);
            $this->fail('A plain FOR UPDATE should have waited for the lock.');
        } catch (QueryException $e) {
            $this->assertSame('55P03', $e->getCode(), 'Expected a lock timeout, i.e. the query was waiting.');
        } finally {
            DB::rollBack();
        }
    }
}
