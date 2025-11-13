<?php

namespace Tests\Unit;

use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ForgotPasswordRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function getValidData(): array
    {
        return [
            'email' => 'test@example.com',
        ];
    }

    protected function makeRequest(array $data = []): ForgotPasswordRequest
    {
        $request = new ForgotPasswordRequest;
        $request->replace($data);

        return $request;
    }

    protected function getRulesWithoutDatabaseValidation(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }

    public function test_authorize_returns_true(): void
    {
        $request = $this->makeRequest();

        $this->assertTrue($request->authorize());
    }

    public function test_valid_data_passes_validation(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $data = $this->getValidData();
        $request = $this->makeRequest($data);

        $validator = Validator::make($data, $request->rules(), $request->messages());

        $this->assertFalse($validator->fails());
    }

    public function test_email_is_required(): void
    {
        $data = $this->getValidData();
        unset($data['email']);

        $request = $this->makeRequest($data);
        $validator = Validator::make($data, $this->getRulesWithoutDatabaseValidation(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('Email wajib diisi.', $validator->errors()->get('email'));
    }

    public function test_email_must_be_valid_format(): void
    {
        $data = $this->getValidData();
        $data['email'] = 'invalid-email';

        $request = $this->makeRequest($data);
        $validator = Validator::make($data, $this->getRulesWithoutDatabaseValidation(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('Format email tidak valid.', $validator->errors()->get('email'));
    }

    public function test_email_must_exist_in_database(): void
    {
        $data = $this->getValidData();
        $data['email'] = 'nonexistent@example.com';

        $request = $this->makeRequest($data);
        $validator = Validator::make($data, $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('Email tidak terdaftar dalam sistem.', $validator->errors()->get('email'));
    }

    public function test_email_accepts_valid_existing_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $data = $this->getValidData();
        $data['email'] = 'existing@example.com';

        $request = $this->makeRequest($data);
        $validator = Validator::make($data, $request->rules(), $request->messages());

        $this->assertFalse($validator->fails());
    }

    public function test_failed_validation_throws_http_response_exception(): void
    {
        $data = ['email' => 'invalid'];
        $request = $this->makeRequest($data);

        $this->expectException(HttpResponseException::class);

        $validator = Validator::make($data, $request->rules(), $request->messages());

        // Use reflection to call protected method
        $reflection = new \ReflectionClass($request);
        $method = $reflection->getMethod('failedValidation');
        $method->setAccessible(true);
        $method->invoke($request, $validator);
    }

    public function test_failed_validation_response_structure(): void
    {
        $data = ['email' => ''];
        $request = $this->makeRequest($data);

        try {
            $validator = Validator::make($data, $request->rules(), $request->messages());

            // Use reflection to call protected method
            $reflection = new \ReflectionClass($request);
            $method = $reflection->getMethod('failedValidation');
            $method->setAccessible(true);
            $method->invoke($request, $validator);
        } catch (HttpResponseException $e) {
            $response = $e->getResponse();
            $responseData = json_decode($response->getContent(), true);

            $this->assertEquals(422, $response->getStatusCode());
            $this->assertArrayHasKey('success', $responseData);
            $this->assertArrayHasKey('message', $responseData);
            $this->assertArrayHasKey('data', $responseData);
            $this->assertArrayHasKey('errors', $responseData);
            $this->assertArrayHasKey('meta', $responseData);
            $this->assertFalse($responseData['success']);
            $this->assertEquals('Validasi gagal', $responseData['message']);
            $this->assertNull($responseData['data']);
            $this->assertNull($responseData['meta']);
        }
    }

    public function test_multiple_validation_errors(): void
    {
        $data = [
            'email' => '',
        ];

        $request = $this->makeRequest($data);
        $validator = Validator::make($data, $this->getRulesWithoutDatabaseValidation(), $request->messages());

        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('email', $errors);
        $this->assertContains('Email wajib diisi.', $validator->errors()->get('email'));
    }

    public function test_email_validation_with_existing_user(): void
    {
        User::factory()->create(['email' => 'valid@example.com']);

        $data = $this->getValidData();
        $data['email'] = 'valid@example.com';

        $request = $this->makeRequest($data);
        $validator = Validator::make($data, $request->rules(), $request->messages());

        $this->assertFalse($validator->fails());
    }
}
