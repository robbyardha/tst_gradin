<?php

use App\Models\Courier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

describe('listing couriers', function () {
    it('paginates couriers in name order by default', function () {
        Courier::factory()->create(['name' => 'Zaki']);
        Courier::factory()->create(['name' => 'Adi']);
        Courier::factory()->create(['name' => 'Budi']);

        $this->getJson('/api/v1/couriers?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('data.0.name', 'Adi')
            ->assertJsonPath('data.1.name', 'Budi');
    });

    it('sorts by registration date when requested', function () {
        Courier::factory()->create(['name' => 'Adi', 'created_at' => '2025-01-01 00:00:00']);
        Courier::factory()->create(['name' => 'Zaki', 'created_at' => '2025-02-01 00:00:00']);

        $this->getJson('/api/v1/couriers?sort=created_at')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Zaki')
            ->assertJsonPath('data.1.name', 'Adi');
    });

    it('matches separate name terms and filters levels', function () {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung', 'level' => 2]);
        Courier::factory()->create(['name' => 'Budi Agung', 'level' => 4]);
        Courier::factory()->create(['name' => 'Andi Agung', 'level' => 3]);

        $this->getJson('/api/v1/couriers?search=budi+agung&level=2,3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');
    });

    it('includes levels two and three while excluding other levels', function () {
        Courier::factory()->create(['name' => 'Level Two', 'level' => 2]);
        Courier::factory()->create(['name' => 'Level Three', 'level' => 3]);
        Courier::factory()->create(['name' => 'Level Four', 'level' => 4]);

        $this->getJson('/api/v1/couriers?level=2,3')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Level Three')
            ->assertJsonPath('data.1.name', 'Level Two');
    });

    it('returns 422 for an invalid level filter or sort column', function () {
        $this->getJson('/api/v1/couriers?level=2,6&sort=phone')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level', 'sort']);
    });
});

describe('courier records', function () {
    it('returns all courier fields by UUID', function () {
        $courier = Courier::factory()->create(['name' => 'Budi', 'level' => 3]);

        $this->getJson("/api/v1/couriers/{$courier->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $courier->id)
            ->assertJsonPath('data.name', 'Budi')
            ->assertJsonPath('data.level', 3)
            ->assertJsonStructure(['data' => ['id', 'name', 'phone', 'email', 'level', 'vehicle_type', 'vehicle_plate', 'is_active', 'created_at', 'updated_at', 'deleted_at']]);
    });

    it('stores a validated courier with a UUID', function () {
        $payload = [
            'name' => 'Budi Agung',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'level' => 2,
            'vehicle_type' => 'motorcycle',
            'vehicle_plate' => 'B 1234 AB',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/v1/couriers', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Budi Agung')
            ->assertJsonPath('data.level', 2);

        expect($response->json('data.id'))->toBeUuid();
        $this->assertDatabaseHas('couriers', ['id' => $response->json('data.id'), 'phone' => '081234567890', 'level' => 2]);
    });

    it('returns 422 and stores nothing for invalid creation fields', function () {
        $this->postJson('/api/v1/couriers', [
            'name' => '',
            'phone' => 'invalid',
            'email' => 'bad-email',
            'level' => 6,
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone', 'email', 'level']);

        $this->assertDatabaseCount('couriers', 0);
    });

    it('updates a courier and keeps its own phone number valid', function () {
        $courier = Courier::factory()->create(['name' => 'Budi', 'level' => 1]);

        $this->putJson("/api/v1/couriers/{$courier->id}", [
            'name' => 'Budi Agung',
            'phone' => $courier->phone,
            'level' => 5,
        ])->assertOk()->assertJsonPath('data.name', 'Budi Agung')->assertJsonPath('data.level', 5);

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'name' => 'Budi Agung', 'level' => 5]);
    });

    it('returns 422 and preserves data for an invalid update', function () {
        $courier = Courier::factory()->create(['level' => 2]);

        $this->patchJson("/api/v1/couriers/{$courier->id}", ['level' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'level' => 2]);
    });

    it('rejects a duplicate phone number', function () {
        $existing = Courier::factory()->create();
        $courier = Courier::factory()->create();

        $this->patchJson("/api/v1/couriers/{$courier->id}", ['phone' => $existing->phone])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'phone' => $courier->phone]);
    });

    it('soft deletes a courier and hides it from the API', function () {
        $courier = Courier::factory()->create();

        $this->deleteJson("/api/v1/couriers/{$courier->id}")->assertNoContent();

        $this->assertSoftDeleted('couriers', ['id' => $courier->id]);
        $this->getJson("/api/v1/couriers/{$courier->id}")->assertNotFound();
    });
});
