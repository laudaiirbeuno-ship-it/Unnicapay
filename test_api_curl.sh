#!/bin/bash

echo "=== TESTING BANK ACCOUNT API ENDPOINTS ==="
echo ""

# Generate token
TOKEN=$(docker-compose exec -T laravel.test php artisan tinker --execute='$user = App\Models\User::where("email", "superadmin@unnicapay.local")->first(); echo $user->createToken("api-test")->plainTextToken;' 2>/dev/null | tail -1)

echo "Token: ${TOKEN:0:20}..."
echo ""

# Test 1: GET /v1/bancos
echo "--- TEST 1: GET /v1/bancos (List Banks) ---"
curl -s -X GET http://localhost/api/v1/bancos \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/json" \
  -w "\nHTTP Status: %{http_code}\n" 2>&1 | head -30

echo ""
echo "--- TEST 2: GET /v1/contas_bancarias (List Accounts) ---"
curl -s -X GET http://localhost/api/v1/contas_bancarias \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/json" \
  -w "\nHTTP Status: %{http_code}\n" 2>&1 | head -30

echo ""
echo "=== TESTS COMPLETE ==="
