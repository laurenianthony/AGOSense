# AGOSense

IoT drainage monitoring and blockage detection system built for Calauan, Laguna (Station `CAL-DRN-01`). It pairs an ultrasonic water-level sensor with an inline flow sensor so the dashboard can tell the difference between heavy storm runoff and an actual clogged drain.

## Repository Layout

```text
AGOSense/
├── agosense-backend/          # Laravel REST API and PostgreSQL migrations
├── agosense-frontend/         # React + Vite dashboard
└── firmware/agosense_esp32/   # ESP32 Arduino sketch (JSN-SR04T & YF-S201)
```

## Hardware & Stack

- **Microcontroller:** ESP32 DevKit (`ESP-32D`)
- **Water Level Sensor:** JSN-SR04T waterproof ultrasonic sensor (`GPIO 5` Trig, `GPIO 18` Echo; 25 cm blind zone, 4.5 m max range)
- **Flow Sensor:** YF-S201 Hall-effect inline flow sensor (`GPIO 4` interrupt)
- **Backend:** Laravel (PHP 8.3) on Render + PostgreSQL on Supabase
- **Frontend:** React + Vite on Vercel

## How Blockage Detection Works

The ESP32 reads 5 ultrasonic samples (40 ms apart), takes the median to filter noise, and posts water level and flow rate every 5 seconds. The backend marks a station offline if no reading arrives within 20 seconds, and evaluates status in this order:

1. **Awaiting data:** Station is offline (`> 20s` since last sync) or `water_level_cm` is `null`.
2. **Blockage Detected:** `water_level_cm >= warning_threshold_cm` and `flow_rate < 1.0 L/min`.
3. **Stagnant / Low Flow:** `water_level_cm > 5.0 cm` and `flow_rate < 1.0 L/min` (below warning threshold).
4. **Clear / Safe:** `flow_rate >= 1.0 L/min` or `water_level_cm <= 5.0 cm`.

## Telemetry Endpoint

`POST /api/v1/sensor-readings`

```json
{
  "station_code": "CAL-DRN-01",
  "water_level_cm": 18.50,
  "flow_rate": 2.40
}
```

If ultrasonic readings fall inside the 25 cm blind zone or time out, the firmware sends `"water_level_cm": null` so the API still logs flow rate and switches the UI to `Awaiting data`.

## Setup

### Backend (`agosense-backend`)
```bash
cd agosense-backend
composer install
cp .env.example .env
php artisan key:generate
# Add your Supabase PostgreSQL credentials to .env
php artisan migrate --seed
php artisan serve
```

### Frontend (`agosense-frontend`)
```bash
cd agosense-frontend
npm install
cp .env.example .env
# Set VITE_API_BASE_URL to your backend API URL
npm run dev
```

### ESP32 Firmware (`firmware/agosense_esp32`)
1. Open the `.ino` file in Arduino IDE and select **ESP32 Dev Module**.
2. Set `ssid`, `password`, `serverName`, and `SENSOR_MOUNT_HEIGHT_CM` (mount at least 25 cm above max water height).
3. Upload to the ESP32 and check Serial Monitor at `115200` baud.

## About

BSIT Capstone Project — Polytechnic University of the Philippines (PUP), Calauan Campus (S.Y. 2026–2027)  
Author: Lauren Anthony S. Calderon
