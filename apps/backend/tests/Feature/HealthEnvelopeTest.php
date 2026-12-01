<?php

test('GET /api/v1/health returns standardized success envelope', function () {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'healthy',
                'version' => 'v1',
            ],
            'message' => 'مدارك القراءة API',
        ]);
});

test('validation failures on /api/v1 return standardized 422 envelope', function () {
    $response = $this->postJson('/api/v1/health/validate-sample', []);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'بيانات غير صالحة',
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'errors' => ['phone'],
        ]);
});
