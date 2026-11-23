<?php

namespace Omnibridge\Eloquent\Tests;

use Omnibridge\Eloquent\Casts;
use Omnibridge\Eloquent\Connections;
use Omnibridge\Eloquent\EloquentUnitOfWork;
use Omnibridge\Eloquent\EntityStore;
use Omnibridge\Eloquent\Mapping;
use Omnibridge\Eloquent\Tests\Fixtures\Entity\Tag;
use Omnibridge\Eloquent\Tests\Fixtures\Entity\Thread;
use Omnibridge\Persistence\Lifecycle;
use Omnibridge\Persistence\Schedule;
use Omnibridge\Schema\Builder;
use Omnibridge\Schema\Database\SchemaCreator;
use PHPUnit\Framework\TestCase;

/**
 * The unit of work is a Schedule (2.2.1), as omnibridge/doctrine's is: a flush listener that asks
 * `$event->unitOfWork instanceof Schedule` reads what the flush writes.
 */
final class ScheduleTest extends TestCase
{
    public function testAFlushListenerReadsTheScheduleFromTheEvent(): void
    {
        $description = (new Builder())->build([Tag::class, Thread::class]);
        $pdo = new \PDO('sqlite::memory:');
        (new SchemaCreator($pdo))->create($description);
        $unitOfWork = new EloquentUnitOfWork(new EntityStore(Connections::pdo($pdo), new Mapping($description), Casts::utc()));
        self::assertInstanceOf(Schedule::class, $unitOfWork);

        $seen = null;
        $unitOfWork->listen(static function (object $event) use (&$seen): void {
            if ($event instanceof Lifecycle\OnFlush && $event->unitOfWork instanceof Schedule) {
                $seen = array_map(static fn (object $entity): string => $entity::class, $event->unitOfWork->scheduledInsertions());
            }
        });
        $unitOfWork->persist(new Tag('scheduled'));
        $unitOfWork->flush();

        self::assertSame([Tag::class], $seen);
    }
}
