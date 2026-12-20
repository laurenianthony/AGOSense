#include <WiFi.h>
#include <HTTPClient.h>

// --- Network Credentials ---
const char* ssid = "GFiber_0CCF9";
const char* password = "35A84262";

// --- Laravel API Endpoint ---
const char* serverName = "https://agosense-iot-backend.onrender.com/api/v1/sensor-readings";
const String stationCode = "CAL-DRN-01";

// --- Pin Definitions ---
constexpr uint8_t TRIG_PIN = 5;
constexpr uint8_t ECHO_PIN = 18;
constexpr uint8_t FLOW_PIN = 27;

// --- AJ-SR04M Sensor Timing & Filter Constants ---
constexpr float MIN_BLIND_ZONE_CM = 20.0f;      // AJ-SR04M minimum valid distance (20 cm blind zone)
constexpr float MAX_SENSOR_RANGE_CM = 400.0f;   // Maximum valid AJ-SR04M reading
constexpr float WARNING_LEVEL_CM = 5.0f;        // Prototype warning threshold (Option 2: 5 cm)
constexpr uint32_t REPORT_INTERVAL_MS = 5000;   // 5-second demo upload cadence
constexpr uint32_t ECHO_TIMEOUT_US = 30000;
constexpr uint8_t ULTRASONIC_SAMPLE_COUNT = 5;
constexpr uint16_t SAMPLE_SPACING_MS = 40;

volatile uint32_t flowPulseCount = 0;
volatile uint32_t lastPulseUs = 0;
uint32_t flowWindowStartMs = 0;

// Fixed empty tank depth (measured when dry)
float baselineDepthCm = 31.5f;

void IRAM_ATTR onFlowPulse()
{
  const uint32_t nowUs = micros();
  if (nowUs - lastPulseUs >= 1000) {
    ++flowPulseCount;
    lastPulseUs = nowUs;
  }
}

bool readMedianDistanceCm(float &medianDistanceCm)
{
  float validDistances[ULTRASONIC_SAMPLE_COUNT];
  uint8_t validCount = 0;

  for (uint8_t sample = 0; sample < ULTRASONIC_SAMPLE_COUNT; ++sample) {
    digitalWrite(TRIG_PIN, LOW);
    delayMicroseconds(3);
    digitalWrite(TRIG_PIN, HIGH);
    delayMicroseconds(10);
    digitalWrite(TRIG_PIN, LOW);

    const unsigned long pulseUs = pulseIn(ECHO_PIN, HIGH, ECHO_TIMEOUT_US);
    if (pulseUs != 0) {
      const float distanceCm = (static_cast<float>(pulseUs) * 0.0343f) / 2.0f;
      Serial.printf("  [Sample %d] Raw distance: %.1f cm\n", sample + 1, distanceCm);
      if (distanceCm >= MIN_BLIND_ZONE_CM && distanceCm <= MAX_SENSOR_RANGE_CM) {
        validDistances[validCount++] = distanceCm;
      } else {
        Serial.printf("    -> Ignored (inside AJ-SR04M blind zone < %.1f cm or out of range)\n", MIN_BLIND_ZONE_CM);
      }
    } else {
      Serial.printf("  [Sample %d] Echo timeout (pulseUs = 0)\n", sample + 1);
    }

    if (sample + 1 < ULTRASONIC_SAMPLE_COUNT) {
      delay(SAMPLE_SPACING_MS);
    }
  }

  if (validCount == 0) {
    return false;
  }

  // Sort valid samples to extract median
  for (uint8_t i = 1; i < validCount; ++i) {
    const float value = validDistances[i];
    int8_t j = static_cast<int8_t>(i) - 1;
    while (j >= 0 && validDistances[j] > value) {
      validDistances[j + 1] = validDistances[j];
      --j;
    }
    validDistances[j + 1] = value;
  }

  medianDistanceCm = validDistances[validCount / 2];
  return true;
}

void calibrateBaseline()
{
  Serial.println("Auto-calibrating baseline tank depth...");
  float detectedDepth = 0.0f;
  if (readMedianDistanceCm(detectedDepth)) {
    baselineDepthCm = detectedDepth;
    Serial.printf("Baseline depth locked: %.1f cm\n", baselineDepthCm);
  } else {
    Serial.println("Auto-calibration failed. Will lock on first valid reading.");
  }
}

void connectWifi()
{
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);
  Serial.print("Connecting to Wi-Fi");
  const uint32_t startMs = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - startMs < 15000) {
    delay(250);
    Serial.print(".");
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("\nWi-Fi Connected! IP: ");
    Serial.println(WiFi.localIP());
  }
}

void postReading(bool hasWaterReading, float waterLevelCm, float flowRateLpm)
{
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  HTTPClient http;
  http.begin(serverName);
  http.setTimeout(5000);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");

  String body = "{\"station_code\":\"";
  body += stationCode;
  body += "\",\"water_level_cm\":";
  body += hasWaterReading ? String(waterLevelCm, 2) : String("null");
  body += ",\"flow_rate\":";
  body += String(flowRateLpm, 2);
  body += "}";

  const int responseCode = http.POST(body);
  Serial.printf("Sensor upload HTTP %d: %s\n", responseCode, body.c_str());
  if (responseCode > 0) {
    Serial.println(http.getString());
  }
  http.end();
}

void setup()
{
  Serial.begin(115200);
  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);
  pinMode(FLOW_PIN, INPUT_PULLUP);
  attachInterrupt(digitalPinToInterrupt(FLOW_PIN), onFlowPulse, FALLING);

  // calibrateBaseline(); // Disabled so resets with water inside keep the 31.5 cm baseline
  connectWifi();

  noInterrupts();
  flowPulseCount = 0;
  interrupts();
  flowWindowStartMs = millis();
}

void loop()
{
  connectWifi();

  if (millis() - flowWindowStartMs < REPORT_INTERVAL_MS) {
    delay(10);
    return;
  }

  noInterrupts();
  const uint32_t nowMs = millis();
  const uint32_t pulses = flowPulseCount;
  flowPulseCount = 0;
  interrupts();

  const float elapsedSeconds = (nowMs - flowWindowStartMs) / 1000.0f;
  const float flowRateLpm = (elapsedSeconds > 0.0f)
    ? ((static_cast<float>(pulses) / elapsedSeconds) / 7.5f)
    : 0.0f;

  Serial.println("\n----------------------------------------");
  Serial.printf("Flow pulses: %lu in %.2fs -> %.2f L/min\n", pulses, elapsedSeconds, flowRateLpm);

  float rawDistanceCm = 0.0f;
  float waterLevelCm = 0.0f;
  const bool hasWaterReading = readMedianDistanceCm(rawDistanceCm);

  if (hasWaterReading) {
    waterLevelCm = baselineDepthCm - rawDistanceCm;
    if (waterLevelCm < 0.0f) {
      waterLevelCm = 0.0f;
    }

    Serial.printf("Raw distance: %.1f cm | Water level: %.1f cm (Baseline: %.1f cm)%s\n",
                  rawDistanceCm, waterLevelCm, baselineDepthCm,
                  (waterLevelCm >= WARNING_LEVEL_CM) ? " [WARNING >= 5.0 cm]" : "");
  } else {
    Serial.println("Ultrasonic samples invalid; uploading null water level.");
  }

  postReading(hasWaterReading, waterLevelCm, flowRateLpm);

  noInterrupts();
  flowPulseCount = 0;
  interrupts();
  flowWindowStartMs = millis();
}