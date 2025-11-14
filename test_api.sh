#!/bin/bash

API_URL="http://localhost:8000/api/reviews"
API_KEY="test_api_key_12345"
INVALID_KEY="invalid_key_12345"

echo "=========================================="
echo "Тестирование RESTful API"
echo "=========================================="
echo ""

echo "1. Тест: GET /api/reviews (без API ключа) - должен вернуть 401"
echo "----------------------------------------"
curl -s -w "\nHTTP Status: %{http_code}\n" "$API_URL" | head -10
echo ""

echo "2. Тест: GET /api/reviews (с неверным API ключом) - должен вернуть 401"
echo "----------------------------------------"
curl -s -H "X-API-Key: $INVALID_KEY" -w "\nHTTP Status: %{http_code}\n" "$API_URL" | head -10
echo ""

echo "3. Тест: GET /api/reviews (с правильным API ключом) - должен вернуть 200"
echo "----------------------------------------"
curl -s -H "X-API-Key: $API_KEY" -w "\nHTTP Status: %{http_code}\n" "$API_URL" | head -20
echo ""

echo "4. Тест: POST /api/reviews (создание нового отзыва) - должен вернуть 201"
echo "----------------------------------------"
RESPONSE=$(curl -s -X POST -H "X-API-Key: $API_KEY" -H "Content-Type: application/json" \
  -d '{"product_id": 1, "user_name": "Тестовый пользователь", "rating": 5, "comment": "Отличный продукт!"}' \
  -w "\nHTTP_STATUS:%{http_code}" "$API_URL")
HTTP_STATUS=$(echo "$RESPONSE" | grep -o "HTTP_STATUS:[0-9]*" | cut -d: -f2)
echo "$RESPONSE" | sed 's/HTTP_STATUS:[0-9]*//' | head -20
echo "HTTP Status: $HTTP_STATUS"
REVIEW_ID=$(echo "$RESPONSE" | grep -oP '"id":\s*\K[0-9]+' | head -1)
if [ -z "$REVIEW_ID" ]; then
    REVIEW_ID=$(echo "$RESPONSE" | grep -o '"id" *: *[0-9]*' | head -1 | grep -o '[0-9]*')
fi
echo "Created Review ID: $REVIEW_ID"
echo ""

if [ -n "$REVIEW_ID" ]; then
    echo "5. Тест: GET /api/reviews/$REVIEW_ID (получение конкретного отзыва) - должен вернуть 200"
    echo "----------------------------------------"
    curl -s -H "X-API-Key: $API_KEY" -w "\nHTTP Status: %{http_code}\n" "$API_URL/$REVIEW_ID" | head -20
    echo ""

    echo "6. Тест: PUT /api/reviews/$REVIEW_ID (обновление отзыва) - должен вернуть 200"
    echo "----------------------------------------"
    curl -s -X PUT -H "X-API-Key: $API_KEY" -H "Content-Type: application/json" \
      -d '{"product_id": 1, "user_name": "Обновленный пользователь", "rating": 4, "comment": "Обновленный комментарий"}' \
      -w "\nHTTP Status: %{http_code}\n" "$API_URL/$REVIEW_ID" | head -20
    echo ""

    echo "7. Тест: GET /api/reviews?product_id=1 (фильтрация по product_id) - должен вернуть 200"
    echo "----------------------------------------"
    curl -s -H "X-API-Key: $API_KEY" -w "\nHTTP Status: %{http_code}\n" "$API_URL?product_id=1" | head -20
    echo ""

    echo "8. Тест: DELETE /api/reviews/$REVIEW_ID (удаление отзыва) - должен вернуть 200"
    echo "----------------------------------------"
    curl -s -X DELETE -H "X-API-Key: $API_KEY" -w "\nHTTP Status: %{http_code}\n" "$API_URL/$REVIEW_ID" | head -10
    echo ""

    echo "9. Тест: GET /api/reviews/$REVIEW_ID (после удаления) - должен вернуть 404"
    echo "----------------------------------------"
    curl -s -H "X-API-Key: $API_KEY" -w "\nHTTP Status: %{http_code}\n" "$API_URL/$REVIEW_ID" | head -10
    echo ""
fi

echo "10. Тест: POST /api/reviews (валидация - неверные данные) - должен вернуть 400"
echo "----------------------------------------"
curl -s -X POST -H "X-API-Key: $API_KEY" -H "Content-Type: application/json" \
  -d '{"product_id": -1, "user_name": "", "rating": 10}' \
  -w "\nHTTP Status: %{http_code}\n" "$API_URL" | head -20
echo ""

echo "11. Тест: GET /api/reviews/99999 (несуществующий ID) - должен вернуть 404"
echo "----------------------------------------"
curl -s -H "X-API-Key: $API_KEY" -w "\nHTTP Status: %{http_code}\n" "$API_URL/99999" | head -10
echo ""

echo "12. Тест: PUT /api/reviews/99999 (обновление несуществующего) - должен вернуть 404"
echo "----------------------------------------"
curl -s -X PUT -H "X-API-Key: $API_KEY" -H "Content-Type: application/json" \
  -d '{"product_id": 1, "user_name": "Test", "rating": 3, "comment": "Test"}' \
  -w "\nHTTP Status: %{http_code}\n" "$API_URL/99999" | head -10
echo ""

echo "13. Тест: POST /api/reviews (неверный JSON) - должен вернуть 400"
echo "----------------------------------------"
curl -s -X POST -H "X-API-Key: $API_KEY" -H "Content-Type: application/json" \
  -d '{"product_id": 1, "user_name": "Test", "rating": 5}' \
  -w "\nHTTP Status: %{http_code}\n" "$API_URL" | head -10
echo ""

echo "=========================================="
echo "Тестирование завершено"
echo "=========================================="

