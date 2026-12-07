<?php

use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Redis;

/**
 * The commands talk to Redis through a mocked connection, so no Redis server
 * is needed.
 */
beforeEach(function () {
    config(['database.redis' => [
        'client' => 'phpredis',
        'options' => ['prefix' => 'pegasus-database-'],
        'default' => ['host' => '127.0.0.1', 'port' => 6379, 'database' => 0],
    ]]);
});

it('counts the prefixed keys without deleting anything on a dry run', function () {
    $connection = Mockery::mock(PhpRedisConnection::class);
    $connection->shouldReceive('scan')
        ->once()
        ->with(Mockery::any(), ['match' => 'pegasus-database-*', 'count' => 500])
        ->andReturn([0, ['pegasus-database-a', 'pegasus-database-b']]);
    $connection->shouldNotReceive('del');
    Redis::shouldReceive('connection')->with('default')->andReturn($connection);

    $this->artisan('redis:flush --dry-run')
        ->expectsOutputToContain('Found [pegasus-database-] 2 key(s) on connection [default]')
        ->expectsOutputToContain('Would delete 2 key(s) in total.')
        ->assertSuccessful();
});

it('deletes the prefixed keys by their unprefixed names when forced', function () {
    $connection = Mockery::mock(PhpRedisConnection::class);
    $connection->shouldReceive('scan')->once()->andReturn([0, ['pegasus-database-a', 'pegasus-database-b']]);
    $connection->shouldReceive('del')->once()->with('a', 'b');
    Redis::shouldReceive('connection')->with('default')->andReturn($connection);

    $this->artisan('redis:flush --force')
        ->expectsOutputToContain('Deleted 2 key(s) in total.')
        ->assertSuccessful();
});

it('refuses to flush a connection without a key prefix', function () {
    config(['database.redis.options.prefix' => '']);
    Redis::shouldReceive('connection')->never();

    $this->artisan('redis:flush --force')
        ->expectsOutputToContain('No prefixed Redis connection to flush.')
        ->assertFailed();
});
