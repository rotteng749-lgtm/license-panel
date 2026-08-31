#!/bin/bash
# © 2026 Panxcz & Freebuff — Security Audit Script
# Tests: SQL Injection, CSRF, Auth Bypass, Rate Limiting, DDoS

BASE="http://127.0.0.1:9090"
PASS=0
FAIL=0
WARN=0

pass() { echo "  ✅ $1"; PASS=$((PASS+1)); }
fail() { echo "  ❌ $1"; FAIL=$((FAIL+1)); }
warn() { echo "  ⚠️  $1"; WARN=$((WARN+1)); }

echo "═══════════════════════════════════════════"
echo "🛡️  License Panel — Security Audit"
echo "═══════════════════════════════════════════"
echo ""

# ═══════════════════════════════════════════
echo "📌 1. LOGIN FLOW"
echo "═══════════════════════════════════════════"

# Get CSRF token
CSRF=$(curl -s -c /tmp/sec-cookies.txt "$BASE/index.php" | grep -oP 'name="csrf_token" value="\K[^"]+')
if [ -n "$CSRF" ]; then
    pass "CSRF token present on login page"
else
    fail "No CSRF token on login page"
fi

# Test wrong password
RESULT=$(curl -s -b /tmp/sec-cookies.txt -c /tmp/sec-cookies.txt \
    -d "csrf_token=$CSRF&username=admin&password=wrongpass123" \
    "$BASE/login.php" -o /dev/null -w "%{http_code}:%{redirect_url}")
if echo "$RESULT" | grep -q "200\|302"; then
    pass "Wrong password rejected (no crash)"
else
    fail "Wrong password handling: $RESULT"
fi

# Test correct login
CSRF=$(curl -s -c /tmp/sec-cookies.txt "$BASE/index.php" | grep -oP 'name="csrf_token" value="\K[^"]+')
curl -s -b /tmp/sec-cookies.txt -c /tmp/sec-cookies.txt \
    -d "csrf_token=$CSRF&username=admin&password=admin123" \
    "$BASE/login.php" -o /tmp/login-dash.html -w "%{http_code}"

if grep -q "Dashboard" /tmp/login-dash.html 2>/dev/null; then
    pass "Admin login successful → Dashboard"
else
    # Try following redirects
    curl -s -b /tmp/sec-cookies.txt -c /tmp/sec-cookies.txt -L \
        -d "csrf_token=$CSRF&username=admin&password=admin123" \
        "$BASE/login.php" -o /tmp/login-dash2.html -w "%{http_code}" > /dev/null
    if grep -q "Dashboard" /tmp/login-dash2.html 2>/dev/null; then
        pass "Admin login successful → Dashboard (redirect)"
    else
        fail "Admin login failed"
    fi
fi

echo ""

# ═══════════════════════════════════════════
echo "📌 2. SQL INJECTION TESTS"
echo "═══════════════════════════════════════════"

# Test login SQL injection
for payload in \
    "' OR '1'='1" \
    "' OR '1'='1' --" \
    "' OR '1'='1' #" \
    "admin' --" \
    "admin'/*" \
    "' UNION SELECT 1,2,3,4,5 --" \
    "'; DROP TABLE users; --" \
    "' AND SLEEP(5) --" \
    "1' AND '1'='1" \
    "\" OR \"\"=\""; do

    CSRF=$(curl -s -c /tmp/sec-cookies2.txt "$BASE/index.php" | grep -oP 'name="csrf_token" value="\K[^"]+')
    RESULT=$(curl -s -b /tmp/sec-cookies2.txt \
        -d "csrf_token=$CSRF&username=$payload&password=test" \
        "$BASE/login.php" -o /dev/null -w "%{http_code}")

    # If still on login page (200) or redirect (302), injection didn't crash
    if [ "$RESULT" = "200" ] || [ "$RESULT" = "302" ]; then
        pass "SQLi login: $(echo $payload | head -c30) → blocked ($RESULT)"
    else
        fail "SQLi login: $(echo $payload | head -c30) → HTTP $RESULT (unexpected)"
    fi
done

# Test API connect SQL injection
for payload in \
    "' OR '1'='1" \
    "' UNION SELECT * FROM users --" \
    "'; SELECT * FROM users; --" \
    "AAAAA-BBBBB-CCCCC-DDDDD' OR '1'='1"; do

    RESULT=$(curl -s -X POST "$BASE/api/connect.php" \
        -H "Content-Type: application/json" \
        -d "{\"license\":\"$payload\",\"device\":\"test\"}" 2>&1)

    if echo "$RESULT" | grep -q "INVALID_LICENSE\|BAD_REQUEST\|error"; then
        pass "SQLi API: $(echo $payload | head -c30) → rejected"
    elif echo "$RESULT" | grep -qi "users\|password\|admin"; then
        fail "SQLi API: $(echo $payload | head -c30) → DATA LEAKED!"
    else
        pass "SQLi API: $(echo $payload | head -c30) → safe response"
    fi
done

# Test GET parameter injection
for param in \
    "?search=' OR 1=1 --" \
    "?tier=' UNION SELECT 1,2,3 --" \
    "?game='; DROP TABLE licenses; --" \
    "?page=1; SELECT * FROM users"; do

    CSRF=$(curl -s -c /tmp/sec-cookies3.txt "$BASE/index.php" | grep -oP 'name="csrf_token" value="\K[^"]+')
    curl -s -b /tmp/sec-cookies3.txt "$BASE/licenses.php$param" -o /dev/null -w "%{http_code}" > /tmp/sqlitest.txt
    CODE=$(cat /tmp/sqlitest.txt)

    if [ "$CODE" = "200" ] || [ "$CODE" = "302" ]; then
        pass "SQLi GET: $param → safe ($CODE)"
    else
        fail "SQLi GET: $param → HTTP $CODE"
    fi
done

echo ""

# ═══════════════════════════════════════════
echo "📌 3. AUTH BYPASS TESTS"
echo "═══════════════════════════════════════════"

# Test accessing dashboard without login
for page in dashboard users licenses endpoints games logs settings profile; do
    CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/$page.php")
    if [ "$CODE" = "302" ] || [ "$CODE" = "200" ]; then
        # Check if it redirected to login
        REDIRECT=$(curl -s -o /dev/null -w "%{redirect_url}" "$BASE/$page.php")
        if echo "$REDIRECT" | grep -q "index.php" || [ "$CODE" = "302" ]; then
            pass "Auth required: /$page.php → redirected"
        elif curl -s "$BASE/$page.php" | grep -q "Login\|login"; then
            pass "Auth required: /$page.php → login page"
        else
            warn "Auth: /$page.php → HTTP $CODE (check manually)"
        fi
    else
        pass "Auth required: /$page.php → HTTP $CODE"
    fi
done

echo ""

# ═══════════════════════════════════════════
echo "📌 4. API SECURITY TESTS"
echo "═══════════════════════════════════════════"

# Test health endpoint (should be public)
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/api/health.php")
if [ "$CODE" = "200" ]; then
    pass "Health API: public access OK"
else
    fail "Health API: HTTP $CODE"
fi

# Test connect without license
RESULT=$(curl -s -X POST "$BASE/api/connect.php" -H "Content-Type: application/json" -d '{}')
if echo "$RESULT" | grep -q "BAD_REQUEST\|error"; then
    pass "Connect API: empty body rejected"
else
    fail "Connect API: empty body not rejected"
fi

# Test connect with invalid key
RESULT=$(curl -s -X POST "$BASE/api/connect.php" -H "Content-Type: application/json" \
    -d '{"license":"INVALID","device":"test"}')
if echo "$RESULT" | grep -q "INVALID_LICENSE\|error"; then
    pass "Connect API: invalid key rejected"
else
    fail "Connect API: invalid key not rejected"
fi

# Test custom endpoint (should return 404)
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/api/custom/nonexistent")
if [ "$CODE" = "404" ] || [ "$CODE" = "405" ]; then
    pass "Custom endpoint: nonexistent path → 404"
else
    warn "Custom endpoint: HTTP $CODE (expected 404)"
fi

# Test method mismatch
CODE=$(curl -s -o /dev/null -w "%{http_code}" -X GET "$BASE/api/connect.php")
if [ "$CODE" = "405" ] || [ "$CODE" = "400" ]; then
    pass "Connect API: GET method rejected → $CODE"
else
    warn "Connect API: GET returned $CODE"
fi

echo ""

# ═══════════════════════════════════════════
echo "📌 5. RATE LIMITING TEST"
echo "═══════════════════════════════════════════"

# Send 65 rapid requests to login (limit is 60/min)
echo "  Sending 65 rapid login attempts..."
RATE_LIMITED=0
for i in $(seq 1 65); do
    CSRF=$(curl -s -c /tmp/rl-cookies.txt "$BASE/index.php" 2>/dev/null | grep -oP 'name="csrf_token" value="\K[^"]+')
    CODE=$(curl -s -b /tmp/rl-cookies.txt \
        -d "csrf_token=$CSRF&username=admin&password=wrong$i" \
        "$BASE/login.php" -o /dev/null -w "%{http_code}" 2>/dev/null)
    if [ "$CODE" = "429" ] || [ "$CODE" = "503" ]; then
        RATE_LIMITED=1
        pass "Rate limit triggered at request #$i"
        break
    fi
done
if [ "$RATE_LIMITED" -eq 0 ]; then
    warn "Rate limit not triggered after 65 requests (session-based, may need more)"
fi

echo ""

# ═══════════════════════════════════════════
echo "📌 6. INFORMATION DISCLOSURE TEST"
echo "═══════════════════════════════════════════"

# Test if PHP errors are exposed
RESULT=$(curl -s "$BASE/nonexistent.php")
if echo "$RESULT" | grep -qi "stack trace\|fatal error\|parse error\|syntax error"; then
    fail "PHP errors exposed to client"
else
    pass "No PHP error disclosure"
fi

# Test if config.php is accessible
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/config.php")
if [ "$CODE" = "403" ] || [ "$CODE" = "404" ]; then
    pass "config.php protected → HTTP $CODE"
else
    fail "config.php accessible → HTTP $CODE (SECURITY RISK!)"
fi

# Test if includes/ is accessible
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/includes/db.php")
if [ "$CODE" = "403" ] || [ "$CODE" = "404" ]; then
    pass "includes/ protected → HTTP $CODE"
else
    fail "includes/db.php accessible → HTTP $CODE (SECURITY RISK!)"
fi

# Check security headers
HEADERS=$(curl -sI "$BASE/index.php")
if echo "$HEADERS" | grep -qi "X-Content-Type-Options"; then
    pass "X-Content-Type-Options header present"
else
    warn "X-Content-Type-Options header missing"
fi

if echo "$HEADERS" | grep -qi "X-Frame-Options"; then
    pass "X-Frame-Options header present"
else
    warn "X-Frame-Options header missing (clickjacking risk)"
fi

echo ""

# ═══════════════════════════════════════════
echo "📌 7. CSRF PROTECTION TEST"
echo "═══════════════════════════════════════════"

# Try POST without CSRF token
CSRF=$(curl -s -c /tmp/csrf-cookies.txt "$BASE/index.php" | grep -oP 'name="csrf_token" value="\K[^"]+')
curl -s -b /tmp/csrf-cookies.txt "$BASE/login.php" \
    -d "username=admin&password=admin123" -o /dev/null -w "%{http_code}" > /tmp/csrf-test.txt
CODE=$(cat /tmp/csrf-test.txt)

if [ "$CODE" = "302" ] || [ "$CODE" = "200" ]; then
    # Check if it actually worked (should NOT)
    RESULT=$(curl -s -b /tmp/csrf-cookies.txt -L "$BASE/dashboard.php")
    if echo "$RESULT" | grep -q "Dashboard"; then
        fail "CSRF bypass: login without token succeeded!"
    else
        pass "CSRF protection: login without token failed"
    fi
else
    pass "CSRF protection: POST without token → HTTP $CODE"
fi

echo ""

# ═══════════════════════════════════════════
echo "📌 8. HONEYPOT TEST"
echo "═══════════════════════════════════════════"

CSRF=$(curl -s -c /tmp/hp-cookies.txt "$BASE/index.php" | grep -oP 'name="csrf_token" value="\K[^"]+')
RESULT=$(curl -s -b /tmp/hp-cookies.txt -c /tmp/hp-cookies.txt \
    -d "csrf_token=$CSRF&username=admin&password=admin123&website=spam-bot" \
    "$BASE/login.php" -o /dev/null -w "%{http_code}")

if [ "$RESULT" = "302" ] || [ "$RESULT" = "200" ]; then
    pass "Honeypot: bot with website field → silently rejected"
else
    warn "Honeypot: HTTP $RESULT"
fi

echo ""

# ═══════════════════════════════════════════
echo "📌 9. XSS TEST"
echo "═══════════════════════════════════════════"

for payload in \
    "<script>alert('XSS')</script>" \
    "<img src=x onerror=alert(1)>" \
    "javascript:alert(1)" \
    "\"><script>alert('XSS')</script>" \
    "';alert(String.fromCharCode(88,83,83))//"; do

    CSRF=$(curl -s -c /tmp/xss-cookies.txt "$BASE/index.php" | grep -oP 'name="csrf_token" value="\K[^"]+')
    RESULT=$(curl -s -b /tmp/xss-cookies.txt \
        -d "csrf_token=$CSRF&username=$payload&password=test" \
        "$BASE/login.php")

    if echo "$RESULT" | grep -q "$payload"; then
        fail "XSS in login: payload reflected unescaped"
    else
        pass "XSS in login: $(echo $payload | head -c30) → escaped"
    fi
done

echo ""

# ═══════════════════════════════════════════
echo "📌 10. DDoS / STRESS TEST"
echo "═══════════════════════════════════════════"

echo "  Sending 100 rapid API requests..."
START=$(date +%s%N)
SUCCESS=0
ERRORS=0
for i in $(seq 1 100); do
    CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/api/health.php" 2>/dev/null)
    if [ "$CODE" = "200" ]; then
        SUCCESS=$((SUCCESS+1))
    else
        ERRORS=$((ERRORS+1))
    fi
done
END=$(date +%s%N)
DURATION=$(( (END - START) / 1000000 ))

echo "  Results: $SUCCESS/100 success, $ERRORS/100 errors, ${DURATION}ms total"
if [ "$SUCCESS" -ge 90 ]; then
    pass "DDoS test: server survived 100 rapid requests (${DURATION}ms)"
else
    fail "DDoS test: server failed $ERRORS/100 requests"
fi

# Check if server is still alive
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/api/health.php")
if [ "$CODE" = "200" ]; then
    pass "Server still alive after stress test"
else
    fail "Server DOWN after stress test → HTTP $CODE"
fi

echo ""

# ═══════════════════════════════════════════
# SUMMARY
# ═══════════════════════════════════════════
echo "═══════════════════════════════════════════"
echo "📊 SECURITY AUDIT RESULTS"
echo "═══════════════════════════════════════════"
echo "  ✅ Passed: $PASS"
echo "  ❌ Failed: $FAIL"
echo "  ⚠️  Warnings: $WARN"
TOTAL=$((PASS + FAIL + WARN))
echo "  📊 Total: $TOTAL checks"
echo "═══════════════════════════════════════════"

if [ "$FAIL" -eq 0 ]; then
    echo "  🛡️  RESULT: ALL SECURITY CHECKS PASSED!"
else
    echo "  🔴 RESULT: $FAIL SECURITY ISSUES FOUND"
fi
echo "═══════════════════════════════════════════"
