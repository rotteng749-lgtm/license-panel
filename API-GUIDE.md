# 🔗 API Connection Guide — License Panel

## 📡 Base URL
```
http://your-domain.com/api/
```

---

## 1. 🔑 License Connect (Main Auth Flow)

This is the primary endpoint your app/tool calls to validate a license key.

### POST `/api/connect.php`

**Request:**
```json
{
    "license": "ML-A3B4C5",
    "device": "ANDROID_ABC123_456"
}
```

**Headers (alternative):**
```
X-License-Key: ML-A3B4C5
X-Device-Id: ANDROID_ABC123_456
```

**Success Response (200):**
```json
{
    "status": "success",
    "message": "OK",
    "license": "ML-A3B4C5",
    "tier": "vip",
    "expires_at": "2026-12-31 23:59:59",
    "features": ["esp", "wallhack", "aimbot", "speed_hack", "anti_ban"],
    "max_devices": 3,
    "devices_used": 1,
    "server_time": "2026-08-31T12:00:00+00:00"
}
```

**Error Responses:**

| Error | HTTP | Meaning |
|-------|------|---------|
| `INVALID_LICENSE` | 401 | Key not found or bad format |
| `EXPIRED` | 401 | Key has expired |
| `BANNED` | 401 | Key is banned |
| `INACTIVE` | 401 | Key is deactivated |
| `DEVICE_LIMIT` | 401 | Max devices reached |
| `MAINTENANCE` | 503 | Server under maintenance |
| `RATE_LIMIT` | 429 | Too many requests |
| `BAD_REQUEST` | 400 | Missing license/device |

**Error Response Format:**
```json
{
    "status": "error",
    "error_code": "DEVICE_LIMIT",
    "message": "Device limit reached (3 max)"
}
```

---

## 2. 📱 Device Report

Update device info after connecting.

### POST `/api/device-report.php`

**Request:**
```json
{
    "license": "ML-A3B4C5",
    "device": "ANDROID_ABC123_456",
    "device_name": "Samsung Galaxy S24",
    "android_version": "14",
    "app_version": "2.1.0"
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Device registered",
    "device_id": "ANDROID_ABC123_456",
    "devices_remaining": "2",
    "max_devices": "3"
}
```

---

## 3. 📥 File Upload

Upload files (images, configs, APKs, etc.)

### POST `/api/upload.php`

**Request (multipart/form-data):**
```
Content-Type: multipart/form-data

file: (binary data)
auth_mode: license  (or "admin")
license_key: ML-A3B4C5  (if auth_mode=license)
```

**cURL Example:**
```bash
# Upload with license auth
curl -X POST http://your-domain.com/api/upload.php \
  -F "file=@config.json" \
  -F "auth_mode=license" \
  -F "license_key=ML-A3B4C5"

# Upload with admin auth (needs session cookie)
curl -X POST http://your-domain.com/api/upload.php \
  -F "file=@screenshot.png" \
  -F "auth_mode=admin" \
  -b "PHPSESSID=your_session_id"
```

**Response:**
```json
{
    "status": "success",
    "message": "File uploaded successfully",
    "filename": "a1b2c3d4e5f6g7h8.json",
    "original": "config.json",
    "size": 2048,
    "mime": "application/json",
    "extension": "json",
    "path": "uploads/configs/a1b2c3d4e5f6g7h8.json",
    "url": "https://your-domain.com/uploads/configs/a1b2c3d4e5f6g7h8.json"
}
```

**Allowed Extensions:**
```
Images:    jpg, jpeg, png, gif, webp, svg
Data:      json, txt, xml, csv
Docs:      pdf, doc, docx
Archives:  zip, rar, 7z
Android:   apk, xapk, obb
Windows:   exe, dll
iOS:       ipa
```

**Limits:**
- Max file size: 10MB (configurable in settings)
- MIME type validation
- Dangerous types blocked (text/html, text/php)

---

## 4. 🔍 Version Check

Check for app updates.

### GET `/api/version.php`

**Response:**
```json
{
    "status": "success",
    "force_update": false,
    "latestVersion": "2.1.0",
    "minVersion": "2.0.0",
    "downloadUrl": "https://your-domain.com/uploads/apps/app.apk",
    "message": "You are up to date",
    "support": "https://t.me/your_support"
}
```

---

## 5. ⚙️ Config Links

Get config/download links.

### GET `/api/config.php`

**Response:**
```json
{
    "status": "success",
    "links": {
        "config_url": "https://...",
        "readme_url": "https://..."
    },
    "version": "2.1.0",
    "support": "https://t.me/your_support"
}
```

---

## 6. 🏥 Health Check

### GET `/api/health.php`

**Response:**
```json
{
    "status": "ok",
    "version": "1.0.0",
    "php": "8.3.6",
    "time": "2026-08-31T12:00:00+00:00"
}
```

---

## 7. 🎮 Game Presets

### GET `/api/game/presets.php`

**All games:**
```bash
curl http://your-domain.com/api/game/presets.php
```

**Specific game:**
```bash
curl "http://your-domain.com/api/game/presets.php?game=Mobile%20Legends"
```

**Response:**
```json
{
    "status": "success",
    "count": 13,
    "presets": [
        {
            "id": 1,
            "game_name": "Mobile Legends",
            "game_package": "com.mobile.legends",
            "tool_name": "herz-kimmy",
            "is_active": 1,
            "version": "1.0.0",
            "config": {}
        }
    ]
}
```

---

## 8. ⭐ Cheat Features

### GET `/api/cheat/features.php?tier=vip`

**Response:**
```json
{
    "status": "success",
    "tier": "vip",
    "features": ["esp", "wallhack", "radar", "aimbot", "speed_hack", "anti_ban"],
    "vip_status": 1,
    "all_enabled": false
}
```

---

## 9. 🌐 Custom Endpoints

Admin can create custom endpoints with placeholder rendering.

### Example: MLBB Connect Response

Admin creates endpoint at `/custom/mlbb/connect` with response:
```json
{
    "status": "success",
    "message": "Login Success",
    "username": "{license}",
    "tier": "{tier}",
    "game": "{game_name}",
    "tool": "{tool_name}",
    "expire_at": "{expires_at}",
    "features": {features_json},
    "vip": "{vip_status}",
    "server_time": "{server_time}"
}
```

Client calls:
```bash
curl -X POST http://your-domain.com/api/custom/mlbb/connect \
  -H "Content-Type: application/json" \
  -H "X-License-Key: ML-A3B4C5" \
  -H "X-Device-Id: ANDROID_123"
```

**Available Placeholders:**
| Placeholder | Description |
|-------------|-------------|
| `{server_time}` | ISO-8601 UTC timestamp |
| `{tier}` | License tier (trial/standard/vip/unlimited) |
| `{expires_at}` | Expiry datetime |
| `{license}` | License key |
| `{device_id}` | Device identifier |
| `{features_json}` | JSON array of features |
| `{username}` | License key (alias) |
| `{game_package}` | Game package name |
| `{game_name}` | Game display name |
| `{tool_name}` | Cheat tool name |
| `{force_update}` | true/false |
| `{latest_version}` | From settings |
| `{min_version}` | From settings |
| `{download_url}` | From settings |
| `{message}` | Custom message |
| `{config_url}` | Config download URL |
| `{readme_url}` | README URL |
| `{vip_status}` | 1 or 0 |
| `{max_devices}` | Max device count |
| `{devices_used}` | Current device count |
| `{devices_remaining}` | Remaining slots |

---

## 💻 Code Examples

### Android (Kotlin)
```kotlin
data class ConnectResponse(
    val status: String,
    val license: String?,
    val tier: String?,
    val features: List<String>?,
    val expires_at: String?,
    val error_code: String?,
    val message: String?
)

suspend fun connectLicense(license: String, deviceId: String): ConnectResponse {
    val body = JSONObject().apply {
        put("license", license)
        put("device", deviceId)
    }
    
    val request = Request.Builder()
        .url("https://your-domain.com/api/connect.php")
        .post(body.toString().toRequestBody("application/json".toMediaType()))
        .build()
    
    val response = client.newCall(request).execute()
    return Gson().fromJson(response.body?.string(), ConnectResponse::class.java)
}

// Usage
val result = connectLicense("ML-A3B4C5", Settings.Secure.ANDROID_ID)
if (result.status == "success") {
    // Key valid! Enable features based on result.features
    val features = result.features ?: emptyList()
    if ("esp" in features) enableESP()
    if ("aimbot" in features) enableAimbot()
} else {
    // Key invalid — show error
    showError(result.message ?: "Unknown error")
}
```

### Python
```python
import requests

def connect_license(license_key, device_id):
    response = requests.post(
        "https://your-domain.com/api/connect.php",
        json={
            "license": license_key,
            "device": device_id
        }
    )
    return response.json()

# Usage
result = connect_license("ML-A3B4C5", "device_123")
if result["status"] == "success":
    print(f"Tier: {result['tier']}")
    print(f"Features: {result['features']}")
    print(f"Expires: {result['expires_at']}")
else:
    print(f"Error: {result['error_code']} - {result['message']}")
```

### C# (Unity)
```csharp
IEnumerator ConnectLicense(string license, string deviceId) {
    string json = JsonUtility.ToJson(new ConnectRequest {
        license = license,
        device = deviceId
    });
    
    UnityWebRequest request = new UnityWebRequest("https://your-domain.com/api/connect.php", "POST");
    request.uploadHandler = new UploadHandlerRaw(Encoding.UTF8.GetBytes(json));
    request.downloadHandler = new DownloadHandlerBuffer();
    request.SetRequestHeader("Content-Type", "application/json");
    
    yield return request.SendWebRequest();
    
    if (request.result == UnityWebRequest.Result.Success) {
        ConnectResponse response = JsonUtility.FromJson<ConnectResponse>(request.downloadHandler.text);
        if (response.status == "success") {
            // Valid! Enable features
            Debug.Log($"Tier: {response.tier}");
            Debug.Log($"Features: {string.Join(", ", response.features)}");
        } else {
            Debug.LogError($"Error: {response.error_code}");
        }
    }
}
```

### PHP (Client-side)
```php
<?php
function connectLicense($license, $deviceId) {
    $ch = curl_init('https://your-domain.com/api/connect.php');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'license' => $license,
            'device'  => $deviceId,
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
    ]);
    
    $response = json_decode(curl_exec($ch), true);
    curl_close($ch);
    
    return $response;
}

// Usage
$result = connectLicense('ML-A3B4C5', 'device_' . gethostname());
if ($result['status'] === 'success') {
    echo "Valid! Tier: " . $result['tier'] . "\n";
    echo "Features: " . implode(', ', $result['features']) . "\n";
} else {
    echo "Error: " . $result['error_code'] . "\n";
}
```

---

## 🔄 Complete Flow Diagram

```
┌─────────────────────────────────────────────────┐
│                  USER OPENS APP                  │
└─────────────────────┬───────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────┐
│  1. User enters license key: ML-A3B4C5         │
│  2. App generates device ID (ANDROID_ID/IMEI)   │
└─────────────────────┬───────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────┐
│  POST /api/connect.php                          │
│  { "license": "ML-A3B4C5", "device": "ABC123" } │
└─────────────────────┬───────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────┐
│  Server validates:                               │
│  ✓ Format: PREFIX-XXXXXX (regex)                 │
│  ✓ Exists in DB                                  │
│  ✓ Not banned                                    │
│  ✓ Not expired                                   │
│  ✓ Device limit not reached                      │
└─────────────────────┬───────────────────────────┘
                      │
            ┌─────────┴─────────┐
            │                   │
            ▼                   ▼
    ┌──────────────┐    ┌──────────────┐
    │ ✅ SUCCESS   │    │ ❌ ERROR     │
    │ Returns:     │    │ Returns:     │
    │ - tier       │    │ - error_code │
    │ - features   │    │ - message    │
    │ - expires    │    └──────────────┘
    └──────┬───────┘
           │
           ▼
┌─────────────────────────────────────────────────┐
│  3. App enables features based on tier:         │
│     trial → basic only                          │
│     standard → esp, wallhack, radar             │
│     vip → + aimbot, speed, anti_ban             │
│     unlimited → ALL features                    │
└─────────────────────┬───────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────┐
│  4. Optional: Upload config                     │
│     POST /api/upload.php                        │
│     -F "file=@config.json"                      │
│     -F "auth_mode=license"                      │
│     -F "license_key=ML-A3B4C5"                  │
└─────────────────────┬───────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────┐
│  5. Periodic: Check for updates                 │
│     GET /api/version.php                        │
│     → Force update if minVersion > current      │
└─────────────────────────────────────────────────┘
```

---

*© 2026 Panxcz & Freebuff 🐙*
