<?php

namespace Tests\Unit;

use App\Enums\Icon;
use App\Models\Concerns\WithIcon;
use Database\Factories\Concerns\CreatedAfter;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

class ModelConcernsTest extends TestCase
{
    public function test_icon_round_trip_and_fallback(): void
    {
        $model = new class () extends Model {
            use WithIcon;

            protected function defaultIcon(): Icon
            {
                return Icon::User;
            }
        };

        $model->setAttribute('icon', Icon::Star);
        self::assertSame('Star', $model->getAttributes()['icon']);
        self::assertSame(Icon::Star, $model->getAttribute('icon'));

        foreach ([null, 'RemovedIcon'] as $value) {
            $model->setAttribute('icon', $value);
            self::assertSame(Icon::User, $model->getAttribute('icon'));
        }
    }

    public function test_factory_never_predates_the_parent(): void
    {
        $factory = new class () extends UserFactory {
            use CreatedAfter {
                createdAfter as public;
            }
        };

        $parent = now()->addDay()->startOfSecond();
        $attributes = $factory->createdAfter($parent)->raw();
        self::assertEquals($parent->getTimestamp(), $attributes['created_at']->getTimestamp());
    }
}
