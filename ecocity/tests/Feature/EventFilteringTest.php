<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_index_supports_filter_and_sort_query_parameters(): void
    {
        $this->get('/events?search=парк&sort=nearest')->assertOk();
        $this->get('/events?free_slots=1&sort=newest')->assertOk();
        $this->get('/events?status=published')->assertOk();
    }
}
