<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_which_published_services_are_reachable(): void
    {
        $listening = stream_socket_server('tcp://127.0.0.1:0');
        $listeningPort = $this->portOf($listening);

        $closed = stream_socket_server('tcp://127.0.0.1:0');
        $closedPort = $this->portOf($closed);
        fclose($closed);

        $up = Service::factory()->create(['url' => "http://127.0.0.1:{$listeningPort}"]);
        $down = Service::factory()->create(['url' => "http://127.0.0.1:{$closedPort}"]);
        $draft = Service::factory()->unpublished()->create(['url' => "http://127.0.0.1:{$listeningPort}"]);

        $response = $this->getJson(route('services.status'))
            ->assertOk()
            ->assertJsonPath("{$up->id}.online", true)
            ->assertJsonPath("{$down->id}.online", false)
            ->assertJsonPath("{$down->id}.ms", null)
            ->assertJsonMissingPath((string) $draft->id);

        $this->assertIsInt($response->json("{$up->id}.ms"));

        fclose($listening);
    }

    public function test_status_is_an_empty_object_without_services(): void
    {
        $this->get(route('services.status'))->assertOk()->assertContent('{}');
    }

    public function test_address_shows_the_host_and_any_explicit_port(): void
    {
        $this->assertSame('localhost:3456', (new Service(['url' => 'http://localhost:3456/app']))->address());
        $this->assertSame('example.com', (new Service(['url' => 'https://example.com']))->address());
    }

    public function test_a_url_without_a_host_is_never_reachable(): void
    {
        $this->assertNull((new Service(['url' => 'not a url']))->probe());
    }

    /**
     * @param  resource  $server
     */
    private function portOf($server): int
    {
        return (int) substr((string) strrchr((string) stream_socket_get_name($server, false), ':'), 1);
    }
}
