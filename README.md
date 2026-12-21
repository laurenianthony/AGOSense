# AGOSENSE

**IoT-based smart drainage monitoring and blockage detection system for Calauan, Laguna (Station CAL-DRN-01).**
The system pairs a JSN-SR04T ultrasonic sensor with a YF-S201 flow sensor to separate heavy storm runoff from actual drain blockages.

**BSIT Capstone — PUP Calauan Campus**
**Author:** Lauren Anthony S. Calderon

## Repository Layout

```text
AGOSENSE/
├── agosense-backend/          # Laravel REST API, migrations, and tests
├── agosense-frontend/         # React + Vite dashboard
└── firmware/agosense_esp32/   # ESP32 Arduino sketch
```

## Hardware & Stack

- **Microcontroller:** ESP32 DevKit (`ESP-32D`)
- **Ultrasonic sensor:** JSN-SR04T (`GPIO 5` Trig, `GPIO 18` Echo, 25 cm blind zone)
- **Flow sensor:** YF-S201 (`GPIO 4` interrupt)
- **Backend:** Laravel on PHP 8.3, deployed on Render
- **Database:** PostgreSQL on Supabase
- **Frontend:** React + Vite, deployed on Vercel

## How Blockage Detection Works

- The ESP32 reads **5 ultrasonic median samples**, spaced **40 ms apart**.
- Water level and flow telemetry are posted every **5 seconds**.
- A station is marked **offline** when no reading arrives for **20 seconds**.
- Status is evaluated in this order:

1. **Awaiting data** — offline station or null water-level reading.
2. **Blockage Detected** — water level at or above the warning threshold with flow below `1.0 L/min`.
3. **Stagnant / Low Flow** — elevated water with low/zero flow but below the blockage threshold.
4. **Clear / Safe** — normal water level or active flow.

## Telemetry Endpoint

`POST /api/v1/sensor-readings`

```json
{
  "station_code": "CAL-DRN-01",
  "water_level_cm": 18.5,
  "flow_rate": 2.4
}
```

If the ultrasonic probe times out or returns a reading inside its blind zone, upload:

```json
{
  "station_code": "CAL-DRN-01",
  "water_level_cm": null,
  "flow_rate": 2.4
}
```

The backend stores the null reading and the dashboard shows **Sensor Error / Check Probe** rather than treating it as an empty tank.

## Setup Instructions

### Backend (`agosense-backend`)

```bash
cd agosense-backend
composer install
cp .env.example .env
php artisan key:generate
```

Configure the Supabase PostgreSQL variables in `.env`, then choose one seeding option:

```bash
# Option A: accounts only
php artisan migrate:fresh --seed

# Option B: accounts + CAL-DRN-01 + 4 sample readings/summaries + 4 field reports
php artisan db:seed --class=DemoDrainageSeeder
```

Start the API:

```bash
php artisan serve
```

### Frontend (`agosense-frontend`)

```bash
cd agosense-frontend
npm install
```

Set `VITE_API_BASE_URL` in `.env` or the Vercel environment:

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

For production:

```env
VITE_API_BASE_URL=https://agosense-iot-backend.onrender.com/api
```

Then start the dashboard:

```bash
npm run dev
```

### ESP32 Firmware (`firmware/agosense_esp32`)

1. Open `agosense_esp32.ino` in Arduino IDE.
2. Select **ESP32 Dev Module**.
3. Set the Wi-Fi, server, and `SENSOR_MOUNT_HEIGHT_CM` values.
4. Upload the sketch to the ESP32.
5. Open Serial Monitor at **115200 baud**.

## Test Accounts

Created by `DatabaseSeeder`:

| Account | Email | Password | Access |
|---|---|---|---|
| Admin | `admin@agosense.com` | `Agosense_11` | Full control |
| Viewer | `viewer@agosense.com` | `Agosense_Viewer1` | Live view / read-only |
