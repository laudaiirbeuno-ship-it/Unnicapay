#!/bin/bash

# Get a token from the first user
TOKEN=$(docker-compose exec -T laravel.test php artisan tinker --execute='
$user = App\Models\User::first();
$token = $user->createToken("api-test")->plainTextToken;
echo $token;
' 2>/dev/null)

echo "=== Testing Bank Account API ==="
echo "Token: ${TOKEN:0:20}..."
echo ""

# Test 1: GET /v1/bancos
echo "--- TEST 1: GET /v1/bancos ---"
curl -s -X GET http://localhost/api/v1/bancos \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/json" | jq . 2>/dev/null || curl -s -X GET http://localhost/api/v1/bancos \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/json"

echo ""
echo "--- TEST 2: GET /v1/contas_bancarias ---"
curl -s -X GET http://localhost/api/v1/contas_bancarias \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/json" | jq . 2>/dev/null || curl -s -X GET http://localhost/api/v1/contas_bancarias \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/json"

echo ""
echo "=== Tests Complete ==="
